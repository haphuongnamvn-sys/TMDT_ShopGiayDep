<?php
/**
 * Danh sách Mã giảm giá
 */
$coupons = $pdo->query("SELECT * FROM coupons ORDER BY id DESC")->fetchAll();
?>
<div class="adm-card">
    <div class="adm-card-head">
        <h2>Danh sách Mã giảm giá (<?= count($coupons) ?>)</h2>
        <a href="<?= url('quan-tri/ma-giam-gia?action=add') ?>" class="adm-btn adm-btn-primary">+ Thêm mã giảm giá</a>
    </div>
    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead><tr><th>Mã</th><th>Loại giảm</th><th>Mức giảm</th><th>Đơn tối thiểu</th><th style="width:100px;">Thao tác</th></tr></thead>
            <tbody>
                <?php if (empty($coupons)): ?>
                    <tr><td colspan="5" style="text-align:center;color:var(--adm-muted);padding:24px;">Chưa có mã giảm giá nào.</td></tr>
                <?php else: ?>
                    <?php foreach ($coupons as $cp): ?>
                        <tr>
                            <td><code><strong><?= e($cp['code']) ?></strong></code></td>
                            <td><?= $cp['discount_type'] === 'percent' ? 'Theo phần trăm' : 'Số tiền cố định' ?></td>
                            <td><strong><?= $cp['discount_type'] === 'percent' ? (int)$cp['discount_value'] . '%' : format_vnd((int)$cp['discount_value']) ?></strong></td>
                            <td><?= format_vnd((int)$cp['min_order']) ?></td>
                            <td>
                                <form method="post" action="<?= url('quan-tri/ma-giam-gia') ?>" onsubmit="return confirm('Xóa mã giảm giá này?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="admin_action" value="delete_coupon">
                                    <input type="hidden" name="id" value="<?= (int)$cp['id'] ?>">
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
