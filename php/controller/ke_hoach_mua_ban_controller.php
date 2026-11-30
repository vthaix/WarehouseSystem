<?php
// =============================================================================
// KẾ HOẠCH MUA / BÁN: UC-04 lập, UC-05.1 sửa, UC-05.2 xóa, UC-32 duyệt;
// biên bản làm nguồn kế hoạch bù; giá ước lượng nguyên vật liệu cho form kế hoạch mua.
// =============================================================================

class KeHoachMuaBanController extends ControllerCoSo
{
    public static function danh_sach(): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')['business-plans']);
        $kq = KeHoachMuaBanModel::danh_sach(self::$nguoi_dung, self::$tham_so);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }

    public static function chi_tiet(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')['business-plans']);
        self::tra_ve(KeHoachMuaBanModel::chi_tiet(self::$nguoi_dung, $ma));
    }

    public static function tao(): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('create')['business-plans']);
        $kh = KeHoachMuaBanModel::tao(self::$nguoi_dung, self::$du_lieu);
        header('Location: /api/v1/business-plans/' . $kh['id']);
        self::tra_ve($kh, 201);
    }

    public static function sua(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('editable')['business-plans']);
        self::tra_ve(KeHoachMuaBanModel::sua(self::$nguoi_dung, $ma, self::$du_lieu));
    }

    public static function xoa(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('editable')['business-plans']);
        self::tra_ve(KeHoachMuaBanModel::xoa(self::$nguoi_dung, $ma, self::$du_lieu));
    }

    public static function duyet(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['DIRECTOR']);
        self::tra_ve(
            KeHoachMuaBanModel::duyet(
                self::$nguoi_dung,
                $ma,
                self::$du_lieu,
                $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? null
            )
        );
    }

    /** Biên bản kiểm kê còn hàng thiếu chưa lập bù hết. */
    public static function nguon_bu(): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['PLANNER', 'DIRECTOR']);
        self::tra_ve(BienBanKiemKeModel::danh_sach_nguon_bu(self::$nguoi_dung));
    }

    public static function chi_tiet_nguon_bu(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['PLANNER', 'DIRECTOR']);
        self::tra_ve(BienBanKiemKeModel::nguon_bu($ma));
    }

    public static function bang_gia(): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['PLANNER', 'DIRECTOR']);
        self::tra_ve(BangGiaNccModel::danh_muc());
    }
}
