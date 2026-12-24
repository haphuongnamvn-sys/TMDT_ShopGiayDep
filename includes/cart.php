<?php
/**
 * Quản lý giỏ hàng (đồng bộ Session + bảng user_carts chuẩn 3NF theo tài khoản) & mã giảm giá
 */

function cart_active_user_id(): int
{
    return !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
}

function cart_get_raw(): array
{
    return $_SESSION['cart'] ?? [];
}

function cart_count(): int
{
    $total = 0;
    foreach (cart_get_raw() as $item) {
        $total += (int)($item['qty'] ?? 0);
    }
    return $total;
}

function cart_make_key(int $productId, string $color = '', string $size = ''): string
{
    return $productId . '|' . mb_strtolower(trim($color), 'UTF-8') . '|' . mb_strtolower(trim($size), 'UTF-8');
}

/**
 * Nạp giỏ hàng đã lưu trong CSDL (user_carts JOIN product_variants & colors) vào Session
 */
function cart_load_for_user(PDO $pdo, int $userId): void
{
    if ($userId <= 0) {
        $_SESSION['cart'] = [];
        unset($_SESSION['cart_loaded_uid']);
        return;
    }

    $stmt = $pdo->prepare("
        SELECT uc.product_id, uc.variant_id, uc.quantity,
               COALESCE(c.name, '') AS color_name,
               COALESCE(pv.size_label, '') AS size_label
        FROM user_carts uc
        LEFT JOIN product_variants pv ON pv.id = uc.variant_id
        LEFT JOIN colors c ON c.id = pv.color_id
        WHERE uc.user_id = ?
        ORDER BY uc.id ASC
    ");
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll();

    $cart = [];
    foreach ($rows as $row) {
        $pid   = (int)$row['product_id'];
        $color = (string)$row['color_name'];
        $size  = (string)$row['size_label'];
        $key   = cart_make_key($pid, $color, $size);
        $cart[$key] = [
            'key'        => $key,
            'product_id' => $pid,
            'variant_id' => $row['variant_id'] !== null ? (int)$row['variant_id'] : null,
            'color'      => $color,
            'size'       => $size,
            'qty'        => max(1, (int)$row['quantity']),
        ];
    }

    $_SESSION['cart'] = $cart;
    $_SESSION['cart_loaded_uid'] = $userId;
}

function cart_sync_session(PDO $pdo): void
{
    $uid = cart_active_user_id();
    if ($uid <= 0) {
        return;
    }
    if ((int)($_SESSION['cart_loaded_uid'] ?? 0) !== $uid) {
        cart_load_for_user($pdo, $uid);
    }
}

function cart_db_upsert(PDO $pdo, int $userId, array $entry): void
{
    if ($userId <= 0) {
        return;
    }
    $pid = (int)$entry['product_id'];
    $vid = isset($entry['variant_id']) && $entry['variant_id'] !== null ? (int)$entry['variant_id'] : null;
    $qty = max(1, (int)($entry['qty'] ?? 1));

    if ($vid !== null) {
        $chk = $pdo->prepare("SELECT id FROM user_carts WHERE user_id = ? AND product_id = ? AND variant_id = ? LIMIT 1");
        $chk->execute([$userId, $pid, $vid]);
    } else {
        $chk = $pdo->prepare("SELECT id FROM user_carts WHERE user_id = ? AND product_id = ? AND variant_id IS NULL LIMIT 1");
        $chk->execute([$userId, $pid]);
    }
    $existingId = $chk->fetchColumn();

    if ($existingId) {
        $upd = $pdo->prepare("UPDATE user_carts SET quantity = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $upd->execute([$qty, (int)$existingId]);
    } else {
        $ins = $pdo->prepare("INSERT INTO user_carts (user_id, product_id, variant_id, quantity) VALUES (?, ?, ?, ?)");
        $ins->execute([$userId, $pid, $vid, $qty]);
    }
}

function cart_db_delete_entry(PDO $pdo, int $userId, array $entry): void
{
    if ($userId <= 0) {
        return;
    }
    $pid = (int)($entry['product_id'] ?? 0);
    $vid = isset($entry['variant_id']) && $entry['variant_id'] !== null ? (int)$entry['variant_id'] : null;

    if ($vid !== null) {
        $pdo->prepare("DELETE FROM user_carts WHERE user_id = ? AND product_id = ? AND variant_id = ?")->execute([$userId, $pid, $vid]);
    } else {
        $pdo->prepare("DELETE FROM user_carts WHERE user_id = ? AND product_id = ? AND variant_id IS NULL")->execute([$userId, $pid]);
    }
}

function cart_add(PDO $pdo, int $productId, int $qty = 1, string $color = '', string $size = ''): array
{
    cart_sync_session($pdo);
    $qty = max(1, min(99, $qty));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND status = 'published'");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
    if (!$product) {
        return ['ok' => false, 'message' => 'Sản phẩm không tồn tại.'];
    }

    $variant = null;
    if ($color !== '' || $size !== '') {
        $vStmt = $pdo->prepare("
            SELECT pv.*, c.name AS color_name, c.hex_code AS color_hex
            FROM product_variants pv
            JOIN colors c ON c.id = pv.color_id
            WHERE pv.product_id = ? AND c.name = ? AND pv.size_label = ?
            LIMIT 1
        ");
        $vStmt->execute([$productId, $color, $size]);
        $variant = $vStmt->fetch() ?: null;
    }
    if (!$variant) {
        $vStmt = $pdo->prepare("
            SELECT pv.*, c.name AS color_name, c.hex_code AS color_hex
            FROM product_variants pv
            JOIN colors c ON c.id = pv.color_id
            WHERE pv.product_id = ?
            ORDER BY pv.id ASC
            LIMIT 1
        ");
        $vStmt->execute([$productId]);
        $variant = $vStmt->fetch() ?: null;
        if ($variant) {
            if ($color === '') $color = $variant['color_name'];
            if ($size === '')  $size  = $variant['size_label'];
        }
    }

    $availableStock = $variant ? (int)$variant['stock'] : (int)$product['stock'];
    if ($availableStock <= 0) {
        return ['ok' => false, 'message' => 'Sản phẩm hiện đã hết hàng.'];
    }

    $key = cart_make_key($productId, $color, $size);
    $currentQty = (int)($_SESSION['cart'][$key]['qty'] ?? 0);
    $newQty = min($availableStock, $currentQty + $qty);

    $entry = [
        'key'        => $key,
        'product_id' => $productId,
        'variant_id' => $variant ? (int)$variant['id'] : null,
        'color'      => $color,
        'size'       => $size,
        'qty'        => $newQty,
    ];
    $_SESSION['cart'][$key] = $entry;

    $uid = cart_active_user_id();
    if ($uid > 0) {
        cart_db_upsert($pdo, $uid, $entry);
    }

    return [
        'ok'         => true,
        'message'    => 'Đã thêm "' . $product['name'] . '" vào giỏ hàng!',
        'cart_count' => cart_count(),
    ];
}

function cart_update(string $key, int $qty, ?PDO $pdo = null): void
{
    if (!isset($_SESSION['cart'][$key])) {
        return;
    }
    $entry = $_SESSION['cart'][$key];
    $uid = cart_active_user_id();
    $db = ($uid > 0) ? ($pdo ?? Database::getConnection()) : null;

    if ($qty <= 0) {
        unset($_SESSION['cart'][$key]);
        if ($db && $uid > 0) {
            cart_db_delete_entry($db, $uid, $entry);
        }
    } else {
        $_SESSION['cart'][$key]['qty'] = min(99, $qty);
        if ($db && $uid > 0) {
            cart_db_upsert($db, $uid, $_SESSION['cart'][$key]);
        }
    }
}

function cart_remove(string $key, ?PDO $pdo = null): void
{
    if (!isset($_SESSION['cart'][$key])) {
        return;
    }
    $entry = $_SESSION['cart'][$key];
    unset($_SESSION['cart'][$key]);

    $uid = cart_active_user_id();
    if ($uid > 0) {
        $db = $pdo ?? Database::getConnection();
        cart_db_delete_entry($db, $uid, $entry);
    }
}

function cart_clear(?PDO $pdo = null): void
{
    unset($_SESSION['cart'], $_SESSION['coupon_code']);
    $uid = cart_active_user_id();
    if ($uid > 0) {
        $db = $pdo ?? Database::getConnection();
        $db->prepare("DELETE FROM user_carts WHERE user_id = ?")->execute([$uid]);
    }
}

function cart_get_detailed(PDO $pdo): array
{
    cart_sync_session($pdo);
    $raw = cart_get_raw();
    $items = [];
    $subtotal = 0;
    $uid = cart_active_user_id();

    foreach ($raw as $key => $entry) {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([(int)$entry['product_id']]);
        $product = $stmt->fetch();
        if (!$product) {
            unset($_SESSION['cart'][$key]);
            if ($uid > 0) {
                cart_db_delete_entry($pdo, $uid, $entry);
            }
            continue;
        }
        $img = $product['image'];
        $maxStock = (int)$product['stock'];
        $variantPrice = 0;
        $colorName = $entry['color'] ?? '';
        $sizeLabel = $entry['size'] ?? '';

        if (!empty($entry['variant_id'])) {
            $vStmt = $pdo->prepare("
                SELECT pv.*, c.name AS color_name
                FROM product_variants pv
                JOIN colors c ON c.id = pv.color_id
                WHERE pv.id = ?
            ");
            $vStmt->execute([(int)$entry['variant_id']]);
            $v = $vStmt->fetch();
            if ($v) {
                if (!empty($v['image'])) $img = $v['image'];
                $maxStock = max(1, (int)$v['stock']);
                $variantPrice = (int)($v['price'] ?? 0);
                $colorName = (string)$v['color_name'];
                $sizeLabel = (string)$v['size_label'];
            }
        }
        $unitPrice = $variantPrice > 0 ? $variantPrice : (int)($product['sale_price'] ?: $product['price']);
        $qty = min($maxStock, max(1, (int)$entry['qty']));
        $lineTotal = $unitPrice * $qty;
        $subtotal += $lineTotal;

        $items[] = [
            'key'        => $key,
            'product_id' => (int)$product['id'],
            'variant_id' => $entry['variant_id'] ?? null,
            'name'       => $product['name'],
            'slug'       => $product['slug'],
            'image'      => $img,
            'color'      => $colorName,
            'size'       => $sizeLabel,
            'price'      => $unitPrice,
            'qty'        => $qty,
            'max_stock'  => $maxStock,
            'line_total' => $lineTotal,
        ];
    }

    $couponCode = $_SESSION['coupon_code'] ?? '';
    $discount = 0;
    $couponData = null;

    if ($couponCode !== '' && $subtotal > 0) {
        $cStmt = $pdo->prepare("SELECT * FROM coupons WHERE UPPER(code) = UPPER(?) AND is_active = 1 LIMIT 1");
        $cStmt->execute([$couponCode]);
        $couponData = $cStmt->fetch() ?: null;
        if ($couponData && $subtotal >= (int)$couponData['min_order']) {
            if ($couponData['discount_type'] === 'percent') {
                $discount = (int)round($subtotal * ((int)$couponData['discount_value'] / 100));
            } else {
                $discount = min($subtotal, (int)$couponData['discount_value']);
            }
        } else {
            $couponData = null;
        }
    }

    $total = max(0, $subtotal - $discount);

    return [
        'items'       => $items,
        'count'       => cart_count(),
        'subtotal'    => $subtotal,
        'coupon_id'   => $couponData ? (int)$couponData['id'] : null,
        'coupon_code' => $couponData ? $couponData['code'] : '',
        'discount'    => $discount,
        'total'       => $total,
    ];
}

/**
 * Thiết lập phiên "Đặt hàng ngay" tạm thời (ghi đè $_SESSION['buy_now'], KHÔNG đụng giỏ hàng chính)
 */
function buy_now_set(PDO $pdo, int $productId, int $qty = 1, string $color = '', string $size = ''): array
{
    $qty = max(1, min(99, $qty));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND status = 'published' LIMIT 1");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
    if (!$product) {
        return ['ok' => false, 'message' => 'Sản phẩm không tồn tại hoặc ngừng kinh doanh.'];
    }

    $variant = null;
    if ($color !== '' || $size !== '') {
        $vStmt = $pdo->prepare("
            SELECT pv.*, c.name AS color_name, c.hex_code AS color_hex
            FROM product_variants pv
            JOIN colors c ON c.id = pv.color_id
            WHERE pv.product_id = ? AND c.name = ? AND pv.size_label = ?
            LIMIT 1
        ");
        $vStmt->execute([$productId, $color, $size]);
        $variant = $vStmt->fetch() ?: null;
        if (!$variant) {
            return ['ok' => false, 'message' => 'Biến thể màu sắc / kích thước bạn chọn không tồn tại.'];
        }
    } else {
        $vStmt = $pdo->prepare("
            SELECT pv.*, c.name AS color_name, c.hex_code AS color_hex
            FROM product_variants pv
            JOIN colors c ON c.id = pv.color_id
            WHERE pv.product_id = ?
            ORDER BY pv.id ASC
            LIMIT 1
        ");
        $vStmt->execute([$productId]);
        $variant = $vStmt->fetch() ?: null;
        if ($variant) {
            $color = (string)$variant['color_name'];
            $size  = (string)$variant['size_label'];
        }
    }

    $availableStock = $variant ? (int)$variant['stock'] : (int)$product['stock'];
    if ($availableStock <= 0) {
        return ['ok' => false, 'message' => 'Biến thể sản phẩm hiện đã hết hàng.'];
    }
    if ($qty > $availableStock) {
        return ['ok' => false, 'message' => 'Số lượng yêu cầu vượt quá tồn kho hiện có (' . $availableStock . ').'];
    }

    $unitPrice = ($variant && (int)($variant['price'] ?? 0) > 0)
        ? (int)$variant['price']
        : (int)($product['sale_price'] ?: $product['price']);
    $img = ($variant && !empty($variant['image'])) ? (string)$variant['image'] : (string)$product['image'];

    $_SESSION['buy_now'] = [
        'key'        => cart_make_key($productId, $color, $size),
        'product_id' => $productId,
        'variant_id' => $variant ? (int)$variant['id'] : null,
        'name'       => (string)$product['name'],
        'slug'       => (string)$product['slug'],
        'image'      => $img,
        'color'      => $color,
        'size'       => $size,
        'price'      => $unitPrice,
        'qty'        => $qty,
    ];
    unset($_SESSION['buy_now_coupon_code']);

    return [
        'ok'       => true,
        'message'  => 'Đang chuyển sang trang thanh toán...',
        'redirect' => url('thanh-toan?mode=buy_now'),
    ];
}

function buy_now_clear(): void
{
    unset($_SESSION['buy_now'], $_SESSION['buy_now_coupon_code']);
}

/**
 * Lấy thông tin chi tiết & tính tiền cho phiên "Đặt hàng ngay" (tách biệt hoàn toàn giỏ hàng chính)
 */
function buy_now_get_detailed(PDO $pdo): array
{
    $entry = $_SESSION['buy_now'] ?? null;
    if (!is_array($entry) || empty($entry['product_id'])) {
        return [
            'items'       => [],
            'count'       => 0,
            'subtotal'    => 0,
            'coupon_id'   => null,
            'coupon_code' => '',
            'discount'    => 0,
            'total'       => 0,
        ];
    }

    $pid = (int)$entry['product_id'];
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND status = 'published' LIMIT 1");
    $stmt->execute([$pid]);
    $product = $stmt->fetch();
    if (!$product) {
        buy_now_clear();
        return ['items' => [], 'count' => 0, 'subtotal' => 0, 'coupon_id' => null, 'coupon_code' => '', 'discount' => 0, 'total' => 0];
    }

    $img = (string)$product['image'];
    $maxStock = (int)$product['stock'];
    $variantPrice = 0;
    $colorName = (string)($entry['color'] ?? '');
    $sizeLabel = (string)($entry['size'] ?? '');
    $variantId = !empty($entry['variant_id']) ? (int)$entry['variant_id'] : null;

    if ($variantId !== null) {
        $vStmt = $pdo->prepare("
            SELECT pv.*, c.name AS color_name
            FROM product_variants pv
            JOIN colors c ON c.id = pv.color_id
            WHERE pv.id = ? AND pv.product_id = ?
            LIMIT 1
        ");
        $vStmt->execute([$variantId, $pid]);
        $v = $vStmt->fetch();
        if (!$v) {
            buy_now_clear();
            return ['items' => [], 'count' => 0, 'subtotal' => 0, 'coupon_id' => null, 'coupon_code' => '', 'discount' => 0, 'total' => 0];
        }
        if (!empty($v['image'])) {
            $img = (string)$v['image'];
        }
        $maxStock = (int)$v['stock'];
        $variantPrice = (int)($v['price'] ?? 0);
        $colorName = (string)$v['color_name'];
        $sizeLabel = (string)$v['size_label'];
    }

    if ($maxStock <= 0) {
        buy_now_clear();
        return ['items' => [], 'count' => 0, 'subtotal' => 0, 'coupon_id' => null, 'coupon_code' => '', 'discount' => 0, 'total' => 0];
    }

    $unitPrice = $variantPrice > 0 ? $variantPrice : (int)($product['sale_price'] ?: $product['price']);
    $qty = min($maxStock, max(1, (int)($entry['qty'] ?? 1)));
    $lineTotal = $unitPrice * $qty;
    $subtotal = $lineTotal;

    $items = [[
        'key'        => cart_make_key($pid, $colorName, $sizeLabel),
        'product_id' => $pid,
        'variant_id' => $variantId,
        'name'       => (string)$product['name'],
        'slug'       => (string)$product['slug'],
        'image'      => $img,
        'color'      => $colorName,
        'size'       => $sizeLabel,
        'price'      => $unitPrice,
        'qty'        => $qty,
        'max_stock'  => $maxStock,
        'line_total' => $lineTotal,
    ]];

    $couponCode = (string)($_SESSION['buy_now_coupon_code'] ?? '');
    $discount = 0;
    $couponData = null;

    if ($couponCode !== '' && $subtotal > 0) {
        $cStmt = $pdo->prepare("SELECT * FROM coupons WHERE UPPER(code) = UPPER(?) AND is_active = 1 LIMIT 1");
        $cStmt->execute([$couponCode]);
        $couponData = $cStmt->fetch() ?: null;
        if ($couponData && $subtotal >= (int)$couponData['min_order']) {
            if ($couponData['discount_type'] === 'percent') {
                $discount = (int)round($subtotal * ((int)$couponData['discount_value'] / 100));
            } else {
                $discount = min($subtotal, (int)$couponData['discount_value']);
            }
        } else {
            $couponData = null;
        }
    }

    $total = max(0, $subtotal - $discount);

    return [
        'items'       => $items,
        'count'       => $qty,
        'subtotal'    => $subtotal,
        'coupon_id'   => $couponData ? (int)$couponData['id'] : null,
        'coupon_code' => $couponData ? (string)$couponData['code'] : '',
        'discount'    => $discount,
        'total'       => $total,
    ];
}
