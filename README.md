# Website Bán Giày – Dép Mapu (Thuần PHP + MySQL)

Dự án xây dựng website thương mại điện tử **Giày – dép Mapu** bằng **PHP thuần** (không sử dụng WordPress hay framework nặng), tổ chức theo **kiến trúc Module hóa** gọn gàng cho cả giao diện khách hàng và hệ thống quản trị.

---

## 1. Tính năng nổi bật

### Giao diện khách hàng (Storefront)
- **Header 3 khối cố định (Sticky Header)**: Logo thương hiệu **MAPU** thiết kế riêng (SVG), thanh menu đa cấp căn giữa (`Trang chủ`, `Giày`, `Dép`, `Sandal`, `Giày thể thao`, `Phụ kiện`, `Tin tức`, `Liên hệ`), thanh tìm kiếm, giỏ hàng và icon tài khoản.
- **Trang chủ (`/`)**: Hero Banner *School in Style – Stridex Collection*, 5 nhóm danh mục nổi bật, lưới sản phẩm nổi bật kèm **Xem nhanh (Quick View)**, khối giới thiệu *Khám phá Mapu*, tin tức mới nhất, bản đồ cửa hàng tại Hà Nội, thanh 4 cam kết dịch vụ và Footer tối.
- **Sản phẩm & Danh mục (`/san-pham`, `/danh-muc/<slug>`)**:
  - Thanh bộ lọc cố định bên trái (Sticky Sidebar): lọc theo **Danh mục cha**, **Khoảng giá** (thanh trượt 2 đầu + ô nhập trực tiếp), **Màu sắc** (8 màu trực quan).
  - Luôn hiển thị sản phẩm còn hàng (`stock > 0`), hỗ trợ **lọc, sắp xếp và phân trang hoàn toàn bằng AJAX** không tải lại trang.
- **Chi tiết sản phẩm (`/san-pham/<slug>`)**:
  - Thư viện ảnh biến thể bên dưới ảnh đại diện chính + phóng to ảnh (Lightbox).
  - Chọn **Màu sắc** & **Kích thước (Size)** tự động cập nhật **ảnh biến thể, giá bán riêng theo biến thể** và số lượng tồn kho.
  - Hỗ trợ **Thêm vào giỏ hàng (AJAX)** và **Đặt hàng ngay**, tab Mô tả / Thông tin bổ sung / Đánh giá khách hàng.
- **Giỏ hàng (`/gio-hang`) & Thanh toán (`/thanh-toan`)**:
  - Bắt buộc đăng nhập để thêm sản phẩm vào giỏ hàng và đặt hàng.
  - Giỏ hàng lưu bền vững theo từng tài khoản trong bảng `user_carts` (đăng xuất hủy sạch session, đăng nhập lại vẫn giữ nguyên giỏ hàng riêng).
  - Cập nhật số lượng, xóa sản phẩm, áp mã giảm giá (`MAPU10`, `MAPU50K`, `FREESHIP`) mượt mà bằng AJAX.
  - Hỗ trợ **Thanh toán trực tuyến SePay / VietQR** (tự động xác nhận qua IPN, giữ chỗ đơn hàng trong 15 phút) và **Thanh toán khi nhận hàng (COD)**, tự động trừ tồn kho và hiển thị trang xác nhận đơn hàng (`/dat-hang-thanh-cong`).
- **Tài khoản khách hàng (`/dang-nhap`, `/dang-ky`, `/tai-khoan`)**:
  - Tách riêng trang Đăng nhập và Đăng ký.
  - Quản lý Hồ sơ tài khoản, Lịch sử đơn hàng, Địa chỉ giao hàng và mục **Đổi mật khẩu** riêng.
  - Phân quyền 2 vai trò rõ ràng: **Quản trị viên (`admin`)** và **Khách hàng (`customer`)**. Khi đăng nhập bằng tài khoản Quản trị viên sẽ chuyển thẳng vào trang Quản trị trước, đồng thời vẫn có thể chuyển sang xem và mua sắm trên giao diện cửa hàng.
- **Tin tức (`/tin-tuc`) & Liên hệ (`/lien-he`)**: Danh sách & chi tiết bài viết có bình luận; biểu mẫu liên hệ lưu trực tiếp vào cơ sở dữ liệu.
- **Chatbot AI Tư vấn sản phẩm (`/api/chatbot`)**: Tích hợp trực tiếp **Google Gemini API** kết hợp đọc dữ liệu thật từ MySQL `mapu_shop` (danh mục, sản phẩm còn hàng, màu/size, khoảng giá biến thể và mã giảm giá). Trả về lời tư vấn kèm **thẻ sản phẩm gợi ý** (ảnh, giá, link bấm thẳng vào trang chi tiết) và lưu lịch sử trò chuyện trong `localStorage` (không tạo thêm bảng phụ trong CSDL).

