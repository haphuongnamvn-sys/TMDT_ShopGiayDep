<?php
/**
 * Trang lỗi 404
 */
$pageTitle = $pageTitle ?? ('Không tìm thấy trang | ' . SITE_NAME);
require __DIR__ . '/../layout/header.php';
?>

<section class="not-found-page">
    <div class="container not-found-inner">
        <h1>This page could not be found!</h1>
        <p>We are sorry. But the page you are looking for is not available.<br>Perhaps you can try a new search.</p>

        <div class="nf-search-label">Search this website</div>
        <form action="<?= url('san-pham') ?>" method="get" class="nf-search-form">
            <input type="text" name="q" placeholder="Search" required>
        </form>

        <a href="<?= url('') ?>" class="btn-teal btn-back-home">Back To Homepage</a>
    </div>
</section>

<?php require __DIR__ . '/../layout/trust-strip.php'; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
