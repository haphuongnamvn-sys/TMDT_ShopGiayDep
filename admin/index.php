<?php
/**
 * Khung giao diện Quản trị thuần PHP của Giày - dép Mapu
 * Cấu trúc module hóa: mỗi mục quản trị nằm gọn trong thư mục admin/modules/<tên-mục>/
 */
$allowedSections = [
    'tong-quan',
    'danh-muc',
    'san-pham',
    'don-hang',
    'kho-hang',
    'doanh-thu',
    'tai-khoan',
    'tin-tuc',
    'ma-giam-gia',
    'lien-he',
];
$section = in_array($adminSub, $allowedSections, true) ? $adminSub : 'tong-quan';
$adminUser = current_admin($pdo);

// Kiểm tra phân quyền Quản trị viên
if (!$adminUser || !has_admin_permission($pdo, $section)) {
    flash_set('error', 'Chỉ Quản trị viên mới được phép truy cập khu vực này.');
    redirect('tai-khoan');
}

// Xử lý POST / Xuất CSV của module tương ứng
require __DIR__ . '/actions.php';

// Chuyển hướng route cũ /quan-tri/kho-hang sang tab Hàng trong kho của Sản phẩm
if ($section === 'kho-hang') {
    redirect('quan-tri/san-pham?tab=inventory');
}

$flashes = flash_get_all();
$unreadContacts = (int)$pdo->query("SELECT COUNT(*) FROM contacts WHERE is_read = 0")->fetchColumn();
$onHoldCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'on_hold'")->fetchColumn();

$actParam = (string)($_GET['action'] ?? '');
$hasEdit  = isset($_GET['edit']);
$pageHeading = match ($section) {
    'danh-muc'    => $hasEdit ? 'Chỉnh sửa Danh mục' : ($actParam === 'add' ? 'Thêm Danh mục mới' : 'Quản lý Danh mục'),
    'san-pham'    => $hasEdit ? 'Chỉnh sửa Sản phẩm' : ($actParam === 'add' ? 'Thêm Sản phẩm mới' : 'Quản lý Sản phẩm'),
    'don-hang'    => 'Quản lý Đơn hàng',
    'kho-hang'    => 'Thông tin Hàng hóa trong kho',
    'doanh-thu'   => 'Thống kê Doanh thu',
    'tai-khoan'   => $actParam === 'add' ? 'Thêm Tài khoản mới' : 'Quản lý Tài khoản',
    'tin-tuc'     => in_array($actParam, ['add', 'add_post'], true) ? 'Đăng bài viết Tin tức mới' : 'Quản lý Tin tức',
    'ma-giam-gia' => in_array($actParam, ['add', 'add_coupon'], true) ? 'Thêm Mã giảm giá mới' : 'Quản lý Mã giảm giá',
    'lien-he'     => 'Quản lý Liên hệ',
    default       => 'Tổng quan cửa hàng',
};
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageHeading) ?> | Quản trị <?= e(SITE_NAME) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="<?= asset('assets/images/logo-mark.svg') ?>?v=1">
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>?v=15">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="adm-shell">
    <aside class="adm-sidebar">
        <div class="adm-brand">
            <div class="adm-brand-logo">
                <img src="<?= asset('assets/images/logo-mark.svg') ?>?v=1" alt="Mapu" width="40" height="40">
            </div>
            <div class="adm-brand-text">
                <strong>MAPU<i class="adm-brand-dot"></i></strong>
                <span>Quản trị Giày &middot; Dép</span>
            </div>
        </div>

        <nav class="adm-nav">
            <a href="<?= url('quan-tri') ?>" class="<?= $section === 'tong-quan' ? 'active' : '' ?>"><span>Tổng quan</span></a>
            <a href="<?= url('quan-tri/danh-muc') ?>" class="<?= $section === 'danh-muc' ? 'active' : '' ?>"><span>Danh mục</span></a>
            <a href="<?= url('quan-tri/san-pham') ?>" class="<?= $section === 'san-pham' ? 'active' : '' ?>"><span>Sản phẩm</span></a>
            <a href="<?= url('quan-tri/don-hang') ?>" class="<?= $section === 'don-hang' ? 'active' : '' ?>" id="admNavOrders">
                <span>Đơn hàng</span>
                <span class="adm-nav-badge" id="admOnHoldBadge" <?= $onHoldCount > 0 ? '' : 'style="display:none;"' ?>><?= $onHoldCount ?></span>
            </a>
            <a href="<?= url('quan-tri/doanh-thu') ?>" class="<?= $section === 'doanh-thu' ? 'active' : '' ?>"><span>Thống kê doanh thu</span></a>
            <a href="<?= url('quan-tri/tai-khoan') ?>" class="<?= $section === 'tai-khoan' ? 'active' : '' ?>"><span>Tài khoản &amp; Phân quyền</span></a>
            <a href="<?= url('quan-tri/tin-tuc') ?>" class="<?= $section === 'tin-tuc' ? 'active' : '' ?>"><span>Tin tức</span></a>
            <a href="<?= url('quan-tri/ma-giam-gia') ?>" class="<?= $section === 'ma-giam-gia' ? 'active' : '' ?>"><span>Mã giảm giá</span></a>
            <a href="<?= url('quan-tri/lien-he') ?>" class="<?= $section === 'lien-he' ? 'active' : '' ?>">
                <span>Liên hệ</span>
                <?php if ($unreadContacts > 0): ?><span class="adm-nav-badge"><?= $unreadContacts ?></span><?php endif; ?>
            </a>
        </nav>

        <div class="adm-sidebar-foot">
            <a href="<?= url('') ?>" class="adm-btn">Xem cửa hàng &rarr;</a>
            <a href="<?= url('quan-tri/dang-xuat') ?>" class="adm-btn adm-btn-danger">Đăng xuất</a>
        </div>
    </aside>

    <main class="adm-main">
        <div class="adm-topbar">
            <h1><?= e($pageHeading) ?></h1>
            <div class="adm-user-pill">
                Xin chào, <strong><?= e($adminUser['display_name'] ?: $adminUser['username']) ?></strong>
                <span class="badge <?= role_badge_class($adminUser['role']) ?>" style="margin-left:6px;"><?= e(role_label($adminUser['role'])) ?></span>
            </div>
        </div>

        <?php foreach ($flashes as $fl): ?>
            <div class="adm-alert adm-alert-<?= e($fl['type']) ?>"><?= e($fl['message']) ?></div>
        <?php endforeach; ?>

        <?php require __DIR__ . '/modules/' . $section . '/index.php'; ?>
    </main>
