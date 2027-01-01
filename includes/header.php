<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_login();

$lang = current_lang();
$dir = is_rtl() ? 'rtl' : 'ltr';
$settings = get_shop_settings();
$rates = get_latest_rates();
$currentPage = basename($_SERVER['PHP_SELF']);
$shopName = $lang === 'ur' ? ($settings['shop_name_ur'] ?? 'المدینہ جیولرز') : ($settings['shop_name_en'] ?? 'Al-Madina Jewellers');
$user = current_user();

$navItems = [
    ['file' => 'index.php',     'icon' => 'bi-speedometer2',   'label' => __('dashboard')],
    ['file' => 'rates.php',     'icon' => 'bi-graph-up-arrow', 'label' => __('daily_rates')],
    ['file' => 'inventory.php', 'icon' => 'bi-gem',            'label' => __('inventory')],
    ['file' => 'pos.php',       'icon' => 'bi-receipt',        'label' => __('pos_billing')],
    ['file' => 'old_gold.php',  'icon' => 'bi-arrow-repeat',   'label' => __('old_gold')],
    ['file' => 'orders.php',    'icon' => 'bi-bag-heart',      'label' => __('custom_orders')],
    ['file' => 'karigars.php',  'icon' => 'bi-hammer',         'label' => __('karigars')],
    ['file' => 'khata.php',     'icon' => 'bi-journal-text',   'label' => __('khata')],
    ['file' => 'roznamcha.php', 'icon' => 'bi-cash-stack',     'label' => __('roznamcha')],
    ['file' => 'settings.php',  'icon' => 'bi-gear',           'label' => __('settings')],
];
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e($dir) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? __('app_name')) ?> - <?= e($shopName) ?></title>
    <?php if (is_rtl()): ?>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Noto+Naskh+Arabic:wght@400;600;700&display=swap" rel="stylesheet">
    <?php else: ?>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="d-flex">
    <!-- Sidebar -->
    <aside class="sidebar no-print" id="appSidebar">
        <div class="brand d-flex justify-content-between align-items-center">
            <div>
                <div class="brand-title"><i class="bi bi-gem me-1"></i> <?= e($shopName) ?></div>
                <small class="text-secondary"><?= e($user['full_name']) ?></small>
            </div>
            <button class="btn btn-sm btn-outline-light d-lg-none" onclick="document.getElementById('appSidebar').classList.remove('show-mobile')">&times;</button>
        </div>
        <nav class="nav flex-column py-2">
            <?php foreach ($navItems as $item): ?>
                <a class="nav-link <?= $currentPage === $item['file'] ? 'active' : '' ?>" href="<?= e($item['file']) ?>">
                    <i class="bi <?= e($item['icon']) ?>"></i>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
            <hr class="border-secondary mx-3 my-2">
            <a class="nav-link text-danger" href="logout.php">
                <i class="bi bi-box-arrow-right"></i>
                <span><?= e(__('logout')) ?></span>
            </a>
        </nav>
    </aside>

    <!-- Main Content -->
    <div class="flex-grow-1 min-vh-100 d-flex flex-column">
        <header class="topbar d-flex flex-wrap justify-content-between align-items-center gap-2 no-print">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" onclick="document.getElementById('appSidebar').classList.toggle('show-mobile')">
                    <i class="bi bi-list"></i>
                </button>
                <h5 class="mb-0 fw-bold"><?= e($pageTitle ?? __('dashboard')) ?></h5>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="rate-pill">24K: <?= format_pkr((float)$rates['rate_24k_tola']) ?></span>
                <span class="rate-pill">21K: <?= format_pkr((float)$rates['rate_21k_tola']) ?></span>
                <?php if ($lang === 'en'): ?>
                    <a href="?lang=ur" class="btn btn-sm btn-outline-dark fw-bold"><?= e(__('switch_to_urdu')) ?></a>
                <?php else: ?>
                    <a href="?lang=en" class="btn btn-sm btn-outline-dark fw-bold"><?= e(__('switch_to_en')) ?></a>
                <?php endif; ?>
            </div>
        </header>
        <main class="p-3 p-md-4 flex-grow-1">
