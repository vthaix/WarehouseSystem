<?php
// =============================================================================
// CỬA VÀO DUY NHẤT CỦA ỨNG DỤNG
// Mọi đường dẫn (trừ CSS/JS/ảnh) được .htaccess chuyển về đây.
// Thứ tự xử lý giống bản Node:
//   1. Gắn mã yêu cầu và các header bảo mật.
//   2. Đọc phiên đăng nhập, nạp người dùng (phiên quá 8 giờ / tài khoản bị khóa → đăng nhập lại).
//   3. Tìm tuyến đường trong config/tuyen_duong.php, kiểm tra đăng nhập, mã chống giả mạo form.
//   4. Gọi controller; lỗi nghiệp vụ trả JSON (API) hoặc trang lỗi (trang web).
// =============================================================================

require __DIR__ . '/config/ham_chung.php';
require __DIR__ . '/config/ket_noi_csdl.php';
require __DIR__ . '/config/phien_dang_nhap.php';
require __DIR__ . '/config/phan_quyen.php';
require __DIR__ . '/config/trinh_bay.php';

// Tự nạp lớp: NguoiDungModel → model/nguoi_dung_model.php, ThongBaoController → controller/thong_bao_controller.php
spl_autoload_register(function (string $lop) {
    $ten = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $lop));
    foreach (['model', 'controller'] as $thu_muc) {
        $tep = __DIR__ . '/' . $thu_muc . '/' . $ten . '.php';
        if (is_file($tep)) { require $tep; return; }
    }
});
set_error_handler(function ($muc, $thong_bao, $tep, $dong) {
    throw new ErrorException($thong_bao, 0, $muc, $tep, $dong);
});

ControllerCoSo::xu_ly_yeu_cau();