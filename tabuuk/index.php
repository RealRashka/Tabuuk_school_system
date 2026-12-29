<?php
// Albaabka keliya ee system-ka: index.php?page=...
require __DIR__ . '/includes/bootstrap.php';

// page => [fayl, module (null = furan ama qof kasta oo galay), login ma u baahan yahay]
$routes = [
    'home'          => ['home',          null,            false],
    'login'         => ['login',         null,            false],
    'register'      => ['register',      null,            false],
    'forgot'        => ['forgot',        null,            false],
    'logout'        => ['logout',        null,            true],
    'ping'          => ['ping',          null,            true],
    'dashboard'     => ['dashboard',     null,            true],
    'profile'       => ['profile',       null,            true],
    'students'      => ['people',        'students',      true],
    'teachers'      => ['people',        'teachers',      true],
    'parents'       => ['people',        'parents',       true],
    'users'         => ['users',         'users',         true],
    'classes'       => ['classes',       'classes',       true],
    'subjects'      => ['subjects',      'subjects',      true],
    'assignments'   => ['assignments',   'assignments',   true],
    'years'         => ['years',         'years',         true],
    'timetable'     => ['timetable',     'timetable',     true],
    'attendance'    => ['attendance',    'attendance',    true],
    'exams'         => ['exams',         'exams',         true],
    'marks'         => ['marks',         'marks',         true],
    'report'        => ['report',        'report',        true],
    'fees'          => ['fees',          'fees',          true],
    'announcements' => ['announcements', 'announcements', true],
    'settings'      => ['settings',      'settings',      true],
    'permissions'   => ['permissions',   'permissions',   true],
    'activity'      => ['activity',      'activity',      true],
];

$page = is_string($_GET['page'] ?? 'home') ? ($_GET['page'] ?? 'home') : 'home';
if (!isset($routes[$page])) {
    fail(404, 'Bogga lama helin.');
}
[$file, $module, $private] = $routes[$page];
$u = $private ? require_login() : current_user();
if ($module && !can($u, $module)) {
    fail(403, 'Fasax uma lihid boggan.');
}
require __DIR__ . "/pages/$file.php";
