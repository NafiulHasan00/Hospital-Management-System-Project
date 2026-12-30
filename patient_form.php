<?php
// FEATURE 1. The patient form, used by signup, arrival and patient_edit.

// returns what is wrong with the form, or '' when all is well
function check_patient_form()
{
    $error = '';
    if (trim($_POST['name']) === '') {
        $error .= 'Name must not be empty. ';
    }
    if (!preg_match('/^[0-9+]{6,15}$/', $_POST['phone'])) {
        $error .= 'Phone must be 6 to 15 digits. ';
    }
    if ($_POST['age'] < 1 || $_POST['age'] > 120) {
        $error .= 'Age must be between 1 and 120. ';
    }
    if (empty($_POST['gender']) || empty($_POST['blood_group'])) {
        $error .= 'Pick a gender and a blood group. ';
    }
    if (isset($_POST['password']) && strlen($_POST['password']) < 4) {
        $error .= 'Password must be at least 4 characters. ';
    }
    return $error;
}

function add_patient()
{
    run('INSERT INTO patient (full_name, age, gender, blood_group, phone_num, password)
         VALUES (?, ?, ?, ?, ?, ?)',
        [trim($_POST['name']), $_POST['age'], $_POST['gender'], $_POST['blood_group'], $_POST['phone'],
         password_hash($_POST['password'], PASSWORD_DEFAULT)]);
    return new_id();
}

// $old fills the boxes
function patient_boxes($old, $with_password = true)
{
    $groups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
    ?>
    <label>Full name <input type="text" name="name" maxlength="60" value="<?= e($old['name'] ?? '') ?>"></label>
    <label>Phone <input type="text" name="phone" value="<?= e($old['phone'] ?? '') ?>"></label>
    <label>Age <input type="number" name="age" min="1" max="120" value="<?= e($old['age'] ?? '') ?>"></label>
    <label>Gender
        <select name="gender"><?php options(['' => 'Choose', 'male' => 'Male', 'female' => 'Female'], $old['gender'] ?? ''); ?></select>
    </label>
    <label>Blood group
        <select name="blood_group"><?php options(['' => 'Choose'] + array_combine($groups, $groups), $old['blood_group'] ?? ''); ?></select>
    </label>
    <?php if ($with_password): ?>
        <label>Password <input type="password" name="password"></label>
    <?php endif;
}
