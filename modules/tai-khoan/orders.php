<?php
expireUnpaidSePayOrders($pdo);

$oStmt = $pdo->prepare("
    SELECT o.*, (SELECT SUM(quantity) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
    FROM orders o
    WHERE o.user_id = ? OR o.customer_email = ?
    ORDER BY o.created_at DESC, o.id DESC
");
$oStmt->execute([$user['id'], $user['email']]);
$orders = $oStmt->fetchAll();
?>
<?php if (empty($orders)): ?>
    <p class="muted">Bạn chưa có đơn hàng nào.</p>
    <a href="<?= url('san-pham') ?>" class="btn-teal" style="margin-top:12px;">Mua sắm ngay</a>
<?php else: ?>
    <div class="table-responsive">
        <table class="acc-orders-table">
            <thead>
                <tr>
                    <th>ĐƠN HÀNG</th>
                    <th>NGÀY</th>
                    <th>TRẠNG THÁI</th>
                    <th>THANH TOÁN</th>
                    <th>TỔNG</th>
                    <th>HÀNH ĐỘNG</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                    <?php
                        $pStatus = (string)($o['payment_status'] ?? 'unpaid');
                        $canRetry = sepay_can_retry_payment($o);
                    ?>
                    <tr>
                        <td><strong><?= e($o['order_code']) ?></strong></td>
                        <td><?= e(format_vn_date($o['created_at'])) ?></td>
                        <td>
                            <span class="status-badge <?= e(order_status_badge($o['status'])) ?>">
                                <?= e(order_status_label($o['status'])) ?>
                            </span>
                        </td>
                        <td>
                            <span class="status-badge <?= e(payment_status_badge($pStatus)) ?>">
                                <?= e(payment_status_label($pStatus)) ?>
                            </span>
                            <div style="font-size:12px;color:#6b7280;margin-top:4px;">
                                <?= e(payment_method_label($o['payment_method'])) ?>
                            </div>
                        </td>
                        <td>
                            <span class="price-green"><?= format_vnd((int)$o['total']) ?></span>
                        </td>
                        <td>
                            <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                <a href="<?= url('dat-hang-thanh-cong?id=' . (int)$o['id']) ?>" class="btn-view-order">
                                    <span>Xem</span>
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                </a>
                                <?php if ($canRetry): ?>
                                    <form method="post" action="<?= url('thanh-toan/sepay') ?>" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                                        <button type="submit" class="btn-pay-retry-sm">Thanh toán lại</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
