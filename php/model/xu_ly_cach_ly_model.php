<?php
// =============================================================================
// XỬ LÝ HÀNG CÁCH LY (UC-17, loại QUARANTINE_DISPOSITION) — giống src/modules/exceptions/quarantine.js
//   Phương án cho một dòng QC, phân bổ theo từng vị trí trong kho:
//     QUARANTINE      đưa hàng đang dùng được vào khu cách ly (cần tái kiểm KHÔNG đạt)
//     RELEASE         đưa hàng cách ly trở lại dùng được (cần tái kiểm đạt, trừ hàng khách trả)
//     SCRAP           hủy hàng cách ly
//     RETURN_SUPPLIER trả nhà cung cấp (chỉ hàng có dòng mua gốc)
//   Áp dụng thì trừ / cộng tồn từng vị trí, ghi biến động kho và bù lại kết quả QC khi cần.
// =============================================================================

class XuLyCachLyModel extends ModelCoSo
{
    private static function la_ma_js($v): bool
    {
        return preg_match('/^[1-9]\d*$/', chuoi_js($v)) === 1;
    }

    private static function luong($v, bool $duong = false): int
    {
        return so_luong(chuoi_js($v), $duong);
    }

    private static function kiem_tra($b): void
    {
        loi(
            ($b['quarantine'] ?? null) !== true ||
                !self::la_ma_js($b['qc_inspection_line_id'] ?? null) ||
                co_gia_tri($b['stocktake_line_id'] ?? null) ||
                !in_array($b['action'] ?? null, ['SCRAP', 'RELEASE', 'QUARANTINE', 'RETURN_SUPPLIER'], true),
            'VALIDATION_ERROR',
            'Chọn dòng QC và phương án xử lý cách ly hợp lệ.'
        );
        $so = so_luong($b['quantity'] ?? null);
        $pb = $b['allocations'] ?? null;
        loi(
            !is_array($pb) || !array_is_list($pb) || !$pb || count($pb) > 100,
            'VALIDATION_ERROR',
            'Chọn 1–100 vị trí hàng cách ly.'
        );
        $tong = 0;
        $da_co = [];
        foreach ($pb as $l) {
            chi_cac_truong($l, ['location_id', 'quantity']);
            loi(
                !self::la_ma_js($l['location_id'] ?? null) ||
                    in_array(chuoi_js($l['location_id']), $da_co, true),
                'VALIDATION_ERROR',
                'Vị trí không hợp lệ hoặc trùng.'
            );
            $da_co[] = chuoi_js($l['location_id']);
            $tong += so_luong($l['quantity'] ?? null);
        }
        loi($tong !== $so, 'VALIDATION_ERROR', 'Tổng phân bổ phải bằng lượng đề xuất.');
    }

    /** Dòng QC nguồn: phải đã có kết luận; hàng khách trả phải đã nhận vào kho. */
    private static function nguon($ma_dong): array
    {
        $l = self::mot(
            'SELECT q.*,r.Ma AS inspection_code,r.TrangThai AS inspection_status,l.Ma AS lot_code,' .
                'l.HanSuDung,l.MaChiTietDonMuaHang,h.HuongTra,h.TrangThaiTra' .
                ' FROM ChiTietKetQuaKiemTraQCAC q' .
                ' JOIN KetQuaKiemTraQCAC r ON r.MaBanGhi=q.MaPhieuKiemTraChatLuong' .
                ' JOIN ChiTietLo l ON l.MaBanGhi=q.MaChiTietLo' .
                ' JOIN LoHang h ON h.MaBanGhi=l.MaLoHang' .
                ' WHERE q.MaBanGhi=? FOR UPDATE',
            [$ma_dong]
        );
        loi(
            !$l ||
                $l['inspection_status'] !== 'RECORDED' ||
                ($l['return_direction'] === 'KHACH_HANG' && $l['return_status'] !== 'POSTED'),
            'INVALID_STATE',
            'Nguồn phải có kết luận QC; hàng khách trả phải đã nhận.',
            409
        );
        return $l;
    }

