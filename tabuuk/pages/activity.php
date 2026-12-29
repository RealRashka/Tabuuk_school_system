<?php
app_start($u, 'Activity log');
$p = max(1, (int) get('p'));
$lines = [];
foreach (rows('SELECT * FROM activity_log ORDER BY id DESC LIMIT 30 OFFSET ' . ($p - 1) * 30) as $r) {
    $lines[] = [e($r['created_at']), e($r['username']), e($r['ip']), e($r['action'])];
}
table(['Time', 'User', 'IP', 'Action'], $lines);
pager((int) val('SELECT COUNT(*) FROM activity_log'), $p, 30, 'activity', []);
app_end();
