<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = __('custom_orders');
require_once __DIR__ . '/includes/header.php';

$pdo = get_db();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add_order') {
        $orderNo = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
        $custName = trim($_POST['customer_name'] ?? '');
        $phone = trim($_POST['customer_phone'] ?? '');
        $orderDate = $_POST['order_date'] ?? date('Y-m-d');
        $deliveryDate = $_POST['delivery_date'] ?? date('Y-m-d', strtotime('+14 days'));
        $desc = trim($_POST['item_description'] ?? '');
        $karat = $_POST['karat'] ?? '21K';
        $targetWt = (float) ($_POST['target_weight_g'] ?? 0);
        $rateType = $_POST['rate_type'] ?? 'delivery_day';
        $lockedRate = (float) ($_POST['locked_rate_tola'] ?? 0);
        $advCash = (float) ($_POST['advance_cash_pkr'] ?? 0);
        $advGold = (float) ($_POST['advance_gold_g'] ?? 0);

        $stmt = $pdo->prepare("
            INSERT INTO custom_orders (order_no, customer_name, customer_phone, order_date, delivery_date, item_description, karat, target_weight_g, rate_type, locked_rate_tola, advance_cash_pkr, advance_gold_g)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$orderNo, $custName, $phone, $orderDate, $deliveryDate, $desc, $karat, $targetWt, $rateType, $lockedRate, $advCash, $advGold]);

        if ($advCash > 0) {
            $pdo->prepare("INSERT INTO roznamcha (entry_date, entry_type, category, amount_pkr, description, created_by) VALUES (?, 'cash_in', 'Order Biyana', ?, ?, ?)")
                ->execute([$orderDate, $advCash, "Order $orderNo ($custName)", $user['id']]);
        }
        $msg = __('success_saved') . " ($orderNo)";
    } elseif ($action === 'update_status') {
        $oid = (int) $_POST['order_id'];
        $status = $_POST['status'] ?? 'pending';
        $pdo->prepare("UPDATE custom_orders SET status = ? WHERE id = ?")->execute([$status, $oid]);
        $msg = __('success_saved');
    }
}

$orders = $pdo->query("SELECT * FROM custom_orders ORDER BY id DESC LIMIT 50")->fetchAll();
?>

<?php if ($msg): ?>
    <div class="alert alert-success py-2"><?= e($msg) ?></div>
<?php endif; ?>

<div class="card card-gold mb-4">
    <div class="card-header bg-white fw-bold"><?= e(__('add_new')) ?> - <?= e(__('custom_orders')) ?></div>
    <div class="card-body">
        <form method="post" class="row g-3">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="add_order">
            <div class="col-md-3">
                <label class="form-label"><?= e(__('customer')) ?></label>
                <input type="text" name="customer_name" class="form-control" required>
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= e(__('phone')) ?></label>
                <input type="text" name="customer_phone" class="form-control" required>
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= e(__('date')) ?></label>
                <input type="date" name="order_date" class="form-control" value="<?= e(date('Y-m-d')) ?>" required>
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= e(__('delivery_date')) ?></label>
                <input type="date" name="delivery_date" class="form-control" value="<?= e(date('Y-m-d', strtotime('+14 days'))) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label"><?= e(__('karat')) ?> & <?= e(__('target_weight')) ?></label>
                <div class="input-group">
                    <select name="karat" class="form-select">
                        <option value="21K">21K</option>
                        <option value="22K">22K</option>
                        <option value="24K">24K</option>
                        <option value="18K">18K</option>
                    </select>
                    <input type="number" step="0.001" name="target_weight_g" class="form-control" placeholder="g" required>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label"><?= e(__('item_description')) ?></label>
                <input type="text" name="item_description" class="form-control" required>
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= e(__('rate_type')) ?></label>
                <select name="rate_type" class="form-select">
                    <option value="delivery_day"><?= e(__('rate_delivery_day')) ?></option>
                    <option value="locked"><?= e(__('rate_locked')) ?></option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= e(__('rate_per_tola')) ?></label>
                <input type="number" step="0.01" name="locked_rate_tola" class="form-control" value="<?= e((string)$rates['rate_21k_tola']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= e(__('advance_cash')) ?></label>
                <input type="number" step="0.01" name="advance_cash_pkr" class="form-control" value="0">
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= e(__('advance_gold')) ?></label>
                <input type="number" step="0.001" name="advance_gold_g" class="form-control" value="0">
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-gold fw-bold"><?= e(__('save')) ?></button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th><?= e(__('order_no')) ?></th>
                    <th><?= e(__('customer')) ?></th>
                    <th><?= e(__('item_description')) ?></th>
                    <th><?= e(__('target_weight')) ?></th>
                    <th><?= e(__('advance_cash')) ?></th>
                    <th><?= e(__('delivery_date')) ?></th>
                    <th><?= e(__('status')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td><code><?= e($o['order_no']) ?></code></td>
                    <td><?= e($o['customer_name']) ?><br><small class="text-muted"><?= e($o['customer_phone']) ?></small></td>
                    <td><?= e($o['item_description']) ?> <span class="badge bg-warning text-dark"><?= e($o['karat']) ?></span></td>
                    <td><?= number_format((float)$o['target_weight_g'], 3) ?> g</td>
                    <td><?= format_pkr((float)$o['advance_cash_pkr']) ?></td>
                    <td><?= e($o['delivery_date']) ?></td>
                    <td>
                        <form method="post" class="d-flex gap-1">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                <?php foreach (['pending', 'in_progress', 'ready', 'delivered', 'cancelled'] as $st): ?>
                                    <option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>><?= e(__($st)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
