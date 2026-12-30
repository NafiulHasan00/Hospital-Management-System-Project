<?php
// The three jobs that more than one page needs.

const SLOTS = [1 => '10:00 AM', 2 => '1:00 PM', 3 => '4:00 PM'];

// FEATURE 2. Cancel an appointment. If that opens a slot, the first
// patient in its waiting list gets it (First In, First Out).
// Returns a message.
function cancel_appointment($id)
{
    global $db;
    $old = run('SELECT * FROM appointment WHERE appointment_id = ?', [$id])->fetch();

    $message = 'Cancelled.';
    $db->beginTransaction();
    run("UPDATE appointment SET status = 'cancelled' WHERE appointment_id = ?", [$id]);

    if ($old['status'] === 'booked') {
        $next = run("SELECT appointment_id, patient_id FROM appointment
                      WHERE doctor_id = ? AND appointment_date = ? AND slot_number = ? AND status = 'waiting'
                      ORDER BY appointment_id
                      LIMIT 1", [$old['doctor_id'], $old['appointment_date'], $old['slot_number']])->fetch();
        if ($next) {
            run("UPDATE appointment SET status = 'booked' WHERE appointment_id = ?", [$next['appointment_id']]);
            $message = "Cancelled. Patient {$next['patient_id']} was first in line and now has the slot.";
        }
    }
    $db->commit();
    return $message;
}

// FEATURE 8. Give a free bed to the first patient in the waiting list:
// highest severity score first, then earliest arrival.
function give_bed_to_next($bed_id, $bed_type)
{
    $next = run("SELECT visit_id FROM doc_consults_patients
                  WHERE status = 'waiting_for_bed' AND care_category = ?
                  ORDER BY severity_score DESC, arrival_time, visit_id
                  LIMIT 1", [$bed_type])->fetch();
    if (!$next) {
        return "Bed $bed_id is free.";
    }
    run("UPDATE doc_consults_patients
            SET bed_id = ?, admit_date = CURDATE(), status = 'admitted'
          WHERE visit_id = ?", [$bed_id, $next['visit_id']]);
    run("UPDATE unit SET status = 'occupied' WHERE bed_id = ?", [$bed_id]);
    return "Bed $bed_id went straight to visit {$next['visit_id']}, first in the waiting list.";
}

// FEATURE 8. Release the bed of a visit. Returns a message.
function release_bed($visit_id)
{
    global $db;
    $visit = run("SELECT * FROM doc_consults_patients WHERE visit_id = ? AND status = 'admitted'", [$visit_id])->fetch();
    if (!$visit) {
        return 'This patient is not in a bed.';
    }
    $db->beginTransaction();
    run("UPDATE doc_consults_patients SET release_date = CURDATE(), status = 'active' WHERE visit_id = ?", [$visit_id]);
    run("UPDATE unit SET status = 'free' WHERE bed_id = ?", [$visit['bed_id']]);
    $message = give_bed_to_next($visit['bed_id'], $visit['care_category']);
    $db->commit();
    return $message;
}

// a coloured word for the status of an appointment
function show_status($status, $place)
{
    $colour = ['booked' => 'ok', 'waiting' => 'warn', 'cancelled' => 'busy', 'completed' => ''][$status];
    echo "<span class=\"badge $colour\">$status" . ($status === 'waiting' ? ", number $place in line" : '') . '</span>';
}
