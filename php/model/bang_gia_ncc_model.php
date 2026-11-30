<?php
// =============================================================================
// BẢNG GIÁ NHÀ CUNG CẤP CỦA NGUYÊN VẬT LIỆU (cột NguyenVatLieu.BangGiaNCC, dạng JSON)
//   Giống src/shared/supplier-terms.js: giá ước lượng = trung bình giá chào của các
//   nhà cung cấp đang hoạt động; kèm giá thấp nhất, cao nhất và từng lời chào giá.
// =============================================================================

class BangGiaNccModel extends ModelCoSo
{
    /** Giá ước lượng từ các lời chào giá; không có lời chào nào thì null. */
    public static function uoc_luong(array $chao_gia): ?array
    {
        if (!$chao_gia) {
            return null;
        }
        $gia = array_map(fn($o) => gia(chuoi_js($o['unit_price'] ?? null)), $chao_gia);
        $n = count($gia);
        return [
            'method' => 'SUPPLIER_AVERAGE',
            'unit_price' => tien(intdiv(array_sum($gia) + intdiv($n, 2), $n)),
            'min_unit_price' => tien(min($gia)),
            'max_unit_price' => tien(max($gia)),
            'offers' => $chao_gia
        ];
    }

    /** Mọi nguyên vật liệu đang hoạt động kèm giá ước lượng (purchase-plan-price-options). */
    public static function danh_muc(): array
    {
        $vat_lieu = self::tat_ca(
            'SELECT i.MaBanGhi,i.Ten,n.BangGiaNCC' .
                ' FROM MatHang i' .
                ' JOIN NguyenVatLieu n ON n.MaMatHang=i.MaBanGhi' .
                ' WHERE i.ConHoatDong=1'
        );
        $ncc = [];
        foreach (self::tat_ca('SELECT MaBanGhi,Ten FROM NhaCungCap WHERE ConHoatDong=1') as $s) {
            $ncc[(string) $s['id']] ??= $s['name'];
        }
        return array_map(function ($m) use ($ncc) {
            $chao_gia = [];
            foreach (is_array($m['BangGiaNCC']) ? $m['BangGiaNCC'] : [] as $o) {
                $ma_ncc = chuoi_js($o['supplier_id'] ?? null);
                if (array_key_exists($ma_ncc, $ncc)) {
                    $chao_gia[] = array_merge($o, ['supplier_name' => $ncc[$ma_ncc]]);
                }
            }
            return [
                'id' => (string) $m['id'],
                'name' => $m['name'],
                'estimate' => self::uoc_luong($chao_gia)
            ];
        }, $vat_lieu);
    }
}
