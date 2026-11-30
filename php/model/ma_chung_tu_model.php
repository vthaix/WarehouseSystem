<?php
// =============================================================================
// SINH MÃ CHỨNG TỪ DỄ ĐỌC (giống src/shared/record-code.js và readable-codes.js)
//   Mã theo khách hàng / nhà cung cấp:  DH-KHACHHANG-05, KHMUA-NOIBO-12, DM-NGUYENLIEUTAMANH-03
//   Mã theo nhóm có bộ đếm:             YC-NHAP-NVL-AHTOR-012, LO-TP-AHTOR-049 …
// =============================================================================

class MaChungTuModel extends ModelCoSo
{
    /** Bỏ dấu tiếng Việt (giống normalize('NFD') + bỏ dấu + đ→D của bản Node). */
    public static function bo_dau(string $chu): string
    {
        static $bang = null;
        if ($bang === null) {
            $bang = [];
            $nhom = [
                'a' => 'àáảãạăằắẳẵặâầấẩẫậ',
                'e' => 'èéẻẽẹêềếểễệ',
                'i' => 'ìíỉĩị',
                'o' => 'òóỏõọôồốổỗộơờớởỡợ',
                'u' => 'ùúủũụưừứửữự',
                'y' => 'ỳýỷỹỵ',
                'A' => 'ÀÁẢÃẠĂẰẮẲẴẶÂẦẤẨẪẬ',
                'E' => 'ÈÉẺẼẸÊỀẾỂỄỆ',
                'I' => 'ÌÍỈĨỊ',
                'O' => 'ÒÓỎÕỌÔỒỐỔỖỘƠỜỚỞỠỢ',
                'U' => 'ÙÚỦŨỤƯỪỨỬỮỰ',
                'Y' => 'ỲÝỶỸỴ'
            ];
            foreach ($nhom as $goc => $cac_chu) {
                foreach (mb_str_split($cac_chu) as $c) {
                    $bang[$c] = $goc;
                }
            }
            $bang['đ'] = 'D';
            $bang['Đ'] = 'D';
        }
        return strtr($chu, $bang);
    }

    // ------------------------------------------------- mã theo khách / nhà cung cấp

    /** "Khách hàng" → "KHACHHANG" (tối đa 24 ký tự: 14 đầu + 10 cuối). */
    public static function ten_viet_lien(?string $ten): string
    {
        $chu = preg_replace('/[^A-Z0-9]/', '', strtoupper(self::bo_dau((string) ($ten ?: 'KHACHHANG'))));
        if (strlen($chu) > 24) {
            return substr($chu, 0, 14) . substr($chu, -10);
        }
        return $chu ?: 'KHACHHANG';
    }

    /** DH + Khách hàng + 5 → "DH-KHACHHANG-05". */
    public static function ma(string $tien_to, ?string $ten, int $so_thu_tu): string
    {
        return $tien_to .
            '-' .
            self::ten_viet_lien($ten) .
            '-' .
            str_pad((string) $so_thu_tu, 2, '0', STR_PAD_LEFT);
    }

    /** Số thứ tự tiếp theo trong các mã cùng gốc của bảng (giống recordCode.next). */
    public static function ma_tiep_theo(string $bang, string $tien_to, ?string $ten): string
    {
        $goc = $tien_to . '-' . self::ten_viet_lien($ten) . '-';
        $lon_nhat = 0;
        foreach (self::tat_ca("SELECT Ma FROM $bang WHERE Ma LIKE ? FOR UPDATE", [$goc . '%']) as $r) {
            $duoi = substr((string) $r['code'], strlen($goc));
            if (preg_match('/^\d+$/', $duoi)) {
                $lon_nhat = max($lon_nhat, (int) $duoi);
            }
        }
        return self::ma($tien_to, $ten, $lon_nhat + 1);
    }

