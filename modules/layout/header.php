<?php
/**
 * Header giao diện khách hàng (100% giao diện trắng tinh gọn - không thanh WordPress)
 */
$catTree = get_category_tree($pdo);
$headerUser = current_customer($pdo);
$cartBadge = $headerUser ? cart_count() : 0;
$currentRoute = $routePath ?? '/';
$flashes = flash_get_all();
$pageTitle = $pageTitle ?? SITE_NAME . ' – ' . SITE_SLOGAN;
$pageDesc  = $pageDesc ?? 'Website bán giày dép chính hãng Giày - dép Mapu. Bộ sưu tập giày thể thao, giày tây, dép, sandal và phụ kiện.';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDesc) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&display=swap" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="<?= asset('assets/images/logo-mark.svg') ?>?v=1">
    <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>?v=26">
    <link rel="stylesheet" href="<?= asset('assets/css/chatbot.css') ?>?v=5">
    <script>window.MAPU_BASE = <?= json_encode(BASE_URL) ?>; window.MAPU_CSRF = <?= json_encode(csrf_token()) ?>;</script>
</head>
<body>

<header class="site-header" id="siteHeader">
    <div class="header-container header-inner">
        <!-- Khối 1: Thương hiệu Giày - dép Mapu -->
        <a href="<?= url('') ?>" class="site-logo" aria-label="<?= e(SITE_NAME) ?>">
            <span class="brand-emblem" aria-hidden="true">
                <img src="<?= asset('assets/images/logo-mark.svg') ?>?v=1" alt="" width="36" height="36">
            </span>
            <span class="brand-wordmark">
                <span class="brand-name">MAPU<i class="brand-dot"></i></span>
                <span class="brand-sub">GIÀY &middot; DÉP</span>
            </span>
        </a>

        <!-- Khối 2: Menu điều hướng căn giữa -->
        <nav class="main-nav" id="mainNav" aria-label="Điều hướng chính">
            <ul class="nav-list">
                <li><a href="<?= url('') ?>" class="<?= $currentRoute === '/' ? 'active' : '' ?>">Trang chủ</a></li>

                <?php foreach ($catTree as $parent): ?>
                    <?php if ($parent['slug'] === 'bo-suu-tap') continue; ?>
                    <li class="has-dropdown">
                        <a href="<?= url('danh-muc/' . $parent['slug']) ?>" class="<?= $currentRoute === '/danh-muc/' . $parent['slug'] ? 'active' : '' ?>">
                            <?= e($parent['name']) ?>
                            <?php if (!empty($parent['children'])): ?>
                                <svg class="chevron-icon" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 12 15 18 9"></polyline></svg>
                            <?php endif; ?>
                        </a>
                        <?php if (!empty($parent['children'])): ?>
                            <ul class="dropdown-menu">
                                <?php foreach ($parent['children'] as $child): ?>
                                    <li><a href="<?= url('danh-muc/' . $child['slug']) ?>"><?= e($child['name']) ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>

                <li><a href="<?= url('tin-tuc') ?>" class="<?= str_starts_with($currentRoute, '/tin-tuc') ? 'active' : '' ?>">Tin tức</a></li>
                <li><a href="<?= url('lien-he') ?>" class="<?= $currentRoute === '/lien-he' ? 'active' : '' ?>">Liên hệ</a></li>
            </ul>
        </nav>

        <!-- Khối 3: Thanh tìm kiếm, Giỏ hàng, Tài khoản (icon) -->
        <div class="header-actions">
            <form action="<?= url('san-pham') ?>" method="get" class="header-search-form" role="search">
                <input type="text" name="q" placeholder="Tìm sản phẩm..." value="<?= e($_GET['q'] ?? '') ?>" autocomplete="off" aria-label="Tìm kiếm sản phẩm">
                <button type="submit" class="header-search-submit" aria-label="Tìm kiếm">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </button>
            </form>

            <button type="button" class="search-toggle-btn" id="searchToggleBtn" aria-label="Tìm kiếm">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
            </button>

            <a href="<?= url('gio-hang') ?>" class="cart-link" title="Giỏ hàng" aria-label="Giỏ hàng">
                <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <path d="M16 10a4 4 0 0 1-8 0"></path>
                </svg>
                <span class="cart-badge" id="headerCartCount"><?= $cartBadge ?></span>
            </a>

            <div class="header-account has-dropdown" id="headerAccount">
                <a href="<?= url('tai-khoan') ?>" class="account-icon-btn <?= str_starts_with($currentRoute, '/tai-khoan') ? 'active' : '' ?> <?= $headerUser ? 'is-logged-in' : '' ?>" title="<?= $headerUser ? e($headerUser['display_name'] ?: $headerUser['username']) : 'Tài khoản' ?>" aria-label="Tài khoản">
                    <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    <?php if ($headerUser): ?>
                        <span class="account-status-dot" aria-hidden="true"></span>
                    <?php endif; ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-right account-dropdown">
                    <?php if ($headerUser): ?>
                        <li class="account-dropdown-head">
                            <strong><?= e($headerUser['display_name'] ?: $headerUser['username']) ?></strong>
                            <span><?= e(role_label($headerUser['role'])) ?></span>
                        </li>
                        <?php if (($headerUser['role'] ?? '') === 'admin'): ?>
                            <li><a href="<?= url('quan-tri') ?>" style="color:var(--teal);font-weight:700;">Trang quản trị</a></li>
                            <li class="dropdown-divider"></li>
                        <?php endif; ?>
                        <li><a href="<?= url('tai-khoan/thong-tin') ?>">Hồ sơ tài khoản</a></li>
                        <li><a href="<?= url('tai-khoan/don-hang') ?>">Đơn hàng của tôi</a></li>
                        <li><a href="<?= url('tai-khoan/dia-chi') ?>">Địa chỉ giao hàng</a></li>
                        <li><a href="<?= url('tai-khoan/doi-mat-khau') ?>">Đổi mật khẩu</a></li>
                        <li class="dropdown-divider"></li>
                        <li><a href="<?= url('tai-khoan/dang-xuat') ?>" class="dropdown-logout">Đăng xuất</a></li>
                    <?php else: ?>
                        <li><a href="<?= url('dang-nhap') ?>">Đăng nhập</a></li>
                        <li><a href="<?= url('dang-ky') ?>">Đăng ký</a></li>
                    <?php endif; ?>
                </ul>
            </div>

            <button class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Mở menu">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>

    <!-- Thanh tìm kiếm sổ xuống (cho màn hình nhỏ) -->
    <div class="header-search-bar" id="headerSearchBar">
        <div class="header-container">
            <form action="<?= url('san-pham') ?>" method="get" class="search-form-inline">
                <input type="text" name="q" placeholder="Tìm kiếm giày thể thao, giày tây, dép, sandal, phụ kiện..." value="<?= e($_GET['q'] ?? '') ?>" autocomplete="off">
                <button type="submit" class="btn-teal">Tìm kiếm</button>
                <button type="button" class="search-close-btn" id="searchCloseBtn" aria-label="Đóng">&times;</button>
            </form>
        </div>
    </div>
</header>

<?php if (!empty($flashes)): ?>
    <div class="container flash-container">
        <?php foreach ($flashes as $fl): ?>
            <div class="alert alert-<?= e($fl['type']) ?>">
                <span><?= e($fl['message']) ?></span>
                <button type="button" class="alert-close" onclick="this.parentElement.remove()">&times;</button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<main class="site-main">
