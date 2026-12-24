<?php
/**
 * API kiểm tra trạng thái thanh toán đơn hàng (GET /api/payment-status?order=MAPU...)
 * Trả JSON {payment_status, order_status, paid_at, expires_at, ...} cho chủ đơn hoặc admin
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

expireUnpaidSePayOrders($pdo);

$orderCode = trim((string)($_GET['order'] ?? ''));
$orderId   = (int)($_GET['id'] ?? 0);

if ($orderCode !== '') {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_code = ? LIMIT 1");
    $stmt->execute([$orderCode]);
} elseif ($orderId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? LIMIT 1");
    $stmt->execute([$orderId]);
} else {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Thiếu tham số order hoặc id.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$order = $stmt->fetch();
if (!$order) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'message' => 'Không tìm thấy đơn hàng.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$user  = current_customer($pdo);
$admin = current_admin($pdo);
$isOwner = ($user && (int)$user['id'] === (int)$order['user_id'])
    || ((int)($_SESSION['last_order_id'] ?? 0) === (int)$order['id']);

if (!$isOwner && !$admin) {
    http_response_code($user ? 403 : 401);
    echo json_encode(['ok' => false, 'message' => 'Bạn không có quyền xem trạng thái đơn hàng này.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$paymentStatus = (string)($order['payment_status'] ?? 'unpaid');
$orderStatus   = (string)($order['status'] ?? 'on_hold');

echo json_encode([
    'ok'                   => true,
    'order_id'             => (int)$order['id'],
    'order_code'           => (string)$order['order_code'],
    'payment_method'       => (string)$order['payment_method'],
    'payment_status'       => $paymentStatus,
    'payment_status_label' => payment_status_label($paymentStatus),
    'payment_status_badge' => payment_status_badge($paymentStatus),
    'order_status'         => $orderStatus,
    'order_status_label'   => order_status_label($orderStatus),
    'order_status_badge'   => order_status_badge($orderStatus),
    'sepay_transaction_id' => $order['sepay_transaction_id'] ?? null,
    'paid_at'              => $order['paid_at'] ?? null,
    'expires_at'           => $order['payment_expires_at'] ?? null,
], JSON_UNESCAPED_UNICODE);