    /** Hai khách / nhà cung cấp trùng tên: thêm đuôi -KH-001… để mã không trùng (giống distinguishNames). */
    public static function phan_biet_trung_ten(
        string $bang,
        string $de_xuat,
        $chu_so_huu,
        string $nhan = 'KH'
    ): string {
        if (!self::mot("SELECT MaBanGhi FROM $bang WHERE Ma=? FOR UPDATE", [$de_xuat])) {
            return $de_xuat;
        }
        $lon_nhat = 0;
        foreach (
            self::tat_ca("SELECT Ma FROM $bang WHERE Ma LIKE ? FOR UPDATE", [$de_xuat . '-' . $nhan . '-%'])
            as $r
        ) {
            $cuoi = substr(strrchr((string) $r['code'], '-'), 1);
            if (preg_match('/^\d+$/', $cuoi)) {
                $lon_nhat = max($lon_nhat, (int) $cuoi);
            }
        }
        $duoi = '-' . $nhan . '-' . str_pad((string) ($lon_nhat + 1), 3, '0', STR_PAD_LEFT);
        return substr($de_xuat, 0, 40 - strlen($duoi)) . $duoi;
    }

    /** Mã cũ không theo mẫu dễ đọc thì hiện mã tính lại (giống displayCode). */
    public static function ma_hien_thi($thuc_te, string $tinh_lai): string
    {
        return preg_match('/^[A-Z]+(?:-[A-Z0-9]+)+-\d{2,}(?:-(?:KH|NCC)\d+)?$/', (string) $thuc_te)
            ? (string) $thuc_te
            : $tinh_lai;
    }

    // ------------------------------------------------------ mã theo nhóm có bộ đếm

    /** "Công ty TNHH Nguyên liệu Tâm Anh" → "TAM-ANH" (giống readable-codes words). */
    public static function tu_khoa($gia_tri): string
    {
        $chu = self::bo_dau((string) (($gia_tri ?? '') !== '' && $gia_tri !== null ? $gia_tri : 'CHUNG'));
        $chu = preg_replace(
            '/^(cong ty\s+)?(tnhh\s+)?(nguyen vat lieu|nguyen lieu|thuc pham|nha cung cap|xuong)\s+/i',
            '',
            $chu
        );
        $chu = trim(preg_replace('/[^A-Z0-9]+/', '-', strtoupper($chu)), '-');
        return $chu !== '' ? $chu : 'CHUNG';
    }

    /** Mã tiếp theo theo bộ đếm BoDemMaNghiepVu, ví dụ YC-NHAP-NVL-AHTOR-012 (giống readable-codes next). */
    public static function ma_theo_bo_dem(string $bang, string $tien_to, $ngu_canh): string
    {
        $gioi_han = in_array($bang, ['ChiTietLo', 'LoHang'], true) ? 50 : 40;
        $nhan = rtrim(substr(self::tu_khoa($ngu_canh), 0, max(6, $gioi_han - strlen($tien_to) - 8)), '-');
        $goc = $tien_to . '-' . $nhan;
        $nhom = self::TEN_BANG_ANH[$bang] . ':' . $goc;
        while (true) {
            self::ghi(
                'INSERT INTO BoDemMaNghiepVu(Nhom,SoThuTu)' .
                    ' VALUES (?,1)' .
                    ' ON DUPLICATE KEY UPDATE SoThuTu=SoThuTu+1',
                [$nhom]
            );
            $so = (int) self::mot('SELECT SoThuTu AS so FROM BoDemMaNghiepVu WHERE Nhom=? FOR UPDATE', [
                $nhom
            ])['so'];
            $ma = $goc . '-' . str_pad((string) $so, 3, '0', STR_PAD_LEFT);
            if (!self::mot("SELECT MaBanGhi FROM $bang WHERE Ma=? FOR UPDATE", [$ma])) {
                return $ma;
            }
        }
    }

