<?php
// Sannad dugsiyeed + u gudbinta ardayda fasalka xiga
if (is_post() && post('action') !== '') {
    $target = (int) post('year_id');
    $year = row('SELECT * FROM academic_years WHERE id=?', [$target]);
    if (!$year) fail(404, 'Year not found.');
    if (post('action') === 'current') {
        transaction(function () use ($target) {
            q('UPDATE academic_years SET is_current=0');
            update('academic_years', ['is_current' => 1], $target);
        });
        flash("{$year['name']} is now the current year.");
    } elseif (post('action') === 'promote') {
        $from = current_year();
        if ($year['start_date'] <= $from['end_date']) {
            flash('Choose a year that starts after the current year ends.', 'err');
        } else {
            $moved = transaction(function () use ($from, $target) {
                $n = 0;
                $list = rows('SELECT en.student_id, c.grade, c.section FROM enrollments en JOIN classes c ON c.id=en.class_id WHERE en.year_id=?', [$from['id']]);
                foreach ($list as $s) {
                    $next = val('SELECT id FROM classes WHERE grade=? AND section=?', [$s['grade'] + 1, $s['section']]);
                    if ($next && !val('SELECT COUNT(*) FROM enrollments WHERE student_id=? AND year_id=?', [$s['student_id'], $target])) {
                        insert('enrollments', ['student_id' => $s['student_id'], 'class_id' => $next, 'year_id' => $target]);
                        $n++;
                    }
                }
                return $n;
            });
            flash("$moved students promoted to {$year['name']}. Grade 12 students graduate. Now set that year as current.");
        }
    }
    go('years');
}
if (get('tools')) {
    app_start($u, 'Year tools');
    $lines = [];
    foreach (rows('SELECT * FROM academic_years ORDER BY start_date') as $y) {
        $form = fn($a, $text) => '<form class="inline" method="post" action="' . url('years') . '" data-confirm="Are you sure?">' . csrf() . '<input type="hidden" name="year_id" value="' . $y['id'] . '"><input type="hidden" name="action" value="' . $a . '"><button class="btn small">' . $text . '</button></form>';
        $lines[] = [e($y['name']), $y['is_current'] ? badge('current') : $form('promote', 'Promote students into this year') . ' ' . $form('current', 'Set as current')];
    }
    table(['Year', 'Actions'], $lines);
    echo '<a class="btn ghost" href="' . url('years') . '">← Back</a>';
    app_end();
    return;
}
crud($u, [
    'extra' => '<a class="btn ghost" href="' . url('years', ['tools' => 1]) . '">Promote students / change current year</a>',
    'route' => 'years', 'table' => 'academic_years', 'title' => 'Academic years',
    'fields' => [
        'name' => ['label' => 'Name (e.g. 2027-2028)', 'type' => 'year', 'maxlength' => 9],
        'start_date' => ['label' => 'Start date', 'type' => 'date'],
        'end_date' => ['label' => 'End date', 'type' => 'date'],
    ],
    'defaults' => ['is_current' => 0],
    'remove' => 'delete_year',
    'warning' => 'Delete this academic year and its exams?',
    'sql' => 'SELECT * FROM academic_years ORDER BY start_date DESC',
    'columns' => ['Year' => fn($r) => $r['name'], 'Start' => fn($r) => $r['start_date'], 'End' => fn($r) => $r['end_date'], 'Current' => fn($r) => $r['is_current'] ? 'Yes' : 'No'],
    'check' => function (array $d) {
        if (!preg_match('/^20(\d\d)-20(\d\d)$/', $d['name'], $m) || $m[2] != $m[1] + 1) return 'Use the format 2027-2028.';
        return $d['end_date'] > $d['start_date'] ? '' : 'End date must be after the start date.';
    },
]);
