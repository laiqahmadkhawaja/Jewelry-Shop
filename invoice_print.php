<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);
$format = $_GET['format'] ?? 'a4';
$pdo = get_db();

$stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ?");
$stmt->execute([$id]);
$inv = $stmt->fetch();
if (!$inv) {
    die('Invoice not found.');
}

$itemsStmt = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ?");
$itemsStmt->execute([$id]);
$items = $itemsStmt->fetchAll();

$settings = get_shop_settings();
$isThermal = ($format === 'thermal');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= e($inv['invoice_no']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Naskh+Arabic:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; margin: 0; padding: 15px; color: #111; }
        .ur { font-family: 'Noto Naskh Arabic', Tahoma, sans-serif; direction: rtl; }
        .a4-box { max-width: 800px; margin: auto; border: 1px solid #ccc; padding: 24px; }
        .thermal-box { width: 76mm; margin: auto; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #ddd; padding: 6px 8px; text-align: left; font-size: 13px; }
        .thermal-box th, .thermal-box td { border: none; border-bottom: 1px dashed #aaa; padding: 3px 2px; font-size: 11px; }
        .header-flex { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #b8860b; padding-bottom: 10px; }
        .text-end { text-align: right; }
        @media print { .no-print { display: none; } .a4-box { border: none; } }
    </style>
</head>
<body>
<div class="no-print" style="text-align:center; margin-bottom:15px;">
    <button onclick="window.print()" style="padding:8px 18px; cursor:pointer;">Print / پرنٹ کریں</button>
    <a href="?id=<?= $id ?>&format=<?= $isThermal ? 'a4' : 'thermal' ?>" style="margin-left:10px;">
        Switch to <?= $isThermal ? 'A4 Invoice' : '80mm Thermal' ?>
    </a>
</div>

<?php if ($isThermal): ?>
<div class="thermal-box">
    <div style="text-align:center; border-bottom:1px dashed #000; padding-bottom:6px;">
        <div style="font-weight:bold; font-size:15px;"><?= e($settings['shop_name_en']) ?></div>
        <div class="ur" style="font-weight:bold; font-size:14px;"><?= e($settings['shop_name_ur']) ?></div>
        <div><?= e($settings['phone']) ?></div>
    </div>
    <div style="margin:6px 0;">
        <div><b>Bill:</b> <?= e($inv['invoice_no']) ?></div>
        <div><b>Date:</b> <?= e($inv['invoice_date']) ?></div>
        <div><b>Customer:</b> <?= e($inv['customer_name']) ?></div>
    </div>
    <table>
        <thead>
            <tr><th>Item</th><th class="text-end">Wt(g)</th><th class="text-end">Total</th></tr>
        </thead>
        <tbody>
        <?php foreach ($items as $it): ?>
            <tr>
                <td><?= e($it['item_name']) ?> (<?= e($it['karat']) ?>)</td>
                <td class="text-end"><?= number_format((float)$it['net_weight_g'], 3) ?></td>
                <td class="text-end"><?= number_format((float)$it['line_total_pkr'], 0) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <div style="margin-top:8px; border-top:1px dashed #000; padding-top:6px;">
        <div>Subtotal: <span style="float:right;"><?= format_pkr((float)$inv['subtotal_pkr']) ?></span></div>
        <?php if ($inv['old_gold_deduction_pkr'] > 0): ?>
            <div>Old Gold: <span style="float:right;">-<?= format_pkr((float)$inv['old_gold_deduction_pkr']) ?></span></div>
        <?php endif; ?>
        <?php if ($inv['discount_pkr'] > 0): ?>
            <div>Discount: <span style="float:right;">-<?= format_pkr((float)$inv['discount_pkr']) ?></span></div>
        <?php endif; ?>
        <div style="font-weight:bold; font-size:13px;">Net Total: <span style="float:right;"><?= format_pkr((float)$inv['net_total_pkr']) ?></span></div>
        <div>Paid: <span style="float:right;"><?= format_pkr((float)$inv['paid_pkr']) ?></span></div>
        <div>Balance: <span style="float:right;"><?= format_pkr((float)$inv['balance_pkr']) ?></span></div>
    </div>
    <div class="ur" style="text-align:center; margin-top:10px; font-size:10px;">
        <?= e($settings['invoice_terms_ur']) ?>
    </div>
</div>
<?php else: ?>
<div class="a4-box">
    <div class="header-flex">
        <div>
            <h2 style="margin:0; color:#8b6508;"><?= e($settings['shop_name_en']) ?></h2>
            <div style="font-size:12px;"><?= e($settings['address_en']) ?> | <?= e($settings['phone']) ?></div>
        </div>
        <div class="ur" style="text-align:right;">
            <h2 style="margin:0; color:#8b6508;"><?= e($settings['shop_name_ur']) ?></h2>
            <div style="font-size:13px;"><?= e($settings['address_ur']) ?></div>
        </div>
    </div>

    <div style="display:flex; justify-content:space-between; margin-top:14px; font-size:13px;">
        <div>
            <div><strong>Invoice No / <span class="ur">بل نمبر</span>:</strong> <?= e($inv['invoice_no']) ?></div>
            <div><strong>Customer / <span class="ur">گاہک</span>:</strong> <?= e($inv['customer_name']) ?> <?= $inv['customer_phone'] ? '(' . e($inv['customer_phone']) . ')' : '' ?></div>
        </div>
        <div class="text-end">
            <div><strong>Date / <span class="ur">تاریخ</span>:</strong> <?= e($inv['invoice_date']) ?></div>
            <div><strong>Payment / <span class="ur">ادائیگی</span>:</strong> <?= e(strtoupper($inv['payment_method'])) ?></div>
        </div>
    </div>

    <table>
        <thead style="background:#f8f4e8;">
            <tr>
                <th>Item / <span class="ur">زیور</span></th>
                <th>Karat</th>
                <th class="text-end">Net Wt (g)</th>
                <th class="text-end">Kaat (g)</th>
                <th class="text-end">Rate/Tola</th>
                <th class="text-end">Mazdoori</th>
                <th class="text-end">Stones</th>
                <th class="text-end">Total (PKR)</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($items as $it): ?>
            <tr>
                <td><?= e($it['item_name']) ?></td>
                <td><?= e($it['karat']) ?></td>
                <td class="text-end"><?= number_format((float)$it['net_weight_g'], 3) ?></td>
                <td class="text-end"><?= number_format((float)$it['kaat_weight_g'], 3) ?></td>
                <td class="text-end"><?= number_format((float)$it['rate_per_tola'], 0) ?></td>
                <td class="text-end"><?= number_format((float)$it['mazdoori_pkr'], 0) ?></td>
                <td class="text-end"><?= number_format((float)$it['stone_amount_pkr'], 0) ?></td>
                <td class="text-end"><strong><?= number_format((float)$it['line_total_pkr'], 0) ?></strong></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div style="display:flex; justify-content:flex-end; margin-top:15px;">
        <table style="width:320px;">
            <tr><th>Subtotal / <span class="ur">ذیلی کل</span></th><td class="text-end"><?= format_pkr((float)$inv['subtotal_pkr']) ?></td></tr>
            <?php if ($inv['old_gold_deduction_pkr'] > 0): ?>
                <tr><th>Old Gold / <span class="ur">پرانا سونا</span></th><td class="text-end">-<?= format_pkr((float)$inv['old_gold_deduction_pkr']) ?></td></tr>
            <?php endif; ?>
            <?php if ($inv['discount_pkr'] > 0): ?>
                <tr><th>Discount / <span class="ur">رعایت</span></th><td class="text-end">-<?= format_pkr((float)$inv['discount_pkr']) ?></td></tr>
            <?php endif; ?>
            <tr><th style="background:#f6e7c1;">Net Total / <span class="ur">کل رقم</span></th><td class="text-end" style="background:#f6e7c1;"><strong><?= format_pkr((float)$inv['net_total_pkr']) ?></strong></td></tr>
            <tr><th>Paid / <span class="ur">وصول شدہ</span></th><td class="text-end"><?= format_pkr((float)$inv['paid_pkr']) ?></td></tr>
            <tr><th>Balance / <span class="ur">بقایا</span></th><td class="text-end"><?= format_pkr((float)$inv['balance_pkr']) ?></td></tr>
        </table>
    </div>

    <div style="margin-top:24px; border-top:1px solid #ddd; padding-top:10px; font-size:12px;">
        <div><?= e($settings['invoice_terms_en']) ?></div>
        <div class="ur" style="margin-top:4px;"><?= e($settings['invoice_terms_ur']) ?></div>
    </div>
</div>
<?php endif; ?>
</body>
</html>
