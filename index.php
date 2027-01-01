<?php
$pageTitle = null;
require_once __DIR__ . '/includes/header.php';

$pdo = get_db();
$today = date('Y-m-d');

$todaySales = (float) ($pdo->query("SELECT COALESCE(SUM(net_total_pkr), 0) FROM invoices WHERE DATE(invoice_date) = '$today'")->fetchColumn());
$stockWeight = (float) ($pdo->query("SELECT COALESCE(SUM(net_weight_g), 0) FROM products WHERE status = 'in_stock'")->fetchColumn());
$pendingOrders = (int) ($pdo->query("SELECT COUNT(*) FROM custom_orders WHERE status IN ('pending', 'in_progress', 'ready')")->fetchColumn());
$cashIn = (float) ($pdo->query("SELECT COALESCE(SUM(amount_pkr), 0) FROM roznamcha WHERE entry_date = '$today' AND entry_type = 'cash_in'")->fetchColumn());
$cashOut = (float) ($pdo->query("SELECT COALESCE(SUM(amount_pkr), 0) FROM roznamcha WHERE entry_date = '$today' AND entry_type IN ('expense', 'cash_out')")->fetchColumn());
$netCash = $cashIn - $cashOut;

$recentInvoices = $pdo->query("SELECT * FROM invoices ORDER BY id DESC LIMIT 6")->fetchAll();
$upcomingOrders = $pdo->query("SELECT * FROM custom_orders WHERE status IN ('pending', 'in_progress', 'ready') ORDER BY delivery_date ASC LIMIT 6")->fetchAll();
?>

<div class="row g-3 mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="card card-gold h-100">
            <div class="card-body">
                <div class="text-muted small"><?= e(__('today_sales')) ?></div>
                <div class="fs-4 fw-bold text-success mt-1"><?= format_pkr($todaySales) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card card-gold h-100">
            <div class="card-body">
                <div class="text-muted small"><?= e(__('stock_weight')) ?></div>
                <div class="fs-5 fw-bold mt-1"><?= number_format($stockWeight, 3) ?> g</div>
                <span class="tmr-badge"><?= e(grams_to_tmr($stockWeight)['formatted']) ?></span>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card card-gold h-100">
            <div class="card-body">
                <div class="text-muted small"><?= e(__('pending_orders')) ?></div>
                <div class="fs-4 fw-bold text-primary mt-1"><?= $pendingOrders ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card card-gold h-100">
            <div class="card-body">
                <div class="text-muted small"><?= e(__('today_cash_net')) ?></div>
                <div class="fs-4 fw-bold mt-1"><?= format_pkr($netCash) ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="d-flex flex-wrap gap-2 mb-4">
    <a href="pos.php" class="btn btn-gold"><i class="bi bi-receipt me-1"></i> <?= e(__('new_invoice')) ?></a>
    <a href="rates.php" class="btn btn-outline-dark"><i class="bi bi-graph-up-arrow me-1"></i> <?= e(__('update_rates')) ?></a>
    <a href="inventory.php" class="btn btn-outline-dark"><i class="bi bi-plus-circle me-1"></i> <?= e(__('inventory')) ?></a>
    <a href="old_gold.php" class="btn btn-outline-dark"><i class="bi bi-arrow-repeat me-1"></i> <?= e(__('old_gold')) ?></a>
    <a href="orders.php" class="btn btn-outline-dark"><i class="bi bi-bag-heart me-1"></i> <?= e(__('custom_orders')) ?></a>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white fw-bold"><?= e(__('recent_invoices')) ?></div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th><?= e(__('invoice_no')) ?></th>
                            <th><?= e(__('customer')) ?></th>
                            <th><?= e(__('net_total')) ?></th>
                            <th><?= e(__('print')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($recentInvoices)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">-</td></tr>
                    <?php else: foreach ($recentInvoices as $inv): ?>
                        <tr>
                            <td><code><?= e($inv['invoice_no']) ?></code></td>
                            <td><?= e($inv['customer_name']) ?></td>
                            <td class="fw-bold"><?= format_pkr((float)$inv['net_total_pkr']) ?></td>
                            <td>
                                <a href="invoice_print.php?id=<?= (int)$inv['id'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-printer"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white fw-bold"><?= e(__('custom_orders')) ?></div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th><?= e(__('order_no')) ?></th>
                            <th><?= e(__('customer')) ?></th>
                            <th><?= e(__('delivery_date')) ?></th>
                            <th><?= e(__('status')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($upcomingOrders)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">-</td></tr>
                    <?php else: foreach ($upcomingOrders as $ord): ?>
                        <tr>
                            <td><code><?= e($ord['order_no']) ?></code></td>
                            <td><?= e($ord['customer_name']) ?></td>
                            <td><?= e($ord['delivery_date']) ?></td>
                            <td><span class="badge bg-warning text-dark"><?= e(__($ord['status'])) ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
