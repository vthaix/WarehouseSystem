<?php
// =============================================================================
// KHÁCH TRẢ HÀNG: dòng giao có thể trả, lập lô trả, nhân viên kho nhận, người lập hủy.
// =============================================================================

class TraHangKhachController extends ControllerCoSo
{
    public static function dong_da_giao(): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['WAREHOUSE_MANAGER']);
        self::tra_ve(TraHangKhachModel::dong_da_giao(self::$nguoi_dung, self::$tham_so));
    }

    public static function danh_sach(): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')['customer-returns']);
        $kq = TraHangKhachModel::danh_sach(self::$nguoi_dung, self::$tham_so);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }

    public static function chi_tiet(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')['customer-returns']);
        self::tra_ve(TraHangKhachModel::chi_tiet(self::$nguoi_dung, $ma));
    }

    public static function tao(): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('create')['customer-returns']);
        self::tra_ve(TraHangKhachModel::tao(self::$nguoi_dung, self::$du_lieu), 201);
    }

    /** /customer-returns/{mã}/receive (nhân viên kho) hoặc /cancel (quản lý kho). */
    public static function thao_tac(string $viec, string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, $viec === 'receive' ? ['WAREHOUSE_STAFF'] : ['WAREHOUSE_MANAGER']);
        self::tra_ve(TraHangKhachModel::thao_tac(self::$nguoi_dung, $ma, self::$du_lieu, $viec));
    }
}
