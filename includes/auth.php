<?php
/**
 * Quản lý phiên đăng nhập, phân quyền (2 vai trò: Quản trị viên & Khách hàng) và chống Brute Force
 * - Tài khoản Quản trị viên khi đăng nhập sẽ chuyển đến trang Quản trị trước,
 *   và vẫn có thể truy cập sử dụng giao diện cửa hàng của khách hàng.
 */

function sync_active_session_user_id(): int
{
    if (!empty($_SESSION['user_id'])) {
        return (int)$_SESSION['user_id'];
    }
    // Tương thích mượt với phiên cũ nếu đang đăng nhập từ trước
    if (!empty($_SESSION['admin_user_id'])) {
        $_SESSION['user_id'] = (int)$_SESSION['admin_user_id'];
        unset($_SESSION['admin_user_id'], $_SESSION['customer_user_id']);
        return (int)$_SESSION['user_id'];
    }
    if (!empty($_SESSION['customer_user_id'])) {
        $_SESSION['user_id'] = (int)$_SESSION['customer_user_id'];
        unset($_SESSION['admin_user_id'], $_SESSION['customer_user_id']);
        return (int)$_SESSION['user_id'];
    }
    return 0;
}

/**
 * Lấy tài khoản đang đăng nhập hiện tại (Quản trị viên hoặc Khách hàng)
 */
function current_user(PDO $pdo): ?array
{
    static $cachedId = null;
    static $cachedUser = null;
    $uid = sync_active_session_user_id();
    if ($uid <= 0) {
        $cachedId = null;
        $cachedUser = null;
        return null;
    }
    if ($cachedId === $uid && $cachedUser !== null) {
        return $cachedUser;
    }
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$uid]);
    $user = $stmt->fetch() ?: null;
    if (!$user) {
        unset($_SESSION['user_id'], $_SESSION['admin_user_id'], $_SESSION['customer_user_id']);
        $cachedId = null;
        $cachedUser = null;
        return null;
    }
    $cachedId = $uid;
    $cachedUser = $user;
    return $user;
}

/**
 * Lấy tài khoản dùng cho giao diện khách hàng (cả Khách hàng lẫn Quản trị viên đang đăng nhập)
 */
function current_customer(PDO $pdo): ?array
{
    return current_user($pdo);
}

/**
 * Lấy tài khoản Quản trị viên đang đăng nhập (chỉ trả về khi role === 'admin')
 */
function current_admin(PDO $pdo): ?array
{
    $user = current_user($pdo);
    return ($user && ($user['role'] ?? '') === 'admin') ? $user : null;
}

function is_logged_in(PDO $pdo): bool
{
    return current_user($pdo) !== null;
}

function is_admin(PDO $pdo): bool
{
    return current_admin($pdo) !== null;
}

function can_access_admin(PDO $pdo): bool
{
    return is_admin($pdo);
}

/**
 * Kiểm tra quyền theo chức năng quản trị (chỉ Quản trị viên có toàn quyền)
 */
function has_admin_permission(PDO $pdo, string $section): bool
{
    return is_admin($pdo);
}

function role_label(string $role): string
{
    return match ($role) {
        'admin'    => 'Quản trị viên',
        'customer' => 'Khách hàng',
        default    => 'Khách hàng',
    };
}

function role_badge_class(string $role): string
{
    return match ($role) {
        'admin' => 'badge-completed',
        default => 'badge-hold',
    };
}

function login_user(array $user): void
{
    unset($_SESSION['admin_user_id'], $_SESSION['customer_user_id']);
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'] ?? '/',
            $params['domain'] ?? '',
            (bool)($params['secure'] ?? false),
            (bool)($params['httponly'] ?? true)
        );
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
    session_start();
    session_regenerate_id(true);
}

function logout_customer(): void
{
    logout_user();
}

function logout_admin(): void
{
    logout_user();
}

// Kiểm tra giới hạn đăng nhập sai (Chống Brute Force)
function is_login_rate_limited(PDO $pdo): bool
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $since = date('Y-m-d H:i:s', time() - (LOGIN_LOCKOUT_MINUTES * 60));
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND attempted_at >= ?");
    $stmt->execute([$ip, $since]);
    return (int)$stmt->fetchColumn() >= MAX_LOGIN_ATTEMPTS;
}

function record_failed_login(PDO $pdo): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $stmt = $pdo->prepare("INSERT INTO login_attempts (ip_address, attempted_at) VALUES (?, ?)");
    $stmt->execute([$ip, date('Y-m-d H:i:s')]);
}

function clear_failed_logins(PDO $pdo): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ?");
    $stmt->execute([$ip]);
}
