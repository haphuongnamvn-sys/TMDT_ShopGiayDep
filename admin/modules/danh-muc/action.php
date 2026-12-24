<?php
/**
 * Xử lý POST cho Module Danh mục
 */
if ($act === 'save_category') {
    $id     = (int)($_POST['id'] ?? 0);
    $name   = trim((string)($_POST['name'] ?? ''));
    $parent = ($_POST['parent_id'] ?? '') !== '' ? (int)$_POST['parent_id'] : null;
    $desc   = trim((string)($_POST['description'] ?? ''));

    if ($id > 0 && $parent === $id) {
        $parent = null;
    }

    if ($name !== '') {
        // Tự động sinh slug duy nhất từ tên danh mục
        $baseSlug = slugify($name);
        $slug = $baseSlug;
        $suffix = 2;
        $chkSlug = $pdo->prepare("SELECT id FROM categories WHERE slug = ? AND id != ? LIMIT 1");
        while (true) {
            $chkSlug->execute([$slug, $id]);
            if (!$chkSlug->fetch()) break;
            $slug = $baseSlug . '-' . $suffix++;
        }

        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE categories SET name = ?, slug = ?, parent_id = ?, description = ? WHERE id = ?");
            $stmt->execute([$name, $slug, $parent, $desc, $id]);
            flash_set('success', 'Đã cập nhật danh mục.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO categories (name, slug, parent_id, description) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $slug, $parent, $desc]);
            flash_set('success', 'Đã thêm danh mục mới.');
        }
    }
    redirect('quan-tri/danh-muc');
}

if ($act === 'delete_category') {
    $id = (int)($_POST['id'] ?? 0);

    $catStmt = $pdo->prepare("SELECT id, name FROM categories WHERE id = ? LIMIT 1");
    $catStmt->execute([$id]);
    $cat = $catStmt->fetch();

    if (!$cat) {
        flash_set('error', 'Danh mục không tồn tại hoặc đã bị xóa trước đó.');
        redirect('quan-tri/danh-muc');
    }

    $childStmt = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE parent_id = ?");
    $childStmt->execute([$id]);
    $childCount = (int)$childStmt->fetchColumn();

    $prodStmt = $pdo->prepare("
        SELECT COUNT(DISTINCT pc.product_id)
        FROM product_categories pc
        LEFT JOIN categories ch ON ch.id = pc.category_id
        WHERE pc.category_id = ? OR ch.parent_id = ?
    ");
    $prodStmt->execute([$id, $id]);
    $prodCount = (int)$prodStmt->fetchColumn();

    if ($childCount > 0 || $prodCount > 0) {
        $reasons = [];
        if ($childCount > 0) {
            $reasons[] = $childCount . ' danh mục con';
        }
        if ($prodCount > 0) {
            $reasons[] = $prodCount . ' sản phẩm';
        }
        flash_set(
            'error',
            'Không thể xóa danh mục "' . $cat['name'] . '" vì đang có ' . implode(' và ', $reasons) . '. Vui lòng chuyển hoặc xóa các mục liên quan trước.'
        );
        redirect('quan-tri/danh-muc');
    }

    $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
    flash_set('success', 'Đã xóa danh mục "' . $cat['name'] . '".');
    redirect('quan-tri/danh-muc');
}
