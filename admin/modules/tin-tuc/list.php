<?php
/**
 * Danh sách bài viết Tin tức
 */
$posts = $pdo->query("SELECT * FROM posts ORDER BY published_at DESC")->fetchAll();
?>
<div class="adm-card">
    <div class="adm-card-head">
        <h2>Danh sách bài viết Tin tức (<?= count($posts) ?>)</h2>
        <a href="<?= url('quan-tri/tin-tuc?action=add') ?>" class="adm-btn adm-btn-primary">+ Đăng bài viết</a>
    </div>
    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead><tr><th>Tiêu đề</th><th>Tác giả</th><th>Ngày đăng</th><th style="width:150px;">Thao tác</th></tr></thead>
            <tbody>
                <?php if (empty($posts)): ?>
                    <tr><td colspan="4" style="text-align:center;color:var(--adm-muted);padding:24px;">Chưa có bài viết tin tức nào.</td></tr>
                <?php else: ?>
                    <?php foreach ($posts as $pt): ?>
                        <tr>
                            <td><strong><?= e($pt['title']) ?></strong></td>
                            <td><?= e($pt['author_name']) ?></td>
                            <td><?= e(format_vn_date($pt['published_at'])) ?></td>
                            <td style="white-space:nowrap;">
                                <a href="<?= url('tin-tuc/' . $pt['slug']) ?>" target="_blank" class="adm-btn adm-btn-sm">Xem</a>
                                <form method="post" action="<?= url('quan-tri/tin-tuc') ?>" style="display:inline;" onsubmit="return confirm('Xóa bài viết này?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="admin_action" value="delete_post">
                                    <input type="hidden" name="id" value="<?= (int)$pt['id'] ?>">
                                    <button type="submit" class="adm-btn adm-btn-danger adm-btn-sm">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
