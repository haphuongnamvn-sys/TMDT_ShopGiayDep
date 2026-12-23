<?php
/**
 * Danh sách Sản phẩm (có tìm kiếm)
 */
$searchP = trim((string)($_GET['q'] ?? ''));
$pWhere = $searchP !== '' ? "WHERE name LIKE ?" : "";
$pStmt = $pdo->prepare("SELECT * FROM products $pWhere ORDER BY id DESC");
$pStmt->execute($searchP !== '' ? ['%' . $searchP . '%'] : []);
$allProds = $pStmt->fetchAll();
attach_product_categories($pdo, $allProds);
?>
<div class="adm-card">
    <div class="adm-card-head">
        <h2>Danh sách sản phẩm (<?= count($allProds) ?>)</h2>
        <div class="adm-toolbar-right">
            <form method="get" action="<?= url('quan-tri/san-pham') ?>" class="adm-search-inline">
                <input type="text" name="q" value="<?= e($searchP) ?>" placeholder="Tìm sản phẩm...">
                <button type="submit" class="adm-btn">Tìm</button>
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
