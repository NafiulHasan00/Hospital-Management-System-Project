<?php
// FEATURE 6. Ask for an ambulance. Open to everyone, no login needed.
// Staff use the same form when someone phones.

require 'auth.php';
$error    = '';
$found    = null;
$is_staff = $me && $me['role'] === 'staff';

if ($_POST) {
    if (!preg_match('/^[0-9+]{6,15}$/', $_POST['caller_contact'])) {
        $error = 'The contact number must be 6 to 15 digits.';
    } else {
        // status starts as 'requested', which means: in the queue
        run('INSERT INTO ambulance_request (staff_id, patient_name, pickup_location, caller_contact) VALUES (?, ?, ?, ?)',
            [$is_staff ? $me['id'] : null, $_POST['patient_name'], $_POST['pickup_location'], $_POST['caller_contact']]);
        $id = new_id();
        go($is_staff ? 'ambulances.php' : 'ambulance_request.php',
           "Request $id is in the queue. Staff will send the next free ambulance.");
    }
}

// check a request: the number and the phone must both match
if (isset($_GET['number'])) {
    $found = run('SELECT * FROM ambulance_request WHERE request_id = ? AND caller_contact = ?',
                 [$_GET['number'], $_GET['contact']])->fetch();
    if (!$found) {
        $error = 'No request has that number and contact.';
    }
}

$page_title = 'Request an ambulance';
require 'header.php';
?>

<h1>Request an ambulance</h1>
<p class="hint">This is a university project. In a real emergency in Bangladesh, call 999.</p>

<?php show_notes($error); ?>

<?php if ($found): ?>
    <div class="note good">Request <?= $found['request_id'] ?> is <strong><?= e($found['status']) ?></strong><?=
        $found['ambulance_vehicle_no'] ? ', ambulance ' . e($found['ambulance_vehicle_no']) : ', waiting for a free ambulance' ?>.</div>
<?php endif; ?>

<form method="post" class="card">
    <label>Patient name <input type="text" name="patient_name" maxlength="60" required></label>
    <label>Contact number <input type="text" name="caller_contact" required></label>
    <label>Pickup location <input type="text" name="pickup_location" maxlength="150" required></label>
    <button>Send request</button>
</form>

<section>
    <h2>Check a request</h2>
    <form method="get" class="row">
        <label>Request number <input type="number" name="number" min="1" required></label>
        <label>Contact number <input type="text" name="contact" required></label>
        <button class="plain">Check</button>
    </form>
</section>

<?php require 'footer.php'; ?>
