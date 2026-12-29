<?php
if (is_post()) {
    try {
        $current = (string) ($_POST['current'] ?? '');
        $new = (string) ($_POST['password'] ?? '');
        if (!password_verify($current, $u['password_hash'])) throw new RuntimeException('Current password is wrong.');
        if ($new !== '' && ($msg = password_error($new))) throw new RuntimeException($msg);
        [$d, $errors] = validate_form(['phone' => ['type' => 'phone'], 'email' => ['type' => 'email']]);
        if ($errors) throw new RuntimeException('Enter a valid phone and email.');
        if ($photo = upload_photo('photo')) $d['photo'] = $photo;
        if ($new !== '') $d['password_hash'] = password_hash($new, PASSWORD_DEFAULT);
        update('users', $d, (int) $u['id']);
        if ($new !== '') {
            $_SESSION['fp'] = fingerprint($d['password_hash']);
            forget();
            q('DELETE FROM remember_tokens WHERE user_id=?', [$u['id']]);
        }
        audit('updated own profile');
        flash('Saved successfully.');
        go('profile');
    } catch (PDOException $ex) {
        flash(db_message($ex), 'err');
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
    }
}
app_start($u, 'My profile');
echo '<form class="card form" method="post" enctype="multipart/form-data">' . csrf();
field('phone', ['label' => 'Phone', 'type' => 'phone'], $u['phone']);
field('email', ['label' => 'Email', 'type' => 'email'], $u['email']);
field('photo', ['label' => 'Photo', 'type' => 'file', 'required' => false]);
field('current', ['label' => 'Current password', 'type' => 'password']);
field('password', ['label' => 'New password (optional)', 'type' => 'password', 'required' => false]);
echo '<div class="actions"><button class="btn">Save changes</button></div></form>';
app_end();
