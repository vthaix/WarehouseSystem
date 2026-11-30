<?php
// =============================================================================
// TRA CỨU KHO (UC-22) — giống src/modules/reporting/warehouse-lookup.js
//   Sơ đồ một kho: các ô và hàng đang lưu ở từng ô (lô, hạn dùng, lượng giữ chỗ, lượng khả dụng).
//   Chủ xưởng được xem tồn kho dùng chung; không lộ đơn hàng, báo cáo hay chứng từ của xưởng khác.
//   Kèm danh sách kho cho bộ lọc báo cáo / hồ sơ phiếu kho (giống ReportService.warehouseOptions).
// =============================================================================

class TraCuuKhoModel extends ModelCoSo
{
    private static function chuan(array $r): array
    {
        foreach ($r as $k => $v) {
            if ($k === 'id' || str_ends_with($k, '_id')) {
                $r[$k] = $v === null ? null : (string) $v;
            }
        }
        return $r;
    }

    public static function so_do(array $u, array $q = []): array
    {
        kiem_vai_tro($u, ['WAREHOUSE_MANAGER', 'WORKSHOP_OWNER']);
        chi_cac_truong($q, ['warehouse_id', 'workshop_id']);
        if (array_key_exists('warehouse_id', $q)) {
            loi(
                !preg_match('/^[1-9]\d*$/', chuoi_js($q['warehouse_id'])),
                'VALIDATION_ERROR',
                'Kho được chọn không hợp lệ.'
            );
        }
        if (array_key_exists('workshop_id', $q)) {
            loi(
                !preg_match('/^[1-9]\d*$/', chuoi_js($q['workshop_id'])),
                'VALIDATION_ERROR',
                'Xưởng được chọn không hợp lệ.'
            );
        }
        $kho = self::tat_ca(
            'SELECT MaBanGhi,Ma,Ten,MaXuong,LoaiKho AS warehouse_type' .
                ' FROM Kho' .
                ' WHERE ConHoatDong=1' .
                ' ORDER BY Ma'
        );
        $xuong = self::tat_ca('SELECT MaBanGhi,Ma,Ten FROM Xuong WHERE ConHoatDong=1 ORDER BY Ma');
        $tim = function (array $ds, callable $dk) {
            foreach ($ds as $r) {
                if ($dk($r)) {
                    return $r;
                }
            }
            return null;
        };
        loi(
            co_gia_tri($q['workshop_id'] ?? null) &&
                !$tim($xuong, fn($w) => chuoi_js($w['id']) === chuoi_js($q['workshop_id'])),
            'NOT_FOUND',
            'Xưởng không tồn tại hoặc đã ngừng hoạt động.',
            404
        );
        // Không có xưởng (ví dụ quản lý kho) thì như bản Node so với "undefined": không khớp kho nào, lấy kho đầu tiên.
        $ma_xuong = dau_tien($q['workshop_id'] ?? null, $u['workshop_ids'][0] ?? null);
        $chuoi_xuong = $ma_xuong === null ? 'undefined' : chuoi_js($ma_xuong);
        $chon = co_gia_tri($q['warehouse_id'] ?? null)
            ? $tim($kho, fn($k) => chuoi_js($k['id']) === chuoi_js($q['warehouse_id']))
            : $tim($kho, fn($k) => chuoi_js($k['workshop_id']) === $chuoi_xuong) ?? ($kho[0] ?? null);
        loi(
            co_gia_tri($q['warehouse_id'] ?? null) && !$chon,
            'NOT_FOUND',
            'Kho không tồn tại hoặc đã ngừng hoạt động.',
            404
        );
        $loai = self::tat_ca(
            'SELECT MaBanGhi,Ma,Ten,DuongDanAnh FROM LoaiHang WHERE ConHoatDong=1 ORDER BY Ten'
        );
        if (!$chon) {
            return [
                'warehouses' => [],
                'categories' => $loai,
                'warehouse_id' => null,
                'locations' => [],
                'as_of' => iso_utc(bay_gio_ms())
            ];
        }
        $o = self::tat_ca(
            'SELECT MaBanGhi,Ma,Ten,ConHoatDong,TenKhu,MaLoaiHangPhuTrach,DoSau' .
                ' FROM ViTriKho' .
                ' WHERE MaKho=?' .
                ' ORDER BY TenKhu,DoSau,Ma',
            [(string) $chon['id']]
        );
        $hang = self::tat_ca(
            'SELECT b.MaViTriKho,b.MaChiTietLo,b.NhomChatLuong,b.SoLuong,l.Ma AS lot_code,' .
                'l.TrangThaiKiemTra,l.HanSuDung,i.MaBanGhi AS MaMatHang,i.Ma AS item_code,' .
                'i.Ten AS item_name,i.DuongDanAnh,i.Loai,i.MaLoaiHang,u.Ten AS unit,' .
                'c.DuongDanAnh AS category_image,' .
                "CASE WHEN b.NhomChatLuong='AVAILABLE' THEN COALESCE((SELECT SUM(a.SoLuong-a.SoLuongDaGhi)" .
                ' FROM PhanCongKho a' .
                ' JOIN CongViec t ON t.MaBanGhi=a.MaCongViec' .
                ' WHERE a.MaChiTietLo=b.MaChiTietLo AND a.MaViTriKho=b.MaViTriKho' .
                " AND a.NhomChatLuong='AVAILABLE' AND t.LoaiCongViec='WAREHOUSE_OUT'" .
                " AND t.TrangThai<>'CANCELLED'),0) ELSE 0 END AS reserved_quantity" .
                ' FROM TonKho b' .
                ' JOIN ViTriKho w ON w.MaBanGhi=b.MaViTriKho' .
                ' JOIN ChiTietLo l ON l.MaBanGhi=b.MaChiTietLo' .
                ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                ' JOIN DonViTinh u ON u.MaBanGhi=i.MaDonViTinh' .
                ' LEFT JOIN LoaiHang c ON c.MaBanGhi=i.MaLoaiHang' .
                ' WHERE w.MaKho=? AND b.SoLuong>0' .
                ' ORDER BY w.Ma,i.Ten,l.Ma,b.NhomChatLuong',
            [(string) $chon['id']]
        );
        foreach ($hang as &$h) {
            $han = phan_ngay($h['expiry_date']);
            $h['expiry_date'] = $han;
            $h['expired'] = co_gia_tri($han) && $han < hom_nay();
            $con =
                so_luong(chuoi_js($h['quantity']), false) -
                so_luong(chuoi_js($h['reserved_quantity']), false);
            $h['available_quantity'] =
                $h['quality_bucket'] === 'AVAILABLE' &&
                !$h['expired'] &&
                in_array($h['qc_status'], ['PASSED', 'PARTIAL'], true) &&
                $con > 0
                    ? thap_phan($con)
                    : '0.000';
        }
        unset($h);
        return [
            'workshops' => array_map(fn($r) => self::chuan($r), $xuong),
            'workshop_id' => $chon['workshop_id'] === null ? null : (string) $chon['workshop_id'],
            'warehouses' => array_map(fn($r) => self::chuan($r), $kho),
            'categories' => array_map(fn($r) => self::chuan($r), $loai),
            'warehouse_id' => (string) $chon['id'],
            'locations' => array_map(
                fn($l) => array_merge(self::chuan($l), [
                    'stock' => array_values(
                        array_map(
                            fn($s) => self::chuan($s),
                            array_filter($hang, fn($s) => chuoi_js($s['location_id']) === chuoi_js($l['id']))
                        )
                    )
                ]),
                $o
            ),
            'as_of' => iso_utc(bay_gio_ms())
        ];
    }

