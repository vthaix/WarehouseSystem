<?php
// =============================================================================
// THỨ TỰ LẤY LÔ VÀ GỢI Ý Ô CẤT HÀNG — giống src/shared/storage-queue.js
//   Lấy lô: hạn dùng sớm trước, cùng hạn thì lô nhập kho trước, rồi theo mã lô.
//   Gợi ý ô: hạn dùng dưới 3 tháng → ô phía ngoài; 3–6 tháng → ô ở giữa; trên 6 tháng → ô phía trong.
// =============================================================================

class ThuTuLuuKhoModel extends ModelCoSo
{
    /** Phần ngày (YYYY-MM-DD) của hạn dùng; không có thì null. */
    public static function ngay($v): ?string
    {
        $ngay = phan_ngay($v);
        return co_gia_tri($ngay) ? (string) $ngay : null;
    }

    /** Thời điểm (mili giây) nhập kho đầu tiên; chưa nhập thì xếp cuối (vô cực). */
    private static function moc($v): float
    {
        if (!co_gia_tri($v)) {
            return INF;
        }
        $ms = strtotime((string) $v);
        return $ms === false
            ? NAN
            : $ms * 1000.0 + (preg_match('/\.(\d{3})/', (string) $v, $m) ? (int) $m[1] : 0);
    }

    /** So sánh hai lô để xếp thứ tự lấy hàng (giống compare()). */
    public static function so_sanh(array $a, array $b): int
    {
        $c = strcmp(
            self::ngay($a['expiry_date'] ?? null) ?? '9999-12-31',
            self::ngay($b['expiry_date'] ?? null) ?? '9999-12-31'
        );
        if ($c) {
            return $c < 0 ? -1 : 1;
        }
        $hieu = self::moc($a['first_received_at'] ?? null) - self::moc($b['first_received_at'] ?? null);
        if (!is_nan($hieu) && $hieu != 0) {
            return $hieu < 0 ? -1 : 1;
        }
        return strnatcmp((string) $a['id'], (string) $b['id']) <=> 0;
    }

    /** Cộng số tháng, giữ ngày cuối tháng nếu tháng đích ngắn hơn. */
    public static function cong_thang(string $ngay, int $so_thang): string
    {
        [$nam, $thang, $ngay_t] = array_map('intval', explode('-', $ngay));
        $tong = $nam * 12 + ($thang - 1) + $so_thang;
        $nam_moi = intdiv($tong, 12);
        $thang_moi = ($tong % 12) + 1;
        $cuoi = (int) gmdate('t', gmmktime(0, 0, 0, $thang_moi, 1, $nam_moi));
        return sprintf('%04d-%02d-%02d', $nam_moi, $thang_moi, min($ngay_t, $cuoi));
    }

    /** 0: hạn dưới 3 tháng (hoặc không có hạn), 1: từ 3 đến 6 tháng, 2: trên 6 tháng. */
    public static function nhom_han(?string $han, ?string $hom_nay = null): int
    {
        $hom_nay ??= gmdate('Y-m-d', intdiv(bay_gio_ms() + 7 * 3600000, 1000));
        if (!$han || $han < self::cong_thang($hom_nay, 3)) {
            return 0;
        }
        return $han <= self::cong_thang($hom_nay, 6) ? 1 : 2;
    }

    /** Gợi ý ô cất lô trong các ô được phép ($o), dựa trên hạn dùng và các lô cùng mặt hàng đang lưu ($da_luu). */
    public static function goi_y(array $lo, array $o, array $da_luu = []): array
    {
        $han = self::ngay($lo['expiry_date'] ?? null);
        $cac_han = array_values(
            array_filter(array_map(fn($r) => self::ngay($r['expiry_date'] ?? null), $da_luu))
        );
        sort($cac_han, SORT_STRING);
        $sau_cung = (bool) $han && (!$cac_han || $han >= end($cac_han));
        $muc = self::nhom_han($han);
        $nhom = [];
        foreach ($o as $l) {
            $nhom[
                co_gia_tri($l['zone_name'] ?? null)
                    ? $l['zone_name']
                    : chuoi_js(dau_tien($l['zone_category_id'] ?? null, 'general'))
            ][] = $l;
        }
        $vung = [];
        foreach ($nhom as $ds) {
            usort(
                $ds,
                fn($a, $b) => (float) dau_tien($a['depth'] ?? null, 1) <=>
                (float) dau_tien($b['depth'] ?? null, 1) ?:
                strnatcasecmp(
                    chuoi_js(dau_tien($a['code'] ?? null, $a['id'])),
                    chuoi_js(dau_tien($b['code'] ?? null, $b['id']))
                )
            );
            foreach ($ds as $i => $l) {
                $vung[(string) $l['id']] = min(2, intdiv($i * 3, count($ds)));
            }
        }
        $xep = array_values(
            array_filter($o, fn($l) => ($l['is_active'] ?? null) !== false && ($l['is_active'] ?? null) !== 0)
        );
        usort(
            $xep,
            fn($a, $b) => (int) co_gia_tri($b['zone_category_id'] ?? null) -
            (int) co_gia_tri($a['zone_category_id'] ?? null) ?:
            abs($vung[(string) $a['id']] - $muc) - abs($vung[(string) $b['id']] - $muc) ?:
            ($sau_cung
                ? (float) dau_tien($b['depth'] ?? null, 1) <=> (float) dau_tien($a['depth'] ?? null, 1)
                : (float) dau_tien($a['depth'] ?? null, 1) <=> (float) dau_tien($b['depth'] ?? null, 1)) ?:
            (int) $a['id'] <=> (int) $b['id']
        );
        $dau = $xep[0] ?? null;
        return [
            'location_id' => $dau ? (string) $dau['id'] : null,
            'location_ids' => array_values(
                array_map(
                    fn($l) => (string) $l['id'],
                    array_filter(
                        $xep,
                        fn($l) => $vung[(string) $l['id']] === $muc &&
                            (int) co_gia_tri($l['zone_category_id'] ?? null) ===
                                (int) co_gia_tri($dau['zone_category_id'] ?? null)
                    )
                )
            ),
            'reason' => !$han
                ? 'Chưa có hạn dùng: ưu tiên ô phía ngoài.'
                : [
                    'Hạn dùng dưới 3 tháng · Ô phía ngoài.',
                    'Hạn dùng từ 3 đến 6 tháng · Ô ở giữa.',
                    'Hạn dùng trên 6 tháng · Ô phía trong.'
                ][$muc]
        ];
    }
}
