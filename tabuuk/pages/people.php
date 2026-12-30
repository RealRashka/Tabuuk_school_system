<?php
// Students iyo Teachers: hal foom = users + profile (xog labanlaab ma jirto)
$type = $module;                               // students | teachers
$role = rtrim($type, 's');                     // student | teacher | parent
$year = (int) current_year()['id'];
$write = can($u, $type, 2);
$classes = visible_classes($u);

$account = [
    'first_name' => ['label' => 'First name', 'type' => 'name'],
    'last_name'  => ['label' => 'Last name', 'type' => 'name'],
    'sex'        => ['label' => 'Sex', 'type' => 'select', 'options' => ['male' => 'Male', 'female' => 'Female']],
    'phone'      => ['label' => 'Phone', 'type' => 'phone'],
    'email'      => ['label' => 'Email', 'type' => 'email'],
    'status'     => ['label' => 'Account status', 'type' => 'select', 'options' => ['active' => 'Active', 'inactive' => 'Inactive', 'pending' => 'Pending']],
];
if ($type === 'students') $account['phone'] = ['label' => 'Student phone (optional)', 'type' => 'phone', 'required' => false];
$account['email'] = ['label' => 'Email (optional)', 'type' => 'email', 'required' => false];
$isNew = !(int) get('id');
if ($isNew) unset($account['status']);
$guardian = [
    'relationship'      => ['label' => 'Father or mother?', 'type' => 'select', 'options' => ['Father' => 'Father', 'Mother' => 'Mother']],
    'parent_first_name' => ['label' => "Parent's first name", 'type' => 'name'],
    'parent_last_name'  => ['label' => "Parent's last name", 'type' => 'name'],
    'parent_phone'      => ['label' => "Parent's phone", 'type' => 'phone'],
];
$parentList = pairs("SELECT id, CONCAT(first_name,' ',last_name,' · ',phone) FROM users WHERE role='parent' ORDER BY first_name");
$profile = match ($type) {
    'students' => [
        'date_of_birth' => ['label' => 'Date of birth', 'type' => 'date', 'min' => date('Y-m-d', strtotime('-25 years')), 'max' => date('Y-m-d', strtotime('-5 years'))],
        'class_id'      => ['label' => 'Class', 'type' => 'select', 'options' => $classes],
        'parent_id'     => ['label' => 'Parent / guardian', 'type' => 'select', 'options' => $parentList],
        'relationship'  => ['label' => 'Relationship', 'type' => 'select', 'options' => ['Father' => 'Father', 'Mother' => 'Mother', 'Guardian' => 'Guardian']],
        'address'       => ['label' => 'Address', 'type' => 'title'],
    ],
    'teachers' => [
        'qualification'  => ['label' => 'Qualification', 'type' => 'title', 'maxlength' => 120],
        'specialization' => ['label' => 'Specialization', 'type' => 'title', 'maxlength' => 80],
        'hire_date'      => ['label' => 'Hire date', 'type' => 'date', 'min' => '1980-01-01', 'max' => today()],
        'address'        => ['label' => 'Address', 'type' => 'title'],
    ],
};
if ($type === 'students' && $isNew) unset($profile['parent_id'], $profile['relationship']);
$numberCol = ['students' => ['admission_no', 'STU'], 'teachers' => ['employee_no', 'TCH']][$type];

$id = (int) get('id');
$scope = $type === 'students' ? student_scope($u) : '1=1';
$record = null;
if ($id) {
    $extra = $type === 'students' ? ", (SELECT class_id FROM enrollments WHERE student_id=s.id AND year_id=$year) AS class_id" : '';
    $record = row("SELECT x.*, s.*$extra FROM $type s JOIN users x ON x.id=s.user_id WHERE s.id=? AND $scope", [$id]);
    if (!$record) fail(404, 'Record not found.');
}
$errors = [];

