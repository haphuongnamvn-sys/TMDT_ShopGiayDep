<?php
/**
 * Xử lý Xuất CSV & POST cập nhật tồn kho cho Module Hàng trong kho
 */
if (isset($_GET['export']) && $_GET['export'] === 'inventory') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="mapu-ton-kho-' . date('Y-m-d') . '.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['San pham / Bien the', 'SKU', 'Trang thai', 'Ton kho']);
    $rows = $pdo->query("
        SELECT p.name, p.sku, c.name AS color_name, pv.size_label, pv.stock
        FROM product_variants pv
        JOIN products p ON p.id = pv.product_id
        JOIN colors c ON c.id = pv.color_id
        ORDER BY p.id ASC, pv.id ASC
    ")->fetchAll();
    foreach ($rows as $r) {
        $label = $r['name'] . ' - ' . $r['color_name'] . ', ' . $r['size_label'];
        $qtyVal = (int)$r['stock'];
        $statusTxt = $qtyVal > 3 ? 'Con hang' : ($qtyVal > 0 ? 'Sap het hang' : 'Het hang');
        fputcsv($out, [$label, $r['sku'], $statusTxt, $qtyVal]);
    }
    fclose($out);
    exit;
}

if ($act === 'update_variant_stock') {
    $vid = (int)($_POST['variant_id'] ?? 0);
    $qty = max(0, (int)($_POST['stock'] ?? 0));
    $pdo->prepare("UPDATE product_variants SET stock = ? WHERE id = ?")->execute([$qty, $vid]);
    // Đồng bộ lại tổng tồn kho sản phẩm cha
    $pidStmt = $pdo->prepare("SELECT product_id FROM product_variants WHERE id = ? LIMIT 1");
    $pidStmt->execute([$vid]);
    $pid = (int)$pidStmt->fetchColumn();
    if ($pid > 0) {
        $sumStmt = $pdo->prepare("SELECT COALESCE(SUM(stock), 0) FROM product_variants WHERE product_id = ?");
        $sumStmt->execute([$pid]);
        $sum = (int)$sumStmt->fetchColumn();
        $pdo->prepare("UPDATE products SET stock = ? WHERE id = ?")->execute([$sum, $pid]);
    }
    $stockState = $qty > 3 ? 'ok' : ($qty > 0 ? 'low' : 'out');
    if ($isAjax) {
        $sendAdminJson([
            'ok'          => true,
            'message'     => 'Đã lưu số lượng tồn kho (' . $qty . ').',
            'stock'       => $qty,
            'in_stock'    => $qty > 0,
            'stock_state' => $stockState,
        ]);
    }
    flash_set('success', 'Đã lưu số lượng tồn kho (' . $qty . ').');
    $retParams = ['tab' => 'inventory'];
    $retIq = trim((string)($_POST['return_iq'] ?? ''));
    $retStatus = trim((string)($_POST['return_stock_status'] ?? ''));
    if ($retIq !== '') {
        $retParams['iq'] = $retIq;
    }
    if ($retStatus !== '') {
        $retParams['stock_status'] = $retStatus;
    }
    redirect('quan-tri/san-pham?' . http_build_query($retParams));
}
