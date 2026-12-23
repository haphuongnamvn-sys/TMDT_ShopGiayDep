<?php
/**
 * Xử lý POST cho Module Mã giảm giá
 */
if ($act === 'save_coupon') {
    $code = strtoupper(trim((string)($_POST['code'] ?? '')));
    $type = in_array($_POST['discount_type'] ?? 'percent', ['percent', 'fixed'], true) ? $_POST['discount_type'] : 'percent';
    $val  = max(1, (int)($_POST['discount_value'] ?? 10));
    $min  = max(0, (int)($_POST['min_order'] ?? 0));
    if ($code !== '') {
        $chk = $pdo->prepare("SELECT id FROM coupons WHERE code = ? LIMIT 1");
        $chk->execute([$code]);
        if ($chk->fetch()) {
            flash_set('error', 'Mã giảm giá "' . $code . '" đã tồn tại.');
        } else {
            $pdo->prepare("INSERT INTO coupons (code, discount_type, discount_value, min_order, is_active) VALUES (?, ?, ?, ?, 1)")
                ->execute([$code, $type, $val, $min]);
            flash_set('success', 'Đã tạo mã giảm giá ' . $code . '.');
        }
    }
    redirect('quan-tri/ma-giam-gia');
}

if ($act === 'delete_coupon') {
    $pdo->prepare("DELETE FROM coupons WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
    flash_set('success', 'Đã xóa mã giảm giá.');
    redirect('quan-tri/ma-giam-gia');
}
