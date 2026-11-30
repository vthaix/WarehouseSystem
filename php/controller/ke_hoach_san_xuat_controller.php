<?php
// =============================================================================
// KẾ HOẠCH SẢN XUẤT: UC-04 lập, UC-05 sửa / hủy, UC-31 duyệt, đối chiếu nguyên vật liệu, ước lượng theo công thức.
// =============================================================================

class KeHoachSanXuatController extends ControllerCoSo
{
    public static function danh_sach(): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')['production-plans']);
        $kq = KeHoachSanXuatModel::danh_sach(self::$nguoi_dung, self::$tham_so);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }

    public static function chi_tiet(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')['production-plans']);
        self::tra_ve(KeHoachSanXuatModel::chi_tiet(self::$nguoi_dung, $ma));
    }

    public static function tao(): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('create')['production-plans']);
        $kh = KeHoachSanXuatModel::tao(self::$nguoi_dung, self::$du_lieu);
        header('Location: /api/v1/production-plans/' . $kh['id']);
        self::tra_ve($kh, 201);
    }

    public static function sua(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['PLANNER']);
        self::tra_ve(KeHoachSanXuatModel::sua(self::$nguoi_dung, $ma, self::$du_lieu));
    }

    public static function huy(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['PLANNER']);
        self::tra_ve(KeHoachSanXuatModel::huy(self::$nguoi_dung, $ma, self::$du_lieu));
    }

    public static function duyet(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['DIRECTOR']);
        self::tra_ve(
            KeHoachSanXuatModel::duyet(
                self::$nguoi_dung,
                $ma,
                self::$du_lieu,
                $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? null
            )
        );
    }

    public static function doi_chieu_nguyen_lieu(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['WORKSHOP_OWNER', 'PLANNER', 'DIRECTOR']);
        self::tra_ve(KeHoachSanXuatModel::doi_chieu_nguyen_lieu(self::$nguoi_dung, $ma));
    }

    /** Ước lượng nguyên vật liệu theo công thức cho các thành phẩm đang nhập trên form. */
    public static function uoc_luong_cong_thuc(): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['PLANNER']);
        chi_cac_truong(self::$du_lieu, ['outputs']);
        self::tra_ve(CongThucSanXuatModel::tinh(self::$du_lieu['outputs'] ?? null));
    }
}
