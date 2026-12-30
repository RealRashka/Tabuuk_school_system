<?php
$years = pairs('SELECT id, name FROM academic_years ORDER BY start_date DESC');
crud($u, [
    'route' => 'exams', 'table' => 'exams', 'title' => 'Exams',
    'fields' => [
        'year_id' => ['label' => 'Academic year', 'type' => 'select', 'options' => $years],
        'name' => ['label' => 'Exam name', 'type' => 'title', 'maxlength' => 60],
        'exam_date' => ['label' => 'Date', 'type' => 'date'],
        'max_marks' => ['label' => 'Maximum marks', 'type' => 'int', 'min' => 1, 'max' => 100],
        'published' => ['label' => 'Visible to students and parents', 'type' => 'select', 'options' => [0 => 'No (draft)', 1 => 'Yes (published)']],
    ],
    'remove' => 'delete_exam',
    'warning' => 'Delete this exam and ALL its marks?',
    'sql' => 'SELECT e.*, y.name year_name FROM exams e JOIN academic_years y ON y.id=e.year_id ORDER BY e.exam_date DESC',
    'columns' => ['Exam' => fn($r) => $r['name'], 'Year' => fn($r) => $r['year_name'], 'Date' => fn($r) => $r['exam_date'], 'Max' => fn($r) => $r['max_marks'], 'Status' => fn($r) => $r['published'] ? 'Published' : 'Draft'],
    'check' => function (array $d, int $id) {
        // Sannadkii ugu badnaan 4 imtixaan, wadartooduna 100 kama badnaan karto
        $other = row('SELECT COUNT(*) n, COALESCE(SUM(max_marks),0) total FROM exams WHERE year_id=? AND id<>?', [$d['year_id'], $id]);
        if ($other['n'] >= 4) return 'A school year can have only 4 exams.';
        if ($other['total'] + $d['max_marks'] > 100) return 'All exams of the year together cannot be more than 100. Only ' . (100 - $other['total']) . ' marks are left.';
        $y = row('SELECT * FROM academic_years WHERE id=?', [$d['year_id']]);
        if ($d['exam_date'] < $y['start_date'] || $d['exam_date'] > $y['end_date']) return 'Exam date must be inside the academic year.';
        if ($id && (float) val('SELECT COALESCE(MAX(score),0) FROM marks WHERE exam_id=?', [$id]) > $d['max_marks']) return 'Some students already have marks above this maximum.';
        return '';
    },
]);
