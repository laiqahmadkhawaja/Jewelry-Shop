<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = __('karigars');
require_once __DIR__ . '/includes/header.php';

$pdo = get_db();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add_karigar') {
        $stmt = $pdo->prepare("INSERT INTO karigars (name, phone, specialty) VALUES (?, ?, ?)");
        $stmt->execute([trim($_POST['name']), trim($_POST['phone'] ?? ''), trim($_POST['specialty'] ?? '')]);
        $msg = __('success_saved');
    } elseif ($action === 'karigar_tx') {
        $kid = (int) $_POST['karigar_id'];
        $txDate = $_POST['tx_date'] ?? date('Y-m-d');
        $txType = $_POST['tx_type'];
        $gross = (float) ($_POST['gross_weight_g'] ?? 0);
        $purity = (float) ($_POST['purity_percent'] ?? 100);
        $kaat = (float) ($_POST['kaat_g'] ?? 0);
        $pure24k = round(($gross * ($purity / 100)) + $kaat, 4);
        $cash = (float) ($_POST['cash_pkr'] ?? 0);
        $desc = trim($_POST['description'] ?? '');

        $pdo->beginTransaction();
        try {
            $pdo->prepare("
                INSERT INTO karigar_transactions (karigar_id, tx_date, tx_type, gross_weight_g, purity_percent, kaat_g, pure_gold_24k_g, cash_pkr, description, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ")->execute([$kid, $txDate, $txType, $gross, $purity, $kaat, $pure24k, $cash, $desc, $user['id']]);

            if ($txType === 'issue_gold') {
                $pdo->prepare("UPDATE karigars SET balance_gold_24k_g = balance_gold_24k_g + ? WHERE id = ?")->execute([$pure24k, $kid]);
            } elseif ($txType === 'receive_ornament') {
                $pdo->prepare("UPDATE karigars SET balance_gold_24k_g = balance_gold_24k_g - ?, balance_pkr = balance_pkr + ? WHERE id = ?")->execute([$pure24k, $cash, $kid]);
            } elseif ($txType === 'pay_cash') {
                $pdo->prepare("UPDATE karigars SET balance_pkr = balance_pkr - ? WHERE id = ?")->execute([$cash, $kid]);
                if ($cash > 0) {
                    $pdo->prepare("INSERT INTO roznamcha (entry_date, entry_type, category, amount_pkr, description, created_by) VALUES (?, 'cash_out', 'Karigar Mazdoori', ?, ?, ?)")
                        ->execute([$txDate, $cash, "Karigar #$kid: $desc", $user['id']]);
                }
            }
            $pdo->commit();
            $msg = __('success_saved');
        } catch (Throwable $e) {
            $pdo->rollBack();
            $msg = 'Error: ' . $e->getMessage();
        }
    }
}

$karigars = $pdo->query("SELECT * FROM karigars ORDER BY name")->fetchAll();
$txs = $pdo->query("SELECT kt.*, k.name AS karigar_name FROM karigar_transactions kt JOIN karigars k ON kt.karigar_id = k.id ORDER BY kt.id DESC LIMIT 30")->fetchAll();
?>

<?php if ($msg): ?>
    <div class="alert alert-success py-2"><?= e($msg) ?></div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="card card-gold">
            <div class="card-header bg-white fw-bold"><?= e(__('add_new')) ?> - <?= e(__('karigar_name')) ?></div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="add_karigar">
                    <div class="mb-2">
                        <label class="form-label"><?= e(__('karigar_name')) ?></label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label"><?= e(__('phone')) ?></label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?= e(__('specialty')) ?></label>
                        <input type="text" name="specialty" class="form-control" placeholder="e.g. Bridal Sets / Rings">
                    </div>
                    <button type="submit" class="btn btn-gold w-100 fw-bold"><?= e(__('save')) ?></button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card card-gold">
            <div class="card-header bg-white fw-bold"><?= e(__('karigars')) ?></div>
            <div class="card-body">
                <form method="post" class="row g-2">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="karigar_tx">
                    <div class="col-md-4">
                        <label class="form-label"><?= e(__('karigar_name')) ?></label>
                        <select name="karigar_id" class="form-select" required>
                            <?php foreach ($karigars as $k): ?>
                                <option value="<?= (int)$k['id'] ?>"><?= e($k['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label"><?= e(__('tx_mode')) ?></label>
                        <select name="tx_type" class="form-select">
                            <option value="issue_gold"><?= e(__('issue_gold')) ?></option>
                            <option value="receive_ornament"><?= e(__('receive_ornament')) ?></option>
                            <option value="pay_cash"><?= e(__('pay_cash')) ?></option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label"><?= e(__('date')) ?></label>
                        <input type="date" name="tx_date" class="form-control" value="<?= e(date('Y-m-d')) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label"><?= e(__('gross_weight')) ?></label>
                        <input type="number" step="0.0001" name="gross_weight_g" class="form-control" value="0">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label"><?= e(__('purity_percent')) ?></label>
                        <input type="number" step="0.01" name="purity_percent" class="form-control" value="100">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label"><?= e(__('kaat')) ?> (g)</label>
                        <input type="number" step="0.0001" name="kaat_g" class="form-control" value="0">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label"><?= e(__('mazdoori')) ?> (PKR)</label>
                        <input type="number" step="1" name="cash_pkr" class="form-control" value="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label"><?= e(__('notes')) ?></label>
                        <input type="text" name="description" class="form-control">
                    </div>
                    <div class="col-12 mt-2">
                        <button type="submit" class="btn btn-dark fw-bold"><?= e(__('submit')) ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Balances -->
<div class="card mb-4">
    <div class="card-header bg-white fw-bold"><?= e(__('karigars')) ?> - <?= e(__('balance')) ?></div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th><?= e(__('karigar_name')) ?></th>
                    <th><?= e(__('specialty')) ?></th>
                    <th><?= e(__('gold_balance_24k')) ?></th>
                    <th><?= e(__('cash_balance')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($karigars as $k): ?>
                <tr>
                    <td class="fw-bold"><?= e($k['name']) ?> <small class="text-muted"><?= e($k['phone']) ?></small></td>
                    <td><?= e($k['specialty']) ?></td>
                    <td>
                        <span class="fw-bold"><?= number_format((float)$k['balance_gold_24k_g'], 3) ?> g</span>
                        <span class="tmr-badge"><?= e(grams_to_tmr((float)$k['balance_gold_24k_g'])['formatted']) ?></span>
                    </td>
                    <td class="fw-bold"><?= format_pkr((float)$k['balance_pkr']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Recent Ledger Entries -->
<div class="card">
    <div class="card-header bg-white fw-bold">Ledger History</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th><?= e(__('date')) ?></th>
                    <th><?= e(__('karigar_name')) ?></th>
                    <th><?= e(__('tx_mode')) ?></th>
                    <th><?= e(__('pure_gold_24k')) ?></th>
                    <th>PKR</th>
                    <th><?= e(__('notes')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($txs as $t): ?>
                <tr>
                    <td><?= e($t['tx_date']) ?></td>
                    <td><?= e($t['karigar_name']) ?></td>
                    <td><span class="badge bg-secondary"><?= e(__($t['tx_type'])) ?></span></td>
                    <td><?= number_format((float)$t['pure_gold_24k_g'], 3) ?> g</td>
                    <td><?= format_pkr((float)$t['cash_pkr']) ?></td>
                    <td><?= e($t['description']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
