<?php
/**
 * Xử lý Xuất CSV cho Module Doanh thu
 */
if (isset($_GET['export']) && $_GET['export'] === 'revenue') {
    if (!has_admin_permission($pdo, 'doanh-thu')) {
        flash_set('error', 'Bạn không có quyền xuất báo cáo doanh thu (chỉ dành cho Quản trị viên).');
        redirect('quan-tri');
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="mapu-doanh-thu-' . date('Y-m-d') . '.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Ngay', 'So don', 'Tong doanh thu', 'Giam gia', 'Doanh so thuan']);
    $rows = $pdo->query("
        SELECT SUBSTR(created_at, 1, 10) AS d, COUNT(*) AS cnt, SUM(subtotal) AS sub, SUM(discount_amount) AS disc, SUM(total) AS tot
        FROM orders WHERE status != 'cancelled'
        GROUP BY SUBSTR(created_at, 1, 10)
        ORDER BY d DESC
    ")->fetchAll();
    foreach ($rows as $r) {
        fputcsv($out, [$r['d'], $r['cnt'], $r['sub'], $r['disc'], $r['tot']]);
    }
    fclose($out);
    exit;
}
