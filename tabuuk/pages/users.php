<?php
// Accounts: ansixi diiwaangelinta, xir/fur, beddel password, samee admin/accountant
$year = (int) current_year()['id'];
$classes = visible_classes($u);
if (is_post()) {
    try {
        $action = post('action');
        if ($action === 'create') {
            [$d, $errors] = validate_form([
                'first_name' => ['type' => 'name'], 'last_name' => ['type' => 'name'],
                'sex' => ['type' => 'select', 'options' => ['male' => 1, 'female' => 1]],
                'username' => ['type' => 'username'], 'phone' => ['type' => 'phone'], 'email' => ['type' => 'email'],
                'role' => ['type' => 'select', 'options' => ['admin' => 1, 'accountant' => 1]],
            ]);
            $pw = (string) ($_POST['password'] ?? '');
            if ($errors) throw new RuntimeException('Check: ' . implode(', ', array_keys($errors)));
            if ($msg = password_error($pw)) throw new RuntimeException($msg);
            insert('users', $d + ['password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'photo' => 'assets/img/avatar.svg', 'status' => 'active', 'created_at' => date('Y-m-d H:i:s')]);
            audit("created {$d['role']} {$d['username']}");
            flash('Account created.');
        } else {
            $user = row('SELECT * FROM users WHERE id=?', [(int) post('user_id')]);
            if (!$user) fail(404, 'User not found.');
            if ($user['id'] == $u['id']) throw new RuntimeException('Use "My profile" for your own account.');
            transaction(function () use ($action, $user, $year) {
                $uid = (int) $user['id'];
                if ($action === 'approve') {
                    if ($user['role'] === 'student') {
                        $sid = (int) val('SELECT id FROM students WHERE user_id=?', [$uid]);
                        $classId = (int) post('class_id');
                        $class = row('SELECT * FROM classes WHERE id=?', [$classId]);
                        if (!$class) throw new RuntimeException('Choose a class for the student.');
                        if ((int) val('SELECT COUNT(*) FROM enrollments WHERE class_id=? AND year_id=?', [$classId, $year]) >= $class['capacity']) throw new RuntimeException('This class is full.');
                        if (!val('SELECT COUNT(*) FROM enrollments WHERE student_id=? AND year_id=?', [$sid, $year])) {
                            insert('enrollments', ['student_id' => $sid, 'class_id' => $classId, 'year_id' => $year]);
                        }
                    }
                    if ($user['role'] === 'parent') {
                        $parent = row('SELECT * FROM parents WHERE user_id=?', [$uid]);
                        $child = row('SELECT * FROM students WHERE admission_no=?', [$parent['child_admission_no']]);
                        if (!$child) throw new RuntimeException('No student has admission number ' . $parent['child_admission_no'] . '.');
                        update('students', ['parent_id' => $parent['id'], 'relationship' => 'Guardian'], (int) $child['id']);
                    }
                    update('users', ['status' => 'active'], $uid);
                } elseif ($action === 'toggle') {
                    update('users', ['status' => $user['status'] === 'active' ? 'inactive' : 'active'], $uid);
                } elseif ($action === 'reset') {
                    if ($msg = password_error((string) ($_POST['password'] ?? ''))) throw new RuntimeException($msg);
                    update('users', ['password_hash' => password_hash($_POST['password'], PASSWORD_DEFAULT)], $uid);
                    q('DELETE FROM remember_tokens WHERE user_id=?', [$uid]);
                }
            });
            audit("$action user {$user['username']}");
            flash('Done.');
        }
    } catch (PDOException $ex) {
        flash(db_message($ex), 'err');
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
    }
    go('users', ['s' => get('s'), 'p' => get('p')]);
}
app_start($u, 'User accounts');
$hidden = fn($id, $action) => csrf() . '<input type="hidden" name="user_id" value="' . (int) $id . '"><input type="hidden" name="action" value="' . $action . '">';

$pending = rows("SELECT * FROM users WHERE status='pending' ORDER BY id");
if ($pending) {
    echo '<h2>Waiting for approval</h2>';
    $lines = [];
    foreach ($pending as $r) {
        $form = '<form class="inline" method="post">' . $hidden($r['id'], 'approve');
        $info = '';
        if ($r['role'] === 'student') {
            $form .= '<select name="class_id" required><option value="">Class…</option>';
            foreach ($classes as $k => $t) $form .= "<option value=\"$k\">" . e($t) . '</option>';
            $form .= '</select> ';
            $info = 'Born ' . val('SELECT date_of_birth FROM students WHERE user_id=?', [$r['id']]);
        } elseif ($r['role'] === 'parent') {
            $no = val('SELECT child_admission_no FROM parents WHERE user_id=?', [$r['id']]);
            $child = val('SELECT CONCAT(x.first_name,\' \',x.last_name) FROM students s JOIN users x ON x.id=s.user_id WHERE s.admission_no=?', [$no]);
            $linked = val('SELECT CONCAT(x.first_name,\' \',x.last_name,\' \',x.phone) FROM students s JOIN parents p ON p.id=s.parent_id JOIN users x ON x.id=p.user_id WHERE s.admission_no=?', [$no]);
            $info = "Child: $no " . ($child ?: '(not found)') . ($linked ? " · WARNING: already linked to $linked, approving replaces that link" : '');
        }
        $lines[] = [e($r['first_name'] . ' ' . $r['last_name']), e(ROLES[$r['role']]), e($r['phone']), e($info), $form . '<button class="btn small">Approve</button></form>'];
    }
    table(['Name', 'Role', 'Phone', 'Details (verify before approving)', 'Action'], $lines);
}

if (get('new')) {
    echo '<form class="card form" method="post">' . csrf() . '<input type="hidden" name="action" value="create"><h2 class="wide">New staff account (teachers, students and parents have their own pages)</h2>';
    foreach (['first_name' => ['First name', 'name'], 'last_name' => ['Last name', 'name'], 'username' => ['Username', 'username'], 'phone' => ['Phone', 'phone'], 'email' => ['Email', 'email'], 'password' => ['Password', 'password']] as $n => [$l, $t]) field($n, ['label' => $l, 'type' => $t]);
    field('sex', ['label' => 'Sex', 'type' => 'select', 'options' => ['male' => 'Male', 'female' => 'Female']]);
    field('role', ['label' => 'Role', 'type' => 'select', 'options' => ['admin' => 'Admin', 'accountant' => 'Accountant']]);
    echo '<div class="actions"><button class="btn">Create</button><a class="btn ghost" href="' . url('users') . '">Cancel</a></div></form>';
}

$s = get('s');
$where = '1=1';
$params = [];
if ($s !== '') {
    $where = "(username LIKE ? OR CONCAT(first_name,' ',last_name) LIKE ? OR role LIKE ?)";
    $params = array_fill(0, 3, "%$s%");
}
echo '<div class="bar"><form method="get"><input type="hidden" name="page" value="users"><input name="s" placeholder="Search…" value="' . e($s) . '"><button class="btn">Search</button></form><a class="btn" href="' . url('users', ['new' => 1]) . '">+ Staff account</a></div>';
$p = max(1, (int) get('p'));
$total = (int) val("SELECT COUNT(*) FROM users WHERE $where", $params);
$lines = [];
foreach (rows("SELECT * FROM users WHERE $where ORDER BY id LIMIT 20 OFFSET " . ($p - 1) * 20, $params) as $r) {
    $actions = $r['id'] == $u['id'] ? '<small>You</small>' :
        '<form class="inline" method="post">' . $hidden($r['id'], 'toggle') . '<button class="btn small ghost">' . ($r['status'] === 'active' ? 'Disable' : 'Enable') . '</button></form> ' .
        '<form class="inline" method="post">' . $hidden($r['id'], 'reset') . '<input type="password" name="password" placeholder="New password" minlength="8" required><button class="btn small">Reset</button></form>';
    $lines[] = [e($r['username']), e($r['first_name'] . ' ' . $r['last_name']), e(ROLES[$r['role']]), badge($r['status']), $actions];
}
table(['Username', 'Name', 'Role', 'Status', 'Actions'], $lines);
pager($total, $p, 20, 'users', ['s' => $s]);
app_end();
