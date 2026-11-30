<?php
// Đơn giá nguyên vật liệu theo nhà cung cấp (quản lý kho sửa, bộ phận mua hàng xem).

class DonGiaNvlController extends ControllerCoSo
{
    public static function du_lieu_form(): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['WAREHOUSE_MANAGER', 'PURCHASER']);
        self::tra_ve(DonGiaNvlModel::du_lieu_form(self::$nguoi_dung));
    }

    public static function danh_sach(): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['WAREHOUSE_MANAGER', 'PURCHASER']);
        $kq = DonGiaNvlModel::danh_sach(self::$nguoi_dung, self::$tham_so);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }

    public static function chi_tiet(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['WAREHOUSE_MANAGER', 'PURCHASER']);
        self::tra_ve(DonGiaNvlModel::lay(self::$nguoi_dung, $ma));
    }

    public static function sua(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['WAREHOUSE_MANAGER']);
        self::tra_ve(DonGiaNvlModel::sua(self::$nguoi_dung, $ma, self::$du_lieu));
    }
}
