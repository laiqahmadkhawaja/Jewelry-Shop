<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    try {
        $pdo = get_db();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            log_audit('login', 'User logged in');
            header('Location: index.php');
            exit;
        } else {
            $error = current_lang() === 'ur' ? 'غلط یوزرنیم یا پاس ورڈ۔' : 'Invalid username or password.';
        }
    } catch (Throwable $e) {
        if (str_contains($e->getMessage(), '1146') || str_contains($e->getMessage(), "doesn't exist")) {
            $error = 'Database tables are not installed yet. Please open install.php first.';
        } else {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

$lang = current_lang();
$dir = is_rtl() ? 'rtl' : 'ltr';
$settings = get_shop_settings();
$shopName = $lang === 'ur' ? ($settings['shop_name_ur'] ?? 'المدینہ جیولرز') : ($settings['shop_name_en'] ?? 'Al-Madina Jewellers');
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e($dir) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(__('login')) ?> - <?= e($shopName) ?></title>
    <?php if (is_rtl()): ?>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <?php else: ?>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php endif; ?>
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 bg-dark">
<div class="card shadow-lg border-0" style="width: 100%; max-width: 400px;">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold text-warning mb-0"><?= e($shopName) ?></h4>
            <a href="?lang=<?= $lang === 'en' ? 'ur' : 'en' ?>" class="btn btn-sm btn-outline-secondary">
                <?= $lang === 'en' ? 'اردو' : 'English' ?>
            </a>
        </div>
        <p class="text-muted small mb-4"><?= e(__('app_name')) ?></p>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="mb-3">
                <label class="form-label"><?= $lang === 'ur' ? 'یوزرنیم' : 'Username' ?></label>
                <input type="text" name="username" class="form-control" value="admin" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label"><?= $lang === 'ur' ? 'پاس ورڈ' : 'Password' ?></label>
                <input type="password" name="password" class="form-control" placeholder="admin123" required>
            </div>
            <button type="submit" class="btn btn-gold w-100 fw-bold"><?= e(__('login')) ?></button>
        </form>
        <div class="text-center mt-3">
            <small class="text-muted">Default: <code>admin</code> / <code>admin123</code></small>
        </div>
    </div>
</div>
</body>
</html>
