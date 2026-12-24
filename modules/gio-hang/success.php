<?php
/**
 * Module Giỏ hàng: Đặt hàng thành công & Xem chi tiết đơn hàng (hỗ trợ SePay Polling & Thanh toán lại)
 */
expireUnpaidSePayOrders($pdo);

$orderId = (int)($_GET['id'] ?? $_SESSION['last_order_id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    redirect('san-pham');
}

$user = current_customer($pdo);
$admin = current_admin($pdo);
$canView = ((int)($_SESSION['last_order_id'] ?? 0) === (int)$order['id'])
    || ($user && (int)$user['id'] === (int)$order['user_id'])
    || ($admin !== null);

if (!$canView) {
    redirect('tai-khoan/don-hang');
}

$iStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$iStmt->execute([$orderId]);
$items = $iStmt->fetchAll();

$sepayReturn   = (string)($_GET['sepay'] ?? '');
$paymentStatus = (string)($order['payment_status'] ?? 'unpaid');
$isSePay       = ($order['payment_method'] === 'sepay');
$canRetry      = sepay_can_retry_payment($order);
$expiresTs     = !empty($order['payment_expires_at']) ? (int)strtotime((string)$order['payment_expires_at']) : 0;
$nowTs         = time();

$pageTitle = 'Đơn hàng đã nhận ' . $order['order_code'] . ' | ' . SITE_NAME;
require __DIR__ . '/../layout/header.php';
?>

<div class="container order-received-page">
    <?php if ($isSePay && $paymentStatus === 'paid'): ?>
        <p class="order-thanks-msg" id="jsOrderBanner">
            Thanh toán thành công qua SePay! Đơn hàng <strong><?= e($order['order_code']) ?></strong> của bạn đã được xác nhận và đang được xử lý.
        </p>
    <?php elseif ($isSePay && $paymentStatus === 'expired'): ?>
        <p class="order-alert-msg order-alert-error" id="jsOrderBanner">
            Đơn hàng <strong><?= e($order['order_code']) ?></strong> đã hết hạn thanh toán sau 15 phút và được tự động hủy (tồn kho đã hoàn lại).
        </p>
    <?php elseif ($isSePay && $sepayReturn === 'error'): ?>
        <p class="order-alert-msg order-alert-error" id="jsOrderBanner">
            Thanh toán qua cổng SePay gặp lỗi hoặc chưa hoàn tất. Nếu đơn hàng chưa quá 15 phút, bạn có thể bấm nút <strong>Thanh toán lại qua SePay</strong> bên dưới.
        </p>
    <?php elseif ($isSePay && $sepayReturn === 'cancel'): ?>
        <p class="order-alert-msg order-alert-warn" id="jsOrderBanner">
            Bạn đã hủy thao tác thanh toán trên cổng SePay. Đơn hàng vẫn được giữ chỗ trong 15 phút và bạn có thể bấm <strong>Thanh toán lại qua SePay</strong> bất cứ lúc nào trước khi hết hạn.
        </p>
    <?php elseif ($isSePay && $sepayReturn === 'success'): ?>
        <p class="order-alert-msg order-alert-info" id="jsOrderBanner">
            Hệ thống đã tiếp nhận phản hồi từ SePay và đang chờ xác nhận giao dịch tự động (IPN). Trang sẽ tự cập nhật ngay khi tiền vào tài khoản.
        </p>
    <?php else: ?>
        <p class="order-thanks-msg" id="jsOrderBanner">Cảm ơn bạn. Đơn hàng của bạn đã được nhận.</p>
    <?php endif; ?>

    <div class="order-overview-card">
        <div class="overview-item">
            <span class="ov-label">MÃ ĐƠN HÀNG:</span>
            <strong class="ov-val"><?= e(ltrim($order['order_code'], '#')) ?></strong>
        </div>
        <div class="overview-item">
            <span class="ov-label">THỜI GIAN ĐẶT:</span>
            <strong class="ov-val"><?= e(format_vn_datetime($order['created_at'])) ?></strong>
        </div>
        <div class="overview-item">
            <span class="ov-label">EMAIL:</span>
            <strong class="ov-val"><?= e($order['customer_email']) ?></strong>
        </div>
        <div class="overview-item">
            <span class="ov-label">TỔNG CỘNG:</span>
            <strong class="ov-val price-green"><?= format_vnd((int)$order['total']) ?></strong>
        </div>
        <div class="overview-item">
            <span class="ov-label">PHƯƠNG THỨC THANH TOÁN:</span>
            <strong class="ov-val"><?= e(payment_method_label($order['payment_method'])) ?></strong>
        </div>
        <div class="overview-item">
            <span class="ov-label">TRẠNG THÁI ĐƠN:</span>
            <strong class="ov-val">
                <span class="status-badge <?= e(order_status_badge($order['status'])) ?>" id="jsOrderStatusBadge">
                    <?= e(order_status_label($order['status'])) ?>
                </span>
            </strong>
        </div>
        <div class="overview-item">
            <span class="ov-label">TRẠNG THÁI THANH TOÁN:</span>
            <strong class="ov-val">
                <span class="status-badge <?= e(payment_status_badge($paymentStatus)) ?>" id="jsPaymentStatusBadge">
                    <?= e(payment_status_label($paymentStatus)) ?>
                </span>
            </strong>
        </div>
        <?php if ($paymentStatus === 'paid' && !empty($order['paid_at'])): ?>
            <div class="overview-item">
                <span class="ov-label">THỜI GIAN THANH TOÁN:</span>
                <strong class="ov-val"><?= e(format_vn_datetime((string)$order['paid_at'])) ?></strong>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($isSePay): ?>
        <div class="sepay-status-box sepay-state-<?= e($paymentStatus) ?>" id="jsSepayStatusBox">
            <?php if ($paymentStatus === 'paid'): ?>
                <h3>Đã xác nhận thanh toán trực tuyến SePay</h3>
                <p>
                    Giao dịch đã được xác nhận thành công.
                    <?php if (!empty($order['sepay_transaction_id'])): ?>
                        Mã giao dịch SePay: <strong><?= e($order['sepay_transaction_id']) ?></strong>.
                    <?php endif; ?>
                    <?php if (!empty($order['paid_at'])): ?>
                        Thời gian thanh toán: <strong><?= e(date('H:i:s d/m/Y', strtotime((string)$order['paid_at']))) ?></strong>.
                    <?php endif; ?>
                </p>
            <?php elseif ($paymentStatus === 'expired'): ?>
                <h3>Đơn hàng đã hết thời gian thanh toán</h3>
                <p>Đơn hàng SePay không nhận được thanh toán trong vòng 15 phút nên đã tự động hủy và hoàn lại số lượng tồn kho. Vui lòng đặt đơn hàng mới nếu bạn vẫn muốn mua sản phẩm.</p>
            <?php else: ?>
                <div class="sepay-pending-head">
                    <div>
                        <h3>Chờ thanh toán qua cổng SePay / VietQR</h3>
                        <p id="jsSepayPollHint">Trang đang tự động kiểm tra trạng thái thanh toán mỗi 2,5 giây...</p>
                    </div>
                    <?php if ($expiresTs > $nowTs): ?>
                        <div class="sepay-countdown-pill">
                            <span>Còn lại:</span>
                            <strong id="jsSepayCountdown">--:--</strong>
                        </div>
                    <?php endif; ?>
                </div>
                <?php if ($canRetry): ?>
                    <form method="post" action="<?= url('thanh-toan/sepay') ?>" id="jsSepayRetryForm" style="margin-top:14px;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                        <button type="submit" class="btn-teal">Thanh toán lại qua SePay</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php elseif ($order['payment_method'] === 'bank_transfer'): ?>
        <div class="bank-info-box">
            <h3>Thông tin chuyển khoản ngân hàng</h3>
            <p>Vui lòng chuyển khoản đúng số tiền <strong><?= format_vnd((int)$order['total']) ?></strong> với nội dung: <strong>MAPU <?= e(ltrim($order['order_code'], '#')) ?></strong></p>
            <ul>
                <li><strong>Ngân hàng:</strong> Vietcombank – Chi nhánh Hà Nội</li>
                <li><strong>Chủ tài khoản:</strong> CONG TY GIAY DEP MAPU</li>
                <li><strong>Số tài khoản:</strong> 1028 7152 8799</li>
            </ul>
        </div>
    <?php endif; ?>

    <h2 class="order-detail-heading">Chi tiết đơn hàng</h2>
    <table class="order-detail-table">
        <thead>
            <tr>
                <th>SẢN PHẨM</th>
                <th class="text-right">TỔNG</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $it): ?>
                <tr>
                    <td>
                        <?= e($it['product_name']) ?>
                        <?php if ($it['color_name'] || $it['size_label']): ?>
                            - <?= e(trim($it['color_name'] . ($it['color_name'] && $it['size_label'] ? ', ' : '') . $it['size_label'])) ?>
                        <?php endif; ?>
                        <strong>&times; <?= (int)$it['quantity'] ?></strong>
                    </td>
                    <td class="text-right price-green"><?= format_vnd((int)$it['line_total']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <th>TỔNG SỐ PHỤ:</th>
                <td class="text-right price-green"><?= format_vnd((int)$order['subtotal']) ?></td>
            </tr>
            <?php if ((int)$order['discount_amount'] > 0): ?>
                <tr>
                    <th>GIẢM GIÁ (<?= e($order['coupon_code']) ?>):</th>
                    <td class="text-right">-<?= format_vnd((int)$order['discount_amount']) ?></td>
                </tr>
            <?php endif; ?>
            <tr>
                <th>PHƯƠNG THỨC THANH TOÁN:</th>
                <td class="text-right"><?= e(payment_method_label($order['payment_method'])) ?></td>
            </tr>
            <tr>
                <th>TỔNG CỘNG:</th>
                <td class="text-right price-green"><strong><?= format_vnd((int)$order['total']) ?></strong></td>
            </tr>
        </tfoot>
    </table>

    <div class="order-received-actions">
        <a href="<?= url('san-pham') ?>" class="btn-teal">Tiếp tục mua sắm</a>
        <?php if ($user): ?>
            <a href="<?= url('tai-khoan/don-hang') ?>" class="btn-outline">Xem lịch sử đơn hàng</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($isSePay && $paymentStatus === 'unpaid'): ?>
<script>
(function () {
    var orderCode = <?= json_encode((string)$order['order_code'], JSON_UNESCAPED_UNICODE) ?>;
    var statusUrl = <?= json_encode(url('api/payment-status') . '?order=' . rawurlencode((string)$order['order_code'])) ?>;
    var remainingSec = <?= max(0, $expiresTs > 0 ? ($expiresTs - $nowTs) : 0) ?>;

    var countdownEl = document.getElementById('jsSepayCountdown');
    var payBadgeEl  = document.getElementById('jsPaymentStatusBadge');
    var ordBadgeEl  = document.getElementById('jsOrderStatusBadge');
    var boxEl       = document.getElementById('jsSepayStatusBox');
    var bannerEl    = document.getElementById('jsOrderBanner');

    var pollTimer = null;
    var countdownTimer = null;
    var stopped = false;

    function formatMMSS(sec) {
        var s = Math.max(0, Math.floor(sec));
        var m = Math.floor(s / 60);
        var r = s % 60;
        return String(m).padStart(2, '0') + ':' + String(r).padStart(2, '0');
    }

    function stopAll() {
        stopped = true;
        if (pollTimer) clearInterval(pollTimer);
        if (countdownTimer) clearInterval(countdownTimer);
    }

    function applyPaidUI(data) {
        stopAll();
        if (payBadgeEl) {
            payBadgeEl.className = 'status-badge badge-pay-paid';
            payBadgeEl.textContent = 'Đã thanh toán';
        }
        if (ordBadgeEl && data.order_status_label) {
            ordBadgeEl.className = 'status-badge ' + (data.order_status_badge || 'badge-processing');
            ordBadgeEl.textContent = data.order_status_label;
        }
        if (bannerEl) {
            bannerEl.className = 'order-thanks-msg';
            bannerEl.innerHTML = 'Thanh toán thành công qua SePay! Đơn hàng <strong>' + orderCode + '</strong> của bạn đã được xác nhận và đang được xử lý.';
        }
        if (boxEl) {
            boxEl.className = 'sepay-status-box sepay-state-paid';
            var extra = '';
            if (data.sepay_transaction_id) {
                extra += ' Mã giao dịch SePay: <strong>' + String(data.sepay_transaction_id).replace(/[<>&"]/g, '') + '</strong>.';
            }
            if (data.paid_at) {
                extra += ' Thời gian thanh toán: <strong>' + String(data.paid_at).replace(/[<>&"]/g, '') + '</strong>.';
            }
            boxEl.innerHTML = '<h3>Đã xác nhận thanh toán trực tuyến SePay</h3><p>Giao dịch đã được xác nhận thành công.' + extra + '</p>';
        }
    }

    function applyExpiredUI(data) {
        stopAll();
        if (payBadgeEl) {
            payBadgeEl.className = 'status-badge badge-pay-expired';
            payBadgeEl.textContent = 'Hết hạn';
        }
        if (ordBadgeEl) {
            ordBadgeEl.className = 'status-badge badge-cancelled';
            ordBadgeEl.textContent = (data && data.order_status_label) || 'Đã hủy';
        }
        if (bannerEl) {
            bannerEl.className = 'order-alert-msg order-alert-error';
            bannerEl.innerHTML = 'Đơn hàng <strong>' + orderCode + '</strong> đã hết hạn thanh toán sau 15 phút và được tự động hủy (tồn kho đã hoàn lại).';
        }
        if (boxEl) {
            boxEl.className = 'sepay-status-box sepay-state-expired';
            boxEl.innerHTML = '<h3>Đơn hàng đã hết thời gian thanh toán</h3><p>Đơn hàng SePay không nhận được thanh toán trong vòng 15 phút nên đã tự động hủy và hoàn lại số lượng tồn kho. Vui lòng đặt đơn hàng mới nếu bạn vẫn muốn mua sản phẩm.</p>';
        }
    }

    async function checkStatus() {
        if (stopped) return;
        try {
            var res = await fetch(statusUrl, { credentials: 'same-origin', cache: 'no-store' });
            if (!res.ok) return;
            var data = await res.json();
            if (data.payment_status === 'paid') {
                applyPaidUI(data);
            } else if (data.payment_status === 'expired' || data.order_status === 'cancelled') {
                applyExpiredUI(data);
            }
        } catch (e) {
            // Bỏ qua lỗi mạng tạm thời, thử lại ở chu kỳ tiếp theo
        }
    }

    if (countdownEl) {
        countdownEl.textContent = formatMMSS(remainingSec);
        countdownTimer = setInterval(function () {
            remainingSec -= 1;
            if (remainingSec <= 0) {
                countdownEl.textContent = '00:00';
                clearInterval(countdownTimer);
                checkStatus();
            } else {
                countdownEl.textContent = formatMMSS(remainingSec);
            }
        }, 1000);
    }

    pollTimer = setInterval(checkStatus, 2500);
    checkStatus();
})();
</script>
<?php endif; ?>

<?php require __DIR__ . '/../layout/trust-strip.php'; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
