<?php
/**
 * Module Trang chủ - Giao diện thương mại điện tử Giày - dép Mapu
 */
$pageTitle = SITE_NAME . ' – ' . SITE_SLOGAN;

$featured = $pdo->query("
    SELECT * FROM products
    WHERE status = 'published' AND is_featured = 1 AND stock > 0
    ORDER BY id ASC
    LIMIT 8
")->fetchAll();
attach_product_categories($pdo, $featured);

$latestProds = $pdo->query("
    SELECT * FROM products
    WHERE status = 'published' AND stock > 0
    ORDER BY id DESC
    LIMIT 4
")->fetchAll();
attach_product_categories($pdo, $latestProds);

$latestPosts = $pdo->query("
    SELECT * FROM posts
    ORDER BY published_at DESC, id DESC
    LIMIT 3
")->fetchAll();

$categoryShowcase = [
    ['slug' => 'giay-the-thao', 'name' => 'Giày thể thao', 'sub' => 'Chạy bộ · Tập luyện · Thời trang', 'img' => 'assets/images/products/hunter-running-xanhla.png'],
    ['slug' => 'giay',          'name' => 'Giày da & Tây',  'sub' => 'Oxford · Derby · Giày lười',      'img' => 'assets/images/products/giay-tay-den.jpg'],
    ['slug' => 'dep',           'name' => 'Dép thời trang', 'sub' => 'Quai ngang · Xỏ ngón · Slide',    'img' => 'assets/images/products/dep-quai-ngang.jpg'],
    ['slug' => 'sandal',        'name' => 'Sandal năng động','sub' => 'Quai ngang · Quai chéo · Đi dạo', 'img' => 'assets/images/products/sandal-the-thao.jpg'],
    ['slug' => 'phu-kien',      'name' => 'Phụ kiện giày',  'sub' => 'Tất thể thao · Dây giày · Lót êm','img' => 'assets/images/products/phu-kien-giay.jpg'],
];

require __DIR__ . '/../layout/header.php';
?>

<!-- 1. Hero Showcase -->
<section class="hero-section">
    <div class="container">
        <div class="hero-card">
            <img src="<?= asset('assets/images/banners/hero-school-in-style.png') ?>"
                 alt="School in Style - Stridex Collection - Giày dép Mapu"
                 class="hero-banner-img">
            <div class="hero-overlay">
                <div class="hero-overlay-content">
                    <span class="hero-pill-badge">BỘ SƯU TẬP MỚI 2026</span>
                    <h1>School In Style &mdash; Stridex Collection</h1>
                    <p>Thiết kế trẻ trung, đế Phylon siêu nhẹ êm ái cho từng bước chân năng động mỗi ngày.</p>
                    <div class="hero-cta-group">
                        <a href="<?= url('san-pham') ?>" class="btn-hero-primary">Mua sắm ngay &rarr;</a>
                        <a href="<?= url('danh-muc/giay-the-thao') ?>" class="btn-hero-glass">Xem giày thể thao</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 2. Danh mục nổi bật -->
<section class="home-section">
    <div class="container">
        <div class="section-header-row">
            <div>
                <span class="section-kicker">DANH MỤC SẢN PHẨM</span>
                <h2 class="section-heading">Khám phá theo phong cách</h2>
            </div>
            <a href="<?= url('san-pham') ?>" class="section-more-link">Xem tất cả sản phẩm &rarr;</a>
        </div>

        <div class="cat-showcase-grid">
            <?php foreach ($categoryShowcase as $cs): ?>
                <a href="<?= url('danh-muc/' . $cs['slug']) ?>" class="cat-card">
                    <div class="cat-card-img">
                        <img src="<?= asset($cs['img']) ?>" alt="<?= e($cs['name']) ?>" loading="lazy">
                    </div>
                    <div class="cat-card-info">
                        <h3><?= e($cs['name']) ?></h3>
                        <span><?= e($cs['sub']) ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 3. Sản phẩm nổi bật -->
<section class="home-section home-section-soft">
    <div class="container">
        <div class="section-header-row">
            <div>
                <span class="section-kicker">BEST SELLERS</span>
                <h2 class="section-heading">Sản phẩm nổi bật</h2>
            </div>
            <a href="<?= url('san-pham') ?>" class="section-more-link">Khám phá 47+ mẫu giày dép &rarr;</a>
        </div>

        <div class="product-grid product-grid-4">
            <?php foreach ($featured as $prod): ?>
                <?php $catLabels = array_map(fn($c) => $c['name'], $prod['categories']); ?>
                <article class="product-card">
                    <div class="product-thumb-wrap">
                        <span class="product-badge-hot">Nổi bật</span>
                        <a href="<?= url('san-pham/' . $prod['slug']) ?>" class="product-thumb-link">
                            <img src="<?= asset($prod['image']) ?>" alt="<?= e($prod['name']) ?>" loading="lazy">
                        </a>
                        <button type="button" class="quick-view-bar" data-quick-view="<?= (int)$prod['id'] ?>">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            Xem nhanh
                        </button>
                    </div>
                    <div class="product-card-body">
                        <div class="product-cat-text"><?= e(implode(' · ', array_slice($catLabels, 0, 2))) ?></div>
                        <h3 class="product-title">
                            <a href="<?= url('san-pham/' . $prod['slug']) ?>"><?= e($prod['name']) ?></a>
                        </h3>
                        <div class="product-bottom-row">
                            <div class="product-price"><?= format_vnd((int)$prod['price']) ?></div>
                            <a href="<?= url('san-pham/' . $prod['slug']) ?>" class="btn-choose-pill">Chọn mẫu</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="section-center-cta">
            <a href="<?= url('san-pham') ?>" class="btn-dark-pill btn-lg">Xem thêm tất cả sản phẩm &rarr;</a>
        </div>
    </div>
</section>

<!-- 4. Khám phá Mapu -->
<section class="home-section">
    <div class="container">
        <div class="editorial-card">
            <div class="editorial-media">
                <img src="<?= asset('assets/images/banners/kham-pha-mapu.png') ?>"
                     alt="Khám phá Mapu"
                     loading="lazy">
            </div>
            <div class="editorial-body">
                <span class="section-kicker">CÂU CHUYỆN THƯƠNG HIỆU</span>
                <h2 class="editorial-title">Khám phá Mapu &mdash; <?= e(SITE_SLOGAN) ?></h2>
                <p class="editorial-desc">
                    Hướng đến đối tượng khách hàng trẻ thích khám phá, trải nghiệm những điều mới mẻ về hành trình trải nghiệm và khám phá văn hóa. Mỗi đôi giày tại Mapu được tuyển chọn kỹ lưỡng từ chất liệu dệt thoáng khí đến đế cao su đàn hồi chuẩn form bàn chân Việt.
                </p>

                <div class="editorial-stats">
                    <div class="ed-stat">
                        <strong>47+</strong>
                        <span>Mẫu giày dép &amp; phụ kiện</span>
                    </div>
                    <div class="ed-stat">
                        <strong>7 ngày</strong>
                        <span>Hỗ trợ đổi size miễn phí</span>
                    </div>
                    <div class="ed-stat">
                        <strong>6 tháng</strong>
                        <span>Bảo hành keo chỉ chính hãng</span>
                    </div>
                </div>

                <div class="editorial-actions">
                    <a href="<?= url('san-pham') ?>" class="btn-discover-orange">Khám phá sản phẩm &rarr;</a>
                    <a href="<?= url('thong-tin/cau-chuyen-mapu') ?>" class="btn-outline">Tìm hiểu thêm</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 5. Tin tức & Hoạt động Mapu -->
<?php if (!empty($latestPosts)): ?>
<section class="home-section home-section-soft">
    <div class="container">
        <div class="section-header-row">
            <div>
                <span class="section-kicker">MAPU JOURNAL</span>
                <h2 class="section-heading">Tin tức &amp; Hoạt động</h2>
            </div>
            <a href="<?= url('tin-tuc') ?>" class="section-more-link">Xem tất cả bài viết &rarr;</a>
        </div>

        <div class="news-grid">
            <?php foreach ($latestPosts as $post): ?>
                <article class="news-card">
                    <a href="<?= url('tin-tuc/' . $post['slug']) ?>" class="news-thumb">
                        <img src="<?= asset($post['image'] ?: 'assets/images/banners/hero-school-in-style.png') ?>" alt="<?= e($post['title']) ?>" loading="lazy">
                    </a>
                    <div class="news-card-body">
                        <div class="news-meta">
                            <span><?= e($post['category_label']) ?></span> &middot;
                            <span><?= e(format_vn_date($post['published_at'])) ?></span>
                        </div>
                        <h3><a href="<?= url('tin-tuc/' . $post['slug']) ?>"><?= e($post['title']) ?></a></h3>
                        <p><?= e($post['excerpt']) ?></p>
                        <a href="<?= url('tin-tuc/' . $post['slug']) ?>" class="news-read-more">Đọc bài viết &rarr;</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- 6. Cửa hàng & Bản đồ Hà Nội -->
<section class="home-section">
    <div class="container">
        <div class="store-map-grid">
            <div class="store-info-panel">
                <span class="section-kicker">HỆ THỐNG CỬA HÀNG</span>
                <h2 class="section-heading" style="margin-bottom:14px;">Ghé thăm cửa hàng Mapu tại Hà Nội</h2>
                <p class="muted" style="margin:0 0 24px;">Trải nghiệm trực tiếp sản phẩm, thử size chuẩn xác và nhận tư vấn từ đội ngũ Giày – dép Mapu.</p>

                <div class="store-detail-list">
                    <div class="store-detail-item">
                        <strong>Địa chỉ</strong>
                        <span><?= e(SITE_ADDRESS) ?></span>
                    </div>
                    <div class="store-detail-item">
                        <strong>Hotline tư vấn</strong>
                        <span><?= e(SITE_PHONE) ?></span>
                    </div>
                    <div class="store-detail-item">
                        <strong>Giờ mở cửa</strong>
                        <span><?= e(SITE_HOURS) ?></span>
                    </div>
                    <div class="store-detail-item">
                        <strong>Email</strong>
                        <span><?= e(SITE_EMAIL) ?></span>
                    </div>
                </div>

                <a href="<?= url('lien-he') ?>" class="btn-teal" style="margin-top:24px;">Liên hệ tư vấn &rarr;</a>
            </div>

            <div class="map-frame-wrap">
                <iframe
                    title="Bản đồ cửa hàng Giày - dép Mapu Hà Nội"
                    src="https://www.google.com/maps?q=80+Xuan+Phuong,+Nam+Tu+Liem,+Hanoi,+Vietnam&output=embed"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade">
                </iframe>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../layout/trust-strip.php'; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
