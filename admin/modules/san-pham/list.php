<?php
/**
 * Danh sách Sản phẩm (có tìm kiếm & lọc theo danh mục)
 */
$searchP   = trim((string)($_GET['q'] ?? ''));
$catFilter = max(0, (int)($_GET['category_id'] ?? 0));

$filterCats = $pdo->query("
    SELECT id, parent_id, name
    FROM categories
    ORDER BY COALESCE(parent_id, id), parent_id IS NOT NULL, sort_order ASC, id ASC
")->fetchAll();

$activeCatName = '';
$filterCatTree = [];
foreach ($filterCats as $fc) {
    if ($catFilter > 0 && (int)$fc['id'] === $catFilter) {
        $activeCatName = (string)$fc['name'];
    }
    if ($fc['parent_id'] === null) {
        $filterCatTree[(int)$fc['id']] = ['parent' => $fc, 'children' => []];
    }
}
foreach ($filterCats as $fc) {
    if ($fc['parent_id'] !== null && isset($filterCatTree[(int)$fc['parent_id']])) {
        $filterCatTree[(int)$fc['parent_id']]['children'][] = $fc;
    }
}

$whereParts = [];
$params = [];
if ($searchP !== '') {
    $whereParts[] = "(p.name LIKE ? OR p.sku LIKE ?)";
    $params[] = '%' . $searchP . '%';
    $params[] = '%' . $searchP . '%';
}
if ($catFilter > 0) {
    $whereParts[] = "EXISTS (
        SELECT 1
        FROM product_categories pc
        LEFT JOIN categories ch ON ch.id = pc.category_id
        WHERE pc.product_id = p.id
          AND (pc.category_id = ? OR ch.parent_id = ?)
    )";
    $params[] = $catFilter;
    $params[] = $catFilter;
}
$pWhere = !empty($whereParts) ? ('WHERE ' . implode(' AND ', $whereParts)) : '';
$pStmt = $pdo->prepare("SELECT p.* FROM products p $pWhere ORDER BY p.id DESC");
$pStmt->execute($params);
$allProds = $pStmt->fetchAll();
attach_product_categories($pdo, $allProds);
?>
<div class="adm-card">
    <div class="adm-card-head">
        <h2>
            Danh sách sản phẩm<?= $activeCatName !== '' ? ' &mdash; ' . e($activeCatName) : '' ?> (<?= count($allProds) ?>)
        </h2>
        <div class="adm-toolbar-right">
            <form method="get" action="<?= url('quan-tri/san-pham') ?>" class="adm-search-inline">
                <select name="category_id" onchange="this.form.submit()" aria-label="Lọc theo danh mục">
                    <option value="">Tất cả danh mục</option>
                    <?php foreach ($filterCatTree as $node): ?>
                        <?php $pCat = $node['parent']; $pId = (int)$pCat['id']; ?>
                        <?php if (!empty($node['children'])): ?>
                            <optgroup label="<?= e($pCat['name']) ?>">
                                <option value="<?= $pId ?>" <?= $catFilter === $pId ? 'selected' : '' ?>>
                                    Tất cả <?= e($pCat['name']) ?>
                                </option>
                                <?php foreach ($node['children'] as $cCat): ?>
                                    <?php $cId = (int)$cCat['id']; ?>
                                    <option value="<?= $cId ?>" <?= $catFilter === $cId ? 'selected' : '' ?>>
                                        <?= e($cCat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php else: ?>
                            <option value="<?= $pId ?>" <?= $catFilter === $pId ? 'selected' : '' ?>>
                                <?= e($pCat['name']) ?>
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="q" value="<?= e($searchP) ?>" placeholder="Tìm sản phẩm...">
                <button type="submit" class="adm-btn">Tìm</button>
                <?php if ($searchP !== '' || $catFilter > 0): ?>
                    <a href="<?= url('quan-tri/san-pham') ?>" class="adm-btn">Bỏ lọc</a>
                <?php endif; ?>
            </form>
            <a href="<?= url('quan-tri/san-pham?action=add') ?>" class="adm-btn adm-btn-primary">+ Thêm sản phẩm</a>
        </div>
    </div>
    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead><tr><th>Ảnh</th><th>Tên sản phẩm</th><th>Tồn kho</th><th>Giá</th><th>Danh mục</th><th style="width:190px;">Thao tác</th></tr></thead>
            <tbody>
                <?php foreach ($allProds as $p): ?>
                    <tr>
                        <td><img src="<?= asset($p['image']) ?>" class="adm-thumb" loading="lazy" alt=""></td>
                        <td>
                            <strong><?= e($p['name']) ?></strong><br>
                            <small style="color:var(--adm-muted);">SKU: <?= e($p['sku'] ?: '—') ?></small>
                        </td>
                        <td>
                            <?php if ((int)$p['stock'] > 3): ?>
                                <span class="stock-ok">Còn hàng (<?= (int)$p['stock'] ?>)</span>
                            <?php elseif ((int)$p['stock'] > 0): ?>
                                <span class="stock-low">Sắp hết (<?= (int)$p['stock'] ?>)</span>
                            <?php else: ?>
                                <span class="stock-out">Hết hàng</span>
                            <?php endif; ?>
                        </td>
                        <td><strong><?= format_vnd((int)$p['price']) ?></strong></td>
                        <td><?= e(implode(', ', array_map(fn($c) => $c['name'], $p['categories']))) ?></td>
                        <td style="white-space:nowrap;">
                            <a href="<?= url('san-pham/' . $p['slug']) ?>" target="_blank" class="adm-btn adm-btn-sm">Xem</a>
                            <a href="<?= url('quan-tri/san-pham?edit=' . (int)$p['id']) ?>" class="adm-btn adm-btn-sm">Sửa</a>
                            <form method="post" action="<?= url('quan-tri/san-pham') ?>" style="display:inline;" onsubmit="return confirm('Xóa sản phẩm này?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="admin_action" value="delete_product">
                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                <button type="submit" class="adm-btn adm-btn-danger adm-btn-sm">Xóa</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
