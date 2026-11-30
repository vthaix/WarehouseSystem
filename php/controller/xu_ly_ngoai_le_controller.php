<?php
// =============================================================================
// XỬ LÝ NGOẠI LỆ (UC-17): đề xuất, chủ xưởng duyệt, quản lý kho áp dụng, QC tái kiểm.
// =============================================================================

class XuLyNgoaiLeController extends ControllerCoSo
{
    public static function danh_sach(): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')['exception-proposals']);
        $kq = XuLyNgoaiLeModel::danh_sach(self::$nguoi_dung, self::$tham_so);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }

    public static function chi_tiet(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')['exception-proposals']);
        self::tra_ve(XuLyNgoaiLeModel::chi_tiet(self::$nguoi_dung, $ma));
    }

    public static function tao(): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('create')['exception-proposals']);
        self::tra_ve(XuLyNgoaiLeModel::tao(self::$nguoi_dung, self::$du_lieu), 201);
    }

    public static function duyet(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['DIRECTOR', 'WORKSHOP_OWNER']);
        self::tra_ve(XuLyNgoaiLeModel::duyet(self::$nguoi_dung, $ma, self::$du_lieu));
    }

    public static function ap_dung(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['WAREHOUSE_MANAGER']);
        self::tra_ve(XuLyNgoaiLeModel::ap_dung(self::$nguoi_dung, $ma, self::$du_lieu));
    }

    public static function tai_kiem(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['QC_INSPECTOR']);
        self::tra_ve(XuLyNgoaiLeModel::tai_kiem(self::$nguoi_dung, $ma, self::$du_lieu));
    }
}
