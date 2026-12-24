<?php
/**
 * Module Quản trị: Hàng trong kho (Tồn kho theo Sản phẩm / Biến thể)
 */
$invRows = $pdo->query("
    SELECT pv.id AS variant_id, p.name, p.sku, p.slug, c.name AS color_name, pv.size_label, pv.stock
    FROM product_variants pv
    JOIN products p ON p.id = pv.product_id
    JOIN colors c ON c.id = pv.color_id
    ORDER BY pv.stock ASC, p.id ASC
    LIMIT 120
")->fetchAll();
?>
<div class="adm-card">
    <div class="adm-card-head">
        <h2>Tồn kho theo Sản phẩm / Biến thể</h2>
        <a href="<?= url('quan-tri/kho-hang?export=inventory') ?>" class="adm-btn adm-btn-primary">Tải xuống CSV</a>
    </div>
    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead><tr><th>Sản phẩm / Biến thể</th><th>SKU</th><th>Trạng thái</th><th>Tồn kho</th></tr></thead>
            <tbody>
                <?php foreach ($invRows as $iv): ?>
                    <tr>
                        <td><a href="<?= url('san-pham/' . $iv['slug']) ?>" target="_blank"><?= e($iv['name']) ?> - <?= e($iv['color_name']) ?>, <?= e($iv['size_label']) ?></a></td>
                        <td><?= e($iv['sku'] ?: '—') ?></td>
                        <td class="js-stock-status">
                            <?php if ((int)$iv['stock'] > 0): ?>
                                <span class="stock-ok">Còn hàng</span>
                            <?php else: ?>
                                <span class="stock-out">Hết hàng</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="post" action="<?= url('quan-tri/kho-hang') ?>" class="js-adm-autosave-form" data-autosave-type="variant_stock" data-manual-save="1" style="display:inline-flex;gap:6px;align-items:center;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="admin_action" value="update_variant_stock">
                                <input type="hidden" name="variant_id" value="<?= (int)$iv['variant_id'] ?>">
                                <input type="number" name="stock" value="<?= (int)$iv['stock'] ?>" min="0" class="adm-autosave-input js-adm-autosave-field" data-prev="<?= (int)$iv['stock'] ?>" style="width:76px;">
                                <button type="submit" class="adm-btn adm-btn-sm">Lưu</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
