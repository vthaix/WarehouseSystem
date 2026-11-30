<?php
// =============================================================================
// BÁO CÁO (UC-19/20/21): tồn kho tại một thời điểm, phiếu nhập / xuất, kết quả kiểm kê; xuất CSV.
//   Giống src/modules/reporting/ReportService.js.
//   Tồn kho tính từ sổ biến động kho (BienDongKho) đến mốc thời gian, không đọc bảng tồn hiện tại,
//   nên xem được tồn của một thời điểm trong quá khứ.
// =============================================================================

class BaoCaoKhoModel extends ModelCoSo
{
    /** Vai trò được xem từng báo cáo. */
    private const VAI_TRO = [
        'inventory' => ['DIRECTOR', 'WAREHOUSE_MANAGER', 'WORKSHOP_OWNER'],
        'stock-documents' => ['DIRECTOR', 'WORKSHOP_OWNER'],
        'stocktakes' => ['DIRECTOR']
    ];

    private static function chuan(array $r): array
    {
        foreach ($r as $k => $v) {
            if ($k === 'id' || str_ends_with($k, '_id')) {
                $r[$k] = $v === null ? null : (string) $v;
            }
        }
        return $r;
    }

    public static function vai_tro(string $loai): ?array
    {
        return self::VAI_TRO[$loai] ?? null;
    }

    /** Kiểm tra tham số lọc của báo cáo (và tham số format khi xuất CSV). */
    private static function kiem_tra(array $u, string $loai, array $q, bool $xuat): void
    {
        loi(
            !isset(self::VAI_TRO[$loai]) || !array_intersect($u['roles'], self::VAI_TRO[$loai]),
            'FORBIDDEN',
            'Bạn không có quyền xem báo cáo.',
            403
        );
        $them =
            $loai === 'inventory'
                ? ['item_id', 'kind', 'lot_id', 'quality_bucket', 'as_of']
                : ($loai === 'stock-documents'
                    ? ['from', 'to', 'type']
                    : ['stocktake_id', 'from', 'to']);
        chi_cac_truong(
            $q,
            array_merge(['warehouse_id', 'page', 'per_page', 'sort'], $them, $xuat ? ['format'] : [])
        );
        foreach (['warehouse_id', 'item_id', 'lot_id', 'stocktake_id'] as $ten) {
            if (array_key_exists($ten, $q)) {
                loi(
                    !preg_match('/^[1-9]\d*$/', chuoi_js($q[$ten])),
                    'VALIDATION_ERROR',
                    $ten . ' không hợp lệ.'
                );
            }
        }
        if (co_gia_tri($q['kind'] ?? null)) {
            loi(
                !in_array($q['kind'], ['MATERIAL', 'FINISHED_PRODUCT'], true),
                'VALIDATION_ERROR',
                'Loại mặt hàng không hợp lệ.'
            );
        }
        if (co_gia_tri($q['quality_bucket'] ?? null)) {
            loi(
                !in_array($q['quality_bucket'], ['AVAILABLE', 'QUARANTINE'], true),
                'VALIDATION_ERROR',
                'Nhóm chất lượng không hợp lệ.'
            );
        }
        if (co_gia_tri($q['type'] ?? null)) {
            loi(!in_array($q['type'], ['IN', 'OUT'], true), 'VALIDATION_ERROR', 'Loại phiếu không hợp lệ.');
        }
        if (co_gia_tri($q['from'] ?? null)) {
            kiem_ngay($q['from'], 'from');
        }
        if (co_gia_tri($q['to'] ?? null)) {
            kiem_ngay($q['to'], 'to');
        }
        loi(
            co_gia_tri($q['from'] ?? null) && co_gia_tri($q['to'] ?? null) && $q['from'] > $q['to'],
            'VALIDATION_ERROR',
            'Khoảng ngày không hợp lệ.'
        );
        if (co_gia_tri($q['as_of'] ?? null)) {
            $v = $q['as_of'];
            $ms =
                is_string($v) &&
                preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/', $v)
                    ? LichKiemTraModel::mili_giay($v)
                    : null;
            loi($ms === null || $ms > bay_gio_ms(), 'VALIDATION_ERROR', 'Mốc thời gian không hợp lệ.');
        }
        loi(
            co_gia_tri($q['sort'] ?? null) && $q['sort'] !== 'newest',
            'VALIDATION_ERROR',
            'Cách sắp xếp không hợp lệ.'
        );
        if ($xuat) {
            loi(($q['format'] ?? null) !== 'csv', 'VALIDATION_ERROR', 'Chỉ hỗ trợ CSV.');
        }
    }

