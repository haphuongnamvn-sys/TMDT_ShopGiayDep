<?php
/**
 * Module Quản trị: Tài khoản & Phân quyền
 */
$isUserForm = (($_GET['action'] ?? '') === 'add');
if ($isUserForm) {
    require __DIR__ . '/form.php';
} else {
    require __DIR__ . '/list.php';
}
