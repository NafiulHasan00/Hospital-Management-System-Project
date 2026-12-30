<?php
// FEATURE 2. The appointments of one day.
// A doctor sees their own. Staff see all, cancel, and check patients in.

require 'auth.php';
require 'functions.php';
only_for('staff', 'doctor');
$error = '';
$date  = $_GET['date'] ?? date('Y-m-d');

if ($_POST && $me['role'] === 'staff') {
    $id    = $_POST['appointment_id'];
    $row   = run('SELECT * FROM appointment WHERE appointment_id = ?', [$id])->fetch();
    $visit = run('SELECT visit_id FROM doc_consults_patients WHERE appointment_id = ?', [$id])->fetch();
    $open  = run("SELECT visit_id FROM doc_consults_patients
                   WHERE patient_id = ? AND status <> 'closed'", [$row['patient_id']])->fetch();

    if ($visit) {
        $error = 'The patient has already checked in.';
    } elseif ($_POST['action'] === 'cancel' && in_array($row['status'], ['booked', 'waiting']) && $row['appointment_date'] >= date('Y-m-d')) {
        go("appointments.php?date=$date", cancel_appointment($id));
    } elseif ($_POST['action'] === 'check_in' && $open) {
        $error = "This patient is already in the hospital, on visit {$open['visit_id']}.";
    } elseif ($_POST['action'] === 'check_in' && $row['status'] === 'booked' && $row['appointment_date'] === date('Y-m-d')) {
        // the patient is here: open the visit
        $db->beginTransaction();
        run("INSERT INTO doc_consults_patients (patient_id, doctor_id, appointment_id, visit_type)
             VALUES (?, ?, ?, 'regular')", [$row['patient_id'], $row['doctor_id'], $id]);
        $visit_id = new_id();
        run('INSERT INTO diseases (visit_id, diseases) VALUES (?, ?)', [$visit_id, $row['disease']]);
        $db->commit();
        go("appointments.php?date=$date", "Checked in. The patient is waiting for the doctor on visit $visit_id.");
    } else {
        $error = 'That cannot be done with this appointment.';
    }
}

// booked first, then the waiting list in the order people asked
$sql = "SELECT a.*, p.full_name AS patient, u.name AS doctor, v.visit_id
          FROM appointment a
          JOIN patient p ON p.patient_id  = a.patient_id
          JOIN user u    ON u.employee_id = a.doctor_id
          LEFT JOIN doc_consults_patients v ON v.appointment_id = a.appointment_id
         WHERE a.appointment_date = ? AND a.status <> 'cancelled' AND (a.doctor_id = ? OR ? = 'staff')
         ORDER BY u.name, a.slot_number, a.status = 'waiting', a.appointment_id";
$rows = run($sql, [$date, $me['id'], $me['role']])->fetchAll();

$page_title = 'Appointments';
require 'header.php';
?>

<h1>Appointments</h1>
<p class="hint"><?= $me['role'] === 'staff' ? 'Check patients in when they arrive. Cancelling gives the slot to the first person waiting.' : 'Your patients for the day.' ?></p>

<?php show_notes($error); ?>

<section>
    <form method="get" class="row">
        <label>Date <input type="date" name="date" value="<?= e($date) ?>" required></label>
        <button type="submit">Show</button>
        <a class="button plain" href="?date=<?= date('Y-m-d') ?>">Today</a>
        <a class="button plain" href="?date=<?= date('Y-m-d', strtotime('+1 day')) ?>">Tomorrow</a>
    </form>
</section>

<section>
    <h2><?= e(date('l, j F Y', strtotime($date))) ?></h2>
    <?php if (!$rows): ?>
        <p class="hint">No appointments on this day.</p>
    <?php else: ?>
        <table>
            <tr><th>Doctor</th><th>Time</th><th>Patient</th><th>Complaint</th><th>Status</th><th></th></tr>
            <?php $line = []; ?>
            <?php foreach ($rows as $row): ?>
                <?php
                $slot  = $row['doctor_id'] . '-' . $row['slot_number'];
                $place = $row['status'] === 'waiting' ? $line[$slot] = ($line[$slot] ?? 0) + 1 : 0;
                ?>
                <tr>
                    <td><?= e($row['doctor']) ?></td>
                    <td><?= SLOTS[$row['slot_number']] ?></td>
                    <td><?= e($row['patient']) ?> (<?= $row['patient_id'] ?>)</td>
                    <td><?= e($row['disease']) ?></td>
                    <td><?php show_status($row['status'], $place); ?></td>
                    <td>
                        <?php if ($row['visit_id']): ?>
                            <a href="visit.php?id=<?= $row['visit_id'] ?>">Visit <?= $row['visit_id'] ?></a>
                        <?php elseif ($me['role'] === 'staff' && $date >= date('Y-m-d') && $row['status'] !== 'completed'): ?>
                            <form method="post" class="inline">
                                <input type="hidden" name="appointment_id" value="<?= $row['appointment_id'] ?>">
                                <?php if ($row['status'] === 'booked' && $date === date('Y-m-d')): ?>
                                    <button class="small" name="action" value="check_in">Check in</button>
                                <?php endif; ?>
                                <button class="small plain" name="action" value="cancel">Cancel</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</section>

<?php require 'footer.php'; ?>
