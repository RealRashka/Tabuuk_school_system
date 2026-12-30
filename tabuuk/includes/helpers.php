<?php
function e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function url(string $page, array $q = []): string { return 'index.php?' . http_build_query(['page' => $page] + $q); }
function go(string $page, array $q = []): void { header('Location: ' . url($page, $q)); exit; }
function is_post(): bool { return $_SERVER['REQUEST_METHOD'] === 'POST'; }
function post(string $k): string { return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : ''; }
function get(string $k): string { return is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : ''; }
function today(): string { return date('Y-m-d'); }
function money($n): string { return '$' . number_format((float) $n, 2); }

function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'][] = [$type, $msg]; }

function fail(int $code, string $msg): void
{
    http_response_code($code);
    exit('<!doctype html><meta charset="utf-8"><link rel="stylesheet" href="assets/css/app.css"><div class="auth card"><h1>' . $code . '</h1><p>' . e($msg) . '</p><p><a href="index.php">Ku noqo bogga hore</a></p></div>');
}

function setting(string $key, string $default = ''): string
{
    return $GLOBALS['config']['school'][$key] ?? $default;
}

function current_year(): array
{
    static $y = null;
    $y ??= row('SELECT * FROM academic_years WHERE is_current=1 LIMIT 1');
    if (!$y) {
        fail(500, 'Ma jiro sannad dugsiyeed firfircoon.');
    }
    return $y;
}

/** Lambar otomaatig ah, tusaale STU-2026-0501 */
function next_number(string $table, string $column, string $prefix): string
{
    $max = 0;
    foreach (q("SELECT $column FROM $table")->fetchAll(PDO::FETCH_COLUMN) as $code) {
        $max = max($max, (int) substr($code, strrpos($code, '-') + 1));
    }
    return sprintf('%s-%s-%04d', $prefix, date('Y'), $max + 1);
}

function csv_download(string $name, array $header, array $lines): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=$name.csv");
    $out = fopen('php://output', 'w');
    fputcsv($out, $header, ',', '"', '');
    foreach ($lines as $line) {
        // ka hortag "formula injection" marka Excel lagu furo
        fputcsv($out, array_map(fn($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'$v" : $v, array_values($line)), ',', '"', '');
    }
    exit;
}
