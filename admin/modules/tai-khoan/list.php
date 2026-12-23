<?php
/**
 * Danh sách Tài khoản người dùng & Phân quyền nhanh
 */
$users = $pdo->query("SELECT * FROM users ORDER BY id ASC")->fetchAll();
?>
<div class="adm-card">
    <div class="adm-card-head">
        <h2>Danh sách người dùng (<?= count($users) ?>)</h2>
        <a href="<?= url('quan-tri/tai-khoan?action=add') ?>" class="adm-btn adm-btn-primary">+ Thêm tài khoản</a>
    </div>
    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead><tr><th>Tên đăng nhập</th><th>Họ tên</th><th>Email</th><th>Phân quyền</th><th style="width:110px;">Thao tác</th></tr></thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td>
                            <strong><?= e($u['username']) ?></strong><br>
                            <span class="badge js-role-badge <?= role_badge_class($u['role']) ?>"><?= e(role_label($u['role'])) ?></span>
                        </td>
                        <td><?= e(trim($u['first_name'] . ' ' . $u['last_name']) ?: '—') ?></td>
                        <td><?= e($u['email']) ?></td>
                        <td>
                            <form method="post" action="<?= url('quan-tri/tai-khoan') ?>" class="js-adm-autosave-form" data-autosave-type="user_role" style="display:inline-flex;gap:6px;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="admin_action" value="update_user_role">
                                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                <select name="role" class="adm-autosave-select js-adm-autosave-field" data-prev="<?= e($u['role']) ?>" <?= (int)$u['id'] === (int)$adminUser['id'] ? 'disabled title="Không thể tự hạ quyền tài khoản đang đăng nhập"' : '' ?>>
                                    <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Quản trị viên</option>
                                    <option value="customer" <?= $u['role'] === 'customer' ? 'selected' : '' ?>>Khách hàng</option>
                                </select>
                            </form>
                        </td>
                        <td>
                            <?php if ((int)$u['id'] !== (int)$adminUser['id']): ?>
                                <form method="post" action="<?= url('quan-tri/tai-khoan') ?>" onsubmit="return confirm('Xóa tài khoản này?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="admin_action" value="delete_user">
                                    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                    <button type="submit" class="adm-btn adm-btn-danger adm-btn-sm">Xóa</button>
                                </form>
                            <?php else: ?>
                                <span style="color:var(--adm-muted);font-size:12px;">Đang dùng</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
