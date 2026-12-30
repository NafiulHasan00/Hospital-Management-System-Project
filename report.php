<?php
// FEATURE 5. The discharge report.
// RULE: withheld until the bill is fully paid. bill.php adds the row
// in `report` with the last payment, so no row means no report.

require 'auth.php';
only_for('staff', 'patient');
$visit_id = $_GET['visit'] ?? 0;

$visit = run("SELECT v.*, p.full_name, p.age, p.gender, p.blood_group, u.name AS doctor, d.specialization
                FROM doc_consults_patients v
                JOIN patient p ON p.patient_id  = v.patient_id
                JOIN doctor d  ON d.employee_id = v.doctor_id
                JOIN user u    ON u.employee_id = d.employee_id
               WHERE v.visit_id = ? AND (v.patient_id = ? OR ? = 'staff')", [$visit_id, $me['id'], $me['role']])->fetch();
if (!$visit) {
    go('dashboard.php');
}
$bill   = run('SELECT * FROM bill WHERE visit_id = ?', [$visit_id])->fetch();
$report = run('SELECT r.* FROM report r JOIN bill b ON b.bill_id = r.bill_id WHERE b.visit_id = ?', [$visit_id])->fetch();

$page_title = "Discharge report, visit $visit_id";
require 'header.php';

if (!$report): ?>
    <h1>Discharge report</h1>
    <div class="note bad">The report is withheld until the bill is fully paid.
        <p><a class="button" href="bill.php?visit=<?= $visit_id ?>">Go to the bill</a></p></div>
<?php
    require 'footer.php';
    exit;
endif;

$tests     = run('SELECT t.test_name, o.result FROM doc_cons_patient_lab_test o
                    JOIN lab_test t ON t.test_id = o.test_id WHERE o.visit_id = ?', [$visit_id])->fetchAll();
$medicines = run('SELECT m.medicine_name, o.quantity, o.dosage FROM prescription o
                    JOIN medicine m ON m.medicine_id = o.medicine_id WHERE o.visit_id = ?', [$visit_id])->fetchAll();
$diagnoses = run('SELECT diseases FROM diseases WHERE visit_id = ?', [$visit_id])->fetchAll(PDO::FETCH_COLUMN);
$payments  = run('SELECT * FROM payment WHERE bill_id = ?', [$bill['bill_id']])->fetchAll();
?>

<h1>Patient discharge report</h1>
<p class="hint">Report <?= $report['patient_id'] ?>-<?= $report['report_id'] ?> &middot; issued <?= e($report['issue_date']) ?>
    <button class="small plain no-print" onclick="print()">Print</button></p>

<div class="grid">
    <section>
        <h2>Patient</h2>
        <table>
            <tr><td>Name</td><td><?= e($visit['full_name']) ?></td></tr>
            <tr><td>Patient ID</td><td><?= $visit['patient_id'] ?></td></tr>
            <tr><td>Age and gender</td><td><?= $visit['age'] ?>, <?= e($visit['gender']) ?></td></tr>
            <tr><td>Blood group</td><td><?= e($visit['blood_group']) ?></td></tr>
        </table>
    </section>
    <section>
        <h2>Care</h2>
        <table>
            <tr><td>Condition</td><td><?= e(implode(', ', $diagnoses)) ?></td></tr>
            <tr><td>Care category</td><td><?= e($visit['care_category']) ?></td></tr>
            <tr><td>Severity score</td><td><?= $visit['severity_score'] ?></td></tr>
            <tr><td>Doctor</td><td><?= e($visit['doctor']) ?>, <?= e($visit['specialization']) ?></td></tr>
        </table>
    </section>
</div>
<br>

<section>
    <h2>Treatment</h2>
    <table>
        <tr><td>Arrived (<?= e($visit['visit_type']) ?>)</td><td><?= e($visit['arrival_time']) ?></td></tr>
        <tr><td>Consultation</td><td><?= e($visit['consultation_start_time'] ?? '-') ?></td></tr>
        <?php if ($visit['bed_id']): ?>
            <tr><td><?= e($visit['care_category']) ?> bed <?= $visit['bed_id'] ?></td>
                <td><?= e($visit['admit_date']) ?> to <?= e($visit['release_date']) ?>, <?= $visit['stay_days'] ?> day(s)</td></tr>
        <?php endif; ?>
        <?php foreach ($tests as $row): ?>
            <tr><td><?= e($row['test_name']) ?></td><td><?= e($row['result']) ?></td></tr>
        <?php endforeach; ?>
        <?php foreach ($medicines as $row): ?>
            <tr><td><?= e($row['medicine_name']) ?>, <?= $row['quantity'] ?></td><td><?= e($row['dosage']) ?></td></tr>
        <?php endforeach; ?>
        <tr><td>Notes</td><td><?= nl2br(e($visit['treatment_notes'])) ?></td></tr>
    </table>
</section>

<section>
    <h2>Bill</h2>
    <table>
        <?php require 'bill_lines.php'; ?>
        <tr class="total"><th>Total, Taka</th><td><?= e($bill['total_amount']) ?></td></tr>
        <tr><td>Payment status</td><td><span class="badge ok"><?= e($bill['payment_status']) ?></span></td></tr>
    </table>
</section>

<section>
    <h2>Payments</h2>
    <?php require 'payment_table.php'; ?>
</section>

<?php require 'footer.php'; ?>
