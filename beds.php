<?php
// FEATURES 7 and 8. ICU and CCU beds, and the priority waiting list.

require 'auth.php';
require 'functions.php';
only_for('staff');
$error  = '';
$action = $_POST['action'] ?? '';

if ($action === 'release') {
    go('beds.php', release_bed($_POST['visit_id']));
}
if ($action === 'add') {
    $db->beginTransaction();
    run('INSERT INTO unit (bed_type) VALUES (?)', [$_POST['bed_type']]);
    $message = give_bed_to_next(new_id(), $_POST['bed_type']);
    $db->commit();
    go('beds.php', 'Bed added. ' . $message);
}
if ($action === 'remove') {
    // the FOREIGN KEY from visits would refuse this too
    if (run('SELECT 1 FROM doc_consults_patients WHERE bed_id = ?', [$_POST['bed_id']])->fetch()) {
        $error = 'This bed was used by earlier visits, so its record is kept.';
    } else {
        run('DELETE FROM unit WHERE bed_id = ?', [$_POST['bed_id']]);
        go('beds.php', 'The bed is removed.');
    }
}

$counts  = run('SELECT * FROM bed_availability')->fetchAll();            // a VIEW with GROUP BY
$beds    = run('SELECT b.bed_id, b.bed_type, b.status, r.daily_rate, v.visit_id, v.severity_score, v.admit_date, p.full_name
                  FROM unit b
                  JOIN bed_rate r ON r.bed_type = b.bed_type
                  LEFT JOIN doc_consults_patients v ON v.occupied_bed = b.bed_id
                  LEFT JOIN patient p ON p.patient_id = v.patient_id
                 ORDER BY b.bed_type, b.bed_id')->fetchAll();
$waiting = run('SELECT * FROM bed_waiting_list
                 ORDER BY care_category, severity_score DESC, arrival_time, visit_id')->fetchAll();   // a VIEW

$page_title = 'Beds';
require 'header.php';
?>

<h1>ICU and CCU beds</h1>
<p class="hint">A released bed goes to the patient with the highest severity score. If scores are equal, whoever arrived first.</p>

<?php show_notes($error); ?>

<section>
    <h2>Beds</h2>
    <div class="stats">
        <?php foreach ($counts as $row): ?>
            <div class="stat"><span class="figure"><?= $row['free'] ?> of <?= $row['total'] ?></span>
                <span class="label"><?= e($row['bed_type']) ?> beds free</span></div>
        <?php endforeach; ?>
    </div>
    <table>
        <tr><th>Bed</th><th>Type</th><th>Per day</th><th>Status</th><th>Patient</th><th>Score</th><th>Since</th><th></th></tr>
        <?php foreach ($beds as $row): ?>
            <tr>
                <td><?= $row['bed_id'] ?></td>
                <td><?= e($row['bed_type']) ?></td>
                <td><?= e($row['daily_rate']) ?></td>
                <td><span class="badge <?= $row['status'] === 'free' ? 'ok' : 'busy' ?>"><?= e($row['status']) ?></span></td>
                <td><?= $row['visit_id'] ? e($row['full_name']) . ', visit ' . $row['visit_id'] : '-' ?></td>
                <td><?= $row['severity_score'] ?? '-' ?></td>
                <td><?= e($row['admit_date'] ?? '-') ?></td>
                <td>
                    <?php if ($row['visit_id']): ?>
                        <form method="post" class="inline">
                            <input type="hidden" name="visit_id" value="<?= $row['visit_id'] ?>">
                            <button class="small plain" name="action" value="release">Release</button>
                        </form>
                    <?php else: ?>
                        <form method="post" class="inline">
                            <input type="hidden" name="bed_id" value="<?= $row['bed_id'] ?>">
                            <button class="small plain" name="action" value="remove">Remove</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    <form method="post" class="row">
        <label>Add a bed <select name="bed_type"><?php options(['ICU' => 'ICU', 'CCU' => 'CCU']); ?></select></label>
        <button name="action" value="add">Add bed</button>
    </form>
</section>

<section>
    <h2>Priority waiting list</h2>
    <?php if (!$waiting): ?>
        <p class="hint">Nobody is waiting.</p>
    <?php else: ?>
        <table>
            <tr><th>Needs</th><th>Place</th><th>Patient</th><th>Score</th><th>Arrived</th></tr>
            <?php $place = []; ?>
            <?php foreach ($waiting as $row): ?>
                <?php $type = $row['care_category']; $place[$type] = ($place[$type] ?? 0) + 1; ?>
                <tr>
                    <td><?= e($type) ?></td>
                    <td><?= $place[$type] ?></td>
                    <td><?= e($row['full_name']) ?>, visit <?= $row['visit_id'] ?></td>
                    <td><?= $row['severity_score'] ?></td>
                    <td><?= e($row['arrival_time']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</section>

<?php require 'footer.php'; ?>
