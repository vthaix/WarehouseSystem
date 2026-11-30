<?php
// =============================================================================
// HÀM DÙNG CHUNG: lỗi nghiệp vụ, kiểm tra dữ liệu gửi lên, số lượng, ngày, trả JSON.
// Tương ứng src/services/domain/core.js và src/utils/*.js của bản Node.
// =============================================================================

/** Lỗi trả về cho người dùng: mã HTTP, mã lỗi, câu thông báo, lỗi theo từng trường. */
class LoiNghiepVu extends Exception
{
    public int $trang_thai;
    public string $ma;
    public array $cac_truong;

    public function __construct(int $trang_thai, string $ma, string $thong_bao, array $cac_truong = [])
    {
        parent::__construct($thong_bao);
        $this->trang_thai = $trang_thai;
        $this->ma = $ma;
        $this->cac_truong = $cac_truong;
    }
}

/** Ném lỗi nghiệp vụ khi điều kiện đúng (giống C.fail). */
function loi($dieu_kien, string $ma, string $thong_bao, int $trang_thai = 422, array $cac_truong = []): void
{
    if ($dieu_kien) {
        throw new LoiNghiepVu($trang_thai, $ma, $thong_bao, $cac_truong);
    }
}

/** Đọc một giá trị trong config/cau_hinh.php, ví dụ cau_hinh('csdl')['ten']. */
function cau_hinh(string $khoa)
{
    static $cau_hinh = null;
    $cau_hinh ??= require __DIR__ . '/cau_hinh.php';
    return $cau_hinh[$khoa] ?? null;
}

/** Mã định danh ngẫu nhiên dạng UUID v4 (mã hỗ trợ của mỗi yêu cầu). */
function uuid(): string
{
    $b = random_bytes(16);
    $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
    $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
}

/** Mã của yêu cầu đang xử lý (in ra ở meta.request_id và trang lỗi). */
function ma_yeu_cau(): string
{
    static $ma = null;
    return $ma ??= uuid();
}

/** Thời điểm hiện tại tính bằng mili giây (giống Date.now()). */
function bay_gio_ms(): int
{
    return (int) floor(microtime(true) * 1000);
}

