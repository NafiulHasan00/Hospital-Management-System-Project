<?php
// FEATURE 7. Medicine stock, expiry dates and restocking.

require 'auth.php';
only_for('staff');
$error  = '';
$action = $_POST['action'] ?? '';
$id     = $_POST['medicine_id'] ?? 0;
$old    = run('SELECT * FROM medicine WHERE medicine_id = ?', [$id])->fetch();

if ($action === 'add') {
    if ($_POST['unit_price'] <= 0) {
        $error = 'The price must be more than zero.';
    } else {
        run('INSERT INTO medicine (medicine_name, unit_price, expiry_date, stock_quantity, low_stock_level)
             VALUES (?, ?, ?, ?, ?)',
            [$_POST['medicine_name'], $_POST['unit_price'], $_POST['expiry_date'], $_POST['stock_quantity'], $_POST['low_stock_level']]);
        go('medicines.php', 'Medicine registered.');
    }
}

if ($action === 'restock') {
    if ($_POST['expiry_date'] <= date('Y-m-d')) {
        $error = 'The new expiry date must be after today.';
    } elseif ($old['stock_quantity'] > 0 && $old['expiry_date'] < date('Y-m-d')) {
        $error = 'Throw out the expired stock first.';
    } else {
        // some old packs left? then the earlier of the two dates counts
        $expiry = $old['stock_quantity'] > 0 ? min($old['expiry_date'], $_POST['expiry_date']) : $_POST['expiry_date'];

        $db->beginTransaction();
        run('INSERT INTO medicine_restock (staff_id, medicine_id, restock_quantity) VALUES (?, ?, ?)',
            [$me['id'], $id, $_POST['quantity']]);
        run('UPDATE medicine SET stock_quantity = stock_quantity + ?, expiry_date = ? WHERE medicine_id = ?',
            [$_POST['quantity'], $expiry, $id]);
        $db->commit();
        go('medicines.php', 'Restocked.');
    }
}

if ($action === 'throw_out') {
    if ($old['expiry_date'] >= date('Y-m-d')) {
        $error = 'This medicine has not expired.';
    } else {
        run('UPDATE medicine SET stock_quantity = 0 WHERE medicine_id = ?', [$id]);
        go('medicines.php', 'Expired stock thrown out.');
    }
}

$medicines = run('SELECT *, stock_quantity <= low_stock_level AS is_low_stock, expiry_date < CURDATE() AS is_expired
                    FROM medicine ORDER BY medicine_name')->fetchAll();
$history   = run('SELECT r.restock_date, r.restock_quantity, m.medicine_name, u.name
                    FROM medicine_restock r
                    JOIN medicine m ON m.medicine_id = r.medicine_id
                    JOIN user u     ON u.employee_id = r.staff_id
                   ORDER BY r.restock_date DESC LIMIT 20')->fetchAll();

$page_title = 'Medicines';
require 'header.php';
?>

<h1>Medicines</h1>
<p class="hint">Stock goes down when a doctor prescribes, and up when you restock here.</p>

<?php show_notes($error); ?>

<section>
    <h2>Stock</h2>
    <table>
        <tr><th>Medicine</th><th>Price</th><th>Stock</th><th>Low at</th><th>Expires</th><th></th><th>Restock: quantity, new expiry</th></tr>
        <?php foreach ($medicines as $row): ?>
            <tr>
                <td><?= e($row['medicine_name']) ?></td>
                <td><?= e($row['unit_price']) ?></td>
                <td><?= $row['stock_quantity'] ?></td>
                <td><?= $row['low_stock_level'] ?></td>
                <td><?= e($row['expiry_date']) ?></td>
                <td>
                    <?php if ($row['is_expired']): ?><span class="badge busy">expired</span><?php endif; ?>
                    <?php if ($row['is_low_stock']): ?><span class="badge warn">low stock</span><?php endif; ?>
                </td>
                <td>
                    <form method="post" class="inline">
                        <input type="hidden" name="medicine_id" value="<?= $row['medicine_id'] ?>">
                        <?php if ($row['is_expired'] && $row['stock_quantity'] > 0): ?>
                            <button class="small plain" name="action" value="throw_out">Throw out</button>
                        <?php else: ?>
                            <input class="tiny" type="number" name="quantity" min="1" value="50" required>
                            <input class="date" type="date" name="expiry_date" value="<?= date('Y-m-d', strtotime('+1 year')) ?>" required>
                            <button class="small" name="action" value="restock">Add</button>
                        <?php endif; ?>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</section>

<section>
    <h2>Register a medicine</h2>
    <form method="post" class="row">
        <label>Name <input type="text" name="medicine_name" maxlength="60" required></label>
        <label>Unit price <input type="number" name="unit_price" step="0.01" min="0.01" required></label>
        <label>Stock <input type="number" name="stock_quantity" min="0" value="0" required></label>
        <label>Low at <input type="number" name="low_stock_level" min="0" value="10" required></label>
        <label>Expires <input type="date" name="expiry_date" required></label>
        <button name="action" value="add">Register</button>
    </form>
</section>

<section>
    <h2>Restock history</h2>
    <table>
        <tr><th>When</th><th>Medicine</th><th>Quantity</th><th>By</th></tr>
        <?php foreach ($history as $row): ?>
            <tr>
                <td><?= e($row['restock_date']) ?></td>
                <td><?= e($row['medicine_name']) ?></td>
                <td><?= $row['restock_quantity'] ?></td>
                <td><?= e($row['name']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</section>

<?php require 'footer.php'; ?>
