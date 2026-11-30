<?php
// =============================================================================
// YÊU CẦU NHẬP / XUẤT KHO: UC-23 lập, UC-24 xem, UC-24.1 sửa, UC-24.2 hủy;
// danh sách nguồn chủ xưởng chọn được trên form.
// =============================================================================

class YeuCauKhoController extends ControllerCoSo
{
    public static function danh_sach(): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')['stock-requests']);
        $kq = YeuCauKhoModel::danh_sach(self::$nguoi_dung, self::$tham_so);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }

    public static function chi_tiet(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')['stock-requests']);
        self::tra_ve(YeuCauKhoModel::chi_tiet(self::$nguoi_dung, $ma));
    }

    public static function tao(): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('create')['stock-requests']);
        $yc = YeuCauKhoModel::tao(self::$nguoi_dung, self::$du_lieu);
        header('Location: /api/v1/stock-requests/' . $yc['id']);
        self::tra_ve($yc, 201);
    }

    public static function sua(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('editable')['stock-requests']);
        self::tra_ve(YeuCauKhoModel::sua(self::$nguoi_dung, $ma, self::$du_lieu));
    }

    /** Chủ xưởng hủy yêu cầu của mình; quản lý kho phụ trách hủy yêu cầu chưa ghi phiếu. */
    public static function huy(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['WORKSHOP_OWNER', 'WAREHOUSE_MANAGER']);
        self::tra_ve(YeuCauKhoModel::huy(self::$nguoi_dung, $ma, self::$du_lieu));
    }

    /** KHSX, kế hoạch mua / bán, báo cáo thành phẩm mà chủ xưởng chọn được trên form. */
    public static function nguon_chon_duoc(): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['WORKSHOP_OWNER']);
        self::tra_ve(NguonYeuCauKhoModel::lua_chon(self::$nguoi_dung));
    }
}
