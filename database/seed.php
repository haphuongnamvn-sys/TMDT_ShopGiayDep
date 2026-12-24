<?php
/**
 * Khởi tạo bảng MySQL (InnoDB, chuẩn 3NF đầy đủ khóa ngoại) & dữ liệu mẫu cho website Giày - dép Mapu
 * Dữ liệu bám sát 100% báo cáo TMDT.docx (danh mục, 47 sản phẩm, biến thể, đơn hàng, tin tức, đánh giá)
 */

class MapuSeeder
{
    public static function initialize(PDO $pdo): void
    {
        self::createTables($pdo);
        self::seedData($pdo);
    }

    private static function createTables(PDO $pdo): void
    {
        $engine = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        $queries = [
            "CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(60) NOT NULL UNIQUE,
                email VARCHAR(120) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                first_name VARCHAR(80) DEFAULT '',
                last_name VARCHAR(80) DEFAULT '',
                display_name VARCHAR(120) DEFAULT '',
                phone VARCHAR(30) DEFAULT '',
                address VARCHAR(255) DEFAULT '',
                city VARCHAR(100) DEFAULT 'Hà Nội',
                role VARCHAR(20) NOT NULL DEFAULT 'customer',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )$engine",

            "CREATE TABLE IF NOT EXISTS categories (
                id INT AUTO_INCREMENT PRIMARY KEY,
                parent_id INT NULL,
                name VARCHAR(120) NOT NULL,
                slug VARCHAR(140) NOT NULL UNIQUE,
                description TEXT,
                sort_order INT DEFAULT 0,
                CONSTRAINT fk_cat_parent FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
            )$engine",

