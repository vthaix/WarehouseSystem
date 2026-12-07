<?php
$trang = (int) ($query['page'] ?: 1);
$loc_xuat = array_filter($query, fn($k) => $k !== 'module', ARRAY_FILTER_USE_KEY);
$nhan = dieu_huong('labels');
?>
<div class="heading">
    <div>
        <div class="eyebrow">SWEET BAKERY / VẬN HÀNH</div>
        <h1><?= e($title) ?></h1>
        <div class="subtitle"><?= e($module[6]) ?></div>
    </div><?php if ($canCreate && $current === 'customer-orders'): ?><a class="button primary"
        href="/customer/orders/create">＋ Đặt hàng</a><?php elseif ($canCreate): ?><button class="button primary"
        id="create">＋ Tạo mới</button><?php endif ?><?php if ($current === 'stock-documents'): ?><a class="button"
        id="export"
        href="/api/v1/stock-documents/export?<?= e(tham_so_url(array_merge($loc_xuat, ['format' => 'csv']))) ?>">↗ Xuất
        CSV</a><?php elseif (!$canCreate && str_starts_with($current, 'reports/')): ?><a class="button" id="export"
        href="/api/v1/<?= e($current) ?>/export?<?= e(tham_so_url(array_merge($loc_xuat, ['format' => 'csv'], !empty($meta['as_of']) ? ['as_of' => $meta['as_of']] : []))) ?>">↗
        Xuất CSV</a><?php endif ?>
    <?php // Nút "Xóa dữ liệu test" chỉ nằm ở trang Quản lý tài khoản của quản trị hệ thống. ?>
    <?php if ($current === 'accounts' && $xoa_du_lieu_test && in_array('ADMIN', $user['roles'], true)): ?>
    <button class="button danger" id="reset-test-data" type="button">Xóa dữ liệu test</button>
    <?php endif ?>
</div>
<?php if ($current === 'purchase-orders' && $workspace && $workspace['purchaseReady'] && in_array('PURCHASER', $user['roles'], true)) require __DIR__ . '/../bo_cuc/san_sang_dat_mua.php'; ?>

