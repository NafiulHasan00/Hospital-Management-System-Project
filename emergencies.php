<?php
// FEATURE 8. Emergency cases, the most severe first.

require 'auth.php';
only_for('staff');
$closed = isset($_GET['closed']);

$rows = run("SELECT v.*, p.full_name, u.name AS doctor
               FROM doc_consults_patients v
               JOIN patient p ON p.patient_id  = v.patient_id
               JOIN user u    ON u.employee_id = v.doctor_id
              WHERE v.visit_type IN ('emergency', 'ambulance') AND (v.status = 'closed') = ?
              ORDER BY v.severity_score IS NOT NULL, v.severity_score DESC, v.arrival_time", [(int) $closed])->fetchAll();

$page_title = 'Emergencies';
require 'header.php';
?>

<h1>Emergency cases</h1>
<p class="hint">Not scored yet comes first, then the highest severity score.</p>

<p>
    <a class="button small" href="arrival.php">Register an arrival</a>
    <a class="button small <?= $closed ? 'plain' : '' ?>" href="emergencies.php">In the hospital</a>
    <a class="button small <?= $closed ? '' : 'plain' ?>" href="?closed=1">Discharged</a>
</p>

<section>
    <?php if (!$rows): ?>
        <p class="hint">No cases.</p>
    <?php else: ?>
    <table>
        <tr><th>Visit</th><th>Patient</th><th>Came by</th><th>Arrived</th><th>Doctor</th><th>Score</th><th>Care</th><th>Stage</th><th>Status</th><th></th></tr>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td><a href="visit.php?id=<?= $row['visit_id'] ?>"><?= $row['visit_id'] ?></a></td>
                <td><?= e($row['full_name']) ?></td>
                <td><?= e($row['visit_type']) ?></td>
                <td><?= e(substr($row['arrival_time'], 5, 11)) ?></td>
                <td><?= e($row['doctor']) ?></td>
                <td><?= $row['severity_score'] ?? '-' ?></td>
                <td><?= e($row['care_category'] ?? '-') ?></td>
                <td><?= e(words($row['current_stage'])) ?></td>
                <td><span class="badge <?= $row['status'] === 'waiting_for_bed' ? 'warn' : '' ?>"><?= e(words($row['status'])) ?></span></td>
                <td><a class="button small plain" href="patient_edit.php?id=<?= $row['patient_id'] ?>">Edit patient</a></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</section>

<?php require 'footer.php'; ?>
