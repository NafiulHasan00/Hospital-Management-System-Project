<?php
// FEATURES 4 and 5. One bill and its payments.
// Staff work out the bill and take cash or card. A patient pays by card.

require 'auth.php';
only_for('staff', 'patient');
$error    = '';
$action   = $_POST['action'] ?? '';
$is_staff = $me['role'] === 'staff';
$visit_id = $_GET['visit'] ?? 0;

// staff may open every bill, a patient only their own
$visit = run("SELECT v.*, p.full_name FROM doc_consults_patients v
                JOIN patient p ON p.patient_id = v.patient_id
               WHERE v.visit_id = ? AND (v.patient_id = ? OR ? = 'staff')", [$visit_id, $me['id'], $me['role']])->fetch();
if (!$visit) {
    go('dashboard.php');
}

$sql  = 'SELECT b.*, o.balance FROM bill b JOIN bill_balance o ON o.bill_id = b.bill_id WHERE b.visit_id = ?';
$bill = run($sql, [$visit_id])->fetch();

// ---------- FEATURE 4: work out the bill ----------
if ($action === 'make' && $is_staff) {
    if ($visit['current_stage'] !== 'ready_for_discharge') {
        $error = 'The bill is worked out only when the visit is ready for discharge.';
    } elseif ($bill) {
        $error = 'This visit already has a bill.';
    } else {
        // [name => value] of the fixed fees
        $fee = run('SELECT name, value FROM setting')->fetchAll(PDO::FETCH_KEY_PAIR);

        // stay days x daily rate. No row for an outdoor patient, so 0.
        $room = run('SELECT v.stay_days * r.daily_rate
                       FROM doc_consults_patients v
                       JOIN unit b     ON b.bed_id   = v.bed_id
                       JOIN bed_rate r ON r.bed_type = b.bed_type
                      WHERE v.visit_id = ?', [$visit_id])->fetchColumn();
        // the 25% discount is already in these prices
        $medicines = run('SELECT SUM(quantity * discounted_price) FROM prescription WHERE visit_id = ?', [$visit_id])->fetchColumn();
        $tests     = run('SELECT SUM(discounted_price_test) FROM doc_cons_patient_lab_test WHERE visit_id = ?', [$visit_id])->fetchColumn();

        // total_amount is a generated column: the database adds it up
        run('INSERT INTO bill (visit_id, consultation_fee, admission_fee, bed_fee, ambulance_fee, medicine_total, lab_total)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$visit_id, $fee['consultation_fee'], $fee['admission_fee'], $room ?: 0,
             $visit['visit_type'] === 'ambulance' ? $fee['ambulance_fee'] : 0, $medicines ?: 0, $tests ?: 0]);
        go("bill.php?visit=$visit_id", 'The bill is ready.');
    }
}

// ---------- FEATURE 5: pay ----------
if ($bill && (($action === 'cash' && $is_staff) || $action === 'card')) {
    $given = $bill['balance'];                      // a card always pays the full balance
    $card  = null;

    if ($action === 'cash') {
        $given = (float) $_POST['received'];
    } else {
        $card  = $_POST['card_number'];
        $known = run('SELECT password FROM demo_card WHERE card_number = ?', [$card])->fetch();
        if (!$known || !password_verify($_POST['card_password'], $known['password'])) {
            $error = 'Wrong card number or password. Try again, or pay by cash.';
        }
    }
    if ($bill['balance'] <= 0) {
        $error = 'This bill is already paid.';
    } elseif ($given <= 0) {
        $error = 'Enter the cash received.';
    }

    if (!$error) {
        $paid   = min($given, $bill['balance']);
        $due    = round($bill['balance'] - $paid, 2);
        $change = round($given - $paid, 2);
        $taka   = fn($amount) => 'Taka ' . number_format($amount, 2);

        $db->beginTransaction();
        $number = run('SELECT COUNT(*) + 1 FROM payment WHERE bill_id = ?', [$bill['bill_id']])->fetchColumn();
        run('INSERT INTO payment (bill_id, payment_no, method, card_number, amount_paid, due) VALUES (?, ?, ?, ?, ?, ?)',
            [$bill['bill_id'], $number, $action, $card, $paid, $due]);

        if ($due > 0) {
            run("UPDATE bill SET payment_status = 'partial' WHERE bill_id = ?", [$bill['bill_id']]);
            $message = $taka($paid) . ' received. Still to pay: ' . $taka($due) . '.';
        } else {
            // RULE: fully paid, so discharge the patient and release the report
            run("UPDATE bill SET payment_status = 'paid' WHERE bill_id = ?", [$bill['bill_id']]);
            run("UPDATE doc_consults_patients SET current_stage = 'discharged', status = 'closed' WHERE visit_id = ?", [$visit_id]);
            $number = run('SELECT COUNT(*) + 1 FROM report WHERE patient_id = ?', [$visit['patient_id']])->fetchColumn();
            run('INSERT INTO report (patient_id, report_id, bill_id) VALUES (?, ?, ?)', [$visit['patient_id'], $number, $bill['bill_id']]);
            $message = 'The bill is fully paid.' . ($change > 0 ? ' Give ' . $taka($change) . ' change.' : '') . ' The patient is discharged and the report is ready.';
        }
        $db->commit();
        go("bill.php?visit=$visit_id", $message);
    }
}

$payments = $bill ? run('SELECT * FROM payment WHERE bill_id = ?', [$bill['bill_id']])->fetchAll() : [];

$page_title = "Bill for visit $visit_id";
require 'header.php';
?>

<h1>Bill &middot; visit <?= $visit_id ?></h1>
<p class="hint"><?= e($visit['full_name']) ?> &middot; <?= e($visit['care_category'] ?? 'not scored') ?> &middot; <?= e(words($visit['current_stage'])) ?></p>

<?php show_notes($error); ?>

<?php if (!$bill): ?>
    <section>
        <h2>No bill yet</h2>
        <?php if ($visit['current_stage'] !== 'ready_for_discharge'): ?>
            <p>The bill is worked out when the visit is ready for discharge.</p>
        <?php elseif ($is_staff): ?>
            <p>Everything is read from the visit: stay days, prescriptions, lab tests and how the patient arrived.</p>
            <form method="post"><button name="action" value="make">Work out the bill</button></form>
        <?php else: ?>
            <p>The hospital staff are preparing it.</p>
        <?php endif; ?>
    </section>
<?php else: ?>

<div class="grid">
    <section>
        <h2>Charges</h2>
        <table>
            <?php require 'bill_lines.php'; ?>
            <tr class="total"><th>Total, Taka</th><td><?= e($bill['total_amount']) ?></td></tr>
            <tr class="total"><th>Still to pay</th><td><?= $bill['balance'] ?></td></tr>
        </table>
    </section>

    <?php if ($bill['balance'] > 0): ?>
        <section>
            <h2>Pay</h2>
            <?php if ($is_staff): ?>
                <form method="post">
                    <label>Cash received <input type="number" name="received" step="0.01" min="0.01" required></label>
                    <button name="action" value="cash">Take cash</button>
                </form>
                <br>
            <?php else: ?>
                <p class="hint">Pay by card here, or in cash at the desk.</p>
            <?php endif; ?>
            <form method="post" autocomplete="off">
                <label>Card number <input type="text" name="card_number" value="<?= e($_POST['card_number'] ?? '') ?>" required></label>
                <label>Card password <input type="password" name="card_password" autocomplete="off" required></label>
                <button name="action" value="card">Pay Taka <?= $bill['balance'] ?> by card</button>
            </form>
        </section>
    <?php else: ?>
        <section>
            <h2>Discharge report</h2>
            <p>The bill is paid, so the report is released.</p>
            <a class="button" href="report.php?visit=<?= $visit_id ?>">Open the report</a>
        </section>
    <?php endif; ?>
</div>
<br>

<section>
    <h2>Payments</h2>
    <?php require 'payment_table.php'; ?>
</section>
<?php endif; ?>

<?php require 'footer.php'; ?>
