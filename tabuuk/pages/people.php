<?php
// Students, Teachers, Parents: hal foom = users + profile (xog labanlaab ma jirto)
$type = $module;                               // students | teachers | parents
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
$parentList = pairs("SELECT p.id, CONCAT(x.first_name,' ',x.last_name,' · ',x.phone) FROM parents p JOIN users x ON x.id=p.user_id ORDER BY x.first_name");
$profile = match ($type) {
    'students' => [
        'date_of_birth' => ['label' => 'Date of birth', 'type' => 'date', 'min' => date('Y-m-d', strtotime('-25 years')), 'max' => date('Y-m-d', strtotime('-5 years'))],
        'class_id'      => ['label' => 'Class', 'type' => 'select', 'options' => $classes],
        'parent_id'     => ['label' => 'Parent / guardian', 'type' => 'select', 'options' => $parentList],
        'relationship'  => ['label' => 'Relationship', 'type' => 'select', 'options' => ['Father' => 'Father', 'Mother' => 'Mother', 'Guardian' => 'Guardian']],
        'address'       => ['label' => 'Address', 'type' => 'text'],
    ],
    'teachers' => [
        'qualification'  => ['label' => 'Qualification', 'type' => 'text'],
        'specialization' => ['label' => 'Specialization', 'type' => 'text'],
        'hire_date'      => ['label' => 'Hire date', 'type' => 'date', 'max' => today()],
        'address'        => ['label' => 'Address', 'type' => 'text'],
    ],
    'parents' => [
        'occupation' => ['label' => 'Occupation', 'type' => 'text'],
        'address'    => ['label' => 'Address', 'type' => 'text'],
    ],
};
$numberCol = ['students' => ['admission_no', 'STU'], 'teachers' => ['employee_no', 'TCH'], 'parents' => null][$type];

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
        if (post('delete') !== '') {
            $uid = val("SELECT user_id FROM $type WHERE id=?", [(int) post('delete')]);
            if (!$uid) fail(404, 'Record not found.');
            // Xogta taariikhda leh lama tirtiro; account-ka ayaa la xiraa
            update('users', ['status' => 'inactive'], (int) $uid);
            audit("deactivated $role #" . (int) post('delete'));
            flash('Account deactivated. Records are kept.');
            go($type);
        }
        [$a, $e1] = validate_form($account);
        [$p, $e2] = validate_form($profile);
        $errors = $e1 + $e2;
        $pw = (string) ($_POST['password'] ?? '');
        $username = post('username');
        if (!$id) {
            if ($msg = validate_value(['type' => 'username'], $username)) $errors['username'] = $msg;
            if ($msg = password_error($pw)) $errors['password'] = $msg;
        } elseif ($pw !== '' && ($msg = password_error($pw))) {
            $errors['password'] = $msg;
        }
        if (!$errors) {
            $classId = $p['class_id'] ?? null;
            unset($p['class_id']);
            transaction(function () use ($type, $role, $id, $record, $a, $p, $pw, $username, $classId, $year, $numberCol) {
                if ($pw !== '') $a['password_hash'] = password_hash($pw, PASSWORD_DEFAULT);
                if ($photo = upload_photo('photo')) $a['photo'] = $photo;
                if ($id) {
                    update('users', $a, (int) $record['user_id']);
                    update($type, $p, $id);
                    $pid = $id;
                } else {
                    $uid = insert('users', $a + ['username' => $username, 'role' => $role, 'created_at' => date('Y-m-d H:i:s')] + ['photo' => 'assets/img/avatar.svg']);
                    if ($numberCol) $p[$numberCol[0]] = next_number($type, $numberCol[0], $numberCol[1]);
                    if ($type === 'students') $p['admission_date'] = today();
                    $pid = insert($type, $p + ['user_id' => $uid]);
                }
                if ($type === 'students') {
                    $taken = (int) val('SELECT COUNT(*) FROM enrollments WHERE class_id=? AND year_id=? AND student_id<>?', [$classId, $year, $pid]);
                    if ($taken >= (int) val('SELECT capacity FROM classes WHERE id=?', [$classId])) throw new RuntimeException('This class is full.');
                    $en = row('SELECT * FROM enrollments WHERE student_id=? AND year_id=?', [$pid, $year]);
                    if ($en) update('enrollments', ['class_id' => $classId], (int) $en['id']);
                    else insert('enrollments', ['student_id' => $pid, 'class_id' => $classId, 'year_id' => $year]);
                }
            });
            audit(($id ? 'updated' : 'added') . " $role" . ($id ? " #$id" : " $username"));
            flash('Saved successfully.');
            go($type);
        }
    } catch (PDOException $ex) {
        flash(db_message($ex), 'err');
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
    }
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
$select = 's.*, x.first_name, x.last_name, x.sex, x.phone, x.username, x.status, x.photo';
if ($type === 'students') {
    $join .= " LEFT JOIN enrollments en ON en.student_id=s.id AND en.year_id=$year LEFT JOIN classes c ON c.id=en.class_id LEFT JOIN parents pa ON pa.id=s.parent_id LEFT JOIN users pu ON pu.id=pa.user_id";
    $select .= ", c.grade, c.section, CONCAT(pu.first_name,' ',pu.last_name) AS parent_name, pu.phone AS parent_phone";
    if ($classFilter) $where .= " AND en.class_id=$classFilter";
}
$headers = match ($type) {
    'students' => ['Admission no', 'Name', 'Sex', 'Class', 'Parent / Guardian', 'Status'],
    'teachers' => ['Staff no', 'Name', 'Phone', 'Specialization', 'Qualification', 'Status'],
    'parents'  => ['Name', 'Phone', 'Occupation', 'Children', 'Status'],
};
$toLine = function (array $r) use ($type) {
    $name = '<span class="person"><img src="' . e($r['photo']) . '" alt="">' . e($r['first_name'] . ' ' . $r['last_name']) . '</span>';
    return match ($type) {
        'students' => [e($r['admission_no']), $name, e(ucfirst($r['sex'])), $r['grade'] ? e("Grade {$r['grade']}-{$r['section']}") : badge('Not enrolled'),
                       $r['parent_name'] ? e($r['parent_name']) . '<br><small>' . e($r['parent_phone']) . '</small>' : badge('Not linked'), badge($r['status'])],
        'teachers' => [e($r['employee_no']), $name, e($r['phone']), e($r['specialization']), e($r['qualification']), badge($r['status'])],
        'parents'  => [$name, e($r['phone']), e($r['occupation']), e(val('SELECT COUNT(*) FROM students WHERE parent_id=?', [$r['id']])), badge($r['status'])],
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
    echo '<form class="card form" method="post" enctype="multipart/form-data" action="' . url($type, $id ? ['id' => $id] : ['new' => 1]) . '">' . csrf();
    echo '<h2 class="wide">' . ($id ? 'Edit ' : 'New ') . $role . ($id && $numberCol ? ' · ' . e($record[$numberCol[0]]) : '') . '</h2>';
    $value = fn($k, $d = '') => is_post() ? post($k) : ($record[$k] ?? $d);
    if (!$id) field('username', ['label' => 'Username', 'type' => 'username'], $value('username'), $errors['username'] ?? '');
    field('password', ['label' => $id ? 'New password (optional)' : 'Password', 'type' => 'password', 'required' => !$id], '', $errors['password'] ?? '');
    foreach ($account as $n => $f) field($n, $f, $value($n, $n === 'status' ? 'active' : ''), $errors[$n] ?? '');
    foreach ($profile as $n => $f) field($n, $f, $value($n), $errors[$n] ?? '');
    field('photo', ['label' => 'Photo (optional)', 'type' => 'file', 'required' => false]);
    echo '<div class="actions"><button class="btn">Save</button><a class="btn ghost" href="' . url($type) . '">Cancel</a></div></form>';
    if ($type === 'students' && !$parentList) echo '<p class="flash err">Add the parent first.</p>';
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
    if ($write) $line[] = '<a class="btn small" href="' . url($type, ['id' => $r['id']]) . '">Edit</a> ' . delete_button($type, (int) $r['id'], 'Deactivate');
    elseif ($type === 'students' && can($u, 'report')) $line[] = '<a class="btn small" href="' . url('report', ['student' => $r['id']]) . '">Report</a>';
    $lines[] = $line;
}
if ($write || ($type === 'students' && can($u, 'report'))) $headers[] = 'Actions';
table($headers, $lines);
pager($total, $p, 20, $type, ['s' => $search, 'class' => $classFilter]);
app_end();
