<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = __('inventory');
require_once __DIR__ . '/includes/header.php';

$pdo = get_db();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    verify_csrf();
    if ($_POST['action'] === 'add_product') {
        $tag = trim($_POST['tag_code'] ?? '');
        if ($tag === '') {
            $tag = 'JWL-' . strtoupper(substr(uniqid(), -5));
        }
        $catId = (int) $_POST['category_id'];
        $nameEn = trim($_POST['name_en'] ?? '');
        $nameUr = trim($_POST['name_ur'] ?? '');
        $karat = $_POST['karat'] ?? '21K';
        $gross = (float) ($_POST['gross_weight_g'] ?? 0);
        $stone = (float) ($_POST['stone_weight_g'] ?? 0);
        $net = max(0, round($gross - $stone, 4));
        $kaatRatti = (float) ($_POST['kaat_ratti_per_tola'] ?? 0);
        $mazType = $_POST['mazdoori_type'] ?? 'per_gram';
        $mazRate = (float) ($_POST['mazdoori_rate'] ?? 0);
        $stonePrice = (float) ($_POST['stone_price'] ?? 0);
        $tray = trim($_POST['tray_location'] ?? '');

        $stmt = $pdo->prepare("
            INSERT INTO products (tag_code, category_id, name_en, name_ur, karat, gross_weight_g, stone_weight_g, net_weight_g, kaat_ratti_per_tola, mazdoori_type, mazdoori_rate, stone_price, tray_location)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$tag, $catId, $nameEn, $nameUr, $karat, $gross, $stone, $net, $kaatRatti, $mazType, $mazRate, $stonePrice, $tray]);
        log_audit('add_product', "Tag: $tag, Net: {$net}g");
        $msg = __('success_saved');
    }
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY id")->fetchAll();
$statusFilter = $_GET['status'] ?? 'in_stock';
$search = trim($_GET['q'] ?? '');

