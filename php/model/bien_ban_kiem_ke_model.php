<?php
// =============================================================================
// BIÊN BẢN KIỂM KÊ (UC-28) — phần dùng ở đợt 1: biên bản thiếu hàng làm nguồn lập kế hoạch bù.
//   Dữ liệu biên bản lưu ở DotKiemKe.BienBanDuLieu (JSON các dòng lô lúc gửi biên bản).
//   Phần còn lại của UC-28 viết ở đợt 5.
// =============================================================================

class BienBanKiemKeModel extends ModelCoSo
{
    /** Số lượng không âm "12.500" → 12500; giá trị số cũng được (giống qty(String(v),false)). */
    private static function luong($v): int
    {
        return so_luong(is_string($v) ? $v : (string) $v, false);
    }

    /**
     * Thêm vào mỗi dòng biên bản: lượng yêu cầu, lượng dùng được, lượng thiếu
     * (giống deficits() trong src/shared/minute-compensations.js).
     */
    public static function thieu_hut(array $dong): array
    {
        return array_map(function ($r) {
            $yeu_cau = self::luong($r['system_quantity'] ?? ($r['planned_quantity'] ?? 0));
            $dem = isset($r['counted_quantity']) ? self::luong($r['counted_quantity']) : null;
            $dat = isset($r['passed_quantity']) ? self::luong($r['passed_quantity']) : null;
            $thuc = $dem ?? (isset($r['inspected_quantity']) ? self::luong($r['inspected_quantity']) : null);
            $dung_duoc = $dat ?? $thuc;
            if ($dung_duoc !== null && $dem !== null && $dem < $dung_duoc) {
                $dung_duoc = $dem;
            }
            return array_merge($r, [
                'required_quantity' => thap_phan($yeu_cau),
                'usable_quantity' => $dung_duoc === null ? null : thap_phan($dung_duoc),
                'missing_received_quantity' => $thuc === null ? null : thap_phan(max(0, $yeu_cau - $thuc)),
                'shortage_quantity' => $dung_duoc === null ? null : thap_phan(max(0, $yeu_cau - $dung_duoc))
            ]);
        }, $dong);
    }

    /** Khóa gom nhóm: nguyên vật liệu theo mặt hàng; thành phẩm theo mặt hàng + đơn hàng + xưởng. */
    private static function khoa_nhom(array $l): string
    {
        $tp = ($l['kind'] ?? null) === 'FINISHED_PRODUCT';
        return implode(':', [
            $l['kind'] ?? '',
            $l['item_id'] ?? '',
            $tp ? $l['customer_order_id'] ?? '' : '',
            $tp ? $l['workshop_id'] ?? '' : ''
        ]);
    }

