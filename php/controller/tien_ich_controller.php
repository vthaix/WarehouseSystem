<?php
// =============================================================================
// CÁC ĐƯỜNG DẪN PHỤ: đầu lô, tra cứu dữ liệu kho cho quản lý kho / chủ xưởng, danh sách module.
// =============================================================================

class TienIchController extends ControllerCoSo
{
    private const XEM_DAU_LO = ['WAREHOUSE_MANAGER', 'QC_INSPECTOR', 'DIRECTOR'];

    public static function danh_sach_dau_lo(): void
    {
        kiem_vai_tro(self::$nguoi_dung, self::XEM_DAU_LO);
        $kq = DauLoModel::danh_sach(self::$tham_so);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }

    public static function chi_tiet_dau_lo(string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, self::XEM_DAU_LO);
        self::tra_ve(DauLoModel::chi_tiet($ma));
    }

    /** ?resource=inventory (mặc định) | items | categories | warehouses | warehouse-locations | lots. */
    public static function tra_cuu_du_lieu(): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['WAREHOUSE_MANAGER', 'WORKSHOP_OWNER']);
        $q = self::$tham_so;
        $loai = dau_tien($q['resource'] ?? null, 'inventory');
        unset($q['resource']);
        loi(
            !in_array(
                $loai,
                ['inventory', 'items', 'categories', 'warehouses', 'warehouse-locations', 'lots'],
                true
            ),
            'VALIDATION_ERROR',
            'Loại dữ liệu tra cứu không hợp lệ.'
        );
        if ($loai !== 'inventory') {
            chi_cac_truong($q, ['page', 'per_page', 'q', 'kind', 'sort']);
        }
        $kq =
            $loai === 'inventory'
                ? BaoCaoKhoModel::lay_bao_cao(self::$nguoi_dung, 'inventory', $q)
                : DuLieuDanhMucController::danh_sach_theo_quyen(self::$nguoi_dung, $loai, $q);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }

    /** Module nghiệp vụ người dùng được xem ít nhất một chức năng. */
    public static function danh_sach_module(): void
    {
        $u = self::$nguoi_dung;
        $doc = quyen('read');
        $kq = [];
        foreach (quyen('registry') as $m) {
            $duoc = false;
            foreach ($m['resources'] as $r) {
                $vai_tro =
                    $doc[$r] ??
                    ((str_starts_with($r, 'reports/') ? BaoCaoKhoModel::vai_tro(substr($r, 8)) : null) ?? []);
                if (in_array('*', $vai_tro, true) || array_intersect($u['roles'], $vai_tro)) {
                    $duoc = true;
                }
            }
            if ($duoc) {
                $kq[] = ['name' => $m['name'], 'status' => $m['status'], 'uc' => $m['uc']];
            }
        }
        self::tra_ve($kq);
    }
}
