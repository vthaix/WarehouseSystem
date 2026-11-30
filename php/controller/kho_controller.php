<?php
// =============================================================================
// KHO: phiếu nhập / xuất (UC-10/11 ghi sổ, UC-19/20 hồ sơ và xuất CSV), hồ sơ kho,
// danh sách nhập kho / xuất kho của quản lý và nhân viên kho, tra cứu kho (UC-22).
// =============================================================================

class KhoController extends ControllerCoSo
{
    public static function danh_sach_phieu(): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')['stock-documents']);
        $kq = PhieuKhoModel::danh_sach(self::$nguoi_dung, self::$tham_so);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }

    public static function chi_tiet_phieu(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')['stock-documents']);
        self::tra_ve(PhieuKhoModel::chi_tiet(self::$nguoi_dung, $ma));
    }

    /** UC-19/20 luồng 2.1: xuất hồ sơ theo đúng điều kiện đang lọc, mỗi dòng phiếu một hàng. */
    public static function xuat_csv(): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')['stock-documents']);
        $noi_dung = PhieuKhoModel::xuat_csv(self::$nguoi_dung, self::$tham_so);
        $loai = self::$tham_so['type'] ?? null;
        Phien::luu();
        header('Content-Type: text/csv; charset=utf-8');
        header(
            'Content-Disposition: attachment; filename="ho-so-' .
                ($loai === 'IN' ? 'nhap' : ($loai === 'OUT' ? 'xuat' : 'nhap-xuat')) .
                '-kho.csv"'
        );
        echo $noi_dung;
    }

    public static function ghi_so(): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('create')['stock-documents']);
        $phieu = PhieuKhoModel::ghi_so(
            self::$nguoi_dung,
            self::$du_lieu,
            $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? null
        );
        header('Location: /api/v1/stock-documents/' . $phieu['id']);
        self::tra_ve($phieu, 201);
    }

    /** Nhân viên kho ghi phiếu ngay trong công việc được giao. */
    public static function ghi_so_theo_viec(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['WAREHOUSE_STAFF']);
        loi(!preg_match('/^[1-9]\d*$/', $ma), 'NOT_FOUND', 'Không có công việc.', 404);
        $b = self::$du_lieu;
        loi(
            is_array($b) && array_key_exists('task_id', $b) && chuoi_js($b['task_id']) !== $ma,
            'VALIDATION_ERROR',
            'Công việc trong URL và phiếu không khớp.'
        );
        $phieu = PhieuKhoModel::ghi_so(
            self::$nguoi_dung,
            array_merge(is_array($b) ? $b : [], ['task_id' => $ma]),
            $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? null
        );
        header('Location: /api/v1/stock-documents/' . $phieu['id']);
        self::tra_ve($phieu, 201);
    }

    public static function danh_sach_ho_so(): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')['warehouse-records']);
        $kq = HoSoKhoModel::danh_sach(self::$nguoi_dung, self::$tham_so);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }

    public static function chi_tiet_ho_so(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')['warehouse-records']);
        self::tra_ve(HoSoKhoModel::chi_tiet(self::$nguoi_dung, $ma));
    }

    public static function tao_ho_so(): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('create')['warehouse-records']);
        $hs = HoSoKhoModel::tao(self::$nguoi_dung, self::$du_lieu);
        header('Location: /api/v1/warehouse-records/' . $hs['id']);
        self::tra_ve($hs, 201);
    }

    /** warehouse-inbound → IN, warehouse-outbound → OUT. */
    public static function chieu(string $loai): string
    {
        return $loai === 'warehouse-inbound' ? 'IN' : 'OUT';
    }

    /** Danh sách yêu cầu nhập (hoặc xuất) kho cho quản lý / nhân viên kho. */
    public static function danh_sach_nhap_xuat(string $loai): void
    {
        $kq = self::nhap_xuat_theo_loai(self::$nguoi_dung, $loai, self::$tham_so);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }

    public static function nhap_xuat_theo_loai(array $u, string $loai, array $q): array
    {
        kiem_vai_tro($u, ['WAREHOUSE_MANAGER', 'WAREHOUSE_STAFF']);
        return YeuCauKhoModel::danh_sach($u, array_merge($q, ['type' => self::chieu($loai)]));
    }

    public static function chi_tiet_nhap_xuat(string $loai, string $ma): void
    {
        self::tra_ve(self::lay_nhap_xuat(self::$nguoi_dung, $loai, $ma));
    }

    public static function lay_nhap_xuat(array $u, string $loai, string $ma): array
    {
        kiem_vai_tro($u, ['WAREHOUSE_MANAGER', 'WAREHOUSE_STAFF']);
        $yc = YeuCauKhoModel::chi_tiet($u, $ma);
        loi(
            $yc['type'] !== self::chieu($loai),
            'NOT_FOUND',
            'Không tìm thấy hồ sơ trong nghiệp vụ này.',
            404
        );
        return $yc;
    }

    public static function tra_cuu(): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['WAREHOUSE_MANAGER', 'WORKSHOP_OWNER']);
        self::tra_ve(TraCuuKhoModel::so_do(self::$nguoi_dung, self::$tham_so));
    }
}
