<?php
/**
 * Tab 2 của Module Sản phẩm: Hàng trong kho (Tồn kho theo Sản phẩm / Biến thể)
 */
$invSearch   = trim((string)($_GET['iq'] ?? ''));
$stockFilter = (string)($_GET['stock_status'] ?? '');
if (!in_array($stockFilter, ['', 'in_stock', 'low_stock', 'out_of_stock'], true)) {
    $stockFilter = '';
}

$whereParts = [];
$params = [];

if ($invSearch !== '') {
    $like = '%' . $invSearch . '%';
    $whereParts[] = "(p.name LIKE ? OR p.sku LIKE ? OR c.name LIKE ? OR pv.size_label LIKE ? OR CONCAT(p.name, ' - ', c.name, ', ', pv.size_label) LIKE ?)";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($stockFilter === 'in_stock') {
    $whereParts[] = "pv.stock > 3";
} elseif ($stockFilter === 'low_stock') {
    $whereParts[] = "pv.stock > 0 AND pv.stock <= 3";
} elseif ($stockFilter === 'out_of_stock') {
    $whereParts[] = "pv.stock <= 0";
}

$whereSql = !empty($whereParts) ? ('WHERE ' . implode(' AND ', $whereParts)) : '';
$invStmt = $pdo->prepare("
    SELECT pv.id AS variant_id, p.name, p.sku, p.slug, c.name AS color_name, pv.size_label, pv.stock
    FROM product_variants pv
    JOIN products p ON p.id = pv.product_id
    JOIN colors c ON c.id = pv.color_id
    $whereSql
    ORDER BY pv.stock ASC, p.id ASC, pv.id ASC
");
$invStmt->execute($params);
$invRows = $invStmt->fetchAll();
?>
<div class="adm-card">
    <div class="adm-card-head">
        <h2>Tồn kho theo Sản phẩm / Biến thể (<?= count($invRows) ?>)</h2>
        <div class="adm-toolbar-right">
            <form method="get" action="<?= url('quan-tri/san-pham') ?>" class="adm-search-inline">
                <input type="hidden" name="tab" value="inventory">
                <select name="stock_status" onchange="this.form.submit()" aria-label="Lọc tình trạng tồn kho">
                    <option value="">Tất cả tình trạng</option>
                    <option value="in_stock" <?= $stockFilter === 'in_stock' ? 'selected' : '' ?>>Còn hàng</option>
                    <option value="low_stock" <?= $stockFilter === 'low_stock' ? 'selected' : '' ?>>Sắp hết hàng</option>
                    <option value="out_of_stock" <?= $stockFilter === 'out_of_stock' ? 'selected' : '' ?>>Hết hàng</option>
                </select>
                <input type="text" name="iq" value="<?= e($invSearch) ?>" placeholder="Tìm tên SP, biến thể, SKU...">
                <button type="submit" class="adm-btn">Tìm</button>
                <?php if ($invSearch !== '' || $stockFilter !== ''): ?>
                    <a href="<?= url('quan-tri/san-pham?tab=inventory') ?>" class="adm-btn">Bỏ lọc</a>
                <?php endif; ?>
            </form>
            <a href="<?= url('quan-tri/san-pham?tab=inventory&export=inventory') ?>" class="adm-btn adm-btn-primary">Tải xuống CSV</a>
        </div>
    </div>
    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>Sản phẩm / Biến thể</th>
                    <th style="white-space:nowrap;">SKU</th>
                    <th style="white-space:nowrap;">Trạng thái</th>
                    <th style="white-space:nowrap;">Tồn kho</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($invRows)): ?>
                    <tr>
                        <td colspan="4" style="text-align:center;color:var(--adm-muted);padding:24px;">
                            Không tìm thấy biến thể phù hợp với bộ lọc hiện tại.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($invRows as $iv): ?>
                        <?php $stQty = (int)$iv['stock']; ?>
                        <tr>
                            <td>
                                <a href="<?= url('san-pham/' . $iv['slug']) ?>" target="_blank">
                                    <?= e($iv['name']) ?> - <?= e($iv['color_name']) ?>, <?= e($iv['size_label']) ?>
                                </a>
                            </td>
                            <td style="white-space:nowrap;"><?= e($iv['sku'] ?: '—') ?></td>
                            <td class="js-stock-status" style="white-space:nowrap;">
                                <?php if ($stQty > 3): ?>
                                    <span class="stock-ok">Còn hàng</span>
                                <?php elseif ($stQty > 0): ?>
                                    <span class="stock-low">Sắp hết hàng</span>
                                <?php else: ?>
                                    <span class="stock-out">Hết hàng</span>
                                <?php endif; ?>
                            </td>
                            <td style="white-space:nowrap;">
                                <form method="post" action="<?= url('quan-tri/san-pham') ?>" class="js-adm-autosave-form" data-autosave-type="variant_stock" data-manual-save="1" style="display:inline-flex;gap:6px;align-items:center;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="admin_action" value="update_variant_stock">
                                    <input type="hidden" name="variant_id" value="<?= (int)$iv['variant_id'] ?>">
                                    <input type="hidden" name="return_iq" value="<?= e($invSearch) ?>">
                                    <input type="hidden" name="return_stock_status" value="<?= e($stockFilter) ?>">
                                    <input type="number" name="stock" value="<?= $stQty ?>" min="0" class="adm-autosave-input js-adm-autosave-field" data-prev="<?= $stQty ?>" style="width:76px;">
                                    <button type="submit" class="adm-btn adm-btn-sm">Lưu</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
