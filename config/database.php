<?php
/**
 * Cấu hình kết nối Cơ sở dữ liệu (PDO) & Tự động chuẩn hóa CSDL (1NF -> 2NF -> 3NF)
 * Hỗ trợ:
 *  - 'mysql'  : Mặc định cho XAMPP / Laragon / Hosting (phpMyAdmin + database/mapu_shop.sql)
 *  - 'sqlite' : Tự động tạo file database/mapu.sqlite nếu không dùng MySQL
 */

define('DB_DRIVER', 'mysql'); // 'mysql' hoặc 'sqlite'
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'mapu_shop');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('DB_SQLITE_PATH', __DIR__ . '/../database/mapu.sqlite');
define('DB_AUTO_FALLBACK_SQLITE', true);

class Database
{
    private static ?PDO $pdo = null;
    private static string $activeDriver = 'mysql';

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

        if (DB_DRIVER === 'mysql') {
            try {
                $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
                self::$pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
                self::$activeDriver = 'mysql';
                self::ensureInitialized(self::$pdo, 'mysql');
                return self::$pdo;
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'Unknown database') !== false) {
                    try {
                        $rootDsn = sprintf('mysql:host=%s;port=%s;charset=%s', DB_HOST, DB_PORT, DB_CHARSET);
                        $tmp = new PDO($rootDsn, DB_USER, DB_PASS, $options);
                        $tmp->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
                        self::$pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
                        self::$activeDriver = 'mysql';
                        self::ensureInitialized(self::$pdo, 'mysql');
                        return self::$pdo;
                    } catch (PDOException $inner) {
                        // Fall through to SQLite fallback if enabled
                    }
                }
                if (!DB_AUTO_FALLBACK_SQLITE) {
                    throw $e;
                }
            }
        }

        // Kết nối SQLite (tự tạo file và dữ liệu mẫu)
        $dir = dirname(DB_SQLITE_PATH);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        self::$pdo = new PDO('sqlite:' . DB_SQLITE_PATH, null, null, $options);
        self::$pdo->exec('PRAGMA foreign_keys = ON;');
        self::$activeDriver = 'sqlite';
        self::ensureInitialized(self::$pdo, 'sqlite');
        return self::$pdo;
    }

    public static function getDriver(): string
    {
        return self::$activeDriver;
    }

    private static function tableHasColumn(PDO $pdo, string $driver, string $table, string $column): bool
    {
        if ($driver === 'sqlite') {
            $cols = $pdo->query("PRAGMA table_info($table)")->fetchAll();
            foreach ($cols as $c) {
                if (($c['name'] ?? '') === $column) {
                    return true;
                }
            }
            return false;
        }
        $stmt = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $stmt->execute([$column]);
        return (bool)$stmt->fetch();
    }

    private static function tableExists(PDO $pdo, string $table): bool
    {
        try {
            $stmt = $pdo->query("SELECT 1 FROM $table LIMIT 1");
            if ($stmt) {
                $stmt->closeCursor();
            }
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    private static function ensureInitialized(PDO $pdo, string $driver): void
    {
        if (!self::tableExists($pdo, 'categories')) {
            require_once __DIR__ . '/../database/seed.php';
            MapuSeeder::initialize($pdo, $driver);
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
            $insPC = $pdo->prepare($driver === 'sqlite'
                ? "INSERT OR IGNORE INTO product_categories (product_id, category_id) VALUES (?, ?)"
                : "INSERT IGNORE INTO product_categories (product_id, category_id) VALUES (?, ?)");
            if ($pNewId > 0 && $sportId > 0) $insPC->execute([$pNewId, $sportId]);
            if ($pOxId > 0 && $giayId > 0) $insPC->execute([$pOxId, $giayId]);
            $inList = implode(',', array_map('intval', $bstIds));
            $pdo->exec("DELETE FROM product_categories WHERE category_id IN ($inList)");
            $pdo->exec("DELETE FROM categories WHERE id IN ($inList)");
        }

        // 3. Nâng cấp & chuẩn hóa 1NF -> 2NF -> 3NF (colors, product_images, product_specs, product_variants.color_id, user_carts, orders.coupon_id, posts.author_id)
        self::ensureNormalized3NFSchema($pdo, $driver);

        // 4. Đảm bảo giá & ảnh biến thể đầy đủ
        self::ensureVariantPricesAndImages($pdo);

        // 5. Chuyển đổi tài khoản demo tên riêng cũ sang tên dùng chung
        self::normalizeGenericDemoAccounts($pdo);
    }

    private static function ensureNormalized3NFSchema(PDO $pdo, string $driver): void
    {
        $ai = ($driver === 'sqlite') ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
        $engine = ($driver === 'sqlite') ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        // --- A. Bảng colors (Chuẩn 3NF: tách phụ thuộc bắc cầu color_name -> color_hex) ---
        if (!self::tableExists($pdo, 'colors')) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS colors (
                id $ai,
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
            $insC = $pdo->prepare($driver === 'sqlite'
                ? "INSERT OR IGNORE INTO colors (name, hex_code) VALUES (?, ?)"
                : "INSERT IGNORE INTO colors (name, hex_code) VALUES (?, ?)");
            foreach ($defaultColors as $cName => $cHex) {
                $insC->execute([$cName, $cHex]);
            }
        }

        // --- B. Chuyển đổi product_variants sang dùng color_id (FK -> colors.id) ---
        if (!self::tableHasColumn($pdo, $driver, 'product_variants', 'price')) {
            $pdo->exec("ALTER TABLE product_variants ADD COLUMN price INT NULL");
        }
        if (!self::tableHasColumn($pdo, $driver, 'product_variants', 'color_id')) {
            // Thu thập toàn bộ màu đang có trong product_variants vào bảng colors
            $distinctColors = $pdo->query("SELECT DISTINCT color_name, color_hex FROM product_variants")->fetchAll();
            $insC = $pdo->prepare($driver === 'sqlite'
                ? "INSERT OR IGNORE INTO colors (name, hex_code) VALUES (?, ?)"
                : "INSERT IGNORE INTO colors (name, hex_code) VALUES (?, ?)");
            foreach ($distinctColors as $dc) {
                $cn = trim((string)($dc['color_name'] ?? ''));
                if ($cn !== '') {
                    $insC->execute([$cn, (string)($dc['color_hex'] ?: '#222222')]);
                }
            }

            unset($insC, $distinctColors);

            if ($driver === 'sqlite') {
                $pdo->exec('PRAGMA foreign_keys = OFF;');
                $pdo->exec("CREATE TABLE product_variants_new (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    product_id INT NOT NULL,
                    color_id INT NOT NULL,
                    size_label VARCHAR(20) NOT NULL DEFAULT '40',
                    price INT NULL,
                    stock INT NOT NULL DEFAULT 10,
                    image VARCHAR(255) DEFAULT '',
                    UNIQUE (product_id, color_id, size_label)
                )");
                $pdo->exec("
                    INSERT OR IGNORE INTO product_variants_new (id, product_id, color_id, size_label, price, stock, image)
                    SELECT pv.id, pv.product_id, c.id, pv.size_label, pv.price, pv.stock, pv.image
                    FROM product_variants pv
                    JOIN colors c ON c.name = pv.color_name
                ");
                $pdo->exec("DROP TABLE product_variants");
                $pdo->exec("ALTER TABLE product_variants_new RENAME TO product_variants");
                $pdo->exec('PRAGMA foreign_keys = ON;');
            } else {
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
            }
        }

        // --- C. Bảng product_images & product_specs (Chuẩn 1NF: thay thế gallery_json & specs_json) ---
        if (!self::tableExists($pdo, 'product_images')) {
            if ($driver === 'sqlite') {
                $pdo->exec("CREATE TABLE IF NOT EXISTS product_images (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    product_id INT NOT NULL,
                    image_path VARCHAR(255) NOT NULL,
                    sort_order INT NOT NULL DEFAULT 0
                )");
            } else {
                $pdo->exec("CREATE TABLE IF NOT EXISTS product_images (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    product_id INT NOT NULL,
                    image_path VARCHAR(255) NOT NULL,
                    sort_order INT NOT NULL DEFAULT 0,
                    CONSTRAINT fk_pi_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
                )$engine");
            }
        }

        if (!self::tableExists($pdo, 'product_specs')) {
            if ($driver === 'sqlite') {
                $pdo->exec("CREATE TABLE IF NOT EXISTS product_specs (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    product_id INT NOT NULL,
                    spec_label VARCHAR(100) NOT NULL,
                    spec_value VARCHAR(255) NOT NULL,
                    sort_order INT NOT NULL DEFAULT 0
                )");
            } else {
                $pdo->exec("CREATE TABLE IF NOT EXISTS product_specs (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    product_id INT NOT NULL,
                    spec_label VARCHAR(100) NOT NULL,
                    spec_value VARCHAR(255) NOT NULL,
                    sort_order INT NOT NULL DEFAULT 0,
                    CONSTRAINT fk_ps_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
                )$engine");
            }
        }

        // Di trú dữ liệu từ gallery_json & specs_json (nếu cột cũ còn tồn tại) rồi xóa cột JSON
        $hasGalleryJson = self::tableHasColumn($pdo, $driver, 'products', 'gallery_json');
        $hasSpecsJson   = self::tableHasColumn($pdo, $driver, 'products', 'specs_json');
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

            $chkPI->closeCursor();
            $chkPS->closeCursor();
            unset($chkPI, $insPI, $chkPS, $insPS, $allP);

            if ($driver === 'sqlite') {
                $statusExpr = self::tableHasColumn($pdo, $driver, 'products', 'status') ? 'status' : "'published'";
                $pdo->exec('PRAGMA foreign_keys = OFF;');
                $pdo->exec("CREATE TABLE products_new (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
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
                )");
                $pdo->exec("
                    INSERT INTO products_new (id, name, slug, sku, price, sale_price, short_desc, description, image, stock, is_featured, status, created_at)
                    SELECT id, name, slug, sku, price, sale_price, short_desc, description, image, stock, is_featured, $statusExpr, created_at
                    FROM products
                ");
                $pdo->exec("DROP TABLE products");
                $pdo->exec("ALTER TABLE products_new RENAME TO products");
                $pdo->exec('PRAGMA foreign_keys = ON;');
            } else {
                if ($hasGalleryJson) {
                    try { $pdo->exec("ALTER TABLE products DROP COLUMN gallery_json"); } catch (PDOException $e) {}
                }
                if ($hasSpecsJson) {
                    try { $pdo->exec("ALTER TABLE products DROP COLUMN specs_json"); } catch (PDOException $e) {}
                }
            }
        }

        // --- D. Bảng user_carts chuẩn 3NF (chỉ tham chiếu user_id, product_id, variant_id) ---
        if (!self::tableExists($pdo, 'user_carts')) {
            if ($driver === 'sqlite') {
                $pdo->exec("CREATE TABLE IF NOT EXISTS user_carts (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    user_id INT NOT NULL,
                    product_id INT NOT NULL,
                    variant_id INT NULL,
                    quantity INT NOT NULL DEFAULT 1,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE (user_id, product_id, variant_id)
                )");
            } else {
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
            }
        } elseif (self::tableHasColumn($pdo, $driver, 'user_carts', 'color_name')) {
            // Nâng cấp user_carts bản cũ có color_name/size_label sang 3NF
            if ($driver === 'sqlite') {
                $pdo->exec("CREATE TABLE user_carts_new (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    user_id INT NOT NULL,
                    product_id INT NOT NULL,
                    variant_id INT NULL,
                    quantity INT NOT NULL DEFAULT 1,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE (user_id, product_id, variant_id)
                )");
                $pdo->exec("INSERT OR IGNORE INTO user_carts_new (id, user_id, product_id, variant_id, quantity, updated_at) SELECT id, user_id, product_id, variant_id, quantity, updated_at FROM user_carts");
                $pdo->exec("DROP TABLE user_carts");
                $pdo->exec("ALTER TABLE user_carts_new RENAME TO user_carts");
            } else {
                try { $pdo->exec("ALTER TABLE user_carts DROP INDEX uq_user_cart_item"); } catch (PDOException $e) {}
                try { $pdo->exec("ALTER TABLE user_carts DROP COLUMN color_name, DROP COLUMN size_label"); } catch (PDOException $e) {}
                try { $pdo->exec("ALTER TABLE user_carts ADD UNIQUE KEY uq_user_cart_item (user_id, product_id, variant_id)"); } catch (PDOException $e) {}
            }
        }

        // --- E. Khóa ngoại bổ sung: orders.coupon_id & posts.author_id ---
        if (!self::tableHasColumn($pdo, $driver, 'orders', 'coupon_id')) {
            $pdo->exec("ALTER TABLE orders ADD COLUMN coupon_id INT NULL");
            $pdo->exec("UPDATE orders SET coupon_id = (SELECT id FROM coupons WHERE UPPER(coupons.code) = UPPER(orders.coupon_code) LIMIT 1) WHERE coupon_code != ''");
        }
        if (!self::tableHasColumn($pdo, $driver, 'posts', 'author_id')) {
            $pdo->exec("ALTER TABLE posts ADD COLUMN author_id INT NULL");
            $pdo->exec("UPDATE posts SET author_id = (SELECT id FROM users WHERE users.username = posts.author_name LIMIT 1) WHERE author_name != ''");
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
