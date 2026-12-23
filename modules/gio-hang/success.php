<?php
/**
 * Module Giỏ hàng: Đặt hàng thành công & Xem chi tiết đơn hàng
 */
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

$pageTitle = 'Đơn hàng đã nhận ' . $order['order_code'] . ' | ' . SITE_NAME;
require __DIR__ . '/../layout/header.php';
?>

<div class="container order-received-page">
    <p class="order-thanks-msg">Cảm ơn bạn. Đơn hàng của bạn đã được nhận.</p>

    <div class="order-overview-card">
        <div class="overview-item">
            <span class="ov-label">MÃ ĐƠN HÀNG:</span>
            <strong class="ov-val"><?= e(ltrim($order['order_code'], '#')) ?></strong>
        </div>
        <div class="overview-item">
            <span class="ov-label">NGÀY:</span>
            <strong class="ov-val"><?= e(format_vn_date($order['created_at'])) ?></strong>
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
    </div>

    <?php if ($order['payment_method'] === 'bank_transfer'): ?>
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

<?php require __DIR__ . '/../layout/trust-strip.php'; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
