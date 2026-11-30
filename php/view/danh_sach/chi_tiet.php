<?php require __DIR__ . '/cac_truong.php'; ?>
<div class="heading"><div><div class="eyebrow">WAREHOUSE / CHI TIẾT</div><h1><?= e(($record['code'] ?? '') ?: (($record['title'] ?? '') ?: $title)) ?></h1></div><a class="button" href="<?= e($module[5]) ?>?module=<?= e($current) ?>">Về danh sách</a></div>
<div class="panel content"><?php hien_cac_truong($record) ?>

<?php if ($current === 'items' && in_array('WAREHOUSE_MANAGER', $user['roles'], true)): ?><a class="button" href="/products/<?= e($record['id']) ?>/edit">Sửa mặt hàng</a><?php endif ?></div>
