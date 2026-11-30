<?php
// =============================================================================
// ĐƠN GIÁ NGUYÊN VẬT LIỆU: đơn vị tính, giá tham khảo và bảng giá theo từng nhà cung cấp
// (giống src/modules/purchasing/MaterialCatalogService.js). Bảng giá lưu ở NguyenVatLieu.BangGiaNCC (JSON).
// =============================================================================

class DonGiaNvlModel extends ModelCoSo
{
    public static function du_lieu_form(array $u): array
    {
        kiem_vai_tro($u, ['WAREHOUSE_MANAGER', 'PURCHASER']);
        $don_vi = self::tat_ca('SELECT MaBanGhi,Ten FROM DonViTinh ORDER BY Ten');
        $ncc = self::tat_ca('SELECT MaBanGhi,Ma,Ten FROM NhaCungCap WHERE ConHoatDong=1 ORDER BY Ten');
        $vat_lieu = self::tat_ca(
            'SELECT i.MaBanGhi,i.Ten,n.BangGiaNCC' .
                ' FROM MatHang i' .
                ' JOIN NguyenVatLieu n ON n.MaMatHang=i.MaBanGhi' .
                ' WHERE i.ConHoatDong=1'
        );
        return [
            'units' => array_map(fn($r) => array_merge($r, ['id' => (string) $r['id']]), $don_vi),
            'suppliers' => array_map(function ($r) use ($vat_lieu) {
                $cung_cap = [];
                foreach ($vat_lieu as $v) {
                    foreach ($v['BangGiaNCC'] ?? [] as $g) {
                        if ((string) $g['supplier_id'] === (string) $r['id']) {
                            $cung_cap[] = ['id' => (string) $v['id'], 'name' => $v['name']];
                            break;
                        }
                    }
                }
                return array_merge($r, ['id' => (string) $r['id'], 'supplied_items' => $cung_cap]);
            }, $ncc)
        ];
    }

    private static function trinh_bay(array $u, array $r): array
    {
        $kq = array_merge($r, [
            'id' => (string) $r['id'],
            'unit_id' => (string) $r['unit_id'],
            'supplier_prices' => $r['BangGiaNCC'] ?? [],
            'actions' => ['edit']
        ]);
        unset($kq['BangGiaNCC']);
        if (!co_vai_tro($u, 'WAREHOUSE_MANAGER')) {
            $kq['actions'] = [];
        }
        return $kq;
    }

    public static function lay(array $u, $ma): array
    {
        kiem_vai_tro($u, ['WAREHOUSE_MANAGER', 'PURCHASER']);
        loi(!la_ma($ma), 'NOT_FOUND', 'Không tìm thấy nguyên vật liệu.', 404);
        $r = self::mot(
            'SELECT i.*,n.BangGiaNCC,u.Ten AS unit' .
                ' FROM MatHang i' .
                ' JOIN NguyenVatLieu n ON n.MaMatHang=i.MaBanGhi' .
                ' JOIN DonViTinh u ON u.MaBanGhi=i.MaDonViTinh' .
                " WHERE i.MaBanGhi=? AND i.Loai='MATERIAL' AND i.ConHoatDong=1",
            [(string) $ma]
        );
        loi(!$r, 'NOT_FOUND', 'Không tìm thấy nguyên vật liệu đang hoạt động.', 404);
        return self::trinh_bay($u, $r);
    }

    public static function danh_sach(array $u, array $q = []): array
    {
        kiem_vai_tro($u, ['WAREHOUSE_MANAGER', 'PURCHASER']);
        chi_cac_truong($q, ['q', 'page', 'per_page', 'sort', 'status']);
        $trang = phan_trang($q);
        $dk = ["i.Loai='MATERIAL'", 'i.ConHoatDong=1'];
        $ts = [];
        if (!empty($q['q'])) {
            kiem_chu($q['q'], 'q', 150);
            $dk[] = '(i.Ten LIKE ? OR i.Ma LIKE ?)';
            array_push($ts, '%' . $q['q'] . '%', '%' . $q['q'] . '%');
        }
        $tu =
            ' FROM MatHang i' .
            ' JOIN NguyenVatLieu n ON n.MaMatHang=i.MaBanGhi' .
            ' JOIN DonViTinh u ON u.MaBanGhi=i.MaDonViTinh' .
            ' WHERE ' .
            implode(' AND ', $dk);
        $tong = (int) self::mot('SELECT COUNT(*) AS total' . $tu, $ts)['total'];
        $dong = self::tat_ca(
            'SELECT i.*,n.BangGiaNCC,u.Ten AS unit' . $tu . ' ORDER BY i.Ten LIMIT ? OFFSET ?',
            [...$ts, $trang['per_page'], $trang['offset']]
        );
        return [
            'data' => array_map(fn($r) => self::trinh_bay($u, $r), $dong),
            'meta' => array_merge($trang, [
                'total' => $tong,
                'total_pages' => (int) ceil($tong / $trang['per_page'])
            ])
        ];
    }

