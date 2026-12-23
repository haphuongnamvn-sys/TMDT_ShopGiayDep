<h2 class="acc-section-title">Địa chỉ giao hàng &amp; thanh toán</h2>
<form method="post" action="<?= url('tai-khoan/dia-chi') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="form_action" value="update_address">
    <div class="form-group">
        <label>Số điện thoại</label>
        <input type="tel" name="phone" value="<?= e($user['phone']) ?>" placeholder="0338 715 287">
    </div>
    <div class="form-group">
        <label>Địa chỉ chi tiết</label>
        <input type="text" name="address" value="<?= e($user['address']) ?>" placeholder="80/50 Xuân Phương, Nam Từ Liêm, Hà Nội">
    </div>
    <div class="form-group">
        <label>Tỉnh / Thành phố</label>
        <input type="text" name="city" value="<?= e($user['city']) ?>" placeholder="Hà Nội">
    </div>
    <button type="submit" class="btn-teal">Lưu địa chỉ</button>
</form>
