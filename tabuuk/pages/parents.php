<?php
// Waalidiin: liis, wax ka beddel, tirtir. Cusub waxaa laga daraa foomka ardayga.
$fields = [
    'first_name' => ['label' => 'First name', 'type' => 'name'],
    'last_name'  => ['label' => 'Last name', 'type' => 'name'],
    'sex'        => ['label' => 'Sex', 'type' => 'select', 'options' => ['male' => 'Male', 'female' => 'Female']],
    'phone'      => ['label' => 'Phone', 'type' => 'phone'],
    'email'      => ['label' => 'Email', 'type' => 'email'],
    'status'     => ['label' => 'Account status', 'type' => 'select', 'options' => ['active' => 'Active', 'inactive' => 'Inactive', 'pending' => 'Pending']],
];
$id = (int) get('id');
$record = $id ? row("SELECT * FROM users WHERE id=? AND role='parent'", [$id]) : null;
if ($id && !$record) fail(404, 'Parent not found.');
$errors = [];
if (is_post()) {
    must_write($u, 'parents');
    try {
        if (post('delete') !== '') {
            transaction(fn() => delete_parent((int) post('delete')));
            flash('Parent deleted.');
            go('parents');
        }
        if (!$record) fail(404, 'Parent not found.');
        [$d, $errors] = validate_form($fields);
        if (!$errors) {
            if (val("SELECT COUNT(*) FROM users WHERE role='parent' AND phone=? AND id<>?", [$d['phone'], $id])) throw new RuntimeException('Another parent already uses this phone.');
            update('users', $d, $id);
            flash('Saved successfully.');
            go('parents');
        }
    } catch (PDOException $ex) {
        flash(db_message($ex), 'err');
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
    }
}
app_start($u, 'Parents');
if ($record) {
    echo '<form class="card form" method="post" action="' . url('parents', ['id' => $id]) . '">' . csrf() . '<h2 class="wide">Edit parent</h2>';
    foreach ($fields as $n => $f) field($n, $f, is_post() ? post($n) : $record[$n], $errors[$n] ?? '');
    echo '<div class="actions"><button class="btn">Save</button><a class="btn ghost" href="' . url('parents') . '">Cancel</a></div></form>';
}
$s = get('s');
$where = "role='parent'";
$params = [];
if ($s !== '') {
    $where .= " AND (CONCAT(first_name,' ',last_name) LIKE ? OR phone LIKE ? OR username LIKE ?)";
    $params = array_fill(0, 3, "%$s%");
}
echo '<div class="bar"><form method="get"><input type="hidden" name="page" value="parents"><input name="s" placeholder="Search name or phone…" value="' . e($s) . '"><button class="btn">Search</button></form></div>';
$p = max(1, (int) get('p'));
$total = (int) val("SELECT COUNT(*) FROM users WHERE $where", $params);
$lines = [];
foreach (rows("SELECT * FROM users WHERE $where ORDER BY id DESC LIMIT 20 OFFSET " . ($p - 1) * 20, $params) as $r) {
    $children = q('SELECT CONCAT(x.first_name,\' \',x.last_name) FROM students s JOIN users x ON x.id=s.user_id WHERE s.parent_id=?', [$r['id']])->fetchAll(PDO::FETCH_COLUMN);
    $lines[] = [e($r['first_name'] . ' ' . $r['last_name']), e($r['username']), e($r['phone']), implode('<br>', array_map('e', $children)) ?: '—', badge($r['status']),
        '<a class="btn small" href="' . url('parents', ['id' => $r['id']]) . '">Edit</a> ' . delete_button('parents', (int) $r['id'])];
}
table(['Name', 'Username', 'Phone', 'Children', 'Status', 'Actions'], $lines);
pager($total, $p, 20, 'parents', ['s' => $s]);
app_end();
