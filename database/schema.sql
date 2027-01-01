-- Pakistani Jewellers Shop Management System
-- Database Schema (MySQL / MariaDB)

CREATE DATABASE IF NOT EXISTS `pak_jewellers` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `pak_jewellers`;

-- 1. Shop Settings
CREATE TABLE IF NOT EXISTS `shop_settings` (
    `id` INT PRIMARY KEY DEFAULT 1,
    `shop_name_en` VARCHAR(150) NOT NULL DEFAULT 'Al-Madina Jewellers',
    `shop_name_ur` VARCHAR(150) NOT NULL DEFAULT 'المدینہ جیولرز',
    `tagline_en` VARCHAR(200) DEFAULT 'Pure 24K, 22K & 21K Gold & Bridal Jewellery',
    `tagline_ur` VARCHAR(200) DEFAULT 'خالص 24، 22 اور 21 قیراط سونا اور برائیڈل جیولری',
    `phone` VARCHAR(50) DEFAULT '0300-1234567',
    `address_en` VARCHAR(255) DEFAULT 'Sarafa Bazar, Lahore',
    `address_ur` VARCHAR(255) DEFAULT 'صرافہ بازار، لاہور',
    `ntn` VARCHAR(50) DEFAULT '',
    `default_lang` ENUM('en', 'ur') DEFAULT 'en',
    `tola_grams` DECIMAL(8,4) NOT NULL DEFAULT 11.6640,
    `invoice_terms_en` TEXT,
    `invoice_terms_ur` TEXT,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `shop_settings` (`id`, `invoice_terms_en`, `invoice_terms_ur`) VALUES (
    1,
    '1. Goods once sold can be exchanged within 7 days with original bill. 2. Making charges (Mazdoori) and stones are non-refundable on return.',
    '1. فروخت شدہ زیورات 7 دن کے اندر اصل بل کے ساتھ تبدیل کیے جا سکتے ہیں۔ 2. واپسی پر مزدوری اور نگینوں کی قیمت کٹوتی کے بعد ادا ہوگی۔'
);

-- 2. Users & Roles
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `role` ENUM('owner', 'manager', 'salesman', 'cashier') NOT NULL DEFAULT 'salesman',
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default admin user: admin / admin123
INSERT IGNORE INTO `users` (`id`, `username`, `password_hash`, `full_name`, `role`) VALUES
(1, 'admin', '$2y$10$tDrKcOrnot4gk.yeQ41GIOIJ/UAX.pm0pHPF8UZqy95ocvpapjV1i', 'Shop Owner', 'owner');

-- 3. Daily Sarafa Gold & Silver Rates
CREATE TABLE IF NOT EXISTS `daily_rates` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `rate_date` DATE NOT NULL,
    `rate_24k_tola` DECIMAL(12,2) NOT NULL,
    `rate_22k_tola` DECIMAL(12,2) NOT NULL,
    `rate_21k_tola` DECIMAL(12,2) NOT NULL,
    `rate_18k_tola` DECIMAL(12,2) NOT NULL,
    `rate_silver_tola` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `updated_by` INT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uniq_rate_date` (`rate_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Categories
CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name_en` VARCHAR(100) NOT NULL,
    `name_ur` VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `categories` (`id`, `name_en`, `name_ur`) VALUES
(1, 'Ring (Angoothi)', 'انگوٹھی'),
(2, 'Bangles (Chooriyan / Kara)', 'چوڑیاں / کڑا'),
(3, 'Bridal Set (Haar / Mala)', 'برائیڈل سیٹ / ہار'),
(4, 'Earrings (Jhumkay / Tops)', 'جھمکے / ٹاپس'),
(5, 'Chain / Necklace', 'چین / نیکلس'),
(6, 'Bracelet', 'بریسلیٹ'),
(7, 'Nose Pin (Koka / Nath)', 'کوکا / نتھ'),
(8, 'Gold Bar / Coin (Passa)', 'سونے کا بسکٹ / پاسہ');

-- 5. Inventory / Products
CREATE TABLE IF NOT EXISTS `products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `tag_code` VARCHAR(50) NOT NULL UNIQUE,
    `category_id` INT NOT NULL,
    `name_en` VARCHAR(150) NOT NULL,
    `name_ur` VARCHAR(150) DEFAULT '',
    `karat` ENUM('24K', '22K', '21K', '18K', 'Silver') NOT NULL DEFAULT '21K',
    `gross_weight_g` DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
    `stone_weight_g` DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
    `net_weight_g` DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
    `kaat_ratti_per_tola` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    `mazdoori_type` ENUM('per_gram', 'per_tola', 'fixed') NOT NULL DEFAULT 'per_gram',
    `mazdoori_rate` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `stone_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `tray_location` VARCHAR(50) DEFAULT '',
    `status` ENUM('in_stock', 'sold', 'with_karigar', 'on_approval') NOT NULL DEFAULT 'in_stock',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Customers (Khata)
CREATE TABLE IF NOT EXISTS `customers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(30) NOT NULL,
    `cnic` VARCHAR(25) DEFAULT '',
    `address` VARCHAR(255) DEFAULT '',
    `balance_pkr` DECIMAL(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Positive = Receivable from customer',
    `balance_gold_g` DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Karigars (Artisans)
CREATE TABLE IF NOT EXISTS `karigars` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(30) DEFAULT '',
    `specialty` VARCHAR(100) DEFAULT '',
    `balance_gold_24k_g` DECIMAL(12,4) NOT NULL DEFAULT 0.0000 COMMENT 'Positive = Gold owed by Karigar to Shop',
    `balance_pkr` DECIMAL(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Positive = Cash payable to Karigar',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Karigar Transactions
CREATE TABLE IF NOT EXISTS `karigar_transactions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `karigar_id` INT NOT NULL,
    `tx_date` DATE NOT NULL,
    `tx_type` ENUM('issue_gold', 'receive_ornament', 'pay_cash', 'adjustment') NOT NULL,
    `gross_weight_g` DECIMAL(10,4) DEFAULT 0.0000,
    `purity_percent` DECIMAL(5,2) DEFAULT 100.00,
    `kaat_g` DECIMAL(10,4) DEFAULT 0.0000,
    `pure_gold_24k_g` DECIMAL(10,4) DEFAULT 0.0000,
    `cash_pkr` DECIMAL(12,2) DEFAULT 0.00,
    `description` VARCHAR(255) DEFAULT '',
    `created_by` INT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`karigar_id`) REFERENCES `karigars`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Sales Invoices (Bills / Parchi)
CREATE TABLE IF NOT EXISTS `invoices` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `invoice_no` VARCHAR(40) NOT NULL UNIQUE,
    `customer_id` INT DEFAULT NULL,
    `customer_name` VARCHAR(150) NOT NULL DEFAULT 'Walk-in Customer',
    `customer_phone` VARCHAR(30) DEFAULT '',
    `invoice_date` DATETIME NOT NULL,
    `subtotal_pkr` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `old_gold_deduction_pkr` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `discount_pkr` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `tax_pkr` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `net_total_pkr` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `paid_pkr` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `balance_pkr` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `payment_method` ENUM('cash', 'bank', 'jazzcash_easypaisa', 'card', 'mixed') DEFAULT 'cash',
    `notes` TEXT,
    `created_by` INT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Invoice Line Items
CREATE TABLE IF NOT EXISTS `invoice_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `invoice_id` INT NOT NULL,
    `product_id` INT DEFAULT NULL,
    `item_name` VARCHAR(150) NOT NULL,
    `karat` VARCHAR(15) NOT NULL,
    `rate_per_tola` DECIMAL(12,2) NOT NULL,
    `gross_weight_g` DECIMAL(10,4) NOT NULL,
    `stone_weight_g` DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
    `net_weight_g` DECIMAL(10,4) NOT NULL,
    `kaat_weight_g` DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
    `gold_amount_pkr` DECIMAL(14,2) NOT NULL,
    `mazdoori_pkr` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `stone_amount_pkr` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `line_total_pkr` DECIMAL(14,2) NOT NULL,
    FOREIGN KEY (`invoice_id`) REFERENCES `invoices`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Old Gold Exchange / Buyback (Purana Sona)
CREATE TABLE IF NOT EXISTS `old_gold_transactions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `tx_date` DATE NOT NULL,
    `customer_id` INT DEFAULT NULL,
    `customer_name` VARCHAR(150) NOT NULL,
    `customer_cnic` VARCHAR(25) NOT NULL,
    `customer_phone` VARCHAR(30) DEFAULT '',
    `gross_weight_g` DECIMAL(10,4) NOT NULL,
    `impurity_kaat_g` DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
    `net_weight_g` DECIMAL(10,4) NOT NULL,
    `karat_tested` VARCHAR(20) NOT NULL DEFAULT '21K',
    `rate_per_tola` DECIMAL(12,2) NOT NULL,
    `total_value_pkr` DECIMAL(14,2) NOT NULL,
    `tx_mode` ENUM('cash_buyback', 'invoice_exchange') NOT NULL DEFAULT 'cash_buyback',
    `invoice_id` INT DEFAULT NULL,
    `notes` VARCHAR(255) DEFAULT '',
    `created_by` INT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Custom Orders & Bridal Bookings (Biyana)
CREATE TABLE IF NOT EXISTS `custom_orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_no` VARCHAR(40) NOT NULL UNIQUE,
    `customer_id` INT DEFAULT NULL,
    `customer_name` VARCHAR(150) NOT NULL,
    `customer_phone` VARCHAR(30) NOT NULL,
    `order_date` DATE NOT NULL,
    `delivery_date` DATE NOT NULL,
    `item_description` TEXT NOT NULL,
    `karat` ENUM('24K', '22K', '21K', '18K', 'Silver') NOT NULL DEFAULT '21K',
    `target_weight_g` DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
    `rate_type` ENUM('locked', 'delivery_day') NOT NULL DEFAULT 'delivery_day',
    `locked_rate_tola` DECIMAL(12,2) DEFAULT 0.00,
    `estimated_total_pkr` DECIMAL(14,2) DEFAULT 0.00,
    `advance_cash_pkr` DECIMAL(14,2) DEFAULT 0.00,
    `advance_gold_g` DECIMAL(10,4) DEFAULT 0.0000,
    `karigar_id` INT DEFAULT NULL,
    `status` ENUM('pending', 'in_progress', 'ready', 'delivered', 'cancelled') NOT NULL DEFAULT 'pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Customer Khata Payments
CREATE TABLE IF NOT EXISTS `khata_transactions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `customer_id` INT NOT NULL,
    `tx_date` DATE NOT NULL,
    `tx_type` ENUM('debit_sale', 'credit_payment', 'gold_received', 'adjustment') NOT NULL,
    `amount_pkr` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `gold_g` DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
    `payment_method` VARCHAR(50) DEFAULT 'cash',
    `description` VARCHAR(255) DEFAULT '',
    `created_by` INT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Roznamcha (Daily Cash Book & Expenses)
CREATE TABLE IF NOT EXISTS `roznamcha` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `entry_date` DATE NOT NULL,
    `entry_type` ENUM('cash_in', 'expense', 'cash_out') NOT NULL,
    `category` VARCHAR(100) NOT NULL,
    `amount_pkr` DECIMAL(14,2) NOT NULL,
    `description` VARCHAR(255) DEFAULT '',
    `created_by` INT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Audit Logs
CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT DEFAULT NULL,
    `action` VARCHAR(100) NOT NULL,
    `details` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
