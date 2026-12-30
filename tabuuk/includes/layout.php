<?php
function page_start(string $title, string $bodyClass = ''): void
{
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>' . e($title) . ' | ' . e(setting('school_name', 'TABUUK')) . '</title><link rel="icon" href="assets/img/logo.svg"><link rel="stylesheet" href="assets/css/app.css"></head>';
    echo '<body class="' . e($bodyClass) . '">';
}

function page_end(): void { echo '<script src="assets/js/app.js"></script></body></html>'; }

function flashes(): void
{
    foreach ($_SESSION['flash'] ?? [] as [$type, $msg]) echo '<p class="flash ' . e($type) . '">' . e($msg) . '</p>';
    unset($_SESSION['flash']);
}

/** Qaabka bogagga gudaha: sidebar + header. */
function app_start(array $u, string $title): void
{
    page_start($title, 'app');
    $now = get('page');
    $link = fn($page, $icon, $text) => print '<a href="' . url($page) . '"' . ($now === $page ? ' class="on"' : '') . "><span>$icon</span>$text</a>";
    echo '<input type="checkbox" id="menu" hidden><aside><a class="brand" href="index.php"><img src="assets/img/logo.svg" alt="">' . e(setting('school_name', 'TABUUK')) . '</a><div class="links">';
    $link('dashboard', '🏠', 'Dashboard');
    foreach (MODULES as $key => [$text, $icon]) if (can($u, $key)) $link($key, $icon, $text);
    echo '</div><form method="post" action="' . url('logout') . '">' . csrf() . '<button class="btn block">Log out</button></form></aside>';
    echo '<main><header><label for="menu" class="burger">☰</label><h1>' . e($title) . '</h1><a class="who" href="' . url('profile') . '"><i>' . e(mb_substr($u['first_name'], 0, 1)) . '</i><span>' . e($u['first_name'] . ' ' . $u['last_name']) . '<small>' . e(ROLES[$u['role']]) . ' · ' . e(current_year()['name']) . '</small></span></a></header><section class="content">';
    flashes();
    credentials();
}

/** Username/password cusub: hal mar ayaa la tusaa. */
function credentials(): void
{
    if (empty($_SESSION['credentials'])) return;
    echo '<div class="card print"><h2>New login details</h2><p class="muted">Print or copy them now. Passwords are shown only once.</p>';
    $lines = [];
    foreach ($_SESSION['credentials'] as [$who, $name, $username, $password]) $lines[] = [e($who), e($name), '<b>' . e($username) . '</b>', '<code>' . e($password) . '</code>'];
    table(['Role', 'Name', 'Username', 'Password'], $lines);
    echo '<button class="btn" data-print>🖨 Print</button></div>';
    unset($_SESSION['credentials']);
}

function app_end(): void { echo '</section></main>'; page_end(); }

/** Hal input oo leh label iyo fariin khalad. */
function field(string $name, array $f, $value = '', string $error = ''): void
{
    $type = $f['type'] ?? 'text';
    $req = ($f['required'] ?? true) ? ' required' : '';
    echo '<label' . ($type === 'textarea' ? ' class="wide"' : '') . '><span>' . e($f['label']) . '</span>';
    if ($type === 'select') {
        echo "<select name=\"$name\"$req><option value=\"\">— Select —</option>";
        foreach ($f['options'] as $k => $t) echo '<option value="' . e($k) . '"' . ((string) $k === (string) $value ? ' selected' : '') . '>' . e($t) . '</option>';
        echo '</select>';
    } elseif ($type === 'textarea') {
        echo "<textarea name=\"$name\" rows=\"4\"$req>" . e($value) . '</textarea>';
    } else {
        $attr = match ($type) {
            'email' => 'type="email"',
            'password' => 'type="password" autocomplete="new-password" minlength="8"',
            'date' => 'type="date"',
            'int' => 'type="number" step="1"',
            'money' => 'type="number" step="0.01"',
            'phone' => 'type="tel" inputmode="tel" data-only="phone" maxlength="16" pattern="\+?[0-9]{7,15}" title="Numbers only, 7 to 15 digits"',
            'name' => 'type="text" data-only="name" minlength="2" maxlength="60" title="Letters only"',
            'admission' => 'type="text" maxlength="20" placeholder="STU-2026-0001"',
            default => 'type="text" maxlength="' . (int) ($f['maxlength'] ?? 190) . '"',
        };
        foreach (['min', 'max'] as $k) if (isset($f[$k])) $attr .= " $k=\"" . e($f[$k]) . '"';
        echo "<input $attr name=\"$name\" value=\"" . ($type === 'password' ? '' : e($value)) . "\"$req>";
    }
    if ($error) echo '<small class="err">' . e($error) . '</small>';
    echo '</label>';
}

/** Jadwal: $headers = ['Name', ...], $lines = [[html, ...], ...]  (HTML-ka hore ha loo e() gareeyo) */
function table(array $headers, array $lines): void
{
    echo '<div class="card scroll"><table><thead><tr>';
    foreach ($headers as $h) echo '<th>' . e($h) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($lines as $line) echo '<tr><td>' . implode('</td><td>', $line) . '</td></tr>';
    if (!$lines) echo '<tr><td colspan="' . count($headers) . '" class="empty">No records found.</td></tr>';
    echo '</tbody></table></div>';
}

function pager(int $total, int $page, int $size, string $route, array $q): void
{
    $pages = max(1, (int) ceil($total / $size));
    echo '<div class="pager">';
    if ($page > 1) echo '<a class="btn ghost" href="' . url($route, $q + ['p' => $page - 1]) . '">← Previous</a>';
    echo "<span>Page $page of $pages · $total records</span>";
    if ($page < $pages) echo '<a class="btn ghost" href="' . url($route, $q + ['p' => $page + 1]) . '">Next →</a>';
    echo '</div>';
}

/** Foom yar oo GET ah oo dooro wax (class, exam, taariikh). */
function filter_bar(string $route, array $fields, array $values): void
{
    echo '<form class="bar card" method="get"><input type="hidden" name="page" value="' . e($route) . '">';
    foreach ($fields as $name => $f) field($name, $f + ['required' => false], $values[$name] ?? '');
    echo '<button class="btn">Show</button></form>';
}

function badge(string $text): string
{
    return '<span class="badge ' . e(preg_replace('/[^a-z]/', '', strtolower($text))) . '">' . e($text) . '</span>';
}

function delete_button(string $route, int $id, string $label = 'Delete', string $warning = 'Are you sure?'): string
{
    return '<form class="inline" method="post" action="' . url($route) . '" data-confirm="' . e($warning) . '">' . csrf() . '<input type="hidden" name="delete" value="' . $id . '"><button class="btn small danger">' . $label . '</button></form>';
}