### Hệ thống Quản trị thuần PHP (`/quan-tri`)
- **Thanh điều hướng cố định (`100vh`)** gồm các phân hệ độc lập, tách riêng màn hình Danh sách và màn hình Thêm/Sửa:
  1. **Tổng quan**: KPI doanh thu, sản phẩm bán chạy, đơn chờ duyệt, cảnh báo tồn kho, đơn hàng & đánh giá gần đây.
  2. **Danh mục**: Quản lý danh mục cha/con, tự động sinh đường dẫn (`slug`) duy nhất, chặn xóa an toàn.
  3. **Sản phẩm (gộp quản lý Hàng trong kho)**: Giao diện tạo/sửa sản phẩm 2 cột hiện đại — tự sinh mã SKU, tải ảnh đại diện & nhiều ảnh biến thể (`product_images`), tạo bảng biến thể (`product_variants` + `colors`) và nhập giá riêng theo từng biến thể, tùy chỉnh bảng **Thông tin bổ sung** (`product_specs`), chọn danh mục cha–con tự đồng bộ; kèm tab **Hàng trong kho** quản lý tồn kho từng biến thể (lưu bằng AJAX) và **xuất báo cáo CSV**.
  4. **Đơn hàng**: Lọc theo trạng thái, hiển thị chi tiết thời gian đặt & trạng thái thanh toán SePay/COD, đổi trạng thái đơn hàng **tự động lưu AJAX** không cần tải lại trang.
  5. **Thống kê doanh thu**: Biểu đồ doanh thu theo ngày với **Chart.js**, bảng chi tiết theo ngày và **xuất báo cáo CSV**.
  6. **Tài khoản & Phân quyền**: Thêm tài khoản, phân quyền nhanh (tự lưu AJAX), bảo vệ không tự hạ quyền hoặc tự xóa tài khoản đang đăng nhập.
  7. **Tin tức**: Đăng và xóa bài viết tin tức.
  8. **Mã giảm giá**: Tạo và quản lý mã giảm theo `%` hoặc số tiền cố định (kiểm tra trùng mã).
  9. **Liên hệ**: Xem hộp thư liên hệ của khách hàng kèm bộ đếm tin chưa đọc.
- **Bảo mật & Hiệu năng**:
  - Ẩn đường dẫn quản trị mặc định (`/wp-admin`, `/wp-login.php`, `/admin` trả về 404 nếu chưa đăng nhập admin).
  - Chống **Brute Force** (khóa tạm sau 5 lần sai), **CSRF Token**, mã hóa mật khẩu `password_hash`, truy vấn **PDO Prepared Statements** chống SQL Injection, escape đầu ra chống XSS, nén GZIP và `loading="lazy"` cho ảnh.

---

## 2. Cấu trúc thư mục (Modular)

```text
TMDT_ShopGiayDep/
├── index.php                     # Front Controller điều hướng toàn hệ thống
├── router.php                    # Router hỗ trợ chạy PHP Built-in Server
├── .htaccess                     # Cấu hình URL sạch (Apache)
├── config/
│   ├── app.php                   # Thông tin cấu hình website
│   ├── database.php              # Kết nối PDO MySQL & tự động khởi tạo CSDL chuẩn 3NF
│   ├── sepay.php                 # Cấu hình cổng thanh toán SePay / VietQR
│   ├── chatbot.php               # Cấu hình Chatbot AI (Google Gemini API)
│   └── chatbot.local.example.php # File mẫu chứa GEMINI_API_KEY cục bộ
├── database/
│   ├── mapu_shop.sql             # Script SQL chuẩn 3NF cho MySQL (18 bảng)
│   └── seed.php                  # Dữ liệu mẫu tự động (47 sản phẩm, biến thể, đơn hàng, tin tức)
├── includes/
│   ├── helpers.php               # Hàm tiện ích (format tiền/ngày, slug, CSRF, flash...)
│   ├── auth.php                  # Phiên đăng nhập, phân quyền & chống Brute Force
│   ├── cart.php                  # Nghiệp vụ giỏ hàng bền vững (user_carts) & mã giảm giá
│   └── sepay.php                 # Xử lý tạo giao dịch, chữ ký & xác thực thanh toán SePay
├── api/
│   ├── handlers.php              # API JSON cho AJAX Giỏ hàng & Quick View
│   ├── chatbot.php               # API Chatbot AI tư vấn sản phẩm (Gemini + dữ liệu MySQL)
│   ├── sepay-ipn.php             # Webhook IPN nhận thông báo thanh toán tự động từ SePay
│   └── payment-status.php        # API kiểm tra trạng thái thanh toán đơn hàng theo thời gian thực
├── assets/
│   ├── css/                      # style.css (Khách hàng), admin.css (Quản trị), chatbot.css
│   ├── js/                       # app.js (AJAX bộ lọc, giỏ hàng, Quick View), chatbot.js
│   └── images/                   # logo-mark.svg, banners/, products/, news/
│
├── modules/                      # CÁC MODULE GIAO DIỆN KHÁCH HÀNG
│   ├── layout/                   # header.php, footer.php, trust-strip.php, chatbot-widget.php
│   ├── trang-chu/                # index.php
│   ├── san-pham/                 # list.php, detail.php
│   ├── gio-hang/                 # index.php, checkout.php, sepay-redirect.php, success.php
│   ├── tai-khoan/                # index.php, action.php, login.php, register.php,
│   │                             # profile.php, orders.php, address.php, password.php
│   ├── tin-tuc/                  # list.php, detail.php
│   ├── lien-he/                  # index.php
│   └── thong-tin/                # page.php, 404.php
│
└── admin/                        # CÁC MODULE GIAO DIỆN QUẢN TRỊ
    ├── index.php                 # Khung quản trị & thanh điều hướng cố định
    ├── actions.php               # Bộ điều phối POST / Xuất CSV
    └── modules/
        ├── tong-quan/            # index.php
        ├── danh-muc/             # index.php, list.php, form.php, action.php
        ├── san-pham/             # index.php, list.php, form.php, inventory.php, action.php
        ├── don-hang/             # index.php, action.php
        ├── kho-hang/             # index.php, action.php (xử lý lưu tồn kho AJAX & xuất CSV)
        ├── doanh-thu/            # index.php, action.php
        ├── tai-khoan/            # index.php, list.php, form.php, action.php
        ├── tin-tuc/              # index.php, list.php, form.php, action.php
        ├── ma-giam-gia/          # index.php, list.php, form.php, action.php
        └── lien-he/              # index.php, action.php
```

