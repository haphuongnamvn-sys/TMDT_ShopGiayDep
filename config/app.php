<?php
/**
 * Cấu hình ứng dụng Giày - dép Mapu (Thuần PHP)
 */

define('SITE_NAME', 'Giày - dép Mapu');
define('SITE_SLOGAN', 'Nâng niu bàn chân Việt');
define('SITE_ADDRESS', '80/50 Xuân Phương, Nam Từ Liêm, Hà Nội');
define('SITE_PHONE', '0338 715 287');
define('SITE_EMAIL', 'contact@mapu.vn');
define('SITE_CONTACT_EMAIL', 'hotro@mapu.vn');
define('SITE_HOURS', 'Thứ 2 – Chủ nhật: 08:00 – 22:00');

// Đường dẫn đăng nhập quản trị ẩn (tương đương WPS Hide Login trong báo cáo Chương 4.2)
// Truy cập /wp-admin hoặc /admin khi chưa đăng nhập sẽ trả về 404.
// Chỉ truy cập được trang đăng nhập quản trị qua: BASE_URL/haui
define('ADMIN_LOGIN_SLUG', 'haui');

// Chống Brute Force: tối đa số lần đăng nhập sai trong 15 phút
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 15);

// Tự động tính BASE_URL (hỗ trợ chạy ở thư mục gốc lẫn thư mục con như localhost/mapu-shop)
if (!defined('BASE_URL')) {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $baseDir = rtrim(dirname($scriptName), '/');
    if ($baseDir === '/' || $baseDir === '.') {
        $baseDir = '';
    }
    define('BASE_URL', $baseDir);
}

// Múi giờ Việt Nam
date_default_timezone_set('Asia/Ho_Chi_Minh');
