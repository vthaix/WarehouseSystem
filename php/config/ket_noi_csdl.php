<?php
// =============================================================================
// KẾT NỐI MYSQL (một kết nối PDO dùng chung cho cả yêu cầu).
// Giờ trong CSDL là giờ UTC, giống bản Node (timezone 'Z').
// =============================================================================

function csdl(): PDO
{
    static $ket_noi = null;
    if ($ket_noi) {
        return $ket_noi;
    }
    $c = cau_hinh('csdl');
    $ket_noi = new PDO(
        'mysql:host=' . $c['may_chu'] . ';port=' . $c['cong'] . ';dbname=' . $c['ten'] . ';charset=utf8mb4',
        $c['tai_khoan'],
        $c['mat_khau'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false, // số nguyên trả về đúng kiểu số
            PDO::ATTR_STRINGIFY_FETCHES => false,
            PDO::ATTR_TIMEOUT => 5
        ]
    );
    $ket_noi->exec("SET time_zone = '+00:00'");
    return $ket_noi;
}
