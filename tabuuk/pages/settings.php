<?php
// Qoraallada bogga hore (home page)
$fields = [
    'school_name' => ['label' => 'School name', 'maxlength' => 60],
    'motto'       => ['label' => 'Motto'],
    'hero_title'  => ['label' => 'Home page headline'],
    'hero_text'   => ['label' => 'Home page text', 'type' => 'textarea'],
    'about'       => ['label' => 'About the school', 'type' => 'textarea'],
    'address'     => ['label' => 'Address'],
    'phone'       => ['label' => 'Phone', 'type' => 'phone'],
    'email'       => ['label' => 'Email', 'type' => 'email'],
];
$errors = [];
if (is_post()) {
    [$d, $errors] = validate_form($fields);
    if (!$errors) {
        transaction(function () use ($d) {
            foreach ($d as $name => $value) {
                q('DELETE FROM settings WHERE name=?', [$name]);
                insert('settings', ['name' => $name, 'value' => $value]);
            }
        });
        audit('updated school website');
        flash('Saved successfully.');
        go('settings');
    }
}
app_start($u, 'School website');
echo '<form class="card form" method="post">' . csrf();
foreach ($fields as $n => $f) field($n, $f, is_post() ? post($n) : setting($n), $errors[$n] ?? '');
echo '<div class="actions"><button class="btn">Save</button><a class="btn ghost" href="index.php?page=home" target="_blank">View home page</a></div></form>';
app_end();
