<?php
// =============================================================================
// HIỂN THỊ GIÁ TRỊ cho người đọc (giống public/js/presentation.js và number-format.js):
//   số 1500.500 → "1.500,5"; ngày giờ → "08:30 - 28/11/2026"; trạng thái → nhãn tiếng Việt.
// =============================================================================

/** Số máy → chữ hiển thị: dấu . phân cách nghìn, dấu , thập phân, bỏ số 0 thừa. */
function hien_so($gia_tri): string
{
    if ($gia_tri === null) {
        return '';
    }
    $chu = is_bool($gia_tri) ? ($gia_tri ? 'true' : 'false') : (string) $gia_tri;
    if (!preg_match('/^(-?)(\d+)(?:\.(\d+))?$/', $chu, $m)) {
        return $chu;
    }
    $nguyen = preg_replace('/\B(?=(\d{3})+$)/', '.', preg_replace('/^0+(?=\d)/', '', $m[2]));
    $le = rtrim($m[3] ?? '', '0');
    return $m[1] . $nguyen . ($le !== '' ? ',' . $le : '');
}

/** Tên trường luôn là số (kể cả số nguyên): …quantity, …price, …amount… */
function la_truong_so(string $khoa): bool
{
    return preg_match('/(quantity|price|amount|percentage|difference)$|^total$/', $khoa) === 1;
}

/** Số nguyên kiểu (1234).toLocaleString('vi-VN') → "1.234". */
function so_viet(int $n): string
{
    return number_format($n, 0, ',', '.');
}

/** Nhãn tiếng Việt của trạng thái / mã (labels). */
function nhan($gia_tri)
{
    $nhan = dieu_huong('labels');
    return (is_string($gia_tri) || is_int($gia_tri)) && isset($nhan[(string) $gia_tri])
        ? $nhan[(string) $gia_tri]
        : null;
}

/** Tên tiếng Việt của một trường (fieldLabel). */
function ten_truong(string $khoa): string
{
    return dieu_huong('fields')[$khoa] ?? 'Thông tin bổ sung';
}

/** Ngày → "dd/mm/yyyy"; ngày giờ (UTC) → "HH:MM - dd/mm/yyyy" giờ Việt Nam; không phải ngày → null. */
function hien_ngay($gia_tri): ?string
{
    if (!is_string($gia_tri)) {
        return null;
    }
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $gia_tri, $m)) {
        return $m[3] . '/' . $m[2] . '/' . $m[1];
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}/', $gia_tri)) {
        return null;
    }
    $chuan = preg_match('/(Z|[+-]\d{2}:\d{2})$/', $gia_tri)
        ? $gia_tri
        : str_replace(' ', 'T', $gia_tri) . 'Z';
    try {
        $thoi_diem = new DateTime($chuan);
    } catch (Exception $loi) {
        return null;
    }
    $thoi_diem->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'));
    return $thoi_diem->format('H:i - d/m/Y');
}

/** Giá trị một ô trong bảng / chi tiết (giống format(value,key,record) của presentation.js). */
function hien_thi($gia_tri, string $khoa = '', array $ban_ghi = [])
{
    if ($gia_tri === null) {
        return $khoa === 'counted_quantity' || $khoa === 'actual_quantity' ? 'Chưa kiểm đếm' : '—';
    }
    if ($khoa === 'code' && !empty($ban_ghi['display_code'])) {
        return $ban_ghi['display_code'];
    }
    if ($khoa === 'customer_order_code' && !empty($ban_ghi['customer_order_display_code'])) {
        return $ban_ghi['customer_order_display_code'];
    }
    if ($khoa === 'production_plan_code' && !empty($ban_ghi['production_plan_display_code'])) {
        return $ban_ghi['production_plan_display_code'];
    }
    if (in_array($khoa, ['order_total', 'quoted_total', 'total_amount', 'line_total'], true)) {
        return hien_so($gia_tri) . ' ₫';
    }
    if ($khoa === 'note' && is_string($gia_tri)) {
        $ghi_chu = preg_replace('/\bNVL\b(?!-)/', 'nguyên vật liệu', $gia_tri);
        if (!empty($ban_ghi['production_plan_code']) && !empty($ban_ghi['production_plan_display_code'])) {
            $ghi_chu = str_replace(
                $ban_ghi['production_plan_code'],
                $ban_ghi['production_plan_display_code'],
                $ghi_chu
            );
        }
        if (!empty($ban_ghi['customer_order_code']) && !empty($ban_ghi['customer_order_display_code'])) {
            $ghi_chu = str_replace(
                $ban_ghi['customer_order_code'],
                $ban_ghi['customer_order_display_code'],
                $ghi_chu
            );
        }
        return $ghi_chu;
    }
    if (str_ends_with($khoa, '_id')) {
        $goc = substr($khoa, 0, -3);
        return $ban_ghi[$goc . '_name'] ?? null ?: ($ban_ghi[$goc . '_code'] ?? null ?: 'Chưa có thông tin');
    }
    if (
        in_array(
            $khoa,
            [
                'created_by',
                'posted_by',
                'counted_by',
                'approved_by',
                'reviewed_by',
                'submitted_by',
                'inspector_id'
            ],
            true
        )
    ) {
        return $ban_ghi[$khoa . '_name'] ?? null ?:
            ($ban_ghi[preg_replace('/_id$/', '', $khoa) . '_name'] ?? null ?:
                'Chưa có thông tin người thực hiện');
    }
    if ($khoa === 'roles') {
        return implode(
            ', ',
            array_map(
                fn($v) => nhan($v) ?? 'Vai trò được phân công',
                is_array($gia_tri) ? $gia_tri : [$gia_tri]
            )
        );
    }
    if (
        is_bool($gia_tri) ||
        in_array(
            $khoa,
            [
                'is_active',
                'is_sample',
                'is_published',
                'production_completed',
                'send_to_planner',
                'KiemSoLuong',
                'KiemChatLuong'
            ],
            true
        )
    ) {
        return $gia_tri === true || $gia_tri === 1 || $gia_tri === '1' ? 'Có' : 'Không';
    }
    $ngay = hien_ngay($gia_tri);
    if ($ngay !== null) {
        return $ngay;
    }
    if (($n = nhan($gia_tri)) !== null) {
        return $n;
    }
    if (is_string($gia_tri) && preg_match('/^-?\d+\.\d+$/', $gia_tri)) {
        return hien_so($gia_tri);
    }
    if (la_truong_so($khoa) && preg_match('/^-?\d+$/', (string) $gia_tri)) {
        return hien_so($gia_tri);
    }
    if (is_array($gia_tri)) {
        if (array_is_list($gia_tri)) {
            return implode(', ', array_map(fn($v) => hien_thi($v, $khoa), $gia_tri));
        }
        return $gia_tri['name'] ?? null ?:
            ($gia_tri['full_name'] ?? null ?:
                ($gia_tri['code'] ?? null ?:
                    'Thông tin chi tiết'));
    }
    return $gia_tri;
}

