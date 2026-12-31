<?php
// FEATURE 2. A patient books a doctor.
// A free slot is booked. A taken slot has a waiting list.

require 'auth.php';
require 'functions.php';
only_for('patient');
$error = '';

$diseases = run('SELECT disease_name, disease_name FROM disease_catalog')->fetchAll(PDO::FETCH_KEY_PAIR);
$disease  = $_REQUEST['disease'] ?? '';
$date     = $_REQUEST['date'] ?? date('Y-m-d', strtotime('+1 day'));
$last_day = date('Y-m-d', strtotime('+30 days'));

// has this slot already started?
function slot_is_over($date, $slot)
{
    return strtotime($date . ' ' . SLOTS[$slot]) <= time();
}

if (($_POST['action'] ?? '') === 'book') {
    $slot = $_POST['slot'];
    $same = run("SELECT 1 FROM appointment
                  WHERE patient_id = ? AND appointment_date = ? AND slot_number = ? AND status <> 'cancelled'",
                [$me['id'], $date, $slot])->fetch();

    if ($date < date('Y-m-d') || $date > $last_day || (isset(SLOTS[$slot]) && slot_is_over($date, $slot))) {
        $error = 'Pick a time in the next 30 days.';
    } elseif ($same) {
        $error = 'You already have an appointment, or a place in a waiting list, at that time.';
    } else {
        $sql = 'INSERT INTO appointment (patient_id, doctor_id, disease, appointment_date, slot_number, status)
                VALUES (?, ?, ?, ?, ?, ?)';
        // The UNIQUE key one_patient_per_slot decides. If the slot is
        // taken, the first INSERT fails and we join the waiting list.
        try {
            run($sql, [$me['id'], $_POST['doctor_id'], $disease, $date, $slot, 'booked']);
            $message = "Booked for $date at " . SLOTS[$slot] . '.';
        } catch (PDOException $slot_is_taken) {
            run($sql, [$me['id'], $_POST['doctor_id'], $disease, $date, $slot, 'waiting']);
            $message = 'That slot is taken, so you are in its waiting list.';
        }
        go('booking.php', $message);
    }
}

if (($_POST['action'] ?? '') === 'cancel') {
    // my own appointment, not over, and not checked in yet
    $mine = run("SELECT 1 FROM appointment
                  WHERE appointment_id = ? AND patient_id = ? AND status IN ('booked', 'waiting')
                    AND appointment_date >= CURDATE()
                    AND appointment_id NOT IN (SELECT appointment_id FROM doc_consults_patients WHERE appointment_id IS NOT NULL)",
                [$_POST['appointment_id'], $me['id']])->fetch();
    if ($mine) {
        go('booking.php', cancel_appointment($_POST['appointment_id']));
    }
    $error = 'That appointment was not found, or it cannot be cancelled now.';
}

