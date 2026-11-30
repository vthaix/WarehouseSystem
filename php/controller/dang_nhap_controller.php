<?php
// =============================================================================
// UC-01 ĐĂNG NHẬP / ĐĂNG XUẤT
//   Trình duyệt đăng nhập qua API (/api/v1/auth/login); trang /login chỉ hiện form.
// =============================================================================

class DangNhapController extends ControllerCoSo
{
    /** Trang đăng nhập. */
    public static function trang_dang_nhap(): void
    {
        self::hien_form_dang_nhap(null);
    }

    /** Gửi form đăng nhập không qua JavaScript (giữ hành vi bản Node). */
    public static function dang_nhap(): void
    {
        try {
            $u = NguoiDungModel::xac_thuc(
                [
                    'username' => self::$du_lieu['username'] ?? null,
                    'password' => self::$du_lieu['password'] ?? null
                ],
                self::ip()
            );
        } catch (LoiNghiepVu $loi) {
            if (!in_array($loi->trang_thai, [401, 429], true)) {
                throw $loi;
            }
            self::hien_form_dang_nhap($loi->getMessage(), $loi->trang_thai);
            return;
        }
        self::ghi_phien($u);
        Phien::ma_csrf();
        self::chuyen_trang('/dashboard', 303);
    }

    public static function dang_xuat(): void
    {
        Phien::huy();
        Phien::xoa_cookie();
        self::chuyen_trang('/login', 303);
    }

    // ------------------------------------------------------------------- API

    public static function api_ma_csrf(): void
    {
        self::tra_ve(['csrf_token' => Phien::ma_csrf()]);
    }

    public static function api_dang_nhap(): void
    {
        $u = NguoiDungModel::xac_thuc(self::$du_lieu, self::ip());
        self::ghi_phien($u);
        Phien::dat('csrf', bin2hex(random_bytes(24)));
        self::tra_ve(array_merge(nguoi_dung_an_toan($u), ['csrf_token' => Phien::lay('csrf')]));
    }

    public static function api_toi(): void
    {
        self::tra_ve(nguoi_dung_an_toan(self::$nguoi_dung));
    }

    public static function api_dang_xuat(): void
    {
        Phien::huy();
        Phien::xoa_cookie();
        self::khong_noi_dung();
    }

    // ------------------------------------------------------------------ nội bộ

    /** Phiên mới cho người vừa đăng nhập. */
    private static function ghi_phien(array $u): void
    {
        Phien::tao_lai();
        Phien::dat('user_id', $u['id']);
        Phien::dat('born', bay_gio_ms());
        Phien::dat('session_version', (int) $u['session_version']);
    }

    private static function hien_form_dang_nhap(?string $loi, int $trang_thai = 200): void
    {
        $csrf = Phien::ma_csrf();
        self::hien_trang(
            'dang_nhap/dang_nhap',
            [
                'title' => 'Đăng nhập',
                'user' => null,
                'error' => $loi,
                'csrf' => $csrf,
                'boot' => ma_hoa_json(['user' => null, 'csrf' => $csrf])
            ],
            $trang_thai
        );
    }

    private static function ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '';
    }
}
