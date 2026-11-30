<?php
// =============================================================================
// NGƯỜI DÙNG VÀ ĐĂNG NHẬP (UC-01)
//   Bảng: NguoiDung, VaiTro, NguoiDungVaiTro, NguoiDungXuong, LanThuDangNhap, NhatKyHeThong.
//   Mật khẩu băm bằng scrypt dạng "muối:kết_quả" — giống hệt bản Node nên mật khẩu cũ dùng được.
// =============================================================================

class NguoiDungModel extends ModelCoSo
{
    /** Tài khoản theo tên đăng nhập, kèm vai trò và xưởng phụ trách; null nếu không có. */
    public static function tim_theo_ten(string $ten_dang_nhap): ?array
    {
        return self::them_vai_tro(
            self::mot('SELECT * FROM NguoiDung WHERE TenDangNhap = ?', [$ten_dang_nhap])
        );
    }

    /** Tài khoản đang đăng nhập; báo lỗi nếu tài khoản không còn (giống UserRepository.get). */
    public static function lay(string $ma): array
    {
        $dong = self::mot('SELECT * FROM NguoiDung WHERE MaBanGhi = ?', [$ma]);
        loi(!$dong, 'UNAUTHENTICATED', 'Tài khoản không còn hiệu lực.', 401);
        return self::them_vai_tro($dong);
    }

    /** Thêm danh sách vai trò và xưởng phụ trách vào dòng NguoiDung. */
    public static function them_vai_tro(?array $dong): ?array
    {
        if (!$dong) {
            return null;
        }
        $vai_tro = self::tat_ca(
            'SELECT r.Ma' .
                ' FROM VaiTro r' .
                ' JOIN NguoiDungVaiTro ur ON ur.MaVaiTro = r.MaBanGhi' .
                ' WHERE ur.MaNguoiDung = ?' .
                ' ORDER BY r.Ma',
            [$dong['id']]
        );
        $xuong = self::tat_ca('SELECT MaXuong FROM NguoiDungXuong WHERE MaNguoiDung = ? ORDER BY MaXuong', [
            $dong['id']
        ]);
        $dong['id'] = (string) $dong['id'];
        $dong['roles'] = array_column($vai_tro, 'code');
        $dong['workshop_ids'] = array_map('strval', array_column($xuong, 'workshop_id'));
        return $dong;
    }

