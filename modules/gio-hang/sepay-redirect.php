<?php
/**
 * Module Giỏ hàng: Chuyển hướng tự động POST sang cổng thanh toán SePay Sandbox
 * Hỗ trợ:
 *  - Gọi trực tiếp từ checkout.php sau khi tạo đơn SePay (có sẵn biến $sepayOrder)
 *  - Gọi qua route POST /thanh-toan/sepay khi khách bấm "Thanh toán lại" cho đơn chưa hết 15 phút
 */

if (!isset($sepayOrder) || !is_array($sepayOrder)) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
        flash_set('error', 'Yêu cầu thanh toán không hợp lệ hoặc phiên đã hết hạn.');
        redirect('tai-khoan/don-hang');
    }

    expireUnpaidSePayOrders($pdo);

    $orderId = (int)($_POST['order_id'] ?? 0);
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? LIMIT 1");
    $stmt->execute([$orderId]);
    $sepayOrder = $stmt->fetch();

    if (!$sepayOrder) {
        flash_set('error', 'Không tìm thấy đơn hàng cần thanh toán.');
        redirect('tai-khoan/don-hang');
    }

    $user = current_customer($pdo);
    $admin = current_admin($pdo);
    $canPay = ((int)($_SESSION['last_order_id'] ?? 0) === (int)$sepayOrder['id'])
        || ($user && (int)$user['id'] === (int)$sepayOrder['user_id'])
        || ($admin !== null);

    if (!$canPay) {
        flash_set('error', 'Bạn không có quyền thanh toán đơn hàng này.');
        redirect('tai-khoan/don-hang');
    }

    if (!sepay_can_retry_payment($sepayOrder)) {
        $msg = (($sepayOrder['payment_status'] ?? '') === 'paid')
            ? 'Đơn hàng này đã được thanh toán trước đó.'
            : 'Đơn hàng đã hết thời gian thanh toán 15 phút hoặc đã bị hủy.';
        flash_set('error', $msg);
        redirect('dat-hang-thanh-cong?id=' . (int)$sepayOrder['id']);
    }
}

$sepayCfg = sepay_config();
$checkoutUrl = (string)($sepayCfg['checkout_url'] ?? 'https://pay-sandbox.sepay.vn/v1/checkout/init');
$fields = sepay_build_checkout_fields($sepayOrder, $sepayCfg);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đang chuyển sang cổng thanh toán SePay | <?= e(SITE_NAME) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            font-family: 'Be Vietnam Pro', system-ui, -apple-system, sans-serif;
            background: #f8fafc;
            color: #0f172a;
        }
        .sepay-redirect-card {
            width: 100%;
            max-width: 480px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 32px 28px;
            text-align: center;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.08);
        }
        .sepay-spinner {
            width: 44px;
            height: 44px;
            margin: 0 auto 18px;
            border: 4px solid #e2e8f0;
            border-top-color: #0d9488;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        h1 { margin: 0 0 10px; font-size: 20px; }
        p { margin: 0 0 16px; color: #475569; font-size: 14.5px; line-height: 1.6; }
        .sepay-meta {
            background: #f1f5f9;
            border-radius: 10px;
            padding: 14px 16px;
            margin-bottom: 22px;
            text-align: left;
            font-size: 14px;
        }
        .sepay-meta div { display: flex; justify-content: space-between; padding: 4px 0; }
        .btn-submit {
            display: inline-block;
            width: 100%;
            border: none;
            background: #0d9488;
            color: #fff;
            padding: 12px 18px;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
        }
        .btn-submit:hover { background: #0f766e; }
        .back-link {
            display: inline-block;
            margin-top: 14px;
            color: #64748b;
            font-size: 13.5px;
            text-decoration: none;
        }
        .back-link:hover { color: #0f172a; text-decoration: underline; }
    </style>
</head>
<body>
    <div class="sepay-redirect-card">
        <div class="sepay-spinner" aria-hidden="true"></div>
        <h1>Đang chuyển sang cổng thanh toán SePay</h1>
        <p>Vui lòng không đóng trình duyệt. Hệ thống đang chuyển bạn sang trang thanh toán VietQR / chuyển khoản bảo mật của SePay.</p>

        <div class="sepay-meta">
            <div><span>Mã đơn hàng:</span><strong><?= e($sepayOrder['order_code']) ?></strong></div>
            <div><span>Số tiền thanh toán:</span><strong style="color:#0f766e;"><?= format_vnd((int)$sepayOrder['total']) ?></strong></div>
            <?php if (!empty($sepayOrder['payment_expires_at'])): ?>
                <div><span>Hạn thanh toán:</span><strong><?= e(date('H:i d/m/Y', strtotime((string)$sepayOrder['payment_expires_at']))) ?></strong></div>
            <?php endif; ?>
        </div>

        <form id="sepayCheckoutForm" method="POST" action="<?= e($checkoutUrl) ?>">
            <?php foreach ($fields as $key => $val): ?>
                <input type="hidden" name="<?= e($key) ?>" value="<?= e((string)$val) ?>">
            <?php endforeach; ?>
            <button type="submit" class="btn-submit">Chuyển ngay đến SePay</button>
        </form>

        <a class="back-link" href="<?= url('dat-hang-thanh-cong?id=' . (int)$sepayOrder['id']) ?>">Xem chi tiết đơn hàng</a>
    </div>

    <script>
        (function () {
            var form = document.getElementById('sepayCheckoutForm');
            if (form) {
                setTimeout(function () { form.submit(); }, 200);
            }
        })();
    </script>
</body>
</html>
