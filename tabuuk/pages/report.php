<?php
// Report card: natiijada arday, wadarta, celceliska iyo darajada fasalka
$students = visible_students($u);
$year = current_year();
$sid = (int) get('student') ?: (count($students) === 1 ? (int) array_key_first($students) : 0);
if ($sid && !isset($students[$sid])) fail(403, 'You cannot view this student.');
// Draft exam-ka waxaa arka shaqaalaha keliya
$onlyPublished = in_array($u['role'], ['student', 'parent']) ? 'AND published=1' : '';
$exams = pairs("SELECT id, name FROM exams WHERE year_id=? $onlyPublished ORDER BY exam_date DESC", [$year['id']]);
$exam = (int) get('exam') ?: (int) array_key_first($exams);
if ($exam && !isset($exams[$exam])) fail(403, 'This exam is not published.');

function grade_letter(float $p): string { return $p >= 85 ? 'A' : ($p >= 75 ? 'B' : ($p >= 65 ? 'C' : ($p >= 50 ? 'D' : 'F'))); }

app_start($u, 'Report cards');
filter_bar('report', ['student' => ['label' => 'Student', 'type' => 'select', 'options' => $students], 'exam' => ['label' => 'Exam', 'type' => 'select', 'options' => $exams]], ['student' => $sid, 'exam' => $exam]);
$en = $sid ? row('SELECT en.*, c.grade, c.section FROM enrollments en JOIN classes c ON c.id=en.class_id WHERE en.student_id=? AND en.year_id=?', [$sid, $year['id']]) : null;
if ($en && $exam) {
    $max = (float) val('SELECT max_marks FROM exams WHERE id=?', [$exam]);
    $marks = rows('SELECT s.name, m.score FROM marks m JOIN class_subjects cs ON cs.id=m.class_subject_id JOIN subjects s ON s.id=cs.subject_id WHERE m.exam_id=? AND m.enrollment_id=? ORDER BY s.name', [$exam, $en['id']]);
    $totals = rows('SELECT m.enrollment_id, SUM(m.score) total FROM marks m JOIN enrollments e ON e.id=m.enrollment_id WHERE m.exam_id=? AND e.class_id=? GROUP BY m.enrollment_id', [$exam, $en['class_id']]);
    $mine = array_sum(array_column($marks, 'score'));
    $rank = 1 + count(array_filter($totals, fn($t) => $t['total'] > $mine + 0.001));
    $avg = $marks ? $mine / (count($marks) * $max) * 100 : 0;
    $att = row("SELECT COUNT(*) total, COALESCE(SUM(CASE WHEN status IN ('present','late') THEN 1 ELSE 0 END),0) here FROM attendance WHERE enrollment_id=?", [$en['id']]);

    echo '<div class="card print"><div class="print-head"><img src="assets/img/logo.svg" alt=""><div><h2>' . e(setting('school_name')) . '</h2><p>' . e($exams[$exam]) . ' · ' . e($year['name']) . '</p></div></div>';
    echo '<p><b>' . e($students[$sid]) . '</b> · Grade ' . e($en['grade'] . '-' . $en['section']) . '</p>';
    $lines = [];
    foreach ($marks as $m) $lines[] = [e($m['name']), (float) $m['score'] . ' / ' . $max, badge(grade_letter($m['score'] / $max * 100))];
    table(['Subject', 'Marks', 'Grade'], $lines);
    if ($marks) {
        echo '<div class="summary"><span>Total<b>' . $mine . '</b></span><span>Average<b>' . round($avg, 1) . '%</b></span><span>Grade<b>' . grade_letter($avg) . '</b></span><span>Position<b>' . $rank . ' / ' . count($totals) . '</b></span><span>Attendance<b>' . ($att['total'] ? round($att['here'] * 100 / $att['total']) . '%' : '—') . '</b></span></div>';
    }
    echo '</div><button class="btn" data-print>🖨 Print</button>';
} else {
    echo '<p class="muted">Choose a student and an exam.</p>';
}
app_end();