---

## 3. Thiết kế Cơ sở dữ liệu (Chuẩn hóa 1NF → 2NF → 3NF)

CSDL gồm **18 bảng quan hệ** trong `database/mapu_shop.sql`, được chuẩn hóa đầy đủ khóa chính / khóa ngoại (và tự động di trú mượt nếu nâng cấp từ bản cũ):
- **Đạt 1NF**: Loại bỏ hoàn toàn các cột lưu chuỗi JSON (`gallery_json`, `specs_json`) bằng 2 bảng con `product_images` và `product_specs`.
- **Đạt 2NF**: Bảng trung gian N–N `product_categories(product_id, category_id)` không có thuộc tính phụ thuộc bộ phận.
- **Đạt 3NF**: Tách bảng danh mục màu `colors(id, name, hex_code)` cho `product_variants(color_id)` để loại bỏ phụ thuộc bắc cầu `color_name → color_hex`; chuẩn hóa `user_carts(user_id, product_id, variant_id, quantity)`; bổ sung bảng `payment_logs(order_id)` lưu nhật ký giao dịch webhook SePay IPN và đầy đủ khóa ngoại (`orders.coupon_id`, `order_items.product_id/variant_id`, `reviews.user_id`, `posts.author_id`, `post_comments.user_id`).
- Các cột địa chỉ giao hàng và giá trên `orders` / `order_items` được giữ làm **Snapshot hóa đơn** tại thời điểm giao dịch theo đúng chuẩn nghiệp vụ TMĐT.

---

## 4. Yêu cầu hệ thống & Hướng dẫn cài đặt

- **PHP** `>= 8.0` (bật các extension `pdo_mysql`, `curl`, `openssl`)
- **MySQL / MariaDB** (tích hợp sẵn trong **XAMPP** / Laragon)
- **Apache** (bật `mod_rewrite`) hoặc **PHP Built-in Server**

### Cách 1: Chạy trên XAMPP / Laragon (Khuyên dùng)
1. Clone dự án vào thư mục webroot (`xampp/htdocs/` hoặc `laragon/www/`):
   ```bash
   git clone https://github.com/haphuongnamvn-sys/TMDT_ShopGiayDep.git
   ```
2. Mở **XAMPP Control Panel**, bấm **Start** cả **Apache** và **MySQL** (kiểm tra cổng MySQL `3307`/`3306` trong `config/database.php` cho khớp với máy của bạn).
3. *(Tùy chọn)* Import `database/mapu_shop.sql` vào phpMyAdmin. Nếu chưa tạo database `mapu_shop`, hệ thống sẽ **tự động tạo database, tạo đủ 18 bảng chuẩn 3NF và nạp toàn bộ dữ liệu mẫu** ở lần truy cập đầu tiên.
4. Truy cập trình duyệt: `http://localhost/TMDT_ShopGiayDep` (hoặc `http://localhost:8080/TMDT_ShopGiayDep` nếu Apache chạy cổng `8080`).

