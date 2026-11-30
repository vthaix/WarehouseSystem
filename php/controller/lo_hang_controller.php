<?php
// Ghi nhận lô nguyên vật liệu theo đơn mua (UC-07.1), sửa ngày / xóa lô chưa QC.

class LoHangController extends ControllerCoSo
{
    public static function tao(): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('create')['lots']);
        $kq = LoHangModel::tao(self::$nguoi_dung, self::$du_lieu);
        header('Location: /api/v1/lots/' . $kq['id']);
        self::tra_ve($kq, 201);
    }

    public static function sua(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('editable')['lots']);
        self::tra_ve(LoHangModel::sua(self::$nguoi_dung, $ma, self::$du_lieu));
    }

    public static function xoa(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('editable')['lots']);
        self::tra_ve(LoHangModel::xoa(self::$nguoi_dung, $ma, self::$du_lieu));
    }
}