    /** Điều kiện xưởng của chủ xưởng: chỉ thấy dữ liệu thuộc xưởng mình. */
    private static function loc_xuong(array $u, string $cot, array &$dk, array &$ts): void
    {
        if (!$u['workshop_ids']) {
            $dk[] = '1=0';
            return;
        }
        $dk[] = $cot . ' IN (' . self::dau_hoi($u['workshop_ids']) . ')';
        array_push($ts, ...$u['workshop_ids']);
    }

    /** Lấy trang dữ liệu, hoặc toàn bộ (tối đa 50.000 dòng) khi xuất CSV. */
    private static function lay_dong(string $sql, array $ts, array $p, bool $xuat): array
    {
        $dong = self::tat_ca(
            $sql . ($xuat ? ' LIMIT 50001' : ' LIMIT ? OFFSET ?'),
            $xuat ? $ts : array_merge($ts, [$p['per_page'], $p['offset']])
        );
        loi($xuat && count($dong) > 50000, 'EXPORT_TOO_LARGE', 'Báo cáo vượt 50.000 dòng.', 422);
        return array_map(fn($r) => self::chuan($r), $dong);
    }

    /** Tồn kho đến mốc thời gian, theo lô / vị trí / nhóm chất lượng. */
    private static function ton_kho(array $u, array $q, bool $xuat): array
    {
        self::kiem_tra($u, 'inventory', $q, $xuat);
        $moc = co_gia_tri($q['as_of'] ?? null) ? LichKiemTraModel::mili_giay($q['as_of']) : bay_gio_ms();
        $dk = ['m.NgayGhiSo<=?'];
        $ts = [NguonYeuCauKhoModel::cot_ngay_gio($moc)];
        if (!array_intersect(['DIRECTOR', 'WAREHOUSE_MANAGER'], $u['roles'])) {
            self::loc_xuong($u, 'w.MaXuong', $dk, $ts);
        }
        foreach (
            [
                ['warehouse_id', 'w.MaBanGhi'],
                ['item_id', 'i.MaBanGhi'],
                ['lot_id', 'l.MaBanGhi'],
                ['kind', 'i.Loai'],
                ['quality_bucket', 'm.NhomChatLuong']
            ]
            as [$ten, $cot]
        ) {
            if (co_gia_tri($q[$ten] ?? null)) {
                $dk[] = $cot . '=?';
                $ts[] = $q[$ten];
            }
        }
        $nhom =
            'SELECT l.MaBanGhi AS MaChiTietLo,l.Ma AS lot_code,i.MaBanGhi AS MaMatHang,' .
            'i.Ma AS item_code,i.Ten AS item_name,i.Loai,i.MaDonViTinh,w.MaBanGhi AS MaKho,' .
            'w.Ten AS warehouse_name,wl.MaBanGhi AS MaViTriKho,wl.Ma AS location_code,' .
            'm.NhomChatLuong,SUM(m.BienDongSoLuong) AS SoLuong' .
            ' FROM BienDongKho m' .
            ' JOIN ChiTietLo l ON l.MaBanGhi=m.MaChiTietLo' .
            ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
            ' JOIN ViTriKho wl ON wl.MaBanGhi=m.MaViTriKho' .
            ' JOIN Kho w ON w.MaBanGhi=wl.MaKho' .
            ' WHERE ' .
            implode(' AND ', $dk) .
            ' GROUP BY l.MaBanGhi,i.MaBanGhi,w.MaBanGhi,wl.MaBanGhi,m.NhomChatLuong' .
            ' HAVING SUM(m.BienDongSoLuong)<>0';
        $dem = self::mot(
            'SELECT COUNT(*) AS total,COALESCE(SUM(SoLuong),0) AS total_quantity,' .
                'COUNT(DISTINCT MaDonViTinh) AS unit_count' .
                ' FROM (' .
                $nhom .
                ') x',
            $ts
        );
        $p = phan_trang($q);
        $dong = self::lay_dong(
            'SELECT * FROM (' . $nhom . ') x ORDER BY MaKho,MaViTriKho,MaMatHang,MaChiTietLo',
            $ts,
            $p,
            $xuat
        );
        $tong = (int) $dem['total'];
        return [
            'data' => $dong,
            'meta' => [
                'page' => $p['page'],
                'per_page' => $p['per_page'],
                'total' => $tong,
                'total_pages' => (int) ceil($tong / $p['per_page']),
                // Nhiều đơn vị tính khác nhau thì không cộng tổng số lượng.
                'total_quantity' => (int) $dem['unit_count'] <= 1 ? chuoi_js($dem['total_quantity']) : null,
                'mixed_units' => (int) $dem['unit_count'] > 1,
                'as_of' => iso_utc($moc)
            ]
        ];
    }

