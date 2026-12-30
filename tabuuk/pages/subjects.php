<?php
crud($u, [
    'route' => 'subjects', 'table' => 'subjects', 'title' => 'Subjects',
    'fields' => [
        'code' => ['label' => 'Code', 'type' => 'code', 'maxlength' => 10],
        'name' => ['label' => 'Subject name', 'type' => 'title', 'maxlength' => 60],
    ],
    'remove' => 'delete_subject',
    'warning' => 'Delete this subject everywhere, including its timetable lessons and MARKS?',
    'sql' => 'SELECT * FROM subjects ORDER BY name',
    'columns' => ['Code' => fn($r) => $r['code'], 'Subject' => fn($r) => $r['name']],
]);
