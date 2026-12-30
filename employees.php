<?php
// ACCOUNTS. Staff add doctors and staff.
// `user` is the superclass; `doctor` and `staff` are its subclasses,
// so one new employee is one row in user plus one row in a subclass.

require 'auth.php';
only_for('staff');
$error = '';

if ($_POST) {
    if (run('SELECT 1 FROM user WHERE phone_num = ?', [$_POST['phone']])->fetch()) {
        $error = 'Another employee already uses this phone number.';
    } elseif ($_POST['role'] === 'doctor' && trim($_POST['specialization']) === '') {
        $error = 'Write the specialization.';
    } else {
        $db->beginTransaction();
        run('INSERT INTO user (name, phone_num, role, password) VALUES (?, ?, ?, ?)',
            [$_POST['name'], $_POST['phone'], $_POST['role'], password_hash($_POST['password'], PASSWORD_DEFAULT)]);
        $id = new_id();

        if ($_POST['role'] === 'doctor') {
            run('INSERT INTO doctor (employee_id, specialization) VALUES (?, ?)', [$id, $_POST['specialization']]);
        } else {
            run('INSERT INTO staff (employee_id, job_role) VALUES (?, ?)', [$id, $_POST['job_role']]);
        }
        $db->commit();
        go('employees.php', "Account created. They log in with ID $id.");
    }
}

// one of the two LEFT JOINs finds a row, COALESCE picks it
$employees = run('SELECT u.employee_id, u.name, u.role, u.phone_num, COALESCE(d.specialization, s.job_role) AS work
                    FROM user u
                    LEFT JOIN doctor d ON d.employee_id = u.employee_id
                    LEFT JOIN staff s  ON s.employee_id = u.employee_id
                   ORDER BY u.employee_id')->fetchAll();

$page_title = 'Employees';
require 'header.php';
?>

<h1>Doctors and staff</h1>
<p class="hint">Only staff can create these accounts.</p>

<?php show_notes($error); ?>

<section>
    <h2>Add an employee</h2>
    <form method="post" class="row">
        <label>Role
            <select name="role" id="role"><?php options(['doctor' => 'Doctor', 'staff' => 'Staff']); ?></select>
        </label>
        <label>Name
            <input type="text" name="name" maxlength="60" required>
        </label>
        <label>Phone
            <input type="text" name="phone" required>
        </label>
        <label id="for-doctor">Specialization
            <input type="text" name="specialization" maxlength="60">
        </label>
        <label id="for-staff">Job role
            <select name="job_role"><?php options(['receptionist' => 'Receptionist', 'dispatcher' => 'Ambulance dispatcher', 'pharmacy' => 'Pharmacy']); ?></select>
        </label>
        <label>Password
            <input type="password" name="password" minlength="4" autocomplete="new-password" required>
        </label>
        <button type="submit">Add</button>
    </form>
</section>

<section>
    <h2>Everyone</h2>
    <table>
        <tr><th>ID</th><th>Name</th><th>Role</th><th>Work</th><th>Phone</th></tr>
        <?php foreach ($employees as $row): ?>
            <tr>
                <td><?= $row['employee_id'] ?></td>
                <td><?= e($row['name']) ?></td>
                <td><?= e($row['role']) ?></td>
                <td><?= e($row['work']) ?></td>
                <td><?= e($row['phone_num']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</section>

<script>
const role = document.getElementById('role');
function showBoxes() {
    document.getElementById('for-doctor').hidden = role.value !== 'doctor';
    document.getElementById('for-staff').hidden  = role.value !== 'staff';
}
role.addEventListener('change', showBoxes);
showBoxes();
</script>

<?php require 'footer.php'; ?>
