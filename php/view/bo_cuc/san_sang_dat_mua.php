<section class="purchase-ready" aria-labelledby="purchase-ready-title">
    <h2 id="purchase-ready-title">Kế hoạch đã duyệt chờ đặt mua <span
            class="record-freshness"><?= e($workspace['counts']['purchase-orders'] ?? 0) ?></span></h2>
    <p>Chọn kế hoạch để lấy sẵn nguyên vật liệu, số lượng và ngày nhận. Nhà cung cấp được chọn theo từng dòng khi đặt
        mua.</p>
    <div class="purchase-ready-list"><?php if (!$workspace['purchaseReady']): ?><div class="empty">Không có kế hoạch đã
            duyệt nào đang chờ đặt mua.</div><?php endif ?>

        <?php foreach ($workspace['purchaseReady'] as $i => $p): ?><article class="purchase-ready-row"
            data-ready-plan="<?= e($p['id']) ?>">
            <div><strong><?= e($p['code']) ?></strong><?php if ($i === 0): ?><span class="record-freshness">Mới
                    nhất</span><?php endif ?><small>Ngày nhận mong muốn:
                    <?= e(hien_thi($p['planned_date'], 'planned_date')) ?> · <?= e($p['line_count']) ?> dòng nguyên vật
                    liệu</small><small>Tạo lúc <?= e(hien_thi($p['created_at'], 'created_at')) ?></small></div><button
                class="button primary small" type="button" data-order-plan="<?= e($p['id']) ?>">Đặt mua theo kế hoạch
                →</button>
        </article><?php endforeach ?>

    </div>
    <?php if (($workspace['counts']['purchase-orders'] ?? 0) > count($workspace['purchaseReady'])): ?><p>Còn
        <?= ($workspace['counts']['purchase-orders'] ?? 0) - count($workspace['purchaseReady']) ?> kế hoạch khác. Chọn
        Tạo mới để xem toàn bộ nguồn có thể đặt mua.</p><?php endif ?>

</section>