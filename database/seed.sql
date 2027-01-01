-- Dummy Data for Pakistani Jewellers Shop Management System
USE `pak_jewellers`;

-- 1. Daily Sarafa Rates (Yesterday & Today)
INSERT IGNORE INTO `daily_rates` (`rate_date`, `rate_24k_tola`, `rate_22k_tola`, `rate_21k_tola`, `rate_18k_tola`, `rate_silver_tola`, `updated_by`) VALUES
(DATE_SUB(CURDATE(), INTERVAL 1 DAY), 283500.00, 259875.00, 248063.00, 212625.00, 3250.00, 1),
(CURDATE(), 285000.00, 261250.00, 249375.00, 213750.00, 3300.00, 1);

-- 2. Inventory / Products
INSERT IGNORE INTO `products` (`tag_code`, `category_id`, `name_en`, `name_ur`, `karat`, `gross_weight_g`, `stone_weight_g`, `net_weight_g`, `kaat_ratti_per_tola`, `mazdoori_type`, `mazdoori_rate`, `stone_price`, `tray_location`, `status`) VALUES
('JWL-1001', 3, 'Royal Kundan Bridal Haar Set', 'شاہی کندن برائیڈل ہار سیٹ', '21K', 64.5000, 6.1800, 58.3200, 3.00, 'per_gram', 1800.00, 25000.00, 'Tray A-1', 'in_stock'),
('JWL-1002', 2, 'Chooriyan Set (6 Bangles)', 'سونے کی چوڑیاں (6 عدد)', '21K', 46.6560, 0.0000, 46.6560, 2.00, 'per_tola', 12000.00, 0.00, 'Tray B-2', 'in_stock'),
('JWL-1003', 1, 'Gents Classic Signet Ring', 'مردانہ کلاسک انگوٹھی', '21K', 8.7480, 0.0000, 8.7480, 1.50, 'per_gram', 1200.00, 0.00, 'Tray C-1', 'in_stock'),
('JWL-1004', 4, 'Traditional Gold Jhumkay', 'روایتی سونے کے جھمکے', '21K', 14.5800, 1.1600, 13.4200, 2.50, 'per_gram', 1500.00, 3500.00, 'Tray A-3', 'in_stock'),
('JWL-1005', 5, 'Italian Box Chain 20-Inch', 'اٹالین باکس چین 20 انچ', '22K', 17.4960, 0.0000, 17.4960, 1.50, 'per_gram', 1600.00, 0.00, 'Tray D-1', 'in_stock'),
('JWL-1006', 6, 'Ladies Zircon Bracelet', 'لیڈیز زرکون بریسلیٹ', '18K', 12.2000, 1.4000, 10.8000, 2.00, 'fixed', 15000.00, 8500.00, 'Tray C-4', 'in_stock'),
('JWL-1007', 7, 'Bridal Nath & Tikka', 'برائیڈل نتھ اور ٹیکہ', '21K', 9.8000, 0.9000, 8.9000, 2.00, 'per_gram', 1400.00, 2500.00, 'Tray A-2', 'in_stock'),
('JWL-1008', 8, 'Ary 1 Tola 24K Gold Biscuit', '1 تولہ خالص سونے کا بسکٹ', '24K', 11.6640, 0.0000, 11.6640, 0.00, 'fixed', 2500.00, 0.00, 'Safe-1', 'in_stock'),
('JWL-1009', 1, 'Solitaire Engagement Ring', 'منگنی کی انگوٹھی', '18K', 5.2000, 0.4500, 4.7500, 1.50, 'fixed', 9000.00, 18000.00, 'Tray C-2', 'sold'),
('JWL-1010', 2, 'Heavy Kangan Pair (Kara)', 'بھاری کنگن جوڑا (کڑا)', '22K', 35.5000, 0.5000, 35.0000, 2.00, 'per_tola', 14000.00, 2000.00, 'Tray B-1', 'in_stock');

-- 3. Customers (Khata)
INSERT IGNORE INTO `customers` (`id`, `name`, `phone`, `cnic`, `address`, `balance_pkr`, `balance_gold_g`) VALUES
(1, 'Chaudhary Tariq Mehmood', '0300-4455667', '35202-1122334-1', 'Model Town, Lahore', 45000.00, 0.0000),
(2, 'Mrs. Sadia Kamran', '0321-7788990', '35201-5566778-2', 'DHA Phase 5, Lahore', 120000.00, 0.0000),
(3, 'Haji Muhammad Akram', '0333-9900112', '35202-8899001-3', 'Gulberg III, Lahore', 0.00, 0.0000),
(4, 'Zainab Bibi', '0345-2233445', '35202-3344556-4', 'Johar Town, Lahore', 15500.00, 0.0000),
(5, 'Malik Bilal Awan', '0312-6677889', '35201-9988776-5', 'Bahria Town, Lahore', 0.00, 0.0000);

-- 4. Karigars (Artisans)
INSERT IGNORE INTO `karigars` (`id`, `name`, `phone`, `specialty`, `balance_gold_24k_g`, `balance_pkr`) VALUES
(1, 'Ustad Muhammad Aslam', '0301-5544332', 'Bridal Sets & Kundan', 35.4200, 18500.00),
(2, 'Haji Bashir Ahmed', '0322-6655443', 'Bangles & Kangan', 18.2500, 9000.00),
(3, 'Tariq Goldsmith', '0334-7766554', 'Rings & Chains', 10.5000, 4500.00),
(4, 'Imran Minakari', '0346-8877665', 'Jhumkay & Polishing', 6.1000, 2200.00);

