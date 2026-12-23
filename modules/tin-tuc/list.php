<?php
/**
 * Module Tin tức: Danh sách bài viết
 */
$posts = $pdo->query("
    SELECT p.*, (SELECT COUNT(*) FROM post_comments c WHERE c.post_id = p.id) AS comment_count
    FROM posts p
    ORDER BY p.published_at DESC, p.id DESC
")->fetchAll();

$pageTitle = 'Tin tức | ' . SITE_NAME;
require __DIR__ . '/../layout/header.php';
?>

<div class="container news-list-page">
    <nav class="breadcrumb">
        <a href="<?= url('') ?>">Trang chủ</a>
        <span>/</span>
        <strong>Tin tức</strong>
    </nav>

    <h1 class="page-main-title">Tin tức &amp; Hoạt động Mapu</h1>

    <?php if (empty($posts)): ?>
        <p class="muted">Hiện chưa có bài viết nào.</p>
    <?php else: ?>
        <div class="news-grid">
            <?php foreach ($posts as $post): ?>
                <article class="news-card">
                    <a href="<?= url('tin-tuc/' . $post['slug']) ?>" class="news-thumb">
                        <img src="<?= asset($post['image'] ?: 'assets/images/banners/hero-school-in-style.png') ?>" alt="<?= e($post['title']) ?>" loading="lazy">
                    </a>
                    <div class="news-card-body">
                        <div class="news-meta">
                            <span><?= e($post['author_name']) ?></span> &middot;
                            <span><?= e(format_vn_date($post['published_at'])) ?></span> &middot;
                            <span><?= e($post['category_label']) ?></span>
                        </div>
                        <h2><a href="<?= url('tin-tuc/' . $post['slug']) ?>"><?= e($post['title']) ?></a></h2>
                        <p><?= e($post['excerpt']) ?></p>
                        <a href="<?= url('tin-tuc/' . $post['slug']) ?>" class="news-read-more">Đọc tiếp &rarr;</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/trust-strip.php'; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
