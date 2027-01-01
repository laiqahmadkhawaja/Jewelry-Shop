<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = __('old_gold_title');
require_once __DIR__ . '/includes/header.php';

$pdo = get_db();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $txDate = $_POST['tx_date'] ?? date('Y-m-d');
    $custName = trim($_POST['customer_name'] ?? '');
    $cnic = trim($_POST['customer_cnic'] ?? '');
    $phone = trim($_POST['customer_phone'] ?? '');
    $gross = (float) ($_POST['gross_weight_g'] ?? 0);
    $kaat = (float) ($_POST['impurity_kaat_g'] ?? 0);
    $net = max(0, round($gross - $kaat, 4));
    $karat = $_POST['karat_tested'] ?? '21K';
    $rateTola = (float) ($_POST['rate_per_tola'] ?? 0);
    $totalVal = round(($net / TOLA_GRAMS) * $rateTola, 2);
    $mode = $_POST['tx_mode'] ?? 'cash_buyback';
    $notes = trim($_POST['notes'] ?? '');

    $stmt = $pdo->prepare("
        INSERT INTO old_gold_transactions (tx_date, customer_name, customer_cnic, customer_phone, gross_weight_g, impurity_kaat_g, net_weight_g, karat_tested, rate_per_tola, total_value_pkr, tx_mode, notes, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$txDate, $custName, $cnic, $phone, $gross, $kaat, $net, $karat, $rateTola, $totalVal, $mode, $notes, $user['id']]);

    if ($mode === 'cash_buyback' && $totalVal > 0) {
        $pdo->prepare("INSERT INTO roznamcha (entry_date, entry_type, category, amount_pkr, description, created_by) VALUES (?, 'cash_out', 'Old Gold Buyback', ?, ?, ?)")
            ->execute([$txDate, $totalVal, "Old Gold from $custName (CNIC: $cnic)", $user['id']]);
    }
    log_audit('old_gold', "Customer: $custName, Net: {$net}g, Val: $totalVal");
    $msg = __('success_saved');
}

$rows = $pdo->query("SELECT * FROM old_gold_transactions ORDER BY id DESC LIMIT 50")->fetchAll();
?>

<?php if ($msg): ?>
    <div class="alert alert-success py-2"><?= e($msg) ?></div>
<?php endif; ?>

<div class="card card-gold mb-4">
    <div class="card-header bg-white fw-bold"><?= e(__('old_gold_title')) ?></div>
    <div class="card-body">
        <div class="alert alert-warning py-2 small mb-3"><?= e(__('cnic_required_note')) ?></div>
        <form method="post" class="row g-3">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="col-md-2">
                <label class="form-label"><?= e(__('date')) ?></label>
                <input type="date" name="tx_date" class="form-control" value="<?= e(date('Y-m-d')) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label"><?= e(__('customer')) ?></label>
                <input type="text" name="customer_name" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label"><?= e(__('cnic')) ?></label>
                <input type="text" name="customer_cnic" class="form-control" placeholder="35202-1234567-1" required>
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= e(__('phone')) ?></label>
                <input type="text" name="customer_phone" class="form-control">
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= e(__('tx_mode')) ?></label>
                <select name="tx_mode" class="form-select">
                    <option value="cash_buyback"><?= e(__('cash_buyback')) ?></option>
                    <option value="invoice_exchange"><?= e(__('invoice_exchange')) ?></option>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label"><?= e(__('gross_weight')) ?></label>
                <input type="number" step="0.0001" id="og_gross" name="gross_weight_g" class="form-control" required oninput="calcOldGold()">
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= e(__('impurity_kaat')) ?></label>
                <input type="number" step="0.0001" id="og_kaat" name="impurity_kaat_g" class="form-control" value="0" oninput="calcOldGold()">
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= e(__('karat_tested')) ?></label>
                <select name="karat_tested" id="og_karat" class="form-select" onchange="setOgRate()">
                    <option value="21K">21K</option>
                    <option value="22K">22K</option>
                    <option value="24K">24K</option>
                    <option value="18K">18K</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= e(__('rate_per_tola')) ?></label>
                <input type="number" step="0.01" id="og_rate" name="rate_per_tola" class="form-control" value="<?= e((string)$rates['rate_21k_tola']) ?>" required oninput="calcOldGold()">
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= e(__('total')) ?></label>
                <input type="text" id="og_total_disp" class="form-control bg-light fw-bold" readonly>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-gold w-100 fw-bold"><?= e(__('save')) ?></button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th><?= e(__('date')) ?></th>
                    <th><?= e(__('customer')) ?></th>
                    <th><?= e(__('cnic')) ?></th>
                    <th><?= e(__('karat_tested')) ?></th>
                    <th><?= e(__('net_weight')) ?></th>
                    <th><?= e(__('total')) ?></th>
                    <th><?= e(__('tx_mode')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['tx_date']) ?></td>
                    <td><?= e($r['customer_name']) ?></td>
                    <td><code><?= e($r['customer_cnic']) ?></code></td>
                    <td><?= e($r['karat_tested']) ?></td>
                    <td><?= number_format((float)$r['net_weight_g'], 3) ?> g</td>
                    <td class="fw-bold"><?= format_pkr((float)$r['total_value_pkr']) ?></td>
                    <td><span class="badge bg-secondary"><?= e(__($r['tx_mode'])) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
const OG_RATES = {
    '24K': <?= (float)$rates['rate_24k_tola'] ?>,
    '22K': <?= (float)$rates['rate_22k_tola'] ?>,
    '21K': <?= (float)$rates['rate_21k_tola'] ?>,
    '18K': <?= (float)$rates['rate_18k_tola'] ?>
};
function setOgRate() {
    const k = document.getElementById('og_karat').value;
    document.getElementById('og_rate').value = OG_RATES[k] || 0;
    calcOldGold();
}
function calcOldGold() {
    const g = parseFloat(document.getElementById('og_gross').value) || 0;
    const k = parseFloat(document.getElementById('og_kaat').value) || 0;
    const r = parseFloat(document.getElementById('og_rate').value) || 0;
    const net = Math.max(0, g - k);
    const val = Math.round((net / TOLA_GRAMS) * r);
    document.getElementById('og_total_disp').value = 'Rs. ' + val.toLocaleString();
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
