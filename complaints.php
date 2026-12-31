<?php
// FEATURE 9. Feedback and complaints.
//   pending -> under_review -> resolved or rejected

require 'auth.php';
only_for('patient', 'staff');
$error    = '';
$action   = $_POST['action'] ?? '';
$id       = $_POST['complaint_id'] ?? 0;
$is_staff = $me['role'] === 'staff';

$staff = run("SELECT u.employee_id, CONCAT(u.name, ', ', s.job_role)
                FROM user u JOIN staff s ON s.employee_id = u.employee_id")->fetchAll(PDO::FETCH_KEY_PAIR);
$old   = run('SELECT * FROM complaint WHERE complaint_id = ?', [$id])->fetch();

if ($_POST && !$is_staff) {
    // the number is saved as typed. A wrong or empty one never stops a complaint.
    $number = trim($_POST['reference_no']);
    run('INSERT INTO complaint (patient_id, kind, about, reference_no, description) VALUES (?, ?, ?, ?, ?)',
        [$me['id'], $_POST['kind'], $_POST['about'], $number === '' ? null : $number, $_POST['description']]);
    go('complaints.php', 'Thank you. The staff will answer here.');
}

// giving it to a staff member starts the review
if ($is_staff && $action === 'assign') {
    if ($old['status'] === 'resolved' || $old['status'] === 'rejected') {
        $error = 'It is already closed.';
    } else {
        run("UPDATE complaint SET staff_id = ?, status = 'under_review' WHERE complaint_id = ?", [$_POST['staff_id'], $id]);
        go('complaints.php', 'Assigned. It is now under review.');
    }
}

// RULE: an answer is saved together with closing it
if ($is_staff && ($action === 'resolved' || $action === 'rejected')) {
    if ($old['status'] !== 'under_review' || $old['staff_id'] != $me['id']) {
        $error = 'Only the staff member it is assigned to can close it, while it is under review.';
    } elseif (trim($_POST['feedback']) === '') {
        $error = 'Write an answer before closing it.';
    } else {
        run('UPDATE complaint SET feedback = ?, solution_date = CURDATE(), status = ? WHERE complaint_id = ?',
            [$_POST['feedback'], $action, $id]);
        go('complaints.php', 'Answered and closed.');
    }
}

// staff see all of them, a patient only their own.
// is_match: 1 if the number is really a visit or appointment of this patient
$rows = run("SELECT c.*, p.full_name, u.name AS staff_name,
                    CASE c.about
                        WHEN 'visit' THEN EXISTS (SELECT 1 FROM doc_consults_patients v
                             WHERE v.patient_id = c.patient_id AND CAST(v.visit_id AS CHAR) = c.reference_no)
                        WHEN 'appointment' THEN EXISTS (SELECT 1 FROM appointment a
                             WHERE a.patient_id = c.patient_id AND CAST(a.appointment_id AS CHAR) = c.reference_no)
                    END AS is_match
               FROM complaint c
               JOIN patient p   ON p.patient_id  = c.patient_id
               LEFT JOIN user u ON u.employee_id = c.staff_id
              WHERE c.patient_id = ? OR ? = 'staff'
              ORDER BY c.status, c.complaint_id DESC", [$me['id'], $me['role']])->fetchAll();

// the Complain button in My visits opens this page as complaints.php?visit=3
$visit_no = $_GET['visit'] ?? '';

$page_title = 'Feedback and complaints';
require 'header.php';
?>

<h1>Feedback and complaints</h1>
<p class="hint"><?= $is_staff ? 'Assign each one to a staff member. That person answers and closes it.' : 'Tell us what went well or what went wrong.' ?></p>

<?php show_notes($error); ?>

<?php if (!$is_staff): ?>
    <form method="post" class="card">
        <label>This is <select name="kind"><?php options(['complaint' => 'A complaint', 'feedback' => 'Feedback']); ?></select></label>
        <label>It is about <select name="about"><?php options(['appointment' => 'Appointment no', 'visit' => 'Visit no', 'others' => 'Others'], $visit_no === '' ? 'others' : 'visit'); ?></select></label>
        <label>ID number, if you know it <input type="text" name="reference_no" maxlength="20" value="<?= e($visit_no) ?>" placeholder="You can leave this empty"></label>
        <label>What happened? <textarea name="description" rows="3" maxlength="2000" required></textarea></label>
        <button>Send</button>
    </form>
<?php endif; ?>

<?php if (!$rows): ?><p class="hint">Nothing here yet.</p><?php endif; ?>

<?php foreach ($rows as $row): ?>
    <section>
        <h2><?= e($row['kind']) ?> <?= $row['complaint_id'] ?>
            <span class="badge <?= ['pending' => 'warn', 'under_review' => 'warn', 'resolved' => 'ok', 'rejected' => 'busy'][$row['status']] ?>"><?= e(words($row['status'])) ?></span></h2>
        <?php if ($row['about'] !== 'others' || $row['reference_no'] !== null): ?>
            <p class="small-text">About: <?= e($row['about']) ?> <?= e($row['reference_no'] ?? '(no number given)') ?><?=
                $is_staff && $row['reference_no'] !== null && $row['is_match'] === 0 ? ' (not found in this patient\'s records)' : '' ?></p>
        <?php endif; ?>
        <p><?= nl2br(e($row['description'])) ?></p>
        <p class="small-text"><?= $is_staff ? e($row['full_name']) . ', ' : '' ?><?= e($row['submitted_date']) ?><?=
            $row['staff_name'] ? ' &middot; handled by ' . e($row['staff_name']) : '' ?></p>
        <?php if ($row['feedback'] !== null): ?>
            <p><strong>Answer, <?= e($row['solution_date']) ?>:</strong> <?= nl2br(e($row['feedback'])) ?></p>
        <?php endif; ?>

        <?php if ($is_staff && in_array($row['status'], ['pending', 'under_review'], true)): ?>
            <form method="post" class="row">
                <input type="hidden" name="complaint_id" value="<?= $row['complaint_id'] ?>">
                <label>Assign to <select name="staff_id"><?php options($staff, $row['staff_id']); ?></select></label>
                <button class="plain" name="action" value="assign">Assign</button>
            </form>
        <?php endif; ?>
        <?php if ($is_staff && $row['status'] === 'under_review' && $row['staff_id'] == $me['id']): ?>
            <br>
            <form method="post">
                <input type="hidden" name="complaint_id" value="<?= $row['complaint_id'] ?>">
                <label>Your answer <textarea name="feedback" rows="2" maxlength="2000" required></textarea></label>
                <button name="action" value="resolved">Resolve</button>
                <button class="plain" name="action" value="rejected">Reject</button>
            </form>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<?php require 'footer.php'; ?>
