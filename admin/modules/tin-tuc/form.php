<?php
/**
 * Form Đăng bài viết Tin tức mới
 */
?>
<form method="post" action="<?= url('quan-tri/tin-tuc') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="admin_action" value="save_post">

    <div class="adm-editor-grid">
        <div class="adm-editor-main">
            <div class="adm-card">
                <div class="adm-card-head"><h2>Nội dung bài viết</h2></div>
                <div class="adm-field"><label>Tiêu đề bài viết <span class="adm-req">*</span></label><input type="text" name="title" required autofocus placeholder="Nhập tiêu đề bài viết..."></div>
                <div class="adm-field"><label>Mô tả ngắn</label><input type="text" name="excerpt" placeholder="Tóm tắt nội dung chính hiển thị ngoài danh sách tin tức..."></div>
                <div class="adm-field" style="margin-bottom:0;"><label>Nội dung chi tiết <span class="adm-req">*</span></label><textarea name="content" rows="10" required placeholder="Nhập nội dung bài viết..."></textarea></div>
            </div>
        </div>
        <div class="adm-editor-side">
            <div class="adm-card">
                <div class="adm-card-head"><h2>Ảnh bìa bài viết</h2></div>
                <div class="adm-img-preview-box adm-img-preview-wide">
                    <img id="admPostImgPreview" src="<?= asset('assets/images/news/trung-thu-mapu.png') ?>" alt="Ảnh bìa">
                </div>
                <div class="adm-field" style="margin-bottom:0;margin-top:12px;">
                    <label>Đường dẫn ảnh</label>
                    <input type="text" name="image" value="assets/images/news/trung-thu-mapu.png" oninput="document.getElementById('admPostImgPreview').src='<?= e(BASE_URL) ?>/' + this.value.replace(/^\/+/, '')">
                </div>
            </div>
        </div>
    </div>

    <div class="adm-form-footer">
        <button type="submit" class="adm-btn adm-btn-primary adm-btn-lg">Thêm bài viết</button>
        <a href="<?= url('quan-tri/tin-tuc') ?>" class="adm-btn adm-btn-lg">Hủy</a>
    </div>
</form>
