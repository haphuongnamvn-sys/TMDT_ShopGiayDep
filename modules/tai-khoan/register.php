<div class="auth-single-wrap auth-register-wrap">
    <div class="auth-card auth-card-lg">
        <h2 class="auth-heading">Đăng ký</h2>
        <p class="auth-sub">Tạo tài khoản Giày - dép Mapu của bạn.</p>
        <form method="post" action="<?= url('dang-ky') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="form_action" value="register">
            <div class="form-row-2">
                <div class="form-group">
                    <label>Tên <span class="req">*</span></label>
                    <input type="text" name="first_name" required autofocus placeholder="Nhập tên">
                </div>
                <div class="form-group">
                    <label>Họ <span class="req">*</span></label>
                    <input type="text" name="last_name" required placeholder="Nhập họ">
                </div>
            </div>
            <div class="form-group">
                <label>Tên đăng nhập <span class="req">*</span></label>
                <input type="text" name="username" required placeholder="Nhập tên đăng nhập">
            </div>
            <div class="form-group">
                <label>Địa chỉ email <span class="req">*</span></label>
                <input type="email" name="email" required placeholder="email@example.com">
            </div>
            <div class="form-group">
                <label>Mật khẩu <span class="req">*</span></label>
                <div class="pass-input-wrap">
                    <input type="password" name="password" required minlength="6" placeholder="Ít nhất 6 ký tự">
                    <button type="button" class="toggle-pass-btn" aria-label="Hiện mật khẩu">&#128065;</button>
                </div>
            </div>
            <button type="submit" class="btn-teal btn-full auth-submit-btn">Đăng ký</button>
        </form>
        <div class="auth-switch-link">
            Đã có tài khoản? <a href="<?= url('dang-nhap') ?>">Đăng nhập</a>
        </div>
    </div>
</div>
