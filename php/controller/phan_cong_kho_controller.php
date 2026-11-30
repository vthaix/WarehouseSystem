<?php

class PhanCongKhoController extends ControllerCoSo
{
    public static function xem_truoc(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['WAREHOUSE_MANAGER', 'WAREHOUSE_STAFF']);
        self::tra_ve(PhanCongKhoModel::xem_truoc(self::$nguoi_dung, $ma, self::$tham_so));
    }

    public static function phan_cong(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['WAREHOUSE_MANAGER']);
        self::tra_ve(
            PhanCongKhoModel::phan_cong(
                self::$nguoi_dung,
                $ma,
                self::$du_lieu,
                $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? null
            )
        );
    }

    public static function huy_phan_cong(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['WAREHOUSE_MANAGER']);
        self::tra_ve(PhanCongKhoModel::huy_phan_cong(self::$nguoi_dung, $ma, self::$du_lieu));
    }
}
