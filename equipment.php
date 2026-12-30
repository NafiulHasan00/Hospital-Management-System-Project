<?php
// FEATURE 7. Equipment the hospital owns.

require 'auth.php';
only_for('staff');
$error  = '';
$action = $_POST['action'] ?? '';

if ($action === 'add') {
    run('INSERT INTO equipment (equipment_name, quantity, bought_date, staff_id) VALUES (?, ?, ?, ?)',
        [$_POST['equipment_name'], $_POST['quantity'], $_POST['bought_date'], $me['id']]);
    go('equipment.php', 'Added.');
}
if ($action === 'change') {
    run('UPDATE equipment SET quantity = ? WHERE equipment_id = ?', [$_POST['quantity'], $_POST['equipment_id']]);
    go('equipment.php', 'Quantity changed.');
}
if ($action === 'remove') {
    run('DELETE FROM equipment WHERE equipment_id = ?', [$_POST['equipment_id']]);
    go('equipment.php', 'Removed.');
}

$items = run('SELECT e.*, u.name AS added_by
                FROM equipment e
                LEFT JOIN user u ON u.employee_id = e.staff_id
               ORDER BY e.equipment_name')->fetchAll();

$page_title = 'Equipment';
require 'header.php';
?>

<h1>Equipment</h1>
<p class="hint">What the hospital owns, and who recorded it.</p>

<?php show_notes($error); ?>

<section>
    <h2>Items</h2>
    <table>
        <tr><th>Item</th><th>Bought</th><th>Recorded by</th><th>Quantity</th></tr>
        <?php foreach ($items as $row): ?>
            <tr>
                <td><?= e($row['equipment_name']) ?></td>
                <td><?= e($row['bought_date']) ?></td>
                <td><?= e($row['added_by'] ?? '-') ?></td>
                <td>
                    <form method="post" class="inline">
                        <input type="hidden" name="equipment_id" value="<?= $row['equipment_id'] ?>">
                        <input class="tiny" type="number" name="quantity" min="0" value="<?= $row['quantity'] ?>" required>
                        <button class="small" name="action" value="change">Save</button>
                        <button class="small plain" name="action" value="remove">Remove</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</section>

<section>
    <h2>Add an item</h2>
    <form method="post" class="row">
        <label>Name <input type="text" name="equipment_name" maxlength="60" required></label>
        <label>Quantity <input type="number" name="quantity" min="0" value="1" required></label>
        <label>Bought on <input type="date" name="bought_date" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required></label>
        <button name="action" value="add">Add</button>
    </form>
</section>

<?php require 'footer.php'; ?>
