<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = __('khata');
require_once __DIR__ . '/includes/header.php';

$pdo = get_db();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add_customer') {
        $stmt = $pdo->prepare("INSERT INTO customers (name, phone, cnic, address) VALUES (?, ?, ?, ?)");
        $stmt->execute([trim($_POST['name']), trim($_POST['phone']), trim($_POST['cnic'] ?? ''), trim($_POST['address'] ?? '')]);
        $msg = __('success_saved');
    } elseif ($action === 'receive_payment') {
        $cid = (int) $_POST['customer_id'];
        $amt = (float) ($_POST['amount_pkr'] ?? 0);
        $method = $_POST['payment_method'] ?? 'cash';
        $desc = trim($_POST['description'] ?? 'Khata Payment');

        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE customers SET balance_pkr = balance_pkr - ? WHERE id = ?")->execute([$amt, $cid]);
            $pdo->prepare("INSERT INTO khata_transactions (customer_id, tx_date, tx_type, amount_pkr, payment_method, description, created_by) VALUES (?, CURDATE(), 'credit_payment', ?, ?, ?, ?)")
                ->execute([$cid, $amt, $method, $desc, $user['id']]);
            if ($amt > 0) {
                $pdo->prepare("INSERT INTO roznamcha (entry_date, entry_type, category, amount_pkr, description, created_by) VALUES (CURDATE(), 'cash_in', 'Khata Recovery', ?, ?, ?)")
                    ->execute([$amt, "Customer #$cid: $desc", $user['id']]);
            }
            $pdo->commit();
            $msg = __('success_saved');
        } catch (Throwable $e) {
            $pdo->rollBack();
            $msg = 'Error: ' . $e->getMessage();
        }
    }
}

$customers = $pdo->query("SELECT * FROM customers ORDER BY balance_pkr DESC, name ASC")->fetchAll();
?>

<?php if ($msg): ?>
    <div class="alert alert-success py-2"><?= e($msg) ?></div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card card-gold">
            <div class="card-header bg-white fw-bold"><?= e(__('add_new')) ?> - <?= e(__('customer')) ?></div>
            <div class="card-body">
                <form method="post" class="row g-2">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="add_customer">
                    <div class="col-6">
                        <label class="form-label"><?= e(__('customer')) ?></label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label"><?= e(__('phone')) ?></label>
                        <input type="text" name="phone" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label"><?= e(__('cnic')) ?></label>
                        <input type="text" name="cnic" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label"><?= e(__('address')) ?></label>
                        <input type="text" name="address" class="form-control">
                    </div>
                    <div class="col-12 mt-2">
                        <button type="submit" class="btn btn-gold fw-bold"><?= e(__('save')) ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card card-gold">
            <div class="card-header bg-white fw-bold"><?= e(__('receive_payment')) ?></div>
            <div class="card-body">
                <form method="post" class="row g-2">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="receive_payment">
                    <div class="col-md-5">
                        <label class="form-label"><?= e(__('customer')) ?></label>
                        <select name="customer_id" class="form-select" required>
                            <?php foreach ($customers as $c): ?>
                                <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?> (<?= format_pkr((float)$c['balance_pkr']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label"><?= e(__('paid')) ?> (PKR)</label>
                        <input type="number" step="0.01" name="amount_pkr" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label"><?= e(__('payment_method')) ?></label>
                        <select name="payment_method" class="form-select">
                            <option value="cash"><?= e(__('cash')) ?></option>
                            <option value="bank"><?= e(__('bank')) ?></option>
                            <option value="jazzcash_easypaisa"><?= e(__('jazzcash_easypaisa')) ?></option>
                        </select>
                    </div>
                    <div class="col-md-9">
                        <input type="text" name="description" class="form-control" placeholder="<?= e(__('notes')) ?>">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-dark w-100 fw-bold"><?= e(__('save')) ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th><?= e(__('customer')) ?></th>
                    <th><?= e(__('phone')) ?></th>
                    <th><?= e(__('cnic')) ?></th>
                    <th><?= e(__('receivable_pkr')) ?></th>
                    <th><?= e(__('receivable_gold')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($customers as $c): ?>
                <tr>
                    <td class="fw-bold"><?= e($c['name']) ?></td>
                    <td><?= e($c['phone']) ?></td>
                    <td><?= e($c['cnic']) ?></td>
                    <td class="fw-bold <?= $c['balance_pkr'] > 0 ? 'text-danger' : 'text-success' ?>">
                        <?= format_pkr((float)$c['balance_pkr']) ?>
                    </td>
                    <td><?= number_format((float)$c['balance_gold_g'], 3) ?> g</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
