<?php
/**
 * Module Sản phẩm: Chi tiết sản phẩm (Biến thể màu/size/giá, Thư viện ảnh, Đặt hàng, Đánh giá)
 */
$stmt = $pdo->prepare("SELECT * FROM products WHERE slug = ? AND status = 'published'");
$stmt->execute([$productSlug]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    require __DIR__ . '/../thong-tin/404.php';
    exit;
}

$pid = (int)$product['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        flash_set('error', 'Phiên làm việc hết hạn, vui lòng thử lại.');
        redirect('san-pham/' . $product['slug']);
    }

    $postAction = $_POST['form_action'] ?? '';
    if ($postAction === 'add_to_cart' || $postAction === 'buy_now') {
        if (!is_logged_in($pdo)) {
            flash_set('error', 'Vui lòng đăng nhập để mua sản phẩm.');
            redirect('dang-nhap');
        }
        $color = trim((string)($_POST['color'] ?? ''));
        $size  = trim((string)($_POST['size'] ?? ''));
        $qty   = max(1, (int)($_POST['qty'] ?? 1));
        if ($postAction === 'buy_now') {
            $res = buy_now_set($pdo, $pid, $qty, $color, $size);
            if ($res['ok']) {
                redirect('thanh-toan?mode=buy_now');
            }
            flash_set('error', $res['message']);
            redirect('san-pham/' . $product['slug']);
        }
        $res = cart_add($pdo, $pid, $qty, $color, $size);
        flash_set($res['ok'] ? 'success' : 'error', $res['message']);
        redirect('san-pham/' . $product['slug']);
    }

    if ($postAction === 'add_review') {
        $user = current_user($pdo);
        $author  = $user ? ($user['display_name'] ?: $user['username']) : trim((string)($_POST['author_name'] ?? ''));
        $rating  = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        $comment = trim((string)($_POST['comment'] ?? ''));
        if ($author === '' || $comment === '') {
            flash_set('error', 'Vui lòng nhập đầy đủ tên và nội dung đánh giá.');
        } else {
            $ins = $pdo->prepare("INSERT INTO reviews (product_id, user_id, author_name, rating, comment) VALUES (?, ?, ?, ?, ?)");
            $ins->execute([$pid, $user ? $user['id'] : null, $author, $rating, $comment]);
            flash_set('success', 'Cảm ơn bạn đã gửi đánh giá cho sản phẩm!');
        }
        redirect('san-pham/' . $product['slug'] . '#tab-reviews');
    }
}

$cStmt = $pdo->prepare("SELECT c.* FROM categories c JOIN product_categories pc ON pc.category_id = c.id WHERE pc.product_id = ? ORDER BY c.parent_id IS NOT NULL ASC, c.sort_order ASC");
$cStmt->execute([$pid]);
$productCats = $cStmt->fetchAll();

$bcParentCat = null;
$bcChildCat  = null;
foreach ($productCats as $pc) {
    if ($pc['parent_id'] === null && !$bcParentCat) {
        $bcParentCat = $pc;
    } elseif ($pc['parent_id'] !== null && !$bcChildCat) {
        $bcChildCat = $pc;
    }
}
if (!$bcParentCat && $bcChildCat) {
    $pLookup = $pdo->prepare("SELECT * FROM categories WHERE id = ? LIMIT 1");
    $pLookup->execute([(int)$bcChildCat['parent_id']]);
    $bcParentCat = $pLookup->fetch() ?: null;
}

$variants = get_product_variants($pdo, $pid);

$colors = [];
$sizes = [];
foreach ($variants as $v) {
    if (!isset($colors[$v['color_name']])) {
        $colors[$v['color_name']] = [
            'name'  => $v['color_name'],
            'hex'   => $v['color_hex'],
            'image' => $v['image'] ? asset($v['image']) : asset($product['image']),
        ];
    }
    if (!in_array($v['size_label'], $sizes, true)) {
        $sizes[] = $v['size_label'];
    }
}

$gallery = get_product_images($pdo, $pid, (string)$product['image']);

$thumbItems = [];
$seenThumbs = [];
foreach ($colors as $cName => $cData) {
    $imgUrl = $cData['image'];
    if (!isset($seenThumbs[$imgUrl])) {
        $seenThumbs[$imgUrl] = true;
        $thumbItems[] = ['url' => $imgUrl, 'color' => $cName, 'label' => $cName];
    }
}
foreach ($gallery as $gIdx => $imgPath) {
    $imgUrl = asset($imgPath);
    if (!isset($seenThumbs[$imgUrl])) {
        $seenThumbs[$imgUrl] = true;
        $thumbItems[] = ['url' => $imgUrl, 'color' => '', 'label' => 'Ảnh ' . (count($thumbItems) + 1)];
    }
}

