<?php
crud($u, [
    'route' => 'subjects', 'table' => 'subjects', 'title' => 'Subjects',
    'fields' => [
        'code' => ['label' => 'Code', 'type' => 'text', 'maxlength' => 10],
        'name' => ['label' => 'Subject name', 'type' => 'text', 'maxlength' => 60],
    ],
    'sql' => 'SELECT * FROM subjects ORDER BY name',
    'columns' => ['Code' => fn($r) => $r['code'], 'Subject' => fn($r) => $r['name']],
]);
