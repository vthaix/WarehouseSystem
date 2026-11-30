<?php
// =============================================================================
// THÔNG BÁO, VIỆC CHỜ, HUY HIỆU MENU (API dùng trên mọi trang sau khi đăng nhập)
// =============================================================================

class ThongBaoController extends ControllerCoSo
{
    public static function danh_sach(): void
    {
        $kq = ThongBaoModel::danh_sach(self::$nguoi_dung, self::$tham_so);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }

    public static function chi_tiet(string $ma): void
    {
        self::tra_ve(ThongBaoModel::lay(self::$nguoi_dung, $ma));
    }

    public static function doc(string $ma): void
    {
        self::tra_ve(ThongBaoModel::doc(self::$nguoi_dung, $ma));
    }

    /** Chứng từ có thông báo chưa đọc (tô đậm dòng trong danh sách). */
    public static function cap_nhat_moi(): void
    {
        self::tra_ve(ThongBaoModel::cap_nhat_moi(self::$nguoi_dung));
    }

    /** Người dùng mở một chứng từ: thông báo của chứng từ đó tính là đã xem. */
    public static function da_xem(): void
    {
        self::tra_ve(ThongBaoModel::da_xem(self::$nguoi_dung, self::$du_lieu));
    }

    public static function viec_cho(): void
    {
        self::tra_ve(self::doi_tuong(TongQuanModel::viec_cho(self::$nguoi_dung)));
    }

    public static function huy_hieu(): void
    {
        self::tra_ve(self::doi_tuong(TongQuanModel::huy_hieu(self::$nguoi_dung)));
    }

    /** Mảng rỗng phải ra {} như bản Node, không phải []. */
    private static function doi_tuong(array $mang)
    {
        return $mang ?: doi_tuong_rong();
    }
}
