<?php
/** @var array $user  người dùng đang đăng nhập */
/** @var array $available  các chức năng người dùng mở được (config/dieu_huong.php) */
/** @var string $current  chức năng đang mở */
$dang_dat_hang = ($activePage ?? null) === 'customer-order-create';
$loai_danh_muc = ($query['kind'] ?? '') ?: 'FINISHED_PRODUCT';
$loai_mat_hang = $query['kind'] ?? '';
?>
<aside class="sidebar" id="sidebar-navigation">
    <a href="/dashboard" class="brand" data-nav="dashboard"><span class="brand-icon">✿</span><span>sweet bakery<small>XƯỞNG BÁNH ĐÓNG GÓI</small></span></a>
    <div class="nav-label">KHÔNG GIAN LÀM VIỆC</div>
    <nav>
        <a class="nav-link <?= $current === 'dashboard' ? 'active' : '' ?>" href="/dashboard" data-nav="dashboard"><span class="nav-icon">⊞</span>Tổng quan</a>

        <?php if (in_array('CUSTOMER', $user['roles'], true)): ?>
            <a class="nav-link <?= $dang_dat_hang ? 'active' : '' ?>" <?= $dang_dat_hang ? 'aria-current="page"' : '' ?> href="/customer/orders/create"><span class="nav-icon">＋</span>Đặt hàng</a>
        <?php endif ?>

        <?php foreach ($available as $m): ?>
            <?php if ($m[0] === 'categories'): ?>
                <!-- Danh mục: Thành phẩm / Nguyên vật liệu -->
                <details class="catalog-submenu" <?= $current === 'categories' ? 'open' : '' ?>>
                    <summary class="nav-link <?= $current === 'categories' ? 'active' : '' ?>"><span class="nav-icon">▦</span>Danh mục</summary>
                    <a href="/catalog/categories?kind=FINISHED_PRODUCT" class="<?= $current === 'categories' && $loai_danh_muc === 'FINISHED_PRODUCT' ? 'active' : '' ?>">Thành phẩm</a>
                    <a href="/catalog/categories?kind=MATERIAL" class="<?= $current === 'categories' && $loai_danh_muc === 'MATERIAL' ? 'active' : '' ?>">Nguyên vật liệu</a>
                </details>

            <?php elseif ($m[0] === 'items'): ?>
                <!-- Mặt hàng: Tất cả / Nguyên vật liệu / Thành phẩm -->
                <details class="catalog-submenu" <?= $current === 'items' ? 'open' : '' ?>>
                    <summary class="nav-link <?= $current === 'items' ? 'active' : '' ?>"><span class="nav-icon"><?= e($m[2]) ?></span><?= e($m[1]) ?></summary>
                    <a href="<?= e($m[5]) ?>?module=items" class="<?= $current === 'items' && $loai_mat_hang === '' ? 'active' : '' ?>">Tất cả</a>
                    <a href="<?= e($m[5]) ?>?module=items&amp;kind=MATERIAL" class="<?= $current === 'items' && $loai_mat_hang === 'MATERIAL' ? 'active' : '' ?>">Nguyên vật liệu</a>
                    <a href="<?= e($m[5]) ?>?module=items&amp;kind=FINISHED_PRODUCT" class="<?= $current === 'items' && $loai_mat_hang === 'FINISHED_PRODUCT' ? 'active' : '' ?>">Thành phẩm</a>
                </details>

            <?php else: ?>
                <a class="nav-link <?= !$dang_dat_hang && $current === $m[0] ? 'active' : '' ?>" href="<?= e($m[5]) ?>?module=<?= e($m[0]) ?>" data-nav="<?= e($m[0]) ?>"><span class="nav-icon"><?= e($m[2]) ?></span><?= e($m[1]) ?></a>
            <?php endif ?>
        <?php endforeach ?>
    </nav>
    <div class="sidebar-note">Theo dõi nguồn chứng từ.<br>Kiểm soát lô và chất lượng.<br>Đối chiếu từng lần ghi sổ.</div>
</aside>
