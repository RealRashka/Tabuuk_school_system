<?php
// Macallin/Admin: fasalka oo dhan hal mar. Arday/Waalid: diiwaankooda.
$year = current_year();
$write = can($u, 'attendance', 2);
$statuses = ['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late', 'excused' => 'Excused'];

if (!$write) {
    app_start($u, 'Attendance');
    $lines = [];
    foreach (rows("SELECT a.att_date, a.status, CONCAT(x.first_name,' ',x.last_name) name FROM attendance a JOIN enrollments en ON en.id=a.enrollment_id AND en.year_id=? JOIN students s ON s.id=en.student_id JOIN users x ON x.id=s.user_id WHERE " . student_scope($u) . ' ORDER BY a.att_date DESC, name LIMIT 100', [$year['id']]) as $r) {
        $lines[] = [e($r['att_date']), e($r['name']), badge($r['status'])];
    }
    table(['Date', 'Student', 'Status'], $lines);
    app_end();
    return;
}

$classes = visible_classes($u);
$class = (int) get('class');
$date = get('date') ?: today();
$dateError = validate_value(['type' => 'date', 'min' => $year['start_date'], 'max' => min(today(), $year['end_date'])], $date);
if (!$dateError && date('N', strtotime($date)) == 5) $dateError = 'Friday is a holiday.';
$ready = isset($classes[$class]) && !$dateError;
$list = $ready ? rows('SELECT en.id, s.admission_no, x.first_name, x.last_name, a.status FROM enrollments en JOIN students s ON s.id=en.student_id JOIN users x ON x.id=s.user_id
    LEFT JOIN attendance a ON a.enrollment_id=en.id AND a.att_date=? WHERE en.class_id=? AND en.year_id=? ORDER BY x.first_name, x.last_name', [$date, $class, $year['id']]) : [];

if (is_post()) {
    must_write($u, 'attendance');
    if (!$ready) fail(403, 'Not allowed for this class or date.');
    transaction(function () use ($list, $date, $statuses, $u) {
        foreach ($list as $r) {
            $s = $_POST['status'][$r['id']] ?? '';
            if (!is_string($s) || !isset($statuses[$s])) continue;
            q('DELETE FROM attendance WHERE enrollment_id=? AND att_date=?', [$r['id'], $date]);
            insert('attendance', ['enrollment_id' => $r['id'], 'att_date' => $date, 'status' => $s, 'marked_by' => $u['id']]);
        }
    });
    audit("marked attendance class #$class $date");
    flash('Attendance saved.');
    go('attendance', ['class' => $class, 'date' => $date]);
}

app_start($u, 'Attendance');
filter_bar('attendance', ['class' => ['label' => 'Class', 'type' => 'select', 'options' => $classes], 'date' => ['label' => 'Date', 'type' => 'date', 'max' => today()]], ['class' => $class, 'date' => $date]);
if ($dateError) echo '<p class="flash err">' . e($dateError) . '</p>';
if ($ready) {
    echo '<form method="post">' . csrf() . '<p><button type="button" class="btn ghost" data-all="present">Mark all present</button></p>';
    $lines = [];
    foreach ($list as $r) {
        $radios = '';
        foreach ($statuses as $k => $t) $radios .= '<label class="radio"><input type="radio" name="status[' . (int) $r['id'] . ']" value="' . $k . '" required' . ($r['status'] === $k ? ' checked' : '') . "> $t</label>";
        $lines[] = [e($r['admission_no']), e($r['first_name'] . ' ' . $r['last_name']), $radios];
    }
    table(['Admission no', 'Student', 'Status'], $lines);
    if ($list) echo '<button class="btn">Save attendance</button>';
    echo '</form>';
} else {
    echo '<p class="muted">Choose a class and a date.</p>';
}
app_end();
