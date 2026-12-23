<?php
/**
 * Module Quản trị: Sản phẩm (Điều phối Danh sách / Thêm & Sửa)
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
    require __DIR__ . '/list.php';
}
