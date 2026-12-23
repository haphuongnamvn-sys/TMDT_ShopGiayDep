<?php
/**
 * Form Thêm / Chỉnh sửa Danh mục sản phẩm
 */
?>
<form method="post" action="<?= url('quan-tri/danh-muc') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="admin_action" value="save_category">
    <input type="hidden" name="id" value="<?= (int)($editCat['id'] ?? 0) ?>">

    <div class="adm-editor-grid">
        <div class="adm-editor-main">
            <div class="adm-card">
                <div class="adm-card-head"><h2>Thông tin danh mục</h2></div>
                <div class="adm-field">
                    <label>Tên danh mục <span class="adm-req">*</span></label>
                    <input type="text" name="name" required autofocus value="<?= e($editCat['name'] ?? '') ?>" placeholder="VD: Giày thể thao">
                </div>
                <div class="adm-field" style="margin-bottom:0;">
                    <label>Mô tả danh mục</label>
                    <textarea name="description" rows="6" placeholder="Nhập mô tả ngắn giới thiệu về dòng sản phẩm trong danh mục này..."><?= e($editCat['description'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <div class="adm-editor-side">
            <div class="adm-card">
                <div class="adm-card-head"><h2>Phân cấp danh mục</h2></div>
                <div class="adm-field" style="margin-bottom:0;">
                    <label>Thuộc danh mục cha</label>
                    <select name="parent_id">
                        <option value="">— Danh mục gốc (cấp 1) —</option>
                        <?php foreach ($parentCats as $pc): ?>
                            <?php if ($editCat && (int)$pc['id'] === (int)$editCat['id']) continue; ?>
                            <option value="<?= (int)$pc['id'] ?>" <?= (int)($editCat['parent_id'] ?? 0) === (int)$pc['id'] ? 'selected' : '' ?>><?= e($pc['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="adm-help">Chọn "Danh mục gốc" để hiển thị trên thanh menu chính, hoặc chọn danh mục cha để tạo mục con thả xuống.</small>
                </div>
            </div>

            <div class="adm-card">
                <div class="adm-card-head"><h2>Danh mục cha hiện có (<?= count($parentCats) ?>)</h2></div>
                <div class="adm-cat-summary-list">
                    <?php foreach ($parentCats as $pc): ?>
                        <div class="adm-cat-summary-item">
                            <strong><?= e($pc['name']) ?></strong>
                            <span><code><?= e($pc['slug']) ?></code></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="adm-form-footer">
        <button type="submit" class="adm-btn adm-btn-primary adm-btn-lg"><?= $editCat ? 'Cập nhật danh mục' : 'Thêm danh mục' ?></button>
        <a href="<?= url('quan-tri/danh-muc') ?>" class="adm-btn adm-btn-lg">Hủy</a>
    </div>
</form>