if (is_post()) {
    must_write($u, $type);
    try {
        if (post('remove_id') !== '') {
            $rid = (int) post('remove_id');
            $slots = transaction(fn() => $type === 'students' ? delete_student($rid) : delete_teacher($rid, (int) post('replacement'), (int) $u['id']));
            flash(ucfirst($role) . ' deleted.' . ($slots ? " $slots timetable lesson(s) became Free because the new teacher was busy." : ''));
            go($type);
        }
        [$a, $errors] = validate_form($account);
        [$p, $e2] = validate_form($profile);
        $errors += $e2;
        $g = [];
        if (!$id && $type === 'students') {
            [$g, $e3] = validate_form($guardian);
            $errors += $e3;
        }
        if (!$errors) {
            $classId = $p['class_id'] ?? null;
            unset($p['class_id']);
            $new = transaction(function () use ($type, $role, $id, $record, $a, $p, $g, $classId, $year, $numberCol) {
                $new = [];
                if (empty($a['email'])) unset($a['email']);
                if ($id) {
                    if (empty($a['phone'])) unset($a['phone']);
                    update('users', $a, (int) $record['user_id']);
                    update($type, $p, $id);
                    $pid = $id;
                } else {
                    if ($numberCol) $p[$numberCol[0]] = next_number($type, $numberCol[0], $numberCol[1]);
                    if ($g) {
                        $a['phone'] = $a['phone'] ?: $g['parent_phone'];
                        [$parentId, $parentPw] = find_or_create_parent(['first_name' => $g['parent_first_name'], 'last_name' => $g['parent_last_name'],
                            'sex' => $g['relationship'] === 'Mother' ? 'female' : 'male', 'phone' => $g['parent_phone']], 'active');
                        $p += ['parent_id' => $parentId, 'relationship' => $g['relationship'], 'admission_date' => today()];
                    }
                    [$uid, $pw] = create_user($a, $role, $type === 'students' ? $p['admission_no'] : next_username('teacher', 2));
                    $pid = insert($type, $p + ['user_id' => $uid]);
                    $new[] = [ucfirst($role), $uid, $pw];
                    if ($g && $parentPw) $new[] = ['Parent', $parentId, $parentPw];
                }
                if ($type === 'students') {
                    $taken = (int) val('SELECT COUNT(*) FROM enrollments WHERE class_id=? AND year_id=? AND student_id<>?', [$classId, $year, $pid]);
                    if ($taken >= (int) val('SELECT capacity FROM classes WHERE id=?', [$classId])) throw new RuntimeException('This class is full.');
                    $en = row('SELECT * FROM enrollments WHERE student_id=? AND year_id=?', [$pid, $year]);
                    if ($en) update('enrollments', ['class_id' => $classId], (int) $en['id']);
                    else insert('enrollments', ['student_id' => $pid, 'class_id' => $classId, 'year_id' => $year]);
                }
                return $new;
            });
            foreach ($new as [$who, $uid, $pw]) show_credentials($who, $uid, $pw);
            flash($g && count($new) === 1 ? 'Saved. This parent already has an account, so the child was linked to it.' : 'Saved successfully.');
            go($type);
        }
    } catch (PDOException $ex) {
        flash(db_message($ex), 'err');
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
    }
}

// ---------- Xaqiijinta tirtiridda ----------
$remove = (int) get('remove');
if ($remove && $write) {
    $t = row("SELECT s.*, x.first_name, x.last_name FROM $type s JOIN users x ON x.id=s.user_id WHERE s.id=?", [$remove]) ?? fail(404, 'Record not found.');
    app_start($u, 'Delete ' . $role);
    echo '<form class="card" method="post" action="' . url($type) . '">' . csrf() . '<input type="hidden" name="remove_id" value="' . $remove . '">';
    echo '<h2>Delete ' . e($t['first_name'] . ' ' . $t['last_name']) . '?</h2>';
    if ($type === 'students') {
        $count = fn($sql) => (int) val($sql, [$remove]);
        echo '<p>This permanently deletes the student account and: <b>' . $count('SELECT COUNT(*) FROM attendance a JOIN enrollments e ON e.id=a.enrollment_id WHERE e.student_id=?') . '</b> attendance, <b>'
            . $count('SELECT COUNT(*) FROM marks m JOIN enrollments e ON e.id=m.enrollment_id WHERE e.student_id=?') . '</b> marks, <b>'
            . $count('SELECT COUNT(*) FROM invoices WHERE student_id=?') . '</b> invoices and <b>'
            . $count('SELECT COUNT(*) FROM payments p JOIN invoices i ON i.id=p.invoice_id WHERE i.student_id=?') . '</b> payments. The parent is deleted too if they have no other child.</p>';
    } else {
        $load = (int) val('SELECT COUNT(*) FROM class_subjects WHERE teacher_id=?', [$remove]) + (int) val('SELECT COUNT(*) FROM classes WHERE class_teacher_id=?', [$remove]);
        if ($load) {
            echo '<p>This teacher has classes. Choose who takes them over:</p>';
            field('replacement', ['label' => 'New teacher', 'type' => 'select', 'options' => pairs("SELECT t.id, CONCAT(x.first_name,' ',x.last_name,' (',t.specialization,')') FROM teachers t JOIN users x ON x.id=t.user_id WHERE t.id<>? AND x.status='active' ORDER BY x.first_name", [$remove])]);
        } else {
            echo '<p>This teacher has no classes.</p>';
        }
    }
    echo '<p class="muted">This cannot be undone.</p><button class="btn danger">Yes, delete</button> <a class="btn ghost" href="' . url($type) . '">Cancel</a></form>';
    app_end();
    return;
}

