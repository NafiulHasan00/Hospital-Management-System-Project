<?php
// FEATURES 3 and 6. One visit, from consultation to ready for discharge.
//   registered -> consultation -> treatment -> ready_for_discharge -> discharged
// The doctor of the visit works here. Staff can only read it.

require 'auth.php';
require 'functions.php';
only_for('doctor', 'staff');
$error = '';

$id    = $_GET['id'] ?? 0;
$visit = run('SELECT v.*, p.full_name, p.age, p.gender, p.blood_group, u.name AS doctor
                FROM doc_consults_patients v
                JOIN patient p ON p.patient_id  = v.patient_id
                JOIN user u    ON u.employee_id = v.doctor_id
               WHERE v.visit_id = ?', [$id])->fetch();
$is_mine = $visit && $me['role'] === 'doctor' && $visit['doctor_id'] == $me['id'];
if (!$visit || ($me['role'] === 'doctor' && !$is_mine)) {
    go('dashboard.php');
}

$stage      = $visit['current_stage'];
$treating   = $is_mine && $stage === 'treatment';
$diagnosing = $is_mine && in_array($stage, ['consultation', 'treatment']);
$action     = $is_mine ? ($_POST['action'] ?? '') : '';
$message    = '';

// 25% off leaves 0.75 of the price
$rate = 1 - run("SELECT value FROM setting WHERE name = 'discount_percent'")->fetchColumn() / 100;

// RULE: the stages go in order, so each action needs the right stage
if ($action === 'start') {
    $allowed = $stage === 'registered';
} elseif (in_array($action, ['score', 'add_diagnosis', 'remove_diagnosis'])) {
    $allowed = $diagnosing;
} else {
    $allowed = $treating;
}

if ($action && !$allowed) {
    $error = 'This cannot be done while the visit is at the stage: ' . words($stage) . '.';

} elseif ($action === 'start') {
    $db->beginTransaction();
    run("UPDATE doc_consults_patients
            SET current_stage = 'consultation', consultation_start_time = NOW()
          WHERE visit_id = ?", [$id]);
    run("UPDATE appointment SET status = 'completed' WHERE appointment_id = ?", [$visit['appointment_id']]);
    $db->commit();
    $message = 'Consultation started.';

} elseif ($action === 'add_diagnosis') {
    run('INSERT INTO diseases (visit_id, diseases) VALUES (?, ?)', [$id, $_POST['disease']]);
    $message = 'Diagnosis added.';

} elseif ($action === 'remove_diagnosis') {
    run('DELETE FROM diseases WHERE visit_id = ? AND diseases = ?', [$id, $_POST['disease']]);
    $message = 'Diagnosis removed.';

} elseif ($action === 'score') {
    // RULE: 1-4 Regular, 5-7 CCU, 8-10 ICU
    $score = (int) $_POST['severity_score'];
    $care  = $score >= 8 ? 'ICU' : ($score >= 5 ? 'CCU' : 'Regular');

    if ($score < 1 || $score > 10) {
        $error = 'The severity score must be between 1 and 10.';
    } elseif ($visit['bed_id'] && $care !== $visit['care_category']) {
        $error = "This visit already used a {$visit['care_category']} bed, so the score must stay in that range.";
    } elseif ($visit['bed_id']) {
        run('UPDATE doc_consults_patients SET severity_score = ? WHERE visit_id = ?', [$score, $id]);
        $message = 'Score saved.';
    } elseif ($care === 'Regular') {
        run("UPDATE doc_consults_patients
                SET severity_score = ?, current_stage = 'treatment', status = 'active'
              WHERE visit_id = ?", [$score, $id]);
        $message = "Score $score is Regular care. No bed is needed.";
    } else {
        // FOR UPDATE holds the bed we found until COMMIT, so two
        // doctors cannot pick the same one
        $db->beginTransaction();
        $bed = run("SELECT bed_id FROM unit WHERE bed_type = ? AND status = 'free'
                     ORDER BY bed_id LIMIT 1 FOR UPDATE", [$care])->fetch();
        if ($bed) {
            run("UPDATE doc_consults_patients
                    SET severity_score = ?, current_stage = 'treatment', status = 'admitted',
                        bed_id = ?, admit_date = CURDATE()
                  WHERE visit_id = ?", [$score, $bed['bed_id'], $id]);
            run("UPDATE unit SET status = 'occupied' WHERE bed_id = ?", [$bed['bed_id']]);
            $message = "Score $score needs $care. The patient got bed {$bed['bed_id']}.";
        } else {
            run("UPDATE doc_consults_patients
                    SET severity_score = ?, current_stage = 'treatment', status = 'waiting_for_bed'
                  WHERE visit_id = ?", [$score, $id]);
            $message = "No $care bed is free. The patient joined the priority waiting list.";
        }
        $db->commit();
    }

} elseif ($action === 'release') {
    $message = release_bed($id);

} elseif ($action === 'order_test') {
    // 25% off, only if this test has a discount
    run('INSERT INTO doc_cons_patient_lab_test (visit_id, test_id, test_date, discounted_price_test)
         SELECT ?, test_id, NOW(), IF(discount_available, price * ?, price)
           FROM lab_test WHERE test_id = ?', [$id, $rate, $_POST['test_id']]);
    $message = 'Lab test ordered.';

} elseif ($action === 'save_result') {
    run('UPDATE doc_cons_patient_lab_test SET result = ?
          WHERE visit_id = ? AND test_id = ? AND test_date = ?',
        [$_POST['result'], $id, $_POST['test_id'], $_POST['test_date']]);
    $message = 'Result saved.';

} elseif ($action === 'remove_test') {
    run('DELETE FROM doc_cons_patient_lab_test
          WHERE visit_id = ? AND test_id = ? AND test_date = ? AND result IS NULL',
        [$id, $_POST['test_id'], $_POST['test_date']]);
    $message = 'Lab test removed.';

} elseif ($action === 'prescribe') {
    $quantity = (int) $_POST['quantity'];
    $medicine = run('SELECT * FROM medicine WHERE medicine_id = ?', [$_POST['medicine_id']])->fetch();
    $already  = run('SELECT 1 FROM prescription WHERE visit_id = ? AND medicine_id = ?', [$id, $_POST['medicine_id']])->fetch();

    if ($medicine['expiry_date'] < date('Y-m-d')) {
        $error = "{$medicine['medicine_name']} expired on {$medicine['expiry_date']}, so it cannot be prescribed.";
    } elseif ($quantity > $medicine['stock_quantity']) {
        $error = "Only {$medicine['stock_quantity']} of {$medicine['medicine_name']} are in stock.";
    } elseif ($already) {
        $error = "{$medicine['medicine_name']} is already prescribed. Remove it first to change it.";
    } else {
        $db->beginTransaction();
        run('INSERT INTO prescription (visit_id, medicine_id, dosage, quantity, discounted_price)
             VALUES (?, ?, ?, ?, ?)',
            [$id, $medicine['medicine_id'], $_POST['dosage'], $quantity, $medicine['unit_price'] * $rate]);
        run('UPDATE medicine SET stock_quantity = stock_quantity - ? WHERE medicine_id = ?',
            [$quantity, $medicine['medicine_id']]);
        $db->commit();
        $message = 'Medicine prescribed and taken out of the stock.';
    }

} elseif ($action === 'remove_prescription') {
    $line = run('SELECT * FROM prescription WHERE visit_id = ? AND medicine_id = ?', [$id, $_POST['medicine_id']])->fetch();
    if ($line) {
        $db->beginTransaction();
        run('DELETE FROM prescription WHERE visit_id = ? AND medicine_id = ?', [$id, $line['medicine_id']]);
        run('UPDATE medicine SET stock_quantity = stock_quantity + ? WHERE medicine_id = ?', [$line['quantity'], $line['medicine_id']]);
        $db->commit();
    }
    $message = 'Medicine removed and put back into the stock.';

} elseif ($action === 'finish') {
    // RULE: not ready for discharge before the treatment is complete
    $no_result = run('SELECT 1 FROM doc_cons_patient_lab_test WHERE visit_id = ? AND result IS NULL', [$id])->fetch();
    $diagnosis = run('SELECT 1 FROM diseases WHERE visit_id = ?', [$id])->fetch();

    if ($visit['status'] === 'admitted') {
        $error = 'Release the bed first.';
    } elseif ($visit['status'] === 'waiting_for_bed') {
        $error = 'The patient is still waiting for a bed.';
    } elseif ($no_result) {
        $error = 'A lab test has no result yet. Enter it, or remove the test.';
    } elseif (!$diagnosis) {
        $error = 'Add at least one diagnosis.';
    } else {
        run("UPDATE doc_consults_patients
                SET treatment_notes = ?, current_stage = 'ready_for_discharge'
              WHERE visit_id = ?", [$_POST['notes'], $id]);
        $message = 'Treatment is finished. The visit is ready for discharge.';
    }
}

if ($message) {
    go("visit.php?id=$id", $message);
}

// ---------- what the page shows ----------
$diagnoses = run('SELECT diseases FROM diseases WHERE visit_id = ?', [$id])->fetchAll(PDO::FETCH_COLUMN);
$tests     = run('SELECT o.*, t.test_name, t.price
                    FROM doc_cons_patient_lab_test o
                    JOIN lab_test t ON t.test_id = o.test_id
                   WHERE o.visit_id = ? ORDER BY o.test_date', [$id])->fetchAll();
$medicines = run('SELECT o.*, m.medicine_name, m.unit_price, o.quantity * o.discounted_price AS line_total
                    FROM prescription o
                    JOIN medicine m ON m.medicine_id = o.medicine_id
                   WHERE o.visit_id = ?', [$id])->fetchAll();

// a small form that is only a button
function action_button($action, $label, $fields = [], $style = 'small plain')
{
    echo '<form method="post" class="inline"><input type="hidden" name="action" value="' . $action . '">';
    foreach ($fields as $name => $value) {
        echo '<input type="hidden" name="' . $name . '" value="' . e($value) . '">';
    }
    echo "<button class=\"$style\">$label</button></form>";
}

$page_title = "Visit $id";
require 'header.php';
?>

<h1>Visit <?= $id ?> &middot; <?= e($visit['full_name']) ?></h1>
<p class="hint">
    <?= $visit['age'] ?> years, <?= e($visit['gender']) ?>, <?= e($visit['blood_group']) ?> &middot;
    <?= e($visit['visit_type']) ?> &middot; arrived <?= e($visit['arrival_time']) ?> &middot; <?= e($visit['doctor']) ?>
</p>

<p class="stages">
    <?php foreach (['registered', 'consultation', 'treatment', 'ready_for_discharge', 'discharged'] as $number => $name): ?>
        <span class="badge <?= $name === $stage ? 'ok' : '' ?>"><?= $number + 1 ?>. <?= e(words($name)) ?></span>
    <?php endforeach; ?>
</p>

<?php show_notes($error); ?>

<?php if ($is_mine && $stage === 'registered'): ?>
    <section>
        <h2>Next step</h2>
        <?php action_button('start', 'Start consultation', [], ''); ?>
    </section>
<?php endif; ?>

<div class="grid">
<section>
    <h2>Diagnosis</h2>
    <?php if (!$diagnoses): ?><p class="hint">None yet.</p><?php endif; ?>
    <table>
        <?php foreach ($diagnoses as $name): ?>
            <tr>
                <td><?= e($name) ?></td>
                <td><?php if ($diagnosing) action_button('remove_diagnosis', 'Remove', ['disease' => $name]); ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php if ($diagnosing): ?>
        <?php $all = run('SELECT disease_name, disease_name FROM disease_catalog')->fetchAll(PDO::FETCH_KEY_PAIR); ?>
        <form method="post" class="row">
            <input type="hidden" name="action" value="add_diagnosis">
            <label>Add <select name="disease"><?php options(array_diff_key($all, array_flip($diagnoses))); ?></select></label>
            <button class="plain">Add</button>
        </form>
    <?php endif; ?>
</section>

<section>
    <h2>Severity and bed</h2>
    <table>
        <tr><td>Score</td><td><?= $visit['severity_score'] ?? 'not scored' ?></td></tr>
        <tr><td>Care</td><td><?= e($visit['care_category'] ?? '-') ?></td></tr>
        <tr><td>Status</td><td><?= e(words($visit['status'])) ?></td></tr>
        <?php if ($visit['bed_id']): ?>
            <tr><td>Bed</td><td><?= $visit['bed_id'] ?>, from <?= e($visit['admit_date']) ?>
                <?= $visit['release_date'] ? 'to ' . e($visit['release_date']) . ', charged ' . $visit['stay_days'] . ' day(s)' : '' ?></td></tr>
        <?php endif; ?>
    </table>
    <?php if ($diagnosing): ?>
        <form method="post" class="row">
            <input type="hidden" name="action" value="score">
            <label>1-4 Regular, 5-7 CCU, 8-10 ICU
                <input type="number" name="severity_score" min="1" max="10" value="<?= e((string) $visit['severity_score']) ?>" required>
            </label>
            <button>Save score</button>
        </form>
    <?php endif; ?>
    <?php if ($treating && $visit['status'] === 'admitted'): ?>
        <p><br><?php action_button('release', 'Release bed'); ?></p>
    <?php endif; ?>
</section>
</div>
<br>

<?php if (!in_array($stage, ['registered', 'consultation'], true)): ?>
<section>
    <h2>Lab tests</h2>
    <?php if ($tests): ?>
        <table>
            <tr><th>Test</th><th>Ordered</th><th>Price</th><th>To pay</th><th>Result</th></tr>
            <?php foreach ($tests as $row): ?>
                <?php $key = ['test_id' => $row['test_id'], 'test_date' => $row['test_date']]; ?>
                <tr>
                    <td><?= e($row['test_name']) ?></td>
                    <td><?= e($row['test_date']) ?></td>
                    <td><?= e($row['price']) ?></td>
                    <td><?= e($row['discounted_price_test']) ?></td>
                    <td>
                        <?php if ($row['result'] !== null): ?>
                            <?= e($row['result']) ?>
                        <?php elseif ($treating): ?>
                            <form method="post" class="inline">
                                <input type="hidden" name="action" value="save_result">
                                <input type="hidden" name="test_id" value="<?= $row['test_id'] ?>">
                                <input type="hidden" name="test_date" value="<?= e($row['test_date']) ?>">
                                <input type="text" name="result" maxlength="255" placeholder="Result" required>
                                <button class="small">Save</button>
                            </form>
                            <?php action_button('remove_test', 'Remove', $key); ?>
                        <?php else: ?>
                            waiting for result
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <p class="hint">None ordered.</p>
    <?php endif; ?>

    <?php if ($treating): ?>
        <?php $all = run("SELECT test_id, CONCAT(test_name, ', ', price, IF(discount_available, ', 25% off', ', no discount'))
                                   FROM lab_test ORDER BY test_name")->fetchAll(PDO::FETCH_KEY_PAIR); ?>
        <form method="post" class="row">
            <input type="hidden" name="action" value="order_test">
            <label>Order a test <select name="test_id"><?php options($all); ?></select></label>
            <button>Order</button>
        </form>
    <?php endif; ?>
</section>

<section>
    <h2>Medicines</h2>
    <?php if ($medicines): ?>
        <table>
            <tr><th>Medicine</th><th>Dosage</th><th>Quantity</th><th>Price</th><th>25% off</th><th>To pay</th><th></th></tr>
            <?php foreach ($medicines as $row): ?>
                <tr>
                    <td><?= e($row['medicine_name']) ?></td>
                    <td><?= e($row['dosage']) ?></td>
                    <td><?= $row['quantity'] ?></td>
                    <td><?= e($row['unit_price']) ?></td>
                    <td><?= e($row['discounted_price']) ?></td>
                    <td><?= e($row['line_total']) ?></td>
                    <td><?php if ($treating) action_button('remove_prescription', 'Remove', ['medicine_id' => $row['medicine_id']]); ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <p class="hint">None prescribed.</p>
    <?php endif; ?>

    <?php if ($treating): ?>
        <?php $all = run("SELECT medicine_id, CONCAT(medicine_name, ', ', stock_quantity, ' in stock',
                                        IF(expiry_date < CURRENT_DATE, ', EXPIRED', ''))
                                   FROM medicine ORDER BY medicine_name")->fetchAll(PDO::FETCH_KEY_PAIR); ?>
        <form method="post" class="row">
            <input type="hidden" name="action" value="prescribe">
            <label>Medicine <select name="medicine_id"><?php options($all, $_POST['medicine_id'] ?? ''); ?></select></label>
            <label>Quantity <input type="number" name="quantity" min="1" value="<?= e($_POST['quantity'] ?? '') ?>" required></label>
            <label>Dosage <input type="text" name="dosage" maxlength="100" placeholder="1 tablet, twice a day" value="<?= e($_POST['dosage'] ?? '') ?>" required></label>
            <button>Prescribe</button>
        </form>
    <?php endif; ?>
</section>

<section>
    <h2>Treatment notes</h2>
    <?php if ($treating): ?>
        <form method="post">
            <input type="hidden" name="action" value="finish">
            <label>Summary for the discharge report
                <textarea name="notes" rows="3" required><?= e($_POST['notes'] ?? $visit['treatment_notes']) ?></textarea>
            </label>
            <button>Finish treatment</button>
        </form>
        <p class="hint">Possible once the bed is released and every lab test has a result.</p>
    <?php else: ?>
        <p><?= nl2br(e($visit['treatment_notes'] ?? 'None yet.')) ?></p>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php require 'footer.php'; ?>
