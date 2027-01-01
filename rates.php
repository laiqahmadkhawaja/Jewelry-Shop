<?php
$pageTitle = null;
require_once __DIR__ . '/includes/header.php';
$pageTitle = __('daily_rates');

$pdo = get_db();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $rateDate = $_POST['rate_date'] ?? date('Y-m-d');
    $r24 = (float) ($_POST['rate_24k_tola'] ?? 0);
    $r22 = (float) ($_POST['rate_22k_tola'] ?? 0);
    $r21 = (float) ($_POST['rate_21k_tola'] ?? 0);
    $r18 = (float) ($_POST['rate_18k_tola'] ?? 0);
    $rAg = (float) ($_POST['rate_silver_tola'] ?? 0);

    $stmt = $pdo->prepare("
        INSERT INTO daily_rates (rate_date, rate_24k_tola, rate_22k_tola, rate_21k_tola, rate_18k_tola, rate_silver_tola, updated_by)
        VALUES (?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            rate_24k_tola = VALUES(rate_24k_tola),
            rate_22k_tola = VALUES(rate_22k_tola),
            rate_21k_tola = VALUES(rate_21k_tola),
            rate_18k_tola = VALUES(rate_18k_tola),
            rate_silver_tola = VALUES(rate_silver_tola),
            updated_by = VALUES(updated_by)
    ");
    $stmt->execute([$rateDate, $r24, $r22, $r21, $r18, $rAg, $user['id']]);
    log_audit('update_rates', "Date: $rateDate, 24K: $r24");
    $msg = __('success_saved');
    $rates = get_latest_rates();
}

$history = $pdo->query("SELECT * FROM daily_rates ORDER BY rate_date DESC LIMIT 20")->fetchAll();
?>

<?php if ($msg): ?>
    <div class="alert alert-success py-2"><?= e($msg) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card card-gold">
            <div class="card-header bg-white fw-bold"><?= e(__('update_rates')) ?></div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <div class="mb-3">
                        <label class="form-label"><?= e(__('date')) ?></label>
                        <input type="date" name="rate_date" class="form-control" value="<?= e(date('Y-m-d')) ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold"><?= e(__('gold_24k')) ?> (<?= e(__('rate_per_tola')) ?>)</label>
                        <div class="input-group">
                            <input type="number" step="0.01" id="rate_24k_tola" name="rate_24k_tola" class="form-control" value="<?= e((string)$rates['rate_24k_tola']) ?>" required>
                            <button type="button" class="btn btn-outline-secondary" onclick="autoCalculateKarats(document.getElementById('rate_24k_tola').value)">
                                <?= e(__('auto_calc_karats')) ?>
                            </button>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label"><?= e(__('gold_22k')) ?></label>
                            <input type="number" step="0.01" id="rate_22k_tola" name="rate_22k_tola" class="form-control" value="<?= e((string)$rates['rate_22k_tola']) ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label"><?= e(__('gold_21k')) ?></label>
                            <input type="number" step="0.01" id="rate_21k_tola" name="rate_21k_tola" class="form-control" value="<?= e((string)$rates['rate_21k_tola']) ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label"><?= e(__('gold_18k')) ?></label>
                            <input type="number" step="0.01" id="rate_18k_tola" name="rate_18k_tola" class="form-control" value="<?= e((string)$rates['rate_18k_tola']) ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label"><?= e(__('silver')) ?></label>
                            <input type="number" step="0.01" name="rate_silver_tola" class="form-control" value="<?= e((string)$rates['rate_silver_tola']) ?>">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-gold w-100 fw-bold"><?= e(__('save')) ?></button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header bg-white fw-bold"><?= e(__('daily_rates')) ?></div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th><?= e(__('date')) ?></th>
                            <th>24K</th>
                            <th>22K</th>
                            <th>21K</th>
                            <th>18K</th>
                            <th><?= e(__('silver')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($history)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-3">-</td></tr>
                    <?php else: foreach ($history as $h): ?>
                        <tr>
                            <td><?= e($h['rate_date']) ?></td>
                            <td class="fw-bold"><?= format_pkr((float)$h['rate_24k_tola']) ?></td>
                            <td><?= format_pkr((float)$h['rate_22k_tola']) ?></td>
                            <td><?= format_pkr((float)$h['rate_21k_tola']) ?></td>
                            <td><?= format_pkr((float)$h['rate_18k_tola']) ?></td>
                            <td><?= format_pkr((float)$h['rate_silver_tola']) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
