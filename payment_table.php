<?php // The rows of $payments, used by bill.php and report.php ?>
<table>
    <tr><th>No.</th><th>When</th><th>Method</th><th>Paid</th><th>Due after</th></tr>
    <?php foreach ($payments as $row): ?>
        <tr>
            <td><?= $row['payment_no'] ?></td>
            <td><?= $row['payment_date'] ?></td>
            <td><?= $row['method'] ?></td>
            <td><?= $row['amount_paid'] ?></td>
            <td><?= $row['due'] ?></td>
        </tr>
    <?php endforeach; ?>
</table>
