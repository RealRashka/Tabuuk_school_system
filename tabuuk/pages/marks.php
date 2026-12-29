<?php
// Gelinta buundooyinka: hal fasal, hal maaddo, hal mar
$year = current_year();
$exams = pairs('SELECT id, name FROM exams WHERE year_id=? ORDER BY exam_date DESC', [$year['id']]);
$mine = $u['role'] === 'teacher' ? 'AND t.user_id=' . (int) $u['id'] : '';
$subjects = [];
foreach (rows("SELECT cs.id, c.grade, c.section, s.name FROM class_subjects cs JOIN classes c ON c.id=cs.class_id JOIN subjects s ON s.id=cs.subject_id JOIN teachers t ON t.id=cs.teacher_id WHERE 1=1 $mine ORDER BY c.grade, c.section, s.name") as $r) {
    $subjects[$r['id']] = "Grade {$r['grade']}-{$r['section']} · {$r['name']}";
}
$exam = (int) get('exam');
$cs = (int) get('subject');
$ready = isset($exams[$exam], $subjects[$cs]);
$list = [];
$max = 0;
if ($ready) {
    $max = (float) val('SELECT max_marks FROM exams WHERE id=?', [$exam]);
    $list = rows("SELECT en.id, s.admission_no, x.first_name, x.last_name, m.score FROM class_subjects cs
        JOIN enrollments en ON en.class_id=cs.class_id AND en.year_id=? JOIN students s ON s.id=en.student_id JOIN users x ON x.id=s.user_id
        LEFT JOIN marks m ON m.enrollment_id=en.id AND m.class_subject_id=cs.id AND m.exam_id=? WHERE cs.id=? ORDER BY x.first_name, x.last_name", [$year['id'], $exam, $cs]);
}
if (is_post()) {
    must_write($u, 'marks');
    if (!$ready) fail(403, 'Not your class.');
    try {
        transaction(function () use ($list, $max, $exam, $cs, $u) {
            foreach ($list as $r) {
                $score = trim((string) ($_POST['score'][$r['id']] ?? ''));
                if ($score !== '' && (!is_numeric($score) || $score < 0 || $score > $max)) {
                    throw new RuntimeException("{$r['first_name']} {$r['last_name']}: marks must be 0 to $max.");
                }
                q('DELETE FROM marks WHERE exam_id=? AND class_subject_id=? AND enrollment_id=?', [$exam, $cs, $r['id']]);
                if ($score !== '') insert('marks', ['exam_id' => $exam, 'class_subject_id' => $cs, 'enrollment_id' => $r['id'], 'score' => round((float) $score, 2), 'entered_by' => $u['id']]);
            }
        });
        audit("entered marks exam #$exam class-subject #$cs");
        flash('Marks saved.');
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
    }
    go('marks', ['exam' => $exam, 'subject' => $cs]);
}
app_start($u, 'Marks entry');
filter_bar('marks', ['exam' => ['label' => 'Exam', 'type' => 'select', 'options' => $exams], 'subject' => ['label' => 'Class & subject', 'type' => 'select', 'options' => $subjects]], ['exam' => $exam, 'subject' => $cs]);
if ($ready) {
    $write = can($u, 'marks', 2);
    echo '<form method="post">' . csrf();
    $lines = [];
    foreach ($list as $r) {
        $lines[] = [e($r['admission_no']), e($r['first_name'] . ' ' . $r['last_name']),
            '<input class="score" type="number" step="0.01" min="0" max="' . $max . '" name="score[' . (int) $r['id'] . ']" value="' . ($r['score'] === null ? '' : (float) $r['score']) . '"' . ($write ? '' : ' disabled') . '>'];
    }
    table(['Admission no', 'Student', "Marks (out of $max)"], $lines);
    if ($write && $list) echo '<button class="btn">Save marks</button>';
    echo '</form>';
} else {
    echo '<p class="muted">Choose an exam and a class subject.</p>';
}
app_end();
