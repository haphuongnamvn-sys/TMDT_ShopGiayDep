<?php
/**
 * Các hàm tiện ích dùng chung cho toàn bộ website Giày - dép Mapu
 */

function e(?string $str): string
{
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return BASE_URL . '/' . $path;
}

function asset(string $path): string
{
    return url(ltrim($path, '/'));
}

function format_vnd(int|float $amount): string
{
    return number_format((float)$amount, 0, ',', '.') . ' ₫';
}

function format_vn_date(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    if (!$ts) {
        return $datetime;
    }
    return date('d/m/Y', $ts);
}

function format_vn_time(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    if (!$ts) {
        return '';
    }
    return date('H:i:s', $ts);
}

function format_vn_datetime(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    if (!$ts) {
        return $datetime;
    }
    return date('H:i:s d/m/Y', $ts);
}

function slugify(string $text): string
{
    $map = [
        'á'=>'a','à'=>'a','ả'=>'a','ã'=>'a','ạ'=>'a','ă'=>'a','ắ'=>'a','ằ'=>'a','ẳ'=>'a','ẵ'=>'a','ặ'=>'a','â'=>'a','ấ'=>'a','ầ'=>'a','ẩ'=>'a','ẫ'=>'a','ậ'=>'a',
        'Á'=>'a','À'=>'a','Ả'=>'a','Ã'=>'a','Ạ'=>'a','Ă'=>'a','Ắ'=>'a','Ằ'=>'a','Ẳ'=>'a','Ẵ'=>'a','Ặ'=>'a','Â'=>'a','Ấ'=>'a','Ầ'=>'a','Ẩ'=>'a','Ẫ'=>'a','Ậ'=>'a',
        'đ'=>'d','Đ'=>'d',
        'é'=>'e','è'=>'e','ẻ'=>'e','ẽ'=>'e','ẹ'=>'e','ê'=>'e','ế'=>'e','ề'=>'e','ể'=>'e','ễ'=>'e','ệ'=>'e',
        'É'=>'e','È'=>'e','Ẻ'=>'e','Ẽ'=>'e','Ẹ'=>'e','Ê'=>'e','Ế'=>'e','Ề'=>'e','Ể'=>'e','Ễ'=>'e','Ệ'=>'e',
        'í'=>'i','ì'=>'i','ỉ'=>'i','ĩ'=>'i','ị'=>'i','Í'=>'i','Ì'=>'i','Ỉ'=>'i','Ĩ'=>'i','Ị'=>'i',
        'ó'=>'o','ò'=>'o','ỏ'=>'o','õ'=>'o','ọ'=>'o','ô'=>'o','ố'=>'o','ồ'=>'o','ổ'=>'o','ỗ'=>'o','ộ'=>'o','ơ'=>'o','ớ'=>'o','ờ'=>'o','ở'=>'o','ỡ'=>'o','ợ'=>'o',
        'Ó'=>'o','Ò'=>'o','Ỏ'=>'o','Õ'=>'o','Ọ'=>'o','Ô'=>'o','Ố'=>'o','Ồ'=>'o','Ổ'=>'o','Ỗ'=>'o','Ộ'=>'o','Ơ'=>'o','Ớ'=>'o','Ờ'=>'o','Ở'=>'o','Ỡ'=>'o','Ợ'=>'o',
        'ú'=>'u','ù'=>'u','ủ'=>'u','ũ'=>'u','ụ'=>'u','ư'=>'u','ứ'=>'u','ừ'=>'u','ử'=>'u','ữ'=>'u','ự'=>'u',
        'Ú'=>'u','Ù'=>'u','Ủ'=>'u','Ũ'=>'u','Ụ'=>'u','Ư'=>'u','Ứ'=>'u','Ừ'=>'u','Ử'=>'u','Ữ'=>'u','Ự'=>'u',
        'ý'=>'y','ỳ'=>'y','ỷ'=>'y','ỹ'=>'y','ỵ'=>'y','Ý'=>'y','Ỳ'=>'y','Ỷ'=>'y','Ỹ'=>'y','Ỵ'=>'y',
    ];
    $text = strtr($text, $map);
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim((string)$text, '-') ?: 'item-' . time();
}

