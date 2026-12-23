<?php
/**
 * Module Tài khoản khách hàng (Điều phối Đăng nhập / Đăng ký / Hồ sơ / Đơn hàng / Địa chỉ / Đổi mật khẩu)
 */
$tab = $accountTab ?: 'thong-tin';
if ($tab === 'tong-quan') {
    $tab = 'thong-tin';
}
$user = current_user($pdo);

if ($user && in_array($tab, ['dang-nhap', 'dang-ky'], true)) {
    redirect('tai-khoan');
}

if ($tab === 'dang-xuat') {
    logout_user();
    flash_set('success', 'Bạn đã đăng xuất thành công.');
    redirect('dang-nhap');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/action.php';
}

$isRegisterPage = (!$user && $tab === 'dang-ky');
$pageTitle = ($user ? 'Tài khoản' : ($isRegisterPage ? 'Đăng ký' : 'Đăng nhập')) . ' | ' . SITE_NAME;
require __DIR__ . '/../layout/header.php';
?>

<div class="container account-page">
    <?php if (!$user): ?>
        <?php require __DIR__ . ($isRegisterPage ? '/register.php' : '/login.php'); ?>
    <?php else: ?>
        <div class="account-layout">
            <aside class="account-sidebar">
                <div class="account-user-header">
                    <div class="account-avatar">
                        <svg width="34" height="34" viewBox="0 0 24 24" fill="#fff"><path d="M12 12c2.7 0 5-2.3 5-5s-2.3-5-5-5-5 2.3-5 5 2.3 5 5 5zm0 2c-3.3 0-10 1.7-10 5v3h20v-3c0-3.3-6.7-5-10-5z"/></svg>
                    </div>
                    <div>
                        <div class="account-username"><?= e($user['username']) ?></div>
                        <span class="acc-role-tag acc-role-<?= e($user['role']) ?>"><?= e(role_label($user['role'])) ?></span>
                        <a href="<?= url('tai-khoan/dang-xuat') ?>" class="account-logout-mini" style="margin-left:8px;">Đăng xuất</a>
                    </div>
                </div>

                <nav class="account-nav-card">
                    <?php if (($user['role'] ?? '') === 'admin'): ?>
                        <a href="<?= url('quan-tri') ?>" class="acc-nav-item" style="color:var(--teal);font-weight:700;">
                            <span>Trang quản trị</span>
                            <span class="acc-icon">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                            </span>
                        </a>
                    <?php endif; ?>
                    <a href="<?= url('tai-khoan/thong-tin') ?>" class="acc-nav-item <?= $tab === 'thong-tin' ? 'active' : '' ?>">
                        <span>Tài khoản</span>
                        <span class="acc-icon">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                        </span>
                    </a>
                    <a href="<?= url('tai-khoan/don-hang') ?>" class="acc-nav-item <?= str_starts_with($tab, 'don-hang') ? 'active' : '' ?>">
                        <span>Đơn hàng</span>
                        <span class="acc-icon">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                        </span>
                    </a>
                    <a href="<?= url('tai-khoan/dia-chi') ?>" class="acc-nav-item <?= $tab === 'dia-chi' ? 'active' : '' ?>">
                        <span>Địa chỉ</span>
                        <span class="acc-icon">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                        </span>
                    </a>
                    <a href="<?= url('tai-khoan/doi-mat-khau') ?>" class="acc-nav-item <?= $tab === 'doi-mat-khau' ? 'active' : '' ?>">
                        <span>Đổi mật khẩu</span>
                        <span class="acc-icon">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                        </span>
                    </a>
                    <a href="<?= url('tai-khoan/dang-xuat') ?>" class="acc-nav-item">
                        <span>Đăng xuất</span>
                        <span class="acc-icon">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                        </span>
                    </a>
                </nav>
            </aside>

            <div class="account-content-card">
                <?php
                    $tabFile = match ($tab) {
                        'don-hang'     => 'orders.php',
                        'dia-chi'      => 'address.php',
                        'doi-mat-khau' => 'password.php',
                        default        => 'profile.php',
                    };
                    require __DIR__ . '/' . $tabFile;
                ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/trust-strip.php'; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
