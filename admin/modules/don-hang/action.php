<?php
/**
 * Xử lý POST cho Module Đơn hàng
 */
if ($act === 'update_order_status') {
    $id = (int)($_POST['id'] ?? 0);
    $status = (string)($_POST['status'] ?? 'processing');
    $allowedStatuses = ['on_hold', 'processing', 'shipping', 'completed', 'cancelled'];

    $failOrderUpdate = function (string $msg, int $httpCode = 400) use ($isAjax, $sendAdminJson): void {
        if ($isAjax) {
            $sendAdminJson(['ok' => false, 'message' => $msg], $httpCode);
        }
        flash_set('error', $msg);
        redirect('quan-tri/don-hang');
    };

    if (!in_array($status, $allowedStatuses, true)) {
        $failOrderUpdate('Trạng thái đơn hàng không hợp lệ.', 400);
    }

    $stockRestored = false;
    $stockDeducted = false;
    $newPaymentStatus = 'unpaid';
    $successMsg = 'Đã cập nhật trạng thái đơn hàng.';

    try {
        $pdo->beginTransaction();

        // Khóa dòng đơn hàng (FOR UPDATE) để chống hoàn/trừ tồn kho trùng lặp khi thao tác nhanh
        $ordStmt = $pdo->prepare("
            SELECT id, order_code, payment_method, status, payment_status, paid_at
            FROM orders
            WHERE id = ?
            LIMIT 1
            FOR UPDATE
        ");
        $ordStmt->execute([$id]);
        $order = $ordStmt->fetch();

        if (!$order) {
            $pdo->rollBack();
            $failOrderUpdate('Không tìm thấy đơn hàng cần cập nhật.', 404);
        }

        $prevStatus           = (string)($order['status'] ?? '');
        $paymentMethod        = (string)($order['payment_method'] ?? '');
        $currentPaymentStatus = (string)($order['payment_status'] ?? 'unpaid');
        $newPaymentStatus     = $currentPaymentStatus;

        // Chặn đổi đơn SePay / VietQR sang Đã hoàn thành khi chưa thanh toán
        if ($status === 'completed' && $paymentMethod === 'sepay' && $currentPaymentStatus !== 'paid') {
            $pdo->rollBack();
            $failOrderUpdate(
                'Không thể chuyển đơn SePay / VietQR (' . $order['order_code'] . ') sang Đã hoàn thành khi chưa ở trạng thái Đã thanh toán.',
                400
            );
        }

        // Chặn mở lại đơn SePay đã hết hạn thanh toán (đã tự động hủy & hoàn kho)
        if ($prevStatus === 'cancelled' && $status !== 'cancelled' && $currentPaymentStatus === 'expired') {
            $pdo->rollBack();
            $failOrderUpdate(
                'Không thể khôi phục đơn SePay (' . $order['order_code'] . ') đã quá hạn thanh toán.',
                400
            );
        }

        // 1. Khi chuyển sang Hủy (từ trạng thái chưa hủy) -> Hoàn trả tồn kho cho product_variants & products
        if ($prevStatus !== 'cancelled' && $status === 'cancelled') {
            $itemsStmt = $pdo->prepare("SELECT product_id, variant_id, quantity FROM order_items WHERE order_id = ?");
            $itemsStmt->execute([$id]);
            $orderItems = $itemsStmt->fetchAll();

            $restoreVariant = $pdo->prepare("UPDATE product_variants SET stock = stock + ? WHERE id = ?");
            $restoreProduct = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");

            foreach ($orderItems as $it) {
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
            $stockRestored = true;
        }

        // 2. Khi khôi phục đơn từ Đã hủy sang trạng thái khác -> Kiểm tra & trừ lại tồn kho (chống hoàn trùng nếu hủy lại)
        if ($prevStatus === 'cancelled' && $status !== 'cancelled') {
            $itemsStmt = $pdo->prepare("SELECT product_id, variant_id, product_name, quantity FROM order_items WHERE order_id = ?");
            $itemsStmt->execute([$id]);
            $orderItems = $itemsStmt->fetchAll();

            $chkVarStock  = $pdo->prepare("SELECT stock FROM product_variants WHERE id = ? LIMIT 1 FOR UPDATE");
            $chkProdStock = $pdo->prepare("SELECT stock FROM products WHERE id = ? LIMIT 1 FOR UPDATE");

            foreach ($orderItems as $it) {
                $qty = max(0, (int)($it['quantity'] ?? 0));
                if ($qty <= 0) {
                    continue;
                }
                if (!empty($it['variant_id'])) {
                    $chkVarStock->execute([(int)$it['variant_id']]);
                    $liveStock = (int)$chkVarStock->fetchColumn();
                } elseif (!empty($it['product_id'])) {
                    $chkProdStock->execute([(int)$it['product_id']]);
                    $liveStock = (int)$chkProdStock->fetchColumn();
                } else {
                    continue;
                }

                if ($liveStock < $qty) {
                    $pdo->rollBack();
                    $failOrderUpdate(
                        'Không thể khôi phục đơn đã hủy vì sản phẩm "' . ($it['product_name'] ?? '') . '" chỉ còn ' . $liveStock . ' sản phẩm trong kho.',
                        400
                    );
                }
            }

            $decVariant = $pdo->prepare("UPDATE product_variants SET stock = CASE WHEN stock >= ? THEN stock - ? ELSE 0 END WHERE id = ?");
            $decProduct = $pdo->prepare("UPDATE products SET stock = CASE WHEN stock >= ? THEN stock - ? ELSE 0 END WHERE id = ?");

            foreach ($orderItems as $it) {
                $qty = max(0, (int)($it['quantity'] ?? 0));
                if ($qty <= 0) {
                    continue;
                }
                if (!empty($it['variant_id'])) {
                    $decVariant->execute([$qty, $qty, (int)$it['variant_id']]);
                }
                if (!empty($it['product_id'])) {
                    $decProduct->execute([$qty, $qty, (int)$it['product_id']]);
                }
            }
            $stockDeducted = true;
        }

        // 3. Cập nhật trạng thái đơn hàng & đồng bộ thanh toán COD/chuyển khoản khi hoàn thành
        if ($status === 'completed' && in_array($paymentMethod, ['cod', 'bank_transfer'], true)) {
            $pdo->prepare("
                UPDATE orders
                SET status = ?,
                    payment_status = 'paid',
                    paid_at = COALESCE(paid_at, NOW())
                WHERE id = ?
            ")->execute([$status, $id]);
            $newPaymentStatus = 'paid';
            $successMsg = $stockDeducted
                ? 'Đã khôi phục đơn, trừ lại tồn kho và đồng bộ trạng thái Đã thanh toán.'
                : 'Đã cập nhật đơn sang Đã hoàn thành và đồng bộ trạng thái Đã thanh toán.';
        } else {
            $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$status, $id]);
            if ($stockRestored) {
                $successMsg = 'Đã hủy đơn hàng và hoàn trả tồn kho.';
            } elseif ($stockDeducted) {
                $successMsg = 'Đã khôi phục đơn hàng và trừ lại tồn kho.';
            } elseif ($prevStatus === 'cancelled' && $status === 'cancelled') {
                $successMsg = 'Đơn hàng đã ở trạng thái Đã hủy trước đó.';
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $failOrderUpdate('Có lỗi khi cập nhật trạng thái đơn hàng, vui lòng thử lại.', 500);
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
