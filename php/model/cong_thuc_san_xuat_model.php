<?php
// =============================================================================
// CÔNG THỨC ĐỊNH LƯỢNG: thành phẩm cần bao nhiêu nguyên vật liệu (config/cong_thuc_san_xuat.php).
//   Giống src/shared/production-recipes.js. Dùng khi lập kế hoạch sản xuất (UC-04)
//   và khi chủ xưởng đối chiếu nguyên vật liệu của kế hoạch.
// =============================================================================

class CongThucSanXuatModel extends ModelCoSo
{
    /**
     * Tính nguyên vật liệu cho danh sách thành phẩm [{item_id, quantity}].
     * Trả về phiên bản công thức, từng dòng công thức đã dùng và tổng nguyên vật liệu (làm tròn lên 0,001).
     */
    public static function tinh($thanh_pham): array
    {
        loi(
            !is_array($thanh_pham) || !array_is_list($thanh_pham) || !$thanh_pham || count($thanh_pham) > 100,
            'VALIDATION_ERROR',
            'Chọn từ 1 đến 100 dòng thành phẩm.'
        );
        $cau_hinh = require __DIR__ . '/../config/cong_thuc_san_xuat.php';
        $hang = self::tat_ca(
            'SELECT i.MaBanGhi,i.Ma,i.Ten,i.Loai,i.ConHoatDong,u.Ten AS unit_name' .
                ' FROM MatHang i' .
                ' JOIN DonViTinh u ON u.MaBanGhi=i.MaDonViTinh'
        );
        $theo_ma = [];
        $theo_code = [];
        foreach ($hang as $h) {
            $theo_ma[(string) $h['id']] = $h;
            $theo_code[$h['code']] = $h;
        }
        $tong = [];
        $cong_thuc = [];
        foreach ($thanh_pham as $dong) {
            chi_cac_truong($dong, ['item_id', 'quantity']);
            $sp = $theo_ma[chuoi_js($dong['item_id'] ?? null)] ?? null;
            loi(
                !$sp || $sp['kind'] !== 'FINISHED_PRODUCT' || !$sp['is_active'],
                'VALIDATION_ERROR',
                'Thành phẩm không hợp lệ.'
            );
            $dinh_luong = $cau_hinh['recipes'][$sp['code']] ?? null;
            loi(
                !$dinh_luong,
                'RECIPE_MISSING',
                'Chưa cấu hình công thức cho ' .
                    $sp['name'] .
                    '. Chọn nhập định lượng thủ công hoặc bổ sung công thức.',
                422
            );
            foreach ($dinh_luong as $code => $luong) {
                $nvl = $theo_code[$code] ?? null;
                loi(
                    !$nvl || $nvl['kind'] !== 'MATERIAL' || !$nvl['is_active'],
                    'RECIPE_MISSING',
                    'nguyên vật liệu ' . $code . ' trong công thức chưa hoạt động.',
                    422
                );
                $ma = (string) $nvl['id'];
                $tong[$ma] =
                    ($tong[$ma] ?? 0) + so_luong(chuoi_js($dong['quantity'] ?? null)) * so_luong($luong);
                $cong_thuc[] = [
                    'product_code' => $sp['code'],
                    'product_name' => $sp['name'],
                    'item_id' => $ma,
                    'item_code' => $code,
                    'item_name' => $nvl['name'],
                    'unit' => $nvl['unit_name'],
                    'per_unit_quantity' => $luong,
                    'output_quantity' => chuoi_js($dong['quantity'])
                ];
            }
        }
        $nguyen_lieu = [];
        foreach ($tong as $ma => $gia_tri) {
            $nguyen_lieu[] = [
                'item_id' => (string) $ma,
                'required_quantity' => thap_phan(intdiv($gia_tri + 999, 1000))
            ];
        }
        return [
            'version' => $cau_hinh['version'],
            'description' => $cau_hinh['description'],
            'formulas' => $cong_thuc,
            'materials' => $nguyen_lieu
        ];
    }
}
