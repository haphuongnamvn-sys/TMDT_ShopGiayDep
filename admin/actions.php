<?php
/**
 * Bộ điều phối xử lý POST / Xuất CSV của trang Quản trị
 * Mỗi module tự xử lý logic riêng trong admin/modules/<tên-mục>/action.php
 */

// 1. Điều phối Xuất CSV (GET ?export=...)
$exportType = (string)($_GET['export'] ?? '');
if ($exportType === 'inventory') {
    $act = '';
    require __DIR__ . '/modules/kho-hang/action.php';
}
if ($exportType === 'revenue') {
    $act = '';
    require __DIR__ . '/modules/doanh-thu/action.php';
}

// 2. Chỉ xử lý tiếp khi là POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    return;
}

$isAjax = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
$sendAdminJson = static function (array $payload, int $statusCode = 200): void {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
};

if (!csrf_verify()) {
    if ($isAjax) {
        $sendAdminJson(['ok' => false, 'message' => 'Phiên làm việc hết hạn. Vui lòng tải lại trang.'], 403);
    }
    flash_set('error', 'Phiên làm việc hết hạn.');
    redirect('quan-tri/' . $section);
}

$act = (string)($_POST['admin_action'] ?? '');

// Bản đồ điều hướng action -> đúng thư mục module
$actionMap = [
    'save_category'        => 'danh-muc',
    'delete_category'      => 'danh-muc',
    'save_product'         => 'san-pham',
    'delete_product'       => 'san-pham',
    'update_order_status'  => 'don-hang',
    'update_variant_stock' => 'kho-hang',
    'create_user'          => 'tai-khoan',
    'update_user_role'     => 'tai-khoan',
    'delete_user'          => 'tai-khoan',
    'save_post'            => 'tin-tuc',
    'delete_post'          => 'tin-tuc',
    'save_coupon'          => 'ma-giam-gia',
    'delete_coupon'        => 'ma-giam-gia',
    'delete_contact'       => 'lien-he',
];

if (isset($actionMap[$act])) {
    require __DIR__ . '/modules/' . $actionMap[$act] . '/action.php';
}
