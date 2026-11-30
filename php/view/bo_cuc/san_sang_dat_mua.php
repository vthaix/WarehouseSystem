<?php
$so_cho_dat = $workspace['counts']['purchase-orders'] ?? 0;
$con_lai = $so_cho_dat - count($workspace['purchaseReady']);
?>
<section class="purchase-ready" aria-labelledby="purchase-ready-title">
    <h2 id="purchase-ready-title">
        Kế hoạch đã duyệt chờ đặt mua <span class="record-freshness"><?= e($so_cho_dat) ?></span>
    </h2>
    <p>Chọn kế hoạch để lấy sẵn nguyên vật liệu, số lượng và ngày nhận. Nhà cung cấp được chọn theo từng dòng khi đặt
        mua.</p>

    <div class="purchase-ready-list">
        <?php if (!$workspace['purchaseReady']): ?>
        <div class="empty">Không có kế hoạch đã duyệt nào đang chờ đặt mua.</div>
        <?php endif ?>

        <?php foreach ($workspace['purchaseReady'] as $i => $p): ?>
        <article class="purchase-ready-row" data-ready-plan="<?= e($p['id']) ?>">
            <div>
                <strong><?= e($p['code']) ?></strong><?php if ($i === 0): ?><span class="record-freshness">Mới
                    nhất</span><?php endif ?><small>Ngày nhận mong muốn:
                    <?= e(hien_thi($p['planned_date'], 'planned_date')) ?> · <?= e($p['line_count']) ?> dòng nguyên vật
                    liệu</small><small>Tạo lúc <?= e(hien_thi($p['created_at'], 'created_at')) ?></small>
            </div>
            <button class="button primary small" type="button" data-order-plan="<?= e($p['id']) ?>">Đặt mua theo kế
                hoạch →</button>
        </article>
        <?php endforeach ?>
    </div>

    <?php if ($con_lai > 0): ?>
    <p>Còn <?= $con_lai ?> kế hoạch khác. Chọn Tạo mới để xem toàn bộ nguồn có thể đặt mua.</p>
    <?php endif ?>
</section>