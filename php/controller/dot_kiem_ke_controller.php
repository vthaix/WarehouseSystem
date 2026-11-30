<?php
// =============================================================================
// ĐỢT KIỂM KÊ (UC-15), PHIẾU KIỂM KÊ TỪNG KHO, BIÊN BẢN / KẾT LUẬN (UC-28), CHÊNH LỆCH KIỂM KÊ.
// =============================================================================

class DotKiemKeController extends ControllerCoSo
{
    private const XEM_DOT = ['DIRECTOR', 'WAREHOUSE_MANAGER', 'QC_INSPECTOR', 'STOCKTAKER'];

    public static function danh_sach(): void
    {
        kiem_vai_tro(self::$nguoi_dung, self::XEM_DOT);
        $kq = DotKiemKeModel::danh_sach(self::$nguoi_dung, self::$tham_so);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }

    public static function chi_tiet(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, self::XEM_DOT);
        self::tra_ve(DotKiemKeModel::chi_tiet(self::$nguoi_dung, $ma));
    }

    /** Lập đợt: loại QUALITY_CHECK là lịch kiểm tra chất lượng, còn lại là đợt kiểm kê kho. */
    public static function tao(): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['DIRECTOR']);
        if ((self::$du_lieu['campaign_type'] ?? null) !== 'QUALITY_CHECK') {
            self::tra_ve(DotKiemKeModel::tao(self::$nguoi_dung, self::$du_lieu), 201);
            return;
        }
        $kq = DotKiemTraQcModel::tao(self::$nguoi_dung, self::$du_lieu);
        header('Location: /api/v1/quality-campaigns/' . $kq['id']);
        self::tra_ve($kq, 201);
    }

    /** /stocktakes/{mã}/start hoặc /close: chuyển theo loại đợt. */
    public static function thao_tac(string $viec, string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['DIRECTOR']);
        $dot = DotKiemKeModel::chi_tiet(self::$nguoi_dung, $ma);
        self::tra_ve(
            $dot['campaign_type'] === 'QUALITY_CHECK'
                ? DotKiemTraQcModel::thao_tac_dot(self::$nguoi_dung, $ma, self::$du_lieu, $viec)
                : DotKiemKeModel::thao_tac_dot(self::$nguoi_dung, $ma, self::$du_lieu, $viec)
        );
    }

    public static function dong_phieu(string $ma_dot, string $ma_kho): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['STOCKTAKER', 'QC_INSPECTOR']);
        self::tra_ve(DotKiemKeModel::dong_phieu(self::$nguoi_dung, $ma_dot, $ma_kho));
    }

    public static function nhap_so_dem(string $ma_dot, string $ma_kho): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['STOCKTAKER', 'QC_INSPECTOR']);
        self::tra_ve(DotKiemKeModel::nhap_so_dem(self::$nguoi_dung, $ma_dot, $ma_kho, self::$du_lieu));
    }

    public static function hoan_tat_phieu(string $ma_dot, string $ma_kho): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['STOCKTAKER', 'QC_INSPECTOR']);
        self::tra_ve(DotKiemKeModel::hoan_tat_phieu(self::$nguoi_dung, $ma_dot, $ma_kho, self::$du_lieu));
    }

    // ---------------------------------------------------------------- biên bản

    public static function danh_sach_bien_ban(): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')['stocktake-minutes']);
        $kq = BienBanDotKiemModel::danh_sach(self::$nguoi_dung, self::$tham_so);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }

    public static function chi_tiet_bien_ban(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')['stocktake-minutes']);
        self::tra_ve(DotKiemKeModel::bien_ban(self::$nguoi_dung, $ma));
    }

    public static function lap_bien_ban(): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('create')['stocktake-minutes']);
        self::tra_ve(DotKiemKeModel::ghi_bien_ban(self::$nguoi_dung, null, self::$du_lieu, 'create'), 201);
    }

    public static function sua_bien_ban(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('editable')['stocktake-minutes']);
        self::tra_ve(DotKiemKeModel::ghi_bien_ban(self::$nguoi_dung, $ma, self::$du_lieu, 'edit'));
    }

    public static function gui_bien_ban(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('editable')['stocktake-minutes']);
        self::tra_ve(DotKiemKeModel::ghi_bien_ban(self::$nguoi_dung, $ma, self::$du_lieu, 'submit'));
    }

    public static function chenh_lech(): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['WAREHOUSE_MANAGER', 'DIRECTOR']);
        $kq = DotKiemKeModel::chenh_lech(self::$nguoi_dung, self::$tham_so);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }
}