// ---------- Liiska ----------
$search = get('s');
$classFilter = $type === 'students' ? (int) get('class') : 0;
$where = $scope;
$params = [];
if ($search !== '') {
    $cols = ["CONCAT(x.first_name,' ',x.last_name)", 'x.phone', 'x.username', 'x.email'];
    if ($numberCol) $cols[] = "s.{$numberCol[0]}";
    $where .= ' AND (' . implode(' OR ', array_map(fn($c) => "$c LIKE ?", $cols)) . ')';
    $params = array_fill(0, count($cols), "%$search%");
}
$join = "FROM $type s JOIN users x ON x.id=s.user_id";
$select = 's.*, x.first_name, x.last_name, x.sex, x.phone, x.username, x.status';
if ($type === 'students') {
    $join .= " LEFT JOIN enrollments en ON en.student_id=s.id AND en.year_id=$year LEFT JOIN classes c ON c.id=en.class_id LEFT JOIN users pu ON pu.id=s.parent_id";
    $select .= ", c.grade, c.section, CONCAT(pu.first_name,' ',pu.last_name) AS parent_name, pu.phone AS parent_phone";
    if ($classFilter) $where .= " AND en.class_id=$classFilter";
}
$headers = match ($type) {
    'students' => ['Admission no', 'Name', 'Sex', 'Class', 'Parent / Guardian', 'Status'],
    'teachers' => ['Staff no', 'Name', 'Phone', 'Specialization', 'Qualification', 'Status'],
};
$toLine = function (array $r) use ($type) {
    $name = '<span class="person">' . e($r['first_name'] . ' ' . $r['last_name']) . '</span>';
    return match ($type) {
        'students' => [e($r['admission_no']), $name, e(ucfirst($r['sex'])), $r['grade'] ? e("Grade {$r['grade']}-{$r['section']}") : badge('Not enrolled'),
                       $r['parent_name'] ? e($r['parent_name']) . '<br><small>' . e($r['parent_phone']) . '</small>' : badge('Not linked'), badge($r['status'])],
        'teachers' => [e($r['employee_no']), $name, e($r['phone']), e($r['specialization']), e($r['qualification']), badge($r['status'])],
    };
};

if (get('export')) {
    $out = [];
    foreach (rows("SELECT $select $join WHERE $where ORDER BY x.first_name", $params) as $r) {
        $out[] = array_map(fn($h) => trim(html_entity_decode(strip_tags(str_replace('<br>', ' ', $h)), ENT_QUOTES)), $toLine($r));
    }
    csv_download($type, $headers, $out);
}

app_start($u, MODULES[$type][0]);
if ($write && ($id || get('new') || is_post())) {
    echo '<form class="card form" method="post" action="' . url($type, $id ? ['id' => $id] : ['new' => 1]) . '">' . csrf();
    echo '<h2 class="wide">' . ($id ? 'Edit ' : 'New ') . $role . ($id && $numberCol ? ' · ' . e($record[$numberCol[0]]) : '') . '</h2>';
    $value = fn($k, $d = '') => is_post() ? post($k) : ($record[$k] ?? $d);
    if (!$id) echo '<p class="wide muted">Username and password are created automatically.</p>';
    foreach ($account as $n => $f) field($n, $f, $value($n, $n === 'status' ? 'active' : ''), $errors[$n] ?? '');
    foreach ($profile as $n => $f) field($n, $f, $value($n), $errors[$n] ?? '');
    if (!$id && $type === 'students') {
        echo '<h2 class="wide">Father or mother</h2>';
        foreach ($guardian as $n => $f) field($n, $f, post($n), $errors[$n] ?? '');
    }
    echo '<div class="actions"><button class="btn">Save</button><a class="btn ghost" href="' . url($type) . '">Cancel</a></div></form>';
}

echo '<div class="bar"><form method="get"><input type="hidden" name="page" value="' . e($type) . '"><input name="s" placeholder="Search name, phone, number…" value="' . e($search) . '">';
if ($type === 'students') {
    echo '<select name="class"><option value="">All classes</option>';
    foreach ($classes as $k => $t) echo "<option value=\"$k\"" . ($k == $classFilter ? ' selected' : '') . '>' . e($t) . '</option>';
    echo '</select>';
}
echo '<button class="btn">Search</button></form><div><a class="btn ghost" href="' . url($type, ['export' => 1, 's' => $search, 'class' => $classFilter]) . '">Export CSV</a> ';
if ($write) echo '<a class="btn" href="' . url($type, ['new' => 1]) . '">+ Add new</a>';
echo '</div></div>';

$p = max(1, (int) get('p'));
$total = (int) val("SELECT COUNT(*) $join WHERE $where", $params);
$lines = [];
foreach (rows("SELECT $select $join WHERE $where ORDER BY s.id DESC LIMIT 20 OFFSET " . ($p - 1) * 20, $params) as $r) {
    $line = $toLine($r);
    if ($write) $line[] = '<a class="btn small" href="' . url($type, ['id' => $r['id']]) . '">Edit</a> ' . '<a class="btn small danger" href="' . url($type, ['remove' => $r['id']]) . '">Delete</a>';
    elseif ($type === 'students' && can($u, 'report')) $line[] = '<a class="btn small" href="' . url('report', ['student' => $r['id']]) . '">Report</a>';
    $lines[] = $line;
}
if ($write || ($type === 'students' && can($u, 'report'))) $headers[] = 'Actions';
table($headers, $lines);
pager($total, $p, 20, $type, ['s' => $search, 'class' => $classFilter]);
app_end();