<div class="panel">
    <form class="filters" id="filters" method="get"><input type="hidden" name="module"
            value="<?= e($current) ?>"><?php if (!empty($query['type'])): ?><input type="hidden" name="type"
            value="<?= e($query['type']) ?>"><?php endif ?>

        <?php if ($current === 'stock-documents'): ?><div><label for="q">Tìm kiếm</label><input id="q" name="q"
                value="<?= e($query['q'] ?: '') ?>" placeholder="Tìm mã phiếu…"></div>
        <?php if (empty($query['type'])): ?><div><label for="type">Loại phiếu</label><select id="type" name="type">
                <option value="">Nhập và xuất</option>
                <option value="IN">Phiếu nhập kho</option>
                <option value="OUT">Phiếu xuất kho</option>
            </select></div><?php endif ?><div><label for="status">Trạng thái</label><select id="status" name="status">
                <option value="">Tất cả trạng thái</option>
                <option value="POSTED" <?= $query['status'] === 'POSTED' ? 'selected' : '' ?>><?= e($nhan['POSTED']) ?>
                </option>
                <option value="CANCELLED" <?= $query['status'] === 'CANCELLED' ? 'selected' : '' ?>>
                    <?= e($nhan['CANCELLED']) ?></option>
            </select></div>
        <div><label for="warehouse_id">Kho hàng</label><select name="warehouse_id" id="warehouse_id">
                <option value="">Tất cả kho</option><?php foreach ($reportWarehouses ?: [] as $kho): ?><option
                    value="<?= e($kho['id']) ?>"
                    <?= $query['warehouse_id'] === (string) $kho['id'] ? 'selected' : '' ?>>
                    <?= e(($kho['name'] ?? '') ?: $kho['code']) ?></option><?php endforeach ?>
            </select></div>
        <div><label for="item_id">Mặt hàng</label><select name="item_id" id="item_id">
                <option value="">Tất cả mặt hàng</option><?php foreach ($reportItems ?: [] as $hang): ?><option
                    value="<?= e($hang['id']) ?>" <?= ($query['item_id'] ?? null) === $hang['id'] ? 'selected' : '' ?>>
                    <?= e($hang['name']) ?></option><?php endforeach ?>
            </select></div>
        <div><label for="from">Từ ngày</label><input type="date" name="from" id="from"
                value="<?= e($query['from'] ?: '') ?>"></div>
        <div><label for="to">Đến ngày</label><input type="date" name="to" id="to" value="<?= e($query['to'] ?: '') ?>">
        </div>
        <?php elseif (!str_starts_with($current, 'reports/')): ?><div><label for="q">Tìm kiếm</label><input id="q"
                name="q" value="<?= e($query['q'] ?: '') ?>" placeholder="Tìm mã, tên chứng từ…"></div>
        <div><label for="status">Trạng thái</label><select id="status" name="status">
                <option value="">Tất cả trạng thái</option>
                <?php foreach (['SUBMITTED', 'RECEIVED', 'PENDING', 'PENDING_APPROVAL', 'APPROVED', 'DRAFT', 'IN_PROGRESS', 'COMPLETED', 'POSTED', 'CLOSED', 'REJECTED'] as $s): ?>
                <option value="<?= $s ?>" <?= $query['status'] === $s ? 'selected' : '' ?>><?= e($nhan[$s]) ?></option>
                <?php endforeach ?>
            </select></div>
        <?php else: ?><div><label for="warehouse_id">Kho hàng</label><select name="warehouse_id" id="warehouse_id">
                <option value="">Tất cả kho</option><?php foreach ($reportWarehouses ?: [] as $kho): ?><option
                    value="<?= e($kho['id']) ?>"
                    <?= $query['warehouse_id'] === (string) $kho['id'] ? 'selected' : '' ?>>
                    <?= e(($kho['name'] ?? '') ?: $kho['code']) ?></option><?php endforeach ?>
            </select></div><?php if ($current === 'reports/inventory'): ?><div><label for="as_of">Mốc thời
                gian</label><input type="datetime-local" name="as_of" id="as_of"></div><?php else: ?><div><label
                for="from">Từ ngày</label><input type="date" name="from" id="from"
                value="<?= e($query['from'] ?: '') ?>"></div>
        <div><label for="to">Đến ngày</label><input type="date" name="to" id="to" value="<?= e($query['to'] ?: '') ?>">
        </div><?php endif ?><?php endif ?><button class="button" type="submit">Lọc dữ liệu</button><button
            class="button" type="button" id="reset">Xóa lọc</button>
    </form>
    <div id="table"><?php if ($rows): ?><div class="table-wrap">
            <table>
                <thead>
                    <tr><?php foreach ($columns as $c): ?><th><?= e($c[1]) ?></th><?php endforeach ?><th>Thao tác</th>
                    </tr>
                </thead>
                <tbody><?php foreach ($rows as $i => $r): ?><tr><?php foreach ($columns as [$k]): ?><td>
                            <?php if (in_array($k, ['status', 'qc_status'], true)): ?><span
                                class="badge <?= e(($r[$k] ?? '') ?: '') ?>"><?= e($k === 'status' ? ($nhan[$r[$k] ?? ''] ?? ($r[$k] ?? '')) : (($nhan[$r[$k] ?? ''] ?? null) ?: (($r[$k] ?? '') ?: '—'))) ?></span><?php elseif ($k === 'image_path'): ?><?php if (!empty($r[$k])): ?><img
                                class="category-thumbnail" src="<?= e($r[$k]) ?>"
                                alt="Ảnh danh mục"><?php else: ?>—<?php endif ?><?php else: ?><?php if ($current === 'items' && $k === 'name' && !empty($r['image_path'])): ?><img
                                class="item-thumb" src="<?= e($r['image_path']) ?>" alt="<?= e($r['name']) ?>"
                                loading="lazy"><?php endif ?><?= e(hien_thi($r[$k] ?? null, $k, $r)) ?><?php endif ?>
                        </td><?php endforeach ?><td>
                            <div class="inline-actions"><a class="button small"
                                    href="/records/<?= e($current) ?>/<?= e($r['id'] ?? null) ?>"
                                    data-detail="<?= $i ?>">Chi tiết
                                    ↗</a><?php if (in_array('review', $r['actions'] ?? [], true)): ?><button
                                    class="button small" data-act="review"
                                    data-index="<?= $i ?>">Duyệt</button><?php endif ?><?php if (in_array('post', $r['actions'] ?? [], true)): ?><button
                                    class="button small" data-act="post" data-index="<?= $i ?>">Ghi
                                    phiếu</button><?php endif ?></div>
                        </td>
                    </tr><?php endforeach ?></tbody>
            </table>
        </div><?php else: ?><div class="empty">
            <div class="empty-icon">▤</div>Chưa có dữ liệu phù hợp.<br><span class="hint">Tạo chứng từ mới hoặc thay đổi
                bộ lọc để tiếp tục.</span>
        </div><?php endif ?>

        <div class="pagination"><span><?= e($meta['total'] ?? count($rows)) ?> kết quả · Trang <?= $trang ?></span>
            <div class="inline-actions"><a class="button small" id="prev"
                    href="?<?= e(tham_so_url(array_merge($query, ['module' => $current, 'page' => max(1, $trang - 1)]))) ?>"
                    <?= $trang <= 1 ? 'aria-disabled=true' : '' ?>>← Trước</a><a class="button small" id="next"
                    href="?<?= e(tham_so_url(array_merge($query, ['module' => $current, 'page' => $trang + 1]))) ?>"
                    <?= empty($meta['total_pages']) || $trang >= $meta['total_pages'] ? 'aria-disabled=true' : '' ?>>Sau
                    →</a></div>
        </div>
    </div>
</div>