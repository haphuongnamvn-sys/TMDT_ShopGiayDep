<?php
/**
 * Module Giỏ hàng: Đặt hàng & Thanh toán (Checkout)
 */
$user = current_user($pdo);
if (!$user) {
    flash_set('error', 'Vui lòng đăng nhập để đặt hàng.');
    redirect('dang-nhap');
}

$cart = cart_get_detailed($pdo);
if (empty($cart['items'])) {
    flash_set('error', 'Giỏ hàng của bạn đang trống.');
    redirect('gio-hang');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        flash_set('error', 'Phiên làm việc hết hạn, vui lòng thử lại.');
        redirect('thanh-toan');
    }

    if (($_POST['form_action'] ?? '') === 'apply_coupon') {
        $code = strtoupper(trim((string)($_POST['coupon_code'] ?? '')));
        if ($code === '') {
            unset($_SESSION['coupon_code']);
        } else {
            $cStmt = $pdo->prepare("SELECT * FROM coupons WHERE UPPER(code) = ? AND is_active = 1 LIMIT 1");
            $cStmt->execute([$code]);
            if ($cStmt->fetch()) {
                $_SESSION['coupon_code'] = $code;
                flash_set('success', 'Áp dụng mã giảm giá "' . $code . '" thành công!');
            } else {
                flash_set('error', 'Mã giảm giá không hợp lệ.');
            }
        }
        redirect('thanh-toan');
    }

    $email   = trim((string)($_POST['customer_email'] ?? ''));
    $name    = trim((string)($_POST['customer_name'] ?? ''));
    $phone   = trim((string)($_POST['customer_phone'] ?? ''));
    $address = trim((string)($_POST['shipping_address'] ?? ''));
    $city    = trim((string)($_POST['shipping_city'] ?? 'Hà Nội'));
    $payment = in_array($_POST['payment_method'] ?? '', ['bank_transfer', 'cod'], true) ? $_POST['payment_method'] : 'bank_transfer';
    $note    = trim((string)($_POST['note'] ?? ''));

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '' || $phone === '' || $address === '') {
        flash_set('error', 'Vui lòng nhập đầy đủ Email, Họ tên, Số điện thoại và Địa chỉ nhận hàng.');
        redirect('thanh-toan');
    }

    $pdo->beginTransaction();
    try {
        $lastNum = 324;
        $maxRow = $pdo->query("SELECT order_code FROM orders ORDER BY id DESC LIMIT 1")->fetch();
        if ($maxRow && preg_match('/(\d+)/', $maxRow['order_code'], $m)) {
            $lastNum = max($lastNum, (int)$m[1]);
        }
        $orderCode = '#' . ($lastNum + 1);
        $status = ($payment === 'bank_transfer') ? 'on_hold' : 'processing';

        $stmt = $pdo->prepare("
            INSERT INTO orders (order_code, user_id, coupon_id, customer_name, customer_email, customer_phone, shipping_address, shipping_city, payment_method, coupon_code, discount_amount, subtotal, total, status, note)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $orderCode,
            $user ? (int)$user['id'] : null,
            $cart['coupon_id'] ?? null,
            $name, $email, $phone, $address, $city,
            $payment,
            $cart['coupon_code'],
            $cart['discount'],
            $cart['subtotal'],
            $cart['total'],
            $status,
            $note
        ]);
        $orderId = (int)$pdo->lastInsertId();

        $oiStmt = $pdo->prepare("
            INSERT INTO order_items (order_id, product_id, variant_id, product_name, color_name, size_label, price, quantity, line_total)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $decProd = $pdo->prepare("UPDATE products SET stock = CASE WHEN stock >= ? THEN stock - ? ELSE 0 END WHERE id = ?");
        $decVar  = $pdo->prepare("UPDATE product_variants SET stock = CASE WHEN stock >= ? THEN stock - ? ELSE 0 END WHERE id = ?");

        foreach ($cart['items'] as $item) {
            $oiStmt->execute([
                $orderId, $item['product_id'], $item['variant_id'],
                $item['name'], $item['color'], $item['size'],
                $item['price'], $item['qty'], $item['line_total']
            ]);
            $decProd->execute([$item['qty'], $item['qty'], $item['product_id']]);
            if ($item['variant_id']) {
                $decVar->execute([$item['qty'], $item['qty'], $item['variant_id']]);
            }
        }

        $pdo->commit();
        cart_clear($pdo);
        $_SESSION['last_order_id'] = $orderId;
        redirect('dat-hang-thanh-cong?id=' . $orderId);
    } catch (Throwable $e) {
        $pdo->rollBack();
        flash_set('error', 'Có lỗi khi tạo đơn hàng, vui lòng thử lại.');
        redirect('thanh-toan');
    }
}

