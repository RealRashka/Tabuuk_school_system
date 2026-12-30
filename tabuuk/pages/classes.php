<?php
$teachers = pairs("SELECT t.id, CONCAT(x.first_name,' ',x.last_name) FROM teachers t JOIN users x ON x.id=t.user_id WHERE x.status='active' ORDER BY x.first_name");
$year = (int) current_year()['id'];
$mine = implode(',', array_map('intval', array_keys(visible_classes($u)))) ?: '0';
crud($u, [
    'route' => 'classes', 'table' => 'classes', 'title' => 'Classes',
    'fields' => [
        'grade' => ['label' => 'Grade (1-12)', 'type' => 'int', 'min' => 1, 'max' => 12],
        'section' => ['label' => 'Section', 'type' => 'select', 'options' => ['A' => 'A', 'B' => 'B', 'C' => 'C', 'D' => 'D']],
        'room' => ['label' => 'Room', 'type' => 'room', 'maxlength' => 30],
        'capacity' => ['label' => 'Capacity', 'type' => 'int', 'min' => 1, 'max' => 100],
        'class_teacher_id' => ['label' => 'Class teacher', 'type' => 'select', 'options' => $teachers],
    ],
    'remove' => 'delete_class',
    'warning' => 'Delete this class, its subjects, timetable and their marks?',
    'sql' => "SELECT c.*, CONCAT(x.first_name,' ',x.last_name) teacher, (SELECT COUNT(*) FROM enrollments en WHERE en.class_id=c.id AND en.year_id=$year) students
              FROM classes c LEFT JOIN teachers t ON t.id=c.class_teacher_id LEFT JOIN users x ON x.id=t.user_id WHERE c.id IN ($mine) ORDER BY c.grade, c.section",
    'columns' => ['Class' => fn($r) => "Grade {$r['grade']}-{$r['section']}", 'Room' => fn($r) => $r['room'], 'Class teacher' => fn($r) => $r['teacher'] ?? '—', 'Students' => fn($r) => "{$r['students']} / {$r['capacity']}"],
    'check' => function (array $d, int $id) use ($year) {
        if ($id && (int) val('SELECT COUNT(*) FROM enrollments WHERE class_id=? AND year_id=?', [$id, $year]) > $d['capacity']) return 'Capacity is smaller than the students already in this class.';
        return '';
    },
]);
