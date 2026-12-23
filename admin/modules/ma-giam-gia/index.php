<?php
/**
 * Module Quản trị: Mã giảm giá
 */
$couponAction = (string)($_GET['action'] ?? '');
if (in_array($couponAction, ['add', 'add_coupon'], true)) {
    require __DIR__ . '/form.php';
} else {
    require __DIR__ . '/list.php';
}
