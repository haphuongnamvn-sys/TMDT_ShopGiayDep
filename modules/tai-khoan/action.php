<?php
/**
 * Xử lý POST cho Module Tài khoản (Đăng nhập, Đăng ký, Hồ sơ, Đổi mật khẩu, Địa chỉ)
 */
if (!csrf_verify()) {
    flash_set('error', 'Phiên làm việc hết hạn, vui lòng thử lại.');
    redirect('tai-khoan');
}

$action = $_POST['form_action'] ?? '';

if ($action === 'login') {
    if (is_login_rate_limited($pdo)) {
        flash_set('error', 'Bạn đã nhập sai quá ' . MAX_LOGIN_ATTEMPTS . ' lần. Vui lòng thử lại sau ' . LOGIN_LOCKOUT_MINUTES . ' phút.');
        redirect('dang-nhap');
    }

    $identity = trim((string)($_POST['identity'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1");
    $stmt->execute([$identity, $identity]);
    $found = $stmt->fetch();

    if ($found && password_verify($password, $found['password_hash'])) {
        clear_failed_logins($pdo);
        login_user($found);
        cart_load_for_user($pdo, (int)$found['id']);
        if ($found['role'] === 'admin') {
            flash_set('success', 'Chào mừng ' . ($found['display_name'] ?: $found['username']) . ' (Quản trị viên) đến với trang Quản trị!');
            redirect('quan-tri');
        }
        flash_set('success', 'Chào mừng ' . ($found['display_name'] ?: $found['username']) . ' quay trở lại!');
        redirect('tai-khoan');
    } else {
        record_failed_login($pdo);
        flash_set('error', 'Tên đăng nhập / email hoặc mật khẩu không chính xác.');
        redirect('dang-nhap');
    }
}

if ($action === 'register') {
    $username = trim((string)($_POST['username'] ?? ''));
    $email    = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $first    = trim((string)($_POST['first_name'] ?? ''));
    $last     = trim((string)($_POST['last_name'] ?? ''));

    if ($username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        flash_set('error', 'Vui lòng nhập đầy đủ tên tài khoản, email hợp lệ và mật khẩu từ 6 ký tự trở lên.');
        redirect('dang-ky');
    }

    $chk = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $chk->execute([$username, $email]);
    if ($chk->fetch()) {
        flash_set('error', 'Tên đăng nhập hoặc email đã được sử dụng.');
        redirect('dang-ky');
    }

    $ins = $pdo->prepare("
        INSERT INTO users (username, email, password_hash, first_name, last_name, display_name, role)
        VALUES (?, ?, ?, ?, ?, ?, 'customer')
    ");
    $ins->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), $first, $last, trim("$first $last") ?: $username]);
    $newId = (int)$pdo->lastInsertId();
    $newUser = $pdo->query("SELECT * FROM users WHERE id = $newId")->fetch();
    login_user($newUser);
    flash_set('success', 'Đăng ký tài khoản thành công!');
    redirect('tai-khoan');
}

if ($user && $action === 'update_profile') {
    $first   = trim((string)($_POST['first_name'] ?? ''));
    $last    = trim((string)($_POST['last_name'] ?? ''));
    $display = trim((string)($_POST['display_name'] ?? ''));
    $email   = trim((string)($_POST['email'] ?? ''));

    if ($first === '' || $last === '' || $display === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash_set('error', 'Vui lòng nhập đầy đủ Tên, Họ, Tên hiển thị và Email hợp lệ.');
        redirect('tai-khoan/thong-tin');
    }

    $upd = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, display_name = ?, email = ? WHERE id = ?");
    $upd->execute([$first, $last, $display, $email, $user['id']]);
    flash_set('success', 'Đã cập nhật thông tin tài khoản thành công!');
    redirect('tai-khoan/thong-tin');
}

if ($user && $action === 'change_password') {
    $curPass = (string)($_POST['current_password'] ?? '');
    $newPass = (string)($_POST['new_password'] ?? '');
    $cfmPass = (string)($_POST['confirm_password'] ?? '');

    if (!password_verify($curPass, $user['password_hash'])) {
        flash_set('error', 'Mật khẩu hiện tại không đúng.');
        redirect('tai-khoan/doi-mat-khau');
    }
    if (strlen($newPass) < 6) {
        flash_set('error', 'Mật khẩu mới phải có ít nhất 6 ký tự.');
        redirect('tai-khoan/doi-mat-khau');
    }
    if ($newPass !== $cfmPass) {
        flash_set('error', 'Xác nhận mật khẩu mới không khớp.');
        redirect('tai-khoan/doi-mat-khau');
    }

    $newHash = password_hash($newPass, PASSWORD_DEFAULT);
    $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([$newHash, $user['id']]);
    flash_set('success', 'Đã đổi mật khẩu thành công!');
    redirect('tai-khoan/doi-mat-khau');
}

if ($user && $action === 'update_address') {
    $phone   = trim((string)($_POST['phone'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));
    $city    = trim((string)($_POST['city'] ?? 'Hà Nội'));
    $upd = $pdo->prepare("UPDATE users SET phone = ?, address = ?, city = ? WHERE id = ?");
    $upd->execute([$phone, $address, $city, $user['id']]);
    flash_set('success', 'Đã lưu địa chỉ giao hàng & thanh toán!');
    redirect('tai-khoan/dia-chi');
}