function redirect(string $path): void
{
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . url($path));
    }
    exit;
}

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_get_all(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

// CSRF Protection
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): bool
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return is_string($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

// Lấy cây danh mục cho Header Menu
function get_category_tree(PDO $pdo): array
{
    static $tree = null;
    if ($tree !== null) {
        return $tree;
    }
    $rows = $pdo->query("SELECT * FROM categories ORDER BY parent_id IS NOT NULL, sort_order ASC, id ASC")->fetchAll();
    $parents = [];
    $childrenByParent = [];
    foreach ($rows as $row) {
        if ($row['parent_id'] === null) {
            $row['children'] = [];
            $parents[$row['id']] = $row;
        } else {
            $childrenByParent[$row['parent_id']][] = $row;
        }
    }
    foreach ($parents as $id => &$parent) {
        $parent['children'] = $childrenByParent[$id] ?? [];
    }
    $tree = array_values($parents);
    return $tree;
}

// Nhãn trạng thái đơn hàng
function order_status_label(string $status): string
{
    return match ($status) {
        'on_hold'    => 'Tạm giữ',
        'processing' => 'Đang xử lý',
        'shipping'   => 'Đang giao hàng',
        'completed'  => 'Đã hoàn thành',
        'cancelled'  => 'Đã hủy',
        default      => $status,
    };
}

function order_status_badge(string $status): string
{
    return match ($status) {
        'on_hold'    => 'badge-hold',
        'processing' => 'badge-processing',
        'shipping'   => 'badge-shipping',
        'completed'  => 'badge-completed',
        'cancelled'  => 'badge-cancelled',
        default      => 'badge-hold',
    };
}

function payment_method_label(string $method): string
{
    return match ($method) {
        'sepay'         => 'Thanh toán trực tuyến SePay / VietQR',
        'bank_transfer' => 'Chuyển khoản ngân hàng trực tiếp',
        'cod'           => 'Thanh toán khi nhận hàng',
        default         => $method,
    };
}

function payment_status_label(string $status): string
{
    return match ($status) {
        'paid'    => 'Đã thanh toán',
        'expired' => 'Hết hạn',
        'failed'  => 'Thất bại',
        default   => 'Chờ thanh toán',
    };
}

function payment_status_badge(string $status): string
{
    return match ($status) {
        'paid'    => 'badge-pay-paid',
        'expired' => 'badge-pay-expired',
        'failed'  => 'badge-pay-failed',
        default   => 'badge-pay-unpaid',
    };
}

// Lấy danh mục gắn với danh sách sản phẩm (tránh N+1)
function attach_product_categories(PDO $pdo, array &$products): void
{
    if (empty($products)) {
        return;
    }
    $ids = array_map(fn($p) => (int)$p['id'], $products);
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("
        SELECT pc.product_id, c.id, c.name, c.slug, c.parent_id
        FROM product_categories pc
        JOIN categories c ON c.id = pc.category_id
        WHERE pc.product_id IN ($in)
        ORDER BY c.parent_id IS NULL ASC, c.name ASC
    ");
    $stmt->execute($ids);
    $map = [];
    foreach ($stmt->fetchAll() as $row) {
        $map[$row['product_id']][] = $row;
    }
    foreach ($products as &$p) {
        $p['categories'] = $map[$p['id']] ?? [];
    }
}

// =========================================================================
// HELPERS TRUY VẤN BẢNG CHUẨN HÓA 3NF (colors, product_variants, product_images, product_specs)
// =========================================================================

function get_default_color_hex(string $colorName): string
{
    static $defaults = [
        'Trắng'       => '#FFFFFF',
        'Đen'         => '#111111',
        'Xanh dương'  => '#2563EB',
        'Xám'         => '#6B7280',
        'Nâu'         => '#8B6248',
        'Nâu đậm'     => '#4A2C1D',
        'Xanh lá cây' => '#16A34A',
        'Xanh lá đậm' => '#14535E',
        'Đỏ'          => '#DC2626',
        'Vàng'        => '#EAB308',
        'Be'          => '#D6C7B2',
        'Hồng'        => '#EC4899',
    ];
    return $defaults[$colorName] ?? '#222222';
}

function get_or_create_color_id(PDO $pdo, string $colorName, ?string $hex = null): int
{
    $name = trim($colorName);
    if ($name === '') {
        $name = 'Mặc định';
    }
    $stmt = $pdo->prepare("SELECT id FROM colors WHERE name = ? LIMIT 1");
    $stmt->execute([$name]);
    $existing = $stmt->fetchColumn();
    if ($existing) {
        return (int)$existing;
    }
    $hexCode = ($hex !== null && trim($hex) !== '') ? trim($hex) : get_default_color_hex($name);
    $ins = $pdo->prepare("INSERT INTO colors (name, hex_code) VALUES (?, ?)");
    $ins->execute([$name, $hexCode]);
    return (int)$pdo->lastInsertId();
}

function get_product_variants(PDO $pdo, int $productId): array
{
    $stmt = $pdo->prepare("
        SELECT pv.id, pv.product_id, pv.color_id, c.name AS color_name, c.hex_code AS color_hex,
               pv.size_label, pv.price, pv.stock, pv.image
        FROM product_variants pv
        JOIN colors c ON c.id = pv.color_id
        WHERE pv.product_id = ?
        ORDER BY pv.id ASC
    ");
    $stmt->execute([$productId]);
    return $stmt->fetchAll();
}

function get_product_images(PDO $pdo, int $productId, string $fallbackImage = ''): array
{
    $stmt = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id = ? ORDER BY sort_order ASC, id ASC");
    $stmt->execute([$productId]);
    $imgs = array_values(array_filter(array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN))));
    if (empty($imgs) && $fallbackImage !== '') {
        $imgs[] = $fallbackImage;
    }
    return $imgs;
}

function get_product_specs(PDO $pdo, int $productId): array
{
    $stmt = $pdo->prepare("SELECT spec_label, spec_value FROM product_specs WHERE product_id = ? ORDER BY sort_order ASC, id ASC");
    $stmt->execute([$productId]);
    $specs = [];
    foreach ($stmt->fetchAll() as $row) {
        $label = trim((string)$row['spec_label']);
        if ($label !== '') {
            $specs[$label] = (string)$row['spec_value'];
        }
    }
    return $specs;
}