    /**
     * Kiểm tra tên đăng nhập + mật khẩu (giống AuthService.authenticate).
     * Sai quá 5 lần / 15 phút cho một tài khoản, hoặc 50 lần / 15 phút cho một máy (IP) thì tạm khóa.
     */
    public static function xac_thuc($du_lieu, string $ip): array
    {
        chi_cac_truong($du_lieu, ['username', 'password']);
        kiem_chu($du_lieu['username'] ?? null, 'username', 80);
        kiem_chu($du_lieu['password'] ?? null, 'password', 128);

        $gioi_han = [];
        foreach ([['ip:' . $ip, 50], ['user:' . chu_thuong($du_lieu['username']), 5]] as [$khoa, $so_lan]) {
            $gioi_han[hash('sha256', $khoa)] = $so_lan;
        }
        $cac_khoa = array_keys($gioi_han);
        sort($cac_khoa, SORT_STRING);
        $bay_gio = bay_gio_ms();

        $ket_qua = self::giao_dich(function () use ($cac_khoa, $gioi_han, $bay_gio, $du_lieu) {
            $bi_khoa = false;
            foreach ($cac_khoa as $khoa) {
                self::ghi(
                    'INSERT INTO LanThuDangNhap (KhoaLanThu,BatDauCuaSo,SoLan)' .
                        ' VALUES (?,?,0)' .
                        ' ON DUPLICATE KEY UPDATE KhoaLanThu = KhoaLanThu',
                    [$khoa, $bay_gio]
                );
                $dem = self::mot('SELECT * FROM LanThuDangNhap WHERE KhoaLanThu = ? FOR UPDATE', [$khoa]);
                if ($bay_gio - (int) $dem['window_start'] > 900000) {
                    self::ghi('UPDATE LanThuDangNhap SET BatDauCuaSo = ?, SoLan = 0 WHERE KhoaLanThu = ?', [
                        $bay_gio,
                        $khoa
                    ]);
                    $dem['attempts'] = 0;
                }
                if ((int) $dem['attempts'] >= $gioi_han[$khoa]) {
                    $bi_khoa = true;
                }
            }
            if ($bi_khoa) {
                return new LoiNghiepVu(429, 'RATE_LIMITED', 'Đăng nhập sai quá nhiều. Thử lại sau 15 phút.');
            }

            $nguoi_dung = self::tim_theo_ten($du_lieu['username']);
            $dung = self::kiem_mat_khau($du_lieu['password'], $nguoi_dung['password_hash'] ?? null);
            if (!$dung || !$nguoi_dung || $nguoi_dung['status'] !== 'ACTIVE') {
                foreach ($cac_khoa as $khoa) {
                    self::ghi('UPDATE LanThuDangNhap SET SoLan = SoLan + 1 WHERE KhoaLanThu = ?', [$khoa]);
                }
                return new LoiNghiepVu(401, 'UNAUTHENTICATED', 'Tên đăng nhập hoặc mật khẩu không đúng.');
            }
            self::ghi(
                'INSERT INTO NhatKyHeThong (MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                    'MaYeuCau)' .
                    " VALUES (?,'users',?,'LOGIN',?)",
                [$nguoi_dung['id'], $nguoi_dung['id'], ma_yeu_cau()]
            );
            return $nguoi_dung;
        });
        if ($ket_qua instanceof LoiNghiepVu) {
            throw $ket_qua;
        }
        return $ket_qua;
    }

    // ------------------------------------------------------------- băm mật khẩu

    /** "muối:kết_quả" với muối 16 byte dạng hex (giống C.hashPassword). */
    public static function bam_mat_khau(string $mat_khau, ?string $muoi = null): string
    {
        $muoi ??= bin2hex(random_bytes(16));
        return $muoi . ':' . bin2hex(self::scrypt($mat_khau, $muoi));
    }

    /** So mật khẩu; tài khoản không tồn tại vẫn băm một lần để thời gian trả lời như nhau. */
    public static function kiem_mat_khau(string $mat_khau, ?string $da_bam): bool
    {
        if (!$da_bam || !str_contains($da_bam, ':')) {
            self::scrypt($mat_khau, bin2hex(random_bytes(16)));
            return false;
        }
        [$muoi, $mong_doi] = explode(':', $da_bam, 2);
        return hash_equals($mong_doi, bin2hex(self::scrypt($mat_khau, $muoi)));
    }

    /**
     * scrypt N=16384, r=8, p=1, 64 byte (mặc định của Node crypto.scryptSync).
     * Thư viện sodium của PHP chọn đúng bộ tham số này khi opslimit=524288, memlimit=32MB.
     * Máy chủ không có sodium (hoặc đặt SCRYPT_PHP_THUAN=true) thì dùng bản viết bằng PHP thuần, cùng kết quả nhưng chậm hơn.
     */
    private static function scrypt(string $mat_khau, string $muoi): string
    {
        if (strlen($muoi) !== 32) {
            throw new RuntimeException('Muối mật khẩu không đúng độ dài.');
        }
        if (
            function_exists('sodium_crypto_pwhash_scryptsalsa208sha256') &&
            getenv('SCRYPT_PHP_THUAN') !== 'true'
        ) {
            return sodium_crypto_pwhash_scryptsalsa208sha256(64, $mat_khau, $muoi, 524288, 33554432);
        }
        return MatKhauScryptModel::tinh($mat_khau, $muoi);
    }
}
