<?php
// Natiijooyinka: fasal fasal, arday arday, iyo kaalinta dugsiga oo dhan
$year = current_year();
$yid = (int) $year['id'];
$exams = pairs('SELECT id, name FROM exams WHERE year_id=? ORDER BY exam_date', [$yid]);
$options = $exams;
if (count($exams) > 1) $options = ['all' => year_total_label(marked_exams($exams))] + $options;
$exam = get('exam');
if (!isset($options[$exam])) $exam = (string) array_key_first($options);
$examIds = $exam === 'all' ? marked_exams($exams) : ($exam !== '' ? [(int) $exam] : []);

// Macallinku wuxuu arkaa fasalladiisa keliya; kaalinta dugsiga admin baa arka
$classes = visible_classes($u);
$isAdmin = $u['role'] === 'admin';
$views = ['class' => 'By class'] + ($isAdmin ? ['summary' => 'Compare classes', 'school' => 'Whole school ranking'] : []);
$view = isset($views[get('view')]) ? get('view') : 'class';
$class = (int) get('class');
if ($class && !isset($classes[$class])) fail(403, 'Not your class.');
if (!$class && $view === 'class') $class = (int) array_key_first($classes);
$s = get('s');

app_start($u, 'Results & ranking');
echo '<div class="bar tabs">';
foreach ($views as $k => $label) echo '<a class="btn ' . ($k === $view ? '' : 'ghost') . '" href="' . url('results', ['view' => $k, 'exam' => $exam]) . '">' . $label . '</a>';
echo '</div>';
$fields = ['exam' => ['label' => 'Exam', 'type' => 'select', 'options' => $options]];
if ($view === 'class') $fields['class'] = ['label' => 'Class', 'type' => 'select', 'options' => $classes];
if ($view === 'school') $fields['s'] = ['label' => 'Student name or ID', 'type' => 'text', 'maxlength' => 60];
echo '<form class="bar card" method="get"><input type="hidden" name="page" value="results"><input type="hidden" name="view" value="' . e($view) . '">';
foreach ($fields as $n => $f) field($n, $f + ['required' => false], ['exam' => $exam, 'class' => $class, 's' => $s][$n]);
echo '<button class="btn">Show</button></form>';

$all = exam_results($yid, $examIds);
$student = fn(array $r) => '<a href="' . url('report', ['student' => $r['sid'], 'exam' => $exam]) . '">' . e($r['name']) . '</a><br><small class="muted">' . e($r['admission_no']) . '</small>';
$pos = fn($p) => $p === null ? '—' : '<b>' . $p . '</b>';
$num = fn($v) => (string) round((float) $v, 2);
$average = fn(array $r) => $r['mx'] > 0 ? round($r['pct'], 1) . '%' : '—';
$letter = fn(array $r) => $r['complete'] ? badge(grade_letter($r['pct'])) : '<span class="muted">incomplete</span>';
$mean = fn(array $list) => $list ? round(array_sum(array_column($list, 'pct')) / count($list), 1) . '%' : '—';

if (!$examIds) {
    echo '<p class="muted">No exams yet for this year.</p>';
} elseif ($view === 'class' && $class) {
    $mine = array_filter($all, fn($r) => (int) $r['class_id'] === $class);
    $done = array_filter($mine, fn($r) => $r['complete']);
    $subjects = rows('SELECT cs.id, sj.code, sj.name FROM class_subjects cs JOIN subjects sj ON sj.id=cs.subject_id WHERE cs.class_id=? ORDER BY cs.subject_id', [$class]);
    $score = [];
    $in = implode(',', array_map('intval', $examIds));
    foreach (rows("SELECT m.enrollment_id e, m.class_subject_id c, SUM(m.score) t FROM marks m JOIN enrollments en ON en.id=m.enrollment_id
            WHERE en.class_id=? AND en.year_id=? AND m.exam_id IN ($in) GROUP BY m.enrollment_id, m.class_subject_id", [$class, $yid]) as $m) {
        $score[$m['e']][$m['c']] = $m['t'];
    }
    echo '<div class="summary"><span>Students<b>' . count($mine) . '</b></span><span>Class average<b>' . $mean($done) . '</b></span><span>Passed (50%+)<b>' . count(array_filter($done, fn($r) => $r['pct'] >= 50)) . ' / ' . count($done) . '</b></span><span>Subjects<b>' . count($subjects) . '</b></span></div>';
    $lines = [];
    foreach ($mine as $eid => $r) {
        $line = [$pos($r['class_pos']), $student($r)];
        foreach ($subjects as $sj) $line[] = isset($score[$eid][$sj['id']]) ? $num($score[$eid][$sj['id']]) : '—';
        array_push($line, '<b>' . $num($r['total']) . '</b>', $average($r), $letter($r));
        if ($isAdmin) $line[] = $pos($r['school_pos']);
        $lines[] = $line;
    }
    $head = array_merge(['Pos', 'Student'], array_column($subjects, 'code'), ['Total', 'Average', 'Grade'], $isAdmin ? ['School pos'] : []);
    table($head, $lines);
    echo '<button class="btn" data-print>🖨 Print</button>';
} elseif ($view === 'summary') {
    $items = [];
    foreach ($classes as $cid => $name) {
        $mine = array_filter($all, fn($r) => (int) $r['class_id'] === $cid);
        $done = array_values(array_filter($mine, fn($r) => $r['complete']));
        $avg = $done ? array_sum(array_column($done, 'pct')) / count($done) : null;
        $items[] = compact('cid', 'name', 'mine', 'done', 'avg');
    }
    usort($items, fn($a, $b) => ($b['avg'] ?? -1) <=> ($a['avg'] ?? -1));
    $lines = [];
    foreach ($items as $i => $c) {
        $done = $c['done'];
        $lines[] = [$c['avg'] === null ? '—' : '<b>' . ($i + 1) . '</b>', '<a href="' . url('results', ['view' => 'class', 'exam' => $exam, 'class' => $c['cid']]) . '">' . e($c['name']) . '</a>',
            count($c['mine']), $mean($done), $done ? round($done[0]['pct'], 1) . '%' : '—', $done ? round($done[count($done) - 1]['pct'], 1) . '%' : '—',
            count(array_filter($done, fn($r) => $r['pct'] >= 50)) . ' / ' . count($done), $done ? e($done[0]['name']) : '—'];
    }
    echo '<div class="summary"><span>School average<b>' . $mean(array_filter($all, fn($r) => $r['complete'])) . '</b></span><span>Students<b>' . count($all) . '</b></span></div>';
    table(['Rank', 'Class', 'Students', 'Average', 'Highest', 'Lowest', 'Passed', 'Top student'], $lines);
    echo '<button class="btn" data-print>🖨 Print</button>';
} elseif ($view === 'school') {
    $found = $s === '' ? $all : array_filter($all, fn($r) => stripos($r['name'], $s) !== false || stripos($r['admission_no'], $s) !== false);
    $p = max(1, (int) get('p'));
    $lines = [];
    foreach (array_slice($found, ($p - 1) * 50, 50) as $r) {
        $lines[] = [$pos($r['school_pos']), $student($r), e("Grade {$r['grade']}-{$r['section']}"), $pos($r['class_pos']), $num($r['total']) . ' / ' . $num($r['mx']), $average($r), $letter($r)];
    }
    table(['School pos', 'Student', 'Class', 'Class pos', 'Total', 'Average', 'Grade'], $lines);
    pager(count($found), $p, 50, 'results', ['view' => 'school', 'exam' => $exam, 's' => $s]);
}
app_end();