</div>

<div class="adm-toast" id="admToast" aria-live="polite"></div>
<script>
(function () {
    const toastEl = document.getElementById('admToast');
    let toastTimer = null;
    function showToast(msg, isError) {
        if (!toastEl || !msg) return;
        toastEl.textContent = msg;
        toastEl.classList.remove('is-success', 'is-error', 'show');
        toastEl.classList.add(isError ? 'is-error' : 'is-success');
        void toastEl.offsetWidth;
        toastEl.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastEl.classList.remove('show'), 2200);
    }

    async function saveInlineForm(form, field, force) {
        const type = form.dataset.autosaveType || '';
        const prevVal = field.dataset.prev ?? '';
        const currVal = field.value;
        if (!force && currVal === prevVal) return;

        const submitBtn = form.querySelector('button[type="submit"]');
        field.classList.add('is-saving');
        field.classList.remove('is-saved');
        if (submitBtn) submitBtn.disabled = true;
        try {
            const res = await fetch(form.getAttribute('action') || window.location.href, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                field.value = prevVal;
                showToast((data && data.message) || 'Không thể lưu thay đổi.', true);
                return;
            }
            field.dataset.prev = currVal;
            field.classList.add('is-saved');
            setTimeout(() => field.classList.remove('is-saved'), 1200);

            const row = form.closest('tr');
            if (type === 'variant_stock' && row) {
                const stCell = row.querySelector('.js-stock-status');
                if (stCell) {
                    const st = data.stock_state || (data.in_stock ? 'ok' : 'out');
                    if (st === 'ok') {
                        stCell.innerHTML = '<span class="stock-ok">Còn hàng</span>';
                    } else if (st === 'low') {
                        stCell.innerHTML = '<span class="stock-low">Sắp hết hàng</span>';
                    } else {
                        stCell.innerHTML = '<span class="stock-out">Hết hàng</span>';
                    }
                }
            } else if (type === 'order_status' && row) {
                const badge = row.querySelector('.js-order-badge');
                if (badge) {
                    badge.className = 'badge js-order-badge ' + (data.badge_class || '');
                    badge.textContent = data.label || '';
                }
                const payBadge = row.querySelector('.js-payment-badge');
                if (payBadge && data.payment_label) {
                    payBadge.className = 'badge js-payment-badge ' + (data.payment_badge_class || '');
                    payBadge.textContent = data.payment_label;
                }
                const navBadge = document.getElementById('admOnHoldBadge');
                if (navBadge && typeof data.on_hold_count === 'number') {
                    navBadge.textContent = String(data.on_hold_count);
                    navBadge.style.display = data.on_hold_count > 0 ? '' : 'none';
                }
            } else if (type === 'user_role' && row) {
                const badge = row.querySelector('.js-role-badge');
                if (badge) {
                    badge.className = 'badge js-role-badge ' + (data.badge_class || '');
                    badge.textContent = data.label || '';
                }
            }
            showToast(data.message || 'Đã lưu thay đổi.', false);
        } catch (err) {
            field.value = prevVal;
            showToast('Lỗi kết nối khi lưu thay đổi.', true);
        } finally {
            field.classList.remove('is-saving');
            if (submitBtn) submitBtn.disabled = false;
        }
    }

    document.querySelectorAll('.js-adm-autosave-form').forEach(form => {
        const field = form.querySelector('.js-adm-autosave-field');
        if (!field) return;

        if (form.dataset.manualSave === '1') {
            form.addEventListener('submit', e => {
                e.preventDefault();
                if (field.value === '' || Number(field.value) < 0) {
                    field.value = '0';
                }
                saveInlineForm(form, field, true);
            });
            return;
        }

        form.addEventListener('submit', e => e.preventDefault());
        if (field.tagName === 'SELECT') {
            field.addEventListener('change', () => saveInlineForm(form, field, false));
        }
    });
})();
</script>
</body>
</html>
