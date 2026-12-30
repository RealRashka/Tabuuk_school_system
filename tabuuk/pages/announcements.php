<?php
$audiences = ['all' => 'Everyone', 'students' => 'Students', 'teachers' => 'Teachers', 'parents' => 'Parents', 'accountants' => 'Accountants'];
$mine = ['teacher' => 'teachers', 'student' => 'students', 'parent' => 'parents', 'accountant' => 'accountants'][$u['role']] ?? null;
$where = $mine ? "WHERE audience IN ('all','$mine') AND publish_date<='" . today() . "'" : '';
crud($u, [
    'route' => 'announcements', 'table' => 'announcements', 'title' => 'Announcements',
    'fields' => [
        'title' => ['label' => 'Title', 'type' => 'title', 'maxlength' => 150],
        'audience' => ['label' => 'Audience', 'type' => 'select', 'options' => $audiences],
        'publish_date' => ['label' => 'Publish date', 'type' => 'date', 'default' => today()],
        'body' => ['label' => 'Message', 'type' => 'textarea'],
    ],
    'sql' => "SELECT * FROM announcements $where ORDER BY publish_date DESC, id DESC",
    'columns' => ['Date' => fn($r) => $r['publish_date'], 'Title' => fn($r) => $r['title'], 'Message' => fn($r) => mb_strimwidth($r['body'], 0, 90, '…'), 'Audience' => fn($r) => $audiences[$r['audience']]],
]);
