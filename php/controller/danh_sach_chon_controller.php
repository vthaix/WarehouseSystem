<?php
// =============================================================================
// /api/v1/lookup/{loại}: dữ liệu cho các ô chọn trên form, theo quyền của người dùng.
// Loại nào thuộc chức năng chưa viết bằng PHP sẽ được bổ sung ở các đợt sau.
// =============================================================================

class DanhSachChonController extends ControllerCoSo
{
    private const DANH_MUC_THEO_VAI_TRO = [
        'items' => ['PLANNER', 'PURCHASER', 'WAREHOUSE_MANAGER', 'WORKSHOP_OWNER'],
        'suppliers' => ['PLANNER', 'PURCHASER', 'WAREHOUSE_MANAGER'],
        'warehouses' => ['WAREHOUSE_MANAGER', 'WAREHOUSE_STAFF', 'WORKSHOP_OWNER', 'DIRECTOR'],
        'warehouse-locations' => ['WAREHOUSE_MANAGER', 'WAREHOUSE_STAFF'],
        'categories' => ['WAREHOUSE_MANAGER'],
        'units' => ['WAREHOUSE_MANAGER']
    ];

    public static function lay(string $loai): void
    {
        $u = self::$nguoi_dung;
        $q = self::$tham_so;
        if (in_array($loai, ['quarantine-lines', 'stock-qc-lines'], true)) {
            kiem_vai_tro($u, ['WAREHOUSE_MANAGER', 'DIRECTOR']);
            self::tra_ve(
                DanhSachChonModel::dong_qc_ton($loai === 'stock-qc-lines' ? 'AVAILABLE' : 'QUARANTINE')
            );
            return;
        }
        if ($loai === 'workshops') {
            kiem_vai_tro($u, ['PLANNER', 'WORKSHOP_OWNER']);
            self::tra_ve(DanhSachChonModel::xuong($u));
            return;
        }
        if ($loai === 'qc-failed-lines') {
            kiem_vai_tro($u, ['WAREHOUSE_MANAGER', 'QC_INSPECTOR', 'DIRECTOR']);
            self::tra_ve(DanhSachChonModel::dong_qc_loi());
            return;
        }
        if ($loai === 'customer-orders') {
            kiem_vai_tro($u, ['PLANNER']);
            $don = DonHangModel::danh_sach($u, ['per_page' => 100])['data'];
            $don = array_filter(
                $don,
                fn($d) => in_array($d['status'], ['RECEIVED', 'APPROVED', 'IN_PROGRESS'], true)
            );
            self::tra_ve(
                array_values(
                    array_map(
                        fn($d) => ['id' => $d['id'], 'code' => $d['code'], 'status' => $d['status']],
                        $don
                    )
                )
            );
            return;
        }
        if ($loai === 'warehouse-locations' && array_key_exists('warehouse_id', $q)) {
            kiem_vai_tro($u, ['WAREHOUSE_MANAGER', 'WAREHOUSE_STAFF']);
            self::tra_ve(DanhSachChonModel::vi_tri_cua_kho($q['warehouse_id']));
            return;
        }
        if (isset(self::DANH_MUC_THEO_VAI_TRO[$loai])) {
            kiem_vai_tro($u, self::DANH_MUC_THEO_VAI_TRO[$loai]);
            $kq = DuLieuDanhMucModel::danh_sach($loai, ['per_page' => 100, 'q' => $q['q'] ?? null]);
            self::tra_ve(
                array_values(array_filter($kq['data'], fn($r) => ($r['is_active'] ?? null) !== false))
            );
            return;
        }
        $rieng = [
            'lots' => [
                ['WAREHOUSE_MANAGER', 'WAREHOUSE_STAFF', 'QC_INSPECTOR', 'DIRECTOR'],
                fn() => DanhSachChonModel::lo()
            ],
            'purchase-order-lines' => [
                ['WAREHOUSE_MANAGER'],
                fn() => DanhSachChonModel::dong_don_mua_cho_nhan()
            ],
            'customers' => [['PLANNER'], fn() => DanhSachChonModel::khach_hang()],
            'users' => [['DIRECTOR', 'WAREHOUSE_MANAGER'], fn() => DanhSachChonModel::nguoi_dung()],
            'warehouse-managers' => [
                ['WORKSHOP_OWNER', 'WAREHOUSE_MANAGER'],
                fn() => DanhSachChonModel::quan_ly_kho()
            ]
        ];
        if (isset($rieng[$loai])) {
            kiem_vai_tro($u, $rieng[$loai][0]);
            self::tra_ve($rieng[$loai][1]());
            return;
        }
        if ($loai === 'business-plans') {
            kiem_vai_tro($u, ['PURCHASER', 'WORKSHOP_OWNER', 'WAREHOUSE_STAFF', 'PLANNER']);
            $kh = KeHoachMuaBanModel::danh_sach($u, ['per_page' => 100])['data'];
            self::tra_ve(array_values(array_filter($kh, fn($r) => $r['status'] === 'APPROVED')));
            return;
        }
        if ($loai === 'purchase-orders') {
            kiem_vai_tro($u, quyen('read')['purchase-orders']);
            $don = DonMuaHangModel::danh_sach($u, ['per_page' => 100])['data'];
            self::tra_ve(array_map(fn($r) => DonMuaHangModel::chi_tiet($u, $r['id']), $don));
            return;
        }
        if ($loai === 'finished-reports') {
            kiem_vai_tro($u, quyen('read')['finished-reports']);
            $bc = BaoCaoThanhPhamModel::danh_sach($u, ['status' => 'SUBMITTED', 'per_page' => 100])['data'];
            self::tra_ve(array_map(fn($r) => BaoCaoThanhPhamModel::chi_tiet($u, $r['id']), $bc));
            return;
        }
        if ($loai === 'production-reports') {
            kiem_vai_tro($u, quyen('read')['production-reports']);
            $bc = BaoCaoSanXuatModel::danh_sach($u, ['status' => 'SUBMITTED', 'per_page' => 100])['data'];
            $day_du = array_map(fn($r) => BaoCaoSanXuatModel::chi_tiet($u, $r['id']), $bc);
            self::tra_ve(array_values(array_filter($day_du, fn($r) => $r['report_purpose'] === 'NHU_CAU')));
            return;
        }
        if ($loai === 'stock-requests') {
            kiem_vai_tro($u, ['PLANNER', 'WAREHOUSE_MANAGER']);
            $yc = YeuCauKhoModel::danh_sach($u, ['per_page' => 100])['data'];
            self::tra_ve(array_map(fn($r) => YeuCauKhoModel::chi_tiet($u, $r['id']), $yc));
            return;
        }
        if ($loai === 'production-plans') {
            kiem_vai_tro($u, quyen('read')['production-plans']);
            $kh = KeHoachSanXuatModel::danh_sach($u, ['per_page' => 100])['data'];
            self::tra_ve(array_map(fn($r) => KeHoachSanXuatModel::chi_tiet($u, $r['id']), $kh));
            return;
        }
        if ($loai === 'quality-campaigns') {
            kiem_vai_tro($u, ['QC_INSPECTOR', 'DIRECTOR']);
            $lich = DotKiemTraQcModel::danh_sach($u, ['status' => 'IN_PROGRESS', 'per_page' => 100])['data'];
            self::tra_ve(array_map(fn($r) => DotKiemTraQcModel::chi_tiet($u, $r['id']), $lich));
            return;
        }
        // Còn lại: danh mục khác chỉ quản lý kho được chọn (giống catalog.lookup).
        kiem_vai_tro($u, ['WAREHOUSE_MANAGER']);
        loi(
            !DuLieuDanhMucModel::ho_tro($loai),
            'NOT_IMPLEMENTED',
            'Dữ liệu chọn chưa được triển khai với MySQL.',
            501
        );
        self::tra_ve(DuLieuDanhMucModel::danh_sach($loai, array_merge($q, ['per_page' => 100]))['data']);
    }
}
