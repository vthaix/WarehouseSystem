<?php $phien_ban = cau_hinh('phien_ban_tai_nguyen'); ?>
<!doctype html>
<html lang="vi">

<head>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= e($title) ?> · Sweet Bakery</title>
    <link rel="stylesheet" href="/css/main.css?v=<?= e($phien_ban) ?>">
    <link rel="stylesheet" href="/css/admin.css?v=<?= e($phien_ban) ?>">
    <script src="/js/admin-ui.js" defer></script>
    <script src="/js/navigation-data.js" defer></script>
    <script src="/js/number-format.js" defer></script>
    <script src="/js/presentation.js" defer></script>
    <script src="/js/app.js" defer></script>
    <script src="/js/forms.js" defer></script>
    <script src="/js/workflow-forms.js" defer></script>
    <script src="/js/source-imports.js" defer></script>
    <script src="/js/production-report-forms.js" defer></script>
    <script src="/js/warehouse-lookup.js" defer></script>
    <script src="/js/warehouse-seats.js" defer></script>
    <script src="/js/uc08-09-phan-cong-kho.js" defer></script>
    <link rel="stylesheet" href="/css/warehouse-seats.css?v=<?= e($phien_ban) ?>">
    <link rel="stylesheet" href="/css/warehouse-lookup.css?v=<?= e($phien_ban) ?>">
    <script src="/js/catalog-forms.js" defer></script>
    <script src="/js/task-inspection-forms.js" defer></script>
    <script src="/js/uc13-lap-dot-kiem-ke.js" defer></script>
    <script src="/js/minute-exception-forms.js" defer></script>
    <script src="/js/stock-request-workflow.js" defer></script>
    <script src="/js/inspection-workflow.js" defer></script>
    <?php // Ẩn khung "Kho được phân công kiểm đếm" (kiểm kê cả kho không có trong danh sách UC). ?>
    <script src="/js/quality-problems.js" defer></script>
    <script src="/js/function-badges.js" defer></script>
    <script src="/js/preproduction.js" defer></script>
    <script src="/js/address-picker.js" defer></script>
    <script src="/js/customer-order.js" defer></script>
    <script src="/js/order-receiving.js" defer></script>
    <script src="/js/reset-tools.js" defer></script>
    <script src="/js/accounts.js" defer></script>
    <script src="/js/material-prices.js" defer></script>
    <script src="/js/decimal-inputs.js" defer></script>
    <link rel="stylesheet" href="/css/catalog-accounts.css?v=<?= e($phien_ban) ?>">
    <link rel="stylesheet" href="/css/workspace.css?v=<?= e($phien_ban) ?>">
    <script src="/js/workspace.js" defer></script>
    <link rel="stylesheet" href="/css/catalog-refinement.css?v=<?= e($phien_ban) ?>">
    <script src="/js/actor-workspace.js" defer></script>
    <script src="/js/purchase-plan-check.js" defer></script>
    <script src="/js/purchase-budget.js" defer></script>
    <script src="/js/minute-compensations.js" defer></script>
</head>

<body>
    <div id="app" data-boot="<?= e($boot) ?>" data-status-filters="<?= e(ma_hoa_json(trang_thai_loc())) ?>">
        <?php if ($user): ?>
        <!-- Đã đăng nhập: menu bên trái + đầu trang + nội dung của chức năng ($view do controller chọn) -->
        <div class="layout">
            <?php require __DIR__ . '/menu.php' ?>
            <main>
                <?php require __DIR__ . '/dau_trang.php' ?>
                <div class="content" id="content">
                    <?php require __DIR__ . '/../' . $view . '.php' ?>
                </div>
            </main>
        </div>
        <?php else: ?>
        <!-- Chưa đăng nhập (trang đăng nhập): chỉ có nội dung -->
        <?php require __DIR__ . '/../' . $view . '.php' ?>
        <?php endif ?>
    </div>
    <div id="toast" role="status" aria-live="polite"></div>
    <dialog id="modal">
        <div id="modal-body"></div>
    </dialog>
</body>

</html>