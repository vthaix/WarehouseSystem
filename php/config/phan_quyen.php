<?php
// =============================================================================
// PHÂN QUYỀN: vai trò nào được xem / tạo / sửa chức năng nào, menu theo vai trò.
// Danh sách quyền nằm ở config/quyen_truy_cap.php và config/dieu_huong.php
// (sinh tự động từ bản Node để hai bản giống hệt nhau).
// =============================================================================

/** Dữ liệu trong config/quyen_truy_cap.php: read, create, editable, action_resources. */
function quyen(string $loai): array
{
    static $quyen = null;
    $quyen ??= require __DIR__ . '/quyen_truy_cap.php';
    return $quyen[$loai];
}

/** Dữ liệu trong config/dieu_huong.php: modules, labels, fields, role_labels, columns. */
function dieu_huong(string $loai): array
{
    static $dieu_huong = null;
    $dieu_huong ??= require __DIR__ . '/dieu_huong.php';
    return $dieu_huong[$loai];
}

function co_vai_tro(?array $nguoi_dung, string $vai_tro): bool
{
    return $nguoi_dung !== null && in_array($vai_tro, $nguoi_dung['roles'], true);
}

/** Người dùng phải có một trong các vai trò (giống P.role). */
function kiem_vai_tro(?array $nguoi_dung, ?array $vai_tro): void
{
    loi(!$nguoi_dung, 'UNAUTHENTICATED', 'Vui lòng đăng nhập.', 401);
    loi(
        !$vai_tro || (!in_array('*', $vai_tro, true) && !array_intersect($nguoi_dung['roles'], $vai_tro)),
        'FORBIDDEN',
        'Bạn không có quyền thực hiện thao tác.',
        403
    );
}

/** Thông tin người dùng gửi cho trình duyệt, không có mật khẩu (giống safeUser). */
function nguoi_dung_an_toan(array $u): array
{
    $quyen = [];
    foreach (quyen('read') as $ten => $vai_tro) {
        if (in_array('*', $vai_tro, true) || array_intersect($u['roles'], $vai_tro)) {
            $quyen[] = 'read:' . $ten;
        }
    }
    foreach (quyen('create') as $ten => $vai_tro) {
        if (array_intersect($u['roles'], $vai_tro)) {
            $quyen[] = 'create:' . $ten;
        }
    }
    return [
        'id' => $u['id'],
        'username' => $u['username'],
        'full_name' => $u['full_name'],
        'roles' => $u['roles'],
        'workshop_ids' => $u['workshop_ids'],
        'permissions' => $quyen
    ];
}

/** Các chức năng người dùng được mở, tên menu đổi theo vai trò (giống FoundationPageController). */
function chuc_nang_cua(array $u): array
{
    $ten_theo_vai_tro = dieu_huong('role_labels');
    $ket_qua = [];
    foreach (dieu_huong('modules') as $m) {
        if (!in_array('*', $m[3], true) && !array_intersect($u['roles'], $m[3])) {
            continue;
        }
        foreach ($u['roles'] as $vai_tro) {
            if (isset($ten_theo_vai_tro[$vai_tro][$m[0]])) {
                $m[1] = $ten_theo_vai_tro[$vai_tro][$m[0]];
                break;
            }
        }
        $ket_qua[] = $m;
    }
    return $ket_qua;
}
