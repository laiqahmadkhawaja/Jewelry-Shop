<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = __('settings');
require_once __DIR__ . '/includes/header.php';

$pdo = get_db();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $stmt = $pdo->prepare("
        UPDATE shop_settings SET
            shop_name_en = ?, shop_name_ur = ?, phone = ?, address_en = ?, address_ur = ?,
            ntn = ?, invoice_terms_en = ?, invoice_terms_ur = ?
        WHERE id = 1
    ");
    $stmt->execute([
        trim($_POST['shop_name_en']),
        trim($_POST['shop_name_ur']),
        trim($_POST['phone']),
        trim($_POST['address_en']),
        trim($_POST['address_ur']),
        trim($_POST['ntn']),
        trim($_POST['invoice_terms_en']),
        trim($_POST['invoice_terms_ur']),
    ]);
    $msg = __('success_saved');
    $settings = $pdo->query('SELECT * FROM shop_settings WHERE id = 1')->fetch();
}
?>

<?php if ($msg): ?>
    <div class="alert alert-success py-2"><?= e($msg) ?></div>
<?php endif; ?>

<div class="card card-gold">
    <div class="card-header bg-white fw-bold"><?= e(__('settings')) ?></div>
    <div class="card-body">
        <form method="post" class="row g-3">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="col-md-6">
                <label class="form-label">Shop Name (English)</label>
                <input type="text" name="shop_name_en" class="form-control" value="<?= e($settings['shop_name_en'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">دکان کا نام (اردو)</label>
                <input type="text" name="shop_name_ur" class="form-control" dir="rtl" value="<?= e($settings['shop_name_ur'] ?? '') ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label"><?= e(__('phone')) ?></label>
                <input type="text" name="phone" class="form-control" value="<?= e($settings['phone'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Address (English)</label>
                <input type="text" name="address_en" class="form-control" value="<?= e($settings['address_en'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">پتہ (اردو)</label>
                <input type="text" name="address_ur" class="form-control" dir="rtl" value="<?= e($settings['address_ur'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">NTN / STRN</label>
                <input type="text" name="ntn" class="form-control" value="<?= e($settings['ntn'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Invoice Terms (English)</label>
                <textarea name="invoice_terms_en" class="form-control" rows="2"><?= e($settings['invoice_terms_en'] ?? '') ?></textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label">بل کی شرائط (اردو)</label>
                <textarea name="invoice_terms_ur" class="form-control" dir="rtl" rows="2"><?= e($settings['invoice_terms_ur'] ?? '') ?></textarea>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-gold fw-bold px-4"><?= e(__('save')) ?></button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
