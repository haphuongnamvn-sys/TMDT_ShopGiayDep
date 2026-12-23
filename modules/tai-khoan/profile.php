<h2 class="acc-section-title">Thông tin tài khoản</h2>
<form method="post" action="<?= url('tai-khoan/thong-tin') ?>" class="acc-profile-form">
    <?= csrf_field() ?>
    <input type="hidden" name="form_action" value="update_profile">

    <div class="form-row-2">
        <div class="form-group">
            <label>Tên <span class="req">*</span></label>
            <input type="text" name="first_name" required value="<?= e($user['first_name']) ?>">
        </div>
        <div class="form-group">
            <label>Họ <span class="req">*</span></label>
            <input type="text" name="last_name" required value="<?= e($user['last_name']) ?>">
        </div>
    </div>

    <div class="form-group">
        <label>Tên hiển thị <span class="req">*</span></label>
        <input type="text" name="display_name" required value="<?= e($user['display_name'] ?: $user['username']) ?>">
        <small class="field-hint">Đây sẽ là cách tên của bạn được hiển thị trong phần tài khoản và trong các đánh giá</small>
    </div>

    <div class="form-group">
        <label>Địa chỉ email <span class="req">*</span></label>
        <input type="email" name="email" required value="<?= e($user['email']) ?>">
    </div>

    <button type="submit" class="btn-teal">Lưu thay đổi</button>
</form>