INSERT IGNORE INTO `karigar_transactions` (`karigar_id`, `tx_date`, `tx_type`, `gross_weight_g`, `purity_percent`, `kaat_g`, `pure_gold_24k_g`, `cash_pkr`, `description`, `created_by`) VALUES
(1, CURDATE(), 'issue_gold', 35.4200, 100.00, 0.0000, 35.4200, 0.00, 'Issued 24K Passa for Bridal Haar Order', 1),
(2, CURDATE(), 'issue_gold', 20.0000, 91.60, 0.0000, 18.3200, 0.00, 'Issued 22K gold for Kangan pair', 1);

-- 5. Sample Invoices
INSERT IGNORE INTO `invoices` (`id`, `invoice_no`, `customer_id`, `customer_name`, `customer_phone`, `invoice_date`, `subtotal_pkr`, `old_gold_deduction_pkr`, `discount_pkr`, `tax_pkr`, `net_total_pkr`, `paid_pkr`, `balance_pkr`, `payment_method`, `created_by`) VALUES
(1, 'INV-20270101-101', 1, 'Chaudhary Tariq Mehmood', '0300-4455667', NOW(), 245000.00, 0.00, 5000.00, 0.00, 240000.00, 195000.00, 45000.00, 'bank', 1),
(2, 'INV-20270101-102', 2, 'Mrs. Sadia Kamran', '0321-7788990', NOW(), 420000.00, 80000.00, 0.00, 0.00, 340000.00, 220000.00, 120000.00, 'mixed', 1);

INSERT IGNORE INTO `invoice_items` (`invoice_id`, `product_id`, `item_name`, `karat`, `rate_per_tola`, `gross_weight_g`, `stone_weight_g`, `net_weight_g`, `kaat_weight_g`, `gold_amount_pkr`, `mazdoori_pkr`, `stone_amount_pkr`, `line_total_pkr`) VALUES
(1, 9, 'Solitaire Engagement Ring', '18K', 213750.00, 5.2000, 0.4500, 4.7500, 0.0740, 88400.00, 9000.00, 18000.00, 115400.00),
(1, NULL, '21K Gold Chain (Custom)', '21K', 249375.00, 5.8320, 0.0000, 5.8320, 0.0900, 126600.00, 3000.00, 0.00, 129600.00),
(2, NULL, '21K Bridal Kara Pair', '21K', 249375.00, 18.0000, 0.0000, 18.0000, 0.3000, 391200.00, 28800.00, 0.00, 420000.00);

-- 6. Old Gold Exchange / Buyback
INSERT IGNORE INTO `old_gold_transactions` (`tx_date`, `customer_name`, `customer_cnic`, `customer_phone`, `gross_weight_g`, `impurity_kaat_g`, `net_weight_g`, `karat_tested`, `rate_per_tola`, `total_value_pkr`, `tx_mode`, `notes`, `created_by`) VALUES
(CURDATE(), 'Mrs. Sadia Kamran', '35201-5566778-2', '0321-7788990', 4.1000, 0.3500, 3.7500, '21K', 249375.00, 80000.00, 'invoice_exchange', 'Exchanged against INV-20270101-102', 1),
(CURDATE(), 'Nadeem Qureshi', '35202-4433221-9', '0302-1122998', 12.0000, 0.5000, 11.5000, '21K', 249375.00, 245869.00, 'cash_buyback', 'Old bangles cash buyback', 1);

-- 7. Custom Orders (Biyana)
INSERT IGNORE INTO `custom_orders` (`order_no`, `customer_name`, `customer_phone`, `order_date`, `delivery_date`, `item_description`, `karat`, `target_weight_g`, `rate_type`, `locked_rate_tola`, `advance_cash_pkr`, `advance_gold_g`, `status`) VALUES
('ORD-20270101-201', 'Mrs. Ayesha Salman', '0300-8877112', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 15 DAY), 'Complete Bridal Choker Set with Emerald Drops', '21K', 58.3200, 'locked', 249375.00, 300000.00, 0.0000, 'in_progress'),
('ORD-20270101-202', 'Faisal Mahmood', '0321-4455119', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'Pair of 22K Plain Gold Bangles', '22K', 23.3280, 'delivery_day', 261250.00, 100000.00, 5.0000, 'pending'),
('ORD-20270101-203', 'Hina Farooq', '0331-9988221', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 3 DAY), '18K Diamond Tops & Ring', '18K', 9.5000, 'locked', 213750.00, 80000.00, 0.0000, 'ready');

-- 8. Roznamcha (Today's Cash Book)
INSERT IGNORE INTO `roznamcha` (`entry_date`, `entry_type`, `category`, `amount_pkr`, `description`, `created_by`) VALUES
(CURDATE(), 'cash_in', 'Opening Cash', 500000.00, 'Opening cash in drawer', 1),
(CURDATE(), 'cash_in', 'Sale Invoice', 195000.00, 'Invoice INV-20270101-101 (Chaudhary Tariq)', 1),
(CURDATE(), 'cash_in', 'Order Biyana', 300000.00, 'Order ORD-20270101-201 (Mrs. Ayesha Salman)', 1),
(CURDATE(), 'cash_out', 'Old Gold Buyback', 245869.00, 'Old Gold from Nadeem Qureshi', 1),
(CURDATE(), 'expense', 'Shop Tea & Refreshment', 1250.00, 'Chai & samosa for customers', 1),
(CURDATE(), 'expense', 'Security Guard', 15000.00, 'Monthly guard advance', 1);
