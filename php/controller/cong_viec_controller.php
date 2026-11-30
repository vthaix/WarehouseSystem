<?php
// =============================================================================
// CÔNG VIỆC (UC-25 xem / sửa / hủy, SUP-03 cập nhật tiến độ) và "Thực hiện kiểm kê" của Ban kiểm kê.
// Lập công việc (UC-13) ở LapDotKiemKeController.
// =============================================================================

class CongViecController extends ControllerCoSo
{
    public static function danh_sach(): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')['tasks']);
        $kq = CongViecModel::danh_sach(self::$nguoi_dung, self::$tham_so);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }

    public static function chi_tiet(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')['tasks']);
        self::tra_ve(CongViecModel::chi_tiet(self::$nguoi_dung, $ma));
    }

    public static function sua(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['DIRECTOR']);
        self::tra_ve(CongViecModel::sua(self::$nguoi_dung, $ma, self::$du_lieu));
    }

    public static function huy(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['DIRECTOR']);
        self::tra_ve(CongViecModel::huy(self::$nguoi_dung, $ma, self::$du_lieu));
    }

    public static function tien_do(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')['tasks']);
        self::tra_ve(CongViecModel::tien_do(self::$nguoi_dung, $ma, self::$du_lieu));
    }

    public static function chon_nguoi_lap(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['DIRECTOR']);
        self::tra_ve(CongViecModel::chon_nguoi_lap(self::$nguoi_dung, $ma, self::$du_lieu));
    }

    public static function danh_sach_kiem_dem(): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['STOCKTAKER']);
        $kq = CongViecModel::viec_kiem_dem(self::$nguoi_dung, self::$tham_so);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }

    public static function chi_tiet_kiem_dem(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['STOCKTAKER']);
        self::tra_ve(CongViecModel::chi_tiet(self::$nguoi_dung, $ma));
    }
}
