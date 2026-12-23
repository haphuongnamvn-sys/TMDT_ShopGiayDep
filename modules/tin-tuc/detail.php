<?php
/**
 * Module Tin tức: Chi tiết bài viết & Bình luận
 */
$stmt = $pdo->prepare("SELECT * FROM posts WHERE slug = ?");
$stmt->execute([$postSlug]);
$post = $stmt->fetch();

if (!$post) {
    http_response_code(404);
    require __DIR__ . '/../thong-tin/404.php';
    exit;
}

$postId = (int)$post['id'];
$user = current_user($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        flash_set('error', 'Phiên làm việc hết hạn.');
        redirect('tin-tuc/' . $post['slug']);
    }
    $author = $user ? ($user['display_name'] ?: $user['username']) : trim((string)($_POST['author_name'] ?? ''));
    $email  = $user ? $user['email'] : trim((string)($_POST['author_email'] ?? ''));
    $body   = trim((string)($_POST['comment'] ?? ''));

    if ($author === '' || $body === '') {
        flash_set('error', 'Vui lòng nhập đầy đủ họ tên và nội dung bình luận.');
    } else {
        $ins = $pdo->prepare("INSERT INTO post_comments (post_id, user_id, author_name, author_email, comment) VALUES (?, ?, ?, ?, ?)");
        $ins->execute([$postId, $user ? $user['id'] : null, $author, $email, $body]);
        flash_set('success', 'Đã đăng bình luận của bạn!');
    }
    redirect('tin-tuc/' . $post['slug'] . '#comments');
}

$cStmt = $pdo->prepare("SELECT * FROM post_comments WHERE post_id = ? ORDER BY created_at DESC, id DESC");
$cStmt->execute([$postId]);
$comments = $cStmt->fetchAll();

$relStmt = $pdo->prepare("SELECT * FROM posts WHERE id != ? ORDER BY published_at DESC LIMIT 3");
$relStmt->execute([$postId]);
$relatedPosts = $relStmt->fetchAll();

$pageTitle = $post['title'] . ' | ' . SITE_NAME;
require __DIR__ . '/../layout/header.php';
?>

<article class="container news-detail-page">
    <header class="article-header">
        <h1><?= e($post['title']) ?></h1>
        <div class="article-meta">
            <span>&#128100; <?= e($post['author_name']) ?></span>
            <span>&minus;</span>
            <span>&#128337; <?= e(format_vn_date($post['published_at'])) ?></span>
            <span>&minus;</span>
            <span>&#128193; <?= e($post['category_label']) ?></span>
            <span>&minus;</span>
            <span>&#128172; <?= count($comments) ?> Comments</span>
        </div>
    </header>

    <?php if (!empty($post['image'])): ?>
        <div class="article-hero-img">
            <img src="<?= asset($post['image']) ?>" alt="<?= e($post['title']) ?>">
        </div>
    <?php endif; ?>

    <div class="article-body rich-content">
        <?= $post['content'] ?>
    </div>

    <div class="article-share-bar">
        <span class="share-heading">PLEASE SHARE THIS</span>
        <div class="share-icons">
            <a href="https://twitter.com/intent/tweet?text=<?= urlencode($post['title']) ?>" target="_blank" rel="noopener" class="share-circle" title="X">X</a>
            <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode(url('tin-tuc/' . $post['slug'])) ?>" target="_blank" rel="noopener" class="share-circle" title="Facebook">f</a>
            <a href="https://pinterest.com/pin/create/button/?description=<?= urlencode($post['title']) ?>" target="_blank" rel="noopener" class="share-circle" title="Pinterest">P</a>
            <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode(url('tin-tuc/' . $post['slug'])) ?>" target="_blank" rel="noopener" class="share-circle" title="LinkedIn">in</a>
            <button type="button" class="share-circle" onclick="navigator.clipboard?.writeText(window.location.href);showToast('Đã sao chép liên kết bài viết!')" title="Sao chép link">&#128279;</button>
        </div>
    </div>

    <?php if (!empty($relatedPosts)): ?>
        <section class="article-related">
            <h3 class="related-heading">&rsaquo; YOU MIGHT ALSO LIKE</h3>
            <div class="related-posts-grid">
                <?php foreach ($relatedPosts as $rp): ?>
                    <a href="<?= url('tin-tuc/' . $rp['slug']) ?>" class="related-post-card">
                        <div class="rp-thumb">
                            <img src="<?= asset($rp['image'] ?: 'assets/images/banners/hero-school-in-style.png') ?>" alt="<?= e($rp['title']) ?>" loading="lazy">
                        </div>
                        <h4><?= e($rp['title']) ?></h4>
                        <span class="rp-date">&#128337; <?= e(format_vn_date($rp['published_at'])) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="article-comments" id="comments">
        <h3>Để lại một bình luận</h3>

        <?php if (!empty($comments)): ?>
            <div class="comments-list">
                <?php foreach ($comments as $cm): ?>
                    <div class="comment-item">
                        <div class="comment-head">
                            <strong><?= e($cm['author_name']) ?></strong>
                            <span><?= e(format_vn_date($cm['created_at'])) ?></span>
                        </div>
                        <p><?= nl2br(e($cm['comment'])) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= url('tin-tuc/' . $post['slug']) ?>" class="comment-form">
            <?= csrf_field() ?>
            <?php if ($user): ?>
                <p class="logged-in-note">
                    Logged in as <strong><?= e($user['username']) ?></strong>.
                    <a href="<?= url('tai-khoan/dang-xuat') ?>">Log out &raquo;</a>
                </p>
            <?php else: ?>
                <div class="form-row-2">
                    <div class="form-group">
                        <label>Họ tên *</label>
                        <input type="text" name="author_name" required placeholder="Nhập họ tên của bạn">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="author_email" placeholder="Nhập email (không bắt buộc)">
                    </div>
                </div>
            <?php endif; ?>

            <div class="form-group">
                <label>Comment <span class="req">*</span></label>
                <textarea name="comment" rows="6" required placeholder="Nhập bình luận của bạn..."></textarea>
            </div>
            <div class="text-right">
                <button type="submit" class="btn-teal">Post Comment</button>
            </div>
        </form>
    </section>
</article>

<?php require __DIR__ . '/../layout/trust-strip.php'; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
