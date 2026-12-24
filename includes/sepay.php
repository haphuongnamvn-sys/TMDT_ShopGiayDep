<?php
/**
 * Helper tích hợp cổng thanh toán SePay Sandbox (Checkout HMAC-SHA256, IPN Webhook & tự động hết hạn đơn)
 */

/**
 * Đọc cấu hình SePay từ config/sepay.php
 */
function sepay_config(): array
{
    $cfg = require __DIR__ . '/../config/sepay.php';
    return is_array($cfg) ? $cfg : [];
}

/**
 * Xác định URL gốc công khai của ứng dụng để tạo success_url / error_url / cancel_url
 */
function sepay_resolve_app_url(?array $cfg = null): string
{
    $cfg = $cfg ?? sepay_config();
    $configured = rtrim((string)($cfg['app_url'] ?? ''), '/');
    if ($configured !== '') {
        return $configured;
    }

    $forwardedProto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
    $isHttps = ($forwardedProto === 'https')
        || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443);

    $scheme = $isHttps ? 'https' : 'http';
    $host   = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost:8080';
    $base   = defined('BASE_URL') ? rtrim((string)BASE_URL, '/') : '';

    return rtrim($scheme . '://' . $host . $base, '/');
}

/**
 * Danh sách các trường hợp lệ được phép tham gia ký chữ ký SePay Checkout
 */
function sepay_allowed_sign_fields(): array
{
    return [
        'merchant',
        'currency',
        'order_amount',
        'operation',
        'order_description',
        'order_invoice_number',
        'customer_id',
        'payment_method',
        'success_url',
        'error_url',
        'cancel_url',
    ];
}

/**
 * Tạo chuỗi trước khi ký (signing string) theo đúng thứ tự các trường trong POST payload
 */
function sepay_build_signing_string(array $fields): string
{
    $allowed = sepay_allowed_sign_fields();
    $signedParts = [];
    foreach ($fields as $key => $val) {
        if (!in_array((string)$key, $allowed, true)) {
            continue;
        }
        if ($val === null || $val === '' || $val === 0 || $val === '0') {
            continue;
        }
        $signedParts[] = $key . '=' . (string)$val;
    }

    return implode(',', $signedParts);
}

/**
 * Ký signature chuẩn HMAC-SHA256 (Base64) theo đúng thứ tự trường của form POST gửi sang SePay Checkout
 */
function sepay_sign_fields(array $fields, ?string $secretKey = null): string
{
    if ($secretKey === null) {
        $cfg = sepay_config();
        $secretKey = trim((string)($cfg['secret_key'] ?? ''));
    }

    $signedString = sepay_build_signing_string($fields);
    return base64_encode(hash_hmac('sha256', $signedString, $secretKey, true));
}

/**
 * Chuẩn bị đầy đủ bộ tham số + signature để POST sang SePay Checkout
 */
function sepay_build_checkout_fields(array $order, ?array $cfg = null): array
{
    $cfg = $cfg ?? sepay_config();
    $appUrl = sepay_resolve_app_url($cfg);
    $orderId = (int)$order['id'];
    $orderCode = trim((string)$order['order_code']);
    $amountInt = max(0, (int)round((float)$order['total']));

    $fields = [
        'merchant'             => trim((string)($cfg['merchant_id'] ?? '')),
        'currency'             => trim((string)($cfg['currency'] ?? 'VND')),
        'order_amount'         => (string)$amountInt,
        'operation'            => 'PURCHASE',
        'order_description'    => 'Thanh toan don hang ' . $orderCode,
        'order_invoice_number' => $orderCode,
    ];

    if (!empty($order['user_id'])) {
        $fields['customer_id'] = (string)(int)$order['user_id'];
    }

    $paymentMethod = trim((string)($cfg['payment_method'] ?? 'BANK_TRANSFER'));
    if ($paymentMethod !== '') {
        $fields['payment_method'] = $paymentMethod;
    }

    $fields['success_url'] = $appUrl . '/dat-hang-thanh-cong?id=' . $orderId . '&sepay=success';
    $fields['error_url']   = $appUrl . '/dat-hang-thanh-cong?id=' . $orderId . '&sepay=error';
    $fields['cancel_url']  = $appUrl . '/dat-hang-thanh-cong?id=' . $orderId . '&sepay=cancel';

    $cleanFields = [];
    foreach ($fields as $k => $v) {
        if ($v !== null && $v !== '' && $v !== 0 && $v !== '0') {
            $cleanFields[$k] = (string)$v;
        }
    }

    $cleanFields['signature'] = sepay_sign_fields($cleanFields, trim((string)($cfg['secret_key'] ?? '')));

    return $cleanFields;
}

/**
 * Đọc HTTP header không phân biệt hoa/thường (tương thích Apache, mod_rewrite, PHP built-in server & CLI)
 */
