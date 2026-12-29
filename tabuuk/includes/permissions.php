<?php
// Module => [magaca menu-ga, icon, ugu badnaan ee role kasta heli karo (1=arag, 2=wax ka beddel)]
const MODULES = [
    'students'      => ['Students',      '🎓', ['teacher' => 1, 'accountant' => 1]],
    'teachers'      => ['Teachers',      '🧑‍🏫', []],
    'parents'       => ['Parents',       '👪', []],
    'classes'       => ['Classes',       '🏫', ['teacher' => 1]],
    'subjects'      => ['Subjects',      '📚', ['teacher' => 1]],
    'assignments'   => ['Class subjects','🧩', []],
    'timetable'     => ['Timetable',     '🗓️', ['teacher' => 1, 'student' => 1, 'parent' => 1]],
    'attendance'    => ['Attendance',    '✅', ['teacher' => 2, 'student' => 1, 'parent' => 1]],
    'exams'         => ['Exams',         '📝', ['teacher' => 1]],
    'marks'         => ['Marks entry',   '✏️', ['teacher' => 2]],
    'report'        => ['Report cards',  '📊', ['teacher' => 1, 'student' => 1, 'parent' => 1]],
    'fees'          => ['Fees & payments','💵', ['accountant' => 2, 'student' => 1, 'parent' => 1]],
    'announcements' => ['Announcements', '📣', ['teacher' => 1, 'student' => 1, 'parent' => 1, 'accountant' => 1]],
    'users'         => ['User accounts', '🔑', []],
    'years'         => ['Academic years','📆', []],
    'settings'      => ['School website','🌐', []],
    'permissions'   => ['Permissions',   '🛡️', []],
    'activity'      => ['Activity log',  '🧾', []],
];
const ROLES = ['admin' => 'Admin', 'teacher' => 'Teacher', 'student' => 'Student', 'parent' => 'Parent', 'accountant' => 'Accountant'];

function level(array $u, string $module): int
{
    if ($u['role'] === 'admin') return 2;
    static $saved = [];
    $saved[$u['role']] ??= pairs('SELECT module, level FROM role_permissions WHERE role=?', [$u['role']]);
    $max = MODULES[$module][2][$u['role']] ?? 0;
    return min($max, (int) ($saved[$u['role']][$module] ?? $max));
}

function can(?array $u, string $module, int $need = 1): bool { return $u && level($u, $module) >= $need; }

function must_write(array $u, string $module): void
{
    if (!can($u, $module, 2)) fail(403, 'Waxaad leedahay fasax aragtid keliya.');
}

// ---------- Row level security ----------
/** Shardi SQL ah oo sheegaya ardayda qofkan arki karo (alias: s = students). */
function student_scope(array $u): string
{
    $id = (int) $u['id'];
    return match ($u['role']) {
        'admin', 'accountant' => '1=1',
        'student' => "s.user_id=$id",
        'parent'  => "s.parent_id IN (SELECT id FROM parents WHERE user_id=$id)",
        'teacher' => "s.id IN (SELECT en.student_id FROM enrollments en WHERE en.year_id=" . (int) current_year()['id'] . " AND en.class_id IN (" . teacher_classes_sql($id) . "))",
        default   => '1=0',
    };
}

function teacher_classes_sql(int $userId): string
{
    return "SELECT cs.class_id FROM class_subjects cs JOIN teachers t ON t.id=cs.teacher_id WHERE t.user_id=$userId
            UNION SELECT c2.id FROM classes c2 JOIN teachers t2 ON t2.id=c2.class_teacher_id WHERE t2.user_id=$userId";
}

/** Fasallada qofkan arki karo: [id => "Grade 1-A"] */
function visible_classes(array $u): array
{
    $where = match ($u['role']) {
        'admin', 'accountant' => '1=1',
        'teacher' => 'c.id IN (' . teacher_classes_sql((int) $u['id']) . ')',
        default => 'c.id IN (SELECT en.class_id FROM enrollments en JOIN students s ON s.id=en.student_id WHERE en.year_id=' . (int) current_year()['id'] . ' AND ' . student_scope($u) . ')',
    };
    $out = [];
    foreach (rows("SELECT c.id, c.grade, c.section FROM classes c WHERE $where ORDER BY c.grade, c.section") as $c) {
        $out[$c['id']] = "Grade {$c['grade']}-{$c['section']}";
    }
    return $out;
}

/** Ardayda qofkan arki karo: [id => magac] */
function visible_students(array $u): array
{
    return pairs("SELECT s.id, CONCAT(x.first_name,' ',x.last_name,' (',s.admission_no,')') FROM students s JOIN users x ON x.id=s.user_id WHERE " . student_scope($u) . ' ORDER BY x.first_name, x.last_name');
}
