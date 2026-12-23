<?php
/**
 * Xử lý POST cho Module Liên hệ
 */
if ($act === 'delete_contact') {
    $pdo->prepare("DELETE FROM contacts WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
    flash_set('success', 'Đã xóa tin nhắn liên hệ.');
    redirect('quan-tri/lien-he');
}
