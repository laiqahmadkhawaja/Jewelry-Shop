<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = __('roznamcha');
require_once __DIR__ . '/includes/header.php';

$pdo = get_db();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $entryDate = $_POST['entry_date'] ?? date('Y-m-d');
    $type = $_POST['entry_type'] ?? 'expense';
    $cat = trim($_POST['category'] ?? 'General');
    $amt = (float) ($_POST['amount_pkr'] ?? 0);
    $desc = trim($_POST['description'] ?? '');

    $pdo->prepare("INSERT INTO roznamcha (entry_date, entry_type, category, amount_pkr, description, created_by) VALUES (?, ?, ?, ?, ?, ?)")
        ->execute([$entryDate, $type, $cat, $amt, $desc, $user['id']]);
    $msg = __('success_saved');
}

$filterDate = $_GET['date'] ?? date('Y-m-d');
$stmt = $pdo->prepare("SELECT * FROM roznamcha WHERE entry_date = ? ORDER BY id DESC");
$stmt->execute([$filterDate]);
$entries = $stmt->fetchAll();

$totalIn = 0;
$totalOut = 0;
foreach ($entries as $e) {
    if ($e['entry_type'] === 'cash_in') $totalIn += (float)$e['amount_pkr'];
    else $totalOut += (float)$e['amount_pkr'];
}
?>

<?php if ($msg): ?>
    <div class="alert alert-success py-2"><?= e($msg) ?></div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card card-gold"><div class="card-body">
            <div class="text-muted small"><?= e(__('cash_in')) ?></div>
            <div class="fs-4 fw-bold text-success"><?= format_pkr($totalIn) ?></div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card card-gold"><div class="card-body">
            <div class="text-muted small"><?= e(__('expense')) ?> / <?= e(__('cash_out')) ?></div>
            <div class="fs-4 fw-bold text-danger"><?= format_pkr($totalOut) ?></div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card card-gold"><div class="card-body">
            <div class="text-muted small"><?= e(__('today_cash_net')) ?></div>
            <div class="fs-4 fw-bold"><?= format_pkr($totalIn - $totalOut) ?></div>
        </div></div>
    </div>
</div>

<div class="card card-gold mb-4">
    <div class="card-header bg-white fw-bold"><?= e(__('add_new')) ?> - <?= e(__('roznamcha')) ?></div>
    <div class="card-body">
        <form method="post" class="row g-2">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="col-md-2">
                <label class="form-label"><?= e(__('date')) ?></label>
                <input type="date" name="entry_date" class="form-control" value="<?= e($filterDate) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= e(__('tx_mode')) ?></label>
                <select name="entry_type" class="form-select">
                    <option value="expense"><?= e(__('expense')) ?></option>
                    <option value="cash_in"><?= e(__('cash_in')) ?></option>
                    <option value="cash_out"><?= e(__('cash_out')) ?></option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= e(__('category')) ?></label>
                <input type="text" name="category" class="form-control" placeholder="Tea / Rent / Salary" required>
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= e(__('total')) ?> (PKR)</label>
                <input type="number" step="0.01" name="amount_pkr" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label"><?= e(__('notes')) ?></label>
                <input type="text" name="description" class="form-control">
            </div>
            <div class="col-md-1 d-flex align-items-end">
                <button type="submit" class="btn btn-gold w-100 fw-bold">+</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-bold"><?= e(__('roznamcha')) ?> (<?= e($filterDate) ?>)</span>
        <form method="get" class="d-flex gap-2">
            <input type="date" name="date" class="form-control form-control-sm" value="<?= e($filterDate) ?>" onchange="this.form.submit()">
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th><?= e(__('tx_mode')) ?></th>
                    <th><?= e(__('category')) ?></th>
                    <th><?= e(__('notes')) ?></th>
                    <th>PKR</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($entries as $e): ?>
                <tr>
                    <td><span class="badge bg-<?= $e['entry_type'] === 'cash_in' ? 'success' : 'danger' ?>"><?= e(__($e['entry_type'])) ?></span></td>
                    <td><?= e($e['category']) ?></td>
                    <td><?= e($e['description']) ?></td>
                    <td class="fw-bold"><?= format_pkr((float)$e['amount_pkr']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
