<?php
/**
 * Xử lý POST cho Module Đơn hàng
 */
if ($act === 'update_order_status') {
    $id = (int)($_POST['id'] ?? 0);
    $status = (string)($_POST['status'] ?? 'processing');
    if (in_array($status, ['on_hold', 'processing', 'shipping', 'completed', 'cancelled'], true)) {
        $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$status, $id]);
        if ($isAjax) {
            $onHoldCnt = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'on_hold'")->fetchColumn();
            $sendAdminJson([
                'ok'            => true,
                'message'       => 'Đã cập nhật trạng thái đơn hàng.',
                'status'        => $status,
                'label'         => order_status_label($status),
                'badge_class'   => order_status_badge($status),
                'on_hold_count' => $onHoldCnt,
            ]);
        }
        flash_set('success', 'Đã cập nhật trạng thái đơn hàng.');
    } elseif ($isAjax) {
        $sendAdminJson(['ok' => false, 'message' => 'Trạng thái đơn hàng không hợp lệ.'], 400);
    }
    redirect('quan-tri/don-hang');
}
