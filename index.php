<?php
// Home page.

require 'auth.php';
if ($me) {
    go('dashboard.php');
}

$page_title = 'Hospital Patient Management System';
require 'header.php';
?>

<div class="hero">
    <h1>Hospital Patient Management System</h1>
    <p>Patient intake, treatment costs and hospital resources in one place.</p>
    <p>
        <a class="button" href="signup.php">Sign up</a>
        <a class="button plain" href="login.php">Log in</a>
        <a class="button plain" href="ambulance_request.php">Request an ambulance</a>
    </p>
</div>

<div class="grid">
    <section>
        <h2>Patients</h2>
        <p>Register with your details and follow your visits, bills and reports.</p>
    </section>

    <section>
        <h2>Doctors</h2>
        <p>Score the severity, order tests, prescribe and finish the treatment.</p>
    </section>

    <section>
        <h2>Staff</h2>
        <p>Handle arrivals, beds, ambulances, billing and stock.</p>
    </section>
</div>

<?php require 'footer.php'; ?>
