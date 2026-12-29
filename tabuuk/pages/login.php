<?php
if ($u) go('dashboard');
if (is_post()) {
    $name = post('username');
    $password = (string) ($_POST['password'] ?? '');
    // Brute force: 5 khalad = 15 daqiiqo quful
    $key = hash('sha256', mb_strtolower($name) . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
    $try = row('SELECT * FROM login_attempts WHERE key_hash=?', [$key]);
    $recent = $try && time() - strtotime($try['last_at']) < 900;
    $user = row('SELECT * FROM users WHERE username=?', [$name]);

    if ($recent && $try['attempts'] >= 5) {
        flash('Too many attempts. Try again in 15 minutes.', 'err');
    } elseif ($user && password_verify($password, $user['password_hash'])) {
        q('DELETE FROM login_attempts WHERE key_hash=?', [$key]);
        if ($user['status'] !== 'active') {
            flash($user['status'] === 'pending' ? 'Your account is waiting for admin approval.' : 'This account is disabled.', 'err');
        } else {
            sign_in($user);
            audit('signed in');
            if (post('remember')) remember((int) $user['id']);
            go('dashboard');
        }
    } else {
        q('DELETE FROM login_attempts WHERE key_hash=?', [$key]);
        insert('login_attempts', ['key_hash' => $key, 'attempts' => $recent ? $try['attempts'] + 1 : 1, 'last_at' => date('Y-m-d H:i:s')]);
        audit('FAILED sign in', $name);
        flash('Wrong username or password.', 'err');
    }
}
page_start('Sign in', 'guest');
?>
<div class="split">
  <div class="split-art"><a href="index.php" class="brand"><img src="assets/img/logo.svg" alt=""><?= e(setting('school_name', 'TABUUK')) ?></a><img class="art" src="assets/img/classroom.svg" alt="Classroom"><p><?= e(setting('motto')) ?></p></div>
  <form class="auth card" method="post">
    <h1>Welcome back</h1>
    <?php flashes(); echo csrf(); ?>
    <label><span>Username</span><input name="username" required maxlength="60" autofocus value="<?= e(post('username')) ?>"></label>
    <label><span>Password</span><input type="password" name="password" required></label>
    <label class="check"><input type="checkbox" name="remember" value="1"> Remember me for 30 days</label>
    <button class="btn block">Sign in</button>
    <p class="muted"><a href="<?= url('register') ?>">Create account</a> · <a href="<?= url('forgot') ?>">Forgot password?</a></p>
  </form>
</div>
<?php page_end();
