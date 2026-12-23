<?php
/**
 * Module Liên hệ
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        flash_set('error', 'Phiên làm việc hết hạn, vui lòng thử lại.');
        redirect('lien-he');
    }

    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $phone    = trim((string)($_POST['phone'] ?? ''));
    $email    = trim((string)($_POST['email'] ?? ''));
    $subject  = trim((string)($_POST['subject'] ?? 'Tư vấn sản phẩm'));
    $message  = trim((string)($_POST['message'] ?? ''));

    if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $message === '') {
        flash_set('error', 'Vui lòng điền đầy đủ Họ tên, Email hợp lệ và Nội dung liên hệ.');
        redirect('lien-he');
    }

    $stmt = $pdo->prepare("INSERT INTO contacts (full_name, phone, email, subject, message) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$fullName, $phone, $email, $subject, $message]);
    flash_set('success', 'Cảm ơn bạn đã liên hệ! Giày - dép Mapu sẽ phản hồi trong thời gian sớm nhất.');
    redirect('lien-he');
}

$pageTitle = 'Liên hệ | ' . SITE_NAME;
require __DIR__ . '/../layout/header.php';
?>

<section class="contact-hero">
    <div class="container">
        <div class="contact-kicker">LIÊN HỆ VỚI CHÚNG TÔI</div>
        <h1>Chúng tôi luôn sẵn sàng hỗ trợ bạn</h1>
        <p>Nếu bạn có bất kỳ câu hỏi nào về sản phẩm, đơn hàng hoặc dịch vụ, hãy liên hệ với Giày – dép Mapu. Chúng tôi sẽ phản hồi sớm nhất có thể.</p>
    </div>
</section>

<div class="container contact-main">
    <div class="contact-grid">
        <aside class="contact-info-card">
            <h2>Thông tin liên hệ</h2>
            <p class="contact-info-intro">Hãy liên hệ với chúng tôi để được tư vấn và hỗ trợ trong quá trình mua sắm.</p>

            <div class="contact-info-item">
                <div class="ci-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                </div>
                <div>
                    <h4>Địa chỉ</h4>
                    <p>Hà Nội, Việt Nam</p>
                </div>
            </div>

            <div class="contact-info-item">
                <div class="ci-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                </div>
                <div>
                    <h4>Điện thoại</h4>
                    <p><?= e(SITE_PHONE) ?></p>
                </div>
            </div>

            <div class="contact-info-item">
                <div class="ci-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                </div>
                <div>
                    <h4>Email</h4>
                    <p><?= e(SITE_CONTACT_EMAIL) ?></p>
                </div>
            </div>

            <div class="contact-info-item">
                <div class="ci-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                </div>
                <div>
                    <h4>Thời gian làm việc</h4>
                    <p><?= e(SITE_HOURS) ?></p>
                </div>
            </div>
        </aside>

        <div class="contact-form-card">
            <h2>Gửi tin nhắn cho chúng tôi</h2>
            <p class="contact-form-intro">Điền thông tin vào biểu mẫu bên dưới và chúng tôi sẽ liên hệ lại với bạn.</p>

            <form method="post" action="<?= url('lien-he') ?>">
                <?= csrf_field() ?>
                <div class="form-row-2">
                    <div class="form-group">
                        <label>Họ và tên</label>
                        <input type="text" name="full_name" required placeholder="Nhập họ và tên">
                    </div>
                    <div class="form-group">
                        <label>Số điện thoại</label>
                        <input type="tel" name="phone" placeholder="Nhập số điện thoại">
                    </div>
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required placeholder="Nhập địa chỉ email">
                </div>

                <div class="form-group">
                    <label>Chủ đề</label>
                    <select name="subject">
                        <option value="Tư vấn sản phẩm & chọn Size">Chọn chủ đề</option>
                        <option value="Tư vấn sản phẩm & chọn Size">Tư vấn sản phẩm &amp; chọn Size</option>
                        <option value="Kiểm tra trạng thái đơn hàng">Kiểm tra trạng thái đơn hàng</option>
                        <option value="Yêu cầu đổi trả / bảo hành">Yêu cầu đổi trả / bảo hành</option>
                        <option value="Hợp tác kinh doanh">Hợp tác kinh doanh</option>
                        <option value="Góp ý dịch vụ">Góp ý dịch vụ</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Nội dung</label>
                    <textarea name="message" rows="5" required placeholder="Nhập nội dung bạn muốn gửi..."></textarea>
                </div>

                <button type="submit" class="btn-teal btn-full">Gửi tin nhắn &rarr;</button>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layout/trust-strip.php'; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
