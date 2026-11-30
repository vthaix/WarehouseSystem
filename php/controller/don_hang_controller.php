<?php
// =============================================================================
// ĐƠN HÀNG KHÁCH: UC-02 đặt hàng, UC-03 xem, UC-03.1 sửa, UC-29 tiếp nhận.
// =============================================================================

class DonHangController extends ControllerCoSo
{
    public static function danh_sach(): void
    {
        $kq = DonHangModel::danh_sach(self::$nguoi_dung, self::$tham_so);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }

    public static function chi_tiet(string $ma): void
    {
        self::tra_ve(DonHangModel::chi_tiet(self::$nguoi_dung, $ma));
    }

    public static function tao(): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('create')['customer-orders']);
        $don = DonHangModel::tao(self::$nguoi_dung, self::$du_lieu, $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? null);
        header('Location: /api/v1/customer-orders/' . $don['id']);
        self::tra_ve($don, 201);
    }

    public static function sua(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('editable')['customer-orders']);
        self::tra_ve(DonHangModel::sua(self::$nguoi_dung, $ma, self::$du_lieu));
    }

    public static function tiep_nhan(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['PLANNER']);
        self::tra_ve(DonHangModel::tiep_nhan(self::$nguoi_dung, $ma, self::$du_lieu));
    }

    public static function duyet(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['DIRECTOR']);
        DonHangModel::duyet(self::$nguoi_dung);
    }

    /** Trang đặt bánh của khách (UC-02). */
    public static function trang_dat_hang(): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['CUSTOMER']);
        $ngu_canh = TrangChuController::ngu_canh('customer-orders');
        $mau = DuLieuDanhMucModel::danh_sach('items', ['per_page' => 100, 'sampleOnly' => true]);
        $ngu_canh['title'] = 'Đặt hàng';
        $ngu_canh['activePage'] = 'customer-order-create';
        $ngu_canh['recipient'] = DonHangModel::nguoi_nhan_mac_dinh(self::$nguoi_dung);
        $ngu_canh['products'] = $mau['data'];
        $ngu_canh['boot'] = ma_hoa_json([
            'storage' => 'mysql',
            'user' => $ngu_canh['user'],
            'csrf' => $ngu_canh['csrf'],
            'current' => 'customer-orders',
            'form' => true
        ]);
        self::hien_trang('don_hang/dat_hang', $ngu_canh);
    }

    /** Bánh đang bán cho khách chọn (sample-items). */
    public static function hang_mau(): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['CUSTOMER']);
        $kq = DuLieuDanhMucModel::danh_sach('items', array_merge(self::$tham_so, ['sampleOnly' => true]));
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }
}
