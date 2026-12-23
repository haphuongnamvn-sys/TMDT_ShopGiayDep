<?php
/**
 * Form Thêm Mã giảm giá mới
 */
?>
<form method="post" action="<?= url('quan-tri/ma-giam-gia') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="admin_action" value="save_coupon">

    <div class="adm-editor-grid">
        <div class="adm-editor-main">
            <div class="adm-card">
                <div class="adm-card-head"><h2>Cấu hình mã ưu đãi</h2></div>
                <div class="adm-row-2">
                    <div class="adm-field"><label>Mã giảm giá <span class="adm-req">*</span></label><input type="text" name="code" required autofocus placeholder="VD: SALE20" style="text-transform:uppercase;"></div>
                    <div class="adm-field">
                        <label>Loại giảm giá <span class="adm-req">*</span></label>
                        <select name="discount_type">
                            <option value="percent">Giảm theo phần trăm (%)</option>
                            <option value="fixed">Giảm số tiền cố định (VNĐ)</option>
                        </select>
                    </div>
                </div>
                <div class="adm-row-2">
                    <div class="adm-field" style="margin-bottom:0;"><label>Giá trị giảm <span class="adm-req">*</span></label><input type="number" name="discount_value" required min="1" placeholder="VD: 10 hoặc 50000"></div>
                    <div class="adm-field" style="margin-bottom:0;"><label>Đơn hàng tối thiểu (VNĐ)</label><input type="number" name="min_order" min="0" value="0"></div>
                </div>
            </div>
        </div>
        <div class="adm-editor-side">
            <div class="adm-card">
                <div class="adm-card-head"><h2>Hướng dẫn thiết lập</h2></div>
                <div class="adm-note-box" style="margin-top:0;">
                    &bull; <strong>Giảm theo %:</strong> Nhập giá trị từ 1 đến 100 (VD: <code>10</code> = giảm 10%).<br>
                    &bull; <strong>Giảm cố định:</strong> Nhập số tiền VNĐ (VD: <code>50000</code> = giảm 50.000 ₫).<br>
                    &bull; <strong>Đơn tối thiểu:</strong> Để <code>0</code> nếu áp dụng cho mọi đơn hàng.
                </div>
            </div>
        </div>
    </div>

    <div class="adm-form-footer">
        <button type="submit" class="adm-btn adm-btn-primary adm-btn-lg">Thêm mã giảm giá</button>
        <a href="<?= url('quan-tri/ma-giam-gia') ?>" class="adm-btn adm-btn-lg">Hủy</a>
    </div>
</form>
