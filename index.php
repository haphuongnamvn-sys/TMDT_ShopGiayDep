<?php
/**
 * Front Controller - Website Bán Giày - Dép Mapu (Thuần PHP, cấu trúc Module)
 * - Giao diện khách hàng: modules/<tên-mục>/
 * - Giao diện quản trị:   admin/modules/<tên-mục>/
 */

if (!headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression')) {
    @ob_start('ob_gzhandler');
} else {
    ob_start();
}

session_set_cookie_params([
    'lifetime' => 86400 * 7,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/sepay.php';

$pdo = Database::getConnection();

// Phân tích đường dẫn (Route)
$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$routePath = $requestUri;
if (BASE_URL !== '' && str_starts_with($routePath, BASE_URL)) {
    $routePath = substr($routePath, strlen(BASE_URL));
}
$routePath = '/' . trim($routePath, '/');
if ($routePath === '/index.php') {
    $routePath = '/';
}

// Webhook IPN SePay công khai (KHÔNG yêu cầu đăng nhập, KHÔNG kiểm tra CSRF)
if ($routePath === '/api/sepay-ipn') {
    require __DIR__ . '/api/sepay-ipn.php';
    exit;
}

// Đồng bộ giỏ hàng từ CSDL (user_carts) nếu người dùng đang đăng nhập
cart_sync_session($pdo);

// =====================================================================
// BẢO MẬT: ẨN ĐƯỜNG DẪN QUẢN TRỊ MẶC ĐỊNH (/wp-admin, /wp-login.php, /admin)
// =====================================================================
if (in_array($routePath, ['/wp-admin', '/wp-login.php', '/admin'], true)) {
    if ($routePath === '/admin' && can_access_admin($pdo)) {
        redirect('quan-tri');
    }
    http_response_code(404);
    $pageTitle = '404 - Không tìm thấy trang | ' . SITE_NAME;
    require __DIR__ . '/modules/thong-tin/404.php';
    exit;
}

if ($routePath === '/' . ADMIN_LOGIN_SLUG) {
    if (is_admin($pdo)) {
        redirect('quan-tri');
    }
    redirect('dang-nhap');
}

// =====================================================================
// KHU VỰC QUẢN TRỊ (/quan-tri...)
// =====================================================================
if ($routePath === '/quan-tri/dang-xuat') {
    logout_admin();
    flash_set('success', 'Bạn đã đăng xuất thành công.');
    redirect('dang-nhap');
}

if ($routePath === '/quan-tri' || str_starts_with($routePath, '/quan-tri/')) {
    if (!is_admin($pdo)) {
        if (is_logged_in($pdo)) {
            flash_set('error', 'Tài khoản Khách hàng không có quyền truy cập khu vực Quản trị.');
            redirect('tai-khoan');
        }
        flash_set('error', 'Vui lòng đăng nhập bằng tài khoản Quản trị viên để truy cập khu vực Quản trị.');
        redirect('dang-nhap');
    }
    $adminSub = trim(substr($routePath, strlen('/quan-tri')), '/');
    require __DIR__ . '/admin/index.php';
    exit;
}

// =====================================================================
// API JSON (AJAX Giỏ hàng, Quick View, Mã giảm giá, Trạng thái thanh toán, Chatbot AI)
// =====================================================================
if ($routePath === '/api/chatbot') {
    require __DIR__ . '/api/chatbot.php';
    exit;
}

if ($routePath === '/api/payment-status') {
    require __DIR__ . '/api/payment-status.php';
    exit;
}

if ($routePath === '/api/cart' || $routePath === '/api/quick-view') {
    require __DIR__ . '/api/handlers.php';
    exit;
}

// =====================================================================
// CÁC MODULE GIAO DIỆN KHÁCH HÀNG (modules/<tên-mục>/)
// =====================================================================

// 1. Trang chủ
if ($routePath === '/') {
    require __DIR__ . '/modules/trang-chu/index.php';
    exit;
}

// 2. Sản phẩm & Danh mục
if ($routePath === '/san-pham') {
    $categorySlug = $_GET['danh-muc'] ?? '';
    require __DIR__ . '/modules/san-pham/list.php';
    exit;
}

if (preg_match('#^/danh-muc/([a-z0-9\-]+)$#', $routePath, $m)) {
    $categorySlug = $m[1];
    require __DIR__ . '/modules/san-pham/list.php';
    exit;
}

if (preg_match('#^/san-pham/([a-z0-9\-]+)$#', $routePath, $m)) {
    $productSlug = $m[1];
    require __DIR__ . '/modules/san-pham/detail.php';
    exit;
}

// 3. Giỏ hàng, Thanh toán & Đặt hàng thành công
if ($routePath === '/gio-hang') {
    require __DIR__ . '/modules/gio-hang/index.php';
    exit;
}

if ($routePath === '/thanh-toan') {
    require __DIR__ . '/modules/gio-hang/checkout.php';
    exit;
}

if ($routePath === '/thanh-toan/sepay') {
    require __DIR__ . '/modules/gio-hang/sepay-redirect.php';
    exit;
}

if ($routePath === '/dat-hang-thanh-cong') {
    require __DIR__ . '/modules/gio-hang/success.php';
    exit;
}

// 4. Tin tức & Chi tiết bài viết
if ($routePath === '/tin-tuc') {
    require __DIR__ . '/modules/tin-tuc/list.php';
    exit;
}

if (preg_match('#^/tin-tuc/([a-z0-9\-]+)$#', $routePath, $m)) {
    $postSlug = $m[1];
    require __DIR__ . '/modules/tin-tuc/detail.php';
    exit;
}

// 5. Đăng nhập, Đăng ký & Tài khoản
if ($routePath === '/dang-nhap') {
    $accountTab = 'dang-nhap';
    require __DIR__ . '/modules/tai-khoan/index.php';
    exit;
}

if ($routePath === '/dang-ky') {
    $accountTab = 'dang-ky';
    require __DIR__ . '/modules/tai-khoan/index.php';
    exit;
}

if ($routePath === '/tai-khoan' || str_starts_with($routePath, '/tai-khoan/')) {
    $accountTab = trim(substr($routePath, strlen('/tai-khoan')), '/');
    require __DIR__ . '/modules/tai-khoan/index.php';
    exit;
}

// 6. Liên hệ
if ($routePath === '/lien-he') {
    require __DIR__ . '/modules/lien-he/index.php';
    exit;
}

// 7. Các trang thông tin / chính sách từ Footer
if (preg_match('#^/thong-tin/([a-z0-9\-]+)$#', $routePath, $m)) {
    $infoSlug = $m[1];
    require __DIR__ . '/modules/thong-tin/page.php';
    exit;
}

// 8. Trang 404 mặc định
http_response_code(404);
$pageTitle = '404 - Không tìm thấy trang | ' . SITE_NAME;
require __DIR__ . '/modules/thong-tin/404.php';
