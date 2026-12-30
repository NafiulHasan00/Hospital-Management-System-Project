<?php
// FEATURES 4 and 5. Every visit whose treatment is finished.

require 'auth.php';
only_for('staff');

$rows = run("SELECT v.visit_id, p.full_name, v.care_category, b.total_amount, b.payment_status, o.balance
               FROM doc_consults_patients v
               JOIN patient p ON p.patient_id = v.patient_id
               LEFT JOIN bill b         ON b.visit_id = v.visit_id
               LEFT JOIN bill_balance o ON o.bill_id  = b.bill_id
              WHERE v.current_stage IN ('ready_for_discharge', 'discharged')
              ORDER BY v.current_stage, v.visit_id DESC")->fetchAll();

$page_title = 'Billing';
require 'header.php';
?>

<h1>Billing</h1>
<p class="hint">Visits appear here once the doctor has finished the treatment.</p>

<section>
    <?php if (!$rows): ?>
        <p class="hint">No visit is ready for discharge.</p>
    <?php else: ?>
    <table>
        <tr><th>Visit</th><th>Patient</th><th>Care</th><th>Total</th><th>To pay</th><th>Payment</th><th></th></tr>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td><?= $row['visit_id'] ?></td>
                <td><?= e($row['full_name']) ?></td>
                <td><?= e($row['care_category']) ?></td>
                <td><?= e($row['total_amount'] ?? '-') ?></td>
                <td><?= e($row['balance'] ?? '-') ?></td>
                <td><span class="badge <?= $row['payment_status'] === 'paid' ? 'ok' : 'warn' ?>"><?= e($row['payment_status'] ?? 'no bill yet') ?></span></td>
                <td><a class="button small plain" href="bill.php?visit=<?= $row['visit_id'] ?>">Open</a></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</section>

<?php require 'footer.php'; ?>
