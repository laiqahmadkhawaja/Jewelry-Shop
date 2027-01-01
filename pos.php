<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = __('pos_billing');
require_once __DIR__ . '/includes/header.php';

$pdo = get_db();
$msg = '';
$createdInvoiceId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_invoice') {
    verify_csrf();
    $customerId = !empty($_POST['customer_id']) ? (int) $_POST['customer_id'] : null;
    $customerName = trim($_POST['customer_name'] ?? __('walk_in_customer'));
    $customerPhone = trim($_POST['customer_phone'] ?? '');
    if ($customerId) {
        $cStmt = $pdo->prepare("SELECT name, phone FROM customers WHERE id = ?");
        $cStmt->execute([$customerId]);
        if ($cRow = $cStmt->fetch()) {
            $customerName = $cRow['name'];
            $customerPhone = $cRow['phone'];
        }
    }

    $itemsJson = $_POST['items_json'] ?? '[]';
    $items = json_decode($itemsJson, true) ?: [];
    $oldGoldDeduction = (float) ($_POST['old_gold_deduction_pkr'] ?? 0);
    $discount = (float) ($_POST['discount_pkr'] ?? 0);
    $tax = (float) ($_POST['tax_pkr'] ?? 0);
    $paid = (float) ($_POST['paid_pkr'] ?? 0);
    $paymentMethod = $_POST['payment_method'] ?? 'cash';
    $notes = trim($_POST['notes'] ?? '');

    if (!empty($items)) {
        $pdo->beginTransaction();
        try {
            $subtotal = 0;
            foreach ($items as $it) {
                $subtotal += (float) ($it['line_total_pkr'] ?? 0);
            }
            $netTotal = max(0, $subtotal - $oldGoldDeduction - $discount + $tax);
            $balance = max(0, $netTotal - $paid);
            $invoiceNo = 'INV-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));

            $invStmt = $pdo->prepare("
                INSERT INTO invoices (invoice_no, customer_id, customer_name, customer_phone, invoice_date, subtotal_pkr, old_gold_deduction_pkr, discount_pkr, tax_pkr, net_total_pkr, paid_pkr, balance_pkr, payment_method, notes, created_by)
                VALUES (?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $invStmt->execute([$invoiceNo, $customerId, $customerName, $customerPhone, $subtotal, $oldGoldDeduction, $discount, $tax, $netTotal, $paid, $balance, $paymentMethod, $notes, $user['id']]);
            $createdInvoiceId = (int) $pdo->lastInsertId();

            $itemStmt = $pdo->prepare("
                INSERT INTO invoice_items (invoice_id, product_id, item_name, karat, rate_per_tola, gross_weight_g, stone_weight_g, net_weight_g, kaat_weight_g, gold_amount_pkr, mazdoori_pkr, stone_amount_pkr, line_total_pkr)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $soldStmt = $pdo->prepare("UPDATE products SET status = 'sold' WHERE id = ?");

            foreach ($items as $it) {
                $prodId = !empty($it['product_id']) ? (int) $it['product_id'] : null;
                $itemStmt->execute([
                    $createdInvoiceId,
                    $prodId,
                    $it['item_name'],
                    $it['karat'],
                    (float) $it['rate_per_tola'],
                    (float) $it['gross_weight_g'],
                    (float) $it['stone_weight_g'],
                    (float) $it['net_weight_g'],
                    (float) $it['kaat_weight_g'],
                    (float) $it['gold_amount_pkr'],
                    (float) $it['mazdoori_pkr'],
                    (float) $it['stone_amount_pkr'],
                    (float) $it['line_total_pkr'],
                ]);
                if ($prodId) {
                    $soldStmt->execute([$prodId]);
                }
            }

            // Record paid cash in Roznamcha
            if ($paid > 0) {
                $rozStmt = $pdo->prepare("INSERT INTO roznamcha (entry_date, entry_type, category, amount_pkr, description, created_by) VALUES (CURDATE(), 'cash_in', 'Sale Invoice', ?, ?, ?)");
                $rozStmt->execute([$paid, "Invoice $invoiceNo ($customerName)", $user['id']]);
            }

            // Update Customer Khata if balance > 0 and customer selected
            if ($balance > 0 && $customerId) {
                $pdo->prepare("UPDATE customers SET balance_pkr = balance_pkr + ? WHERE id = ?")->execute([$balance, $customerId]);
                $pdo->prepare("INSERT INTO khata_transactions (customer_id, tx_date, tx_type, amount_pkr, payment_method, description, created_by) VALUES (?, CURDATE(), 'debit_sale', ?, ?, ?, ?)")
                    ->execute([$customerId, $balance, $paymentMethod, "Invoice $invoiceNo balance", $user['id']]);
            }

            $pdo->commit();
            log_audit('create_invoice', "Invoice $invoiceNo, Net: $netTotal");
            $msg = __('success_saved') . " ($invoiceNo)";
        } catch (Throwable $e) {
            $pdo->rollBack();
            $msg = 'Error: ' . $e->getMessage();
        }
    }
}

$inStockProducts = $pdo->query("SELECT * FROM products WHERE status = 'in_stock' ORDER BY id DESC")->fetchAll();
$customers = $pdo->query("SELECT id, name, phone FROM customers ORDER BY name")->fetchAll();
$recentInvoices = $pdo->query("SELECT * FROM invoices ORDER BY id DESC LIMIT 10")->fetchAll();
?>

<?php if ($msg): ?>
    <div class="alert alert-success d-flex justify-content-between align-items-center">
        <span><?= e($msg) ?></span>
        <?php if ($createdInvoiceId): ?>
            <div class="d-flex gap-2">
                <a href="invoice_print.php?id=<?= $createdInvoiceId ?>" target="_blank" class="btn btn-sm btn-dark"><?= e(__('print_a4')) ?></a>
                <a href="invoice_print.php?id=<?= $createdInvoiceId ?>&format=thermal" target="_blank" class="btn btn-sm btn-outline-dark"><?= e(__('print_thermal')) ?></a>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card card-gold mb-3">
            <div class="card-header bg-white fw-bold"><?= e(__('new_invoice')) ?></div>
            <div class="card-body">
                <!-- Add Item from Stock -->
                <div class="row g-2 mb-3 align-items-end">
                    <div class="col-md-6">
                        <label class="form-label"><?= e(__('scan_tag')) ?></label>
                        <select id="stock_picker" class="form-select">
                            <option value="">-- <?= e(__('inventory')) ?> --</option>
                            <?php foreach ($inStockProducts as $p): ?>
                                <option value='<?= e(json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>
                                    [<?= e($p['tag_code']) ?>] <?= e($p['name_en']) ?> (<?= e($p['karat']) ?> - <?= number_format((float)$p['net_weight_g'], 3) ?>g)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="button" class="btn btn-gold w-100" onclick="addSelectedStockItem()">
                            <i class="bi bi-plus-lg"></i> <?= e(__('add_item')) ?>
                        </button>
                    </div>
                    <div class="col-md-3">
                        <button type="button" class="btn btn-outline-secondary w-100" onclick="addBlankItem()">
                            + Custom Row
                        </button>
                    </div>
                </div>

                <!-- Cart Table -->
                <div class="table-responsive">
                    <table class="table table-bordered align-middle" id="posTable">
                        <thead class="table-light">
                            <tr>
                                <th><?= e(__('item_name')) ?></th>
                                <th><?= e(__('karat')) ?></th>
                                <th><?= e(__('net_weight')) ?></th>
                                <th><?= e(__('kaat')) ?> (g)</th>
                                <th><?= e(__('mazdoori')) ?></th>
                                <th><?= e(__('stone_price')) ?></th>
                                <th><?= e(__('total')) ?></th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="posBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <form method="post" id="posForm" class="card card-gold" onsubmit="return submitPosForm()">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="create_invoice">
            <input type="hidden" name="items_json" id="items_json">

            <div class="card-header bg-white fw-bold"><?= e(__('customer')) ?> & <?= e(__('total')) ?></div>
            <div class="card-body">
                <div class="mb-2">
                    <label class="form-label"><?= e(__('customer')) ?></label>
                    <select name="customer_id" id="customer_id" class="form-select" onchange="toggleWalkIn()">
                        <option value=""><?= e(__('walk_in_customer')) ?></option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?> (<?= e($c['phone']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="walkin_fields" class="row g-2 mb-2">
                    <div class="col-6">
                        <input type="text" name="customer_name" class="form-control form-control-sm" placeholder="<?= e(__('customer')) ?>" value="<?= e(__('walk_in_customer')) ?>">
                    </div>
                    <div class="col-6">
                        <input type="text" name="customer_phone" class="form-control form-control-sm" placeholder="<?= e(__('phone')) ?>">
                    </div>
                </div>

                <hr>
                <div class="d-flex justify-content-between mb-2">
                    <span><?= e(__('subtotal')) ?>:</span>
                    <strong id="disp_subtotal">Rs. 0</strong>
                </div>
                <div class="mb-2">
                    <label class="form-label small mb-1"><?= e(__('old_gold_deduction')) ?></label>
                    <input type="number" step="0.01" name="old_gold_deduction_pkr" id="old_gold_deduction" class="form-control form-control-sm" value="0" oninput="recalcTotals()">
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small mb-1"><?= e(__('discount')) ?></label>
                        <input type="number" step="0.01" name="discount_pkr" id="discount_pkr" class="form-control form-control-sm" value="0" oninput="recalcTotals()">
                    </div>
                    <div class="col-6">
                        <label class="form-label small mb-1"><?= e(__('tax')) ?></label>
                        <input type="number" step="0.01" name="tax_pkr" id="tax_pkr" class="form-control form-control-sm" value="0" oninput="recalcTotals()">
                    </div>
                </div>
                <div class="d-flex justify-content-between fs-5 fw-bold text-success border-top pt-2 mb-2">
                    <span><?= e(__('net_total')) ?>:</span>
                    <span id="disp_net_total">Rs. 0</span>
                </div>
                <div class="mb-2">
                    <label class="form-label small mb-1"><?= e(__('paid')) ?></label>
                    <input type="number" step="0.01" name="paid_pkr" id="paid_pkr" class="form-control fw-bold" value="0" oninput="recalcTotals()">
                </div>
                <div class="d-flex justify-content-between mb-3">
                    <span><?= e(__('balance')) ?>:</span>
                    <strong class="text-danger" id="disp_balance">Rs. 0</strong>
                </div>
                <div class="mb-3">
                    <label class="form-label small mb-1"><?= e(__('payment_method')) ?></label>
                    <select name="payment_method" class="form-select form-select-sm">
                        <option value="cash"><?= e(__('cash')) ?></option>
                        <option value="bank"><?= e(__('bank')) ?></option>
                        <option value="jazzcash_easypaisa"><?= e(__('jazzcash_easypaisa')) ?></option>
                        <option value="card"><?= e(__('card')) ?></option>
                        <option value="mixed"><?= e(__('mixed')) ?></option>
                    </select>
                </div>
                <button type="submit" class="btn btn-gold w-100 fw-bold py-2"><?= e(__('save')) ?> & <?= e(__('print')) ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Recent Invoices -->
<div class="card mt-4">
    <div class="card-header bg-white fw-bold"><?= e(__('recent_invoices')) ?></div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th><?= e(__('invoice_no')) ?></th>
                    <th><?= e(__('date')) ?></th>
                    <th><?= e(__('customer')) ?></th>
                    <th><?= e(__('net_total')) ?></th>
                    <th><?= e(__('paid')) ?></th>
                    <th><?= e(__('balance')) ?></th>
                    <th><?= e(__('print')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($recentInvoices as $inv): ?>
                <tr>
                    <td><code><?= e($inv['invoice_no']) ?></code></td>
                    <td><?= e($inv['invoice_date']) ?></td>
                    <td><?= e($inv['customer_name']) ?></td>
                    <td class="fw-bold"><?= format_pkr((float)$inv['net_total_pkr']) ?></td>
                    <td><?= format_pkr((float)$inv['paid_pkr']) ?></td>
                    <td class="text-danger"><?= format_pkr((float)$inv['balance_pkr']) ?></td>
                    <td>
                        <a href="invoice_print.php?id=<?= (int)$inv['id'] ?>" target="_blank" class="btn btn-sm btn-outline-dark">A4</a>
                        <a href="invoice_print.php?id=<?= (int)$inv['id'] ?>&format=thermal" target="_blank" class="btn btn-sm btn-outline-secondary">80mm</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
const RATES = {
    '24K': <?= (float)$rates['rate_24k_tola'] ?>,
    '22K': <?= (float)$rates['rate_22k_tola'] ?>,
    '21K': <?= (float)$rates['rate_21k_tola'] ?>,
    '18K': <?= (float)$rates['rate_18k_tola'] ?>,
    'Silver': <?= (float)$rates['rate_silver_tola'] ?>
};
let cart = [];

function addSelectedStockItem() {
    const sel = document.getElementById('stock_picker');
    if (!sel.value) return;
    const p = JSON.parse(sel.value);
    const rateTola = RATES[p.karat] || 0;
    const netG = parseFloat(p.net_weight_g) || 0;
    const kaatG = ((netG / TOLA_GRAMS) * (parseFloat(p.kaat_ratti_per_tola) || 0) / 96) * TOLA_GRAMS;
    let maz = 0;
    if (p.mazdoori_type === 'per_gram') maz = netG * (parseFloat(p.mazdoori_rate) || 0);
    else if (p.mazdoori_type === 'per_tola') maz = (netG / TOLA_GRAMS) * (parseFloat(p.mazdoori_rate) || 0);
    else maz = parseFloat(p.mazdoori_rate) || 0;

    cart.push({
        product_id: p.id,
        item_name: p.name_en,
        karat: p.karat,
        rate_per_tola: rateTola,
        gross_weight_g: parseFloat(p.gross_weight_g) || 0,
        stone_weight_g: parseFloat(p.stone_weight_g) || 0,
        net_weight_g: netG,
        kaat_weight_g: Math.round(kaatG * 10000) / 10000,
        mazdoori_pkr: Math.round(maz),
        stone_amount_pkr: parseFloat(p.stone_price) || 0
    });
    renderCart();
}

function addBlankItem() {
    cart.push({
        product_id: null,
        item_name: 'Custom Jewellery Item',
        karat: '21K',
        rate_per_tola: RATES['21K'] || 0,
        gross_weight_g: 11.664,
        stone_weight_g: 0,
        net_weight_g: 11.664,
        kaat_weight_g: 0,
        mazdoori_pkr: 0,
        stone_amount_pkr: 0
    });
    renderCart();
}

function renderCart() {
    const tbody = document.getElementById('posBody');
    tbody.innerHTML = '';
    cart.forEach((it, idx) => {
        const goldVal = ((it.net_weight_g + it.kaat_weight_g) / TOLA_GRAMS) * it.rate_per_tola;
        it.gold_amount_pkr = Math.round(goldVal);
        it.line_total_pkr = Math.round(goldVal + it.mazdoori_pkr + it.stone_amount_pkr);

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><input type="text" class="form-control form-control-sm" value="${it.item_name}" onchange="cart[${idx}].item_name=this.value"></td>
            <td>
                <select class="form-select form-select-sm" onchange="cart[${idx}].karat=this.value; cart[${idx}].rate_per_tola=RATES[this.value]||0; renderCart()">
                    ${['24K','22K','21K','18K','Silver'].map(k => `<option value="${k}" ${it.karat===k?'selected':''}>${k}</option>`).join('')}
                </select>
            </td>
            <td><input type="number" step="0.001" class="form-control form-control-sm" style="width:85px" value="${it.net_weight_g}" onchange="cart[${idx}].net_weight_g=parseFloat(this.value)||0; renderCart()"></td>
            <td><input type="number" step="0.001" class="form-control form-control-sm" style="width:75px" value="${it.kaat_weight_g}" onchange="cart[${idx}].kaat_weight_g=parseFloat(this.value)||0; renderCart()"></td>
            <td><input type="number" step="1" class="form-control form-control-sm" style="width:90px" value="${it.mazdoori_pkr}" onchange="cart[${idx}].mazdoori_pkr=parseFloat(this.value)||0; renderCart()"></td>
            <td><input type="number" step="1" class="form-control form-control-sm" style="width:85px" value="${it.stone_amount_pkr}" onchange="cart[${idx}].stone_amount_pkr=parseFloat(this.value)||0; renderCart()"></td>
            <td class="fw-bold">Rs. ${it.line_total_pkr.toLocaleString()}</td>
            <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="cart.splice(${idx},1); renderCart()">&times;</button></td>
        `;
        tbody.appendChild(tr);
    });
    recalcTotals(true);
}

function recalcTotals(autoFillPaid = false) {
    let sub = cart.reduce((s, it) => s + (it.line_total_pkr || 0), 0);
    const oldG = parseFloat(document.getElementById('old_gold_deduction').value) || 0;
    const disc = parseFloat(document.getElementById('discount_pkr').value) || 0;
    const tax = parseFloat(document.getElementById('tax_pkr').value) || 0;
    const net = Math.max(0, sub - oldG - disc + tax);
    if (autoFillPaid) {
        document.getElementById('paid_pkr').value = net;
    }
    const paid = parseFloat(document.getElementById('paid_pkr').value) || 0;
    const bal = Math.max(0, net - paid);

    document.getElementById('disp_subtotal').textContent = 'Rs. ' + Math.round(sub).toLocaleString();
    document.getElementById('disp_net_total').textContent = 'Rs. ' + Math.round(net).toLocaleString();
    document.getElementById('disp_balance').textContent = 'Rs. ' + Math.round(bal).toLocaleString();
}

function toggleWalkIn() {
    const cid = document.getElementById('customer_id').value;
    document.getElementById('walkin_fields').style.display = cid ? 'none' : 'flex';
}

function submitPosForm() {
    if (cart.length === 0) {
        alert('Please add at least one item.');
        return false;
    }
    document.getElementById('items_json').value = JSON.stringify(cart);
    return true;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