// my appointments
$mine = run("SELECT a.*, u.name AS doctor, v.visit_id
               FROM appointment a
               JOIN user u ON u.employee_id = a.doctor_id
               LEFT JOIN doc_consults_patients v ON v.appointment_id = a.appointment_id
              WHERE a.patient_id = ?
              ORDER BY a.appointment_date DESC, a.slot_number", [$me['id']])->fetchAll();
// my place in line: who is waiting for the same slot, up to me
$place_sql = "SELECT COUNT(*) FROM appointment
               WHERE doctor_id = ? AND appointment_date = ? AND slot_number = ?
                 AND status = 'waiting' AND appointment_id <= ?";

// the doctors, those who treat this complaint first
$doctors = run('SELECT u.employee_id, u.name, d.specialization, d.specialization = c.specialization AS suggested
                  FROM doctor d
                  JOIN user u ON u.employee_id = d.employee_id
                  JOIN disease_catalog c ON c.disease_name = ?
                 ORDER BY suggested DESC, u.name', [$disease])->fetchAll();

// which slots are taken that day, and how many are waiting for each
$used = [];
foreach (run("SELECT doctor_id, slot_number,
                     SUM(status IN ('booked', 'completed')) AS taken,
                     SUM(status = 'waiting') AS waiting
                FROM appointment
               WHERE appointment_date = ?
               GROUP BY doctor_id, slot_number", [$date]) as $row) {
    $used[$row['doctor_id']][$row['slot_number']] = $row;
}

$page_title = 'Appointments';
require 'header.php';
?>

<h1>Book a doctor</h1>
<p class="hint">Choose your complaint and a day to see who is free.</p>

<?php show_notes($error); ?>

<section>
    <form method="get" class="row">
        <label>Complaint
            <select name="disease" required><?php options(['' => 'Choose'] + $diseases, $disease); ?></select>
        </label>
        <label>Date
            <input type="date" name="date" value="<?= e($date) ?>" min="<?= date('Y-m-d') ?>"
                   max="<?= $last_day ?>" required>
        </label>
        <button type="submit">Show times</button>
    </form>
</section>

<?php if ($doctors): ?>
<section>
    <h2><?= e($disease) ?> &middot; <?= e(date('l, j F Y', strtotime($date))) ?></h2>
    <div class="wide">
    <table class="timetable">
        <tr><th>Doctor</th><?php foreach (SLOTS as $time): ?><th><?= $time ?></th><?php endforeach; ?></tr>
        <?php foreach ($doctors as $doctor): ?>
            <tr>
                <td>
                    <?= e($doctor['name']) ?>
                    <?php if ($doctor['suggested']): ?><span class="badge ok">suggested</span><?php endif; ?>
                    <br><span class="small-text"><?= e($doctor['specialization']) ?></span>
                </td>
                <?php foreach (SLOTS as $slot => $time): ?>
                    <?php $now = $used[$doctor['employee_id']][$slot] ?? ['taken' => 0, 'waiting' => 0]; ?>
                    <td>
                        <?php if (slot_is_over($date, $slot)): ?>
                            <span class="small-text">Over</span>
                        <?php else: ?>
                            <form method="post">
                                <input type="hidden" name="action" value="book">
                                <input type="hidden" name="disease" value="<?= e($disease) ?>">
                                <input type="hidden" name="date" value="<?= e($date) ?>">
                                <input type="hidden" name="doctor_id" value="<?= $doctor['employee_id'] ?>">
                                <input type="hidden" name="slot" value="<?= $slot ?>">
                                <?php if ($now['taken']): ?>
                                    <button class="small plain">Join waiting list</button>
                                    <br><span class="small-text">Taken, <?= $now['waiting'] ?> waiting</span>
                                <?php else: ?>
                                    <button class="small">Book</button>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                    </td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>
</section>
<?php endif; ?>

<section>
    <h2>My appointments</h2>
    <?php if (!$mine): ?>
        <p class="hint">None yet.</p>
    <?php else: ?>
        <table>
            <tr><th>No</th><th>Date</th><th>Time</th><th>Doctor</th><th>Complaint</th><th>Status</th><th></th></tr>
            <?php foreach ($mine as $row): ?>
                <tr>
                    <td><?= $row['appointment_id'] ?></td>
                    <td><?= e($row['appointment_date']) ?></td>
                    <td><?= SLOTS[$row['slot_number']] ?></td>
                    <td><?= e($row['doctor']) ?></td>
                    <td><?= e($row['disease']) ?></td>
                    <?php $place = run($place_sql, [$row['doctor_id'], $row['appointment_date'], $row['slot_number'], $row['appointment_id']])->fetchColumn(); ?>
                    <td><?php show_status($row['status'], $place); ?></td>
                    <td>
                        <?php if (in_array($row['status'], ['booked', 'waiting'], true)
                                  && !$row['visit_id'] && $row['appointment_date'] >= date('Y-m-d')): ?>
                            <form method="post" class="inline">
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="appointment_id" value="<?= $row['appointment_id'] ?>">
                                <button class="small plain">Cancel</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</section>

<?php require 'footer.php'; ?>