    /** Kho cho bộ lọc báo cáo / hồ sơ phiếu kho; người không được xem báo cáo thì danh sách rỗng. */
    public static function kho_cho_bo_loc(array $u): array
    {
        if (!array_intersect(['DIRECTOR', 'WAREHOUSE_MANAGER', 'WORKSHOP_OWNER'], $u['roles'])) {
            return [];
        }
        $dk = 'ConHoatDong=1';
        $ts = [];
        if (!array_intersect(['DIRECTOR', 'WAREHOUSE_MANAGER'], $u['roles'])) {
            if (!$u['workshop_ids']) {
                $dk .= ' AND 1=0';
            } else {
                $dk .= ' AND MaXuong IN (' . self::dau_hoi($u['workshop_ids']) . ')';
                array_push($ts, ...$u['workshop_ids']);
            }
        }
        return array_map(
            fn($r) => self::chuan($r),
            self::tat_ca('SELECT MaBanGhi,Ma,Ten FROM Kho WHERE ' . $dk . ' ORDER BY Ten,MaBanGhi', $ts)
        );
    }

    /** Mặt hàng cho bộ lọc hồ sơ phiếu kho. */
    public static function mat_hang_cho_bo_loc(): array
    {
        return array_map(
            fn($r) => array_merge($r, ['id' => (string) $r['id']]),
            self::tat_ca('SELECT MaBanGhi,Ma,Ten FROM MatHang WHERE ConHoatDong=1 ORDER BY Loai,Ten')
        );
    }
}
