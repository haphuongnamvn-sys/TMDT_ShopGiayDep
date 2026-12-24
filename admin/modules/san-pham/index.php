<?php
/**
 * Module Quản trị: Sản phẩm (Điều phối 2 Tab: Danh sách sản phẩm / Hàng trong kho & Form Thêm/Sửa)
 */
$editProd = null;
$editProdCatIds = [];
if (isset($_GET['edit'])) {
    $epStmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $epStmt->execute([(int)$_GET['edit']]);
    $editProd = $epStmt->fetch() ?: null;
    if ($editProd) {
        $ecStmt = $pdo->prepare("SELECT category_id FROM product_categories WHERE product_id = ?");
        $ecStmt->execute([$editProd['id']]);
        $editProdCatIds = array_map('intval', $ecStmt->fetchAll(PDO::FETCH_COLUMN));
    }
}

$isProdForm = (($_GET['action'] ?? '') === 'add') || ($editProd !== null);
if ($isProdForm) {
    require __DIR__ . '/form.php';
} else {
    $prodTab = (($_GET['tab'] ?? '') === 'inventory') ? 'inventory' : 'products';
    ?>
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;">
        <a href="<?= url('quan-tri/san-pham?tab=products') ?>" class="adm-btn <?= $prodTab === 'products' ? 'adm-btn-primary' : '' ?>">Danh sách sản phẩm</a>
        <a href="<?= url('quan-tri/san-pham?tab=inventory') ?>" class="adm-btn <?= $prodTab === 'inventory' ? 'adm-btn-primary' : '' ?>">Hàng trong kho</a>
    </div>
    <?php
    if ($prodTab === 'inventory') {
        require __DIR__ . '/inventory.php';
    } else {
        require __DIR__ . '/list.php';
    }
}
