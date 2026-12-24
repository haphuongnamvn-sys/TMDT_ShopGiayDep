<?php
/**
 * Module Giỏ hàng: Xem giỏ hàng, cập nhật số lượng & áp mã giảm giá
 */
if (!is_logged_in($pdo)) {
    cart_clear();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        flash_set('error', 'Vui lòng đăng nhập để mua sản phẩm.');
        redirect('dang-nhap');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        flash_set('error', 'Phiên làm việc hết hạn, vui lòng thử lại.');
        redirect('gio-hang');
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'update_qty') {
        cart_update((string)($_POST['key'] ?? ''), (int)($_POST['qty'] ?? 1), $pdo);
        redirect('gio-hang');
    }
    if ($action === 'remove') {
        cart_remove((string)($_POST['key'] ?? ''), $pdo);
        flash_set('success', 'Đã xóa sản phẩm khỏi giỏ hàng.');
        redirect('gio-hang');
    }
    if ($action === 'apply_coupon') {
        $code = strtoupper(trim((string)($_POST['coupon_code'] ?? '')));
        if ($code === '') {
            unset($_SESSION['coupon_code']);
            flash_set('success', 'Đã gỡ mã giảm giá.');
        } else {
            $cStmt = $pdo->prepare("SELECT * FROM coupons WHERE UPPER(code) = ? AND is_active = 1 LIMIT 1");
            $cStmt->execute([$code]);
            $coupon = $cStmt->fetch();
            if ($coupon) {
                $_SESSION['coupon_code'] = $coupon['code'];
                flash_set('success', 'Áp dụng mã giảm giá "' . $coupon['code'] . '" thành công!');
            } else {
                flash_set('error', 'Mã giảm giá không hợp lệ hoặc đã hết hạn.');
            }
        }
        redirect('gio-hang');
    }
}

$cart = cart_get_detailed($pdo);
$pageTitle = 'Giỏ hàng | ' . SITE_NAME;
require __DIR__ . '/../layout/header.php';
?>

<div class="container cart-page" id="cartPageRoot" data-shop-url="<?= e(url('san-pham')) ?>">
    <?php if (empty($cart['items'])): ?>
        <div class="empty-state">
            <h2>Giỏ hàng của bạn đang trống</h2>
            <p>Khám phá ngay các mẫu giày thể thao, giày da, dép và sandal chính hãng tại Mapu.</p>
            <a href="<?= url('san-pham') ?>" class="btn-teal">Tiếp tục mua sắm</a>
        </div>
    <?php else: ?>
        <div class="cart-layout" id="cartLayout">
            <div class="cart-table-col">
                <div class="cart-head-row">
                    <span>SẢN PHẨM</span>
                    <span>TỔNG</span>
                </div>

                <?php foreach ($cart['items'] as $item): ?>
                    <div class="cart-item-row" data-cart-key="<?= e($item['key']) ?>" data-max-stock="<?= (int)$item['max_stock'] ?>">
                        <div class="cart-item-main">
                            <a href="<?= url('san-pham/' . $item['slug']) ?>" class="cart-item-thumb">
                                <img src="<?= asset($item['image']) ?>" alt="<?= e($item['name']) ?>">
                            </a>
                            <div class="cart-item-details">
                                <a href="<?= url('san-pham/' . $item['slug']) ?>" class="cart-item-name"><?= e($item['name']) ?></a>
                                <div class="cart-item-unit-price"><?= format_vnd($item['price']) ?></div>
                                <?php if ($item['color'] !== '' || $item['size'] !== ''): ?>
                                    <div class="cart-item-variant">
                                        <?= $item['color'] !== '' ? 'Color: ' . e($item['color']) : '' ?>
                                        <?= ($item['color'] !== '' && $item['size'] !== '') ? ' / ' : '' ?>
                                        <?= $item['size'] !== '' ? 'Size: ' . e($item['size']) : '' ?>
                                    </div>
                                <?php endif; ?>

                                <div class="cart-item-controls">
                                    <form method="post" action="<?= url('gio-hang') ?>" class="inline-qty-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update_qty">
                                        <input type="hidden" name="key" value="<?= e($item['key']) ?>">
                                        <div class="qty-stepper qty-stepper-sm">
                                            <button type="submit" name="qty" value="<?= max(0, $item['qty'] - 1) ?>" class="qty-btn js-cart-qty-btn" data-delta="-1">&minus;</button>
                                            <span class="qty-display js-cart-qty-val"><?= $item['qty'] ?></span>
                                            <button type="submit" name="qty" value="<?= min($item['max_stock'], $item['qty'] + 1) ?>" class="qty-btn js-cart-qty-btn" data-delta="1">+</button>
                                        </div>
                                    </form>

                                    <form method="post" action="<?= url('gio-hang') ?>" class="inline-remove-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="key" value="<?= e($item['key']) ?>">
                                        <button type="submit" class="btn-trash-icon js-cart-remove-btn" title="Xóa sản phẩm">
                                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="cart-item-total js-cart-line-total">
                            <?= format_vnd($item['line_total']) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <aside class="cart-summary-col">
                <div class="cart-summary-head">TỔNG CỘNG GIỎ HÀNG</div>

                <details class="coupon-accordion" <?= $cart['coupon_code'] ? 'open' : '' ?>>
                    <summary>Thêm mã giảm giá</summary>
                    <form method="post" action="<?= url('gio-hang') ?>" class="coupon-form" id="cartCouponForm">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="apply_coupon">
                        <input type="text" name="coupon_code" id="cartCouponInput" value="<?= e($cart['coupon_code']) ?>" placeholder="Nhập mã (VD: MAPU10, MAPU50K)">
                        <button type="submit" class="btn-dark-sm">Áp dụng</button>
                    </form>
                </details>

                <div id="cartDiscountLines" style="<?= $cart['discount'] > 0 ? '' : 'display:none;' ?>">
                    <div class="summary-line">
                        <span>Tạm tính</span>
                        <span id="cartSubtotalVal"><?= format_vnd($cart['subtotal']) ?></span>
                    </div>
                    <div class="summary-line summary-discount">
                        <span>Giảm giá (<span id="cartCouponLabel"><?= e($cart['coupon_code']) ?></span>)</span>
                        <span id="cartDiscountVal">-<?= format_vnd($cart['discount']) ?></span>
                    </div>
                </div>

                <div class="summary-total-line">
                    <span>Tổng ước tính</span>
                    <strong id="cartTotalVal"><?= format_vnd($cart['total']) ?></strong>
                </div>

                <a href="<?= url('thanh-toan') ?>" class="btn-teal btn-full btn-checkout">Tiến hành thanh toán</a>
            </aside>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/trust-strip.php'; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
