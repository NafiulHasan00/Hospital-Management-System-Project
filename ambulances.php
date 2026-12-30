<?php
// FEATURE 6. Ambulances and their queue.
//   requested -> dispatched -> arrived
// A free ambulance always takes the oldest request.

require 'auth.php';
only_for('staff');
$error  = '';
$action = $_POST['action'] ?? '';

if ($action === 'dispatch') {
    $vehicle = $_POST['vehicle'];
    $free    = run("SELECT 1 FROM ambulance WHERE ambulance_vehicle_no = ? AND status = 'available'", [$vehicle])->fetch();

    // FOR UPDATE holds this request until COMMIT, so two staff
    // members cannot send two ambulances to the same patient
    $db->beginTransaction();
    $next = run("SELECT * FROM ambulance_request WHERE status = 'requested'
                  ORDER BY request_time, request_id LIMIT 1 FOR UPDATE")->fetch();
    if ($free && $next) {
        run("UPDATE ambulance_request
                SET ambulance_vehicle_no = ?, staff_id = ?, status = 'dispatched', dispatch_time = NOW()
              WHERE request_id = ?", [$vehicle, $me['id'], $next['request_id']]);
        run("UPDATE ambulance SET status = 'on_duty' WHERE ambulance_vehicle_no = ?", [$vehicle]);
        $db->commit();
        go('ambulances.php', "$vehicle is on its way to {$next['patient_name']}.");
    }
    $db->rollBack();
    $error = 'That ambulance is not available, or nobody is waiting.';
}

if ($action === 'arrive') {
    $request = run("SELECT * FROM ambulance_request WHERE request_id = ? AND status = 'dispatched'", [$_POST['request_id']])->fetch();
    if ($request) {
        $db->beginTransaction();
        run("UPDATE ambulance_request SET status = 'arrived' WHERE request_id = ?", [$request['request_id']]);
        run("UPDATE ambulance SET status = 'available' WHERE ambulance_vehicle_no = ?", [$request['ambulance_vehicle_no']]);
        $db->commit();
        go('ambulances.php', 'The ambulance has arrived and is free again. Now register the patient.');
    }
}

if ($action === 'add') {
    if (run('SELECT 1 FROM ambulance WHERE ambulance_vehicle_no = ?', [$_POST['vehicle']])->fetch()) {
        $error = 'That vehicle number is already registered.';
    } else {
        run('INSERT INTO ambulance (ambulance_vehicle_no, driver_name) VALUES (?, ?)', [$_POST['vehicle'], $_POST['driver_name']]);
        go('ambulances.php', 'Ambulance added.');
    }
}

$fleet    = run('SELECT * FROM ambulance')->fetchAll();
$waiting  = run("SELECT 1 FROM ambulance_request WHERE status = 'requested'")->fetch();
// the queue first (oldest on top), then the ones on the road, then arrived
$requests = run("SELECT * FROM ambulance_request
                  ORDER BY FIELD(status, 'requested', 'dispatched', 'arrived'), request_time, request_id")->fetchAll();

$page_title = 'Ambulances';
require 'header.php';
?>

<h1>Ambulances</h1>
<p class="hint">Requests are served in the order they came in.</p>

<?php show_notes($error); ?>

<section>
    <h2>Vehicles</h2>
    <table>
        <tr><th>Vehicle</th><th>Driver</th><th>Status</th><th></th></tr>
        <?php foreach ($fleet as $row): ?>
            <tr>
                <td><?= e($row['ambulance_vehicle_no']) ?></td>
                <td><?= e($row['driver_name']) ?></td>
                <td><span class="badge <?= $row['status'] === 'available' ? 'ok' : 'busy' ?>"><?= e(words($row['status'])) ?></span></td>
                <td>
                    <?php if ($row['status'] === 'available' && $waiting): ?>
                        <form method="post" class="inline">
                            <input type="hidden" name="vehicle" value="<?= e($row['ambulance_vehicle_no']) ?>">
                            <button class="small" name="action" value="dispatch">Send to next request</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    <form method="post" class="row">
        <label>Vehicle number <input type="text" name="vehicle" maxlength="20" required></label>
        <label>Driver <input type="text" name="driver_name" maxlength="60" required></label>
        <button class="plain" name="action" value="add">Add ambulance</button>
    </form>
</section>

<section>
    <h2>Requests</h2>
    <p><a class="button small" href="ambulance_request.php">New request by phone</a></p>
    <table>
        <tr><th>No.</th><th>Patient</th><th>Pickup</th><th>Contact</th><th>Asked</th><th>Vehicle</th><th>Status</th><th></th></tr>
        <?php foreach ($requests as $row): ?>
            <tr>
                <td><?= $row['request_id'] ?></td>
                <td><?= e($row['patient_name']) ?></td>
                <td><?= e($row['pickup_location']) ?></td>
                <td><?= e($row['caller_contact']) ?></td>
                <td><?= e(substr($row['request_time'], 5, 11)) ?></td>
                <td><?= e($row['ambulance_vehicle_no'] ?? '-') ?></td>
                <td><span class="badge <?= ['requested' => 'warn', 'dispatched' => 'busy', 'arrived' => 'ok'][$row['status']] ?>"><?= e($row['status']) ?></span></td>
                <td>
                    <?php if ($row['status'] === 'dispatched'): ?>
                        <form method="post" class="inline">
                            <input type="hidden" name="request_id" value="<?= $row['request_id'] ?>">
                            <button class="small" name="action" value="arrive">Arrived</button>
                        </form>
                    <?php elseif ($row['visit_id']): ?>
                        Visit <?= $row['visit_id'] ?>
                    <?php elseif ($row['status'] === 'arrived'): ?>
                        <a class="button small" href="arrival.php?request=<?= $row['request_id'] ?>">Register patient</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</section>

<?php require 'footer.php'; ?>
