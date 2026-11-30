<?php
// =============================================================================
// QUẢN LÝ TÀI KHOẢN (chỉ quản trị viên).
// =============================================================================

class TaiKhoanController extends ControllerCoSo
{
    public static function du_lieu_form(): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['ADMIN']);
        self::tra_ve(TaiKhoanModel::du_lieu_form(self::$nguoi_dung));
    }

    public static function danh_sach(): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['ADMIN']);
        $kq = TaiKhoanModel::danh_sach(self::$nguoi_dung, self::$tham_so);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }

    public static function chi_tiet(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['ADMIN']);
        self::tra_ve(TaiKhoanModel::chi_tiet(self::$nguoi_dung, $ma));
    }

    public static function tao(): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['ADMIN']);
        self::tra_ve(TaiKhoanModel::luu(self::$nguoi_dung, null, self::$du_lieu), 201);
    }

    public static function sua(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['ADMIN']);
        self::tra_ve(TaiKhoanModel::luu(self::$nguoi_dung, $ma, self::$du_lieu));
    }

    public static function xoa(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['ADMIN']);
        self::tra_ve(TaiKhoanModel::xoa(self::$nguoi_dung, $ma, self::$du_lieu));
    }
}
