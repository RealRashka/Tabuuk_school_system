<?php
// Maaddo kasta: fasalkee, macallinkee, imisa xiso toddobaadkii
crud($u, [
    'route' => 'assignments', 'table' => 'class_subjects', 'title' => 'Class subjects',
    'fields' => [
        'class_id' => ['label' => 'Class', 'type' => 'select', 'options' => visible_classes($u)],
        'subject_id' => ['label' => 'Subject', 'type' => 'select', 'options' => pairs('SELECT id, name FROM subjects ORDER BY name')],
        'teacher_id' => ['label' => 'Teacher', 'type' => 'select', 'options' => pairs("SELECT t.id, CONCAT(x.first_name,' ',x.last_name,' (',t.specialization,')') FROM teachers t JOIN users x ON x.id=t.user_id WHERE x.status='active' ORDER BY x.first_name")],
        'periods' => ['label' => 'Periods per week', 'type' => 'int', 'min' => 1, 'max' => 10],
    ],
    'remove' => 'delete_assignment',
    'warning' => 'Delete this class subject, its timetable lessons and MARKS?',
    'sql' => "SELECT cs.*, c.grade, c.section, s.name subject, CONCAT(x.first_name,' ',x.last_name) teacher FROM class_subjects cs
              JOIN classes c ON c.id=cs.class_id JOIN subjects s ON s.id=cs.subject_id JOIN teachers t ON t.id=cs.teacher_id JOIN users x ON x.id=t.user_id ORDER BY c.grade, c.section, s.name",
    'columns' => ['Class' => fn($r) => "Grade {$r['grade']}-{$r['section']}", 'Subject' => fn($r) => $r['subject'], 'Teacher' => fn($r) => $r['teacher'], 'Periods' => fn($r) => $r['periods']],
    'check' => function (array $d, int $id) {
        // Grade 1-8: ugu badnaan 8 maaddo; Grade 9-12: 12
        $grade = (int) val('SELECT grade FROM classes WHERE id=?', [$d['class_id']]);
        $limit = $grade <= 8 ? 8 : 12;
        if ((int) val('SELECT COUNT(*) FROM class_subjects WHERE class_id=? AND id<>?', [$d['class_id'], $id]) >= $limit) {
            return "Grade $grade can take only $limit subjects.";
        }
        // Macallinka cusub ma qaban karo haddii jadwalka uu isku dhacayo
        if ($id && val('SELECT COUNT(*) FROM timetable a JOIN timetable b ON a.day_no=b.day_no AND a.period_no=b.period_no JOIN class_subjects c ON c.id=b.class_subject_id WHERE a.class_subject_id=? AND b.class_subject_id<>? AND c.teacher_id=?', [$id, $id, $d['teacher_id']])) {
            return 'This teacher is already teaching at the same time in the timetable.';
        }
        return '';
    },
]);
