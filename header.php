<?php
// Shared top of every page. Set $page_title before requiring this.

// the pages each role is allowed to open, shown as the nav links
$links = [
    'patient' => ['dashboard.php' => 'My visits', 'booking.php' => 'Appointments',
                  'complaints.php' => 'Feedback', 'ambulance_request.php' => 'Ambulance'],
    'doctor'  => ['dashboard.php' => 'Dashboard', 'appointments.php' => 'Appointments'],
    'staff'   => ['dashboard.php' => 'Dashboard', 'appointments.php' => 'Appointments',
                  'arrival.php' => 'Register arrival', 'emergencies.php' => 'Emergencies',
                  'ambulances.php' => 'Ambulances', 'beds.php' => 'Beds', 'billing.php' => 'Billing',
                  'medicines.php' => 'Medicines', 'equipment.php' => 'Equipment',
                  'complaints.php' => 'Complaints', 'employees.php' => 'Employees'],
];

$here = basename($_SERVER['PHP_SELF']);          // to mark the page you are on
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title ?? 'Hospital Patient Management System') ?></title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<nav>
    <a class="brand" href="index.php">Hospital PMS</a>

    <?php if ($me): ?>
        <?php foreach ($links[$me['role']] as $file => $label): ?>
            <a href="<?= $file ?>" class="<?= $here === $file ? 'here' : '' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    <?php endif; ?>

    <span class="right">
        <?php if ($me): ?>
            <span class="who"><?= e($me['name']) ?> &middot; <?= e($me['role']) ?></span>
            <a href="logout.php">Log out</a>
        <?php else: ?>
            <a href="login.php" class="<?= $here === 'login.php' ? 'here' : '' ?>">Log in</a>
            <a href="signup.php" class="<?= $here === 'signup.php' ? 'here' : '' ?>">Sign up</a>
        <?php endif; ?>
    </span>
</nav>

<main>
