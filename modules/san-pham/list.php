<?php
/**
 * Module Sản phẩm: Danh sách & Bộ lọc (Danh mục, Khoảng giá, Màu sắc, Sắp xếp, Phân trang AJAX)
 */
$q = trim((string)($_GET['q'] ?? ''));
$minPrice = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? max(0, (int)$_GET['min_price']) : null;
$maxPrice = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? max(0, (int)$_GET['max_price']) : null;
$selectedColors = isset($_GET['colors']) ? (array)$_GET['colors'] : [];
$selectedCats   = isset($_GET['cats']) ? (array)$_GET['cats'] : [];
$sort           = (string)($_GET['sort'] ?? 'default');
$page           = max(1, (int)($_GET['page'] ?? 1));

$activeCategory = null;
$activeParentCategory = null;
if (!empty($categorySlug)) {
    $cStmt = $pdo->prepare("SELECT * FROM categories WHERE slug = ?");
    $cStmt->execute([$categorySlug]);
    $activeCategory = $cStmt->fetch() ?: null;
    if ($activeCategory) {
        if (!empty($activeCategory['parent_id'])) {
            $pCatStmt = $pdo->prepare("SELECT * FROM categories WHERE id = ? LIMIT 1");
            $pCatStmt->execute([(int)$activeCategory['parent_id']]);
            $activeParentCategory = $pCatStmt->fetch() ?: null;
        }
        if (empty($selectedCats)) {
            $selectedCats = [$activeCategory['slug']];
        }
    }
}

