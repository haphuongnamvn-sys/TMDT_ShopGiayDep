</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-col footer-brand">
            <a href="<?= url('') ?>" class="footer-logo-lockup" aria-label="<?= e(SITE_NAME) ?>">
                <span class="brand-emblem" aria-hidden="true">
                    <img src="<?= asset('assets/images/logo-mark.svg') ?>?v=1" alt="" width="38" height="38">
                </span>
                <span class="brand-wordmark">
                    <span class="brand-name">MAPU<i class="brand-dot"></i></span>
                    <span class="brand-sub">GIÀY &middot; DÉP</span>
                </span>
            </a>
            <p class="footer-slogan"><?= e(SITE_SLOGAN) ?></p>
            <p><strong>Địa chỉ:</strong> <?= e(SITE_ADDRESS) ?></p>
            <p><strong>Điện thoại:</strong> <?= e(SITE_PHONE) ?></p>
            <p><strong>Email:</strong> <?= e(SITE_EMAIL) ?> &nbsp;|&nbsp; <strong>Hotline:</strong> <?= e(SITE_PHONE) ?></p>
        </div>

        <div class="footer-col">
            <h3>THÔNG TIN</h3>
            <ul>
                <li><a href="<?= url('thong-tin/cau-chuyen-mapu') ?>">Câu chuyện Mapu</a></li>
                <li><a href="<?= url('tin-tuc') ?>">Hoạt Động</a></li>
                <li><a href="<?= url('tin-tuc') ?>">Chia sẻ</a></li>
                <li><a href="<?= url('lien-he') ?>">Liên hệ</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h3>HỖ TRỢ</h3>
            <ul>
                <li><a href="<?= url('tai-khoan/don-hang') ?>">Trạng thái đơn hàng</a></li>
                <li><a href="<?= url('thong-tin/hinh-thuc-giao-hang') ?>">Hình thức giao hàng</a></li>
                <li><a href="<?= url('thong-tin/hinh-thuc-thanh-toan') ?>">Hình thức thanh toán</a></li>
                <li><a href="<?= url('thong-tin/huong-dan-chon-size') ?>">Hướng dẫn cách chọn Size</a></li>
                <li><a href="<?= url('thong-tin/chinh-sach-doi-size') ?>">Chính sách đổi Size</a></li>
                <li><a href="<?= url('thong-tin/chinh-sach-doi-tra') ?>">Chính sách đổi trả</a></li>
                <li><a href="<?= url('thong-tin/chinh-sach-bao-hanh') ?>">Chính sách bảo hành</a></li>
                <li><a href="<?= url('thong-tin/khach-hang-than-thiet') ?>">Chính sách khách hàng thân thiết</a></li>
                <li><a href="<?= url('thong-tin/chinh-sach-bao-mat') ?>">Chính sách bảo vệ thông tin khách hàng</a></li>
            </ul>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <p><?= e(SITE_NAME) ?> 2026. All rights reserved.</p>
            <div class="footer-legal-links">
                <a href="<?= url('thong-tin/dieu-khoan') ?>">Điều khoản</a>
                <a href="<?= url('thong-tin/chinh-sach-bao-mat') ?>">Chính Sách Bảo Mật</a>
                <a href="<?= url('thong-tin/huong-dan-su-dung') ?>">Hướng dẫn sử dụng</a>
            </div>
        </div>
    </div>
</footer>

<!-- Quick View Modal -->
<div class="modal-overlay" id="quickViewModal" aria-hidden="true">
    <div class="modal-dialog quick-view-dialog">
        <button type="button" class="modal-close" id="quickViewClose" aria-label="Đóng">&times;</button>
        <div id="quickViewBody" class="quick-view-body">
            <div class="qv-loading">Đang tải thông tin sản phẩm...</div>
        </div>
    </div>
</div>

<!-- Toast thông báo giỏ hàng -->
<div class="toast-box" id="toastBox"></div>

<?php require __DIR__ . '/chatbot-widget.php'; ?>

<script src="<?= asset('assets/js/app.js') ?>?v=7" defer></script>
<script src="<?= asset('assets/js/chatbot.js') ?>?v=5" defer></script>
</body>
</html>
