<?php
/**
 * Danh sách Danh mục sản phẩm
 */
?>
<div class="adm-card">
    <div class="adm-card-head">
        <h2>Danh sách danh mục (<?= count($cats) ?>)</h2>
        <a href="<?= url('quan-tri/danh-muc?action=add') ?>" class="adm-btn adm-btn-primary">+ Thêm danh mục</a>
    </div>
    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead><tr><th>Tên danh mục</th><th>Đường dẫn</th><th>Sản phẩm</th><th style="width:150px;">Thao tác</th></tr></thead>
            <tbody>
                <?php foreach ($cats as $c): ?>
                    <tr>
                        <td><?= $c['parent_id'] ? '<span style="color:var(--adm-muted);padding-left:14px;">└─</span> ' : '<strong>' ?><?= e($c['name']) ?><?= $c['parent_id'] ? '' : '</strong>' ?></td>
                        <td><code><?= e($c['slug']) ?></code></td>
                        <td><?= (int)$c['prod_count'] ?></td>
                        <td style="white-space:nowrap;">
                            <a href="<?= url('quan-tri/danh-muc?edit=' . (int)$c['id']) ?>" class="adm-btn adm-btn-sm">Sửa</a>
                            <form method="post" action="<?= url('quan-tri/danh-muc') ?>" style="display:inline;" onsubmit="return confirm('Xóa danh mục này?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="admin_action" value="delete_category">
                                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                <button type="submit" class="adm-btn adm-btn-danger adm-btn-sm">Xóa</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
