<?php
// =============================================================================
// ĐẦU LÔ (bảng LoHang) xem cho quản lý kho / QA-QC / Ban giám đốc — giống GET /lot-headers
// trong src/shared/ModuleRoutes.js: danh sách đầu lô và các dòng lô (ChiTietLo) của một đầu lô.
// =============================================================================

class DauLoModel extends ModelCoSo
{
    public static function danh_sach(array $q): array
    {
        chi_cac_truong($q, ['page', 'per_page']);
        $p = phan_trang($q);
        $tong = (int) self::mot('SELECT COUNT(*) AS total FROM LoHang')['total'];
        $dong = self::tat_ca('SELECT * FROM LoHang ORDER BY MaBanGhi DESC LIMIT ? OFFSET ?', [
            $p['per_page'],
            $p['offset']
        ]);
        return [
            'data' => array_map(fn($r) => array_merge($r, ['id' => (string) $r['id']]), $dong),
            'meta' => ['page' => $p['page'], 'per_page' => $p['per_page'], 'total' => $tong]
        ];
    }

    public static function chi_tiet(string $ma): array
    {
        loi(!preg_match('/^[1-9]\d*$/', $ma), 'NOT_FOUND', 'Không có lô.', 404);
        $r = self::mot('SELECT * FROM LoHang WHERE MaBanGhi=?', [$ma]);
        loi(!$r, 'NOT_FOUND', 'Không có lô.', 404);
        $dong = self::tat_ca(
            'SELECT d.*,i.Ten AS item_name' .
                ' FROM ChiTietLo d' .
                ' JOIN MatHang i ON i.MaBanGhi=d.MaMatHang' .
                ' WHERE d.MaLoHang=?' .
                ' ORDER BY d.MaBanGhi',
            [$ma]
        );
        return array_merge($r, [
            'id' => (string) $r['id'],
            'details' => array_map(
                fn($d) => array_merge($d, [
                    'id' => (string) $d['id'],
                    'lot_header_id' => (string) $d['lot_header_id']
                ]),
                $dong
            )
        ]);
    }
}
