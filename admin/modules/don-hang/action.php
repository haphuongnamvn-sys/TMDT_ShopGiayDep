<?php
/**
 * Xử lý POST cho Module Đơn hàng
 */
if ($act === 'update_order_status') {
    $id = (int)($_POST['id'] ?? 0);
    $status = (string)($_POST['status'] ?? 'processing');
    $allowedStatuses = ['on_hold', 'processing', 'shipping', 'completed', 'cancelled'];

    if (!in_array($status, $allowedStatuses, true)) {
        if ($isAjax) {
            $sendAdminJson(['ok' => false, 'message' => 'Trạng thái đơn hàng không hợp lệ.'], 400);
        }
        flash_set('error', 'Trạng thái đơn hàng không hợp lệ.');
        redirect('quan-tri/don-hang');
    }

    $ordStmt = $pdo->prepare("SELECT id, order_code, payment_method, status, payment_status, paid_at FROM orders WHERE id = ? LIMIT 1");
    $ordStmt->execute([$id]);
    $order = $ordStmt->fetch();

    if (!$order) {
        if ($isAjax) {
            $sendAdminJson(['ok' => false, 'message' => 'Không tìm thấy đơn hàng cần cập nhật.'], 404);
        }
        flash_set('error', 'Không tìm thấy đơn hàng cần cập nhật.');
        redirect('quan-tri/don-hang');
    }

    $paymentMethod = (string)($order['payment_method'] ?? '');
    $currentPaymentStatus = (string)($order['payment_status'] ?? 'unpaid');

    // Chặn đổi đơn SePay / VietQR sang Đã hoàn thành khi chưa thanh toán
    if ($status === 'completed' && $paymentMethod === 'sepay' && $currentPaymentStatus !== 'paid') {
        $warnMsg = 'Không thể chuyển đơn SePay / VietQR (' . $order['order_code'] . ') sang Đã hoàn thành khi chưa ở trạng thái Đã thanh toán.';
        if ($isAjax) {
            $sendAdminJson(['ok' => false, 'message' => $warnMsg], 400);
        }
        flash_set('error', $warnMsg);
        redirect('quan-tri/don-hang');
    }

    // Tự động đồng bộ trạng thái thanh toán cho đơn COD / Chuyển khoản trực tiếp khi chuyển sang Đã hoàn thành
    $newPaymentStatus = $currentPaymentStatus;
    if ($status === 'completed' && in_array($paymentMethod, ['cod', 'bank_transfer'], true)) {
        $pdo->prepare("
            UPDATE orders
            SET status = ?,
                payment_status = 'paid',
                paid_at = COALESCE(paid_at, NOW())
            WHERE id = ?
        ")->execute([$status, $id]);
        $newPaymentStatus = 'paid';
        $successMsg = 'Đã cập nhật đơn sang Đã hoàn thành và đồng bộ trạng thái Đã thanh toán.';
    } else {
        $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$status, $id]);
        $successMsg = 'Đã cập nhật trạng thái đơn hàng.';
    }

    if ($isAjax) {
        $onHoldCnt = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'on_hold'")->fetchColumn();
        $sendAdminJson([
            'ok'                  => true,
            'message'             => $successMsg,
            'status'              => $status,
            'label'               => order_status_label($status),
            'badge_class'         => order_status_badge($status),
            'payment_status'      => $newPaymentStatus,
            'payment_label'       => payment_status_label($newPaymentStatus),
            'payment_badge_class' => payment_status_badge($newPaymentStatus),
            'on_hold_count'       => $onHoldCnt,
        ]);
    }
    flash_set('success', $successMsg);
    redirect('quan-tri/don-hang');
}
