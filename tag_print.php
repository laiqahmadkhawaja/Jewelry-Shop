<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);
$pdo = get_db();
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$p = $stmt->fetch();
if (!$p) {
    die('Product not found.');
}
$settings = get_shop_settings();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Tag - <?= e($p['tag_code']) ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 12px; }
        .tag-box {
            width: 58mm;
            border: 1px dashed #333;
            padding: 6px 8px;
            font-size: 11px;
            line-height: 1.35;
        }
        .shop { font-weight: bold; font-size: 12px; border-bottom: 1px solid #ccc; margin-bottom: 4px; }
        .code { font-family: monospace; font-size: 13px; font-weight: bold; letter-spacing: 1px; }
        @media print {
            .no-print { display: none; }
            .tag-box { border: none; }
        }
    </style>
</head>
<body onload="window.print()">
<div class="no-print" style="margin-bottom: 10px;">
    <button onclick="window.print()">Print Tag</button>
</div>
<div class="tag-box">
    <div class="shop"><?= e($settings['shop_name_en'] ?? 'Pak Jewellers') ?> | <?= e($p['karat']) ?></div>
    <div class="code"><?= e($p['tag_code']) ?></div>
    <div><?= e($p['name_en']) ?></div>
    <div>Gross: <b><?= number_format((float)$p['gross_weight_g'], 3) ?>g</b> | Stone: <?= number_format((float)$p['stone_weight_g'], 3) ?>g</div>
    <div>Net: <b><?= number_format((float)$p['net_weight_g'], 3) ?>g</b> (<?= e(grams_to_tmr((float)$p['net_weight_g'])['formatted']) ?>)</div>
</div>
</body>
</html>
