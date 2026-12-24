<?php
/**
 * Module Quản trị: Tổng quan cửa hàng (Dashboard)
 */
expireUnpaidSePayOrders($pdo);
$netSales = (int)$pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status = 'completed' AND payment_status = 'paid'")->fetchColumn();
$totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$lowStock = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock > 0 AND stock <= 3")->fetchColumn();
$outStock = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock <= 0")->fetchColumn();
$topSeller = $pdo->query("
    SELECT product_name, SUM(quantity) AS qty
    FROM order_items
    GROUP BY product_name
    ORDER BY qty DESC LIMIT 1
")->fetch();
$recentReviews = $pdo->query("
    SELECT r.*, p.name AS product_name
    FROM reviews r JOIN products p ON p.id = r.product_id
    ORDER BY r.created_at DESC LIMIT 5
")->fetchAll();
$recentOrders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC, id DESC LIMIT 5")->fetchAll();
?>
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-label">Doanh thu hoàn thành</div>
        <div class="kpi-val" style="color:var(--adm-green);"><?= format_vnd($netSales) ?></div>
        <div class="kpi-sub">Tổng <?= $totalOrders ?> đơn hàng trên hệ thống</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Bán chạy nhất</div>
        <div class="kpi-val" style="font-size:15px;"><?= e($topSeller['product_name'] ?? 'Chưa có') ?></div>
        <div class="kpi-sub"><?= (int)($topSeller['qty'] ?? 0) ?> lượt mua</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Đơn tạm giữ / Chờ duyệt</div>
        <div class="kpi-val"><?= $onHoldCount ?> đơn</div>
        <div class="kpi-sub"><a href="<?= url('quan-tri/don-hang') ?>">Xử lý ngay &rarr;</a></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Tình trạng kho hàng</div>
        <div class="kpi-val"><?= $lowStock ?> sắp hết</div>
        <div class="kpi-sub">
            <?= $outStock ?> sản phẩm hết hàng &middot;
            <a href="<?= url('quan-tri/san-pham?tab=inventory') ?>">Kiểm tra kho &rarr;</a>
        </div>
    </div>
</div>

<div class="adm-grid-2">
    <div class="adm-card">
        <div class="adm-card-head">
            <h2>Đơn hàng gần đây</h2>
            <a href="<?= url('quan-tri/don-hang') ?>">Xem tất cả</a>
        </div>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th style="width:32%;white-space:nowrap;">Mã</th>
                        <th style="width:26%;">Khách hàng</th>
                        <th style="width:22%;white-space:nowrap;">Trạng thái</th>
                        <th style="width:20%;text-align:right;white-space:nowrap;">Tổng</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentOrders as $ro): ?>
                        <tr>
                            <td style="white-space:nowrap;"><strong><?= e($ro['order_code']) ?></strong></td>
                            <td><?= e($ro['customer_name']) ?></td>
                            <td style="white-space:nowrap;">
                                <span class="badge <?= order_status_badge($ro['status']) ?>" style="white-space:nowrap;"><?= e(order_status_label($ro['status'])) ?></span>
                            </td>
                            <td style="text-align:right;white-space:nowrap;"><strong><?= format_vnd((int)$ro['total']) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="adm-card">
        <div class="adm-card-head"><h2>Đánh giá gần đây</h2></div>
        <?php foreach ($recentReviews as $rv): ?>
            <div style="padding:10px 0;border-bottom:1px solid #f0f0f0;">
                <div style="display:flex;justify-content:space-between;">
                    <strong><?= e($rv['product_name']) ?></strong>
                    <span style="color:#f59e0b;"><?= str_repeat('★', (int)$rv['rating']) ?></span>
                </div>
                <div style="font-size:12.5px;color:var(--adm-muted);">bởi <?= e($rv['author_name']) ?></div>
                <div style="margin-top:4px;"><?= e($rv['comment']) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