### Cách 2: Chạy bằng PHP Built-in Server (kết nối MySQL XAMPP)
```bash
cd TMDT_ShopGiayDep
php -S localhost:8000 router.php
```
Đảm bảo dịch vụ **MySQL** trên XAMPP đang chạy, sau đó mở trình duyệt tại `http://localhost:8000`.

---

## 5. Thiết lập thanh toán SePay / VietQR (Test Mode)

Để trải nghiệm trọn vẹn luồng thanh toán trực tuyến và **tự động xác nhận trạng thái `Đã thanh toán` qua IPN** trên môi trường local (`localhost`), cần mở đường hầm công khai bằng **Ngrok** để máy chủ SePay có thể gọi webhook về máy cục bộ.

### Bước 1: Bật XAMPP và chạy Ngrok
Mở terminal và chạy lệnh tương ứng với cổng Apache trên máy của bạn:
```bash
# Nếu Apache chạy cổng mặc định 80
ngrok http 80

# Hoặc nếu Apache chạy cổng 8080
ngrok http 8080
```
Copy đường dẫn HTTPS mà Ngrok cung cấp (ví dụ: `https://your-domain.ngrok-free.dev`).

### Bước 2: Cấu hình `config/sepay.php`
Mở file `config/sepay.php` và cập nhật lại `app_url` (cũng như `merchant_id` / `secret_key` nếu dùng tài khoản SePay Sandbox riêng):
```php
return [
    'merchant_id'    => getenv('SEPAY_MERCHANT_ID') ?: 'YOUR_MERCHANT_ID',
    'secret_key'     => getenv('SEPAY_SECRET_KEY') ?: 'YOUR_SECRET_KEY',
    'checkout_url'   => getenv('SEPAY_CHECKOUT_URL') ?: 'https://pay-sandbox.sepay.vn/v1/checkout/init',
    'app_url'        => rtrim((string)(getenv('SEPAY_APP_URL') ?: 'https://your-domain.ngrok-free.dev/TMDT_ShopGiayDep'), '/'),
    'expire_minutes' => max(1, (int)(getenv('SEPAY_EXPIRE_MINUTES') ?: 15)),
    'currency'       => 'VND',
    'payment_method' => 'BANK_TRANSFER',
];
```

### Bước 3: Cấu hình IPN URL trên SePay Sandbox
1. Đăng nhập trang quản trị SePay tại `https://my.sepay.vn` và bật chế độ **Test Mode (Sandbox)**.
2. Vào mục **Cấu hình Merchant / IPN**.
3. Điền **IPN URL** trỏ về endpoint nhận webhook của dự án:
   ```text
   https://your-domain.ngrok-free.dev/TMDT_ShopGiayDep/api/sepay-ipn
   ```
4. Bấm **Lưu / Cập nhật**.

### Bước 4: Kiểm thử luồng thanh toán
1. Truy cập website thông qua link Ngrok: `https://your-domain.ngrok-free.dev/TMDT_ShopGiayDep`.
2. Đăng nhập tài khoản khách hàng, chọn sản phẩm và đặt hàng với phương thức **Thanh toán trực tuyến SePay / VietQR**.
3. Trên trang SePay Sandbox, xác nhận thanh toán thử nghiệm → hệ thống tự động quay về trang xác nhận đơn hàng, nhận IPN và cập nhật trạng thái bên Quản trị thành **Đã thanh toán** / **Đang xử lý**.

> **Lưu ý khi làm việc nhóm:** Tại một thời điểm, mỗi tài khoản SePay Sandbox chỉ nhận **1 IPN URL duy nhất**. Nếu nhiều thành viên dùng chung tài khoản test, người đang kiểm thử cần cập nhật lại IPN URL về link Ngrok của máy mình (và tránh commit đè link Ngrok cá nhân trong `config/sepay.php`).

---

## 6. Tài khoản & Mã giảm giá mẫu

- **Đăng nhập:** `/dang-nhap`
  - **Quản trị viên:** `admin` / `admin123`
  - **Khách hàng:** `khachhang` / `123456`
- **Mã giảm giá thử nghiệm:**
  - `MAPU10` — Giảm 10% (đơn từ 300.000 ₫)
  - `MAPU50K` — Giảm 50.000 ₫ (đơn từ 500.000 ₫)
  - `FREESHIP` — Giảm 30.000 ₫ (đơn từ 200.000 ₫)

---

## 7. Cấu hình Chatbot AI (Google Gemini API)

1. Lấy API Key miễn phí tại `https://aistudio.google.com/apikey`.
2. Copy `config/chatbot.local.example.php` thành `config/chatbot.local.php` (file này đã có trong `.gitignore` nên không bị đẩy lên GitHub).
3. Dán API Key vào dòng `define('GEMINI_API_KEY', '...');` trong `config/chatbot.local.php`, sau đó mở web và bấm nút **Tư vấn AI** ở góc phải dưới màn hình.