/** Ngày hôm nay kiểu "Thứ Bảy, 28/11/2026" (toLocaleDateString vi-VN, weekday long). */
function ngay_trong_tuan(): string
{
    $hom_nay = new DateTime('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
    $thu = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'][
        (int) $hom_nay->format('w')
    ];
    return $thu . ', ' . $hom_nay->format('d/m/Y');
}

/** Giống encodeURIComponent của JavaScript (không mã hóa ! * ' ( ) ~). */
function ma_hoa_uri($chu): string
{
    return strtr(rawurlencode((string) $chu), [
        '%21' => '!',
        '%2A' => '*',
        '%27' => "'",
        '%28' => '(',
        '%29' => ')'
    ]);
}

/** Giống new URLSearchParams({...}).toString() của JavaScript (dấu cách thành +). */
function tham_so_url(array $tham_so): string
{
    $phan = [];
    foreach ($tham_so as $k => $v) {
        $phan[] =
            str_replace('%2A', '*', urlencode((string) $k)) .
            '=' .
            str_replace('%2A', '*', urlencode(is_bool($v) ? ($v ? 'true' : 'false') : (string) $v));
    }
    return implode('&', $phan);
}

/** Các trạng thái hiện trong ô lọc "Trạng thái" của một chức năng (config/trang_thai_loc.php); rỗng thì không có ô lọc. */
function trang_thai_loc(?string $chuc_nang = null): array
{
    static $bang = null;
    $bang ??= require __DIR__ . '/trang_thai_loc.php';
    return $chuc_nang === null ? $bang : ($bang[$chuc_nang] ?? []);
}

/**
 * Chữ hiện cho một trạng thái, giống nhãn trong bảng (hàm statusBadge của app.js):
 * riêng đơn hàng, "SUBMITTED" là Chờ tiếp nhận, "RECEIVED" là Chờ phê duyệt, khách thấy "APPROVED" là Đã phê duyệt.
 */
function nhan_trang_thai(string $chuc_nang, ?string $trang_thai, ?array $nguoi_dung = null): string
{
    $khoa = $trang_thai ?? '';
    if ($chuc_nang === 'customer-orders') {
        if ($khoa === 'APPROVED' && $nguoi_dung && in_array('CUSTOMER', $nguoi_dung['roles'], true)) $khoa = 'CUSTOMER_ACCEPTED';
        elseif ($khoa === 'RECEIVED') $khoa = 'ORDER_PENDING_REVIEW';
        elseif ($khoa === 'SUBMITTED') $khoa = 'ORDER_SUBMITTED';
    }
    return dieu_huong('labels')[$khoa] ?? $khoa;
}

/** Number("45000.0000").toLocaleString('vi-VN') → "45.000"; phần lẻ tối đa 3 chữ số như trình duyệt. */
function so_viet_thap_phan($so): string
{
    $chu = rtrim(rtrim(number_format(round((float) $so, 3), 3, ',', '.'), '0'), ',');
    return $chu === '-0' ? '0' : $chu;
}