$defaultEmail   = $user['email'] ?? '';
$defaultName    = $user ? trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) : '';
if ($defaultName === '' && $user) $defaultName = $user['display_name'] ?: $user['username'];
$defaultPhone   = $user['phone'] ?? '';
$defaultAddress = $user['address'] ?? '';
$defaultCity    = $user['city'] ?? 'Hà Nội';
$hasSavedAddr   = ($defaultName !== '' && $defaultAddress !== '' && $defaultPhone !== '');

$pageTitle = 'Thanh toán | ' . SITE_NAME;
require __DIR__ . '/../layout/header.php';
?>

<div class="container checkout-page">
    <div class="checkout-layout">
        <div class="checkout-form-col">
            <form method="post" action="<?= url('thanh-toan') ?>" id="checkoutForm">
                <?= csrf_field() ?>
                <input type="hidden" name="form_action" value="place_order">

                <section class="checkout-section">
                    <h2>Thông tin liên lạc</h2>
                    <div class="floating-field">
                        <label for="coEmail">Địa chỉ email</label>
                        <input type="email" id="coEmail" name="customer_email" required value="<?= e($defaultEmail) ?>" placeholder="example@gmail.com">
                    </div>
                </section>

                <section class="checkout-section">
                    <h2>Địa chỉ thanh toán</h2>

                    <?php if ($hasSavedAddr): ?>
                        <div class="saved-address-box" id="savedAddressBox">
                            <div>
                                <strong><?= e($defaultName) ?></strong><br>
                                <span><?= e($defaultAddress) ?>, <?= e($defaultCity) ?>, Việt Nam, <?= e($defaultPhone) ?></span>
                            </div>
                            <button type="button" class="link-edit-addr" id="toggleEditAddrBtn">Chỉnh sửa</button>
                        </div>
                    <?php endif; ?>

                    <div class="address-fields-grid <?= $hasSavedAddr ? 'is-collapsed' : '' ?>" id="addressFieldsGrid">
                        <div class="form-group">
                            <label>Họ và tên *</label>
                            <input type="text" name="customer_name" required value="<?= e($defaultName) ?>" placeholder="Nguyễn Văn A">
                        </div>
                        <div class="form-group">
                            <label>Số điện thoại *</label>
                            <input type="tel" name="customer_phone" required value="<?= e($defaultPhone) ?>" placeholder="0338 715 287">
                        </div>
                        <div class="form-group form-col-2">
                            <label>Địa chỉ nhận hàng *</label>
                            <input type="text" name="shipping_address" required value="<?= e($defaultAddress) ?>" placeholder="Số nhà, đường, phường/xã, quận/huyện">
                        </div>
                        <div class="form-group form-col-2">
                            <label>Tỉnh / Thành phố *</label>
                            <input type="text" name="shipping_city" required value="<?= e($defaultCity) ?>" placeholder="Hà Nội">
                        </div>
                    </div>
                </section>

                <section class="checkout-section">
                    <h2>Tùy chọn thanh toán</h2>
                    <div class="payment-options-box">
                        <label class="payment-option active" data-payment-card>
                            <div class="payment-option-head">
                                <input type="radio" name="payment_method" value="bank_transfer" checked>
                                <span>Chuyển khoản ngân hàng trực tiếp</span>
                            </div>
                            <div class="payment-option-desc">
                                Thực hiện thanh toán trực tiếp vào tài khoản ngân hàng của chúng tôi. Vui lòng sử dụng ID Đơn hàng của bạn làm tham chiếu thanh toán. Đơn hàng của bạn sẽ không được vận chuyển cho đến khi tiền đã vào tài khoản của chúng tôi.
                            </div>
                        </label>

                        <label class="payment-option" data-payment-card>
                            <div class="payment-option-head">
                                <input type="radio" name="payment_method" value="cod">
                                <span>Thanh toán khi nhận hàng</span>
                            </div>
                            <div class="payment-option-desc">
                                Thanh toán bằng tiền mặt trực tiếp cho nhân viên giao hàng khi bạn nhận và kiểm tra sản phẩm.
                            </div>
                        </label>
                    </div>
                </section>

                <section class="checkout-section">
                    <label class="checkbox-label">
                        <input type="checkbox" id="toggleOrderNote">
                        <span>Thêm ghi chú cho đơn hàng của bạn</span>
                    </label>
                    <div class="order-note-wrap" id="orderNoteWrap" style="display:none; margin-top:10px;">
                        <textarea name="note" rows="3" placeholder="Ghi chú về thời gian giao hàng, kiểm hàng..."></textarea>
                    </div>
                </section>

                <hr class="checkout-divider">
                <p class="checkout-terms">
                    Bằng cách tiến hành mua hàng, bạn đồng ý với <a href="<?= url('thong-tin/dieu-khoan') ?>">Điều khoản dịch vụ</a> và <a href="<?= url('thong-tin/chinh-sach-bao-mat') ?>">Chính sách bảo mật</a> của chúng tôi.
                </p>

                <button type="submit" class="btn-teal btn-full btn-place-order">Đặt hàng</button>
            </form>
        </div>

        <aside class="checkout-summary-col">
            <div class="checkout-summary-card">
                <h3>Tóm tắt đơn hàng</h3>

                <div class="co-items-list">
                    <?php foreach ($cart['items'] as $item): ?>
                        <div class="co-item">
                            <div class="co-item-thumb">
                                <img src="<?= asset($item['image']) ?>" alt="<?= e($item['name']) ?>">
                                <span class="co-qty-badge"><?= $item['qty'] ?></span>
                            </div>
                            <div class="co-item-info">
                                <div class="co-item-name"><?= e($item['name']) ?></div>
                                <div class="co-item-price"><?= format_vnd($item['price']) ?></div>
                                <?php if ($item['color'] !== '' || $item['size'] !== ''): ?>
                                    <div class="co-item-variant">
                                        <?= $item['color'] ? 'Color: ' . e($item['color']) : '' ?>
                                        <?= ($item['color'] && $item['size']) ? ' / ' : '' ?>
                                        <?= $item['size'] ? 'Size: ' . e($item['size']) : '' ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="co-item-total"><?= format_vnd($item['line_total']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <details class="coupon-accordion" <?= $cart['coupon_code'] ? 'open' : '' ?>>
                    <summary>Thêm mã giảm giá</summary>
                    <form method="post" action="<?= url('thanh-toan') ?>" class="coupon-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="form_action" value="apply_coupon">
                        <input type="text" name="coupon_code" value="<?= e($cart['coupon_code']) ?>" placeholder="MAPU10, MAPU50K...">
                        <button type="submit" class="btn-dark-sm">Áp dụng</button>
                    </form>
                </details>

                <div class="co-totals">
                    <div class="co-total-row">
                        <span>Tạm tính</span>
                        <span><?= format_vnd($cart['subtotal']) ?></span>
                    </div>
                    <?php if ($cart['discount'] > 0): ?>
                        <div class="co-total-row summary-discount">
                            <span>Giảm giá (<?= e($cart['coupon_code']) ?>)</span>
                            <span>-<?= format_vnd($cart['discount']) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="co-total-row co-grand-total">
                        <span>Tổng</span>
                        <strong><?= format_vnd($cart['total']) ?></strong>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</div>

<?php require __DIR__ . '/../layout/trust-strip.php'; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
