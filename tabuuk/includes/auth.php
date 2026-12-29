<?php
// Session, CSRF, login, remember me, activity log
function cookie_options(): array
{
    return ['path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])];
}

function start_session(): void
{
    ini_set('session.use_strict_mode', '1');
    session_name('tabuuk');
    session_set_cookie_params(cookie_options());
    session_start();
}

function send_security_headers(): void
{
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
}

function csrf(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function check_csrf(): void
{
    if (is_post() && !hash_equals($_SESSION['csrf'] ?? '', post('csrf'))) {
        fail(400, 'Form-ku wuu dhacay. Dib u laabo oo bogga cusboonaysii.');
    }
}

function audit(string $action, ?string $username = null): void
{
    insert('activity_log', [
        'username'   => mb_substr($username ?? $_SESSION['username'] ?? '?', 0, 60),
        'ip'         => $_SERVER['REMOTE_ADDR'] ?? '-',
        'action'     => mb_substr($action, 0, 190),
        'created_at' => date('Y-m-d H:i:s'),
    ]);
}

function fingerprint(string $hash): string
{
    return hash('sha256', $hash . ($_SERVER['HTTP_USER_AGENT'] ?? ''));
}

function sign_in(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['seen'] = time();
    $_SESSION['fp'] = fingerprint($user['password_hash']);
}

function remember_cookie(string $value, int $expires): void
{
    setcookie('tabuuk_remember', $value, cookie_options() + ['expires' => $expires]);
}

function remember(int $uid): void
{
    $selector = bin2hex(random_bytes(16));
    $token = bin2hex(random_bytes(32));
    $expires = time() + 30 * 86400;
    insert('remember_tokens', ['user_id' => $uid, 'selector' => $selector, 'token_hash' => hash('sha256', $token), 'expires_at' => date('Y-m-d H:i:s', $expires)]);
    remember_cookie("$selector:$token", $expires);
}

function forget(): void
{
    if (!empty($_COOKIE['tabuuk_remember'])) {
        q('DELETE FROM remember_tokens WHERE selector=?', [explode(':', (string) $_COOKIE['tabuuk_remember'])[0]]);
        unset($_COOKIE['tabuuk_remember']);
        remember_cookie('', 1);
    }
}

function logout(): void
{
    forget();
    $_SESSION = [];
    session_regenerate_id(true);
}

/** Qofka hadda galay, ama null. */
function current_user(): ?array
{
    // "Remember me": token hal mar la isticmaalo, kadib mid cusub
    if (empty($_SESSION['uid']) && !empty($_COOKIE['tabuuk_remember'])) {
        [$selector, $token] = array_pad(explode(':', (string) $_COOKIE['tabuuk_remember']), 2, '');
        $t = row('SELECT * FROM remember_tokens WHERE selector=? AND expires_at>?', [$selector, date('Y-m-d H:i:s')]);
        forget();
        if ($t && hash_equals($t['token_hash'], hash('sha256', $token))) {
            $user = row("SELECT * FROM users WHERE id=? AND status='active'", [$t['user_id']]);
            if ($user) {
                sign_in($user);
                remember((int) $user['id']);
            }
        }
    }
    if (empty($_SESSION['uid'])) {
        return null;
    }
    $expired = time() - $_SESSION['seen'] > IDLE && empty($_COOKIE['tabuuk_remember']);
    $user = row("SELECT * FROM users WHERE id=? AND status='active'", [$_SESSION['uid']]);
    if ($expired || !$user || !hash_equals($_SESSION['fp'], fingerprint($user['password_hash']))) {
        logout();
        if ($expired) flash('Session expired. Please sign in again.', 'err');
        return null;
    }
    $_SESSION['seen'] = time();
    return $user;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) go('login');
    header('Cache-Control: no-store');
    return $u;
}
