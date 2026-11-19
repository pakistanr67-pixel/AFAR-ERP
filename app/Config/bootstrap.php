<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Muscat');

const BASE_PATH = __DIR__ . '/../../';

$vendorAutoload = BASE_PATH . 'vendor/autoload.php';
if (file_exists($vendorAutoload)) {
    require_once $vendorAutoload;
}

function env(string $key, ?string $default = null): ?string
{
    static $loaded = false;
    static $vars = [];

    if (!$loaded) {
        $envPath = BASE_PATH . '.env';
        if (!file_exists($envPath)) {
            $envPath = BASE_PATH . '.env.example';
        }

        if (file_exists($envPath)) {
            $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
                    continue;
                }

                [$k, $v] = explode('=', $line, 2);
                $vars[trim($k)] = trim($v);
            }
        }

        $loaded = true;
    }

    return $vars[$key] ?? $default;
}

function app_url(): string
{
    return rtrim((string)env('APP_URL', 'http://localhost'), '/');
}

function app_base_path(): string
{
    $path = parse_url(app_url(), PHP_URL_PATH) ?: '';
    $normalized = '/' . trim($path, '/');
    return $normalized === '/' ? '' : $normalized;
}

function url(string $path = '/'): string
{
    $base = app_base_path();

    if ($path === '' || $path === '/') {
        return $base !== '' ? $base : '/';
    }

    $normalized = '/' . ltrim($path, '/');
    return ($base !== '' ? $base : '') . $normalized;
}

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = BASE_PATH . 'app/' . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ── CSRF Token ─────────────────────────────────────────── */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

function csrf_validate(?string $token): bool
{
    if ($token === null || $token === '') {
        return false;
    }
    return hash_equals(csrf_token(), $token);
}

/* ── Shared status labels (single source of truth) ──────── */
/**
 * Canonical, user-facing label for an activity status.
 *
 * Every screen (dashboards, record lists, drill-downs, detail pages) reads the
 * workflow state through this helper so the same status never shows up under
 * two different names.
 */
function status_label(string $status): string
{
    return match ($status) {
        'draft' => 'Draft',
        'submitted' => 'Submitted',
        'hod_approved' => 'HODiv Approved',
        'admin_approved' => 'Final Approved',
        'rejected' => 'Revision Requested',
        default => ucwords(str_replace('_', ' ', $status)),
    };
}

/**
 * All workflow states in display order, for filters and legends.
 *
 * @return array<int, string>
 */
function status_options(): array
{
    return ['draft', 'submitted', 'hod_approved', 'admin_approved', 'rejected'];
}

function ost_date(string $datetime, string $format = 'M j, Y g:i A'): string
{
    if ($datetime === '' || $datetime === '0000-00-00 00:00:00') {
        return 'N/A';
    }
    $ts = strtotime($datetime);
    return $ts !== false ? date($format, $ts) : $datetime;
}

function ost_time_ago(string $datetime): string
{
    if ($datetime === '' || $datetime === '0000-00-00 00:00:00') {
        return '';
    }
    $ts = strtotime($datetime);
    if ($ts === false) return '';
    $diff = time() - $ts;
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    return floor($diff / 86400) . 'd ago';
}

/* ── Session Timeout (30 minutes idle) ──────────────────── */
function session_idle_timeout(int $minutes = 30): void
{
    $now = time();
    $last = $_SESSION['last_activity'] ?? 0;

    if ($last > 0 && ($now - $last) > $minutes * 60) {
        $_SESSION = [];
        session_destroy();
        header('Location: ' . url('/login') . '?timeout=1');
        exit;
    }

    $_SESSION['last_activity'] = $now;
}
