<?php
/**
 * Module Quản trị: Danh sách & Cập nhật Đơn hàng
 */
expireUnpaidSePayOrders($pdo);

$stFilter = (string)($_GET['status'] ?? '');
$oWhere = $stFilter !== '' ? "WHERE status = ?" : "";
$oStmt = $pdo->prepare("SELECT * FROM orders $oWhere ORDER BY created_at DESC, id DESC");
$oStmt->execute($stFilter !== '' ? [$stFilter] : []);
$orders = $oStmt->fetchAll();
?>
<div class="adm-card">
    <div class="adm-card-head">
        <h2>Danh sách đơn hàng (<?= count($orders) ?>)</h2>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="<?= url('quan-tri/don-hang') ?>" class="adm-btn adm-btn-sm <?= $stFilter === '' ? 'adm-btn-primary' : '' ?>">Tất cả</a>
            <a href="<?= url('quan-tri/don-hang?status=on_hold') ?>" class="adm-btn adm-btn-sm <?= $stFilter === 'on_hold' ? 'adm-btn-primary' : '' ?>">Tạm giữ</a>
            <a href="<?= url('quan-tri/don-hang?status=processing') ?>" class="adm-btn adm-btn-sm <?= $stFilter === 'processing' ? 'adm-btn-primary' : '' ?>">Đang xử lý</a>
            <a href="<?= url('quan-tri/don-hang?status=completed') ?>" class="adm-btn adm-btn-sm <?= $stFilter === 'completed' ? 'adm-btn-primary' : '' ?>">Đã hoàn thành</a>
        </div>
    </div>
    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead><tr><th>Đơn hàng</th><th style="white-space:nowrap;">Thời gian đặt</th><th>Thanh toán</th><th style="white-space:nowrap;">Tổng tiền</th><th>Trạng thái</th><th>Cập nhật</th></tr></thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                    <?php $pStatus = (string)($o['payment_status'] ?? 'unpaid'); ?>
                    <tr>
                        <td>
                            <strong><?= e($o['order_code']) ?> <?= e($o['customer_name']) ?></strong><br>
                            <small style="color:var(--adm-muted);"><?= e($o['customer_email']) ?> &middot; <?= e($o['customer_phone']) ?></small>
                        </td>
                        <td style="white-space:nowrap;">
                            <div><?= e(format_vn_date($o['created_at'])) ?></div>
                            <div style="font-size:12px;color:#64748b;margin-top:2px;"><?= e(format_vn_time($o['created_at'])) ?></div>
                        </td>
                        <td>
                            <div><?= e(payment_method_label($o['payment_method'])) ?></div>
                            <div style="margin-top:4px;display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                                <span class="badge js-payment-badge <?= e(payment_status_badge($pStatus)) ?>">
                                    <?= e(payment_status_label($pStatus)) ?>
                                </span>
                                <?php if (!empty($o['sepay_transaction_id'])): ?>
                                    <small style="color:var(--adm-muted);">GD: <?= e($o['sepay_transaction_id']) ?></small>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td><strong><?= format_vnd((int)$o['total']) ?></strong></td>
                        <td><span class="badge js-order-badge <?= order_status_badge($o['status']) ?>"><?= e(order_status_label($o['status'])) ?></span></td>
                        <td>
                            <form method="post" action="<?= url('quan-tri/don-hang') ?>" class="js-adm-autosave-form" data-autosave-type="order_status" style="display:flex;gap:8px;align-items:center;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="admin_action" value="update_order_status">
                                <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
                                <select name="status" class="adm-autosave-select js-adm-autosave-field" data-prev="<?= e($o['status']) ?>">
                                    <?php foreach (['on_hold','processing','shipping','completed','cancelled'] as $st): ?>
                                        <option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>><?= e(order_status_label($st)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <a href="<?= url('dat-hang-thanh-cong?id=' . (int)$o['id']) ?>" target="_blank" class="adm-btn adm-btn-sm">Chi tiết</a>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
