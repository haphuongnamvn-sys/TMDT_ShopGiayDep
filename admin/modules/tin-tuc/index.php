<?php
/**
 * Module Quản trị: Tin tức
 */
$newsAction = (string)($_GET['action'] ?? '');
if (in_array($newsAction, ['add', 'add_post'], true)) {
    require __DIR__ . '/form.php';
} else {
    require __DIR__ . '/list.php';
}
