<?php
// Codsiga arday cusub: ardayga iyo aabaha/hooyada hal foom. Username/password waxaa la bixiyaa marka la ansixiyo.
$student = [
    'first_name'    => ['label' => "Student's first name", 'type' => 'name'],
    'last_name'     => ['label' => "Student's last name", 'type' => 'name'],
    'sex'           => ['label' => 'Sex', 'type' => 'select', 'options' => ['male' => 'Male', 'female' => 'Female']],
    'date_of_birth' => ['label' => 'Date of birth', 'type' => 'date', 'min' => date('Y-m-d', strtotime('-25 years')), 'max' => date('Y-m-d', strtotime('-5 years'))],
    'address'       => ['label' => 'Address', 'type' => 'title'],
];
$parent = [
    'relationship'      => ['label' => 'Father or mother?', 'type' => 'select', 'options' => ['Father' => 'Father', 'Mother' => 'Mother']],
    'parent_first_name' => ['label' => "Parent's first name", 'type' => 'name'],
    'parent_last_name'  => ['label' => "Parent's last name", 'type' => 'name'],
    'parent_phone'      => ['label' => "Parent's phone", 'type' => 'phone'],
];
$errors = [];
if (is_post()) {
    try {
        [$d, $errors] = validate_form($student + $parent);
        if (!$errors) {
            transaction(function () use ($d) {
                [$parentId] = find_or_create_parent(['first_name' => $d['parent_first_name'], 'last_name' => $d['parent_last_name'],
                    'sex' => $d['relationship'] === 'Mother' ? 'female' : 'male', 'phone' => $d['parent_phone']], 'pending');
                $admission = next_number('students', 'admission_no', 'STU');
                [$uid] = create_user(['first_name' => $d['first_name'], 'last_name' => $d['last_name'], 'sex' => $d['sex'], 'phone' => $d['parent_phone']], 'student', $admission, 'pending');
                insert('students', ['user_id' => $uid, 'admission_no' => $admission, 'date_of_birth' => $d['date_of_birth'], 'address' => $d['address'],
                    'admission_date' => today(), 'parent_id' => $parentId, 'relationship' => $d['relationship']]);
            });
            flash('Application received. The school will give you the username and password after approval.');
            go('login');
        }
    } catch (PDOException $ex) {
        flash(db_message($ex), 'err');
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
    }
}
page_start('Apply', 'guest');
echo '<div class="wrap"><a href="index.php" class="brand dark"><img src="assets/img/logo.svg" alt="">' . e(setting('school_name', 'TABUUK')) . '</a><form class="card form" method="post"><h1 class="wide">New student application</h1><div class="wide">';
flashes();
echo '</div>' . csrf() . '<h2 class="wide">Student</h2>';
foreach ($student as $name => $f) field($name, $f, post($name), $errors[$name] ?? '');
echo '<h2 class="wide">Father or mother</h2>';
foreach ($parent as $name => $f) field($name, $f, post($name), $errors[$name] ?? '');
echo '<div class="actions"><button class="btn">Send application</button><a class="btn ghost" href="' . url('login') . '">Back to sign in</a></div></form></div>';
page_end();
