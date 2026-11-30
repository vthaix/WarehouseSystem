<?php
// =============================================================================
// PHIÊN ĐĂNG NHẬP — lưu trong bảng PhienDangNhap giống bản Node (express-session):
//   - cookie "connect.sid", hết hạn sau 30 phút không thao tác (mỗi lần thao tác lại gia hạn);
//   - tối đa 8 giờ kể từ lúc đăng nhập;
//   - mã chống giả mạo form (csrf) nằm trong phiên;
//   - nút Xóa dữ liệu test xóa bảng này nên mọi người phải đăng nhập lại.
// =============================================================================

class Phien
{
    private const COOKIE = 'connect.sid';
    private static ?string $ma = null; // mã phiên hiện tại
    private static array $du_lieu = []; // nội dung phiên
    private static bool $da_co = false; // phiên đã lưu trong CSDL
    private static bool $da_doi = false; // nội dung đã thay đổi trong yêu cầu này
    private static bool $da_huy = false;

    /** Đọc phiên từ cookie (nếu có và còn hạn). */
    public static function bat_dau(): void
    {
        // Đọc thẳng header Cookie: PHP tự đổi dấu chấm trong tên cookie (connect.sid → connect_sid).
        $ma = '';
        foreach (explode(';', $_SERVER['HTTP_COOKIE'] ?? '') as $cap) {
            [$ten, $gia_tri] = array_pad(explode('=', trim($cap), 2), 2, '');
            if ($ten === self::COOKIE) {
                $ma = urldecode($gia_tri);
            }
        }
        if (!preg_match('/^[A-Za-z0-9_-]{32}$/', $ma)) {
            return;
        }
        $lenh = csdl()->prepare('SELECT DuLieu FROM PhienDangNhap WHERE MaPhien = ? AND HetHanLuc > ?');
        $lenh->execute([$ma, bay_gio_ms()]);
        $dong = $lenh->fetchColumn();
        if ($dong === false) {
            return;
        }
        self::$ma = $ma;
        self::$du_lieu = json_decode($dong, true) ?: [];
        self::$da_co = true;
    }

    public static function lay(string $khoa)
    {
        return self::$du_lieu[$khoa] ?? null;
    }

    public static function dat(string $khoa, $gia_tri): void
    {
        self::$du_lieu[$khoa] = $gia_tri;
        self::$da_doi = true;
        self::$da_huy = false;
    }

    /** Mã chống giả mạo form; tạo mới nếu phiên chưa có (giống csrf token()). */
    public static function ma_csrf(): string
    {
        if (!self::lay('csrf')) {
            self::dat('csrf', bin2hex(random_bytes(24)));
        }
        return self::lay('csrf');
    }

    /** Đăng nhập xong: bỏ phiên cũ, tạo phiên mới (chống chiếm phiên). */
    public static function tao_lai(): void
    {
        self::xoa_dong();
        self::$ma = null;
        self::$du_lieu = [];
        self::$da_co = false;
        self::$da_doi = true;
        self::$da_huy = false;
    }

    /** Đăng xuất / phiên hết hiệu lực. */
    public static function huy(): void
    {
        self::xoa_dong();
        self::$ma = null;
        self::$du_lieu = [];
        self::$da_co = false;
        self::$da_doi = false;
        self::$da_huy = true;
    }

    /** Xóa cookie trên trình duyệt (đăng xuất). */
    public static function xoa_cookie(): void
    {
        header('Set-Cookie: ' . self::COOKIE . '=; Path=/; Expires=Thu, 01 Jan 1970 00:00:00 GMT', false);
    }

    /** Ghi phiên và gửi cookie. Gọi ngay trước khi in nội dung trả về. */
    public static function luu(): void
    {
        if (self::$da_huy || (!self::$da_co && !self::$da_doi)) {
            return;
        }
        self::$ma ??= rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');
        $tuoi = (int) cau_hinh('phien_khong_hoat_dong_ms');
        $het_han = bay_gio_ms() + $tuoi;
        $https = (bool) cau_hinh('cookie_https');
        self::$du_lieu['cookie'] = [
            'originalMaxAge' => $tuoi,
            'expires' => iso_utc($het_han),
            'secure' => $https,
            'httpOnly' => true,
            'path' => '/',
            'sameSite' => 'lax'
        ];
        $lenh = csdl()->prepare(
            'INSERT INTO PhienDangNhap (MaPhien, HetHanLuc, DuLieu)' .
                ' VALUES (?, ?, ?)' .
                ' ON DUPLICATE KEY UPDATE HetHanLuc = VALUES(HetHanLuc), DuLieu = VALUES(DuLieu)'
        );
        $lenh->execute([self::$ma, $het_han, ma_hoa_json(self::$du_lieu)]);
        self::$da_co = true;
        self::$da_doi = false;
        header(
            'Set-Cookie: ' .
                self::COOKIE .
                '=' .
                self::$ma .
                '; Path=/; Expires=' .
                gmdate('D, d M Y H:i:s', intdiv($het_han, 1000)) .
                ' GMT; HttpOnly' .
                ($https ? '; Secure' : '') .
                '; SameSite=Lax',
            false
        );
    }

    /** Xóa các phiên đã hết hạn (bản Node dọn mỗi phút; ở đây dọn ngẫu nhiên 1/50 yêu cầu). */
    public static function don_dep(): void
    {
        if (random_int(1, 50) === 1) {
            csdl()
                ->prepare('DELETE FROM PhienDangNhap WHERE HetHanLuc <= ?')
                ->execute([bay_gio_ms()]);
        }
    }

    private static function xoa_dong(): void
    {
        if (self::$ma !== null) {
            csdl()
                ->prepare('DELETE FROM PhienDangNhap WHERE MaPhien = ?')
                ->execute([self::$ma]);
        }
    }
}
