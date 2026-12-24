-- =====================================================================
-- CƠ SỞ DỮ LIỆU WEBSITE BÁN GIÀY - DÉP MAPU (THUẦN PHP & MYSQL - CHUẨN 3NF)
-- Học phần: Phát triển ứng dụng Thương mại điện tử (IT6057)
-- Gồm 18 bảng quan hệ chuẩn hóa 1NF -> 2NF -> 3NF, đầy đủ khóa chính/khóa ngoại:
--   - Đã tách bảng product_images & product_specs (đạt chuẩn 1NF, không dùng cột JSON)
--   - Đã tách bảng colors cho product_variants (loại bỏ phụ thuộc bắc cầu color_name -> color_hex)
--   - Đã chuẩn hóa user_carts chỉ tham chiếu (user_id, product_id, variant_id)
--   - Các cột thông tin giao hàng/giá trên orders & order_items là Snapshot hóa đơn
--     tại thời điểm đặt hàng theo chuẩn nghiệp vụ TMĐT để bảo toàn lịch sử chứng từ.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `mapu_shop`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `mapu_shop`;

-- 1. Người dùng (Phân quyền 2 vai trò: admin, customer)
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(60) NOT NULL UNIQUE,
  `email` VARCHAR(120) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `first_name` VARCHAR(80) DEFAULT '',
  `last_name` VARCHAR(80) DEFAULT '',
  `display_name` VARCHAR(120) DEFAULT '',
  `phone` VARCHAR(30) DEFAULT '',
  `address` VARCHAR(255) DEFAULT '',
  `city` VARCHAR(100) DEFAULT 'Hà Nội',
  `role` VARCHAR(20) NOT NULL DEFAULT 'customer',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Danh mục sản phẩm (Phân cấp đệ quy cha - con qua parent_id)
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `parent_id` INT NULL,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(140) NOT NULL UNIQUE,
  `description` TEXT,
  `sort_order` INT DEFAULT 0,
  CONSTRAINT `fk_cat_parent` FOREIGN KEY (`parent_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Sản phẩm (Chuẩn 1NF/3NF: không lưu mảng JSON, ảnh & thông số tách sang bảng con)
CREATE TABLE IF NOT EXISTS `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL UNIQUE,
  `sku` VARCHAR(60) DEFAULT '',
  `price` INT NOT NULL DEFAULT 0,
  `sale_price` INT NULL,
  `short_desc` TEXT,
  `description` TEXT,
  `image` VARCHAR(255) NOT NULL,
  `stock` INT NOT NULL DEFAULT 10,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `status` VARCHAR(20) NOT NULL DEFAULT 'published',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Bảng trung gian Sản phẩm - Danh mục (Quan hệ N-N, đạt chuẩn BCNF/3NF)
CREATE TABLE IF NOT EXISTS `product_categories` (
  `product_id` INT NOT NULL,
  `category_id` INT NOT NULL,
  PRIMARY KEY (`product_id`, `category_id`),
  CONSTRAINT `fk_pc_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pc_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Thư viện ảnh biến thể sản phẩm (Tách từ gallery_json -> Đạt chuẩn 1NF)
CREATE TABLE IF NOT EXISTS `product_images` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  CONSTRAINT `fk_pi_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Thông tin bổ sung / Thông số kỹ thuật sản phẩm (Tách từ specs_json -> Đạt chuẩn 1NF)
CREATE TABLE IF NOT EXISTS `product_specs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `spec_label` VARCHAR(100) NOT NULL,
  `spec_value` VARCHAR(255) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  CONSTRAINT `fk_ps_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Danh mục màu sắc (Tách phụ thuộc bắc cầu color_name -> color_hex -> Đạt chuẩn 3NF)
CREATE TABLE IF NOT EXISTS `colors` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(60) NOT NULL UNIQUE,
  `hex_code` VARCHAR(20) NOT NULL DEFAULT '#111111'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Biến thể sản phẩm theo Màu & Size (Giá và tồn kho riêng từng biến thể)
CREATE TABLE IF NOT EXISTS `product_variants` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `color_id` INT NOT NULL,
  `size_label` VARCHAR(20) NOT NULL DEFAULT '40',
  `price` INT NULL,
  `stock` INT NOT NULL DEFAULT 10,
  `image` VARCHAR(255) DEFAULT '',
  UNIQUE KEY `uq_product_color_size` (`product_id`, `color_id`, `size_label`),
  CONSTRAINT `fk_var_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_var_color` FOREIGN KEY (`color_id`) REFERENCES `colors`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Mã giảm giá
CREATE TABLE IF NOT EXISTS `coupons` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(50) NOT NULL UNIQUE,
  `discount_type` VARCHAR(20) NOT NULL DEFAULT 'percent',
  `discount_value` INT NOT NULL DEFAULT 10,
  `min_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Giỏ hàng lưu bền vững theo từng tài khoản (Chuẩn 3NF, không lặp màu/size)
CREATE TABLE IF NOT EXISTS `user_carts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `product_id` INT NOT NULL,
  `variant_id` INT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_user_cart_item` (`user_id`, `product_id`, `variant_id`),
  CONSTRAINT `fk_uc_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_uc_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_uc_variant` FOREIGN KEY (`variant_id`) REFERENCES `product_variants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Đơn hàng (Lưu snapshot địa chỉ & số tiền tại thời điểm đặt hàng để bảo toàn hóa đơn)
CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_code` VARCHAR(30) NOT NULL UNIQUE,
  `user_id` INT NULL,
  `coupon_id` INT NULL,
  `customer_name` VARCHAR(120) NOT NULL,
  `customer_email` VARCHAR(120) NOT NULL,
  `customer_phone` VARCHAR(30) NOT NULL,
  `shipping_address` VARCHAR(255) NOT NULL,
  `shipping_city` VARCHAR(100) DEFAULT 'Hà Nội',
  `payment_method` VARCHAR(30) NOT NULL DEFAULT 'bank_transfer',
  `coupon_code` VARCHAR(50) DEFAULT '',
  `discount_amount` INT NOT NULL DEFAULT 0,
  `subtotal` INT NOT NULL DEFAULT 0,
  `total` INT NOT NULL DEFAULT 0,
  `status` VARCHAR(30) NOT NULL DEFAULT 'on_hold',
  `payment_status` VARCHAR(20) NOT NULL DEFAULT 'unpaid',
  `sepay_transaction_id` VARCHAR(100) NULL,
  `paid_at` DATETIME NULL,
  `payment_expires_at` DATETIME NULL,
  `note` TEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_orders_sepay_expire` (`payment_method`, `payment_status`, `payment_expires_at`),
  CONSTRAINT `fk_order_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_order_coupon` FOREIGN KEY (`coupon_id`) REFERENCES `coupons`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11b. Nhật ký giao dịch thanh toán (SePay IPN Webhook)
CREATE TABLE IF NOT EXISTS `payment_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NULL,
  `order_code` VARCHAR(30) DEFAULT '',
  `transaction_id` VARCHAR(100) NULL UNIQUE,
  `amount` INT NOT NULL DEFAULT 0,
  `event_type` VARCHAR(50) NOT NULL DEFAULT '',
  `raw_payload` LONGTEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_pl_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Chi tiết dòng hàng trong đơn (Lưu snapshot tên SP, màu, size & giá lúc mua)
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `product_id` INT NULL,
  `variant_id` INT NULL,
  `product_name` VARCHAR(255) NOT NULL,
  `color_name` VARCHAR(60) DEFAULT '',
  `size_label` VARCHAR(20) DEFAULT '',
  `price` INT NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `line_total` INT NOT NULL,
  CONSTRAINT `fk_oi_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_oi_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_oi_variant` FOREIGN KEY (`variant_id`) REFERENCES `product_variants`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Đánh giá sản phẩm
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `user_id` INT NULL,
  `author_name` VARCHAR(120) NOT NULL,
  `rating` INT NOT NULL DEFAULT 5,
  `comment` TEXT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_rev_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rev_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Bài viết Tin tức
CREATE TABLE IF NOT EXISTS `posts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL UNIQUE,
  `category_label` VARCHAR(80) DEFAULT 'Tin tức',
  `author_id` INT NULL,
  `author_name` VARCHAR(80) DEFAULT 'admin',
  `excerpt` TEXT,
  `content` TEXT,
  `image` VARCHAR(255) DEFAULT '',
  `published_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_post_author` FOREIGN KEY (`author_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Bình luận bài viết Tin tức
CREATE TABLE IF NOT EXISTS `post_comments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `post_id` INT NOT NULL,
  `user_id` INT NULL,
  `author_name` VARCHAR(120) NOT NULL,
  `author_email` VARCHAR(120) DEFAULT '',
  `comment` TEXT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_pcom_post` FOREIGN KEY (`post_id`) REFERENCES `posts`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pcom_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. Tin nhắn Liên hệ & Nhật ký chống Brute Force
CREATE TABLE IF NOT EXISTS `contacts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(30) DEFAULT '',
  `email` VARCHAR(120) NOT NULL,
  `subject` VARCHAR(150) DEFAULT '',
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `ip_address` VARCHAR(60) NOT NULL,
  `attempted_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
