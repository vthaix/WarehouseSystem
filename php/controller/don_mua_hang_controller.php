<?php
// =============================================================================
// ĐƠN MUA NGUYÊN VẬT LIỆU: UC-14 xem, UC-27 lập; nhập form từ chứng từ nguồn.
// =============================================================================

class DonMuaHangController extends ControllerCoSo
{
    public static function danh_sach(): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')['purchase-orders']);
        $kq = DonMuaHangModel::danh_sach(self::$nguoi_dung, self::$tham_so);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }

    public static function chi_tiet(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')['purchase-orders']);
        self::tra_ve(DonMuaHangModel::chi_tiet(self::$nguoi_dung, $ma));
    }

    public static function tao(): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('create')['purchase-orders']);
        $don = DonMuaHangModel::tao(self::$nguoi_dung, self::$du_lieu);
        header('Location: /api/v1/purchase-orders/' . $don['id']);
        self::tra_ve($don, 201);
    }

    /** Kế hoạch mua đã duyệt chưa có đơn mua. */
    public static function ke_hoach_mua_cho_dat(): void
    {
        self::tra_ve(NhapNguonModel::ke_hoach_mua_cho_dat(self::$nguoi_dung));
    }

    /** /source-imports/{loại}?source_id=…: dữ liệu điền sẵn form từ chứng từ nguồn. */
    public static function nhap_nguon(string $dich): void
    {
        self::tra_ve(NhapNguonModel::xem_truoc(self::$nguoi_dung, $dich, self::$tham_so));
    }
}
