<?php
// The first page after login. Staff also change the capacity here (Feature 1).

require 'auth.php';
only_for('patient', 'doctor', 'staff');
$error = '';

if ($_POST && $me['role'] === 'staff') {
    if ($_POST['max_capacity'] < 1) {
        $error = 'Capacity must be 1 or more.';
    } else {
        run("UPDATE setting SET value = ? WHERE name = 'max_capacity'", [$_POST['max_capacity']]);
        go('dashboard.php', "The hospital can now hold {$_POST['max_capacity']} patients.");
    }
}

if ($me['role'] === 'staff') {
    $now    = run('SELECT * FROM hospital_occupancy')->fetch();                 // a VIEW
    $full   = $now['current_patients'] >= $now['max_capacity'];
    $newest = run('SELECT * FROM patient ORDER BY patient_id DESC LIMIT 5')->fetchAll();
} else {
    // a patient sees their own visits, a doctor the visits they treat
    $column = $me['role'] === 'patient' ? 'v.patient_id' : 'v.doctor_id';
    $other  = $me['role'] === 'patient' ? 'doctor' : 'patient';
    $rows   = run("SELECT v.*, p.full_name AS patient, u.name AS doctor
                     FROM doc_consults_patients v
                     JOIN patient p ON p.patient_id  = v.patient_id
                     JOIN user u    ON u.employee_id = v.doctor_id
                    WHERE $column = ?
                    ORDER BY v.status = 'closed', v.visit_id DESC", [$me['id']])->fetchAll();
}

$page_title = 'Dashboard';
require 'header.php';
?>

<h1>Hello, <?= e($me['name']) ?></h1>
<p class="hint">Logged in as <?= e($me['role']) ?> &middot; ID <?= $me['id'] ?></p>

<?php show_notes($error); ?>

<?php if ($me['role'] === 'staff'): ?>

    <section>
        <h2>Hospital capacity</h2>
        <div class="stats">
            <div class="stat"><span class="figure"><?= $now['current_patients'] ?></span>
                <span class="label">patients in the hospital</span></div>
            <div class="stat"><span class="figure"><?= $now['max_capacity'] ?></span>
                <span class="label">capacity</span></div>
        </div>
        <p>
            <?php if ($full): ?>
                <span class="badge busy">Full</span> Regular registration is blocked. Emergency and ambulance patients still get in.
            <?php else: ?>
                <span class="badge ok">Open</span> Regular patients can register.
            <?php endif; ?>
        </p>
        <form method="post" class="inline">
            <label>Change capacity
                <input type="number" name="max_capacity" min="1" max="10000" value="<?= $now['max_capacity'] ?>" required>
            </label>
            <button type="submit">Save</button>
        </form>
    </section>

    <section>
        <h2>Newest patients</h2>
        <table>
            <tr><th>ID</th><th>Name</th><th>Age</th><th>Gender</th><th>Blood</th></tr>
            <?php foreach ($newest as $row): ?>
                <tr>
                    <td><?= $row['patient_id'] ?></td>
                    <td><?= e($row['full_name']) ?></td>
                    <td><?= $row['age'] ?></td>
                    <td><?= e($row['gender']) ?></td>
                    <td><?= e($row['blood_group']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </section>

<?php else: ?>

    <section>
        <h2>My visits</h2>
        <?php if (!$rows): ?>
            <p class="hint">No visits yet.</p>
        <?php else: ?>
            <table>
                <tr><th>Visit</th><th><?= ucfirst($other) ?></th><th>Type</th><th>Severity</th><th>Care</th><th>Stage</th><?= $me['role'] === 'patient' ? '<th>Bill</th><th>Feedback</th>' : '' ?></tr>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td>
                            <?php if ($me['role'] === 'doctor'): ?>
                                <a class="button small plain" href="visit.php?id=<?= $row['visit_id'] ?>">Open <?= $row['visit_id'] ?></a>
                            <?php else: ?>
                                <?= $row['visit_id'] ?>
                            <?php endif; ?>
                        </td>
                        <td><?= e($row[$other]) ?></td>
                        <td><?= e($row['visit_type']) ?></td>
                        <td><?= $row['severity_score'] ?? 'not scored' ?></td>
                        <td><?= e($row['care_category'] ?? '-') ?></td>
                        <td><?= e(words($row['current_stage'])) ?></td>
                        <?php if ($me['role'] === 'patient'): ?>
                            <td>
                                <?php if (in_array($row['current_stage'], ['ready_for_discharge', 'discharged'], true)): ?>
                                    <a class="button small plain" href="bill.php?visit=<?= $row['visit_id'] ?>">Bill and report</a>
                                <?php endif; ?>
                            </td>
                            <td><a class="button small plain" href="complaints.php?visit=<?= $row['visit_id'] ?>">Complain</a></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </section>

<?php endif; ?>

<?php require 'footer.php'; ?>