$sql = "SELECT p.*, c.name_en AS cat_en, c.name_ur AS cat_ur FROM products p JOIN categories c ON p.category_id = c.id WHERE 1=1";
$params = [];
if ($statusFilter !== 'all') {
    $sql .= " AND p.status = ?";
    $params[] = $statusFilter;
}
if ($search !== '') {
    $sql .= " AND (p.tag_code LIKE ? OR p.name_en LIKE ? OR p.name_ur LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= " ORDER BY p.id DESC LIMIT 100";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>

<?php if ($msg): ?>
    <div class="alert alert-success py-2"><?= e($msg) ?></div>
<?php endif; ?>

<div class="card card-gold mb-4">
    <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
        <span><?= e(__('add_new')) ?> - <?= e(__('inventory')) ?></span>
    </div>
    <div class="card-body">
        <form method="post" class="row g-3">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="add_product">

            <div class="col-md-2">
                <label class="form-label"><?= e(__('tag_code')) ?></label>
                <input type="text" name="tag_code" class="form-control" placeholder="Auto">
            </div>
            <div class="col-md-3">
                <label class="form-label"><?= e(__('category')) ?></label>
                <select name="category_id" class="form-select" required>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['id'] ?>"><?= e($lang === 'ur' ? $c['name_ur'] : $c['name_en']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label"><?= e(__('item_name')) ?> (EN)</label>
                <input type="text" name="name_en" class="form-control" required placeholder="e.g. Bridal Necklace Set">
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= e(__('item_name')) ?> (اردو)</label>
                <input type="text" name="name_ur" class="form-control" dir="rtl" placeholder="مثلاً برائیڈل ہار">
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= e(__('karat')) ?></label>
                <select name="karat" class="form-select">
                    <option value="21K">21K</option>
                    <option value="22K">22K</option>
                    <option value="24K">24K</option>
                    <option value="18K">18K</option>
                    <option value="Silver">Silver</option>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label"><?= e(__('gross_weight')) ?></label>
                <input type="number" step="0.0001" id="inv_gross" name="gross_weight_g" class="form-control" required oninput="updateInvNet()">
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= e(__('stone_weight')) ?></label>
                <input type="number" step="0.0001" id="inv_stone" name="stone_weight_g" class="form-control" value="0" oninput="updateInvNet()">
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= e(__('net_weight')) ?></label>
                <input type="text" id="inv_net_display" class="form-control bg-light fw-bold" readonly>
                <small id="inv_tmr_display" class="text-muted"></small>
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= e(__('kaat_ratti_tola')) ?></label>
                <input type="number" step="0.1" name="kaat_ratti_per_tola" class="form-control" value="0">
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= e(__('mazdoori_type')) ?></label>
                <select name="mazdoori_type" class="form-select">
                    <option value="per_gram"><?= e(__('per_gram')) ?></option>
                    <option value="per_tola"><?= e(__('per_tola')) ?></option>
                    <option value="fixed"><?= e(__('fixed')) ?></option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= e(__('mazdoori')) ?></label>
                <input type="number" step="0.01" name="mazdoori_rate" class="form-control" value="0">
            </div>

            <div class="col-md-2">
                <label class="form-label"><?= e(__('stone_price')) ?></label>
                <input type="number" step="0.01" name="stone_price" class="form-control" value="0">
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= e(__('tray_location')) ?></label>
                <input type="text" name="tray_location" class="form-control" placeholder="Tray A-1">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-gold w-100 fw-bold"><?= e(__('save')) ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Filter & Table -->
<div class="card">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-bold"><?= e(__('inventory')) ?></span>
        <form method="get" class="d-flex gap-2">
            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="in_stock" <?= $statusFilter === 'in_stock' ? 'selected' : '' ?>><?= e(__('in_stock')) ?></option>
                <option value="sold" <?= $statusFilter === 'sold' ? 'selected' : '' ?>><?= e(__('sold')) ?></option>
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All</option>
            </select>
            <input type="text" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="<?= e(__('search')) ?>...">
            <button class="btn btn-sm btn-outline-dark"><?= e(__('search')) ?></button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th><?= e(__('tag_code')) ?></th>
                    <th><?= e(__('item_name')) ?></th>
                    <th><?= e(__('karat')) ?></th>
                    <th><?= e(__('gross_weight')) ?></th>
                    <th><?= e(__('net_weight')) ?></th>
                    <th><?= e(__('tray_location')) ?></th>
                    <th><?= e(__('status')) ?></th>
                    <th><?= e(__('print')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($products)): ?>
                <tr><td colspan="8" class="text-center text-muted py-3">-</td></tr>
            <?php else: foreach ($products as $p): ?>
                <tr>
                    <td><code><?= e($p['tag_code']) ?></code></td>
                    <td>
                        <div class="fw-semibold"><?= e($lang === 'ur' && $p['name_ur'] ? $p['name_ur'] : $p['name_en']) ?></div>
                        <small class="text-muted"><?= e($lang === 'ur' ? $p['cat_ur'] : $p['cat_en']) ?></small>
                    </td>
                    <td><span class="badge bg-warning text-dark"><?= e($p['karat']) ?></span></td>
                    <td><?= number_format((float)$p['gross_weight_g'], 3) ?> g</td>
                    <td>
                        <strong><?= number_format((float)$p['net_weight_g'], 3) ?> g</strong><br>
                        <span class="tmr-badge"><?= e(grams_to_tmr((float)$p['net_weight_g'])['formatted']) ?></span>
                    </td>
                    <td><?= e($p['tray_location']) ?></td>
                    <td><span class="badge bg-<?= $p['status'] === 'in_stock' ? 'success' : 'secondary' ?>"><?= e(__($p['status'])) ?></span></td>
                    <td>
                        <a href="tag_print.php?id=<?= (int)$p['id'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-tag"></i>
                        </a>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function updateInvNet() {
    const gross = parseFloat(document.getElementById('inv_gross').value) || 0;
    const stone = parseFloat(document.getElementById('inv_stone').value) || 0;
    const net = Math.max(0, gross - stone);
    document.getElementById('inv_net_display').value = net.toFixed(3) + ' g';
    document.getElementById('inv_tmr_display').textContent = gramsToTMR(net);
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