    /** Biên bản đã gửi làm nguồn bù: các mặt hàng thiếu, đã lập bù bao nhiêu, còn bao nhiêu. */
    public static function nguon_bu($ma, bool $khoa = false): array
    {
        loi(!la_ma($ma), 'NOT_FOUND', 'Biên bản nguồn không hợp lệ.', 404);
        $dot = self::mot(
            "SELECT * FROM DotKiemKe WHERE MaBanGhi=? AND BienBanTrangThai='SUBMITTED'" .
                ($khoa ? ' FOR UPDATE' : ''),
            [(string) $ma]
        );
        loi(!$dot, 'NOT_FOUND', 'Chỉ lập bù từ biên bản đã gửi.', 404);
        $dong = is_array($dot['BienBanDuLieu']) ? $dot['BienBanDuLieu'] : [];
        $lo = self::tat_ca(
            'SELECT l.MaBanGhi AS lot_id,l.MaMatHang,i.Loai,p.MaDonHang,p.MaXuong' .
                ' FROM LoLichKiemTra q' .
                ' JOIN ChiTietLo l ON l.MaBanGhi=q.MaChiTietLo' .
                ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                ' LEFT JOIN KeHoachSanXuat p ON p.MaBanGhi=l.MaKeHoachSanXuat' .
                ' WHERE q.MaLichKiemTra=?',
            [(string) $ma]
        );
        $dong = self::thieu_hut(
            array_map(function ($x) use ($lo, $dot) {
                $thong_tin = [];
                if (!empty($x['lot_id'])) {
                    foreach ($lo as $l) {
                        if ((string) $l['lot_id'] === (string) $x['lot_id']) {
                            $thong_tin = $l;
                            break;
                        }
                    }
                }
                $loai =
                    $x['kind'] ?? null ?:
                    ($thong_tin['kind'] ?? null ?:
                    (($dot['quality_kind'] ?? null) === 'MATERIAL'
                        ? 'MATERIAL'
                        : 'FINISHED_PRODUCT'));
                return array_merge($thong_tin, $x, ['kind' => $loai]);
            }, $dong)
        );

        $nhom = [];
        foreach ($dong as $d) {
            if (
                empty($d['item_id']) ||
                empty($d['shortage_quantity']) ||
                self::luong($d['shortage_quantity']) === 0
            ) {
                continue;
            }
            $k = self::khoa_nhom($d);
            $nhom[$k] ??= array_merge($d, [
                'item_id' => (string) $d['item_id'],
                'shortage_quantity' => '0.000'
            ]);
            $nhom[$k]['shortage_quantity'] = thap_phan(
                self::luong($nhom[$k]['shortage_quantity']) + self::luong($d['shortage_quantity'])
            );
        }
        $da_bu = self::tat_ca(
            "SELECT 'MATERIAL' AS kind,l.MaMatHang,l.SoLuong,p.MaBanGhi AS plan_id,p.Ma," .
                'NULL AS customer_order_id,NULL AS workshop_id' .
                ' FROM KeHoachMuaBan p' .
                ' JOIN ChiTietKeHoachMuaBan l ON l.MaKeHoachKinhDoanh=p.MaBanGhi' .
                " WHERE p.MaBienBanBu=? AND p.TrangThai NOT IN ('REJECTED','CANCELLED')" .
                ' UNION ALL' .
                " SELECT 'FINISHED_PRODUCT',l.MaMatHang,l.SoLuong,p.MaBanGhi,p.Ma,p.MaDonHang," .
                'p.MaXuong' .
                ' FROM KeHoachSanXuat p' .
                ' JOIN ChiTietKeHoachSanXuat l ON l.MaKeHoachSanXuat=p.MaBanGhi' .
                " AND l.LoaiChiTiet='THANH_PHAM'" .
                " WHERE p.MaBienBanBu=? AND p.TrangThai<>'CANCELLED'",
            [(string) $ma, (string) $ma]
        );
        $dong_bu = array_map(function ($l) use ($da_bu) {
            $da_lap = 0;
            foreach ($da_bu as $u) {
                if (self::khoa_nhom($u) === self::khoa_nhom($l)) {
                    $da_lap += self::luong($u['quantity']);
                }
            }
            return array_merge($l, [
                'planned_compensation_quantity' => thap_phan($da_lap),
                'remaining_compensation_quantity' => thap_phan(
                    max(0, self::luong($l['shortage_quantity']) - $da_lap)
                )
            ]);
        }, array_values($nhom));
        return [
            'id' => (string) $dot['id'],
            'code' => 'BB-' . $dot['code'],
            'lines' => $dong_bu,
            'plans' => array_map(
                fn($p) => ['id' => (string) $p['plan_id'], 'code' => $p['code'], 'kind' => $p['kind']],
                $da_bu
            ),
            'rows' => $dong
        ];
    }

    /** String(x[k]) của JavaScript, phân biệt trường không có ("undefined") với trường null ("null"). */
    private static function chuoi_truong(array $x, string $k): string
    {
        return array_key_exists($k, $x) ? chuoi_js($x[$k]) : 'undefined';
    }