/** Ngày hôm nay theo giờ Việt Nam, dạng 2026-11-28. */
function hom_nay(): string
{
    return (new DateTime('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
}

/** Ngày ISO (UTC) theo kiểu JSON của JavaScript: 2026-11-28T03:04:05.123Z. */
function iso_utc(int $ms): string
{
    return gmdate('Y-m-d\TH:i:s', intdiv($ms, 1000)) .
        '.' .
        str_pad((string) ($ms % 1000), 3, '0', STR_PAD_LEFT) .
        'Z';
}

// ------------------------------------------------ giá trị theo cách hiểu của JavaScript
// Bản Node viết `a || b`, `String(x)`… trên dữ liệu người dùng gửi lên; các hàm dưới đây
// cho kết quả y như vậy để hai bản trả lời giống nhau cả khi dữ liệu gửi lên lạ.

/** Giá trị "có" theo JavaScript: mọi thứ trừ null, false, 0, "" (mảng rỗng vẫn là "có"). */
function co_gia_tri($v): bool
{
    return $v !== null &&
        $v !== false &&
        $v !== 0 &&
        $v !== 0.0 &&
        $v !== '' &&
        !(is_float($v) && is_nan($v));
}

/** `a || b || c`: giá trị "có" đầu tiên, không có thì giá trị cuối. */
function dau_tien(...$cac_gia_tri)
{
    foreach ($cac_gia_tri as $v) {
        if (co_gia_tri($v)) {
            return $v;
        }
    }
    return end($cac_gia_tri);
}

/** String(x) của JavaScript: true → "true", null → "null", 5 → "5". */
function chuoi_js($v): string
{
    if (is_bool($v)) {
        return $v ? 'true' : 'false';
    }
    if ($v === null) {
        return 'null';
    }
    if (is_array($v)) {
        return array_is_list($v) ? implode(',', array_map('chuoi_js', $v)) : '[object Object]';
    }
    return (string) $v;
}

/** s.trim() của JavaScript: bỏ cả khoảng trắng Unicode ở hai đầu. */
function cat_trang(string $s): string
{
    return preg_replace('/^[\s\x{FEFF}\x{A0}]+|[\s\x{FEFF}\x{A0}]+$/u', '', $s);
}

/** Phần ngày của giá trị ngày / ngày giờ đọc từ CSDL: "2026-11-28T00:00:00.000Z" → "2026-11-28". */
function phan_ngay($v)
{
    return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{3}Z$/', $v)
        ? substr($v, 0, 10)
        : $v;
}

// ---------------------------------------------------------------- kiểm tra dữ liệu

/** Tên tiếng Việt của các trường chữ, dùng trong câu báo lỗi. */
const NHAN_TRUONG_CHU = [
    'note' => 'Ghi chú',
    'reason' => 'Lý do',
    'q' => 'Từ khóa tìm kiếm',
    'issue' => 'Nội dung sự cố',
    'remarks' => 'Nhận xét',
    'recipient_name' => 'Tên người nhận',
    'delivery_address' => 'Địa chỉ giao hàng',
    'code' => 'Mã',
    'username' => 'Tên đăng nhập',
    'password' => 'Mật khẩu',
    'title' => 'Tiêu đề',
    'name' => 'Tên',
    'full_name' => 'Họ và tên',
    'resolution_note' => 'Ghi chú xử lý',
    'lot_code' => 'Mã lô',
    'location' => 'Địa điểm',
    'cause' => 'Nguyên nhân',
    'exception_description' => 'Mô tả ngoại lệ',
    'delivery_terms' => 'Điều khoản giao',
    'difference_reason' => 'Lý do chênh lệch',
    'description' => 'Mô tả'
];

/** Chữ thường tiếng Việt (giống String.toLowerCase). */
function chu_thuong(string $s): string
{
    return mb_strtolower($s, 'UTF-8');
}

/** Độ dài chuỗi tính như JavaScript (số đơn vị UTF-16). */
function do_dai(string $s): int
{
    return intdiv(strlen(mb_convert_encoding($s, 'UTF-16LE', 'UTF-8')), 2);
}

/** Trường chữ: bắt buộc thì không được trống; không quá $toi_da ký tự (giống C.text). */
function kiem_chu($gia_tri, string $truong, int $toi_da = 5000, bool $bat_buoc = true)
{
    $nhan = NHAN_TRUONG_CHU[$truong] ?? $truong;
    loi(
        $bat_buoc && (!is_string($gia_tri) || trim($gia_tri) === ''),
        'VALIDATION_ERROR',
        'Vui lòng nhập ' . chu_thuong($nhan) . '.',
        422,
        [$truong => ['Bắt buộc nhập']]
    );
    loi($gia_tri !== null && !is_string($gia_tri), 'VALIDATION_ERROR', $nhan . ' không hợp lệ.', 422, [
        $truong => ['Giá trị không hợp lệ']
    ]);
    loi(
        is_string($gia_tri) && do_dai($gia_tri) > $toi_da,
        'VALIDATION_ERROR',
        $nhan . ' quá dài (tối đa ' . $toi_da . ' ký tự).',
        422,
        [$truong => ['Quá dài']]
    );
    return $gia_tri;
}

/** Dữ liệu gửi lên chỉ được chứa các trường cho phép (giống C.fields). */
function chi_cac_truong($du_lieu, array $cho_phep): void
{
    loi(
        !is_array($du_lieu) ||
            (array_is_list($du_lieu) && $du_lieu !== []) ||
            array_diff(array_keys($du_lieu), $cho_phep),
        'VALIDATION_ERROR',
        'Request chứa trường không được phép.'
    );
}

/** Mã số dương hợp lệ (1, 2, 3…). */
function la_ma($gia_tri): bool
{
    return (is_string($gia_tri) || is_int($gia_tri)) && preg_match('/^[1-9]\d*$/', (string) $gia_tri) === 1;
}

/** Phân trang ?page=&per_page= (giống src/utils/pagination.js). */
function phan_trang(array $q = []): array
{
    $trang = isset($q['page']) && $q['page'] !== '' ? $q['page'] : 1;
    $moi_trang = isset($q['per_page']) && $q['per_page'] !== '' ? $q['per_page'] : 20;
    $nguyen = fn($v) => is_int($v) || (is_string($v) && preg_match('/^\d+$/', $v));
    loi(
        !$nguyen($trang) ||
            (int) $trang < 1 ||
            !$nguyen($moi_trang) ||
            (int) $moi_trang < 1 ||
            (int) $moi_trang > 100,
        'VALIDATION_ERROR',
        'Phân trang không hợp lệ.'
    );
    return [
        'page' => (int) $trang,
        'per_page' => (int) $moi_trang,
        'offset' => ((int) $trang - 1) * (int) $moi_trang
    ];
}

/** Ngày dạng 2026-11-28 hợp lệ; $tuong_lai: không được trước hôm nay (giống C.date). */
function kiem_ngay($v, string $truong = 'date', bool $tuong_lai = false): string
{
    $dung =
        is_string($v) &&
        preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) &&
        checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    loi(!$dung || ($tuong_lai && $v < hom_nay()), 'VALIDATION_ERROR', 'Ngày không hợp lệ.', 422, [
        $truong => ['Kiểm tra ngày nhập']
    ]);
    return $v;
}

// ------------------------------------------------- số lượng / tiền (số nguyên nhỏ nhất)

/** "12.5" → 12500 (đơn vị 1/1000), chuỗi tối đa 3 chữ số thập phân (giống C.qty). */
function so_luong($v, bool $phai_duong = true, string $truong = 'quantity'): int
{
    loi(
        !is_string($v) || !preg_match('/^\d{1,12}(\.\d{1,3})?$/', $v),
        'VALIDATION_ERROR',
        'Số lượng phải là chuỗi số, tối đa 3 chữ số thập phân.',
        422,
        [$truong => ['Số lượng không hợp lệ']]
    );
    [$nguyen, $le] = array_pad(explode('.', $v), 2, '');
    $n = (int) $nguyen * 1000 + (int) str_pad($le, 3, '0');
    loi($phai_duong ? $n <= 0 : $n < 0, 'VALIDATION_ERROR', 'Số lượng không hợp lệ.');
    return $n;
}

/** 12500 → "12.500" (giống C.decimal). */
function thap_phan(int $n): string
{
    $dau = $n < 0 ? '-' : '';
    $n = abs($n);
    return $dau . intdiv($n, 1000) . '.' . str_pad((string) ($n % 1000), 3, '0', STR_PAD_LEFT);
}

/** "45000.5" → 450005000 (đơn vị 1/10000), tối đa 4 chữ số thập phân (giống C.price). */
function gia($v): int
{
    loi(
        !is_string($v) || !preg_match('/^\d{1,12}(\.\d{1,4})?$/', $v),
        'VALIDATION_ERROR',
        'Đơn giá không hợp lệ.'
    );
    [$nguyen, $le] = array_pad(explode('.', $v), 2, '');
    return (int) $nguyen * 10000 + (int) str_pad($le, 4, '0');
}

/** 450005000 → "45000.5000" (giống C.money). */
function tien(int $n): string
{
    return intdiv($n, 10000) . '.' . str_pad((string) ($n % 10000), 4, '0', STR_PAD_LEFT);
}

/**
 * Tổng tiền các dòng [{quantity, unit_price}]: mỗi dòng (số lượng × đơn giá) làm tròn đến 0,0001.
 * Quá giới hạn số của máy thì báo như bản Node báo tổng tiền quá lớn.
 */
function tong_tien(array $dong): int
{
    $tong = 0;
    foreach ($dong as $l) {
        $tich = so_luong($l['quantity']) * gia($l['unit_price']);
        loi(!is_int($tich) || !is_int($tich + 500), 'VALIDATION_ERROR', 'Tổng tiền vượt giới hạn.');
        $tong += intdiv($tich + 500, 1000);
        loi(!is_int($tong), 'VALIDATION_ERROR', 'Tổng tiền vượt giới hạn.');
    }
    return $tong;
}

/** Phiên bản gửi lên phải đúng phiên bản đang lưu: người khác đã sửa thì báo tải lại (giống C.version). */
function kiem_phien_ban(array $dong, $phien_ban): void
{
    loi(
        !is_int($phien_ban) || $phien_ban !== (int) $dong['version'],
        'STALE_VERSION',
        'Dữ liệu đã thay đổi. Vui lòng tải lại.',
        409
    );
}

/** Trạng thái hiện tại phải nằm trong danh sách cho phép (giống C.state). */
function kiem_trang_thai(array $dong, array $cho_phep): void
{
    loi(
        !in_array($dong['status'], $cho_phep, true),
        'INVALID_STATE',
        'Trạng thái hiện tại không cho phép thao tác.',
        409
    );
}

// --------------------------------------------- xác nhận vượt kế hoạch (planning-confirmation.js)

/** Trường confirm_plan_overage (nếu gửi) phải là true / false. */
function kiem_xac_nhan_vuot($b): void
{
    loi(
        is_array($b) && array_key_exists('confirm_plan_overage', $b) && !is_bool($b['confirm_plan_overage']),
        'VALIDATION_ERROR',
        'Xác nhận vượt kế hoạch phải là giá trị đúng/sai.'
    );
}

/** Số lượng vượt mà người dùng chưa xác nhận thì hỏi lại (409) để họ bấm tiếp tục. */
function xac_nhan_vuot(bool $vuot, $da_xac_nhan, string $thong_bao): void
{
    if ($vuot && $da_xac_nhan !== true) {
        throw new LoiNghiepVu(
            409,
            'PLAN_CONFIRMATION_REQUIRED',
            $thong_bao . ' Bạn có muốn tiếp tục với số lượng này không?'
        );
    }
}

// ------------------------------------------------------------------ trả kết quả

/** Mã hóa JSON giống JSON.stringify (giữ nguyên tiếng Việt và dấu /). */
function ma_hoa_json($du_lieu): string
{
    return json_encode($du_lieu, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/** Đối tượng JSON rỗng {} (mảng rỗng của PHP sẽ thành []). */
function doi_tuong_rong(): stdClass
{
    return new stdClass();
}

/** Chuẩn hóa ký tự HTML giống EJS (<%= %>). */
function e($gia_tri): string
{
    return strtr((string) $gia_tri, [
        '&' => '&amp;',
        '<' => '&lt;',
        '>' => '&gt;',
        '"' => '&#34;',
        "'" => '&#39;'
    ]);
}
