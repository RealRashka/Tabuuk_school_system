<?php
// Diiwaangelin: account-ka IYO profile-ka (student/parent) hal mar ayaa la sameeyaa.
$fields = [
    'role'       => ['label' => 'I am a', 'type' => 'select', 'options' => ['student' => 'Student', 'parent' => 'Parent']],
    'first_name' => ['label' => 'First name', 'type' => 'name'],
    'last_name'  => ['label' => 'Last name', 'type' => 'name'],
    'sex'        => ['label' => 'Sex', 'type' => 'select', 'options' => ['male' => 'Male', 'female' => 'Female']],
    'username'   => ['label' => 'Username', 'type' => 'username'],
    'phone'      => ['label' => 'Phone', 'type' => 'phone'],
    'email'      => ['label' => 'Email', 'type' => 'email'],
    'address'    => ['label' => 'Address', 'type' => 'text'],
    'password'   => ['label' => 'Password', 'type' => 'password'],
    'date_of_birth' => ['label' => 'Date of birth (students)', 'type' => 'date', 'required' => false, 'min' => date('Y-m-d', strtotime('-25 years')), 'max' => date('Y-m-d', strtotime('-5 years'))],
    'occupation'    => ['label' => 'Occupation (parents)', 'type' => 'text', 'required' => false],
    'child_admission_no' => ['label' => "Child's admission no (parents)", 'type' => 'text', 'required' => false, 'maxlength' => 30],
];
$errors = [];
if (is_post()) {
    try {
        [$d, $errors] = validate_form($fields);
        $role = $d['role'];
        if ($role === 'student' && !$d['date_of_birth']) $errors['date_of_birth'] = 'Required for students.';
        if ($role === 'parent') {
            if (!$d['occupation']) $errors['occupation'] = 'Required for parents.';
            if (!$d['child_admission_no']) $errors['child_admission_no'] = 'Required for parents.';
        }
        $pw = (string) ($_POST['password'] ?? '');
        if ($msg = password_error($pw)) $errors['password'] = $msg;
        if (!$errors) {
            $photo = upload_photo('photo');
            transaction(function () use ($d, $role, $pw, $photo) {
                $uid = insert('users', [
                    'first_name' => $d['first_name'], 'last_name' => $d['last_name'], 'sex' => $d['sex'],
                    'username' => $d['username'], 'password_hash' => password_hash($pw, PASSWORD_DEFAULT),
                    'phone' => $d['phone'], 'email' => $d['email'], 'photo' => $photo ?? 'assets/img/avatar.svg',
                    'role' => $role, 'status' => 'pending', 'created_at' => date('Y-m-d H:i:s'),
                ]);
                if ($role === 'student') {
                    insert('students', ['user_id' => $uid, 'admission_no' => next_number('students', 'admission_no', 'STU'),
                        'date_of_birth' => $d['date_of_birth'], 'address' => $d['address'], 'admission_date' => today()]);
                } else {
                    insert('parents', ['user_id' => $uid, 'occupation' => $d['occupation'], 'address' => $d['address'], 'child_admission_no' => $d['child_admission_no']]);
                }
            });
            audit('registered (pending)', $d['username']);
            flash('Account created. The administrator must approve it before you can sign in.');
            go('login');
        }
    } catch (PDOException $ex) {
        flash(db_message($ex), 'err');
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
    }
}
page_start('Register', 'guest');
echo '<div class="wrap"><a href="index.php" class="brand dark"><img src="assets/img/logo.svg" alt="">' . e(setting('school_name', 'TABUUK')) . '</a><form class="card form" method="post" enctype="multipart/form-data"><h1 class="wide">Create your account</h1><div class="wide">';
flashes();
echo '</div>' . csrf();
foreach ($fields as $name => $f) field($name, $f, post($name), $errors[$name] ?? '');
field('photo', ['label' => 'Photo (optional)', 'type' => 'file', 'required' => false]);
echo '<div class="actions"><button class="btn">Register</button><a class="btn ghost" href="' . url('login') . '">Back to sign in</a></div></form></div>';
page_end();