    /**
     * Kế hoạch bù lập từ biên bản không được vượt phần thiếu còn lại (giống validate() trong minute-compensations.js).
     * $loai: MATERIAL (kế hoạch mua) hoặc FINISHED_PRODUCT (kế hoạch sản xuất, cùng đơn hàng và xưởng của $ngu_canh).
     * $yeu_cau: các dòng [{item_id, quantity}] của kế hoạch; $tru: mã kế hoạch đang sửa (không tính phần đã lập của nó).
     */
    public static function kiem_bu(
        $ma,
        string $loai,
        array $yeu_cau,
        $tru = null,
        array $ngu_canh = []
    ): array {
        $nguon = self::nguon_bu($ma, true);
        $gioi_han = [];
        foreach ($nguon['lines'] as $l) {
            if (($l['kind'] ?? null) !== $loai) {
                continue;
            }
            if (
                $loai !== 'MATERIAL' &&
                (self::chuoi_truong($l, 'customer_order_id') !==
                    self::chuoi_truong($ngu_canh, 'customer_order_id') ||
                    self::chuoi_truong($l, 'workshop_id') !== self::chuoi_truong($ngu_canh, 'workshop_id'))
            ) {
                continue;
            }
            $gioi_han[$l['item_id']] = self::luong($l['shortage_quantity']);
        }
        loi(!$yeu_cau, 'VALIDATION_ERROR', 'Kế hoạch bù cần mặt hàng.');
        $tp = $loai === 'FINISHED_PRODUCT';
        $sql = $tp
            ? 'SELECT l.MaMatHang,l.SoLuong' .
                ' FROM KeHoachSanXuat p' .
                ' JOIN ChiTietKeHoachSanXuat l ON l.MaKeHoachSanXuat=p.MaBanGhi' .
                " AND l.LoaiChiTiet='THANH_PHAM'" .
                " WHERE p.MaBienBanBu=? AND p.TrangThai NOT IN ('REJECTED','CANCELLED')" .
                ' AND p.MaDonHang=? AND p.MaXuong=?'
            : 'SELECT l.MaMatHang,l.SoLuong' .
                ' FROM KeHoachMuaBan p' .
                ' JOIN ChiTietKeHoachMuaBan l ON l.MaKeHoachKinhDoanh=p.MaBanGhi' .
                " WHERE p.MaBienBanBu=? AND p.TrangThai NOT IN ('REJECTED','CANCELLED')";
        $tham_so = $tp
            ? [(string) $ma, $ngu_canh['customer_order_id'] ?? null, $ngu_canh['workshop_id'] ?? null]
            : [(string) $ma];
        if ($tru !== null) {
            $sql .= ' AND p.MaBanGhi<>?';
            $tham_so[] = (string) $tru;
        }
        $da_lap = self::tat_ca($sql . ' FOR UPDATE', $tham_so);
        foreach (array_merge($da_lap, $yeu_cau) as $l) {
            $k = chuoi_js($l['item_id']);
            $con = ($gioi_han[$k] ?? 0) - self::luong($l['quantity']);
            loi(
                $con < 0,
                'SOURCE_LIMIT_EXCEEDED',
                'Lượng bù vượt phần thiếu còn lại của biên bản hoặc mặt hàng sai nguồn.'
            );
            $gioi_han[$k] = $con;
        }
        return $nguon;
    }

    /** Các biên bản còn hàng thiếu chưa lập bù hết (bộ phận lập kế hoạch, ban giám đốc). */
    public static function danh_sach_nguon_bu(array $u): array
    {
        kiem_vai_tro($u, ['PLANNER', 'DIRECTOR']);
        $ket_qua = [];
        foreach (
            self::tat_ca(
                'SELECT MaBanGhi' .
                    ' FROM DotKiemKe' .
                    " WHERE BienBanTrangThai='SUBMITTED' AND BienBanDuLieu IS NOT NULL" .
                    ' ORDER BY MaBanGhi DESC' .
                    ' LIMIT 200'
            )
            as $r
        ) {
            $nguon = self::nguon_bu($r['id']);
            foreach ($nguon['lines'] as $l) {
                if (self::luong($l['remaining_compensation_quantity']) > 0) {
                    $ket_qua[] = $nguon;
                    break;
                }
            }
        }
        return $ket_qua;
    }
}
