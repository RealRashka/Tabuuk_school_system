<?php
// Report card: natiijada arday, wadarta, celceliska iyo darajada fasalka
$students = visible_students($u);
$year = current_year();
$sid = (int) get('student') ?: (count($students) === 1 ? (int) array_key_first($students) : 0);
if ($sid && !isset($students[$sid])) fail(403, 'You cannot view this student.');
// Draft exam-ka waxaa arka shaqaalaha keliya
$onlyPublished = in_array($u['role'], ['student', 'parent']) ? 'AND published=1' : '';
$exams = pairs("SELECT id, name FROM exams WHERE year_id=? $onlyPublished ORDER BY exam_date", [$year['id']]);
$options = count($exams) > 1 ? ['all' => year_total_label(marked_exams($exams))] + $exams : $exams;
$exam = get('exam');
if ($exam !== '' && !isset($options[$exam])) fail(403, 'This exam is not published.');
if ($exam === '') $exam = (string) array_key_first($options);
$examIds = $exam === 'all' ? marked_exams($exams) : ($exam !== '' ? [(int) $exam] : []);

app_start($u, 'Report cards');
filter_bar('report', ['student' => ['label' => 'Student', 'type' => 'select', 'options' => $students], 'exam' => ['label' => 'Exam', 'type' => 'select', 'options' => $options]], ['student' => $sid, 'exam' => $exam]);
$en = $sid ? row('SELECT en.*, c.grade, c.section FROM enrollments en JOIN classes c ON c.id=en.class_id WHERE en.student_id=? AND en.year_id=?', [$sid, $year['id']]) : null;
if ($en && $examIds) {
    $in = implode(',', array_map('intval', $examIds));
    $max = pairs("SELECT id, max_marks FROM exams WHERE id IN ($in)");
    $score = [];
    foreach (rows("SELECT sj.id, sj.name, m.exam_id, m.score FROM marks m JOIN class_subjects cs ON cs.id=m.class_subject_id JOIN subjects sj ON sj.id=cs.subject_id WHERE m.enrollment_id=? AND m.exam_id IN ($in) ORDER BY sj.id", [$en['id']]) as $m) {
        $score[$m['name']][$m['exam_id']] = (float) $m['score'];
    }
    $all = exam_results((int) $year['id'], $examIds);
    $mine = $all[$en['id']] ?? null;
    $classSize = count(array_filter($all, fn($r) => $r['complete'] && $r['class_id'] == $en['class_id']));
    $schoolSize = count(array_filter($all, fn($r) => $r['complete']));
    $att = row("SELECT COUNT(*) total, COALESCE(SUM(CASE WHEN status IN ('present','late') THEN 1 ELSE 0 END),0) here FROM attendance WHERE enrollment_id=?", [$en['id']]);

    echo '<div class="card print"><div class="print-head"><img src="assets/img/logo.svg" alt=""><div><h2>' . e(setting('school_name')) . '</h2><p>' . e($options[$exam]) . ' · ' . e($year['name']) . '</p></div></div>';
    echo '<p><b>' . e($students[$sid]) . '</b> · Grade ' . e($en['grade'] . '-' . $en['section']) . '</p>';
    $lines = [];
    foreach ($score as $subject => $by) {
        $line = [e($subject)];
        $got = $of = 0;
        foreach ($examIds as $id) {
            $line[] = isset($by[$id]) ? (count($examIds) > 1 ? $by[$id] : $by[$id] . ' / ' . (float) $max[$id]) : '—';
            if (isset($by[$id])) { $got += $by[$id]; $of += $max[$id]; }
        }
        if (count($examIds) > 1) $line[] = '<b>' . $got . ' / ' . $of . '</b>';
        $line[] = badge(grade_letter($got / $of * 100));
        $lines[] = $line;
    }
    $head = ['Subject'];
    foreach ($examIds as $id) $head[] = count($examIds) > 1 ? $exams[$id] . ' (' . (float) $max[$id] . ')' : 'Marks';
    if (count($examIds) > 1) $head[] = 'Total';
    $head[] = 'Grade';
    table($head, $lines);
    if ($score && $mine) {
        $rank = fn($p, $n) => $p === null ? '—' : $p . ' / ' . $n;
        echo '<div class="summary"><span>Total<b>' . round((float) $mine['total'], 2) . ' / ' . (float) $mine['mx'] . '</b></span><span>Average<b>' . round($mine['pct'], 1) . '%</b></span><span>Grade<b>' . grade_letter($mine['pct']) . '</b></span><span>Class position<b>' . $rank($mine['class_pos'], $classSize) . '</b></span><span>School position<b>' . $rank($mine['school_pos'], $schoolSize) . '</b></span><span>Attendance<b>' . ($att['total'] ? round($att['here'] * 100 / $att['total']) . '%' : '—') . '</b></span></div>';
    }
    echo '</div><button class="btn" data-print>🖨 Print</button>';
} else {
    echo '<p class="muted">Choose a student and an exam.</p>';
}
app_end();