    /** Phiếu nhập / xuất kho đã ghi. */
    private static function phieu_kho(array $u, array $q, bool $xuat): array
    {
        self::kiem_tra($u, 'stock-documents', $q, $xuat);
        $dk = [];
        $ts = [];
        if (!co_vai_tro($u, 'DIRECTOR')) {
            self::loc_xuong($u, 'r.MaXuong', $dk, $ts);
        }
        foreach (
            [
                ['warehouse_id', 'd.MaKho=?'],
                ['type', 'd.Kieu=?'],
                ['from', 'DATE(d.NgayGhiSo)>=?'],
                ['to', 'DATE(d.NgayGhiSo)<=?']
            ]
            as [$ten, $dieu_kien]
        ) {
            if (co_gia_tri($q[$ten] ?? null)) {
                $dk[] = $dieu_kien;
                $ts[] = $q[$ten];
            }
        }
        $goc =
            ' FROM PhieuKho d' .
            ' LEFT JOIN PhieuYeuCauNhapXuat r ON r.MaBanGhi=d.MaYeuCauKho' .
            ' JOIN Kho w ON w.MaBanGhi=d.MaKho' .
            ($dk ? ' WHERE ' . implode(' AND ', $dk) : '');
        $tong = (int) self::mot('SELECT COUNT(*) AS total' . $goc, $ts)['total'];
        $p = phan_trang($q);
        $dong = self::lay_dong(
            'SELECT d.MaBanGhi,d.Ma,d.Kieu,d.NgayGhiSo,d.TrangThai,d.MaYeuCauKho,' .
                'r.Ma AS stock_request_code,r.MaXuong,w.Ten AS warehouse_name,d.MaKho' .
                $goc .
                ' ORDER BY d.NgayGhiSo DESC,d.MaBanGhi DESC',
            $ts,
            $p,
            $xuat
        );
        return [
            'data' => $dong,
            'meta' => [
                'page' => $p['page'],
                'per_page' => $p['per_page'],
                'total' => $tong,
                'total_pages' => (int) ceil($tong / $p['per_page']),
                'generated_at' => iso_utc(bay_gio_ms())
            ]
        ];
    }

