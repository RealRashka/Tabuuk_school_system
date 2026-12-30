<?php
$year = (int) current_year()['id'];
$scope = student_scope($u);
app_start($u, 'Dashboard');
echo '<div class="hello card"><div><h2>Salaan, ' . e($u['first_name']) . ' 👋</h2><p class="muted">' . date('l, j F Y') . '</p></div><img src="assets/img/books.svg" alt=""></div><div class="kpis">';
$kpi = fn(string $color, string $label, $value, string $page) => print '<a class="kpi ' . $color . '" href="' . url($page) . '"><span>' . e($label) . '</span><b>' . e($value) . '</b></a>';

$students = (int) val("SELECT COUNT(*) FROM students s JOIN enrollments en ON en.student_id=s.id AND en.year_id=$year JOIN users x ON x.id=s.user_id AND x.status='active' WHERE $scope");
if (can($u, 'students')) $kpi('blue', 'Students', number_format($students), 'students');
if ($u['role'] === 'admin') {
    $kpi('teal', 'Teachers', val('SELECT COUNT(*) FROM teachers'), 'teachers');
    $kpi('purple', 'Classes', val('SELECT COUNT(*) FROM classes'), 'classes');
    $pending = val("SELECT COUNT(*) FROM users WHERE status='pending' AND role='student'");
    $kpi('orange', 'Waiting approval', $pending, 'users');
}
if (can($u, 'attendance')) {
    $a = row("SELECT COUNT(*) total, COALESCE(SUM(CASE WHEN a.status IN ('present','late') THEN 1 ELSE 0 END),0) here FROM attendance a JOIN enrollments en ON en.id=a.enrollment_id AND en.year_id=$year JOIN students s ON s.id=en.student_id WHERE $scope");
    $kpi('teal', 'Attendance rate', $a['total'] ? round($a['here'] * 100 / $a['total']) . '%' : '—', 'attendance');
}
if (can($u, 'fees')) {
    $due = (float) val("SELECT COALESCE(SUM(i.amount-i.discount),0) FROM invoices i JOIN students s ON s.id=i.student_id WHERE i.cancelled=0 AND $scope")
         - (float) val("SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN invoices i ON i.id=p.invoice_id JOIN students s ON s.id=i.student_id WHERE p.reversed=0 AND i.cancelled=0 AND $scope");
    $kpi('orange', 'Unpaid fees', money($due), 'fees');
}
echo '</div><div class="cols">';

if ($u['role'] === 'admin') {
    $byGrade = rows("SELECT c.grade, COUNT(*) n FROM enrollments en JOIN classes c ON c.id=en.class_id WHERE en.year_id=$year GROUP BY c.grade ORDER BY c.grade");
    $max = max(array_merge([1], array_column($byGrade, 'n')));
    echo '<div class="card"><h2>Students by grade</h2><div class="chart">';
    foreach ($byGrade as $g) echo '<div><b>' . (int) $g['n'] . '</b><i style="height:' . round($g['n'] * 150 / $max) . 'px"></i><span>G' . (int) $g['grade'] . '</span></div>';
    echo '</div></div>';
} elseif (can($u, 'report')) {
    echo '<div class="card"><h2>' . ($u['role'] === 'teacher' ? 'My classes' : 'My children / my class') . '</h2>';
    foreach (visible_classes($u) as $id => $name) echo '<a class="chip" href="' . url('timetable', ['class' => $id]) . '">' . e($name) . '</a> ';
    echo '</div>';
}

$audience = ['admin' => null, 'teacher' => 'teachers', 'student' => 'students', 'parent' => 'parents', 'accountant' => 'accountants'][$u['role']];
$where = $audience ? "audience IN ('all','$audience') AND publish_date<=?" : "publish_date<=?";
echo '<div class="card"><h2>📣 Notices</h2>';
if (can($u, 'announcements')) {
    foreach (rows("SELECT * FROM announcements WHERE $where ORDER BY publish_date DESC, id DESC LIMIT 4", [today()]) as $n) {
        echo '<div class="notice"><b>' . e($n['title']) . '</b><p>' . e($n['body']) . '</p></div>';
    }
}
echo '</div></div>';
app_end();