    /** Bộ đếm lưu theo tên bảng tiếng Anh như bản Node (để hai bản dùng chung bộ đếm). */
    private const TEN_BANG_ANH = [
        'PhieuYeuCauNhapXuat' => 'stock_requests',
        'CongViec' => 'tasks',
        'ChiTietLo' => 'lots',
        'LoHang' => 'lot_headers',
        'PhieuKho' => 'stock_documents',
        'KetQuaKiemTraQCAC' => 'qc_inspections',
        'DotKiemKe' => 'stocktakes',
        'BanDeXuatXuLyNgoaiLe' => 'exception_proposals',
        'KeHoachMuaBan' => 'business_plans',
        'KeHoachSanXuat' => 'production_plans',
        'BanBaoCaoSanXuat' => 'production_reports'
    ];

    public static function ten_nha_cung_cap($ma): string
    {
        return self::tu_khoa(
            self::mot('SELECT Ten FROM NhaCungCap WHERE MaBanGhi=?', [(string) $ma])['name'] ?? 'NCC'
        );
    }

    public static function ten_xuong($ma): string
    {
        return self::tu_khoa(
            self::mot('SELECT Ten FROM Xuong WHERE MaBanGhi=?', [(string) $ma])['name'] ?? 'XUONG'
        );
    }

    /** Mã lô thành phẩm theo xưởng và tên bánh, ví dụ TP-AHTOR-BANH-QUY-003 (giống readable-codes finishedLot). */
    public static function ma_lo_thanh_pham($ma_kh, $ma_hang): string
    {
        $r = self::mot(
            'SELECT i.Ten,w.Ten AS workshop_name' .
                ' FROM MatHang i' .
                ' JOIN KeHoachSanXuat p ON p.MaBanGhi=?' .
                ' JOIN Xuong w ON w.MaBanGhi=p.MaXuong' .
                ' WHERE i.MaBanGhi=?',
            [(string) $ma_kh, (string) $ma_hang]
        );
        return self::ma_theo_bo_dem(
            'ChiTietLo',
            'TP',
            self::tu_khoa($r['workshop_name']) . '-' . self::tu_khoa($r['name'])
        );
    }

    /** Đầu lô chung cho các đợt thành phẩm từng phần của một kế hoạch (giống readable-codes finishedHeader). */
    public static function dau_lo_thanh_pham($ma_kh): string
    {
        $da_co = self::mot('SELECT MaBanGhi FROM LoHang WHERE MaKeHoachNhapThanhPham=? FOR UPDATE', [
            (string) $ma_kh
        ]);
        if ($da_co) {
            return (string) $da_co['id'];
        }
        $kh = self::mot('SELECT MaXuong FROM KeHoachSanXuat WHERE MaBanGhi=?', [(string) $ma_kh]);
        $ma = self::ma_theo_bo_dem('LoHang', 'LO-TP', self::ten_xuong($kh['workshop_id']));
        return self::ghi("INSERT INTO LoHang(Ma,LoaiLo,MaKeHoachNhapThanhPham) VALUES (?,'THANH_PHAM',?)", [
            $ma,
            (string) $ma_kh
        ]);
    }

    public static function ten_mat_hang($ma): string
    {
        return self::tu_khoa(
            self::mot('SELECT Ten FROM MatHang WHERE MaBanGhi=?', [(string) $ma])['name'] ?? 'MAT-HANG'
        );
    }

    /** Mã lô trả nhà cung cấp cho phần lỗi QC của một lô, ví dụ LO-TRA-NCC-TAM-ANH-002 (giống readable-codes supplierReturn). */
    public static function ma_lo_tra_ncc($ma_lo): string
    {
        $r = self::mot(
            'SELECT COALESCE(pl.MaNhaCungCap,po.MaNhaCungCap) AS MaNhaCungCap' .
                ' FROM ChiTietLo l' .
                ' JOIN ChiTietDonMuaHang pl ON pl.MaBanGhi=l.MaChiTietDonMuaHang' .
                ' JOIN DonMuaHang po ON po.MaBanGhi=pl.MaDonMuaHang' .
                ' WHERE l.MaBanGhi=?',
            [(string) $ma_lo]
        );
        return self::ma_theo_bo_dem(
            'LoHang',
            'LO-TRA-NCC',
            $r ? self::ten_nha_cung_cap($r['supplier_id']) : 'NCC'
        );
    }
}
