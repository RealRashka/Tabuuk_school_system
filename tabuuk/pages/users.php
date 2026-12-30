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
                'phone' => ['type' => 'phone'], 'email' => ['type' => 'email', 'required' => false],
                'role' => ['type' => 'select', 'options' => ['admin' => 1, 'accountant' => 1]],
            ]);
            if ($errors) throw new RuntimeException('Check: ' . implode(', ', array_keys($errors)));
            $role = $d['role'];
            unset($d['role']);
            [$uid, $pw] = create_user($d, $role, next_username($role));
            show_credentials(ROLES[$role], $uid, $pw);
            flash('Account created.');
        } else {
            $user = row('SELECT * FROM users WHERE id=?', [(int) post('user_id')]);
            if (!$user) fail(404, 'User not found.');
            if ($user['id'] == $u['id']) throw new RuntimeException('Use "My profile" for your own account.');
            $new = transaction(function () use ($action, $user, $year, $u) {
                $uid = (int) $user['id'];
                $new = [];
                $student = row('SELECT * FROM students WHERE user_id=?', [$uid]);
                if ($action === 'approve' && $user['status'] === 'pending' && $student) {
                    $class = row('SELECT * FROM classes WHERE id=?', [(int) post('class_id')]);
                    if (!$class) throw new RuntimeException('Choose a class for the student.');
                    if ((int) val('SELECT COUNT(*) FROM enrollments WHERE class_id=? AND year_id=?', [$class['id'], $year]) >= $class['capacity']) throw new RuntimeException('This class is full.');
                    insert('enrollments', ['student_id' => $student['id'], 'class_id' => $class['id'], 'year_id' => $year]);
                    update('users', ['status' => 'active'], $uid);
                    $new[] = ['Student', $uid, reset_password($uid)];
                    $parent = row('SELECT * FROM users WHERE id=?', [$student['parent_id']]);
                    if ($parent && $parent['status'] === 'pending') {
                        update('users', ['status' => 'active'], (int) $parent['id']);
                        $new[] = ['Parent', (int) $parent['id'], reset_password((int) $parent['id'])];
                    }
                } elseif ($action === 'reject' && $user['status'] === 'pending' && $student) {
                    delete_student((int) $student['id']);
                } elseif ($action === 'delete') {
                    if (in_array($user['role'], ['admin', 'accountant'])) delete_staff($uid, (int) $u['id']);
                    elseif ($user['role'] === 'parent') delete_parent($uid);
                    else throw new RuntimeException('Delete students and teachers from their own page.');
                } elseif ($action === 'toggle' && $user['status'] !== 'pending') {
                    update('users', ['status' => $user['status'] === 'active' ? 'inactive' : 'active'], $uid);
                } elseif ($action === 'reset' && $user['status'] !== 'pending') {
                    $new[] = [ROLES[$user['role']], $uid, reset_password($uid)];
                }
                return $new;
            });
            foreach ($new as [$who, $uid, $pw]) show_credentials($who, $uid, $pw);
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

$pending = rows("SELECT x.*, s.date_of_birth, s.relationship, CONCAT(px.first_name,' ',px.last_name,' · ',px.phone) parent, px.status parent_status
    FROM users x JOIN students s ON s.user_id=x.id LEFT JOIN users px ON px.id=s.parent_id WHERE x.status='pending' ORDER BY x.id");
if ($pending) {
    echo '<h2>New applications</h2>';
    $lines = [];
    foreach ($pending as $r) {
        $approve = '<form class="inline" method="post">' . $hidden($r['id'], 'approve') . '<select name="class_id" required><option value="">Class…</option>';
        foreach ($classes as $k => $t) $approve .= "<option value=\"$k\">" . e($t) . '</option>';
        $approve .= '</select><button class="btn small">Approve</button></form> ';
        $reject = '<form class="inline" method="post" data-confirm="Delete this application?">' . $hidden($r['id'], 'reject') . '<button class="btn small danger">Reject</button></form>';
        $note = $r['parent_status'] === 'active' ? ' (existing parent account: verify)' : '';
        $lines[] = [e($r['first_name'] . ' ' . $r['last_name']), e($r['date_of_birth']), e($r['relationship'] . ': ' . $r['parent'] . $note), $approve . $reject];
    }
    table(['Student', 'Born', 'Father / Mother', 'Action'], $lines);
}

if (get('new')) {
    echo '<form class="card form" method="post">' . csrf() . '<input type="hidden" name="action" value="create"><h2 class="wide">New staff account</h2><p class="wide muted">Username and password are created automatically.</p>';
    field('first_name', ['label' => 'First name', 'type' => 'name']);
    field('last_name', ['label' => 'Last name', 'type' => 'name']);
    field('phone', ['label' => 'Phone', 'type' => 'phone']);
    field('email', ['label' => 'Email (optional)', 'type' => 'email', 'required' => false]);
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
    $actions = $r['id'] == $u['id'] ? '<small>You</small>' : ($r['status'] === 'pending' ? '<small>Waiting approval</small>' :
        '<form class="inline" method="post">' . $hidden($r['id'], 'toggle') . '<button class="btn small ghost">' . ($r['status'] === 'active' ? 'Disable' : 'Enable') . '</button></form> ' .
        '<form class="inline" method="post" data-confirm="Create a new password for this user?">' . $hidden($r['id'], 'reset') . '<button class="btn small">New password</button></form> ' .
        (in_array($r['role'], ['student', 'teacher'])
            ? '<a class="btn small danger" href="' . url($r['role'] . 's', ['remove' => val("SELECT id FROM {$r['role']}s WHERE user_id=?", [$r['id']])]) . '">Delete</a>'
            : '<form class="inline" method="post" data-confirm="Delete this account permanently?">' . $hidden($r['id'], 'delete') . '<button class="btn small danger">Delete</button></form>'));
    $lines[] = [e($r['username']), e($r['first_name'] . ' ' . $r['last_name']), e(ROLES[$r['role']]), badge($r['status']), $actions];
}
table(['Username', 'Name', 'Role', 'Status', 'Actions'], $lines);
pager($total, $p, 20, 'users', ['s' => $s]);
app_end();
