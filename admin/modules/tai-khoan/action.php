<?php
/**
 * Xử lý POST cho Module Tài khoản & Phân quyền
 */
if ($act === 'create_user') {
    if (!is_admin($pdo)) {
        flash_set('error', 'Chỉ Quản trị viên mới được thêm tài khoản và phân quyền.');
        redirect('quan-tri');
    }
    $username = trim((string)($_POST['username'] ?? ''));
    $email    = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $first    = trim((string)($_POST['first_name'] ?? ''));
    $last     = trim((string)($_POST['last_name'] ?? ''));
    $role     = in_array($_POST['role'] ?? 'customer', ['admin', 'customer'], true) ? $_POST['role'] : 'customer';

    if ($username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        flash_set('error', 'Vui lòng nhập tên đăng nhập, email hợp lệ và mật khẩu từ 6 ký tự trở lên.');
    } else {
        $chk = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $chk->execute([$username, $email]);
        if ($chk->fetch()) {
            flash_set('error', 'Tên đăng nhập hoặc email đã tồn tại.');
        } else {
            $pdo->prepare("INSERT INTO users (username, email, password_hash, first_name, last_name, display_name, role) VALUES (?, ?, ?, ?, ?, ?, ?)")
                ->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), $first, $last, trim("$first $last") ?: $username, $role]);
            flash_set('success', 'Đã tạo tài khoản "' . $username . '" với vai trò ' . role_label($role) . '.');
        }
    }
    redirect('quan-tri/tai-khoan');
}

if ($act === 'update_user_role') {
    if (!is_admin($pdo)) {
        if ($isAjax) {
            $sendAdminJson(['ok' => false, 'message' => 'Chỉ Quản trị viên mới được thay đổi phân quyền.'], 403);
        }
        flash_set('error', 'Chỉ Quản trị viên mới được thay đổi phân quyền.');
        redirect('quan-tri');
    }
    $uid  = (int)($_POST['id'] ?? 0);
    $role = in_array($_POST['role'] ?? 'customer', ['admin', 'customer'], true) ? $_POST['role'] : 'customer';
    $me   = current_admin($pdo);
    if ($me && (int)$me['id'] === $uid && $role !== 'admin') {
        if ($isAjax) {
            $sendAdminJson(['ok' => false, 'message' => 'Không thể tự hạ quyền của chính tài khoản đang đăng nhập.'], 400);
        }
        flash_set('error', 'Không thể tự hạ quyền của chính tài khoản đang đăng nhập.');
    } else {
        $pdo->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$role, $uid]);
        if ($isAjax) {
            $sendAdminJson([
                'ok'          => true,
                'message'     => 'Đã cập nhật phân quyền thành ' . role_label($role) . '.',
                'role'        => $role,
                'label'       => role_label($role),
                'badge_class' => role_badge_class($role),
            ]);
        }
        flash_set('success', 'Đã cập nhật vai trò người dùng thành ' . role_label($role) . '.');
    }
    redirect('quan-tri/tai-khoan');
}

if ($act === 'delete_user') {
    if (!is_admin($pdo)) {
        flash_set('error', 'Chỉ Quản trị viên mới được xóa tài khoản.');
        redirect('quan-tri');
    }
    $uid = (int)($_POST['id'] ?? 0);
    $me  = current_admin($pdo);
    if ($me && (int)$me['id'] === $uid) {
        flash_set('error', 'Không thể xóa tài khoản đang đăng nhập.');
    } else {
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$uid]);
        flash_set('success', 'Đã xóa tài khoản.');
    }
    redirect('quan-tri/tai-khoan');
}
