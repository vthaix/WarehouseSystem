<div class="login">
    <section class="login-art">
        <div class="brand">
            <span class="brand-icon">✿</span><span>sweet bakery<small>XƯỞNG BÁNH ĐÓNG GÓI</small></span>
        </div>
        <div>
            <div class="eyebrow">TỪ MẺ BÁNH ĐẾN TỪNG GÓI HÀNG</div>
            <h1>Mẻ bánh ngọt ngào.<br>Vận hành chỉn chu.</h1>
            <p>Từ nguyên liệu đến từng gói bánh quy, bánh bông lan — quản lý sản xuất, chất lượng và giao hàng trong một
                không gian.</p>
        </div>
        <small>Sweet Bakery</small>
    </section>

    <section class="login-form">
        <div class="login-box">
            <div class="eyebrow">CHÀO MỪNG TRỞ LẠI</div>
            <h1>Đăng nhập hệ thống</h1>
            <p class="subtitle">Sử dụng tài khoản được cấp cho bộ phận của bạn.</p>
            <div id="login-error">
                <?php if ($error): ?>
                <div class="error" role="alert"><?= e($error) ?></div>
                <?php endif ?>
            </div>
            <form id="login-form" action="/login" method="post">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <label for="username">Tên đăng nhập</label>
                <input id="username" name="username" autocomplete="username" required maxlength="80"
                    placeholder="Ví dụ: manager">
                <label for="password">Mật khẩu</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required
                    maxlength="128">
                <button class="button primary" type="submit">Đăng nhập →</button>
            </form>
        </div>
    </section>
</div>