    /** Lượng đề xuất (cộng các đề xuất cùng loại còn hiệu lực) không vượt lượng đạt / lỗi của dòng QC. */
    private static function suc_chua(array $l, string $hanh_dong, int $so, $tru = null): void
    {
        $khach = $l['return_direction'] === 'KHACH_HANG';
        $dk = $khach
            ? "HanhDong=? AND TrangThai<>'REJECTED'"
            : ($hanh_dong === 'QUARANTINE'
                ? "HanhDong=? AND TrangThai IN ('PENDING_APPROVAL','APPROVED')"
                : "((HanhDong IN ('SCRAP','RETURN_SUPPLIER') AND TrangThai<>'REJECTED') OR (HanhDong='RELEASE' AND TrangThai IN ('PENDING_APPROVAL','APPROVED')))");
        $ts = array_merge([(string) $l['id']], $khach || $hanh_dong === 'QUARANTINE' ? [$hanh_dong] : [], [
            dau_tien($tru, 0)
        ]);
        $da = self::mot(
            'SELECT COALESCE(SUM(SoLuong),0) SoLuong' .
                ' FROM BanDeXuatXuLyNgoaiLe' .
                " WHERE MaChiTietKiemTraChatLuong=? AND Kieu='QUARANTINE_DISPOSITION' AND " .
                $dk .
                ' AND MaBanGhi<>?',
            $ts
        );
        $gioi_han = self::luong(
            $hanh_dong === 'QUARANTINE' || ($khach && $hanh_dong === 'RELEASE')
                ? $l['passed_quantity']
                : $l['failed_quantity']
        );
        loi(
            $so + self::luong($da['quantity']) > $gioi_han,
            'SOURCE_LIMIT_EXCEEDED',
            $hanh_dong === 'RELEASE'
                ? 'Vượt lượng QC đạt chưa giải phóng.'
                : 'Vượt lượng QC lỗi chưa loại bỏ.',
            409
        );
    }

    /** Lượng đang giữ chỗ cho việc xuất chưa ghi sổ tại một vị trí. */
    private static function dang_giu($ma_lo, $ma_vi_tri): int
    {
        $r = self::mot(
            'SELECT COALESCE(SUM(a.SoLuong-a.SoLuongDaGhi),0) SoLuong' .
                ' FROM PhanCongKho a' .
                ' JOIN CongViec t ON t.MaBanGhi=a.MaCongViec' .
                " WHERE a.MaChiTietLo=? AND a.MaViTriKho=? AND a.NhomChatLuong='AVAILABLE'" .
                " AND t.LoaiCongViec='WAREHOUSE_OUT' AND t.TrangThai<>'CANCELLED'",
            [(string) $ma_lo, (string) $ma_vi_tri]
        );
        return self::luong($r['quantity']);
    }

    private static function bien_dong(array $u, array $r, array $l, array $a, int $so, string $nhom): void
    {
        self::ghi(
            'INSERT INTO BienDongKho(MaChiTietLo,MaViTriKho,NhomChatLuong,BienDongSoLuong,' .
                'MaDeXuatXuLy,NgayGhiSo,MaNguoiTao,KhoaNghiepVu)' .
                ' VALUES (?,?,?,?,?,UTC_TIMESTAMP(6),?,?)',
            [
                (string) $l['lot_id'],
                (string) $a['location_id'],
                $nhom,
                thap_phan($so),
                (string) $r['id'],
                $u['id'],
                'quarantine-' . $r['id'] . '-' . $a['location_id'] . '-' . $nhom
            ]
        );
    }