$parentCats = $pdo->query("
    SELECT c.*,
        (
            SELECT COUNT(DISTINCT pc.product_id)
            FROM product_categories pc
            JOIN products pr ON pr.id = pc.product_id AND pr.status = 'published' AND pr.stock > 0
            WHERE pc.category_id = c.id
               OR pc.category_id IN (SELECT ch.id FROM categories ch WHERE ch.parent_id = c.id)
        ) AS prod_count
    FROM categories c
    WHERE c.parent_id IS NULL AND c.slug != 'bo-suu-tap'
    ORDER BY c.sort_order ASC, c.id ASC
")->fetchAll();

$filterColors = $pdo->query("SELECT name, hex_code AS hex FROM colors ORDER BY id ASC LIMIT 12")->fetchAll();
if (empty($filterColors)) {
    $filterColors = [
        ['name' => 'Trắng',       'hex' => '#FFFFFF'],
        ['name' => 'Đen',         'hex' => '#111111'],
        ['name' => 'Xanh dương',  'hex' => '#2563EB'],
        ['name' => 'Xám',         'hex' => '#6B7280'],
        ['name' => 'Nâu',         'hex' => '#8B6248'],
        ['name' => 'Nâu đậm',     'hex' => '#4A2C1D'],
        ['name' => 'Xanh lá cây', 'hex' => '#16A34A'],
        ['name' => 'Xanh lá đậm', 'hex' => '#14535E'],
    ];
}

$hasActiveFilters = ($minPrice !== null && $minPrice > 0)
    || ($maxPrice !== null)
    || !empty($selectedColors)
    || !empty($selectedCats)
    || $q !== '';

$rangeRow = $pdo->query("SELECT MIN(price) AS min_p, MAX(price) AS max_p FROM products WHERE status = 'published' AND stock > 0")->fetch();
$globalMin = (int)(floor(((int)($rangeRow['min_p'] ?? 0)) / 10000) * 10000);
$globalMax = (int)(ceil(((int)($rangeRow['max_p'] ?? 2500000)) / 10000) * 10000);
if ($globalMax <= $globalMin) {
    $globalMax = $globalMin + 100000;
}
$curMin = $minPrice ?? $globalMin;
$curMax = $maxPrice ?? $globalMax;

$where = ["p.status = 'published'", "p.stock > 0"];
$params = [];

if ($q !== '') {
    $where[] = "(p.name LIKE ? OR p.short_desc LIKE ? OR p.sku LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($minPrice !== null) {
    $where[] = "p.price >= ?";
    $params[] = $minPrice;
}
if ($maxPrice !== null) {
    $where[] = "p.price <= ?";
    $params[] = $maxPrice;
}

if (!empty($selectedCats)) {
    $catPlaceholders = implode(',', array_fill(0, count($selectedCats), '?'));
    $cIdStmt = $pdo->prepare("SELECT id FROM categories WHERE slug IN ($catPlaceholders)");
    $cIdStmt->execute($selectedCats);
    $matchedCatIds = array_map('intval', $cIdStmt->fetchAll(PDO::FETCH_COLUMN));

    if (!empty($matchedCatIds)) {
        $pIn = implode(',', array_fill(0, count($matchedCatIds), '?'));
        $childIdsStmt = $pdo->prepare("SELECT id FROM categories WHERE parent_id IN ($pIn)");
        $childIdsStmt->execute($matchedCatIds);
        $childIds = array_map('intval', $childIdsStmt->fetchAll(PDO::FETCH_COLUMN));
        $allTargetIds = array_values(array_unique(array_merge($matchedCatIds, $childIds)));

        $tIn = implode(',', array_fill(0, count($allTargetIds), '?'));
        $where[] = "EXISTS (SELECT 1 FROM product_categories pc WHERE pc.product_id = p.id AND pc.category_id IN ($tIn))";
        foreach ($allTargetIds as $cid) {
            $params[] = $cid;
        }
    }
}

if (!empty($selectedColors)) {
    $colIn = implode(',', array_fill(0, count($selectedColors), '?'));
    $where[] = "EXISTS (SELECT 1 FROM product_variants pv JOIN colors c ON c.id = pv.color_id WHERE pv.product_id = p.id AND c.name IN ($colIn))";
    foreach ($selectedColors as $col) {
        $params[] = $col;
    }
}

$whereSql = implode(' AND ', $where);

$orderSql = match ($sort) {
    'price_asc'  => 'p.price ASC, p.id DESC',
    'price_desc' => 'p.price DESC, p.id DESC',
    'newest'     => 'p.id DESC',
    'name_asc'   => 'p.name ASC',
    default      => 'p.is_featured DESC, p.id ASC',
};

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $whereSql");
$countStmt->execute($params);
$totalProducts = (int)$countStmt->fetchColumn();

$perPage = 12;
$totalPages = max(1, (int)ceil($totalProducts / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = "SELECT p.* FROM products p WHERE $whereSql ORDER BY $orderSql LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
attach_product_categories($pdo, $products);

function build_filter_url(array $overrides = []): string
{
    $base = parse_url($_SERVER['REQUEST_URI'] ?? '/san-pham', PHP_URL_PATH);
    $q = $_GET;
    foreach ($overrides as $k => $v) {
        if ($v === null) {
            unset($q[$k]);
        } else {
            $q[$k] = $v;
        }
    }
    $qs = http_build_query($q);
    return $base . ($qs ? '?' . $qs : '');
}

$isAjaxRequest = (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest');

$renderShopContent = function () use (
    $sort, $totalProducts, $products, $totalPages, $page
) {
    ?>
            <div class="shop-toolbar">
                <div class="toolbar-left">
                    <span class="result-count"><strong><?= $totalProducts ?></strong> sản phẩm</span>
                    <span class="shop-loading-spinner" id="shopLoadingSpinner" aria-hidden="true"></span>
                </div>

                <div class="toolbar-right">
                    <label for="shopSortSelect" class="sort-label">Sắp xếp:</label>
                    <select class="sort-select" id="shopSortSelect" aria-label="Sắp xếp sản phẩm">
                        <option value="<?= e(build_filter_url(['sort' => 'default', 'page' => 1])) ?>" data-sort="default" <?= $sort === 'default' ? 'selected' : '' ?>>Mặc định</option>
                        <option value="<?= e(build_filter_url(['sort' => 'newest', 'page' => 1])) ?>" data-sort="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                        <option value="<?= e(build_filter_url(['sort' => 'price_asc', 'page' => 1])) ?>" data-sort="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá: Thấp đến cao</option>
                        <option value="<?= e(build_filter_url(['sort' => 'price_desc', 'page' => 1])) ?>" data-sort="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá: Cao đến thấp</option>
                        <option value="<?= e(build_filter_url(['sort' => 'name_asc', 'page' => 1])) ?>" data-sort="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Tên: A - Z</option>
                    </select>
                </div>
            </div>

            <?php if (empty($products)): ?>
                <div class="empty-state">
                    <h3>Không tìm thấy sản phẩm phù hợp</h3>
                    <p>Hãy thử điều chỉnh khoảng giá, màu sắc hoặc danh mục khác.</p>
                    <a href="<?= url('san-pham') ?>" class="btn-teal js-shop-reset">Xem tất cả sản phẩm</a>
                </div>
            <?php else: ?>
                <div class="product-grid">
                    <?php foreach ($products as $prod): ?>
                        <?php
                            $catLabels = array_map(fn($c) => $c['name'], $prod['categories']);
                        ?>
                        <article class="product-card">
                            <div class="product-thumb-wrap">
                                <a href="<?= url('san-pham/' . $prod['slug']) ?>" class="product-thumb-link">
                                    <img src="<?= asset($prod['image']) ?>" alt="<?= e($prod['name']) ?>" loading="lazy">
                                </a>
                                <button type="button" class="quick-view-bar" data-quick-view="<?= (int)$prod['id'] ?>">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                    QUICK VIEW
                                </button>
                            </div>
                            <div class="product-card-body">
                                <div class="product-cat-text"><?= e(implode(', ', $catLabels)) ?></div>
                                <h3 class="product-title">
                                    <a href="<?= url('san-pham/' . $prod['slug']) ?>"><?= e($prod['name']) ?></a>
                                </h3>
                                <div class="product-price"><?= format_vnd((int)$prod['price']) ?></div>
                                <a href="<?= url('san-pham/' . $prod['slug']) ?>" class="btn-choose-pill">Chọn</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav class="pagination" aria-label="Phân trang">
                        <?php if ($page > 1): ?>
                            <a href="<?= e(build_filter_url(['page' => $page - 1])) ?>" class="page-btn js-shop-ajax-link js-shop-page">&lsaquo;</a>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="<?= e(build_filter_url(['page' => $i])) ?>" class="page-btn js-shop-ajax-link js-shop-page <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="<?= e(build_filter_url(['page' => $page + 1])) ?>" class="page-btn js-shop-ajax-link js-shop-page">&rsaquo;</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
    <?php
};

if ($isAjaxRequest) {
    ob_start();
    $renderShopContent();
    $html = ob_get_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok'               => true,
        'html'             => $html,
        'total'            => $totalProducts,
        'hasActiveFilters' => $hasActiveFilters,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$pageTitle = ($activeCategory ? $activeCategory['name'] : ($q ? 'Tìm kiếm: ' . $q : 'Sản phẩm')) . ' | ' . SITE_NAME;
require __DIR__ . '/../layout/header.php';
?>

<div class="container shop-page">
    <nav class="breadcrumb">
        <a href="<?= url('') ?>">Trang chủ</a>
        <span>/</span>
        <a href="<?= url('san-pham') ?>">Sản phẩm</a>
        <?php if ($activeCategory): ?>
            <?php if ($activeParentCategory): ?>
                <span>/</span>
                <a href="<?= url('danh-muc/' . $activeParentCategory['slug']) ?>"><?= e($activeParentCategory['name']) ?></a>
            <?php endif; ?>
            <span>/</span>
            <strong><?= e($activeCategory['name']) ?></strong>
        <?php elseif ($q !== ''): ?>
            <span>/</span>
            <strong>Tìm kiếm: "<?= e($q) ?>"</strong>
        <?php endif; ?>
    </nav>

    <div class="shop-layout">
        <aside class="shop-sidebar">
            <form method="get" action="<?= url('san-pham') ?>" id="shopFilterForm" novalidate>
                <?php if ($q !== ''): ?>
                    <input type="hidden" name="q" value="<?= e($q) ?>">
                <?php endif; ?>
                <input type="hidden" name="sort" value="<?= e($sort) ?>">

                <div class="filter-head">
                    <div class="filter-head-title">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="4" y1="21" x2="4" y2="14"></line><line x1="4" y1="10" x2="4" y2="3"></line>
                            <line x1="12" y1="21" x2="12" y2="12"></line><line x1="12" y1="8" x2="12" y2="3"></line>
                            <line x1="20" y1="21" x2="20" y2="16"></line><line x1="20" y1="12" x2="20" y2="3"></line>
                            <line x1="1" y1="14" x2="7" y2="14"></line><line x1="9" y1="8" x2="15" y2="8"></line><line x1="17" y1="16" x2="23" y2="16"></line>
                        </svg>
                        <h3 class="filter-title">Bộ lọc sản phẩm</h3>
                    </div>
                    <a href="<?= url('san-pham') ?>" class="filter-clear-link js-shop-reset" id="filterClearLink" style="<?= $hasActiveFilters ? '' : 'display:none;' ?>">Đặt lại</a>
                </div>

                <div class="filter-block">
                    <h4 class="filter-subtitle">Danh mục</h4>
                    <div class="filter-cat-list">
                        <?php foreach ($parentCats as $cat): ?>
                            <?php
                                $isCatChecked = in_array($cat['slug'], $selectedCats, true)
                                    || ($activeCategory && (int)$activeCategory['parent_id'] === (int)$cat['id'] && empty($_GET['cats']));
                            ?>
                            <label class="filter-cat-item <?= $isCatChecked ? 'is-active' : '' ?>">
                                <input type="checkbox" name="cats[]" value="<?= e($cat['slug']) ?>" <?= $isCatChecked ? 'checked' : '' ?>>
                                <span class="filter-cat-check" aria-hidden="true"></span>
                                <span class="filter-cat-name"><?= e($cat['name']) ?></span>
                                <span class="filter-cat-count"><?= (int)$cat['prod_count'] ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="filter-block">
                    <div class="filter-sub-row">
                        <h4 class="filter-subtitle">Khoảng giá</h4>
                        <span class="price-range-summary" id="priceRangeSummary">
                            <?= number_format($curMin, 0, ',', '.') ?>₫ – <?= number_format($curMax, 0, ',', '.') ?>₫
                        </span>
                    </div>
                    <div class="price-slider-wrap">
                        <div class="range-sliders" data-min="<?= $globalMin ?>" data-max="<?= $globalMax ?>">
                            <div class="range-track-bg"></div>
                            <div class="range-track-fill" id="rangeTrackFill"></div>
                            <input type="range" id="rangeMin" min="<?= $globalMin ?>" max="<?= $globalMax ?>" step="10000" value="<?= $curMin ?>" aria-label="Kéo chọn giá tối thiểu">
                            <input type="range" id="rangeMax" min="<?= $globalMin ?>" max="<?= $globalMax ?>" step="10000" value="<?= $curMax ?>" aria-label="Kéo chọn giá tối đa">
                        </div>
                        <div class="price-inputs-row">
                            <div class="price-field">
                                <span class="price-field-label">Từ</span>
                                <input type="number" name="min_price" id="inputMinPrice" value="<?= $curMin ?>" min="0" step="1" aria-label="Giá thấp nhất">
                                <span class="price-field-unit">₫</span>
                            </div>
                            <div class="price-field">
                                <span class="price-field-label">Đến</span>
                                <input type="number" name="max_price" id="inputMaxPrice" value="<?= $curMax ?>" min="0" step="1" aria-label="Giá cao nhất">
                                <span class="price-field-unit">₫</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="filter-block filter-block-last">
                    <h4 class="filter-subtitle">Màu sắc</h4>
                    <div class="filter-color-grid">
                        <?php foreach ($filterColors as $col): ?>
                            <?php $isColChecked = in_array($col['name'], $selectedColors, true); ?>
                            <label class="color-chip <?= $isColChecked ? 'is-active' : '' ?>">
                                <input type="checkbox" name="colors[]" value="<?= e($col['name']) ?>" <?= $isColChecked ? 'checked' : '' ?>>
                                <span class="color-chip-dot <?= $col['hex'] === '#FFFFFF' ? 'is-white' : '' ?>" style="background: <?= e($col['hex']) ?>;"></span>
                                <span class="color-chip-label"><?= e($col['name']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn-teal btn-full filter-apply-btn">Áp dụng bộ lọc</button>
                </div>
            </form>
        </aside>

        <div class="shop-content" id="shopContentWrap">
            <?php $renderShopContent(); ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layout/trust-strip.php'; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
