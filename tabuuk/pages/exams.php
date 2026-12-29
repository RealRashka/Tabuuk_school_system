<?php
$years = pairs('SELECT id, name FROM academic_years ORDER BY start_date DESC');
crud($u, [
    'route' => 'exams', 'table' => 'exams', 'title' => 'Exams',
    'fields' => [
        'year_id' => ['label' => 'Academic year', 'type' => 'select', 'options' => $years],
        'name' => ['label' => 'Exam name', 'type' => 'text', 'maxlength' => 60],
        'exam_date' => ['label' => 'Date', 'type' => 'date'],
        'max_marks' => ['label' => 'Maximum marks', 'type' => 'int', 'min' => 1, 'max' => 1000],
        'published' => ['label' => 'Visible to students and parents', 'type' => 'select', 'options' => [0 => 'No (draft)', 1 => 'Yes (published)']],
    ],
    'sql' => 'SELECT e.*, y.name year_name FROM exams e JOIN academic_years y ON y.id=e.year_id ORDER BY e.exam_date DESC',
    'columns' => ['Exam' => fn($r) => $r['name'], 'Year' => fn($r) => $r['year_name'], 'Date' => fn($r) => $r['exam_date'], 'Max' => fn($r) => $r['max_marks'], 'Status' => fn($r) => $r['published'] ? 'Published' : 'Draft'],
    'check' => function (array $d, int $id) {
        $y = row('SELECT * FROM academic_years WHERE id=?', [$d['year_id']]);
        if ($d['exam_date'] < $y['start_date'] || $d['exam_date'] > $y['end_date']) return 'Exam date must be inside the academic year.';
        if ($id && (float) val('SELECT COALESCE(MAX(score),0) FROM marks WHERE exam_id=?', [$id]) > $d['max_marks']) return 'Some students already have marks above this maximum.';
        return '';
    },
]);
