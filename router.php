<?php
/**
 * Router cho PHP built-in server:
 *   php -S localhost:8000 router.php
 */
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$file = __DIR__ . $uri;

// Chặn truy cập file nhạy cảm
if (preg_match('/\.(sqlite|sql|log|ini|env)$/i', $uri)) {
    http_response_code(403);
    exit('403 Forbidden');
}

if ($uri !== '/' && is_file($file)) {
    return false;
}

$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/index.php';
