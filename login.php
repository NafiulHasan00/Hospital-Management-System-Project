<?php
// LOGIN. Patients are in the `patient` table, doctors and staff in `user`.

require 'auth.php';
$error = '';

if ($_POST) {
    if ($_POST['role'] === 'patient') {
        $person = run('SELECT patient_id AS id, full_name AS name, password
                         FROM patient WHERE patient_id = ?', [$_POST['id']])->fetch();
    } else {
        $person = run('SELECT employee_id AS id, name, password
                         FROM user WHERE employee_id = ? AND role = ?', [$_POST['id'], $_POST['role']])->fetch();
    }

    // the table keeps only a hash of the password
    if ($person && password_verify($_POST['password'], $person['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $person['id'], 'role' => $_POST['role'], 'name' => $person['name']];
        go('dashboard.php');
    }
    $error = 'Wrong ID or password.';
}

$page_title = 'Log in';
require 'header.php';
?>

<h1>Log in</h1>

<?php show_notes($error); ?>

<form method="post" class="card">
    <label>I am a
        <select name="role">
            <?php options(['patient' => 'Patient', 'doctor' => 'Doctor', 'staff' => 'Staff'], $_POST['role'] ?? ''); ?>
        </select>
    </label>
    <label>ID
        <input type="number" name="id" min="1" value="<?= e($_POST['id'] ?? '') ?>" required>
    </label>
    <label>Password
        <input type="password" name="password" required>
    </label>
    <button type="submit">Log in</button>
    <p class="hint">New patient? <a href="signup.php">Sign up</a></p>
</form>

<?php require 'footer.php'; ?>
