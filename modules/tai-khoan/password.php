<h2 class="acc-section-title">Đổi mật khẩu</h2>
<form method="post" action="<?= url('tai-khoan/doi-mat-khau') ?>" class="acc-profile-form">
    <?= csrf_field() ?>
    <input type="hidden" name="form_action" value="change_password">

    <div class="form-group">
        <label>Mật khẩu hiện tại <span class="req">*</span></label>
        <div class="pass-input-wrap">
            <input type="password" name="current_password" required autocomplete="current-password" placeholder="Nhập mật khẩu hiện tại">
            <button type="button" class="toggle-pass-btn" aria-label="Hiện mật khẩu">&#128065;</button>
        </div>
    </div>

    <div class="form-group">
        <label>Mật khẩu mới <span class="req">*</span></label>
        <div class="pass-input-wrap">
            <input type="password" name="new_password" required minlength="6" autocomplete="new-password" placeholder="Ít nhất 6 ký tự">
            <button type="button" class="toggle-pass-btn" aria-label="Hiện mật khẩu">&#128065;</button>
        </div>
    </div>

    <div class="form-group">
        <label>Xác nhận mật khẩu mới <span class="req">*</span></label>
        <div class="pass-input-wrap">
            <input type="password" name="confirm_password" required minlength="6" autocomplete="new-password" placeholder="Nhập lại mật khẩu mới">
            <button type="button" class="toggle-pass-btn" aria-label="Hiện mật khẩu">&#128065;</button>
        </div>
    </div>

    <button type="submit" class="btn-teal">Cập nhật mật khẩu</button>
</form>
