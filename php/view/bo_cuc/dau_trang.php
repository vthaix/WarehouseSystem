<?php $ten_vai_tro = implode(', ', array_map(fn($r) => dieu_huong('labels')[$r] ?? '', $user['roles'])); ?>
<header class="topbar">
    <div class="topbar-tools">
        <button class="icon-button" id="sidebar-toggle" type="button" aria-label="Ẩn hoặc hiện menu"
            aria-controls="sidebar-navigation" aria-expanded="true">☰</button>
        <div class="quick-search">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                aria-hidden="true">
                <circle cx="10.5" cy="10.5" r="6.5" />
                <path d="m16 16 4 4" />
            </svg>
            <input id="nav-search" type="search" aria-label="Tìm chức năng" placeholder="Tìm chức năng…"
                autocomplete="off" aria-controls="nav-search-results">
            <div class="search-results" id="nav-search-results" hidden></div>
        </div>
        <span class="topbar-left"><?= e($title) ?></span>
    </div>
    <div class="profile">
        <a class="button small" href="/notifications" data-nav="notifications" aria-label="Thông báo">♧</a>
        <span class="avatar"><?= e(mb_substr($user['full_name'], 0, 1)) ?></span>
        <div class="profile-text"><?= e($user['full_name']) ?><small><?= e($ten_vai_tro) ?></small></div>
        <?php if ($xoa_du_lieu_test): ?>
        <button class="button small danger" id="reset-test-data" type="button">Xóa dữ liệu test</button>
        <?php endif ?>

        <form action="/logout" method="post">
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
            <button class="button small" id="logout">Đăng xuất</button>
        </form>
    </div>
</header>