$firstColor = array_key_first($colors) ?? '';
$firstSize  = $sizes[0] ?? '';
$initialPrice = (int)$product['price'];
$initialStock = (int)$product['stock'];
foreach ($variants as $v) {
    if ($v['color_name'] === $firstColor && $v['size_label'] === $firstSize) {
        if ((int)($v['price'] ?? 0) > 0) {
            $initialPrice = (int)$v['price'];
        }
        $initialStock = (int)$v['stock'];
        break;
    }
}

$specs = get_product_specs($pdo, $pid);

$rStmt = $pdo->prepare("SELECT * FROM reviews WHERE product_id = ? ORDER BY created_at DESC, id DESC");
$rStmt->execute([$pid]);
$reviews = $rStmt->fetchAll();

$related = [];
if (!empty($productCats)) {
    $firstCatId = (int)$productCats[0]['id'];
    $relStmt = $pdo->prepare("
        SELECT DISTINCT p.* FROM products p
        JOIN product_categories pc ON pc.product_id = p.id
        WHERE pc.category_id = ? AND p.id != ? AND p.status = 'published' AND p.stock > 0
        ORDER BY p.is_featured DESC, p.id DESC
        LIMIT 4
    ");
    $relStmt->execute([$firstCatId, $pid]);
    $related = $relStmt->fetchAll();
    attach_product_categories($pdo, $related);
}

$pageTitle = $product['name'] . ' | ' . SITE_NAME;
$user = current_user($pdo);
require __DIR__ . '/../layout/header.php';
?>

<div class="container product-detail-page">
    <nav class="breadcrumb">
        <a href="<?= url('') ?>">Trang chủ</a>
        <span>/</span>
        <a href="<?= url('san-pham') ?>">Sản phẩm</a>
        <?php if ($bcParentCat): ?>
            <span>/</span>
            <?php if ($bcChildCat): ?>
                <a href="<?= url('danh-muc/' . $bcParentCat['slug']) ?>"><?= e($bcParentCat['name']) ?></a>
                <span>/</span>
                <strong><?= e($bcChildCat['name']) ?></strong>
            <?php else: ?>
                <strong><?= e($bcParentCat['name']) ?></strong>
            <?php endif; ?>
        <?php elseif ($bcChildCat): ?>
            <span>/</span>
            <strong><?= e($bcChildCat['name']) ?></strong>
        <?php endif; ?>
    </nav>

    <div class="pd-grid">
        <div class="pd-gallery">
            <div class="pd-main-image-box">
                <img src="<?= e($thumbItems[0]['url'] ?? asset($product['image'])) ?>" alt="<?= e($product['name']) ?>" id="pdMainImage">
                <button type="button" class="pd-zoom-btn" id="pdZoomBtn" title="Phóng to ảnh">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line><line x1="11" y1="8" x2="11" y2="14"></line><line x1="8" y1="11" x2="14" y2="11"></line></svg>
                </button>
            </div>

            <?php if (count($thumbItems) > 1): ?>
                <div class="pd-thumbs" id="pdThumbs">
                    <?php foreach ($thumbItems as $idx => $th): ?>
                        <button type="button"
                                class="pd-thumb-btn <?= $idx === 0 ? 'active' : '' ?>"
                                data-thumb="<?= e($th['url']) ?>"
                                data-color="<?= e($th['color']) ?>"
                                title="<?= e($th['label']) ?>">
                            <img src="<?= e($th['url']) ?>" alt="<?= e($th['label']) ?>" loading="lazy">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="pd-info">
            <div class="pd-title-row">
                <h1 class="pd-title"><?= e($product['name']) ?></h1>
            </div>

            <div class="pd-price" id="pdPriceDisplay"><?= format_vnd($initialPrice) ?></div>

            <form method="post" action="<?= url('san-pham/' . $product['slug']) ?>" id="addToCartForm" class="pd-form">
                <?= csrf_field() ?>
                <input type="hidden" name="form_action" value="add_to_cart">
                <input type="hidden" name="product_id" value="<?= $pid ?>">
                <input type="hidden" name="color" id="selectedColorInput" value="<?= e($firstColor) ?>">
                <input type="hidden" name="size" id="selectedSizeInput" value="<?= e($firstSize) ?>">

                <?php if (!empty($colors)): ?>
                    <div class="swatch-group">
                        <div class="swatch-label">COLOR : <strong id="selectedColorText"><?= e(mb_strtoupper((string)$firstColor)) ?></strong></div>
                        <div class="color-swatch-list">
                            <?php $i = 0; foreach ($colors as $c): ?>
                                <button type="button"
                                        class="color-swatch <?= $i === 0 ? 'active' : '' ?>"
                                        data-color="<?= e($c['name']) ?>"
                                        data-image="<?= e($c['image']) ?>"
                                        title="<?= e($c['name']) ?>">
                                    <span class="swatch-dot" style="background-color: <?= e($c['hex']) ?>;"></span>
                                    <span class="swatch-name"><?= e($c['name']) ?></span>
                                </button>
                            <?php $i++; endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($sizes)): ?>
                    <div class="swatch-group">
                        <div class="swatch-label">SIZE : <strong id="selectedSizeText"><?= e($firstSize) ?></strong></div>
                        <div class="size-swatch-list">
                            <?php foreach ($sizes as $idx => $sz): ?>
                                <button type="button"
                                        class="size-swatch <?= $idx === 0 ? 'active' : '' ?>"
                                        data-size="<?= e($sz) ?>">
                                    <?= e($sz) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="swatch-group pd-qty-group">
                    <div class="swatch-label">SỐ LƯỢNG</div>
                    <div class="pd-qty-row">
                        <div class="qty-stepper">
                            <button type="button" class="qty-btn" data-qty-delta="-1">&minus;</button>
                            <input type="number" name="qty" id="pdQtyInput" value="1" min="1" max="<?= max(1, $initialStock) ?>">
                            <button type="button" class="qty-btn" data-qty-delta="1">+</button>
                        </div>
                        <div class="pd-stock-line" id="pdStockLine">
                            <?php if ($initialStock > 0): ?>
                                Còn <strong><?= $initialStock ?></strong> trong kho
                            <?php else: ?>
                                <span class="out-of-stock">Hết hàng biến thể này</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="pd-action-buttons">
                    <button type="submit" class="btn-add-cart-outline" id="pdAddCartBtn" <?= $initialStock <= 0 ? 'disabled' : '' ?>>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <path d="M16 10a4 4 0 0 1-8 0"></path>
                        </svg>
                        THÊM VÀO GIỎ HÀNG
                    </button>
                    <button type="button" class="btn-teal btn-buy-now" id="pdBuyNowBtn" <?= $initialStock <= 0 ? 'disabled' : '' ?>>
                        ĐẶT HÀNG NGAY
                    </button>
                </div>
            </form>

            <div class="pd-meta-block">
                <div><strong>SKU:</strong> <?= e($product['sku'] ?: 'Không áp dụng') ?></div>
                <div>
                    <strong>Danh mục:</strong>
                    <?php foreach ($productCats as $idx => $c): ?>
                        <a href="<?= url('danh-muc/' . $c['slug']) ?>"><?= e($c['name']) ?></a><?= $idx < count($productCats) - 1 ? ', ' : '' ?>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="share-row">
                <span class="share-label">CHIA SẺ:</span>
                <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode(url('san-pham/' . $product['slug'])) ?>" target="_blank" rel="noopener" class="share-circle" title="Facebook">f</a>
                <a href="https://twitter.com/intent/tweet?text=<?= urlencode($product['name']) ?>" target="_blank" rel="noopener" class="share-circle" title="X">X</a>
                <button type="button" class="share-circle" onclick="navigator.clipboard?.writeText(window.location.href);showToast('Đã sao chép liên kết sản phẩm!')" title="Sao chép link">&#128279;</button>
            </div>
        </div>
    </div>

    <script>
        window.PRODUCT_VARIANTS = <?= json_encode(array_map(function ($v) use ($product) {
            $vPrice = ((int)($v['price'] ?? 0) > 0) ? (int)$v['price'] : (int)$product['price'];
            return [
                'color'     => $v['color_name'],
                'size'      => $v['size_label'],
                'price'     => $vPrice,
                'price_fmt' => format_vnd($vPrice),
                'stock'     => (int)$v['stock'],
                'image'     => $v['image'] ? asset($v['image']) : asset($product['image']),
            ];
        }, $variants), JSON_UNESCAPED_UNICODE) ?>;
    </script>

    <div class="pd-tabs-wrap">
        <div class="pd-tabs-nav" role="tablist">
            <button type="button" class="pd-tab-btn active" data-tab="tab-desc">MÔ TẢ</button>
            <button type="button" class="pd-tab-btn" data-tab="tab-specs">THÔNG TIN BỔ SUNG</button>
            <button type="button" class="pd-tab-btn" data-tab="tab-reviews">ĐÁNH GIÁ (<?= count($reviews) ?>)</button>
        </div>

        <div class="pd-tab-panel active" id="tab-desc">
            <div class="rich-content">
                <?= $product['description'] ?>
            </div>
        </div>

        <div class="pd-tab-panel" id="tab-specs">
            <table class="specs-table">
                <tbody>
                    <?php foreach ($specs as $label => $val): ?>
                        <tr>
                            <th><?= e((string)$label) ?></th>
                            <td><?= e((string)$val) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="pd-tab-panel" id="tab-reviews">
            <div class="reviews-layout">
                <div class="reviews-list">
                    <h3>Đánh giá từ khách hàng (<?= count($reviews) ?>)</h3>
                    <?php if (empty($reviews)): ?>
                        <p class="muted">Chưa có đánh giá nào cho sản phẩm này. Hãy là người đầu tiên nhận xét!</p>
                    <?php else: ?>
                        <?php foreach ($reviews as $rev): ?>
                            <div class="review-item">
                                <div class="review-head">
                                    <strong><?= e($rev['author_name']) ?></strong>
                                    <span class="review-stars"><?= str_repeat('★', (int)$rev['rating']) . str_repeat('☆', 5 - (int)$rev['rating']) ?></span>
                                </div>
                                <div class="review-date"><?= e(format_vn_date($rev['created_at'])) ?></div>
                                <p class="review-text"><?= nl2br(e($rev['comment'])) ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="review-form-box">
                    <h3>Viết đánh giá của bạn</h3>
                    <form method="post" action="<?= url('san-pham/' . $product['slug']) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="form_action" value="add_review">
                        <?php if (!$user): ?>
                            <div class="form-group">
                                <label>Tên của bạn *</label>
                                <input type="text" name="author_name" required placeholder="Nhập họ tên">
                            </div>
                        <?php else: ?>
                            <p class="muted">Đánh giá với tài khoản: <strong><?= e($user['display_name'] ?: $user['username']) ?></strong></p>
                        <?php endif; ?>
                        <div class="form-group">
                            <label>Số sao đánh giá *</label>
                            <select name="rating" required>
                                <option value="5">★★★★★ (5/5 - Rất hài lòng)</option>
                                <option value="4">★★★★☆ (4/5 - Hài lòng)</option>
                                <option value="3">★★★☆☆ (3/5 - Bình thường)</option>
                                <option value="2">★★☆☆☆ (2/5 - Chưa tốt)</option>
                                <option value="1">★☆☆☆☆ (1/5 - Không hài lòng)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Nhận xét của bạn *</label>
                            <textarea name="comment" rows="4" required placeholder="Chia sẻ cảm nhận về chất lượng, độ êm ái, size giày..."></textarea>
                        </div>
                        <button type="submit" class="btn-teal">Gửi đánh giá</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($related)): ?>
        <section class="related-section">
            <h2 class="section-heading">Sản phẩm tương tự</h2>
            <div class="product-grid product-grid-4">
                <?php foreach ($related as $rel): ?>
                    <article class="product-card">
                        <div class="product-thumb-wrap">
                            <a href="<?= url('san-pham/' . $rel['slug']) ?>" class="product-thumb-link">
                                <img src="<?= asset($rel['image']) ?>" alt="<?= e($rel['name']) ?>" loading="lazy">
                            </a>
                        </div>
                        <div class="product-card-body">
                            <h3 class="product-title"><a href="<?= url('san-pham/' . $rel['slug']) ?>"><?= e($rel['name']) ?></a></h3>
                            <div class="product-price"><?= format_vnd((int)$rel['price']) ?></div>
                            <a href="<?= url('san-pham/' . $rel['slug']) ?>" class="btn-choose-pill">Chọn</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<div class="modal-overlay" id="imageLightbox" aria-hidden="true">
    <div class="lightbox-dialog">
        <button type="button" class="modal-close" id="lightboxClose">&times;</button>
        <img src="" alt="Phóng to sản phẩm" id="lightboxImg">
    </div>
</div>

<?php require __DIR__ . '/../layout/trust-strip.php'; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
