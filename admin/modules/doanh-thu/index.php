<?php
/**
 * Module Quản trị: Thống kê doanh thu & Biểu đồ Chart.js
 */
expireUnpaidSePayOrders($pdo);
$summary = $pdo->query("
    SELECT
        COUNT(*) AS total_orders,
        COALESCE(SUM(subtotal), 0) AS gross_sales,
        COALESCE(SUM(discount_amount), 0) AS total_discount,
        COALESCE(SUM(total), 0) AS net_sales
    FROM orders
    WHERE status != 'cancelled'
")->fetch();

$daily = $pdo->query("
    SELECT SUBSTR(created_at, 1, 10) AS day_str, COUNT(*) AS order_cnt,
           SUM(subtotal) AS gross, SUM(discount_amount) AS disc, SUM(total) AS net
    FROM orders
    WHERE status != 'cancelled'
    GROUP BY SUBSTR(created_at, 1, 10)
    ORDER BY day_str ASC
")->fetchAll();
?>
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-label">Tổng doanh thu</div>
        <div class="kpi-val"><?= format_vnd((int)$summary['gross_sales']) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Mã ưu đãi</div>
        <div class="kpi-val"><?= format_vnd((int)$summary['total_discount']) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Doanh số bán hàng</div>
        <div class="kpi-val" style="color:var(--adm-green);"><?= format_vnd((int)$summary['net_sales']) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Số đơn hàng</div>
        <div class="kpi-val"><?= (int)$summary['total_orders'] ?></div>
    </div>
</div>

<div class="adm-card">
    <div class="adm-card-head">
        <h2>Biểu đồ Tổng doanh thu theo ngày</h2>
        <a href="<?= url('quan-tri/doanh-thu?export=revenue') ?>" class="adm-btn adm-btn-primary">Tải xuống CSV</a>
    </div>
    <canvas id="revenueChart" height="90"></canvas>
</div>

<div class="adm-card">
    <div class="adm-card-head"><h2>Chi tiết doanh thu theo ngày</h2></div>
    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead><tr><th>Ngày</th><th>Đơn hàng</th><th>Tổng doanh thu</th><th>Mã ưu đãi</th><th>Doanh số thuần</th></tr></thead>
            <tbody>
                <?php foreach (array_reverse($daily) as $d): ?>
                    <tr>
                        <td><?= e(format_vn_date($d['day_str'])) ?></td>
                        <td><?= (int)$d['order_cnt'] ?></td>
                        <td><?= format_vnd((int)$d['gross']) ?></td>
                        <td><?= format_vnd((int)$d['disc']) ?></td>
                        <td><strong><?= format_vnd((int)$d['net']) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    (function () {
        const labels = <?= json_encode(array_map(fn($d) => format_vn_date($d['day_str']), $daily), JSON_UNESCAPED_UNICODE) ?>;
        const values = <?= json_encode(array_map(fn($d) => (int)$d['net'], $daily)) ?>;
        const ctx = document.getElementById('revenueChart');
        if (ctx && window.Chart) {
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Tổng doanh thu (VNĐ)',
                        data: values,
                        borderColor: '#00768c',
                        backgroundColor: 'rgba(0, 118, 140, 0.12)',
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.25,
                        pointRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    scales: { y: { beginAtZero: true } }
                }
            });
        }
    })();
</script>
