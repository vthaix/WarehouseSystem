<?php
// =============================================================================
// LÔ HÀNG NGUYÊN VẬT LIỆU (UC-07.1 ghi nhận lô theo đơn mua; sửa ngày / xóa lô chưa QC)
//   Giống src/modules/warehouse/LotService.js. Không dùng trigger: đầu lô (LoHang) được thêm trước
//   rồi mới thêm dòng lô (ChiTietLo).
// =============================================================================

class LoHangModel extends ModelCoSo
{
    /**
     * Thêm một dòng ChiTietLo (cột tiếng Việt => giá trị) và trả về mã vừa thêm.
     * Thay trigger cũ TaoHeaderLoTuongThich: lô chưa có đầu lô (MaLoHang) thì thêm LoHang trùng mã lô trước,
     * loại THANH_PHAM nếu lô thuộc kế hoạch sản xuất, ngược lại NGUYEN_VAT_LIEU.
     */
    public static function them_chi_tiet_lo(array $cot): string
    {
        if (($cot['MaLoHang'] ?? null) === null) {
            $cot['MaLoHang'] = self::ghi('INSERT INTO LoHang (Ma,LoaiLo) VALUES (?,?)', [
                $cot['Ma'],
                ($cot['MaKeHoachSanXuat'] ?? null) === null ? 'NGUYEN_VAT_LIEU' : 'THANH_PHAM'
            ]);
        }
        return self::ghi(
            'INSERT INTO ChiTietLo (' .
                implode(',', array_keys($cot)) .
                ') VALUES (' .
                self::dau_hoi($cot) .
                ')',
            array_values($cot)
        );
    }

    /** Hạn dùng NCC phải là số ngày nguyên từ 1 đến 36.500 (giống supplier-terms days). */
    public static function so_ngay_han($v): int
    {
        loi(
            !is_numeric($v) || (int) $v != $v || (int) $v < 1 || (int) $v > 36500,
            'VALIDATION_ERROR',
            'Hạn dùng NCC phải là số ngày nguyên từ 1 đến 36.500.'
        );
        return (int) $v;
    }

    /** Ngày sản xuất + số ngày hạn dùng → hạn sử dụng. */
    public static function han_dung(string $ngay_sx, $so_ngay): string
    {
        kiem_ngay($ngay_sx, 'manufactured_date');
        return (new DateTime($ngay_sx . ' 00:00:00', new DateTimeZone('UTC')))
            ->modify('+' . self::so_ngay_han($so_ngay) . ' day')
            ->format('Y-m-d');
    }

    /** Ngày thực tế (đã xảy ra): không được sau hôm nay. */
    public static function ngay_thuc_te($v, string $truong): string
    {
        kiem_ngay($v, $truong);
        loi($v > hom_nay(), 'VALIDATION_ERROR', 'Ngày thực tế không được ở tương lai.', 422, [
            $truong => ['Không được sau ngày hôm nay']
        ]);
        return $v;
    }

