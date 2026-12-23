<?php
/**
 * Module Quản trị: Tin nhắn Liên hệ từ khách hàng
 */
$contacts = $pdo->query("SELECT * FROM contacts ORDER BY created_at DESC LIMIT 50")->fetchAll();
$pdo->exec("UPDATE contacts SET is_read = 1 WHERE is_read = 0");
?>
<div class="adm-card">
    <div class="adm-card-head">
        <h2>Tin nhắn Liên hệ (<?= count($contacts) ?>)</h2>
    </div>
    <?php if (empty($contacts)): ?>
        <p style="color:var(--adm-muted);padding:12px 0;">Chưa có tin nhắn liên hệ nào từ khách hàng.</p>
    <?php else: ?>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th style="width:200px;">Người gửi</th><th style="width:220px;">Email / SĐT</th><th>Chủ đề &amp; Nội dung</th><th style="width:120px;">Ngày gửi</th><th style="width:90px;">Thao tác</th></tr></thead>
                <tbody>
                    <?php foreach ($contacts as $ct): ?>
                        <tr>
                            <td><strong><?= e($ct['full_name']) ?></strong></td>
                            <td>
                                <div><?= e($ct['email']) ?></div>
                                <?php if (!empty($ct['phone'])): ?>
                                    <small style="color:var(--adm-muted);"><?= e($ct['phone']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($ct['subject'])): ?>
                                    <div style="font-weight:600;color:var(--adm-teal-dark);margin-bottom:4px;"><?= e($ct['subject']) ?></div>
                                <?php endif; ?>
                                <div><?= nl2br(e($ct['message'])) ?></div>
                            </td>
                            <td><?= e(format_vn_date($ct['created_at'] ?? '')) ?></td>
                            <td>
                                <form method="post" action="<?= url('quan-tri/lien-he') ?>" onsubmit="return confirm('Xóa tin nhắn liên hệ này?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="admin_action" value="delete_contact">
                                    <input type="hidden" name="id" value="<?= (int)$ct['id'] ?>">
                                    <button type="submit" class="adm-btn adm-btn-danger adm-btn-sm">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
