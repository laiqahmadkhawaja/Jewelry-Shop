<?php
/**
 * Application Bootstrap & Language Loader
 */
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', '28800');
    session_set_cookie_params([
        'lifetime' => 28800,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

date_default_timezone_set('Asia/Karachi');

require_once __DIR__ . '/db.php';

// Handle language switch (?lang=en or ?lang=ur)
if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'ur'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
    $redirect = strtok($_SERVER['REQUEST_URI'], '?');
    $query = $_GET;
    unset($query['lang']);
    if (!empty($query)) {
        $redirect .= '?' . http_build_query($query);
    }
    header('Location: ' . $redirect);
    exit;
}

function current_lang(): string
{
    return $_SESSION['lang'] ?? 'en';
}

function is_rtl(): bool
{
    return current_lang() === 'ur';
}

function load_translations(): array
{
    static $trans = null;
    if ($trans !== null) {
        return $trans;
    }
    $langFile = __DIR__ . '/../lang/' . current_lang() . '.php';
    if (!file_exists($langFile)) {
        $langFile = __DIR__ . '/../lang/en.php';
    }
    $trans = require $langFile;
    return $trans;
}

function __(string $key, ?string $fallback = null): string
{
    $trans = load_translations();
    return $trans[$key] ?? ($fallback ?? $key);
}

function get_shop_settings(): array
{
    static $settings = null;
    if ($settings !== null) {
        return $settings;
    }
    try {
        $pdo = get_db();
        $stmt = $pdo->query('SELECT * FROM shop_settings WHERE id = 1 LIMIT 1');
        $settings = $stmt->fetch() ?: [];
    } catch (Throwable $e) {
        $settings = [];
    }
    return $settings;
}
