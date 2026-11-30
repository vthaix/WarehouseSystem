<?php
// =============================================================================
// KIỂM TRA CHẤT LƯỢNG: kết quả QC (UC-12, 12.1–12.3), lịch / đợt kiểm tra chất lượng,
// thực kiểm theo kế hoạch mua và tạo lô phần đạt.
// =============================================================================

class KiemTraQcController extends ControllerCoSo
{
    private const XEM_LICH = ['DIRECTOR', 'WAREHOUSE_MANAGER', 'QC_INSPECTOR', 'STOCKTAKER'];

    // ------------------------------------------------------------- kết quả QC

    public static function danh_sach(): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')['qc-inspections']);
        $kq = KiemTraQcModel::danh_sach(self::$nguoi_dung, self::$tham_so);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }

    public static function chi_tiet(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')['qc-inspections']);
        self::tra_ve(KiemTraQcModel::chi_tiet(self::$nguoi_dung, $ma));
    }

    public static function tao(): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('create')['qc-inspections']);
        $kq = KiemTraQcModel::tao(self::$nguoi_dung, self::$du_lieu);
        header('Location: /api/v1/qc-inspections/' . $kq['id']);
        self::tra_ve($kq, 201);
    }

    public static function sua(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('editable')['qc-inspections']);
        self::tra_ve(KiemTraQcModel::sua(self::$nguoi_dung, $ma, self::$du_lieu));
    }

    /** Xóa kết quả QC; "PLAN-<mã đợt>" là kết quả thực kiểm theo kế hoạch mua. */
    public static function xoa(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('editable')['qc-inspections']);
        self::tra_ve(
            preg_match('/^PLAN-[1-9]\d*$/', $ma)
                ? ThucKiemKeHoachMuaModel::xoa_ket_qua(self::$nguoi_dung, substr($ma, 5), self::$du_lieu)
                : KiemTraQcModel::xoa(self::$nguoi_dung, $ma, self::$du_lieu)
        );
    }

    public static function bu(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['QC_INSPECTOR']);
        self::tra_ve(KiemTraQcModel::bu(self::$nguoi_dung, $ma, self::$du_lieu));
    }

    // ------------------------------------------------------ lịch kiểm tra chất lượng

    public static function danh_sach_lich(): void
    {
        kiem_vai_tro(self::$nguoi_dung, self::XEM_LICH);
        $kq = DotKiemTraQcModel::danh_sach(self::$nguoi_dung, self::$tham_so);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }

    public static function chi_tiet_lich(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, self::XEM_LICH);
        self::tra_ve(DotKiemTraQcModel::chi_tiet(self::$nguoi_dung, $ma));
    }

    public static function nguon_lich(): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['DIRECTOR']);
        self::tra_ve(DotKiemTraQcModel::nguon(self::$nguoi_dung));
    }

    public static function tao_lich(): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['DIRECTOR']);
        $kq = DotKiemTraQcModel::tao(self::$nguoi_dung, self::$du_lieu);
        header('Location: /api/v1/quality-campaigns/' . $kq['id']);
        self::tra_ve($kq, 201);
    }

    /** /quality-campaigns/{mã}/start hoặc /close. */
    public static function thao_tac_lich(string $viec, string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['DIRECTOR']);
        self::tra_ve(DotKiemTraQcModel::thao_tac_dot(self::$nguoi_dung, $ma, self::$du_lieu, $viec));
    }

    public static function gan_lo(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['DIRECTOR']);
        self::tra_ve(DotKiemTraQcModel::gan_lo(self::$nguoi_dung, $ma, self::$du_lieu));
    }

    // ------------------------------------------------- thực kiểm theo kế hoạch mua

    public static function xem_thuc_kiem(string $ma): void
    {
        self::tra_ve(ThucKiemKeHoachMuaModel::xem(self::$nguoi_dung, $ma));
    }

    public static function ghi_thuc_kiem(string $ma): void
    {
        self::tra_ve(ThucKiemKeHoachMuaModel::ghi_ket_qua(self::$nguoi_dung, $ma, self::$du_lieu));
    }

    public static function sua_thuc_kiem(string $ma): void
    {
        self::tra_ve(ThucKiemKeHoachMuaModel::ghi_ket_qua(self::$nguoi_dung, $ma, self::$du_lieu, true));
    }

    public static function tao_lo_thuc_kiem(string $ma): void
    {
        self::tra_ve(ThucKiemKeHoachMuaModel::tao_lo(self::$nguoi_dung, $ma, self::$du_lieu));
    }
}
