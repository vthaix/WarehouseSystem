<?php
// =============================================================================
// TRẠNG THÁI TRONG Ô LỌC "Trạng thái" CỦA TỪNG CHỨC NĂNG
//   Mỗi chức năng chỉ có các trạng thái mà danh sách của nó lọc được (giống kiểm tra trong model).
//   Chức năng không có trong bảng này thì không hiện ô lọc trạng thái.
//   Dùng ở view/danh_sach/danh_sach.php (trang tải từ máy chủ) và app.js (trang JS tự vẽ lại),
//   nên chỉ cần sửa ở đây.
// =============================================================================
$yeu_cau_kho = ['PENDING', 'PARTIALLY_FULFILLED', 'FULFILLED', 'CANCELLED'];
$cong_viec = ['PLANNED', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED'];

return [
    'customer-orders' => ['SUBMITTED', 'RECEIVED', 'APPROVED', 'IN_PROGRESS', 'COMPLETED', 'REJECTED'],
    'production-plans' => ['DRAFT', 'APPROVED', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED'],
    'business-plans' => ['PENDING_APPROVAL', 'APPROVED', 'REJECTED', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED'],
    'purchase-orders' => ['PENDING', 'PARTIALLY_RECEIVED', 'RECEIVED', 'CANCELLED'],
    'production-reports' => ['DRAFT', 'SUBMITTED'],
    'finished-reports' => ['DRAFT', 'SUBMITTED'],
    'stock-requests' => $yeu_cau_kho,
    'warehouse-inbound' => $yeu_cau_kho,
    'warehouse-outbound' => $yeu_cau_kho,
    'stock-documents' => ['POSTED', 'CANCELLED'],
    'qc-inspections' => ['RECORDED', 'VOID'],
    'tasks' => $cong_viec,
    'inspection-counts' => $cong_viec,
    'stocktakes' => ['PLANNED', 'IN_PROGRESS', 'COMPLETED', 'CLOSED', 'CANCELLED'],
    'stocktake-minutes' => ['DRAFT', 'SUBMITTED'],
    'exception-proposals' => ['OPEN', 'PENDING_APPROVAL', 'APPROVED', 'REJECTED', 'APPLIED'],
    'customer-returns' => ['PENDING', 'POSTED', 'CANCELLED'],
    'accounts' => ['ACTIVE', 'LOCKED'],
];