    /** Dòng kiểm kê (số hệ thống, số thực tế, trạng thái xử lý); lọc ngày theo ngày đếm, chưa đếm thì theo ngày dự kiến của đợt. */
    private static function kiem_ke(array $u, array $q, bool $xuat): array
    {
        self::kiem_tra($u, 'stocktakes', $q, $xuat);
        $dk = [];
        $ts = [];
        foreach (
            [
                ['warehouse_id', 'sw.MaKho=?'],
                ['stocktake_id', 's.MaBanGhi=?'],
                ['from', 'DATE(COALESCE(l.NgayDem,s.NgayDuKien))>=?'],
                ['to', 'DATE(COALESCE(l.NgayDem,s.NgayDuKien))<=?']
            ]
            as [$ten, $dieu_kien]
        ) {
            if (co_gia_tri($q[$ten] ?? null)) {
                $dk[] = $dieu_kien;
                $ts[] = $q[$ten];
            }
        }
        $goc =
            ' FROM ChiTietPhieuKiemKe l' .
            ' JOIN PhieuKiemKe sw ON sw.MaBanGhi=l.MaKhoKiemKe' .
            ' JOIN DotKiemKe s ON s.MaBanGhi=sw.MaDotKiemKe' .
            ' JOIN Kho w ON w.MaBanGhi=sw.MaKho' .
            ' JOIN ChiTietLo lot ON lot.MaBanGhi=l.MaChiTietLo' .
            ' JOIN MatHang i ON i.MaBanGhi=lot.MaMatHang' .
            ($dk ? ' WHERE ' . implode(' AND ', $dk) : '');
        $tong = (int) self::mot('SELECT COUNT(*) AS total' . $goc, $ts)['total'];
        $p = phan_trang($q);
        $dong = self::lay_dong(
            'SELECT s.MaBanGhi AS MaDotKiemKe,s.Ma AS stocktake_code,sw.MaKho,' .
                'w.Ten AS warehouse_name,lot.Ma AS lot_code,i.Ma AS item_code,i.Ten AS item_name,' .
                'l.MaViTriKho,l.NhomChatLuong,l.SoLuongHeThong,l.SoLuongThucTe,l.TrangThaiXuLy,' .
                'l.NgayDem' .
                $goc .
                ' ORDER BY s.MaBanGhi DESC,l.MaBanGhi',
            $ts,
            $p,
            $xuat
        );
        return [
            'data' => $dong,
            'meta' => [
                'page' => $p['page'],
                'per_page' => $p['per_page'],
                'total' => $tong,
                'total_pages' => (int) ceil($tong / $p['per_page']),
                'generated_at' => iso_utc(bay_gio_ms())
            ]
        ];
    }

    public static function lay_bao_cao(array $u, string $loai, array $q, bool $xuat = false): array
    {
        if ($loai === 'inventory') {
            return self::ton_kho($u, $q, $xuat);
        }
        if ($loai === 'stock-documents') {
            return self::phieu_kho($u, $q, $xuat);
        }
        if ($loai === 'stocktakes') {
            return self::kiem_ke($u, $q, $xuat);
        }
        throw new LoiNghiepVu(404, 'NOT_FOUND', 'Không tìm thấy báo cáo.');
    }

    /** Nội dung tệp CSV (UTF-8 có BOM để Excel đọc đúng tiếng Việt); ô bắt đầu bằng = + - @ được thêm dấu ' để không thành công thức. */
    public static function csv(array $u, string $loai, array $q): string
    {
        $dong = self::lay_bao_cao($u, $loai, $q, true)['data'];
        $cot = $dong
            ? array_keys($dong[0])
            : ($loai === 'inventory'
                ? ['warehouse_id', 'location_id', 'item_id', 'lot_id', 'quality_bucket', 'quantity']
                : ['id', 'code', 'status']);
        $o = function ($v) {
            $s = $v === null ? '' : chuoi_js($v);
            // Ô ngày giờ: bản Node in theo kiểu mặc định của JavaScript (máy chủ chạy giờ UTC), giữ y như vậy.
            if (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{3}Z$/', $v)) {
                $s =
                    gmdate('D M d Y H:i:s', strtotime(substr($v, 0, 19) . ' UTC')) .
                    ' GMT+0000 (Coordinated Universal Time)';
            }
            if (preg_match('/^[=+\-@]/', $s)) {
                $s = "'" . $s;
            }
            return '"' . str_replace('"', '""', $s) . '"';
        };
        $chu = "\u{FEFF}" . implode(',', array_map($o, $cot)) . "\r\n";
        $chu .= implode(
            "\r\n",
            array_map(
                fn($r) => implode(
                    ',',
                    array_map(
                        fn($k) => $o(
                            la_truong_so($k) && ($r[$k] ?? null) !== null ? hien_so($r[$k]) : $r[$k] ?? null
                        ),
                        $cot
                    )
                ),
                $dong
            )
        );
        return $chu . "\r\n";
    }
}
