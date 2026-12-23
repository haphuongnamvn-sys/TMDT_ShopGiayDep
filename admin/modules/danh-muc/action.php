<?php
/**
 * Xử lý POST cho Module Danh mục
 */
if ($act === 'save_category') {
    $id     = (int)($_POST['id'] ?? 0);
    $name   = trim((string)($_POST['name'] ?? ''));
    $parent = ($_POST['parent_id'] ?? '') !== '' ? (int)$_POST['parent_id'] : null;
    $desc   = trim((string)($_POST['description'] ?? ''));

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
    $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
    flash_set('success', 'Đã xóa danh mục.');
    redirect('quan-tri/danh-muc');
}