    public static function tao(array $u, $b): array
    {
        kiem_vai_tro($u, ['WAREHOUSE_MANAGER']);
        self::kiem_tra($b);
        $ma = self::giao_dich(function () use ($u, $b) {
            $l = self::nguon($b['qc_inspection_line_id']);
            loi(
                $b['action'] === 'QUARANTINE' && $l['return_direction'] === 'KHACH_HANG',
                'INVALID_STATE',
                'Hàng khách trả dùng kết luận QC và luồng cách ly hiện có.',
                409
            );
            loi(
                $b['action'] === 'RETURN_SUPPLIER' &&
                    (!co_gia_tri($l['purchase_order_line_id']) || $l['return_direction'] === 'KHACH_HANG'),
                'INVALID_STATE',
                'Chỉ trả NCC hàng có dòng mua gốc.',
                409
            );
            self::suc_chua($l, $b['action'], so_luong($b['quantity']));
            foreach ($b['allocations'] as $a) {
                $nhom = $b['action'] === 'QUARANTINE' ? 'AVAILABLE' : 'QUARANTINE';
                $ton = self::mot(
                    'SELECT b.SoLuong' .
                        ' FROM TonKho b' .
                        ' WHERE b.MaChiTietLo=? AND b.MaViTriKho=? AND b.NhomChatLuong=? FOR UPDATE',
                    [(string) $l['lot_id'], $a['location_id'], $nhom]
                );
                $da_de_xuat = self::mot(
                    'SELECT COALESCE(SUM(a.SoLuong),0) SoLuong' .
                        ' FROM PhanBoXuLy a' .
                        ' JOIN BanDeXuatXuLyNgoaiLe p ON p.MaBanGhi=a.MaDeXuatXuLy' .
                        ' JOIN ChiTietKetQuaKiemTraQCAC q ON q.MaBanGhi=p.MaChiTietKiemTraChatLuong' .
                        " WHERE q.MaChiTietLo=? AND a.MaViTriKho=? AND p.Kieu='QUARANTINE_DISPOSITION'" .
                        " AND p.TrangThai IN ('PENDING_APPROVAL','APPROVED') AND (p.HanhDong='QUARANTINE')=?",
                    [(string) $l['lot_id'], $a['location_id'], $b['action'] === 'QUARANTINE' ? 1 : 0]
                );
                $giu = $b['action'] === 'QUARANTINE' ? self::dang_giu($l['lot_id'], $a['location_id']) : 0;
                loi(
                    !$ton ||
                        so_luong($a['quantity']) + self::luong($da_de_xuat['quantity']) + $giu >
                            self::luong($ton['quantity']),
                    'SOURCE_LIMIT_EXCEEDED',
                    'Vượt lượng cách ly còn có thể đề xuất tại vị trí.',
                    409
                );
            }
            // UC-17: xác định chủ xưởng phê duyệt từ lô hàng.
            $xuong = XuLyNgoaiLeModel::xuong_duyet(
                ['qc_inspection_line_id' => $b['qc_inspection_line_id']],
                $u['id']
            );
            $ma = self::ghi(
                'INSERT INTO BanDeXuatXuLyNgoaiLe(Ma,Kieu,MaChiTietKiemTraChatLuong,MaXuong,' .
                    'MaNguoiTao,HanhDong,SoLuong,LyDo,GhiChuXuLy,TrangThai,PhienBan)' .
                    " VALUES (?,'QUARANTINE_DISPOSITION',?,?,?,?,?,?,?,'PENDING_APPROVAL',1)",
                [
                    MaChungTuModel::ma_theo_bo_dem('BanDeXuatXuLyNgoaiLe', 'XU-LY-HANG', 'KHO'),
                    $b['qc_inspection_line_id'],
                    $xuong,
                    $u['id'],
                    $b['action'],
                    thap_phan(so_luong($b['quantity'])),
                    $b['reason'],
                    $b['resolution_note']
                ]
            );
            XuLyNgoaiLeModel::bao_nguoi_duyet($ma, $xuong, $u['id']);
            foreach ($b['allocations'] as $a) {
                self::ghi('INSERT INTO PhanBoXuLy(MaDeXuatXuLy,MaViTriKho,SoLuong) VALUES (?,?,?)', [
                    $ma,
                    $a['location_id'],
                    thap_phan(so_luong($a['quantity']))
                ]);
            }
            XuLyNgoaiLeModel::nhat_ky($u, $ma, 'CREATE_QUARANTINE');
            return $ma;
        });
        return XuLyNgoaiLeModel::chi_tiet($u, $ma);
    }

