<div class="auth-single-wrap">
    <div class="auth-card auth-card-lg">
        <h2 class="auth-heading">Đăng nhập</h2>
        <p class="auth-sub">Đăng nhập tài khoản Giày - dép Mapu của bạn.</p>
        <form method="post" action="<?= url('dang-nhap') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="form_action" value="login">
            <div class="form-group">
                <label>Tên tài khoản hoặc địa chỉ email <span class="req">*</span></label>
                <input type="text" name="identity" required autofocus placeholder="Nhập tên tài khoản hoặc email">
            </div>
            <div class="form-group">
                <label>Mật khẩu <span class="req">*</span></label>
                <div class="pass-input-wrap">
                    <input type="password" name="password" required placeholder="Nhập mật khẩu">
                    <button type="button" class="toggle-pass-btn" aria-label="Hiện mật khẩu">&#128065;</button>
                </div>
            </div>
            <button type="submit" class="btn-teal btn-full auth-submit-btn">Đăng nhập</button>
        </form>
        <div class="auth-switch-link">
            Chưa có tài khoản? <a href="<?= url('dang-ky') ?>">Đăng ký</a>
        </div>
    </div>
</div>
