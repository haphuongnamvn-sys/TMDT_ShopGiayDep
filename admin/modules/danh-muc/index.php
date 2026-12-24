<?php
/**
 * Module Quản trị: Danh mục sản phẩm (Điều phối Danh sách / Thêm & Sửa)
 */
$cats = $pdo->query("
    SELECT c.*,
           (
               SELECT COUNT(DISTINCT pc.product_id)
               FROM product_categories pc
               LEFT JOIN categories ch ON ch.id = pc.category_id
               WHERE pc.category_id = c.id OR ch.parent_id = c.id
           ) AS prod_count,
           (
               SELECT COUNT(*)
               FROM categories ch2
               WHERE ch2.parent_id = c.id
           ) AS child_count
    FROM categories c
    ORDER BY COALESCE(c.parent_id, c.id), c.parent_id IS NOT NULL, c.sort_order ASC, c.id ASC
")->fetchAll();
$parentCats = array_filter($cats, fn($c) => $c['parent_id'] === null);

$editCat = null;
if (isset($_GET['edit'])) {
    $ecStmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $ecStmt->execute([(int)$_GET['edit']]);
    $editCat = $ecStmt->fetch() ?: null;
}

$isCatForm = (($_GET['action'] ?? '') === 'add') || ($editCat !== null);
if ($isCatForm) {
    require __DIR__ . '/form.php';
} else {
    require __DIR__ . '/list.php';
}
