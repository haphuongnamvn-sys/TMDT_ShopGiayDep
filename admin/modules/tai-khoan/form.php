<?php
/**
 * Form Thêm Tài khoản & Chọn phân quyền
 */
?>
<form method="post" action="<?= url('quan-tri/tai-khoan') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="admin_action" value="create_user">

    <div class="adm-editor-grid">
        <div class="adm-editor-main">
            <div class="adm-card">
                <div class="adm-card-head"><h2>Thông tin cá nhân &amp; Đăng nhập</h2></div>
                <div class="adm-row-2">
                    <div class="adm-field"><label>Họ</label><input type="text" name="last_name" autofocus placeholder="VD: Nguyễn"></div>
                    <div class="adm-field"><label>Tên</label><input type="text" name="first_name" placeholder="VD: Văn A"></div>
                </div>
                <div class="adm-row-2">
                    <div class="adm-field"><label>Tên đăng nhập <span class="adm-req">*</span></label><input type="text" name="username" required placeholder="VD: nguyenvana"></div>
                    <div class="adm-field"><label>Email <span class="adm-req">*</span></label><input type="email" name="email" required placeholder="user@mapu.vn"></div>
                </div>
                <div class="adm-field" style="margin-bottom:0;">
                    <label>Mật khẩu <span class="adm-req">*</span></label>
                    <input type="password" name="password" required minlength="6" placeholder="Ít nhất 6 ký tự">
                </div>
            </div>
        </div>

        <div class="adm-editor-side">
            <div class="adm-card">
                <div class="adm-card-head"><h2>Phân quyền tài khoản</h2></div>
                <div class="adm-role-options">
                    <label class="adm-role-card">
                        <input type="radio" name="role" value="customer" checked>
                        <span>
                            <strong>Khách hàng</strong>
                            <small>Mua sắm, theo dõi đơn hàng cá nhân, cập nhật địa chỉ và thông tin tài khoản.</small>
                        </span>
                    </label>
                    <label class="adm-role-card">
                        <input type="radio" name="role" value="admin">
                        <span>
                            <strong>Quản trị viên</strong>
                            <small>Toàn quyền quản trị sản phẩm, danh mục, đơn hàng, kho, doanh thu và người dùng.</small>
                        </span>
                    </label>
                </div>
            </div>
        </div>
    </div>

    <div class="adm-form-footer">
        <button type="submit" class="adm-btn adm-btn-primary adm-btn-lg">Thêm tài khoản</button>
        <a href="<?= url('quan-tri/tai-khoan') ?>" class="adm-btn adm-btn-lg">Hủy</a>
    </div>
</form>
