<?php
/**
 * Cấu hình kết nối Cơ sở dữ liệu (PDO)
 * Hỗ trợ:
 *  - 'mysql'  : Mặc định cho XAMPP / Laragon / Hosting (phpMyAdmin + database/mapu_shop.sql)
 *  - 'sqlite' : Tự động tạo file database/mapu.sqlite nếu không dùng MySQL
 *
 * Nếu DB_AUTO_FALLBACK_SQLITE = true, khi MySQL chưa bật (chạy nhanh bằng php -S),
 * hệ thống tự động chuyển sang SQLite và khởi tạo dữ liệu mẫu!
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
                // Thử tự tạo database nếu chưa tồn tại trên MySQL local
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

    private static function ensureInitialized(PDO $pdo, string $driver): void
    {
        $hasTables = false;
        try {
            $pdo->query('SELECT 1 FROM categories LIMIT 1');
            $hasTables = true;
        } catch (PDOException $e) {
            $hasTables = false;
        }

        if (!$hasTables) {
            require_once __DIR__ . '/../database/seed.php';
            MapuSeeder::initialize($pdo, $driver);
        } else {
            // Chuẩn hóa phân quyền chỉ còn 2 vai trò: admin (Quản trị viên) và customer (Khách hàng)
            $legacyRoleCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role NOT IN ('admin', 'customer')")->fetchColumn();
            if ($legacyRoleCount > 0) {
                $pdo->exec("DELETE FROM users WHERE username = 'nhanvien' AND role = 'staff'");
                $pdo->exec("UPDATE users SET role = 'customer' WHERE role NOT IN ('admin', 'customer')");
            }

            // Xóa danh mục "Bộ sưu tập" cũ (nếu còn trong CSDL) và giữ sản phẩm thuộc nhóm Giày / Giày thể thao
            $bstIds = $pdo->query("SELECT id FROM categories WHERE slug IN ('bo-suu-tap', 'hang-moi-ve', 'cong-so')")->fetchAll(PDO::FETCH_COLUMN);
            if (!empty($bstIds)) {
                $giayId = (int)$pdo->query("SELECT id FROM categories WHERE slug = 'giay' LIMIT 1")->fetchColumn();
                $sportId = (int)$pdo->query("SELECT id FROM categories WHERE slug = 'giay-the-thao' LIMIT 1")->fetchColumn();
                $pNewId = (int)$pdo->query("SELECT id FROM products WHERE slug = 'giay-new-arrivals' LIMIT 1")->fetchColumn();
                $pOxId  = (int)$pdo->query("SELECT id FROM products WHERE slug = 'giay-oxford-derby-da-nam' LIMIT 1")->fetchColumn();
                $insPC = $pdo->prepare($driver === 'sqlite'
                    ? "INSERT OR IGNORE INTO product_categories (product_id, category_id) VALUES (?, ?)"
                    : "INSERT IGNORE INTO product_categories (product_id, category_id) VALUES (?, ?)");
                if ($pNewId > 0 && $sportId > 0) {
                    $insPC->execute([$pNewId, $sportId]);
                }
                if ($pOxId > 0 && $giayId > 0) {
                    $insPC->execute([$pOxId, $giayId]);
                }
                $inList = implode(',', array_map('intval', $bstIds));
                $pdo->exec("DELETE FROM product_categories WHERE category_id IN ($inList)");
                $pdo->exec("DELETE FROM categories WHERE id IN ($inList)");
            }

            // Đảm bảo bảng product_variants có cột price & dữ liệu giá/ảnh biến thể đầy đủ
            self::ensureVariantPricesAndImages($pdo, $driver);

            // Đảm bảo bảng user_carts tồn tại để lưu giỏ hàng riêng theo từng tài khoản
            self::ensureUserCartsTable($pdo, $driver);

            // Chuyển đổi các tài khoản & dữ liệu mẫu tên riêng cũ sang tên dùng chung (admin / khachhang)
            self::normalizeGenericDemoAccounts($pdo);
        }
    }

    private static function ensureUserCartsTable(PDO $pdo, string $driver): void
    {
        try {
            $pdo->query('SELECT 1 FROM user_carts LIMIT 1');
            return;
        } catch (PDOException $e) {
            // Bảng chưa tồn tại -> tạo mới
        }

        if ($driver === 'sqlite') {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS user_carts (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    user_id INT NOT NULL,
                    product_id INT NOT NULL,
                    variant_id INT NULL,
                    color_name VARCHAR(60) NOT NULL DEFAULT '',
                    size_label VARCHAR(20) NOT NULL DEFAULT '',
                    quantity INT NOT NULL DEFAULT 1,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE (user_id, product_id, color_name, size_label)
                )
            ");
        } else {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS user_carts (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    product_id INT NOT NULL,
                    variant_id INT NULL,
                    color_name VARCHAR(60) NOT NULL DEFAULT '',
                    size_label VARCHAR(20) NOT NULL DEFAULT '',
                    quantity INT NOT NULL DEFAULT 1,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY uq_user_cart_item (user_id, product_id, color_name, size_label),
                    CONSTRAINT fk_uc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    CONSTRAINT fk_uc_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
                    CONSTRAINT fk_uc_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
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
                    SET username = 'admin',
                        email = 'admin@mapu.vn',
                        first_name = 'Quản trị',
                        last_name = 'Hệ thống',
                        display_name = 'Quản trị viên'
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
                    SET username = 'khachhang',
                        email = 'khachhang@mapu.vn',
                        first_name = 'Văn A',
                        last_name = 'Nguyễn',
                        display_name = 'Nguyễn Văn A'
                    WHERE id = ?
                ")->execute([(int)$oldCust['id']]);
            }
        }

        // Cập nhật tên/email cũ trong đơn hàng, đánh giá, bài viết và bình luận
        $oldOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE customer_name IN ('Thinh Pham', 'Tran Thinh') OR customer_email IN ('thanhtungph23@gmail.com', 'ducthinhph23@gmail.com')")->fetchColumn();
        if ($oldOrders > 0) {
            $pdo->exec("
                UPDATE orders
                SET customer_name = 'Nguyễn Văn A',
                    customer_email = 'khachhang@mapu.vn'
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
                SET author_name = 'Nguyễn Văn A',
                    author_email = 'khachhang@mapu.vn'
                WHERE author_name IN ('ducthinh', 'thinhduc', 'Thinh Pham', 'Tran Thinh')
                   OR author_email IN ('thanhtungph23@gmail.com', 'ducthinhph23@gmail.com')
            ");
        }
    }

    private static function ensureVariantPricesAndImages(PDO $pdo, string $driver): void
    {
        $hasPriceCol = false;
        if ($driver === 'sqlite') {
            $cols = $pdo->query("PRAGMA table_info(product_variants)")->fetchAll();
            foreach ($cols as $col) {
                if (($col['name'] ?? '') === 'price') {
                    $hasPriceCol = true;
                    break;
                }
            }
        } else {
            $cols = $pdo->query("SHOW COLUMNS FROM product_variants LIKE 'price'")->fetchAll();
            $hasPriceCol = !empty($cols);
        }

        if (!$hasPriceCol) {
            $pdo->exec("ALTER TABLE product_variants ADD COLUMN price INT NULL");
        }

        $missingPrices = (int)$pdo->query("SELECT COUNT(*) FROM product_variants WHERE price IS NULL OR price <= 0")->fetchColumn();
        if ($missingPrices === 0) {
            return;
        }

        // Ảnh biến thể tương ứng theo nhóm sản phẩm & màu sắc
        $sportColorImg = [
            'Trắng'       => 'assets/images/products/hunter-running-trang.png',
            'Đen'         => 'assets/images/products/hunter-running-den.png',
            'Xanh dương'  => 'assets/images/products/hunter-running-xanhduong.png',
            'Xanh lá cây' => 'assets/images/products/hunter-running-xanhla.png',
            'Xanh lá đậm' => 'assets/images/products/hunter-running-xanhla.png',
            'Xám'         => 'assets/images/products/hunter-running-nam.png',
            'Nâu'         => 'assets/images/products/hunter-neo-nau.png',
            'Nâu đậm'     => 'assets/images/products/hunter-neo-nau.png',
        ];
        $dressColorImg = [
            'Đen'     => 'assets/images/products/giay-tay-den.jpg',
            'Nâu'     => 'assets/images/products/giay-da-nau.jpg',
            'Nâu đậm' => 'assets/images/products/giay-da-nau.jpg',
            'Xám'     => 'assets/images/products/giay-luoi-da.jpg',
            'Trắng'   => 'assets/images/products/giay-luoi-da.jpg',
        ];
        $depColorImg = [
            'Đen'         => 'assets/images/products/dep-quai-ngang.jpg',
            'Trắng'       => 'assets/images/products/dep-xo-ngon.jpg',
            'Xanh dương'  => 'assets/images/products/sandal-the-thao.jpg',
            'Xám'         => 'assets/images/products/dep-quai-ngang.jpg',
            'Nâu'         => 'assets/images/products/dep-xo-ngon.jpg',
            'Nâu đậm'     => 'assets/images/products/dep-quai-ngang.jpg',
            'Xanh lá cây' => 'assets/images/products/sandal-the-thao.jpg',
            'Xanh lá đậm' => 'assets/images/products/sandal-the-thao.jpg',
        ];

        $products = $pdo->query("SELECT id, price, image, gallery_json FROM products")->fetchAll();
        $vSelect = $pdo->prepare("SELECT * FROM product_variants WHERE product_id = ? ORDER BY id ASC");
        $vUpdate = $pdo->prepare("UPDATE product_variants SET price = ?, image = ? WHERE id = ?");
        $pUpdate = $pdo->prepare("UPDATE products SET gallery_json = ? WHERE id = ?");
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
            if (empty($vars)) {
                continue;
            }

            $colorOrder = [];
            $galleryImgs = [$baseImg];
            $colorStep = ($basePrice >= 1000000) ? 50000 : 30000;

            foreach ($vars as $v) {
                $cname = (string)$v['color_name'];
                if (!isset($colorOrder[$cname])) {
                    $colorOrder[$cname] = count($colorOrder);
                }
                $cIdx = $colorOrder[$cname];

                $sz = (string)$v['size_label'];
                $sizeExtra = 0;
                if (is_numeric($sz)) {
                    $szNum = (int)$sz;
                    if ($szNum >= 43) {
                        $sizeExtra = 40000;
                    } elseif ($szNum === 42) {
                        $sizeExtra = 20000;
                    }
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
                if (!in_array($newImg, $galleryImgs, true)) {
                    $galleryImgs[] = $newImg;
                }
            }

            // Bổ sung ảnh cùng dòng để có 3–4 ảnh biến thể đẹp bên dưới ảnh đại diện chính
            $extraPool = $isDress
                ? ['assets/images/products/giay-tay-den.jpg', 'assets/images/products/giay-da-nau.jpg', 'assets/images/products/giay-luoi-da.jpg']
                : ($isSport
                    ? ['assets/images/products/hunter-running-trang.png', 'assets/images/products/hunter-running-den.png', 'assets/images/products/hunter-running-xanhduong.png', 'assets/images/products/hunter-running-xanhla.png', 'assets/images/products/hunter-nova-trang.png', 'assets/images/products/hunter-street-xanh.png']
                    : ($isDep
                        ? ['assets/images/products/dep-quai-ngang.jpg', 'assets/images/products/dep-xo-ngon.jpg', 'assets/images/products/sandal-the-thao.jpg']
                        : [$baseImg]));

            $existingGal = json_decode((string)$prod['gallery_json'], true);
            if (is_array($existingGal)) {
                foreach ($existingGal as $eg) {
                    if ($eg && !in_array($eg, $galleryImgs, true)) {
                        $galleryImgs[] = $eg;
                    }
                }
            }
            foreach ($extraPool as $ep) {
                if (count($galleryImgs) >= 4) {
                    break;
                }
                if (!in_array($ep, $galleryImgs, true)) {
                    $galleryImgs[] = $ep;
                }
            }

            $pUpdate->execute([json_encode($galleryImgs, JSON_UNESCAPED_UNICODE), $pid]);
        }
    }
}