function sepay_get_request_header(string $headerName): string
{
    $normalized = strtoupper(str_replace('-', '_', $headerName));
    foreach (['HTTP_' . $normalized, 'REDIRECT_HTTP_' . $normalized] as $serverKey) {
        if (isset($_SERVER[$serverKey]) && is_string($_SERVER[$serverKey]) && trim($_SERVER[$serverKey]) !== '') {
            return trim($_SERVER[$serverKey]);
        }
    }

    $headers = [];
    if (function_exists('getallheaders')) {
        $all = getallheaders();
        if (is_array($all)) {
            $headers = $all;
        }
    } elseif (function_exists('apache_request_headers')) {
        $all = apache_request_headers();
        if (is_array($all)) {
            $headers = $all;
        }
    }

    $target = strtolower($headerName);
    foreach ($headers as $k => $v) {
        if (strtolower((string)$k) === $target) {
            return trim((string)$v);
        }
    }

    return '';
}

/**
 * Xác thực header X-Secret-Key cho SePay IPN Webhook bằng hash_equals (chống timing attack)
 */
function sepay_verify_ipn_secret(?string $receivedSecret = null, ?string $expectedSecret = null): bool
{
    if ($expectedSecret === null) {
        $cfg = sepay_config();
        $expectedSecret = (string)($cfg['secret_key'] ?? '');
    }
    if ($receivedSecret === null) {
        $receivedSecret = sepay_get_request_header('X-Secret-Key');
    }

    if ($expectedSecret === '' || $receivedSecret === '') {
        return false;
    }

    return hash_equals($expectedSecret, $receivedSecret);
}

/**
 * Sinh mã đơn hàng sạch (không chứa ký tự #), ví dụ: MAPU20261224XXXX
 */
function sepay_generate_order_code(PDO $pdo): string
{
    $prefix = 'MAPU' . date('Ymd');
    $chk = $pdo->prepare("SELECT 1 FROM orders WHERE order_code = ? LIMIT 1");

    for ($i = 0; $i < 15; $i++) {
        $suffix = str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        $code = $prefix . $suffix;
        $chk->execute([$code]);
        if (!$chk->fetchColumn()) {
            return $code;
        }
    }

    return $prefix . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
}

/**
 * Kiểm tra đơn hàng SePay còn đủ điều kiện bấm "Thanh toán lại" hay không
 */
function sepay_can_retry_payment(array $order): bool
{
    if (($order['payment_method'] ?? '') !== 'sepay') {
        return false;
    }
    if (($order['payment_status'] ?? 'unpaid') !== 'unpaid') {
        return false;
    }
    if (($order['status'] ?? '') === 'cancelled') {
        return false;
    }
    $expiresAt = $order['payment_expires_at'] ?? null;
    if (!$expiresAt) {
        return true;
    }
    $ts = strtotime((string)$expiresAt);
    return $ts !== false && $ts > time();
}

/**
 * Tự động hết hạn các đơn SePay quá 15 phút chưa thanh toán và hoàn tồn kho
 * (chạy trong transaction + SELECT ... FOR UPDATE để chống hoàn kho trùng)
 */
function expireUnpaidSePayOrders(PDO $pdo): int
{
    $candidateIds = $pdo->query("
        SELECT id
        FROM orders
        WHERE payment_method = 'sepay'
          AND payment_status = 'unpaid'
          AND payment_expires_at IS NOT NULL
          AND payment_expires_at < NOW()
        ORDER BY id ASC
        LIMIT 50
    ")->fetchAll(PDO::FETCH_COLUMN);

    if (empty($candidateIds)) {
        return 0;
    }

    $expiredCount = 0;
    $lockStmt = $pdo->prepare("
        SELECT id, payment_status, status, payment_expires_at
        FROM orders
        WHERE id = ?
        FOR UPDATE
    ");
    $updOrder = $pdo->prepare("
        UPDATE orders
        SET payment_status = 'expired',
            status = 'cancelled'
        WHERE id = ?
    ");
    $itemsStmt = $pdo->prepare("
        SELECT product_id, variant_id, quantity
        FROM order_items
        WHERE order_id = ?
    ");
    $restoreVariant = $pdo->prepare("UPDATE product_variants SET stock = stock + ? WHERE id = ?");
    $restoreProduct = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");

    $startedTx = !$pdo->inTransaction();
    if ($startedTx) {
        $pdo->beginTransaction();
    }

    try {
        foreach ($candidateIds as $rawId) {
            $orderId = (int)$rawId;
            $lockStmt->execute([$orderId]);
            $row = $lockStmt->fetch();

            if (!$row) {
                continue;
            }
            if (($row['payment_status'] ?? '') !== 'unpaid') {
                continue;
            }
            if (empty($row['payment_expires_at']) || strtotime((string)$row['payment_expires_at']) >= time()) {
                continue;
            }

            $updOrder->execute([$orderId]);

            $itemsStmt->execute([$orderId]);
            $items = $itemsStmt->fetchAll();
            foreach ($items as $it) {
                $qty = max(0, (int)($it['quantity'] ?? 0));
                if ($qty <= 0) {
                    continue;
                }
                if (!empty($it['variant_id'])) {
                    $restoreVariant->execute([$qty, (int)$it['variant_id']]);
                }
                if (!empty($it['product_id'])) {
                    $restoreProduct->execute([$qty, (int)$it['product_id']]);
                }
            }

            $expiredCount++;
        }

        if ($startedTx) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($startedTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return $expiredCount;
}
