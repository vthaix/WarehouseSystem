<?php
/** @var array $user  người dùng đang đăng nhập (TrangChuController::ngu_canh) */
/** @var array $workspace  số liệu các ô tổng quan (TongQuanModel::tong_quan) */
/** @var array $rows  thông báo gần đây */
/** @var array $available  các chức năng mở được */

// Cột "Công việc trong phạm vi": mọi ô trừ thông báo; thanh dài nhất ứng với số lớn nhất.
$cot = array_values(array_filter($workspace['tiles'], fn($t) => $t['key'] !== 'notifications'));
$lon_nhat = max([1, ...array_column($cot, 'count')]);
$ten_vai_tro = implode(' · ', array_map(fn($r) => dieu_huong('labels')[$r] ?? $r, $user['roles']));
?>
<section class="work-hero">
    <div>
        <span class="work-eyebrow">SWEET TASTE · KHÔNG GIAN LÀM VIỆC</span>
        <h1>Chào <?= e($user['full_name']) ?>,<br>cùng bắt đầu một ngày chỉn chu.</h1>
        <p>Những việc cần làm, kế hoạch mới và cập nhật của bạn — gọn trong một nơi.</p>
        <span class="work-date"><?= e(ngay_trong_tuan()) ?></span>
    </div>
    <img src="/images/items/hop-banh.png" alt="Hộp bánh Sweet Taste">
</section>

<div class="work-stats">
    <?php foreach ($workspace['tiles'] as $t): ?>
        <a class="work-stat" href="<?= e($t['url']) ?>" data-go="<?= e($t['key']) ?>"><span class="work-stat-top"><span><?= e($t['label']) ?></span><span class="work-stat-icon" aria-hidden="true"><?= e($t['icon']) ?></span></span><strong><?= e(so_viet($t['count'])) ?></strong><small>Xem danh sách →</small></a>
    <?php endforeach ?>
</div>

<div class="work-grid">
    <section class="work-panel">
        <div class="work-panel-head">
            <h2>Công việc trong phạm vi của bạn</h2>
            <span>Theo chức năng</span>
        </div>

        <?php if (!$cot): ?>
            <p class="subtitle">Các nghiệp vụ của bạn nằm trong phần truy cập nhanh bên dưới.</p>
        <?php endif ?>

        <?php foreach ($cot as $t): ?>
            <div class="work-bar-row">
                <span><?= e($t['label']) ?></span>
                <strong><?= e($t['count']) ?></strong>
                <meter class="work-meter" min="0" max="<?= e($lon_nhat) ?>" value="<?= e($t['count']) ?>" aria-label="<?= e($t['label']) ?>"><?= e($t['count']) ?></meter>
            </div>
        <?php endforeach ?>

        <p class="hint">Số liệu hiện tại theo quyền tài khoản. Một chứng từ có thể liên quan nhiều chức năng.</p>
    </section>

    <section class="work-panel">
        <div class="work-panel-head">
            <h2>Cập nhật gần đây</h2>
            <a class="button small" href="/notifications">Xem tất cả</a>
        </div>
        <div id="recent">
            <?php if (!$rows): ?>
                <div class="empty">Bạn chưa có thông báo.<br><span class="hint">Cập nhật mới sẽ xuất hiện tại đây.</span></div>
            <?php endif ?>

            <?php foreach ($rows as $n): ?>
                <?php
                // Bấm thông báo thì mở đúng chức năng và bản ghi liên quan.
                $m = current(array_filter($available, fn($m) => $m[0] === $n['resource_type']));
                $lien_ket = $m
                    ? $m[5] . '?module=' . ma_hoa_uri($m[0]) . '&view=' . ma_hoa_uri($n['resource_id'])
                    : '/notifications';
                ?>
                <a class="work-activity" href="<?= e($lien_ket) ?>">
                    <span class="work-dot" aria-hidden="true"><?= $n['read_at'] ? '✓' : '•' ?></span>
                    <span><strong><?= e($n['title']) ?></strong><small><?= e(hien_thi($n['created_at'], 'created_at')) ?><?= $n['read_at'] ? '' : ' · Chưa đọc' ?></small></span>
                </a>
            <?php endforeach ?>
        </div>
    </section>
</div>

<?php if (in_array('PURCHASER', $user['roles'], true)): ?>
    <section class="work-panel" style="margin-bottom:24px">
        <div class="work-panel-head">
            <h2>Sẵn sàng đặt mua nguyên vật liệu</h2>
            <a class="button primary small" href="/purchases?module=purchase-orders">Mở đặt hàng →</a>
        </div>
        <p class="subtitle"><?= e($workspace['counts']['purchase-orders'] ?? 0) ?> kế hoạch đã duyệt chưa có đơn mua. Mở Đặt hàng để chọn nguồn và nhà cung cấp.</p>
    </section>
<?php endif ?>

<div class="work-panel-head">
    <h2>Truy cập nhanh</h2>
    <span><?= e($ten_vai_tro) ?></span>
</div>
<div class="work-shortcuts">
    <?php foreach ($available as $m): ?>
        <?php if ($m[0] === 'notifications') continue; ?>
        <a class="work-shortcut" href="<?= e($m[5]) ?>?module=<?= e($m[0]) ?>" data-go="<?= e($m[0]) ?>">
            <span aria-hidden="true"><?= e($m[2]) ?></span>
            <span><strong><?= e($m[1]) ?></strong><small>Mở chức năng →</small></span>
        </a>
    <?php endforeach ?>
</div>
<?php require __DIR__ . '/../bo_cuc/cuoi_trang.php' ?>
