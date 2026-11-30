<?php
// =============================================================================
// CẤU HÌNH CHUNG — đổi máy chủ / CSDL thì chỉ sửa tệp này.
// Khi chạy bằng Docker, các giá trị được lấy từ biến môi trường (DB_HOST…);
// khi đưa lên host thường (InfinityFree), sửa trực tiếp giá trị sau dấu ?: .
// =============================================================================
return [
    // Kết nối MySQL
    'csdl' => [
        'may_chu'   => getenv('DB_HOST') ?: 'localhost',
        'cong'      => getenv('DB_PORT') ?: '3306',
        'ten'       => getenv('DB_NAME') ?: 'warehouse_db',
        'tai_khoan' => getenv('DB_USER') ?: 'warehouse',
        'mat_khau'  => getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : 'warehouse123',
    ],

    // Mật khẩu chung của các tài khoản mẫu (dùng khi khôi phục dữ liệu test).
    'mat_khau_mau' => getenv('DEMO_PASSWORD') ?: '123456',

    // Hiện nút "Xóa dữ liệu test". Tắt (false) khi đưa cho người ngoài dùng.
    'xoa_du_lieu_test' => (getenv('ENABLE_TEST_RESET') ?: 'true') === 'true',

    // Cookie chỉ gửi qua HTTPS (bật khi host có HTTPS).
    'cookie_https' => getenv('COOKIE_SECURE') === 'true',

    // Phiên đăng nhập: hết hạn sau 30 phút không thao tác, tối đa 8 giờ kể từ lúc đăng nhập.
    'phien_khong_hoat_dong_ms' => 30 * 60 * 1000,
    'phien_toi_da_ms'          => 8 * 3600 * 1000,

    // Số phiên bản gắn vào đường dẫn CSS (giống bản Node).
    'phien_ban_tai_nguyen' => '20261104-restore-2',
];
