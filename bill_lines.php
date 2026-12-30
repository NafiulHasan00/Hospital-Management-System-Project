<?php // The charges of $bill, used by bill.php and report.php ?>
<tr><td>Consultation fee</td><td><?= $bill['consultation_fee'] ?></td></tr>
<tr><td>Admission fee</td><td><?= $bill['admission_fee'] ?></td></tr>
<tr><td>Room charge<?= $visit['bed_id'] ? ", {$visit['stay_days']} day(s) in {$visit['care_category']}" : ', outdoor' ?></td><td><?= $bill['bed_fee'] ?></td></tr>
<tr><td>Ambulance fee</td><td><?= $bill['ambulance_fee'] ?></td></tr>
<tr><td>Medicines, 25% off</td><td><?= $bill['medicine_total'] ?></td></tr>
<tr><td>Lab tests, after discount</td><td><?= $bill['lab_total'] ?></td></tr>
