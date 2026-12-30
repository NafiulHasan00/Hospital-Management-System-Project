<?php
// FEATURE 1. A patient registers.
// This is the Regular way in, so it is refused when the hospital is full.

require 'auth.php';
require 'patient_form.php';
$error  = '';
$new_id = 0;

if ($_POST) {
    $error = check_patient_form();
    $room  = run('SELECT * FROM hospital_occupancy')->fetch();          // a VIEW

    if (!$error && $room['current_patients'] >= $room['max_capacity']) {
        $error = 'Hospital at full capacity. Only emergency and ambulance patients can be registered now.';
    }
    if (!$error && run('SELECT 1 FROM patient WHERE phone_num = ?', [$_POST['phone']])->fetch()) {
        $error = 'This phone number is already registered. Log in instead.';
    }
    if (!$error) {
        $new_id = add_patient();
    }
}

$page_title = 'Sign up';
require 'header.php';
?>

<h1>Patient sign up</h1>
<p class="hint">Doctors and staff get their accounts from the hospital staff.</p>

<?php if ($new_id): ?>
    <div class="note good">
        <strong>You are registered.</strong>
        Your patient ID is <strong><?= $new_id ?></strong>. You log in with it, so write it down.
        <p><a class="button" href="login.php">Go to log in</a></p>
    </div>
<?php else: ?>
    <?php show_notes($error); ?>
    <form method="post" class="card">
        <?php patient_boxes($_POST); ?>
        <button type="submit">Create account</button>
    </form>
<?php endif; ?>

<?php require 'footer.php'; ?>
