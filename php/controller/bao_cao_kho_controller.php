<?php
// =============================================================================
// BÁO CÁO: tồn kho, phiếu nhập / xuất, kiểm kê (/api/v1/reports/{loại}) và xuất CSV.
// =============================================================================

class BaoCaoKhoController extends ControllerCoSo
{
    public static function xem(string $loai): void
    {
        kiem_vai_tro(self::$nguoi_dung, BaoCaoKhoModel::vai_tro($loai));
        $kq = BaoCaoKhoModel::lay_bao_cao(self::$nguoi_dung, $loai, self::$tham_so);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }

    public static function xuat_csv(string $loai): void
    {
        kiem_vai_tro(self::$nguoi_dung, BaoCaoKhoModel::vai_tro($loai));
        $noi_dung = BaoCaoKhoModel::csv(self::$nguoi_dung, $loai, self::$tham_so);
        Phien::luu();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $loai . '.csv"');
        echo $noi_dung;
    }
}