    /** Ghi nhận lô: gửi nhiều dòng (lines) thì tạo một đầu lô chung cho cả nhà cung cấp. */
    public static function tao(array $u, $b): array
    {
        kiem_vai_tro($u, ['WAREHOUSE_MANAGER']);
        $b = array_merge(is_array($b) ? $b : [], ['code' => 'AUTO']);
        if (!array_key_exists('lines', $b)) {
            $ma = self::giao_dich(fn() => self::tao_mot_dong($u, $b, false));
            return DuLieuDanhMucModel::lay('lots', $ma);
        }
        chi_cac_truong($b, ['code', 'lines']);
        kiem_chu($b['code'], 'code', 50);
        loi(
            !is_array($b['lines']) || !array_is_list($b['lines']) || !$b['lines'] || count($b['lines']) > 100,
            'VALIDATION_ERROR',
            'Lô cần từ 1 đến 100 dòng.'
        );
        [$ma_dau_lo, $ma_chu] = self::giao_dich(function () use ($u, $b) {
            $dau = self::mot(
                'SELECT COALESCE(l.MaNhaCungCap,p.MaNhaCungCap) AS supplier_id' .
                    ' FROM ChiTietDonMuaHang l' .
                    ' JOIN DonMuaHang p ON p.MaBanGhi=l.MaDonMuaHang' .
                    ' WHERE l.MaBanGhi=?',
                [(string) ($b['lines'][0]['purchase_order_line_id'] ?? '')]
            );
            loi(!$dau, 'NOT_FOUND', 'Không tìm thấy đơn mua.');
            $ma_chu = MaChungTuModel::ma_theo_bo_dem(
                'LoHang',
                'LO-NVL',
                MaChungTuModel::ten_nha_cung_cap($dau['supplier_id'])
            );
            $ma_dau_lo = self::ghi("INSERT INTO LoHang (Ma,LoaiLo) VALUES (?,'NGUYEN_VAT_LIEU')", [
                trim($ma_chu)
            ]);
            $ncc = null;
            foreach ($b['lines'] as $i => $dong) {
                chi_cac_truong($dong, [
                    'purchase_order_line_id',
                    'received_quantity',
                    'manufactured_date',
                    'expiry_date'
                ]);
                $nguon = self::mot(
                    'SELECT COALESCE(l.MaNhaCungCap,p.MaNhaCungCap) AS supplier_id' .
                        ' FROM ChiTietDonMuaHang l' .
                        ' JOIN DonMuaHang p ON p.MaBanGhi=l.MaDonMuaHang' .
                        ' WHERE l.MaBanGhi=? FOR UPDATE',
                    [(string) ($dong['purchase_order_line_id'] ?? '')]
                );
                loi(
                    !$nguon || ($ncc && (string) $ncc !== (string) $nguon['supplier_id']),
                    'VALIDATION_ERROR',
                    'Các dòng lô phải cùng nhà cung cấp.'
                );
                $ncc = $nguon['supplier_id'];
                self::tao_mot_dong(
                    $u,
                    array_merge($dong, [
                        'code' => substr($ma_chu, 0, 40) . '-' . ($i + 1),
                        'lot_header_id' => (string) $ma_dau_lo
                    ]),
                    true
                );
            }
            return [$ma_dau_lo, $ma_chu];
        });
        $dong = self::tat_ca('SELECT * FROM ChiTietLo WHERE MaLoHang=? ORDER BY MaBanGhi', [$ma_dau_lo]);
        return [
            'id' => (string) $ma_dau_lo,
            'code' => $ma_chu,
            'lot_header_id' => (string) $ma_dau_lo,
            'lines' => array_map(
                fn($r) => array_merge($r, [
                    'id' => (string) $r['id'],
                    'lot_header_id' => (string) $r['lot_header_id']
                ]),
                $dong
            )
        ];
    }