    /** Áp dụng đề xuất cách ly đã duyệt (trong giao dịch của XuLyNgoaiLeModel::ap_dung). */
    public static function ap_dung(array $u, array $r): void
    {
        $l = self::nguon($r['qc_inspection_line_id']);
        $so = self::luong($r['quantity'], true);
        self::suc_chua($l, $r['action'], $so, $r['id']);
        loi(
            !in_array($r['action'], ['RELEASE', 'SCRAP', 'QUARANTINE', 'RETURN_SUPPLIER'], true),
            'INVALID_STATE',
            'Phương án cách ly không hợp lệ.',
            409
        );
        loi(
            $r['action'] === 'RETURN_SUPPLIER' &&
                (!co_gia_tri($l['purchase_order_line_id']) || $l['return_direction'] === 'KHACH_HANG'),
            'INVALID_STATE',
            'Chỉ trả NCC hàng có dòng mua gốc.',
            409
        );
        $bu_qc =
            $r['action'] === 'QUARANTINE' ||
            ($r['action'] === 'RELEASE' && $l['return_direction'] !== 'KHACH_HANG');
        if ($bu_qc) {
            $kiem = self::mot(
                'SELECT * FROM TaiKiemChatLuong WHERE MaDeXuatXuLy=? ORDER BY MaBanGhi DESC LIMIT 1',
                [(string) $r['id']]
            );
            $can = $r['action'] === 'QUARANTINE' ? 'FAILED' : 'PASSED';
            loi(
                !$kiem || $kiem['KetLuan'] !== $can || self::luong($kiem['quantity'], true) !== $so,
                'REINSPECTION_REQUIRED',
                'Cần QC xác nhận đúng lượng và kết luận xử lý.',
                409
            );
        }
        if ($r['action'] === 'RELEASE') {
            loi(
                co_gia_tri($l['expiry_date']) && substr($l['expiry_date'], 0, 10) < hom_nay(),
                'LOT_EXPIRED',
                'Không giải phóng hàng đã hết hạn.',
                409
            );
        }
        $pb = self::tat_ca(
            'SELECT a.*,l.MaKho,l.ConHoatDong AS location_active' .
                ' FROM PhanBoXuLy a' .
                ' JOIN ViTriKho l ON l.MaBanGhi=a.MaViTriKho' .
                ' WHERE a.MaDeXuatXuLy=?' .
                ' ORDER BY a.MaViTriKho FOR UPDATE',
            [(string) $r['id']]
        );
        loi(
            array_sum(array_map(fn($a) => self::luong($a['quantity'], true), $pb)) !== $so,
            'INVALID_STATE',
            'Phân bổ không khớp đề xuất.',
            409
        );
        $kho = array_values(array_unique(array_map(fn($a) => chuoi_js($a['warehouse_id']), $pb)));
        usort($kho, fn($x, $y) => strlen($x) !== strlen($y) ? strlen($x) <=> strlen($y) : strcmp($x, $y));
        foreach ($kho as $ma_kho) {
            $k = self::mot('SELECT MaBanGhi,ConHoatDong FROM Kho WHERE MaBanGhi=? FOR UPDATE', [$ma_kho]);
            loi(!$k || !co_gia_tri($k['is_active']), 'INVALID_STATE', 'Kho không hoạt động.', 409);
            $dang_kiem = self::mot(
                'SELECT COUNT(*) total' .
                    ' FROM PhieuKiemKe w' .
                    ' JOIN DotKiemKe s ON s.MaBanGhi=w.MaDotKiemKe' .
                    " WHERE w.MaKho=? AND s.LoaiDot='COUNT' AND w.TrangThai IN ('COUNTING','COMPLETED')" .
                    " AND s.TrangThai<>'CLOSED'",
                [$ma_kho]
            );
            loi((int) $dang_kiem['total'] > 0, 'WAREHOUSE_FROZEN', 'Kho đang kiểm kê.', 409);
        }
        foreach ($pb as $a) {
            loi(!co_gia_tri($a['location_active']), 'INVALID_STATE', 'Vị trí không hoạt động.', 409);
            $nhom_nguon = $r['action'] === 'QUARANTINE' ? 'AVAILABLE' : 'QUARANTINE';
            $ton = self::mot(
                'SELECT *' .
                    ' FROM TonKho' .
                    ' WHERE MaChiTietLo=? AND MaViTriKho=? AND NhomChatLuong=? FOR UPDATE',
                [(string) $l['lot_id'], (string) $a['location_id'], $nhom_nguon]
            );
            $sl = self::luong($a['quantity'], true);
            loi(
                !$ton || self::luong($ton['quantity']) < $sl,
                'SOURCE_LIMIT_EXCEEDED',
                'Tồn cách ly không đủ.',
                409
            );
            if ($r['action'] === 'QUARANTINE') {
                loi(
                    self::luong($ton['quantity']) - $sl < self::dang_giu($l['lot_id'], $a['location_id']),
                    'RESERVATION_CONFLICT',
                    'Cần giải phóng phân công trước khi cách ly lượng đã giữ chỗ.',
                    409
                );
            }
            self::ghi('UPDATE TonKho SET SoLuong=?,PhienBan=PhienBan+1 WHERE MaBanGhi=?', [
                thap_phan(self::luong($ton['quantity']) - $sl),
                (string) $ton['id']
            ]);
            self::bien_dong($u, $r, $l, $a, -$sl, $nhom_nguon);
            if (in_array($r['action'], ['QUARANTINE', 'RELEASE'], true)) {
                $nhom_dich = $r['action'] === 'QUARANTINE' ? 'QUARANTINE' : 'AVAILABLE';
                self::ghi(
                    'INSERT INTO TonKho(MaChiTietLo,MaViTriKho,NhomChatLuong,SoLuong,PhienBan)' .
                        ' VALUES (?,?,?,?,1)' .
                        ' ON DUPLICATE KEY UPDATE SoLuong=SoLuong+VALUES(SoLuong),PhienBan=PhienBan+1',
                    [(string) $l['lot_id'], (string) $a['location_id'], $nhom_dich, thap_phan($sl)]
                );
                self::bien_dong($u, $r, $l, $a, $sl, $nhom_dich);
            }
        }
        if ($r['action'] === 'RETURN_SUPPLIER') {
            $dau_lo = self::ghi("INSERT INTO LoHang(Ma,LoaiLo,HuongTra,GhiChu) VALUES (?,'TRA_VE','NCC',?)", [
                MaChungTuModel::ma_lo_tra_ncc($l['lot_id']),
                $r['resolution_note']
            ]);
            self::ghi(
                'INSERT INTO ChiTietLoTraVe(MaLoHang,MaChiTietLoGoc,SoLuong,MaDeXuatXuLy)' .
                    ' VALUES (?,?,?,?)',
                [$dau_lo, (string) $l['lot_id'], $r['quantity'], (string) $r['id']]
            );
        }
        if ($bu_qc) {
            // Cách ly: chuyển lượng đạt thành lỗi; giải phóng: ngược lại. Lưu bản trước / sau của kết quả QC.
            $kq = self::mot('SELECT * FROM KetQuaKiemTraQCAC WHERE MaBanGhi=? FOR UPDATE', [
                (string) $l['qc_inspection_id']
            ]);
            $truoc = self::tat_ca(
                'SELECT *' .
                    ' FROM ChiTietKetQuaKiemTraQCAC' .
                    ' WHERE MaPhieuKiemTraChatLuong=?' .
                    ' ORDER BY MaBanGhi FOR UPDATE',
                [(string) $kq['id']]
            );
            $doi = $r['action'] === 'QUARANTINE' ? -$so : $so;
            $dat = self::luong($l['passed_quantity']) + $doi;
            $loi = self::luong($l['failed_quantity']) - $doi;
            loi($dat < 0 || $loi < 0, 'SOURCE_LIMIT_EXCEEDED', 'Kết luận QC không đủ lượng để bù.', 409);
            self::ghi(
                'UPDATE ChiTietKetQuaKiemTraQCAC' .
                    ' SET SoLuongDat=?,SoLuongLoi=?,Loi=?' .
                    ' WHERE MaBanGhi=?',
                [thap_phan($dat), thap_phan($loi), $loi > 0 ? $r['reason'] : $l['issue'], (string) $l['id']]
            );
            $sau = self::tat_ca(
                'SELECT *' .
                    ' FROM ChiTietKetQuaKiemTraQCAC' .
                    ' WHERE MaPhieuKiemTraChatLuong=?' .
                    ' ORDER BY MaBanGhi',
                [(string) $kq['id']]
            );
            self::ghi(
                'INSERT INTO ChungTuBuQC(MaKetQuaKiemTra,PhienBanGoc,MaNguoiTao,LyDo,DuLieuTruoc,' .
                    'DuLieuSau)' .
                    ' VALUES (?,?,?,?,?,?)',
                [
                    (string) $kq['id'],
                    $kq['version'],
                    $u['id'],
                    $r['code'] . ': ' . $r['reason'],
                    ma_hoa_json($truoc),
                    ma_hoa_json($sau)
                ]
            );
            self::ghi('UPDATE KetQuaKiemTraQCAC SET PhienBan=PhienBan+1 WHERE MaBanGhi=?', [
                (string) $kq['id']
            ]);
            self::ghi('UPDATE ChiTietLo SET TrangThaiKiemTra=?,PhienBan=PhienBan+1 WHERE MaBanGhi=?', [
                $loi === 0 ? 'PASSED' : ($dat === 0 ? 'FAILED' : 'PARTIAL'),
                (string) $l['lot_id']
            ]);
            PhieuKhoModel::cap_nhat_dot_nhap([(string) $l['lot_id']]);
        }
    }
}
