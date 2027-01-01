<?php
/**
 * One-Click Database Installer (XAMPP & Live Server Compatible)
 */
require_once __DIR__ . '/config/db.php';

$status = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['auto'])) {
    try {
        // First try connecting directly to DB_NAME (works on shared hosting where DB already exists)
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
        } catch (PDOException $e) {
            // If DB doesn't exist yet (e.g. local XAMPP), connect without dbname and create it
            $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $pdo->exec('USE `' . DB_NAME . '`');
        }

        $sql = file_get_contents(__DIR__ . '/database/schema.sql');
        // Remove CREATE DATABASE / USE lines so it works regardless of cPanel DB prefix
        $sql = preg_replace('/^\s*(CREATE DATABASE|USE)\b.*?;\s*$/im', '', $sql);
        $pdo->exec($sql);

        if (!empty($_POST['with_seed'])) {
            $seedSql = file_get_contents(__DIR__ . '/database/seed.sql');
            $seedSql = preg_replace('/^\s*USE\b.*?;\s*$/im', '', $seedSql);
            $pdo->exec($seedSql);
            $status = 'Database tables AND dummy data installed successfully! Login: admin / admin123.';
        } else {
            $status = 'Database tables installed successfully! Login: admin / admin123.';
        }
    } catch (Throwable $e) {
        $error = 'Installation failed: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Install - Pak Jewellers ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
<div class="card shadow-sm" style="max-width: 520px; width: 100%;">
    <div class="card-body p-4">
        <h4 class="fw-bold mb-2">Pak Jewellers ERP — Setup</h4>
        <p class="text-muted small mb-3">Target DB: <code><?= htmlspecialchars(DB_NAME) ?></code> on <code><?= htmlspecialchars(DB_HOST) ?></code></p>

        <?php if ($status): ?>
            <div class="alert alert-success"><?= htmlspecialchars($status) ?></div>
            <a href="login.php" class="btn btn-dark w-100">Go to Login &rarr;</a>
        <?php else: ?>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <form method="post">
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="with_seed" value="1" id="with_seed" checked>
                    <label class="form-check-label" for="with_seed">
                        Also fill dummy data (rates, 10 jewellery items, customers, karigars, invoices)
                    </label>
                </div>
                <button type="submit" class="btn btn-warning w-100 fw-bold">Install Database Tables Now</button>
            </form>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