    /** Một dòng lô theo một dòng đơn mua. $trong_dau_lo: đã có đầu lô chung (gửi nhiều dòng). */
    private static function tao_mot_dong(array $u, array $b, bool $trong_dau_lo): string
    {
        chi_cac_truong(
            $b,
            array_merge(
                [
                    'code',
                    'item_id',
                    'purchase_order_id',
                    'purchase_order_line_id',
                    'received_quantity',
                    'manufactured_date',
                    'expiry_date'
                ],
                $trong_dau_lo ? ['lot_header_id'] : []
            )
        );
        kiem_chu($b['code'] ?? null, 'code', 50);
        loi(!la_ma($b['purchase_order_line_id'] ?? null), 'VALIDATION_ERROR', 'Dòng đơn mua không hợp lệ.');
        if (array_key_exists('item_id', $b)) {
            loi(!la_ma($b['item_id']), 'VALIDATION_ERROR', 'Mặt hàng không hợp lệ.');
        }
        if (array_key_exists('purchase_order_id', $b)) {
            loi(!la_ma($b['purchase_order_id']), 'VALIDATION_ERROR', 'Đơn mua không hợp lệ.');
        }
        so_luong($b['received_quantity'] ?? null);
        if (!empty($b['manufactured_date'])) {
            self::ngay_thuc_te($b['manufactured_date'], 'manufactured_date');
        }
        if (!empty($b['expiry_date'])) {
            kiem_ngay($b['expiry_date'], 'expiry_date', true);
        }
        loi(
            !empty($b['expiry_date']) &&
                !empty($b['manufactured_date']) &&
                $b['expiry_date'] < $b['manufactured_date'],
            'VALIDATION_ERROR',
            'Hạn sử dụng trước ngày sản xuất.'
        );

        $dong = self::mot(
            'SELECT l.*,p.TrangThai AS purchase_status,COALESCE(l.MaNhaCungCap,' .
                'p.MaNhaCungCap) AS receiving_supplier_id,i.Loai AS item_kind,i.Ten AS item_name' .
                ' FROM ChiTietDonMuaHang l' .
                ' JOIN DonMuaHang p ON p.MaBanGhi=l.MaDonMuaHang' .
                ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                ' WHERE l.MaBanGhi=? FOR UPDATE',
            [(string) $b['purchase_order_line_id']]
        );
        loi(!$dong, 'NOT_FOUND', 'Không tìm thấy dòng đơn mua.', 404);
        // Hạn dùng tính theo số ngày của dòng đơn mua, hoặc theo bảng giá nhà cung cấp.
        $bang_gia = self::mot('SELECT BangGiaNCC FROM NguyenVatLieu WHERE MaMatHang=?', [
            (string) $dong['item_id']
        ]);
        $gia_ncc = null;
        foreach ($bang_gia['BangGiaNCC'] ?? [] as $g) {
            if ((string) $g['supplier_id'] === (string) $dong['receiving_supplier_id']) {
                $gia_ncc = $g;
                break;
            }
        }
        $so_ngay = $dong['SoNgayHanDung'] ?? ($gia_ncc['shelf_life_days'] ?? null);
        if ($so_ngay) {
            $b['manufactured_date'] = $b['manufactured_date'] ?? null ?: hom_nay();
            $b['expiry_date'] = self::han_dung($b['manufactured_date'], $so_ngay);
            loi($b['expiry_date'] < hom_nay(), 'LOT_EXPIRED', 'Lô đã hết hạn theo thông tin NVL/NCC.');
        }
        loi(
            !empty($b['purchase_order_id']) &&
                (string) $b['purchase_order_id'] !== (string) $dong['purchase_order_id'],
            'VALIDATION_ERROR',
            'Dòng không thuộc đơn mua.'
        );
        loi(
            !empty($b['item_id']) && (string) $b['item_id'] !== (string) $dong['item_id'],
            'VALIDATION_ERROR',
            'Mặt hàng không khớp dòng đơn mua.'
        );
        loi(
            $dong['item_kind'] !== 'MATERIAL' ||
                !in_array($dong['purchase_status'], ['PENDING', 'PARTIALLY_RECEIVED'], true),
            'INVALID_STATE',
            'Đơn mua không thể nhận lô nguyên liệu.',
            409
        );
        // Không nhận quá lượng đơn mua (tính cả phần đã thực kiểm theo kế hoạch).
        $da_nhan = so_luong(
            (string) self::mot(
                'SELECT COALESCE(SUM(SoLuongNhan),0) AS so' .
                    ' FROM ChiTietLo' .
                    ' WHERE MaChiTietDonMuaHang=?',
                [(string) $dong['id']]
            )['so'],
            false
        );
        $da_kiem = so_luong(
            (string) self::mot(
                'SELECT COALESCE(SUM(IF(MaLo IS NULL,ThucNhan,SoLoi)),0) AS so' .
                    ' FROM ThucKiemKeHoachMua' .
                    ' WHERE MaDongDonMua=?',
                [(string) $dong['id']]
            )['so'],
            false
        );
        loi(
            $da_nhan + $da_kiem + so_luong($b['received_quantity']) > so_luong((string) $dong['quantity']),
            'SOURCE_LIMIT_EXCEEDED',
            $dong['item_name'] .
                ': đơn mua ' .
                hien_so(thap_phan(so_luong((string) $dong['quantity']))) .
                ', đã ghi nhận ' .
                hien_so(thap_phan($da_nhan + $da_kiem)) .
                '. Không tạo thêm lô cho lượng đã ghi nhận. Tải lại lượng còn được nhận trước khi lưu.'
        );
        $ten_ncc = MaChungTuModel::ten_nha_cung_cap($dong['receiving_supplier_id']);
        $b['code'] = MaChungTuModel::ma_theo_bo_dem('ChiTietLo', 'NVL', $ten_ncc . '-' . $dong['item_name']);
        if (!$trong_dau_lo) {
            $b['lot_header_id'] = (int) self::ghi(
                "INSERT INTO LoHang(Ma,LoaiLo) VALUES (?,'NGUYEN_VAT_LIEU')",
                [MaChungTuModel::ma_theo_bo_dem('LoHang', 'LO-NVL', $ten_ncc)]
            );
        }
        $ma = self::ghi(
            'INSERT INTO ChiTietLo (Ma,MaMatHang,MaChiTietDonMuaHang,MaKeHoachSanXuat,NgaySanXuat,' .
                'HanSuDung,SoLuongNhan,TrangThaiKiemTra,PhienBan,MaLoHang)' .
                " VALUES (?,?,?,NULL,?,?,?,'PENDING',1,?)",
            [
                trim($b['code']),
                (string) $dong['item_id'],
                (string) $dong['id'],
                $b['manufactured_date'] ?? null ?: null,
                $b['expiry_date'] ?? null ?: null,
                $b['received_quantity'],
                $b['lot_header_id'] ?? null ?: null
            ]
        );
        self::ghi(
            'INSERT INTO NhatKyHeThong (MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                'DuLieuSau,MaYeuCau)' .
                " VALUES (?,'lots',?,'CREATE',?,?)",
            [$u['id'], $ma, ma_hoa_json($b), ma_yeu_cau()]
        );
        return $ma;
    }

    /** Sửa ngày sản xuất / hạn dùng của lô chưa QC. */
    public static function sua(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['WAREHOUSE_MANAGER']);
        loi(!la_ma($ma), 'NOT_FOUND', 'Không tìm thấy lô.', 404);
        chi_cac_truong($b, ['version', 'manufactured_date', 'expiry_date']);
        loi(!is_int($b['version'] ?? null), 'VALIDATION_ERROR', 'Thiếu phiên bản lô.');
        loi(
            !array_key_exists('manufactured_date', $b) && !array_key_exists('expiry_date', $b),
            'VALIDATION_ERROR',
            'Không có nội dung cần sửa.'
        );
        if (!empty($b['manufactured_date'])) {
            self::ngay_thuc_te($b['manufactured_date'], 'manufactured_date');
        }
        if (!empty($b['expiry_date'])) {
            kiem_ngay($b['expiry_date'], 'expiry_date', true);
        }
        self::giao_dich(function () use ($u, $ma, $b) {
            $lo = self::mot('SELECT * FROM ChiTietLo WHERE MaBanGhi=? FOR UPDATE', [(string) $ma]);
            loi(!$lo, 'NOT_FOUND', 'Không tìm thấy lô.', 404);
            kiem_phien_ban($lo, $b['version']);
            loi($lo['qc_status'] !== 'PENDING', 'INVALID_STATE', 'Lô đã có kết quả QC.', 409);
            $ngay = $b['manufactured_date'] ?? $lo['manufactured_date'];
            $han = $b['expiry_date'] ?? $lo['expiry_date'];
            // Giữ đúng cách so của bản Node: ngày lấy từ CSDL bị đổi thành chữ kiểu "Wed Nov 25"
            // trước khi so, nên khi chỉ sửa một trong hai ngày có thể báo sai. Đã ghi nhận để sửa cả hai bản.
            $chu = fn($v, $tu_csdl) => $tu_csdl
                ? (new DateTime(substr((string) $v, 0, 10), new DateTimeZone('UTC')))->format('D M d')
                : substr((string) $v, 0, 10);
            loi(
                $ngay &&
                    $han &&
                    $chu($han, !isset($b['expiry_date'])) < $chu($ngay, !isset($b['manufactured_date'])),
                'VALIDATION_ERROR',
                'Hạn sử dụng trước ngày sản xuất.'
            );
            self::ghi('UPDATE ChiTietLo SET NgaySanXuat=?,HanSuDung=?,PhienBan=PhienBan+1 WHERE MaBanGhi=?', [
                $ngay ? substr((string) $ngay, 0, 10) : null,
                $han ? substr((string) $han, 0, 10) : null,
                (string) $ma
            ]);
            self::ghi(
                'INSERT INTO NhatKyHeThong (MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                    'DuLieuTruoc,DuLieuSau,MaYeuCau)' .
                    " VALUES (?,'lots',?,'UPDATE',?,?,?)",
                [$u['id'], (string) $ma, ma_hoa_json($lo), ma_hoa_json($b), ma_yeu_cau()]
            );
        });
        return DuLieuDanhMucModel::lay('lots', $ma);
    }

    /** Xóa lô ghi nhận nhầm (chưa QC). */
    public static function xoa(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['WAREHOUSE_MANAGER']);
        loi(!la_ma($ma), 'NOT_FOUND', 'Không tìm thấy lô.', 404);
        chi_cac_truong($b ?: [], ['version']);
        self::giao_dich(function () use ($u, $ma, $b) {
            $lo = self::mot('SELECT * FROM ChiTietLo WHERE MaBanGhi=? FOR UPDATE', [(string) $ma]);
            loi(!$lo, 'NOT_FOUND', 'Không tìm thấy lô.', 404);
            kiem_phien_ban($lo, $b['version'] ?? null);
            loi($lo['qc_status'] !== 'PENDING', 'INVALID_STATE', 'Lô đã qua QC.', 409);
            self::ghi('DELETE FROM ChiTietLo WHERE MaBanGhi=?', [(string) $ma]);
            self::ghi(
                'INSERT INTO NhatKyHeThong (MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                    'DuLieuTruoc,MaYeuCau)' .
                    " VALUES (?,'lots',?,'DELETE',?,?)",
                [$u['id'], (string) $ma, ma_hoa_json($lo), ma_yeu_cau()]
            );
        });
        return ['id' => (string) $ma, 'deleted' => true];
    }
}
