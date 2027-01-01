<?php
/**
 * Pakistani Jewellery Domain Helpers
 * - Tola / Masha / Ratti <-> Grams conversions
 * - Kaat & Mazdoori calculations
 * - Formatting & CSRF helpers
 */

const TOLA_GRAMS = 11.664;
const MASHA_PER_TOLA = 12;
const RATTI_PER_MASHA = 8;
const RATTI_PER_TOLA = 96;

/**
 * Convert grams to Tola-Masha-Ratti array and formatted string
 */
function grams_to_tmr(float $grams): array
{
    $sign = $grams < 0 ? '-' : '';
    $abs = abs($grams);
    $totalRatti = ($abs / TOLA_GRAMS) * RATTI_PER_TOLA;

    $tola = (int) floor($totalRatti / RATTI_PER_TOLA);
    $remRatti = $totalRatti - ($tola * RATTI_PER_TOLA);
    $masha = (int) floor($remRatti / RATTI_PER_MASHA);
    $ratti = round($remRatti - ($masha * RATTI_PER_MASHA), 2);

    if ($ratti >= RATTI_PER_MASHA) {
        $ratti = 0;
        $masha++;
    }
    if ($masha >= MASHA_PER_TOLA) {
        $masha = 0;
        $tola++;
    }

    return [
        'tola' => $tola,
        'masha' => $masha,
        'ratti' => $ratti,
        'formatted' => sprintf('%s%dT-%dM-%.1fR', $sign, $tola, $masha, $ratti),
    ];
}

/**
 * Convert Tola, Masha, Ratti to Grams
 */
function tmr_to_grams(float $tola, float $masha = 0, float $ratti = 0): float
{
    $totalRatti = ($tola * RATTI_PER_TOLA) + ($masha * RATTI_PER_MASHA) + $ratti;
    return round(($totalRatti / RATTI_PER_TOLA) * TOLA_GRAMS, 4);
}

/**
 * Calculate Kaat weight in grams given Net Weight (g) and Kaat (Ratti per Tola)
 */
function calculate_kaat_grams(float $netGrams, float $kaatRattiPerTola): float
{
    if ($netGrams <= 0 || $kaatRattiPerTola <= 0) {
        return 0.0;
    }
    $tolas = $netGrams / TOLA_GRAMS;
    $kaatRatti = $tolas * $kaatRattiPerTola;
    return round(($kaatRatti / RATTI_PER_TOLA) * TOLA_GRAMS, 4);
}

/**
 * Calculate Mazdoori (Making charges) in PKR
 */
function calculate_mazdoori(float $netGrams, string $type, float $rate): float
{
    if ($rate <= 0) {
        return 0.0;
    }
    return match ($type) {
        'per_gram' => round($netGrams * $rate, 2),
        'per_tola' => round(($netGrams / TOLA_GRAMS) * $rate, 2),
        'fixed'    => round($rate, 2),
        default    => 0.0,
    };
}

/**
 * Format PKR currency
 */
function format_pkr(float $amount): string
{
    return 'Rs. ' . number_format($amount, 0, '.', ',');
}

/**
 * Format weight in grams + TMR badge
 */
function format_weight(float $grams): string
{
    $tmr = grams_to_tmr($grams);
    return number_format($grams, 3) . ' g (' . $tmr['formatted'] . ')';
}

/**
 * Get latest daily rates (or zeros if not set)
 */
function get_latest_rates(): array
{
    $pdo = get_db();
    $stmt = $pdo->query('SELECT * FROM daily_rates ORDER BY rate_date DESC LIMIT 1');
    $row = $stmt->fetch();
    if (!$row) {
        return [
            'rate_date' => date('Y-m-d'),
            'rate_24k_tola' => 0,
            'rate_22k_tola' => 0,
            'rate_21k_tola' => 0,
            'rate_18k_tola' => 0,
            'rate_silver_tola' => 0,
        ];
    }
    return $row;
}

function get_rate_for_karat(string $karat, array $rates): float
{
    return match ($karat) {
        '24K'    => (float) ($rates['rate_24k_tola'] ?? 0),
        '22K'    => (float) ($rates['rate_22k_tola'] ?? 0),
        '21K'    => (float) ($rates['rate_21k_tola'] ?? 0),
        '18K'    => (float) ($rates['rate_18k_tola'] ?? 0),
        'Silver' => (float) ($rates['rate_silver_tola'] ?? 0),
        default  => 0.0,
    };
}

function e(?string $str): string
{
    return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('Invalid CSRF token.');
    }
}

function log_audit(string $action, string $details = ''): void
{
    try {
        $pdo = get_db();
        $stmt = $pdo->prepare('INSERT INTO audit_logs (user_id, action, details) VALUES (?, ?, ?)');
        $stmt->execute([$_SESSION['user_id'] ?? null, $action, $details]);
    } catch (Throwable $e) {
        // Ignore audit log failure
    }
}
