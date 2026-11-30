<div class="heading">
    <div>
        <div class="eyebrow">KHÁCH HÀNG / UC-02</div>
        <h1>Đặt bánh</h1>
        <p class="subtitle">Chọn nhiều loại bánh trong cùng một đơn. Bộ phận lập kế hoạch sẽ tiếp nhận sau khi bạn gửi.
        </p>
    </div><a class="button" href="/customer/orders">Đơn hàng của tôi</a>
</div>
<?php if (!$products): ?><div class="panel empty">Chưa có bánh được công bố để đặt hàng.</div><?php else: ?>

<form id="customer-order-form">
    <div class="cards"><?php foreach ($products as $p): ?><section class="card">
            <?php if (!empty($p['image_path'])): ?><img class="customer-item-photo" src="<?= e($p['image_path']) ?>"
                alt="<?= e($p['name']) ?>" loading="lazy"><?php endif ?><div class="eyebrow"><?= e($p['code']) ?></div>
            <h2><?= e($p['name']) ?></h2>
            <p><?= e(so_viet_thap_phan($p['reference_price'])) ?> đ / <?= e(($p['unit'] ?? '') ?: 'đơn vị') ?></p><label
                for="cake-<?= e($p['id']) ?>">Số lượng</label><input id="cake-<?= e($p['id']) ?>" type="number" min="0"
                step="0.001" value="0" data-order-item="<?= e($p['id']) ?>"
                data-price="<?= e($p['reference_price']) ?>"><label for="cake-note-<?= e($p['id']) ?>">Ghi chú
                riêng</label><input id="cake-note-<?= e($p['id']) ?>" maxlength="5000"
                data-item-note="<?= e($p['id']) ?>" placeholder="Ví dụ: đóng gói riêng">
        </section><?php endforeach ?></div>
    <section class="panel" style="margin-top:24px;padding:24px">
        <h2>Thông tin nhận hàng</h2>
        <div class="form-grid">
            <div class="field"><label for="order-recipient-name">Tên người nhận *</label><input
                    id="order-recipient-name" name="recipient_name" maxlength="150" required autocomplete="name"
                    placeholder="Ví dụ: Nguyễn Văn An" value="<?= e($recipient ? $recipient['name'] : '') ?>"
                    data-saved="<?= e($recipient ? $recipient['name'] : '') ?>"></div>
            <div class="field"><label for="order-recipient-phone">Số điện thoại người nhận *</label><input
                    id="order-recipient-phone" name="recipient_phone" type="tel" inputmode="tel" maxlength="20" required
                    autocomplete="tel" placeholder="Ví dụ: 0901234567"
                    value="<?= e($recipient ? $recipient['phone'] : '') ?>"
                    data-saved="<?= e($recipient ? $recipient['phone'] : '') ?>"></div>
            <p class="hint span2">
                <?= e($recipient ? 'Thông tin lấy từ hồ sơ của bạn. Bạn có thể sửa cho đơn này.' : 'Lần đặt đầu tiên: tên và số điện thoại được lưu vào hồ sơ để điền sẵn cho các lần sau.') ?>
            </p>
            <div class="span2" id="delivery-address-picker"></div>
            <div class="field"><label for="order-date">Ngày muốn nhận *</label><input id="order-date"
                    name="latest_delivery_date" type="date" required></div>
            <div class="field span2"><label for="order-note">Ghi chú đơn hàng</label><textarea id="order-note"
                    name="note" maxlength="5000" rows="3"></textarea></div>
        </div>
        <p>Tổng tiền dự kiến: <strong id="order-total">0 đ</strong></p>
        <div id="order-error" role="alert"></div><button class="button primary" type="submit">Gửi đơn đặt hàng</button>
    </section>
</form><?php endif ?>