            "CREATE TABLE IF NOT EXISTS products (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(255) NOT NULL,
                slug VARCHAR(255) NOT NULL UNIQUE,
                sku VARCHAR(60) DEFAULT '',
                price INT NOT NULL DEFAULT 0,
                sale_price INT NULL,
                short_desc TEXT,
                description TEXT,
                image VARCHAR(255) NOT NULL,
                stock INT NOT NULL DEFAULT 10,
                is_featured TINYINT(1) NOT NULL DEFAULT 0,
                status VARCHAR(20) NOT NULL DEFAULT 'published',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )$engine",

            "CREATE TABLE IF NOT EXISTS product_categories (
                product_id INT NOT NULL,
                category_id INT NOT NULL,
                PRIMARY KEY (product_id, category_id),
                CONSTRAINT fk_pc_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
                CONSTRAINT fk_pc_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
            )$engine",

            "CREATE TABLE IF NOT EXISTS product_images (
                id INT AUTO_INCREMENT PRIMARY KEY,
                product_id INT NOT NULL,
                image_path VARCHAR(255) NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                CONSTRAINT fk_pi_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
            )$engine",

            "CREATE TABLE IF NOT EXISTS product_specs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                product_id INT NOT NULL,
                spec_label VARCHAR(100) NOT NULL,
                spec_value VARCHAR(255) NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                CONSTRAINT fk_ps_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
            )$engine",

            "CREATE TABLE IF NOT EXISTS colors (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(60) NOT NULL UNIQUE,
                hex_code VARCHAR(20) NOT NULL DEFAULT '#111111'
            )$engine",

            "CREATE TABLE IF NOT EXISTS product_variants (
                id INT AUTO_INCREMENT PRIMARY KEY,
                product_id INT NOT NULL,
                color_id INT NOT NULL,
                size_label VARCHAR(20) NOT NULL DEFAULT '40',
                price INT NULL,
                stock INT NOT NULL DEFAULT 10,
                image VARCHAR(255) DEFAULT '',
                UNIQUE KEY uq_product_color_size (product_id, color_id, size_label),
                CONSTRAINT fk_var_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
                CONSTRAINT fk_var_color FOREIGN KEY (color_id) REFERENCES colors(id) ON DELETE RESTRICT
            )$engine",

            "CREATE TABLE IF NOT EXISTS coupons (
                id INT AUTO_INCREMENT PRIMARY KEY,
                code VARCHAR(50) NOT NULL UNIQUE,
                discount_type VARCHAR(20) NOT NULL DEFAULT 'percent',
                discount_value INT NOT NULL DEFAULT 10,
                min_order INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )$engine",

            "CREATE TABLE IF NOT EXISTS user_carts (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                product_id INT NOT NULL,
                variant_id INT NULL,
                quantity INT NOT NULL DEFAULT 1,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_user_cart_item (user_id, product_id, variant_id),
                CONSTRAINT fk_uc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_uc_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
                CONSTRAINT fk_uc_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE CASCADE
            )$engine",

            "CREATE TABLE IF NOT EXISTS orders (
                id INT AUTO_INCREMENT PRIMARY KEY,
                order_code VARCHAR(30) NOT NULL UNIQUE,
                user_id INT NULL,
                coupon_id INT NULL,
                customer_name VARCHAR(120) NOT NULL,
                customer_email VARCHAR(120) NOT NULL,
                customer_phone VARCHAR(30) NOT NULL,
                shipping_address VARCHAR(255) NOT NULL,
                shipping_city VARCHAR(100) DEFAULT 'Hà Nội',
                payment_method VARCHAR(30) NOT NULL DEFAULT 'bank_transfer',
                coupon_code VARCHAR(50) DEFAULT '',
                discount_amount INT NOT NULL DEFAULT 0,
                subtotal INT NOT NULL DEFAULT 0,
                total INT NOT NULL DEFAULT 0,
                status VARCHAR(30) NOT NULL DEFAULT 'on_hold',
                payment_status VARCHAR(20) NOT NULL DEFAULT 'unpaid',
                sepay_transaction_id VARCHAR(100) NULL,
                paid_at DATETIME NULL,
                payment_expires_at DATETIME NULL,
                note TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_orders_sepay_expire (payment_method, payment_status, payment_expires_at),
                CONSTRAINT fk_order_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
                CONSTRAINT fk_order_coupon FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE SET NULL
            )$engine",

            "CREATE TABLE IF NOT EXISTS payment_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                order_id INT NULL,
                order_code VARCHAR(30) DEFAULT '',
                transaction_id VARCHAR(100) NULL UNIQUE,
                amount INT NOT NULL DEFAULT 0,
                event_type VARCHAR(50) NOT NULL DEFAULT '',
                raw_payload LONGTEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_pl_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
            )$engine",

            "CREATE TABLE IF NOT EXISTS order_items (
                id INT AUTO_INCREMENT PRIMARY KEY,
                order_id INT NOT NULL,
                product_id INT NULL,
                variant_id INT NULL,
                product_name VARCHAR(255) NOT NULL,
                color_name VARCHAR(60) DEFAULT '',
                size_label VARCHAR(20) DEFAULT '',
                price INT NOT NULL,
                quantity INT NOT NULL DEFAULT 1,
                line_total INT NOT NULL,
                CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
                CONSTRAINT fk_oi_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
                CONSTRAINT fk_oi_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE SET NULL
            )$engine",

            "CREATE TABLE IF NOT EXISTS reviews (
                id INT AUTO_INCREMENT PRIMARY KEY,
                product_id INT NOT NULL,
                user_id INT NULL,
                author_name VARCHAR(120) NOT NULL,
                rating INT NOT NULL DEFAULT 5,
                comment TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_rev_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
                CONSTRAINT fk_rev_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
            )$engine",

            "CREATE TABLE IF NOT EXISTS posts (
                id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(255) NOT NULL,
                slug VARCHAR(255) NOT NULL UNIQUE,
                category_label VARCHAR(80) DEFAULT 'Tin tức',
                author_id INT NULL,
                author_name VARCHAR(80) DEFAULT 'admin',
                excerpt TEXT,
                content TEXT,
                image VARCHAR(255) DEFAULT '',
                published_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_post_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
            )$engine",

            "CREATE TABLE IF NOT EXISTS post_comments (
                id INT AUTO_INCREMENT PRIMARY KEY,
                post_id INT NOT NULL,
                user_id INT NULL,
                author_name VARCHAR(120) NOT NULL,
                author_email VARCHAR(120) DEFAULT '',
                comment TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_pcom_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
                CONSTRAINT fk_pcom_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
            )$engine",

            "CREATE TABLE IF NOT EXISTS contacts (
                id INT AUTO_INCREMENT PRIMARY KEY,
                full_name VARCHAR(120) NOT NULL,
                phone VARCHAR(30) DEFAULT '',
                email VARCHAR(120) NOT NULL,
                subject VARCHAR(150) DEFAULT '',
                message TEXT NOT NULL,
                is_read TINYINT(1) NOT NULL DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )$engine",

            "CREATE TABLE IF NOT EXISTS login_attempts (
                id INT AUTO_INCREMENT PRIMARY KEY,
                ip_address VARCHAR(60) NOT NULL,
                attempted_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )$engine",
        ];

        foreach ($queries as $sql) {
            $pdo->exec($sql);
        }
    }

    private static function seedData(PDO $pdo): void
    {
        $count = (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
        if ($count > 0) {
            return;
        }

        // 1. Tài khoản mẫu (giống mục 2.4 báo cáo)
        $adminHash = password_hash('admin123', PASSWORD_DEFAULT);
        $custHash  = password_hash('123456', PASSWORD_DEFAULT);

        $stmtUser = $pdo->prepare(
            "INSERT INTO users (username, email, password_hash, first_name, last_name, display_name, phone, address, city, role)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmtUser->execute(['admin', 'admin@mapu.vn', $adminHash, 'Quản trị', 'Hệ thống', 'Quản trị viên', '0338 715 287', '80/50 Xuân Phương, Nam Từ Liêm, Hà Nội', 'Hà Nội', 'admin']);
        $adminId = (int)$pdo->lastInsertId();

        $stmtUser->execute(['khachhang', 'khachhang@mapu.vn', $custHash, 'Văn A', 'Nguyễn', 'Nguyễn Văn A', '0338 715 287', '80/50 Xuân Phương, Nam Từ Liêm, Hà Nội', 'Hà Nội', 'customer']);
        $custId = (int)$pdo->lastInsertId();

        // 2. Danh mục sản phẩm (5 danh mục chính)
        $parents = [
            ['Giày', 'giay', 1],
            ['Dép', 'dep', 2],
            ['Sandal', 'sandal', 3],
            ['Giày thể thao', 'giay-the-thao', 4],
            ['Phụ kiện', 'phu-kien', 5],
        ];

        $catIds = [];
        $stmtCat = $pdo->prepare("INSERT INTO categories (parent_id, name, slug, sort_order) VALUES (?, ?, ?, ?)");
        foreach ($parents as $p) {
            $stmtCat->execute([null, $p[0], $p[1], $p[2]]);
            $catIds[$p[1]] = (int)$pdo->lastInsertId();
        }

        $children = [
            ['giay', 'Giày da', 'giay-da', 1],
            ['giay', 'Giày lười', 'giay-luoi', 2],
            ['giay', 'Giày tây', 'giay-tay', 3],

            ['dep', 'Dép thời trang', 'dep-thoi-trang', 1],
            ['dep', 'Dép xỏ ngón', 'dep-xo-ngon', 2],
            ['dep', 'Dép quai ngang', 'dep-quai-ngang', 3],

            ['sandal', 'Sandal quai ngang', 'sandal-quai-ngang', 1],
            ['sandal', 'Sandal quai chéo', 'sandal-quai-cheo', 2],
            ['sandal', 'Sandal đi dạo', 'sandal-di-dao', 3],

            ['giay-the-thao', 'Giày chạy bộ', 'giay-chay-bo', 1],
            ['giay-the-thao', 'Giày tập luyện', 'giay-tap-luyen', 2],
            ['giay-the-thao', 'Giày thời trang', 'giay-thoi-trang', 3],

            ['phu-kien', 'Tất', 'tat', 1],
            ['phu-kien', 'Dây giày', 'day-giay', 2],
            ['phu-kien', 'Lót giày', 'lot-giay', 3],
        ];

        foreach ($children as $c) {
            $stmtCat->execute([$catIds[$c[0]], $c[1], $c[2], $c[3]]);
            $catIds[$c[2]] = (int)$pdo->lastInsertId();
        }

        // Bảng màu tiêu chuẩn (giống Bộ lọc Color ở mục 3.3 báo cáo)
        $colorMap = [
            'Trắng'       => '#FFFFFF',
            'Xanh dương'  => '#2563EB',
            'Đen'         => '#111111',
            'Xám'         => '#6B7280',
            'Nâu đậm'     => '#4A2C1D',
            'Xanh lá cây' => '#16A34A',
            'Xanh lá đậm' => '#14535E',
            'Nâu'         => '#8B6248',
        ];

        $runningDesc = <<<HTML
<h3>Giày Chạy Bộ Biti's Hunter Running – Nâng Tầm Tốc Độ</h3>
<p>Được thiết kế dành riêng cho những bước chạy mạnh mẽ, <strong>Giày Chạy Bộ Biti's Hunter Running</strong> là sự kết hợp hoàn hảo giữa công nghệ hỗ trợ vận động tối ưu và phong cách thể thao hiện đại. Đây là lựa chọn không thể bỏ qua cho những người đam mê chinh phục các cung đường chạy bộ.</p>
<h4>Đặc điểm nổi bật vượt trội</h4>
<ul>
<li><strong>Công nghệ đế Phylon phối Cao su:</strong> Sự kết hợp đột phá giúp trọng lượng giày siêu nhẹ nhưng vẫn đảm bảo sự vững chắc. Chất liệu này mang lại độ đàn hồi cực tốt, phản hồi lực nhanh chóng trong mỗi bước chạy.</li>
<li><strong>Quai dệt Jacquard tiên tiến:</strong> Thân giày sử dụng vải dệt Jacquard cao cấp, tạo độ thoáng khí tuyệt đối, giúp đôi chân luôn khô thoáng và thoải mái ngay cả khi vận động cường độ cao.</li>
<li><strong>Khả năng chống trơn trượt tối ưu:</strong> Lớp đế cao su được thiết kế với các rãnh ma sát chuyên sâu, giúp tăng độ bám đường, đảm bảo an toàn trên nhiều địa hình khác nhau.</li>
<li><strong>Thiết kế vững chãi:</strong> Cấu trúc giày ôm sát bàn chân, hỗ trợ ổn định cổ chân và giảm thiểu rủi ro chấn thương khi chạy.</li>
</ul>
<h4>Thông số kỹ thuật sản phẩm</h4>
<ul>
<li><strong>Bảng size:</strong> Từ 39 đến 44.</li>
<li><strong>Chất liệu đế:</strong> Phylon phối Cao su đàn hồi cao.</li>
<li><strong>Chất liệu quai:</strong> Dệt Jacquard thoáng khí.</li>
<li><strong>Màu sắc:</strong> Đa dạng phiên bản Trắng, Đen, Xanh dương, Xanh lá cây năng động.</li>
</ul>
HTML;

        // 3. Danh sách 47 sản phẩm bám sát mục 2.3 & 3.3 báo cáo
        $products = [
            // --- GIÀY THỂ THAO ---
            [
                'name' => "Giày Chạy Bộ Biti's Hunter Running",
                'slug' => 'giay-chay-bo-bitis-hunter-running',
                'sku' => 'MP-HR01',
                'price' => 1365000,
                'stock' => 12,
                'featured' => 1,
                'image' => 'assets/images/products/hunter-running-xanhla.png',
                'gallery' => [
                    'assets/images/products/hunter-running-xanhla.png',
                    'assets/images/products/hunter-running-trang.png',
                    'assets/images/products/hunter-running-den.png',
                    'assets/images/products/hunter-running-xanhduong.png',
                ],
                'color_images' => [
                    'Xanh lá cây' => 'assets/images/products/hunter-running-xanhla.png',
                    'Trắng'       => 'assets/images/products/hunter-running-trang.png',
                    'Đen'         => 'assets/images/products/hunter-running-den.png',
                    'Xanh dương'  => 'assets/images/products/hunter-running-xanhduong.png',
                ],
                'cats' => ['giay-the-thao', 'giay-chay-bo'],
                'colors' => ['Xanh lá cây', 'Trắng', 'Đen', 'Xanh dương'],
                'sizes' => ['39', '40', '41', '42'],
                'desc' => $runningDesc,
            ],
            [
                'name' => "Giày Chạy Bộ Biti's Hunter Running Nam",
                'slug' => 'giay-chay-bo-bitis-hunter-running-nam',
                'sku' => 'MP-HR02',
                'price' => 1035000,
                'stock' => 19,
                'featured' => 1,
                'image' => 'assets/images/products/hunter-running-nam.png',
                'gallery' => [
                    'assets/images/products/hunter-running-nam.png',
                    'assets/images/products/hunter-running-trang.png',
                    'assets/images/products/hunter-running-xanhduong.png',
                ],
                'color_images' => [
                    'Xám'        => 'assets/images/products/hunter-running-nam.png',
                    'Trắng'      => 'assets/images/products/hunter-running-trang.png',
                    'Xanh dương' => 'assets/images/products/hunter-running-xanhduong.png',
                ],
                'cats' => ['giay-the-thao', 'giay-chay-bo'],
                'colors' => ['Xám', 'Trắng', 'Xanh dương'],
                'sizes' => ['39', '40', '41', '42', '43'],
                'desc' => $runningDesc,
            ],
            [
                'name' => "Giày Thể Thao BITI'S HUNTER JOGGING",
                'slug' => 'giay-the-thao-bitis-hunter-jogging',
                'sku' => 'MP-HJ03',
                'price' => 840000,
                'stock' => 6,
                'featured' => 1,
                'image' => 'assets/images/products/hunter-jogging-den.png',
                'gallery' => ['assets/images/products/hunter-jogging-den.png', 'assets/images/products/hunter-running-nam.png'],
                'color_images' => [
                    'Đen' => 'assets/images/products/hunter-jogging-den.png',
                    'Xám' => 'assets/images/products/hunter-running-nam.png',
                ],
                'cats' => ['giay-the-thao', 'giay-chay-bo'],
                'colors' => ['Đen', 'Xám'],
                'sizes' => ['39', '40', '41', '42', '43'],
            ],
            [
                'name' => "Giày Biti's Hunter Pickleball",
                'slug' => 'giay-bitis-hunter-pickleball',
                'sku' => 'MP-HP04',
                'price' => 910000,
                'stock' => 3,
                'featured' => 1,
                'image' => 'assets/images/products/hunter-pickleball.png',
                'gallery' => ['assets/images/products/hunter-pickleball.png', 'assets/images/products/hunter-tennis.png'],
                'color_images' => [
                    'Xanh lá đậm' => 'assets/images/products/hunter-pickleball.png',
                    'Xanh dương'  => 'assets/images/products/hunter-tennis.png',
                ],
                'cats' => ['giay-the-thao', 'giay-tap-luyen'],
                'colors' => ['Xanh lá đậm', 'Xanh dương'],
                'sizes' => ['39', '40', '41', '42', '43'],
            ],
            [
                'name' => "Giày Biti's Hunter Tennis",
                'slug' => 'giay-bitis-hunter-tennis',
                'sku' => 'MP-HT05',
                'price' => 930000,
                'stock' => 9,
                'featured' => 1,
                'image' => 'assets/images/products/hunter-tennis.png',
                'gallery' => ['assets/images/products/hunter-tennis.png', 'assets/images/products/hunter-nova-trang.png'],
                'color_images' => [
                    'Xanh dương' => 'assets/images/products/hunter-tennis.png',
                    'Trắng'      => 'assets/images/products/hunter-nova-trang.png',
                ],
                'cats' => ['giay-the-thao', 'giay-tap-luyen'],
                'colors' => ['Xanh dương', 'Trắng'],
                'sizes' => ['39', '40', '41', '42', '43'],
            ],
            [
                'name' => "Giày Thể Thao Biti's Hunter Cầu Lông",
                'slug' => 'giay-the-thao-bitis-hunter-cau-long',
                'sku' => 'MP-HC06',
                'price' => 930000,
                'stock' => 5,
                'featured' => 1,
                'image' => 'assets/images/products/hunter-cau-long.png',
                'gallery' => ['assets/images/products/hunter-cau-long.png', 'assets/images/products/hunter-jogging-den.png'],
                'color_images' => [
                    'Xanh dương' => 'assets/images/products/hunter-cau-long.png',
                    'Đen'        => 'assets/images/products/hunter-jogging-den.png',
                ],
                'cats' => ['giay-the-thao', 'giay-tap-luyen'],
                'colors' => ['Xanh dương', 'Đen'],
                'sizes' => ['39', '40', '41', '42', '43'],
            ],
            [
                'name' => "Giày Thời Trang Biti's Hunter Neo",
                'slug' => 'giay-thoi-trang-bitis-hunter-neo',
                'sku' => 'MP-HN07',
                'price' => 850000,
                'stock' => 8,
                'featured' => 1,
                'image' => 'assets/images/products/hunter-neo-nau.png',
                'gallery' => [
                    'assets/images/products/hunter-neo-nau.png',
                    'assets/images/products/hunter-nova-trang.png',
                    'assets/images/products/hunter-jogging-den.png',
                ],
                'color_images' => [
                    'Nâu'   => 'assets/images/products/hunter-neo-nau.png',
                    'Trắng' => 'assets/images/products/hunter-nova-trang.png',
                    'Đen'   => 'assets/images/products/hunter-jogging-den.png',
                ],
                'cats' => ['giay-the-thao', 'giay-thoi-trang'],
                'colors' => ['Nâu', 'Trắng', 'Đen'],
                'sizes' => ['39', '40', '41', '42'],
            ],
            [
                'name' => "Giày Thời Trang Biti's Hunter Street",
                'slug' => 'giay-thoi-trang-bitis-hunter-street',
                'sku' => 'MP-HS08',
                'price' => 765000,
                'stock' => 11,
                'featured' => 1,
                'image' => 'assets/images/products/hunter-street-xanh.png',
                'gallery' => [
                    'assets/images/products/hunter-street-xanh.png',
                    'assets/images/products/hunter-nova-trang.png',
                    'assets/images/products/hunter-jogging-den.png',
                ],
                'color_images' => [
                    'Xanh dương' => 'assets/images/products/hunter-street-xanh.png',
                    'Trắng'      => 'assets/images/products/hunter-nova-trang.png',
                    'Đen'        => 'assets/images/products/hunter-jogging-den.png',
                ],
                'cats' => ['giay-the-thao', 'giay-thoi-trang'],
                'colors' => ['Xanh dương', 'Trắng', 'Đen'],
                'sizes' => ['39', '40', '41', '42', '43'],
            ],
            [
                'name' => "Giày Thể Thao Biti's Hunter Nova Màu Trắng",
                'slug' => 'giay-the-thao-bitis-hunter-nova-mau-trang',
                'sku' => 'MP-NV09',
                'price' => 860000,
                'stock' => 7,
                'featured' => 1,
                'image' => 'assets/images/products/hunter-nova-trang.png',
                'gallery' => ['assets/images/products/hunter-nova-trang.png', 'assets/images/products/hunter-jogging-den.png'],
                'color_images' => [
                    'Trắng' => 'assets/images/products/hunter-nova-trang.png',
                    'Đen'   => 'assets/images/products/hunter-jogging-den.png',
                ],
                'cats' => ['giay-the-thao', 'giay-thoi-trang'],
                'colors' => ['Trắng', 'Đen'],
                'sizes' => ['40', '41', '42', '44'],
            ],

            // --- GIÀY TÂY / DA / LƯỜI ---
            [
                'name' => 'Giày Tây Nam Cap Toe Đen',
                'slug' => 'giay-tay-nam-cap-toe-den',
                'sku' => 'MP-GT10',
                'price' => 1590000,
                'stock' => 4,
                'featured' => 0,
                'image' => 'assets/images/products/giay-tay-den.jpg',
                'color_images' => [
                    'Đen'     => 'assets/images/products/giay-tay-den.jpg',
                    'Nâu đậm' => 'assets/images/products/giay-da-nau.jpg',
                ],
                'cats' => ['giay', 'giay-tay'],
                'colors' => ['Đen', 'Nâu đậm'],
                'sizes' => ['39', '40', '41', '42', '43'],
            ],
            [
                'name' => 'Giày Tây Nam Derby Nâu',
                'slug' => 'giay-tay-nam-derby-nau',
                'sku' => 'MP-GT11',
                'price' => 1350000,
                'stock' => 17,
                'featured' => 0,
                'image' => 'assets/images/products/giay-da-nau.jpg',
                'color_images' => [
                    'Nâu'     => 'assets/images/products/giay-da-nau.jpg',
                    'Nâu đậm' => 'assets/images/products/giay-da-nau.jpg',
                    'Đen'     => 'assets/images/products/giay-tay-den.jpg',
                ],
                'cats' => ['giay', 'giay-tay'],
                'colors' => ['Nâu', 'Nâu đậm', 'Đen'],
                'sizes' => ['39', '40', '41', '42', '43'],
            ],
            [
                'name' => 'Giày Tây Nam Da Bóng Nâu',
                'slug' => 'giay-tay-nam-da-bong-nau',
                'sku' => 'MP-GT12',
                'price' => 1550000,
                'stock' => 6,
                'featured' => 0,
                'image' => 'assets/images/products/giay-da-nau.jpg',
                'color_images' => [
                    'Nâu đậm' => 'assets/images/products/giay-da-nau.jpg',
                    'Đen'     => 'assets/images/products/giay-tay-den.jpg',
                ],
                'cats' => ['giay', 'giay-tay'],
                'colors' => ['Nâu đậm', 'Đen'],
                'sizes' => ['40', '41', '42', '43'],
            ],
            [
                'name' => 'Giày Da Nam Derby Nâu Đậm',
                'slug' => 'giay-da-nam-derby-nau-dam',
                'sku' => 'MP-GD13',
                'price' => 1480000,
                'stock' => 6,
                'featured' => 0,
                'image' => 'assets/images/products/giay-da-nau.jpg',
                'color_images' => [
                    'Nâu đậm' => 'assets/images/products/giay-da-nau.jpg',
                    'Đen'     => 'assets/images/products/giay-tay-den.jpg',
                ],
                'cats' => ['giay', 'giay-da'],
                'colors' => ['Nâu đậm', 'Đen'],
                'sizes' => ['39', '40', '41', '42', '43'],
            ],
            [
                'name' => 'Giày Da Nam Oxford Đen Cổ Điển',
                'slug' => 'giay-da-nam-oxford-den-co-dien',
                'sku' => 'MP-GD14',
                'price' => 1200000,
                'stock' => 11,
                'featured' => 0,
                'image' => 'assets/images/products/giay-tay-den.jpg',
                'cats' => ['giay', 'giay-da'],
                'colors' => ['Đen'],
                'sizes' => ['39', '40', '41', '42', '43'],
            ],
            [
                'name' => 'Giày Lười Nam Da Bò Cao Cấp',
                'slug' => 'giay-luoi-nam-da-bo-cao-cap',
                'sku' => 'MP-GL15',
                'price' => 1650000,
                'stock' => 5,
                'featured' => 0,
                'image' => 'assets/images/products/giay-luoi-da.jpg',
                'color_images' => [
                    'Nâu' => 'assets/images/products/giay-luoi-da.jpg',
                    'Đen' => 'assets/images/products/giay-tay-den.jpg',
                ],
                'cats' => ['giay', 'giay-luoi'],
                'colors' => ['Nâu', 'Đen'],
                'sizes' => ['39', '40', '41', '42'],
            ],
            [
                'name' => 'Giày Lười Nam Da Lộn',
                'slug' => 'giay-luoi-nam-da-lon',
                'sku' => 'MP-GL16',
                'price' => 1100000,
                'stock' => 8,
                'featured' => 0,
                'image' => 'assets/images/products/giay-luoi-da.jpg',
                'cats' => ['giay', 'giay-luoi'],
                'colors' => ['Nâu', 'Xám'],
                'sizes' => ['39', '40', '41', '42', '43'],
            ],
            [
                'name' => 'Giày Lười Da Nam Loafer Nâu',
                'slug' => 'giay-luoi-da-nam-loafer-nau',
                'sku' => 'MP-GL17',
                'price' => 2250000,
                'stock' => 4,
                'featured' => 0,
                'image' => 'assets/images/products/giay-da-nau.jpg',
                'cats' => ['giay', 'giay-da', 'giay-luoi'],
                'colors' => ['Nâu', 'Nâu đậm'],
                'sizes' => ['40', '41', '42', '43'],
            ],

            // --- DÉP ---
            [
                'name' => 'Dép Thời Trang Unisex Trắng',
                'slug' => 'dep-thoi-trang-unisex-trang',
                'sku' => 'MP-DP18',
                'price' => 229000,
                'stock' => 12,
                'featured' => 0,
                'image' => 'assets/images/products/dep-quai-ngang.jpg',
                'cats' => ['dep', 'dep-thoi-trang'],
                'colors' => ['Trắng', 'Đen'],
                'sizes' => ['38', '39', '40', '41', '42'],
            ],
            [
                'name' => "Dép Biti's Hunter Slide Đen",
                'slug' => 'dep-bitis-hunter-slide-den',
                'sku' => 'MP-DP19',
                'price' => 250000,
                'stock' => 10,
                'featured' => 0,
                'image' => 'assets/images/products/dep-quai-ngang.jpg',
                'cats' => ['dep', 'dep-thoi-trang'],
                'colors' => ['Đen', 'Xanh dương'],
                'sizes' => ['39', '40', '41', '42', '43'],
            ],
            [
                'name' => "Dép Biti's Nomad Màu Nâu",
                'slug' => 'dep-bitis-nomad-mau-nau',
                'sku' => 'MP-DP20',
                'price' => 135000,
                'stock' => 9,
                'featured' => 0,
                'image' => 'assets/images/products/dep-quai-ngang.jpg',
                'cats' => ['dep', 'dep-thoi-trang'],
                'colors' => ['Nâu', 'Đen'],
                'sizes' => ['38', '39', '40', '41', '42'],
            ],
            [
                'name' => 'Dép Quai Ngang Nữ Êm Ái',
                'slug' => 'dep-quai-ngang-nu-em-ai',
                'sku' => 'MP-DP21',
                'price' => 239000,
                'stock' => 11,
                'featured' => 0,
                'image' => 'assets/images/products/dep-quai-ngang.jpg',
                'cats' => ['dep', 'dep-quai-ngang'],
                'colors' => ['Xanh dương', 'Trắng'],
                'sizes' => ['36', '37', '38', '39'],
            ],
            [
                'name' => 'Dép Quai Ngang Nam Da Cao Su',
                'slug' => 'dep-quai-ngang-nam-da-cao-su',
                'sku' => 'MP-DP22',
                'price' => 269000,
                'stock' => 9,
                'featured' => 0,
                'image' => 'assets/images/products/dep-quai-ngang.jpg',
                'cats' => ['dep', 'dep-quai-ngang'],
                'colors' => ['Đen', 'Nâu'],
                'sizes' => ['39', '40', '41', '42', '43'],
            ],
            [
                'name' => 'Dép Quai Ngang Unisex Êm Chân',
                'slug' => 'dep-quai-ngang-unisex-em-chan',
                'sku' => 'MP-DP23',
                'price' => 299000,
                'stock' => 14,
                'featured' => 0,
                'image' => 'assets/images/products/dep-quai-ngang.jpg',
                'cats' => ['dep', 'dep-quai-ngang'],
                'colors' => ['Đen', 'Xám', 'Trắng'],
                'sizes' => ['38', '39', '40', '41', '42'],
            ],
            [
                'name' => 'Dép Xỏ Ngón Nữ Họa Tiết',
                'slug' => 'dep-xo-ngon-nu-hoa-tiet',
                'sku' => 'MP-DP24',
                'price' => 179000,
                'stock' => 10,
                'featured' => 0,
                'image' => 'assets/images/products/dep-xo-ngon.jpg',
                'cats' => ['dep', 'dep-xo-ngon'],
                'colors' => ['Đen', 'Trắng'],
                'sizes' => ['36', '37', '38', '39'],
            ],
            [
                'name' => 'Dép Xỏ Ngón Nam Basic Đen',
                'slug' => 'dep-xo-ngon-nam-basic-den',
                'sku' => 'MP-DP25',
                'price' => 159000,
                'stock' => 15,
                'featured' => 0,
                'image' => 'assets/images/products/dep-xo-ngon.jpg',
                'cats' => ['dep', 'dep-xo-ngon'],
                'colors' => ['Đen', 'Xám'],
                'sizes' => ['39', '40', '41', '42', '43'],
            ],
            [
                'name' => 'Dép Xỏ Ngón DL61',
                'slug' => 'dep-xo-ngon-dl61',
                'sku' => 'MP-DP26',
                'price' => 120000,
                'stock' => 12,
                'featured' => 0,
                'image' => 'assets/images/products/dep-xo-ngon.jpg',
                'cats' => ['dep', 'dep-xo-ngon'],
                'colors' => ['Đen', 'Xanh dương'],
                'sizes' => ['39', '40', '41', '42'],
            ],

            // --- SANDAL ---
            [
                'name' => 'Sandal Trẻ Em Quai Ngang',
                'slug' => 'sandal-tre-em-quai-ngang',
                'sku' => 'MP-SD27',
                'price' => 199000,
                'stock' => 12,
                'featured' => 0,
                'image' => 'assets/images/products/sandal-the-thao.jpg',
                'cats' => ['sandal', 'sandal-quai-ngang'],
                'colors' => ['Xanh dương', 'Xám'],
                'sizes' => ['32', '33', '34', '35'],
            ],
            [
                'name' => 'Sandal Nữ Quai Ngang Dây Rọ',
                'slug' => 'sandal-nu-quai-ngang-day-ro',
                'sku' => 'MP-SD28',
                'price' => 319000,
                'stock' => 9,
                'featured' => 0,
                'image' => 'assets/images/products/sandal-the-thao.jpg',
                'cats' => ['sandal', 'sandal-quai-ngang'],
                'colors' => ['Nâu', 'Đen'],
                'sizes' => ['36', '37', '38', '39'],
            ],
            [
                'name' => 'Sandal Nam Quai Ngang Da',
                'slug' => 'sandal-nam-quai-ngang-da',
                'sku' => 'MP-SD29',
                'price' => 349000,
                'stock' => 8,
                'featured' => 0,
                'image' => 'assets/images/products/sandal-the-thao.jpg',
                'cats' => ['sandal', 'sandal-quai-ngang'],
                'colors' => ['Đen', 'Nâu đậm'],
                'sizes' => ['39', '40', '41', '42', '43'],
            ],
            [
                'name' => 'Sandal Nam Quai Ngang Thể Thao',
                'slug' => 'sandal-nam-quai-ngang-the-thao',
                'sku' => 'MP-SD30',
                'price' => 299000,
                'stock' => 10,
                'featured' => 0,
                'image' => 'assets/images/products/sandal-the-thao.jpg',
                'cats' => ['sandal', 'sandal-quai-ngang'],
                'colors' => ['Đen', 'Xám'],
                'sizes' => ['39', '40', '41', '42', '43'],
            ],
            [
                'name' => 'Sandal Unisex Quai Chéo Dã Ngoại',
                'slug' => 'sandal-unisex-quai-cheo-da-ngoai',
                'sku' => 'MP-SD31',
                'price' => 279000,
                'stock' => 6,
                'featured' => 0,
                'image' => 'assets/images/products/sandal-the-thao.jpg',
                'cats' => ['sandal', 'sandal-quai-cheo'],
                'colors' => ['Đen', 'Xanh lá đậm'],
                'sizes' => ['38', '39', '40', '41', '42'],
            ],
            [
                'name' => 'Sandal Nam Quai Chéo Thể Thao',
                'slug' => 'sandal-nam-quai-cheo-the-thao',
                'sku' => 'MP-SD32',
                'price' => 259000,
                'stock' => 10,
                'featured' => 0,
                'image' => 'assets/images/products/sandal-the-thao.jpg',
                'cats' => ['sandal', 'sandal-quai-cheo'],
                'colors' => ['Đen', 'Xanh dương'],
                'sizes' => ['39', '40', '41', '42', '43'],
            ],
            [
                'name' => 'Sandal Nam Quai Chéo Năng Động',
                'slug' => 'sandal-nam-quai-cheo-nang-dong',
                'sku' => 'MP-SD33',
                'price' => 199000,
                'stock' => 12,
                'featured' => 0,
                'image' => 'assets/images/products/sandal-the-thao.jpg',
                'cats' => ['sandal', 'sandal-quai-cheo'],
                'colors' => ['Đen', 'Xám'],
                'sizes' => ['39', '40', '41', '42'],
            ],
            [
                'name' => 'Sandal Nữ Đi Dạo Quai Mảnh',
                'slug' => 'sandal-nu-di-dao-quai-manh',
                'sku' => 'MP-SD34',
                'price' => 299000,
                'stock' => 7,
                'featured' => 0,
                'image' => 'assets/images/products/sandal-the-thao.jpg',
                'cats' => ['sandal', 'sandal-di-dao'],
                'colors' => ['Trắng', 'Nâu'],
                'sizes' => ['36', '37', '38', '39'],
            ],
            [
                'name' => 'Sandal Nam Đi Dạo Đế Êm',
                'slug' => 'sandal-nam-di-dao-de-em',
                'sku' => 'MP-SD35',
                'price' => 329000,
                'stock' => 8,
                'featured' => 0,
                'image' => 'assets/images/products/sandal-the-thao.jpg',
                'cats' => ['sandal', 'sandal-di-dao'],
                'colors' => ['Đen', 'Xám'],
                'sizes' => ['39', '40', '41', '42', '43'],
            ],
            [
                'name' => 'Sandal Nam Đi Dạo Quai Hậu',
                'slug' => 'sandal-nam-di-dao-quai-hau',
                'sku' => 'MP-SD36',
                'price' => 350000,
                'stock' => 9,
                'featured' => 0,
                'image' => 'assets/images/products/sandal-the-thao.jpg',
                'cats' => ['sandal', 'sandal-di-dao'],
                'colors' => ['Đen', 'Nâu đậm'],
                'sizes' => ['39', '40', '41', '42', '43'],
            ],

            // --- PHỤ KIỆN ---
            [
                'name' => 'Tất Nam Cổ Cao Thể Thao',
                'slug' => 'tat-nam-co-cao-the-thao',
                'sku' => 'MP-PK37',
                'price' => 39000,
                'stock' => 25,
                'featured' => 0,
                'image' => 'assets/images/products/phu-kien-giay.jpg',
                'cats' => ['phu-kien', 'tat'],
                'colors' => ['Đen', 'Trắng'],
                'sizes' => ['Free Size'],
            ],
            [
                'name' => 'Tất Nữ Cổ Ngắn Cotton',
                'slug' => 'tat-nu-co-ngan-cotton',
                'sku' => 'MP-PK38',
                'price' => 32000,
                'stock' => 22,
                'featured' => 0,
                'image' => 'assets/images/products/phu-kien-giay.jpg',
                'cats' => ['phu-kien', 'tat'],
                'colors' => ['Trắng', 'Xám'],
                'sizes' => ['Free Size'],
            ],
            [
                'name' => 'Tất Nam Thể Thao Cổ Ngắn',
                'slug' => 'tat-nam-the-thao-co-ngan',
                'sku' => 'MP-PK39',
                'price' => 35000,
                'stock' => 20,
                'featured' => 0,
                'image' => 'assets/images/products/phu-kien-giay.jpg',
                'cats' => ['phu-kien', 'tat'],
                'colors' => ['Đen', 'Trắng'],
                'sizes' => ['Free Size'],
            ],
            [
                'name' => 'Dây Giày Dệt Nhiều Màu',
                'slug' => 'day-giay-det-nhieu-mau',
                'sku' => 'MP-PK40',
                'price' => 35000,
                'stock' => 28,
                'featured' => 0,
                'image' => 'assets/images/products/phu-kien-giay.jpg',
                'cats' => ['phu-kien', 'day-giay'],
                'colors' => ['Trắng', 'Đen', 'Xanh dương'],
                'sizes' => ['120cm', '140cm'],
            ],
            [
                'name' => 'Dây Giày Tròn Màu Đen',
                'slug' => 'day-giay-tron-mau-den',
                'sku' => 'MP-PK41',
                'price' => 29000,
                'stock' => 30,
                'featured' => 0,
                'image' => 'assets/images/products/phu-kien-giay.jpg',
                'cats' => ['phu-kien', 'day-giay'],
                'colors' => ['Đen'],
                'sizes' => ['120cm', '140cm'],
            ],
            [
                'name' => 'Dây Giày Dệt Màu Trắng',
                'slug' => 'day-giay-det-mau-trang',
                'sku' => 'MP-PK42',
                'price' => 49000,
                'stock' => 24,
                'featured' => 0,
                'image' => 'assets/images/products/phu-kien-giay.jpg',
                'cats' => ['phu-kien', 'day-giay'],
                'colors' => ['Trắng'],
                'sizes' => ['120cm', '140cm'],
            ],
            [
                'name' => 'Lót Giày Silicon Êm Gót',
                'slug' => 'lot-giay-silicon-em-got',
                'sku' => 'MP-PK43',
                'price' => 65000,
                'stock' => 18,
                'featured' => 0,
                'image' => 'assets/images/products/phu-kien-giay.jpg',
                'cats' => ['phu-kien', 'lot-giay'],
                'colors' => ['Xám', 'Trắng'],
                'sizes' => ['36-40', '41-44'],
            ],
            [
                'name' => 'Lót Giày Khử Mùi Than Hoạt Tính',
                'slug' => 'lot-giay-khu-mui-than-hoat-tinh',
                'sku' => 'MP-PK44',
                'price' => 55000,
                'stock' => 20,
                'featured' => 0,
                'image' => 'assets/images/products/phu-kien-giay.jpg',
                'cats' => ['phu-kien', 'lot-giay'],
                'colors' => ['Đen', 'Xám'],
                'sizes' => ['36-40', '41-44'],
            ],
            [
                'name' => 'Lót Giày Thể Thao Êm Chân',
                'slug' => 'lot-giay-the-thao-em-chan',
                'sku' => 'MP-PK45',
                'price' => 45000,
                'stock' => 25,
                'featured' => 0,
                'image' => 'assets/images/products/phu-kien-giay.jpg',
                'cats' => ['phu-kien', 'lot-giay'],
                'colors' => ['Xám', 'Đen'],
                'sizes' => ['36-40', '41-44'],
            ],

            // --- SẢN PHẨM MỚI & CÔNG SỞ ---
            [
                'name' => 'Giày NEW ARRIVALS',
                'slug' => 'giay-new-arrivals',
                'sku' => 'MP-BS46',
                'price' => 399000,
                'stock' => 15,
                'featured' => 0,
                'image' => 'assets/images/products/hunter-street-xanh.png',
                'color_images' => [
                    'Xanh dương' => 'assets/images/products/hunter-street-xanh.png',
                    'Trắng'      => 'assets/images/products/hunter-nova-trang.png',
                    'Đen'        => 'assets/images/products/hunter-jogging-den.png',
                ],
                'cats' => ['giay-the-thao', 'giay-thoi-trang'],
                'colors' => ['Xanh dương', 'Trắng', 'Đen'],
                'sizes' => ['39', '40', '41', '42', '43'],
            ],
            [
                'name' => 'Giày Oxford/Derby Da Nam',
                'slug' => 'giay-oxford-derby-da-nam',
                'sku' => 'MP-BS47',
                'price' => 1399900,
                'stock' => 10,
                'featured' => 0,
                'image' => 'assets/images/products/giay-tay-den.jpg',
                'color_images' => [
                    'Đen'     => 'assets/images/products/giay-tay-den.jpg',
                    'Nâu đậm' => 'assets/images/products/giay-da-nau.jpg',
                ],
                'cats' => ['giay', 'giay-tay'],
                'colors' => ['Đen', 'Nâu đậm'],
                'sizes' => ['39', '40', '41', '42', '43'],
            ],
        ];

        // Nạp bảng danh mục màu sắc chuẩn 3NF
        $colorIds = [];
        $stmtColor = $pdo->prepare("INSERT IGNORE INTO colors (name, hex_code) VALUES (?, ?)");
        $stmtColorFind = $pdo->prepare("SELECT id FROM colors WHERE name = ? LIMIT 1");
        foreach ($colorMap as $cName => $cHex) {
            $stmtColor->execute([$cName, $cHex]);
            $stmtColorFind->execute([$cName]);
            $colorIds[$cName] = (int)$stmtColorFind->fetchColumn();
        }

        $stmtProd = $pdo->prepare(
            "INSERT INTO products (name, slug, sku, price, short_desc, description, image, stock, is_featured, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'published')"
        );
        $stmtPC = $pdo->prepare("INSERT INTO product_categories (product_id, category_id) VALUES (?, ?)");
        $stmtPI = $pdo->prepare("INSERT INTO product_images (product_id, image_path, sort_order) VALUES (?, ?, ?)");
        $stmtPS = $pdo->prepare("INSERT INTO product_specs (product_id, spec_label, spec_value, sort_order) VALUES (?, ?, ?, ?)");
        $stmtVar = $pdo->prepare("INSERT INTO product_variants (product_id, color_id, size_label, price, stock, image) VALUES (?, ?, ?, ?, ?, ?)");

        $prodIds = [];
        foreach ($products as $p) {
            $colorImages = $p['color_images'] ?? [];
            $gallery = $p['gallery'] ?? array_values(array_unique(array_merge([$p['image']], array_values($colorImages))));
            $shortDesc = "Sản phẩm chính hãng Giày - dép Mapu. Thiết kế tinh tế, chất liệu cao cấp, ôm chân êm ái và bền bỉ theo thời gian.";
            $desc = $p['desc'] ?? (
                "<h3>" . htmlspecialchars($p['name']) . " – Chính hãng Giày - dép Mapu</h3>"
                . "<p>Được hoàn thiện tỉ mỉ từ chất liệu chọn lọc, <strong>" . htmlspecialchars($p['name']) . "</strong> mang lại cảm giác thoải mái tối đa suốt ngày dài, dễ dàng phối hợp cùng nhiều phong cách thời trang từ đi học, đi làm đến dạo phố và vận động.</p>"
                . "<h4>Đặc điểm nổi bật</h4><ul>"
                . "<li><strong>Chất liệu bền bỉ, thoáng khí:</strong> Giảm hầm bí, tạo cảm giác nhẹ nhàng khi di chuyển liên tục.</li>"
                . "<li><strong>Đế chống trơn trượt:</strong> Rãnh ma sát tăng độ bám chắc chắn trên nhiều bề mặt.</li>"
                . "<li><strong>Form dáng chuẩn bàn chân Việt:</strong> Ôm gọn vừa vặn, bảo hành keo chỉ chính hãng tại Mapu.</li></ul>"
            );
            $specsMap = [
                'Thương hiệu' => 'Giày - dép Mapu',
                'Màu sắc'     => implode(', ', $p['colors']),
                'Kích thước'  => implode(', ', $p['sizes']),
                'Bảo hành'    => 'Đổi size trong 7 ngày, bảo hành keo chỉ 6 tháng',
            ];

            $stmtProd->execute([
                $p['name'], $p['slug'], $p['sku'], $p['price'],
                $shortDesc, $desc, $p['image'],
                $p['stock'], $p['featured']
            ]);
            $pid = (int)$pdo->lastInsertId();
            $prodIds[$p['slug']] = $pid;

            foreach (array_values(array_unique($gallery)) as $gIdx => $gPath) {
                $stmtPI->execute([$pid, $gPath, $gIdx]);
            }
            $sIdx = 0;
            foreach ($specsMap as $spLabel => $spVal) {
                $stmtPS->execute([$pid, $spLabel, $spVal, $sIdx++]);
            }

            foreach ($p['cats'] as $cSlug) {
                if (isset($catIds[$cSlug])) {
                    $stmtPC->execute([$pid, $catIds[$cSlug]]);
                }
            }

            $colorStep = ((int)$p['price'] >= 1000000) ? 50000 : 30000;
            foreach ($p['colors'] as $idx => $colorName) {
                if (!isset($colorIds[$colorName])) {
                    $stmtColor->execute([$colorName, $colorMap[$colorName] ?? '#222222']);
                    $stmtColorFind->execute([$colorName]);
                    $colorIds[$colorName] = (int)$stmtColorFind->fetchColumn();
                }
                $cid = $colorIds[$colorName];
                $varImg = $colorImages[$colorName] ?? $p['image'];
                foreach ($p['sizes'] as $size) {
                    $sizeExtra = 0;
                    if (is_numeric($size)) {
                        $szNum = (int)$size;
                        if ($szNum >= 43) $sizeExtra = 40000;
                        elseif ($szNum === 42) $sizeExtra = 20000;
                    } elseif (in_array(strtoupper((string)$size), ['XL', 'L'], true)) {
                        $sizeExtra = strtoupper((string)$size) === 'XL' ? 30000 : 15000;
                    }
                    $varPrice = (int)$p['price'] + ($idx * $colorStep) + $sizeExtra;
                    $vStock = max(2, (int)ceil($p['stock'] / max(1, count($p['colors']))));
                    $stmtVar->execute([$pid, $cid, $size, $varPrice, $vStock, $varImg]);
                }
            }
        }

        // 4. Mã giảm giá
        $stmtCoupon = $pdo->prepare("INSERT INTO coupons (code, discount_type, discount_value, min_order, is_active) VALUES (?, ?, ?, ?, 1)");
        $stmtCoupon->execute(['MAPU10', 'percent', 10, 300000]);
        $stmtCoupon->execute(['MAPU50K', 'fixed', 50000, 500000]);
        $stmtCoupon->execute(['FREESHIP', 'fixed', 30000, 200000]);

        // 5. Không nạp sẵn đơn hàng mẫu cũ (#72, #287, #299, #324) để tránh sinh lại dữ liệu thanh toán thủ công cũ

        // 6. Đánh giá gần đây (giống mục 2.1 báo cáo)
        $stmtRev = $pdo->prepare("INSERT INTO reviews (product_id, user_id, author_name, rating, comment, created_at) VALUES (?, ?, ?, ?, ?, ?)");
        $stmtRev->execute([$prodIds['giay-chay-bo-bitis-hunter-running-nam'], $custId, 'Nguyễn Văn A', 5, 'Giày nhẹ, đi rất êm chân!', '2026-08-27 09:00:00']);
        $stmtRev->execute([$prodIds['giay-thoi-trang-bitis-hunter-street'], $custId, 'Nguyễn Văn A', 5, 'Form đẹp, giao hàng nhanh.', '2026-08-26 15:30:00']);

        // 7. Bài viết Tin tức (giống mục 3.2 báo cáo)
        $stmtPost = $pdo->prepare(
            "INSERT INTO posts (title, slug, category_label, author_id, author_name, excerpt, content, image, published_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        $post1Content = <<<HTML
<p>Ngày 06.10.2025, Cộng đồng Mapu trên toàn quốc đã cùng nhau đón Trung thu trong không khí thật ấm áp và trọn vẹn.</p>
<p>Những vòng tròn sinh hoạt đầy ắp tiếng cười, những chia sẻ đáng yêu, những trò chơi giúp mọi người cùng khám phá thêm nét đẹp văn hóa truyền thống Việt. Và đặc biệt là phần thưởng thức vị kem “thong thả” – món quà tươi mát mang theo hương vị ngọt ngào của mùa trăng, mịn màng mà thuần khiết.</p>
<p>Một mùa trung thu giản dị mà tròn đầy, tạm gác lại những âu lo, chỉ cần có nhau, là vui rồi.</p>
<p>Cùng nhìn lại những khoảnh khắc thật đáng yêu của đại gia đình Mapu trong mùa trăng tròn này nhé!</p>
HTML;

        $post2Content = <<<HTML
<p>Hòa chung không khí sôi động của giải chạy Vietnam Women Run 2025, cộng đồng yêu thể thao Mapu và Biti's-er đã có mặt từ sáng sớm với tinh thần tràn đầy năng lượng.</p>
<p>Đồng hành trên từng bước chạy là dòng giày chạy bộ siêu nhẹ với công nghệ đế Phylon phối cao su đàn hồi, mang lại sự êm ái và bền bỉ xuyên suốt các cự ly 5km, 10km và 21km.</p>
<p>Sự kiện không chỉ lan tỏa tinh thần rèn luyện sức khỏe mà còn kết nối những trái tim nhiệt huyết, cùng nhau chinh phục mục tiêu mới mỗi ngày.</p>
HTML;

        $post3Content = <<<HTML
<p>Một đôi giày phù hợp không chỉ giúp hoàn thiện phong cách cá nhân mà còn bảo vệ bàn chân hiệu quả trong từng hoạt động hằng ngày.</p>
<p><strong>1. Chạy bộ & tập luyện:</strong> Ưu tiên đế Phylon nhẹ, đệm gót đàn hồi tốt và thân giày dệt Jacquard thoáng khí như dòng Biti's Hunter Running hoặc Pickleball.</p>
<p><strong>2. Công sở & sự kiện:</strong> Giày Tây Cap Toe, Oxford hay Derby da bò mang lại vẻ lịch lãm, chuẩn mực.</p>
<p><strong>3. Đi dạo & du lịch:</strong> Sandal quai chéo hoặc Dép Slide đế êm giúp đôi chân luôn thoải mái và năng động.</p>
HTML;

        $stmtPost->execute([
            'Vui mùa trăng tròn – ngọt ngào sẻ chia',
            'vui-mua-trang-tron-ngot-ngao-se-chia',
            'Tin tức',
            $adminId,
            'admin',
            'Ngày 06.10.2025, Cộng đồng Mapu trên toàn quốc đã cùng nhau đón Trung thu trong không khí thật ấm áp và trọn vẹn.',
            $post1Content,
            'assets/images/news/trung-thu-mapu.png',
            '2026-08-27 10:00:00'
        ]);
        $stmtPost->execute([
            "BITI'S-ER TRÀN ĐẦY NĂNG LƯỢNG TRÊN ĐƯỜNG CHẠY VIETNAM WOMEN RUN 2025.",
            'bitis-er-tran-day-nang-luong-tren-duong-chay-vietnam-women-run-2025',
            'Tin tức',
            $adminId,
            'admin',
            "Cộng đồng chạy bộ tràn đầy năng lượng trên đường chạy Vietnam Women Run 2025 cùng những đôi giày thể thao bền bỉ.",
            $post2Content,
            'assets/images/news/vietnam-women-run.png',
            '2026-08-27 08:30:00'
        ]);
        $stmtPost->execute([
            'Bí quyết chọn giày thể thao & giày da chuẩn size tại Mapu',
            'bi-quyet-chon-giay-the-thao-chuan-size-tai-mapu',
            'Tin tức',
            $adminId,
            'admin',
            'Hướng dẫn đo chiều dài bàn chân và lựa chọn dòng giày phù hợp cho chạy bộ, công sở và dạo phố.',
            $post3Content,
            'assets/images/banners/hero-school-in-style.png',
            '2026-08-22 09:00:00'
        ]);
    }
}
