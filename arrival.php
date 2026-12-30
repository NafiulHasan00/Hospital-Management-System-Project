<?php
// FEATURE 1. Staff register someone at the desk.
//   Regular:              only the patient account, refused when full
//   Emergency, ambulance: the account AND a visit, never refused

require 'auth.php';
require 'patient_form.php';
only_for('staff');
$error = '';

$doctors  = run("SELECT u.employee_id, CONCAT(u.name, ', ', d.specialization)
                   FROM user u JOIN doctor d ON d.employee_id = u.employee_id")->fetchAll(PDO::FETCH_KEY_PAIR);
$diseases = run('SELECT disease_name, disease_name FROM disease_catalog')->fetchAll(PDO::FETCH_KEY_PAIR);

// coming from the ambulance page: the request this patient belongs to
$request = run("SELECT * FROM ambulance_request
                 WHERE request_id = ? AND status = 'arrived' AND visit_id IS NULL", [$_GET['request'] ?? 0])->fetch();

if ($_POST) {
    $type   = $_POST['arrival'];
    $urgent = $type !== 'regular';
    $old_id = $urgent ? (int) $_POST['patient_id'] : 0;            // a returning patient

    if ($old_id) {
        if (!run('SELECT 1 FROM patient WHERE patient_id = ?', [$old_id])->fetch()) {
            $error = "There is no patient with ID $old_id.";
        }
        if (run("SELECT 1 FROM doc_consults_patients WHERE patient_id = ? AND status <> 'closed'", [$old_id])->fetch()) {
            $error = "Patient $old_id is already in the hospital.";
        }
    } else {
        $error = check_patient_form();
        $same  = run('SELECT patient_id FROM patient WHERE phone_num = ?', [$_POST['phone']])->fetch();
        if ($same) {
            $error .= "This phone number belongs to patient {$same['patient_id']}. For an emergency, enter that ID as the returning patient.";
        }
    }
    if ($urgent && (!$_POST['doctor_id'] || !$_POST['disease'])) {
        $error .= 'Pick a doctor and a complaint.';
    }
    $room = run('SELECT * FROM hospital_occupancy')->fetch();
    if (!$urgent && $room['current_patients'] >= $room['max_capacity']) {
        $error = 'Hospital at full capacity. Only emergency and ambulance patients can be registered now.';
    }

    if (!$error) {
        // all of these are saved together, or none of them
        $db->beginTransaction();
        $patient_id = $old_id ?: add_patient();
        $message    = "Patient $patient_id is registered. They can log in and book a doctor.";

        if ($urgent) {
            run("INSERT INTO doc_consults_patients (patient_id, doctor_id, visit_type, current_stage, consultation_start_time)
                 VALUES (?, ?, ?, 'consultation', NOW())", [$patient_id, $_POST['doctor_id'], $type]);
            $visit_id = new_id();
            run('INSERT INTO diseases (visit_id, diseases) VALUES (?, ?)', [$visit_id, $_POST['disease']]);
            if ($request) {
                run('UPDATE ambulance_request SET visit_id = ? WHERE request_id = ?', [$visit_id, $request['request_id']]);
            }
            $message = "Patient $patient_id is with the doctor now, on visit $visit_id.";
        }
        $db->commit();
        go('arrival.php', $message);
    }
}

$page_title = 'Register arrival';
require 'header.php';
?>

<h1>Register an arrival</h1>
<p class="hint">Regular patients are refused when the hospital is full. Emergency and ambulance patients never are.</p>

<?php show_notes($error); ?>

<form method="post" class="card">
    <label>Arrived as
        <select name="arrival" id="arrival"><?php options($request ? ['ambulance' => 'Ambulance']
                : ['regular' => 'Regular', 'emergency' => 'Emergency', 'ambulance' => 'Ambulance'], $_POST['arrival'] ?? ''); ?></select>
    </label>

    <div id="urgent">
        <label>Doctor
            <select name="doctor_id"><?php options(['' => 'Choose'] + $doctors, $_POST['doctor_id'] ?? ''); ?></select>
        </label>
        <label>Complaint
            <select name="disease"><?php options(['' => 'Choose'] + $diseases, $_POST['disease'] ?? ''); ?></select>
        </label>
        <label>Returning patient ID (leave empty for a new patient)
            <input type="number" name="patient_id" id="patient_id" min="1" value="<?= e($_POST['patient_id'] ?? '') ?>">
        </label>
    </div>

    <div id="details"><?php patient_boxes($_POST ?: ['name' => $request['patient_name'] ?? '', 'phone' => $request['caller_contact'] ?? '']); ?></div>

    <button type="submit">Register</button>
</form>

<script>
// show only the boxes this kind of arrival needs
const arrival = document.getElementById('arrival');
const oldId   = document.getElementById('patient_id');

function showBoxes() {
    const urgent = arrival.value !== 'regular';
    document.getElementById('urgent').hidden  = !urgent;
    document.getElementById('details').hidden = urgent && oldId.value !== '';
}
arrival.addEventListener('change', showBoxes);
oldId.addEventListener('input', showBoxes);
showBoxes();
</script>

<?php require 'footer.php'; ?>
