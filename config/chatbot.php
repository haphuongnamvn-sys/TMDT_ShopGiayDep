<?php
/**
 * Cấu hình Chatbot Tư vấn sản phẩm bằng Google Gemini API
 *
 * Cách gắn API Key an toàn (không đẩy key lên GitHub):
 *   1. Mở file config/chatbot.local.php (đã được thêm vào .gitignore).
 *   2. Dán Gemini API Key của bạn vào hằng số GEMINI_API_KEY.
 *   Hoặc đặt biến môi trường hệ thống GEMINI_API_KEY.
 */

$localChatbotConfig = __DIR__ . '/chatbot.local.php';
if (is_file($localChatbotConfig)) {
    require_once $localChatbotConfig;
}

if (!defined('GEMINI_API_KEY')) {
    $envKey = getenv('GEMINI_API_KEY');
    define('GEMINI_API_KEY', is_string($envKey) ? trim($envKey) : '');
}

// Model Gemini mặc định (Gemini 3.1 Flash-Lite: nhanh, ổn định, ít gặp lỗi quá tải 503)
if (!defined('GEMINI_MODEL')) {
    define('GEMINI_MODEL', 'gemini-3.1-flash-lite');
}

// Danh sách model dự phòng theo thứ tự ưu tiên (khi model chính gặp 404/429/503)
if (!defined('GEMINI_FALLBACK_MODELS')) {
    define('GEMINI_FALLBACK_MODELS', [
        'gemini-3.1-flash-lite-preview',
        'gemini-2.5-flash-lite',
        'gemini-2.5-flash',
        'gemini-flash-latest',
    ]);
}

// Thời gian chờ tối đa cho mỗi lần gọi model (giây) để failover nhanh khi gặp quá tải
if (!defined('GEMINI_TIMEOUT')) {
    define('GEMINI_TIMEOUT', 15);
}

// Số tin nhắn lịch sử tối đa gửi kèm ngữ cảnh hội thoại
if (!defined('CHATBOT_MAX_HISTORY')) {
    define('CHATBOT_MAX_HISTORY', 10);
}