    public static function sua(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['WAREHOUSE_MANAGER']);
        chi_cac_truong($b, ['version', 'unit_id', 'reference_price', 'supplier_prices']);
        gia($b['reference_price'] ?? null);
        loi(
            !is_array($b['supplier_prices'] ?? null) ||
                !array_is_list($b['supplier_prices']) ||
                count($b['supplier_prices']) > 100,
            'VALIDATION_ERROR',
            'Bảng giá nhà cung cấp không hợp lệ.'
        );
        $da_co = [];
        foreach ($b['supplier_prices'] as $dong) {
            chi_cac_truong($dong, ['supplier_id', 'unit_price', 'shelf_life_days']);
            loi(
                !la_ma($dong['supplier_id'] ?? null) || in_array((string) $dong['supplier_id'], $da_co, true),
                'VALIDATION_ERROR',
                'Nhà cung cấp không hợp lệ hoặc trùng.'
            );
            $da_co[] = (string) $dong['supplier_id'];
            gia($dong['unit_price'] ?? null);
            if (array_key_exists('shelf_life_days', $dong)) {
                LoHangModel::so_ngay_han($dong['shelf_life_days']);
            }
        }
        loi(!la_ma($b['unit_id'] ?? null), 'VALIDATION_ERROR', 'Đơn vị tính không hợp lệ.');
        self::giao_dich(function () use ($u, $ma, $b, $da_co) {
            self::lay($u, $ma);
            $hang = self::mot('SELECT * FROM MatHang WHERE MaBanGhi=? FOR UPDATE', [(string) $ma]);
            kiem_phien_ban($hang, $b['version'] ?? null);
            loi(
                !self::mot('SELECT MaBanGhi FROM DonViTinh WHERE MaBanGhi=?', [(string) $b['unit_id']]),
                'VALIDATION_ERROR',
                'Đơn vị tính không tồn tại.'
            );
            if ((string) $hang['unit_id'] !== (string) $b['unit_id']) {
                $da_dung = (int) self::mot(
                    'SELECT (SELECT COUNT(*)' .
                        ' FROM ChiTietLo' .
                        ' WHERE MaMatHang=?)+(SELECT COUNT(*)' .
                        ' FROM ChiTietDonMuaHang' .
                        ' WHERE MaMatHang=?)+(SELECT COUNT(*)' .
                        ' FROM ChiTietKeHoachMuaBan' .
                        ' WHERE MaMatHang=?) AS total',
                    [(string) $ma, (string) $ma, (string) $ma]
                )['total'];
                loi(
                    $da_dung > 0,
                    'IN_USE',
                    'nguyên vật liệu đã có chứng từ; không đổi đơn vị để tránh sai số lượng lịch sử.',
                    409
                );
            }
            if ($da_co) {
                $con = self::tat_ca(
                    'SELECT MaBanGhi FROM NhaCungCap WHERE ConHoatDong=1 AND MaBanGhi IN (' .
                        self::dau_hoi($da_co) .
                        ')',
                    $da_co
                );
                loi(
                    count($con) !== count($da_co),
                    'VALIDATION_ERROR',
                    'Nhà cung cấp không tồn tại hoặc ngừng hoạt động.'
                );
            }
            $cu =
                self::mot('SELECT BangGiaNCC FROM NguyenVatLieu WHERE MaMatHang=?', [(string) $ma])[
                    'BangGiaNCC'
                ] ?? [];
            $bang_gia = array_map(function ($r) use ($cu) {
                $so_ngay = null;
                if (array_key_exists('shelf_life_days', $r)) {
                    $so_ngay = LoHangModel::so_ngay_han($r['shelf_life_days']);
                } else {
                    foreach ($cu as $o) {
                        if ((string) $o['supplier_id'] === (string) $r['supplier_id']) {
                            $so_ngay = $o['shelf_life_days'] ?? null;
                            break;
                        }
                    }
                }
                return [
                    'supplier_id' => (string) $r['supplier_id'],
                    'unit_price' => tien(gia($r['unit_price'])),
                    'shelf_life_days' => $so_ngay
                ];
            }, $b['supplier_prices']);
            self::ghi(
                'UPDATE MatHang' .
                    ' SET MaDonViTinh=?,DonGiaThamKhao=?,PhienBan=PhienBan+1' .
                    ' WHERE MaBanGhi=?',
                [(string) $b['unit_id'], tien(gia($b['reference_price'])), (string) $ma]
            );
            self::ghi('UPDATE NguyenVatLieu SET BangGiaNCC=? WHERE MaMatHang=?', [
                ma_hoa_json($bang_gia),
                (string) $ma
            ]);
            self::ghi(
                'INSERT INTO NhatKyHeThong(MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                    'MaYeuCau)' .
                    " VALUES (?,'material-prices',?,'UPDATE',?)",
                [$u['id'], (string) $ma, ma_yeu_cau()]
            );
        });
        return self::lay($u, $ma);
    }
}
