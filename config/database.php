<?php
/**
 * Cấu hình kết nối Cơ sở dữ liệu MySQL (PDO) & Tự động khởi tạo / chuẩn hóa CSDL (1NF -> 2NF -> 3NF)
 * Chạy trên XAMPP / Laragon / Hosting với MySQL (InnoDB, utf8mb4)
 */

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3307'); // Cổng MySQL XAMPP (tự động thử dự phòng cổng 3306 nếu máy khác dùng cổng mặc định)
define('DB_NAME', 'mapu_shop');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

class Database
{
    private static ?PDO $pdo = null;

    public static function getConnection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $portsToTry = array_values(array_unique([DB_PORT, DB_PORT === '3306' ? '3307' : '3306']));
        $lastError = null;
        $connectedPdo = null;

        foreach ($portsToTry as $port) {
            try {
                $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', DB_HOST, $port, DB_NAME, DB_CHARSET);
                $connectedPdo = new PDO($dsn, DB_USER, DB_PASS, $options);
                break;
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'Unknown database') !== false) {
                    try {
                        $rootDsn = sprintf('mysql:host=%s;port=%s;charset=%s', DB_HOST, $port, DB_CHARSET);
                        $tmp = new PDO($rootDsn, DB_USER, DB_PASS, $options);
                        $tmp->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', DB_HOST, $port, DB_NAME, DB_CHARSET);
                        $connectedPdo = new PDO($dsn, DB_USER, DB_PASS, $options);
                        break;
                    } catch (PDOException $inner) {
                        $lastError = $inner;
                        break;
                    }
                }
                $lastError = $e;
            }
        }

        if ($connectedPdo !== null) {
            self::$pdo = $connectedPdo;
            self::ensureInitialized(self::$pdo);
            return self::$pdo;
        }

        $e = $lastError ?? new PDOException('Cannot connect to MySQL.');

        if (PHP_SAPI === 'cli') {
            throw $e;
        }

        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
        $msg = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        echo '<!doctype html><html lang="vi"><head><meta charset="utf-8"><title>Lỗi kết nối MySQL</title>'
            . '<style>body{font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:#f8fafc;color:#0f172a;padding:40px 20px;}'
            . '.box{max-width:640px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:28px 32px;box-shadow:0 8px 24px rgba(15,23,42,.06);}'
            . 'h1{margin:0 0 12px;font-size:20px;color:#b91c1c;}p,li{line-height:1.6;color:#334155;}'
            . 'code{background:#f1f5f9;padding:2px 6px;border-radius:5px;font-size:13px;}</style></head><body>'
            . '<div class="box"><h1>Không thể kết nối Cơ sở dữ liệu MySQL</h1>'
            . '<p>Hệ thống <strong>Giày - dép Mapu</strong> sử dụng MySQL trên XAMPP. Vui lòng kiểm tra:</p>'
            . '<ol><li>Mở <strong>XAMPP Control Panel</strong> và bấm <strong>Start</strong> dịch vụ <strong>MySQL</strong>.</li>'
            . '<li>Kiểm tra thông tin kết nối trong <code>config/database.php</code> (<code>' . DB_HOST . ':' . DB_PORT . '</code>, DB: <code>' . DB_NAME . '</code>, User: <code>' . DB_USER . '</code>).</li></ol>'
            . '<p><small>Chi tiết lỗi: <code>' . $msg . '</code></small></p></div></body></html>';
        exit;
    }

    public static function getDriver(): string
    {
        return 'mysql';
    }

    private static function tableHasColumn(PDO $pdo, string $table, string $column): bool
    {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?"
        );
        $stmt->execute([$table, $column]);
        return (int)$stmt->fetchColumn() > 0;
    }

    private static function tableExists(PDO $pdo, string $table): bool
    {
        try {
            $stmt = $pdo->query("SELECT 1 FROM `$table` LIMIT 1");
            if ($stmt) {
                $stmt->closeCursor();
            }
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    private static function ensureInitialized(PDO $pdo): void
    {
        $needsSeed = !self::tableExists($pdo, 'categories')
            || !self::tableExists($pdo, 'products')
            || (
                (int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn() === 0
                && (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn() === 0
                && (!self::tableExists($pdo, 'users') || (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() === 0)
            );
        if ($needsSeed) {
            require_once __DIR__ . '/../database/seed.php';
            MapuSeeder::initialize($pdo);
            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['mapu_db_3nf_checked'] = true;
            }
            return;
        }

        // Chỉ kiểm tra chuẩn hóa 3NF một lần mỗi phiên (tránh truy vấn information_schema lặp lại gây lỗi MySQL 2006 trên XAMPP)
        if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['mapu_db_3nf_checked'])) {
            return;
        }

        // 1. Chuẩn hóa phân quyền chỉ còn 2 vai trò: admin & customer
        $legacyRoleCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role NOT IN ('admin', 'customer')")->fetchColumn();
        if ($legacyRoleCount > 0) {
            $pdo->exec("DELETE FROM users WHERE username = 'nhanvien' AND role = 'staff'");
            $pdo->exec("UPDATE users SET role = 'customer' WHERE role NOT IN ('admin', 'customer')");
        }

        // 2. Xóa danh mục "Bộ sưu tập" cũ (nếu còn)
        $bstIds = $pdo->query("SELECT id FROM categories WHERE slug IN ('bo-suu-tap', 'hang-moi-ve', 'cong-so')")->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($bstIds)) {
            $giayId  = (int)$pdo->query("SELECT id FROM categories WHERE slug = 'giay' LIMIT 1")->fetchColumn();
            $sportId = (int)$pdo->query("SELECT id FROM categories WHERE slug = 'giay-the-thao' LIMIT 1")->fetchColumn();
            $pNewId  = (int)$pdo->query("SELECT id FROM products WHERE slug = 'giay-new-arrivals' LIMIT 1")->fetchColumn();
            $pOxId   = (int)$pdo->query("SELECT id FROM products WHERE slug = 'giay-oxford-derby-da-nam' LIMIT 1")->fetchColumn();
            $insPC = $pdo->prepare("INSERT IGNORE INTO product_categories (product_id, category_id) VALUES (?, ?)");
            if ($pNewId > 0 && $sportId > 0) $insPC->execute([$pNewId, $sportId]);
            if ($pOxId > 0 && $giayId > 0) $insPC->execute([$pOxId, $giayId]);
            $inList = implode(',', array_map('intval', $bstIds));
            $pdo->exec("DELETE FROM product_categories WHERE category_id IN ($inList)");
            $pdo->exec("DELETE FROM categories WHERE id IN ($inList)");
        }

        // 3. Nâng cấp & chuẩn hóa 1NF -> 2NF -> 3NF (nếu đang nâng cấp từ database MySQL phiên bản cũ)
        self::ensureNormalized3NFSchema($pdo);

        // 3b. Bổ sung schema thanh toán trực tuyến SePay (an toàn, không mất dữ liệu đang có)
        self::ensureSePaySchema($pdo);

        // 4. Đảm bảo giá & ảnh biến thể đầy đủ
        self::ensureVariantPricesAndImages($pdo);

        // 5. Chuyển đổi tài khoản demo tên riêng cũ sang tên dùng chung
        self::normalizeGenericDemoAccounts($pdo);

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['mapu_db_3nf_checked'] = true;
        }
    }

    private static function ensureNormalized3NFSchema(PDO $pdo): void
    {
        $engine = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        // --- A. Bảng colors (Chuẩn 3NF: tách phụ thuộc bắc cầu color_name -> color_hex) ---
        if (!self::tableExists($pdo, 'colors')) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS colors (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(60) NOT NULL UNIQUE,
                hex_code VARCHAR(20) NOT NULL DEFAULT '#111111'
            )$engine");
        }
        $colorCount = (int)$pdo->query("SELECT COUNT(*) FROM colors")->fetchColumn();
        if ($colorCount === 0) {
            $defaultColors = [
                'Trắng' => '#FFFFFF', 'Đen' => '#111111', 'Xanh dương' => '#2563EB',
                'Xám' => '#6B7280', 'Nâu' => '#8B6248', 'Nâu đậm' => '#4A2C1D',
                'Xanh lá cây' => '#16A34A', 'Xanh lá đậm' => '#14535E',
            ];
            $insC = $pdo->prepare("INSERT IGNORE INTO colors (name, hex_code) VALUES (?, ?)");
            foreach ($defaultColors as $cName => $cHex) {
                $insC->execute([$cName, $cHex]);
            }
        }

        // --- B. Chuyển đổi product_variants sang dùng color_id (FK -> colors.id) ---
        if (!self::tableHasColumn($pdo, 'product_variants', 'price')) {
            $pdo->exec("ALTER TABLE product_variants ADD COLUMN price INT NULL");
        }
        if (!self::tableHasColumn($pdo, 'product_variants', 'color_id')) {
            $distinctColors = $pdo->query("SELECT DISTINCT color_name, color_hex FROM product_variants")->fetchAll();
            $insC = $pdo->prepare("INSERT IGNORE INTO colors (name, hex_code) VALUES (?, ?)");
            foreach ($distinctColors as $dc) {
                $cn = trim((string)($dc['color_name'] ?? ''));
                if ($cn !== '') {
                    $insC->execute([$cn, (string)($dc['color_hex'] ?: '#222222')]);
                }
            }

            $pdo->exec("ALTER TABLE product_variants ADD COLUMN color_id INT NULL AFTER product_id");
            $pdo->exec("UPDATE product_variants pv JOIN colors c ON c.name = pv.color_name SET pv.color_id = c.id");
            $fallbackColorId = (int)$pdo->query("SELECT id FROM colors ORDER BY id ASC LIMIT 1")->fetchColumn();
            if ($fallbackColorId > 0) {
                $pdo->exec("UPDATE product_variants SET color_id = $fallbackColorId WHERE color_id IS NULL");
            }
            $pdo->exec("ALTER TABLE product_variants MODIFY COLUMN color_id INT NOT NULL");
            try {
                $pdo->exec("ALTER TABLE product_variants ADD CONSTRAINT fk_var_color FOREIGN KEY (color_id) REFERENCES colors(id) ON DELETE RESTRICT");
            } catch (PDOException $e) {}
            try {
                $pdo->exec("ALTER TABLE product_variants DROP COLUMN color_name, DROP COLUMN color_hex");
            } catch (PDOException $e) {}
            try {
                $pdo->exec("ALTER TABLE product_variants ADD UNIQUE KEY uq_product_color_size (product_id, color_id, size_label)");
            } catch (PDOException $e) {}
        }

        // --- C. Bảng product_images & product_specs (Chuẩn 1NF: thay thế gallery_json & specs_json) ---
        if (!self::tableExists($pdo, 'product_images')) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS product_images (
                id INT AUTO_INCREMENT PRIMARY KEY,
                product_id INT NOT NULL,
                image_path VARCHAR(255) NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                CONSTRAINT fk_pi_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
            )$engine");
        }

        if (!self::tableExists($pdo, 'product_specs')) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS product_specs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                product_id INT NOT NULL,
                spec_label VARCHAR(100) NOT NULL,
                spec_value VARCHAR(255) NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                CONSTRAINT fk_ps_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
            )$engine");
        }

        $hasGalleryJson = self::tableHasColumn($pdo, 'products', 'gallery_json');
        $hasSpecsJson   = self::tableHasColumn($pdo, 'products', 'specs_json');
        if ($hasGalleryJson || $hasSpecsJson) {
            $selCols = 'id, image' . ($hasGalleryJson ? ', gallery_json' : '') . ($hasSpecsJson ? ', specs_json' : '');
            $allP = $pdo->query("SELECT $selCols FROM products")->fetchAll();
            $chkPI = $pdo->prepare("SELECT COUNT(*) FROM product_images WHERE product_id = ?");
            $insPI = $pdo->prepare("INSERT INTO product_images (product_id, image_path, sort_order) VALUES (?, ?, ?)");
            $chkPS = $pdo->prepare("SELECT COUNT(*) FROM product_specs WHERE product_id = ?");
            $insPS = $pdo->prepare("INSERT INTO product_specs (product_id, spec_label, spec_value, sort_order) VALUES (?, ?, ?, ?)");

            foreach ($allP as $pr) {
                $pid = (int)$pr['id'];
                if ($hasGalleryJson) {
                    $chkPI->execute([$pid]);
                    if ((int)$chkPI->fetchColumn() === 0) {
                        $gal = json_decode((string)($pr['gallery_json'] ?? ''), true);
                        if (!is_array($gal) || empty($gal)) {
                            $gal = !empty($pr['image']) ? [(string)$pr['image']] : [];
                        }
                        $seen = [];
                        $ord = 0;
                        foreach ($gal as $gPath) {
                            $gPath = trim((string)$gPath);
                            if ($gPath !== '' && !isset($seen[$gPath])) {
                                $seen[$gPath] = true;
                                $insPI->execute([$pid, $gPath, $ord++]);
                            }
                        }
                    }
                }
                if ($hasSpecsJson) {
                    $chkPS->execute([$pid]);
                    if ((int)$chkPS->fetchColumn() === 0) {
                        $sp = json_decode((string)($pr['specs_json'] ?? ''), true);
                        if (is_array($sp)) {
                            $ord = 0;
                            foreach ($sp as $k => $v) {
                                $k = trim((string)$k);
                                $v = trim((string)$v);
                                if ($k !== '' && $v !== '') {
                                    $insPS->execute([$pid, $k, $v, $ord++]);
                                }
                            }
                        }
                    }
                }
            }

            if ($hasGalleryJson) {
                try { $pdo->exec("ALTER TABLE products DROP COLUMN gallery_json"); } catch (PDOException $e) {}
            }
            if ($hasSpecsJson) {
                try { $pdo->exec("ALTER TABLE products DROP COLUMN specs_json"); } catch (PDOException $e) {}
            }
        }

        // --- D. Bảng user_carts chuẩn 3NF (chỉ tham chiếu user_id, product_id, variant_id) ---
        if (!self::tableExists($pdo, 'user_carts')) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS user_carts (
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
            )$engine");
        } elseif (self::tableHasColumn($pdo, 'user_carts', 'color_name')) {
            try { $pdo->exec("ALTER TABLE user_carts DROP INDEX uq_user_cart_item"); } catch (PDOException $e) {}
            try { $pdo->exec("ALTER TABLE user_carts DROP COLUMN color_name, DROP COLUMN size_label"); } catch (PDOException $e) {}
            try { $pdo->exec("ALTER TABLE user_carts ADD UNIQUE KEY uq_user_cart_item (user_id, product_id, variant_id)"); } catch (PDOException $e) {}
        }

        // --- E. Khóa ngoại bổ sung: orders.coupon_id & posts.author_id ---
        if (!self::tableHasColumn($pdo, 'orders', 'coupon_id')) {
            $pdo->exec("ALTER TABLE orders ADD COLUMN coupon_id INT NULL AFTER user_id");
            $pdo->exec("UPDATE orders SET coupon_id = (SELECT id FROM coupons WHERE UPPER(coupons.code) = UPPER(orders.coupon_code) LIMIT 1) WHERE coupon_code != ''");
            try {
                $pdo->exec("ALTER TABLE orders ADD CONSTRAINT fk_order_coupon FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE SET NULL");
            } catch (PDOException $e) {}
        }
        if (!self::tableHasColumn($pdo, 'posts', 'author_id')) {
            $pdo->exec("ALTER TABLE posts ADD COLUMN author_id INT NULL AFTER category_label");
            $pdo->exec("UPDATE posts SET author_id = (SELECT id FROM users WHERE users.username = posts.author_name LIMIT 1) WHERE author_name != ''");
            try {
                $pdo->exec("ALTER TABLE posts ADD CONSTRAINT fk_post_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL");
            } catch (PDOException $e) {}
        }
    }

    private static function ensureSePaySchema(PDO $pdo): void
    {
        $engine = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        if (self::tableExists($pdo, 'orders')) {
            $addedPaymentStatus = false;
            if (!self::tableHasColumn($pdo, 'orders', 'payment_status')) {
                $pdo->exec("ALTER TABLE orders ADD COLUMN payment_status VARCHAR(20) NOT NULL DEFAULT 'unpaid' AFTER status");
                $addedPaymentStatus = true;
            }
            if (!self::tableHasColumn($pdo, 'orders', 'sepay_transaction_id')) {
                $pdo->exec("ALTER TABLE orders ADD COLUMN sepay_transaction_id VARCHAR(100) NULL AFTER payment_status");
            }
            if (!self::tableHasColumn($pdo, 'orders', 'paid_at')) {
                $pdo->exec("ALTER TABLE orders ADD COLUMN paid_at DATETIME NULL AFTER sepay_transaction_id");
            }
            if (!self::tableHasColumn($pdo, 'orders', 'payment_expires_at')) {
                $pdo->exec("ALTER TABLE orders ADD COLUMN payment_expires_at DATETIME NULL AFTER paid_at");
            }
            if ($addedPaymentStatus) {
                $pdo->exec("
                    UPDATE orders
                    SET payment_status = 'paid',
                        paid_at = COALESCE(paid_at, created_at, NOW())
                    WHERE status = 'completed'
                      AND payment_method IN ('cod', 'bank_transfer')
                      AND payment_status = 'unpaid'
                ");
            }
            try {
                $idxExists = (int)$pdo->query(
                    "SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND INDEX_NAME = 'idx_orders_sepay_expire'"
                )->fetchColumn();
                if ($idxExists === 0) {
                    $pdo->exec("ALTER TABLE orders ADD INDEX idx_orders_sepay_expire (payment_method, payment_status, payment_expires_at)");
                }
            } catch (PDOException $e) {}
        }

        if (!self::tableExists($pdo, 'payment_logs')) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS payment_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                order_id INT NULL,
                order_code VARCHAR(30) DEFAULT '',
                transaction_id VARCHAR(100) NULL UNIQUE,
                amount INT NOT NULL DEFAULT 0,
                event_type VARCHAR(50) NOT NULL DEFAULT '',
                raw_payload LONGTEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_pl_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
            )$engine");
        }
    }

    private static function normalizeGenericDemoAccounts(PDO $pdo): void
    {
        $oldAdmin = $pdo->query("SELECT id FROM users WHERE username = 'ducthinh' LIMIT 1")->fetch();
        if ($oldAdmin) {
            $hasAdmin = $pdo->query("SELECT id FROM users WHERE username = 'admin' LIMIT 1")->fetch();
            if (!$hasAdmin) {
                $pdo->prepare("
                    UPDATE users
                    SET username = 'admin', email = 'admin@mapu.vn', first_name = 'Quản trị',
                        last_name = 'Hệ thống', display_name = 'Quản trị viên'
                    WHERE id = ?
                ")->execute([(int)$oldAdmin['id']]);
            }
        }

        $oldCust = $pdo->query("SELECT id FROM users WHERE username = 'thinhduc' LIMIT 1")->fetch();
        if ($oldCust) {
            $hasKhach = $pdo->query("SELECT id FROM users WHERE username = 'khachhang' LIMIT 1")->fetch();
            if (!$hasKhach) {
                $pdo->prepare("
                    UPDATE users
                    SET username = 'khachhang', email = 'khachhang@mapu.vn', first_name = 'Văn A',
                        last_name = 'Nguyễn', display_name = 'Nguyễn Văn A'
                    WHERE id = ?
                ")->execute([(int)$oldCust['id']]);
            }
        }

        $oldOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE customer_name IN ('Thinh Pham', 'Tran Thinh') OR customer_email IN ('thanhtungph23@gmail.com', 'ducthinhph23@gmail.com')")->fetchColumn();
        if ($oldOrders > 0) {
            $pdo->exec("
                UPDATE orders
                SET customer_name = 'Nguyễn Văn A', customer_email = 'khachhang@mapu.vn'
                WHERE customer_name IN ('Thinh Pham', 'Tran Thinh')
                   OR customer_email IN ('thanhtungph23@gmail.com', 'ducthinhph23@gmail.com')
            ");
        }

        $oldRevs = (int)$pdo->query("SELECT COUNT(*) FROM reviews WHERE author_name IN ('ducthinh', 'thinhduc', 'Thinh Pham', 'Tran Thinh')")->fetchColumn();
        if ($oldRevs > 0) {
            $pdo->exec("UPDATE reviews SET author_name = 'Nguyễn Văn A' WHERE author_name IN ('ducthinh', 'thinhduc', 'Thinh Pham', 'Tran Thinh')");
        }

        $oldPosts = (int)$pdo->query("SELECT COUNT(*) FROM posts WHERE author_name IN ('ducthinh', 'thinhduc')")->fetchColumn();
        if ($oldPosts > 0) {
            $pdo->exec("UPDATE posts SET author_name = 'admin' WHERE author_name IN ('ducthinh', 'thinhduc')");
        }

        $oldComments = (int)$pdo->query("SELECT COUNT(*) FROM post_comments WHERE author_name IN ('ducthinh', 'thinhduc', 'Thinh Pham', 'Tran Thinh') OR author_email IN ('thanhtungph23@gmail.com', 'ducthinhph23@gmail.com')")->fetchColumn();
        if ($oldComments > 0) {
            $pdo->exec("
                UPDATE post_comments
                SET author_name = 'Nguyễn Văn A', author_email = 'khachhang@mapu.vn'
                WHERE author_name IN ('ducthinh', 'thinhduc', 'Thinh Pham', 'Tran Thinh')
                   OR author_email IN ('thanhtungph23@gmail.com', 'ducthinhph23@gmail.com')
            ");
        }
    }

    private static function ensureVariantPricesAndImages(PDO $pdo): void
    {
        $missingPrices = (int)$pdo->query("SELECT COUNT(*) FROM product_variants WHERE price IS NULL OR price <= 0")->fetchColumn();
        if ($missingPrices === 0) {
            return;
        }

        $sportColorImg = [
            'Trắng' => 'assets/images/products/hunter-running-trang.png',
            'Đen' => 'assets/images/products/hunter-running-den.png',
            'Xanh dương' => 'assets/images/products/hunter-running-xanhduong.png',
            'Xanh lá cây' => 'assets/images/products/hunter-running-xanhla.png',
            'Xanh lá đậm' => 'assets/images/products/hunter-running-xanhla.png',
            'Xám' => 'assets/images/products/hunter-running-nam.png',
            'Nâu' => 'assets/images/products/hunter-neo-nau.png',
            'Nâu đậm' => 'assets/images/products/hunter-neo-nau.png',
        ];
        $dressColorImg = [
            'Đen' => 'assets/images/products/giay-tay-den.jpg',
            'Nâu' => 'assets/images/products/giay-da-nau.jpg',
            'Nâu đậm' => 'assets/images/products/giay-da-nau.jpg',
            'Xám' => 'assets/images/products/giay-luoi-da.jpg',
            'Trắng' => 'assets/images/products/giay-luoi-da.jpg',
        ];
        $depColorImg = [
            'Đen' => 'assets/images/products/dep-quai-ngang.jpg',
            'Trắng' => 'assets/images/products/dep-xo-ngon.jpg',
            'Xanh dương' => 'assets/images/products/sandal-the-thao.jpg',
            'Xám' => 'assets/images/products/dep-quai-ngang.jpg',
            'Nâu' => 'assets/images/products/dep-xo-ngon.jpg',
            'Nâu đậm' => 'assets/images/products/dep-quai-ngang.jpg',
            'Xanh lá cây' => 'assets/images/products/sandal-the-thao.jpg',
            'Xanh lá đậm' => 'assets/images/products/sandal-the-thao.jpg',
        ];

        $products = $pdo->query("SELECT id, price, image FROM products")->fetchAll();
        $vSelect = $pdo->prepare("
            SELECT pv.*, c.name AS color_name
            FROM product_variants pv
            JOIN colors c ON c.id = pv.color_id
            WHERE pv.product_id = ?
            ORDER BY pv.id ASC
        ");
        $vUpdate = $pdo->prepare("UPDATE product_variants SET price = ?, image = ? WHERE id = ?");
        $piDel   = $pdo->prepare("DELETE FROM product_images WHERE product_id = ?");
        $piIns   = $pdo->prepare("INSERT INTO product_images (product_id, image_path, sort_order) VALUES (?, ?, ?)");
        $catSelect = $pdo->prepare("SELECT c.slug FROM categories c JOIN product_categories pc ON pc.category_id = c.id WHERE pc.product_id = ?");

        foreach ($products as $prod) {
            $pid = (int)$prod['id'];
            $basePrice = (int)$prod['price'];
            $baseImg = (string)$prod['image'];
            $catSelect->execute([$pid]);
            $catSlugs = $catSelect->fetchAll(PDO::FETCH_COLUMN);

            $isDress = !empty(array_intersect($catSlugs, ['giay', 'giay-da', 'giay-tay', 'giay-luoi']));
            $isSport = !empty(array_intersect($catSlugs, ['giay-the-thao', 'giay-chay-bo', 'giay-tap-luyen', 'giay-thoi-trang']));
            $isDep   = !empty(array_intersect($catSlugs, ['dep', 'dep-thoi-trang', 'dep-xo-ngon', 'dep-quai-ngang', 'sandal', 'sandal-quai-ngang', 'sandal-quai-cheo', 'sandal-di-dao']));

            $vSelect->execute([$pid]);
            $vars = $vSelect->fetchAll();
            if (empty($vars)) continue;

            $colorOrder = [];
            $galleryImgs = [$baseImg];
            $colorStep = ($basePrice >= 1000000) ? 50000 : 30000;

            foreach ($vars as $v) {
                $cname = (string)$v['color_name'];
                if (!isset($colorOrder[$cname])) $colorOrder[$cname] = count($colorOrder);
                $cIdx = $colorOrder[$cname];

                $sz = (string)$v['size_label'];
                $sizeExtra = 0;
                if (is_numeric($sz)) {
                    $szNum = (int)$sz;
                    if ($szNum >= 43) $sizeExtra = 40000;
                    elseif ($szNum === 42) $sizeExtra = 20000;
                } elseif (in_array(strtoupper($sz), ['XL', 'L'], true)) {
                    $sizeExtra = strtoupper($sz) === 'XL' ? 30000 : 15000;
                }

                $newPrice = ((int)($v['price'] ?? 0) > 0)
                    ? (int)$v['price']
                    : ($basePrice + ($cIdx * $colorStep) + $sizeExtra);

                $curImg = (string)($v['image'] ?? '');
                if ($cIdx === 0) {
                    $newImg = $curImg !== '' ? $curImg : $baseImg;
                } else {
                    if ($curImg !== '' && $curImg !== $baseImg) {
                        $newImg = $curImg;
                    } elseif ($isDress && isset($dressColorImg[$cname])) {
                        $newImg = $dressColorImg[$cname];
                    } elseif ($isSport && isset($sportColorImg[$cname])) {
                        $newImg = $sportColorImg[$cname];
                    } elseif ($isDep && isset($depColorImg[$cname])) {
                        $newImg = $depColorImg[$cname];
                    } else {
                        $newImg = $baseImg;
                    }
                }

                $vUpdate->execute([$newPrice, $newImg, (int)$v['id']]);
                if (!in_array($newImg, $galleryImgs, true)) $galleryImgs[] = $newImg;
            }

            $extraPool = $isDress
                ? ['assets/images/products/giay-tay-den.jpg', 'assets/images/products/giay-da-nau.jpg', 'assets/images/products/giay-luoi-da.jpg']
                : ($isSport
                    ? ['assets/images/products/hunter-running-trang.png', 'assets/images/products/hunter-running-den.png', 'assets/images/products/hunter-running-xanhduong.png', 'assets/images/products/hunter-running-xanhla.png', 'assets/images/products/hunter-nova-trang.png', 'assets/images/products/hunter-street-xanh.png']
                    : ($isDep
                        ? ['assets/images/products/dep-quai-ngang.jpg', 'assets/images/products/dep-xo-ngon.jpg', 'assets/images/products/sandal-the-thao.jpg']
                        : [$baseImg]));

            foreach ($extraPool as $ep) {
                if (count($galleryImgs) >= 4) break;
                if (!in_array($ep, $galleryImgs, true)) $galleryImgs[] = $ep;
            }

            $piDel->execute([$pid]);
            foreach ($galleryImgs as $gIdx => $gPath) {
                $piIns->execute([$pid, $gPath, $gIdx]);
            }
        }
    }
}
