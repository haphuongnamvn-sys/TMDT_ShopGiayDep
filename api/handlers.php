<?php
/**
 * API JSON nội bộ cho AJAX Giỏ hàng & Quick View
 */
header('Content-Type: application/json; charset=utf-8');

if ($routePath === '/api/quick-view') {
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND status = 'published'");
    $stmt->execute([$id]);
    $p = $stmt->fetch();
    if (!$p) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'message' => 'Không tìm thấy sản phẩm.']);
        exit;
    }

    $variants = get_product_variants($pdo, $id);

    $cStmt = $pdo->prepare("SELECT c.name, c.slug FROM categories c JOIN product_categories pc ON pc.category_id = c.id WHERE pc.product_id = ?");
    $cStmt->execute([$id]);
    $cats = $cStmt->fetchAll();

    echo json_encode([
        'ok'       => true,
        'product'  => [
            'id'         => (int)$p['id'],
            'name'       => $p['name'],
            'slug'       => $p['slug'],
            'price'      => (int)$p['price'],
            'price_fmt'  => format_vnd((int)$p['price']),
            'stock'      => (int)$p['stock'],
            'short_desc' => $p['short_desc'],
            'image'      => asset($p['image']),
            'url'        => url('san-pham/' . $p['slug']),
            'categories' => $cats,
        ],
        'variants' => array_map(fn($v) => [
            'id'         => (int)$v['id'],
            'color_name' => $v['color_name'],
            'color_hex'  => $v['color_hex'],
            'size_label' => $v['size_label'],
            'price'      => (int)(($v['price'] ?? 0) > 0 ? $v['price'] : $p['price']),
            'price_fmt'  => format_vnd((int)(($v['price'] ?? 0) > 0 ? $v['price'] : $p['price'])),
            'stock'      => (int)$v['stock'],
            'image'      => $v['image'] ? asset($v['image']) : asset($p['image']),
        ], $variants),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($routePath === '/api/cart' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'Phiên làm việc hết hạn, vui lòng tải lại trang.']);
        exit;
    }

    if (!is_logged_in($pdo)) {
        http_response_code(401);
        echo json_encode([
            'ok'            => false,
            'require_login' => true,
            'redirect'      => url('dang-nhap'),
            'message'       => 'Vui lòng đăng nhập để mua sản phẩm.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $pid   = (int)($_POST['product_id'] ?? 0);
        $qty   = (int)($_POST['qty'] ?? 1);
        $color = trim((string)($_POST['color'] ?? ''));
        $size  = trim((string)($_POST['size'] ?? ''));
        echo json_encode(cart_add($pdo, $pid, $qty, $color, $size), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'buy_now') {
        $pid   = (int)($_POST['product_id'] ?? 0);
        $qty   = (int)($_POST['qty'] ?? 1);
        $color = trim((string)($_POST['color'] ?? ''));
        $size  = trim((string)($_POST['size'] ?? ''));
        echo json_encode(buy_now_set($pdo, $pid, $qty, $color, $size), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $buildCartPayload = function () use ($pdo): array {
        $detail = cart_get_detailed($pdo);
        $itemsMap = [];
        foreach ($detail['items'] as $it) {
            $itemsMap[$it['key']] = [
                'qty'            => (int)$it['qty'],
                'max_stock'      => (int)$it['max_stock'],
                'line_total'     => (int)$it['line_total'],
                'line_total_fmt' => format_vnd((int)$it['line_total']),
            ];
        }
        return [
            'cart_count'   => (int)$detail['count'],
            'item_count'   => count($detail['items']),
            'subtotal'     => (int)$detail['subtotal'],
            'subtotal_fmt' => format_vnd((int)$detail['subtotal']),
            'discount'     => (int)$detail['discount'],
            'discount_fmt' => format_vnd((int)$detail['discount']),
            'coupon_code'  => (string)$detail['coupon_code'],
            'total'        => (int)$detail['total'],
            'total_fmt'    => format_vnd((int)$detail['total']),
            'items'        => $itemsMap,
        ];
    };

    if ($action === 'update') {
        $key = (string)($_POST['key'] ?? '');
        $qty = (int)($_POST['qty'] ?? 1);
        cart_update($key, $qty, $pdo);
        $payload = $buildCartPayload();
        $msg = $qty <= 0 ? 'Đã xóa sản phẩm khỏi giỏ hàng.' : 'Đã cập nhật số lượng.';
        echo json_encode(['ok' => true, 'message' => $msg, 'cart' => $payload], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'remove') {
        $key = (string)($_POST['key'] ?? '');
        cart_remove($key, $pdo);
        $payload = $buildCartPayload();
        echo json_encode(['ok' => true, 'message' => 'Đã xóa sản phẩm khỏi giỏ hàng.', 'cart' => $payload], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'apply_coupon') {
        $code = strtoupper(trim((string)($_POST['coupon_code'] ?? '')));
        if ($code === '') {
            unset($_SESSION['coupon_code']);
            echo json_encode(['ok' => true, 'message' => 'Đã gỡ mã giảm giá.', 'cart' => $buildCartPayload()], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $cStmt = $pdo->prepare("SELECT * FROM coupons WHERE UPPER(code) = ? AND is_active = 1 LIMIT 1");
        $cStmt->execute([$code]);
        $coupon = $cStmt->fetch();
        if ($coupon) {
            $_SESSION['coupon_code'] = $coupon['code'];
            $payload = $buildCartPayload();
            $msg = $payload['discount'] > 0
                ? 'Áp dụng mã "' . $coupon['code'] . '" thành công!'
                : 'Đã lưu mã "' . $coupon['code'] . '" (đơn chưa đạt giá trị tối thiểu ' . format_vnd((int)$coupon['min_order']) . ').';
            echo json_encode(['ok' => true, 'message' => $msg, 'cart' => $payload], JSON_UNESCAPED_UNICODE);
            exit;
        }
        echo json_encode(['ok' => false, 'message' => 'Mã giảm giá không hợp lệ hoặc đã hết hạn.', 'cart' => $buildCartPayload()], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

http_response_code(400);
echo json_encode(['ok' => false, 'message' => 'Yêu cầu không hợp lệ.']);
