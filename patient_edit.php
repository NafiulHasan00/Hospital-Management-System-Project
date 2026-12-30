<?php
// FEATURE 8. Correct the details of a patient, for example someone
// registered in a hurry as an emergency.

require 'auth.php';
require 'patient_form.php';
only_for('staff');
$error = '';
$id    = $_GET['id'] ?? 0;

$patient = run('SELECT full_name AS name, phone_num AS phone, age, gender, blood_group
                  FROM patient WHERE patient_id = ?', [$id])->fetch();
if (!$patient) {
    go('emergencies.php');
}

if ($_POST) {
    $error = check_patient_form();
    if (run('SELECT 1 FROM patient WHERE phone_num = ? AND patient_id <> ?', [$_POST['phone'], $id])->fetch()) {
        $error .= 'Another patient already uses this phone number.';
    }
    if (!$error) {
        run('UPDATE patient SET full_name = ?, phone_num = ?, age = ?, gender = ?, blood_group = ? WHERE patient_id = ?',
            [$_POST['name'], $_POST['phone'], $_POST['age'], $_POST['gender'], $_POST['blood_group'], $id]);
        go("patient_edit.php?id=$id", 'Details saved.');
    }
}

$page_title = 'Patient';
require 'header.php';
?>

<h1><?= e($patient['name']) ?></h1>
<p class="hint">Correct the details taken at registration.</p>

<?php show_notes($error); ?>

<form method="post" class="card">
    <?php patient_boxes($_POST ?: $patient, false); ?>
    <button>Save</button>
</form>

<?php require 'footer.php'; ?>
