<?php
$roles = ['teacher', 'student', 'parent', 'accountant'];
if (is_post()) {
    transaction(function () use ($roles) {
        q('DELETE FROM role_permissions');
        foreach ($roles as $r) foreach (MODULES as $key => $m) {
            $max = $m[2][$r] ?? 0;
            if (!$max) continue;
            $level = max(0, min($max, (int) ($_POST['level'][$r][$key] ?? 0)));
            insert('role_permissions', ['role' => $r, 'module' => $key, 'level' => $level]);
        }
    });
    audit('changed role permissions');
    flash('Permissions saved.');
    go('permissions');
}
app_start($u, 'Permissions');
echo '<p class="muted">You can reduce access here. A role can never get more than the safe maximum.</p><form method="post">' . csrf();
$lines = [];
foreach (MODULES as $key => $m) {
    if (!$m[2]) continue;
    $line = [e($m[0])];
    foreach ($roles as $r) {
        $max = $m[2][$r] ?? 0;
        if (!$max) { $line[] = '—'; continue; }
        $current = level(['role' => $r], $key);
        $html = "<select name=\"level[$r][$key]\">";
        foreach (array_slice(['No access', 'View', 'View & edit'], 0, $max + 1) as $v => $t) $html .= "<option value=\"$v\"" . ($v === $current ? ' selected' : '') . ">$t</option>";
        $line[] = $html . '</select>';
    }
    $lines[] = $line;
}
table(['Module', 'Teacher', 'Student', 'Parent', 'Accountant'], $lines);
echo '<button class="btn">Save permissions</button></form>';
app_end();
