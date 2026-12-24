<?php
/**
 * Xử lý POST cho Module Tin tức
 */
if ($act === 'save_post') {
    $title   = trim((string)($_POST['title'] ?? ''));
    $slug    = slugify($title);
    $excerpt = trim((string)($_POST['excerpt'] ?? ''));
    $content = trim((string)($_POST['content'] ?? ''));
    $image   = trim((string)($_POST['image'] ?? 'assets/images/news/trung-thu-mapu.png'));
    $admin   = current_admin($pdo);
    if ($title !== '') {
        $pdo->prepare("INSERT INTO posts (title, slug, category_label, author_id, author_name, excerpt, content, image) VALUES (?, ?, 'Tin tức', ?, ?, ?, ?, ?)")
            ->execute([$title, $slug, $admin ? (int)$admin['id'] : null, $admin['username'] ?? 'admin', $excerpt, $content, $image]);
        flash_set('success', 'Đã đăng bài viết mới.');
    }
    redirect('quan-tri/tin-tuc');
}

if ($act === 'delete_post') {
    $pdo->prepare("DELETE FROM posts WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
    flash_set('success', 'Đã xóa bài viết.');
    redirect('quan-tri/tin-tuc');
}
