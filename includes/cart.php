<?php
/**
 * Quản lý giỏ hàng (lưu trong Session) & mã giảm giá
 */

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
    return $productId . '|' . mb_strtolower(trim($color)) . '|' . mb_strtolower(trim($size));
}

function cart_add(PDO $pdo, int $productId, int $qty = 1, string $color = '', string $size = ''): array
{
    $qty = max(1, min(99, $qty));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND status = 'published'");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
    if (!$product) {
        return ['ok' => false, 'message' => 'Sản phẩm không tồn tại.'];
    }

    // Nếu người dùng chưa chọn màu/size (ví dụ bấm nhanh từ Quick View), lấy biến thể mặc định đầu tiên
    $variant = null;
    if ($color !== '' || $size !== '') {
        $vStmt = $pdo->prepare("SELECT * FROM product_variants WHERE product_id = ? AND color_name = ? AND size_label = ? LIMIT 1");
        $vStmt->execute([$productId, $color, $size]);
        $variant = $vStmt->fetch() ?: null;
    }
    if (!$variant) {
        $vStmt = $pdo->prepare("SELECT * FROM product_variants WHERE product_id = ? ORDER BY id ASC LIMIT 1");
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

    $_SESSION['cart'][$key] = [
        'key'        => $key,
        'product_id' => $productId,
        'variant_id' => $variant ? (int)$variant['id'] : null,
        'color'      => $color,
        'size'       => $size,
        'qty'        => $newQty,
    ];

    return [
        'ok'         => true,
        'message'    => 'Đã thêm "' . $product['name'] . '" vào giỏ hàng!',
        'cart_count' => cart_count(),
    ];
}

function cart_update(string $key, int $qty): void
{
    if (!isset($_SESSION['cart'][$key])) {
        return;
    }
    if ($qty <= 0) {
        unset($_SESSION['cart'][$key]);
    } else {
        $_SESSION['cart'][$key]['qty'] = min(99, $qty);
    }
}

function cart_remove(string $key): void
{
    unset($_SESSION['cart'][$key]);
}

function cart_clear(): void
{
    unset($_SESSION['cart'], $_SESSION['coupon_code']);
}

function cart_get_detailed(PDO $pdo): array
{
    $raw = cart_get_raw();
    $items = [];
    $subtotal = 0;

    foreach ($raw as $key => $entry) {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([(int)$entry['product_id']]);
        $product = $stmt->fetch();
        if (!$product) {
            unset($_SESSION['cart'][$key]);
            continue;
        }
        $img = $product['image'];
        $maxStock = (int)$product['stock'];
        $variantPrice = 0;
        if (!empty($entry['variant_id'])) {
            $vStmt = $pdo->prepare("SELECT * FROM product_variants WHERE id = ?");
            $vStmt->execute([(int)$entry['variant_id']]);
            $v = $vStmt->fetch();
            if ($v) {
                if (!empty($v['image'])) $img = $v['image'];
                $maxStock = max(1, (int)$v['stock']);
                $variantPrice = (int)($v['price'] ?? 0);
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
            'color'      => $entry['color'] ?? '',
            'size'       => $entry['size'] ?? '',
            'price'      => $unitPrice,
            'qty'        => $qty,
            'max_stock'  => $maxStock,
            'line_total' => $lineTotal,
        ];
    }

    // Tính mã giảm giá (nếu có)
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
        'coupon_code' => $couponData ? $couponData['code'] : '',
        'discount'    => $discount,
        'total'       => $total,
    ];
}
