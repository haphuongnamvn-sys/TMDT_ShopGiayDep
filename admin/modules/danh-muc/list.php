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
                    <?php
                        $cid        = (int)$c['id'];
                        $prodCount  = (int)($c['prod_count'] ?? 0);
                        $childCount = (int)($c['child_count'] ?? 0);
                        $canDelete  = ($childCount === 0 && $prodCount === 0);
                        $lockReasons = [];
                        if ($childCount > 0) {
                            $lockReasons[] = $childCount . ' danh mục con';
                        }
                        if ($prodCount > 0) {
                            $lockReasons[] = $prodCount . ' sản phẩm';
                        }
                        $lockTitle = 'Không thể xóa vì đang có ' . implode(' và ', $lockReasons) . '. Vui lòng chuyển hoặc xóa các mục liên quan trước.';
                    ?>
                    <tr>
                        <td><?= $c['parent_id'] ? '<span style="color:var(--adm-muted);padding-left:14px;">└─</span> ' : '<strong>' ?><?= e($c['name']) ?><?= $c['parent_id'] ? '' : '</strong>' ?></td>
                        <td><code><?= e($c['slug']) ?></code></td>
                        <td>
                            <?php if ($prodCount > 0): ?>
                                <a href="<?= url('quan-tri/san-pham?category_id=' . $cid) ?>" class="adm-count-link" title="Xem <?= $prodCount ?> sản phẩm thuộc danh mục <?= e($c['name']) ?>">
                                    <?= $prodCount ?>
                                </a>
                            <?php else: ?>
                                <span style="color:var(--adm-muted);">0</span>
                            <?php endif; ?>
                        </td>
                        <td style="white-space:nowrap;">
                            <a href="<?= url('quan-tri/danh-muc?edit=' . $cid) ?>" class="adm-btn adm-btn-sm">Sửa</a>
                            <?php if ($canDelete): ?>
                                <form method="post" action="<?= url('quan-tri/danh-muc') ?>" style="display:inline;" onsubmit="return confirm('Xóa danh mục này?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="admin_action" value="delete_category">
                                    <input type="hidden" name="id" value="<?= $cid ?>">
                                    <button type="submit" class="adm-btn adm-btn-danger adm-btn-sm">Xóa</button>
                                </form>
                            <?php else: ?>
                                <button type="button" class="adm-btn adm-btn-danger adm-btn-sm adm-btn-disabled" disabled title="<?= e($lockTitle) ?>">Xóa</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
