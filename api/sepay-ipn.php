<?php
/**
 * SePay IPN Webhook Endpoint (POST /api/sepay-ipn)
 * - Công khai: KHÔNG yêu cầu đăng nhập và KHÔNG kiểm tra CSRF
 * - Xác thực header X-Secret-Key bằng hash_equals
 * - Chỉ xử lý sự kiện ORDER_PAID, chống xử lý trùng bằng transaction + SELECT ... FOR UPDATE
 */

header('Content-Type: application/json; charset=utf-8');

if (!isset($pdo) || !function_exists('sepay_verify_ipn_secret')) {
    require_once __DIR__ . '/../config/app.php';
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/../includes/helpers.php';
    require_once __DIR__ . '/../includes/sepay.php';
    $pdo = Database::getConnection();
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

// 1. Xác thực X-Secret-Key
if (!sepay_verify_ipn_secret()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Invalid X-Secret-Key'], JSON_UNESCAPED_UNICODE);
    exit;
}

// 2. Đọc và giải mã JSON payload
$rawPayload = (string)file_get_contents('php://input');
$payload = json_decode($rawPayload, true);

if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON payload'], JSON_UNESCAPED_UNICODE);
    exit;
}

$eventType = strtoupper(trim((string)($payload['notification_type'] ?? '')));

// Chỉ xử lý sự kiện ORDER_PAID
if ($eventType !== 'ORDER_PAID') {
    http_response_code(200);
    echo json_encode(['success' => true, 'message' => 'Event ignored'], JSON_UNESCAPED_UNICODE);
    exit;
}

$orderData       = is_array($payload['order'] ?? null) ? $payload['order'] : [];
$transactionData = is_array($payload['transaction'] ?? null) ? $payload['transaction'] : [];

$orderCode = trim((string)($orderData['order_invoice_number'] ?? $payload['order_invoice_number'] ?? ''));
$rawAmount = $orderData['order_amount'] ?? $transactionData['transaction_amount'] ?? $payload['order_amount'] ?? 0;
$paidAmount = (int)round((float)$rawAmount);

$transactionId = trim((string)(
    $transactionData['transaction_id']
    ?? $transactionData['id']
    ?? $orderData['order_id']
    ?? ''
));

if ($orderCode === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing order_invoice_number'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo->beginTransaction();

    // Khóa dòng đơn hàng để chống race condition / xử lý trùng (idempotency)
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_code = ? LIMIT 1 FOR UPDATE");
    $stmt->execute([$orderCode]);
    $order = $stmt->fetch();

    if (!$order) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Order not found'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Nếu đơn đã thanh toán trước đó -> trả 200 idempotent
    if (($order['payment_status'] ?? '') === 'paid') {
        $pdo->commit();
        http_response_code(200);
        echo json_encode(['success' => true, 'message' => 'Already processed'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Kiểm tra trùng transaction_id trong payment_logs
    if ($transactionId !== '') {
        $dupStmt = $pdo->prepare("SELECT id FROM payment_logs WHERE transaction_id = ? LIMIT 1");
        $dupStmt->execute([$transactionId]);
        if ($dupStmt->fetchColumn()) {
            $pdo->commit();
            http_response_code(200);
            echo json_encode(['success' => true, 'message' => 'Transaction already processed'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    // Kiểm tra số tiền thanh toán phải đủ (>= orders.total)
    $expectedTotal = (int)$order['total'];
    if ($paidAmount < $expectedTotal) {
        $pdo->rollBack();
        http_response_code(400);
        echo json_encode([
            'success'  => false,
            'message'  => 'Insufficient payment amount',
            'expected' => $expectedTotal,
            'received' => $paidAmount,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Cập nhật trạng thái thanh toán & đơn hàng
    $upd = $pdo->prepare("
        UPDATE orders
        SET payment_status = 'paid',
            status = CASE WHEN status IN ('on_hold', 'cancelled') THEN 'processing' ELSE status END,
            sepay_transaction_id = ?,
            paid_at = NOW()
        WHERE id = ?
    ");
    $upd->execute([
        $transactionId !== '' ? $transactionId : null,
        (int)$order['id'],
    ]);

    // Ghi nhật ký giao dịch vào payment_logs
    $logStmt = $pdo->prepare("
        INSERT INTO payment_logs (order_id, order_code, transaction_id, amount, event_type, raw_payload)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $logStmt->execute([
        (int)$order['id'],
        $orderCode,
        $transactionId !== '' ? $transactionId : null,
        $paidAmount,
        $eventType,
        $rawPayload,
    ]);

    $pdo->commit();

    http_response_code(200);
    echo json_encode(['success' => true, 'message' => 'Order paid successfully'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error'], JSON_UNESCAPED_UNICODE);
}
