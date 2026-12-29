<?php
// Localhost ma diri karo email: link-ga waxaa lagu qoraa storage/reset_links.log
$token = get('token');
if (is_post()) {
    if ($token === '') {
        $user = row("SELECT id, username FROM users WHERE email=? AND status='active'", [post('email')]);
        if ($user) {
            $t = bin2hex(random_bytes(32));
            insert('password_resets', ['user_id' => $user['id'], 'token_hash' => hash('sha256', $t), 'expires_at' => date('Y-m-d H:i:s', time() + 1800), 'used' => 0]);
            file_put_contents(ROOT . '/storage/reset_links.log', "{$user['username']}: index.php?page=forgot&token=$t\n", FILE_APPEND | LOCK_EX);
        }
        flash('If that email exists, a reset link was created. Ask the administrator for it.');
        go('forgot');
    }
    $reset = row('SELECT * FROM password_resets WHERE token_hash=? AND used=0 AND expires_at>?', [hash('sha256', $token), date('Y-m-d H:i:s')]);
    $pw = (string) ($_POST['password'] ?? '');
    if (!$reset) {
        flash('This link is invalid or expired.', 'err');
    } elseif ($msg = password_error($pw)) {
        flash($msg, 'err');
    } else {
        transaction(function () use ($reset, $pw) {
            update('users', ['password_hash' => password_hash($pw, PASSWORD_DEFAULT)], (int) $reset['user_id']);
            q('UPDATE password_resets SET used=1 WHERE user_id=?', [$reset['user_id']]);
            q('DELETE FROM remember_tokens WHERE user_id=?', [$reset['user_id']]);
        });
        flash('Password updated. You can sign in.');
        go('login');
    }
}
page_start('Reset password', 'guest');
echo '<form class="auth card" method="post"><h1>Reset password</h1>';
flashes();
echo csrf();
field($token ? 'password' : 'email', $token ? ['label' => 'New password', 'type' => 'password'] : ['label' => 'Your email', 'type' => 'email']);
echo '<button class="btn block">Continue</button><p><a href="' . url('login') . '">Back to sign in</a></p></form>';
page_end();
