-- ===========================================================
--  Hospital Patient Management System  (CSE370 - Group 8)
--  Sample data. The website loads it once, after 1_schema.sql.
--
--  Every account and card uses the password:  demo1234
--  Dates are counted from today, so the demo never looks old.
--  All people, phone numbers and cards here are made up.
--
--  The data is set up so each rule can be seen working:
--    both ICU beds are taken and three patients wait for one
--    slot 1 tomorrow with doctor 1 is booked, two are waiting
--    both ambulances are out and one request is queued
--    one medicine is low on stock and one is expired
--    visit 3 is partly paid, visit 4 is ready but has no bill
-- ===========================================================

USE hospital_pms;

SET @hash = '$2y$10$adwoeUcQcofH2YNm0GS5u.DkAdCWz42XRlIdyLcB2l61fs5W5EqUm';

INSERT INTO setting (name, value) VALUES
    ('max_capacity', 50),
    ('consultation_fee', 500),
    ('admission_fee', 200),
    ('ambulance_fee', 1000),
    ('discount_percent', 25);

INSERT INTO user (employee_id, name, phone_num, role, password) VALUES
    (1, 'Dr. Anika Rahman',   '01700000001', 'doctor', @hash),
    (2, 'Dr. Tanvir Ahmed',   '01700000002', 'doctor', @hash),
    (3, 'Dr. Farzana Karim',  '01700000003', 'doctor', @hash),
    (4, 'Dr. Imran Hossain',  '01700000004', 'doctor', @hash),
    (5, 'Rumana Akter',       '01700000005', 'staff',  @hash),
    (6, 'Sabbir Khan',        '01700000006', 'staff',  @hash),
    (7, 'Nusrat Jahan',       '01700000007', 'staff',  @hash);

INSERT INTO doctor (employee_id, specialization) VALUES
    (1, 'General Medicine'),
    (2, 'Orthopedics'),
    (3, 'Endocrinology'),
    (4, 'Infectious Diseases');

INSERT INTO staff (employee_id, job_role) VALUES
    (5, 'receptionist'),
    (6, 'dispatcher'),
    (7, 'pharmacy');

INSERT INTO disease_catalog (disease_name, specialization) VALUES
    ('Fever',           'General Medicine'),
    ('Fracture',        'Orthopedics'),
    ('Diabetes',        'Endocrinology'),
    ('Infections',      'Infectious Diseases'),
    ('General Illness', 'General Medicine');

INSERT INTO patient (patient_id, full_name, age, gender, blood_group, phone_num, password) VALUES
    (1,  'Arif Chowdhury',  34, 'male',   'B+',  '01800000001', @hash),
    (2,  'Salma Begum',     58, 'female', 'O+',  '01800000002', @hash),
    (3,  'Kamal Uddin',     61, 'male',   'A+',  '01800000003', @hash),
    (4,  'Mitu Das',        22, 'female', 'AB+', '01800000004', @hash),
    (5,  'Rafiq Islam',     47, 'male',   'O-',  '01800000005', @hash),
    (6,  'Shirin Sultana',  39, 'female', 'A-',  '01800000006', @hash),
    (7,  'Jamal Mia',       66, 'male',   'B-',  '01800000007', @hash),
    (8,  'Tania Haque',     51, 'female', 'O+',  '01800000008', @hash),
    (9,  'Habib Sarkar',    73, 'male',   'A+',  '01800000009', @hash),
    (10, 'Laila Yasmin',    45, 'female', 'B+',  '01800000010', @hash),
    (11, 'Sohel Rana',      29, 'male',   'O+',  '01800000011', @hash),
    (12, 'Priya Saha',      18, 'female', 'AB-', '01800000012', @hash);

INSERT INTO bed_rate (bed_type, daily_rate) VALUES ('ICU', 3000), ('CCU', 2000);

INSERT INTO unit (bed_id, bed_type, status) VALUES
    (1, 'ICU', 'occupied'),
    (2, 'ICU', 'occupied'),
    (3, 'CCU', 'occupied'),
    (4, 'CCU', 'free'),
    (5, 'CCU', 'free');

INSERT INTO medicine (medicine_id, medicine_name, unit_price, expiry_date, stock_quantity, low_stock_level) VALUES
    (1, 'Paracetamol 500mg',    2.00,   CURRENT_DATE + INTERVAL 400 DAY, 500, 50),
    (2, 'Ceftriaxone 1g',       120.00, CURRENT_DATE + INTERVAL 300 DAY, 80,  20),
    (3, 'Insulin 10ml',         450.00, CURRENT_DATE + INTERVAL 200 DAY, 6,   10),
    (4, 'Amoxicillin 500mg',    8.00,   CURRENT_DATE - INTERVAL 15 DAY,  120, 30),
    (5, 'Ibuprofen 400mg',      4.00,   CURRENT_DATE + INTERVAL 500 DAY, 300, 40);

INSERT INTO medicine_restock (staff_id, medicine_id, restock_date, restock_quantity) VALUES
    (7, 1, NOW() - INTERVAL 30 DAY, 300),
    (7, 2, NOW() - INTERVAL 20 DAY, 50),
    (7, 5, NOW() - INTERVAL 20 DAY, 200);

INSERT INTO equipment (equipment_id, equipment_name, quantity, bought_date, staff_id) VALUES
    (1, 'Ventilator',      4,  CURRENT_DATE - INTERVAL 700 DAY, 5),
    (2, 'ECG Machine',     3,  CURRENT_DATE - INTERVAL 500 DAY, 5),
    (3, 'Wheelchair',      12, CURRENT_DATE - INTERVAL 250 DAY, 5);

-- Appointments 5, 6 and 7 want the same slot: one booked, two waiting
INSERT INTO appointment (appointment_id, patient_id, doctor_id, disease, appointment_date, slot_number, status) VALUES
    (1, 1,  1, 'Fever',           CURRENT_DATE - INTERVAL 12 DAY, 1, 'completed'),
    (2, 4,  2, 'Fracture',        CURRENT_DATE - INTERVAL 1 DAY,  2, 'completed'),
    (3, 11, 1, 'General Illness', CURRENT_DATE,                   1, 'booked'),
    (4, 10, 3, 'Diabetes',        CURRENT_DATE - INTERVAL 2 DAY,  3, 'completed'),
    (5, 1,  1, 'Fever',           CURRENT_DATE + INTERVAL 1 DAY,  1, 'booked'),
    (6, 4,  1, 'General Illness', CURRENT_DATE + INTERVAL 1 DAY,  1, 'waiting'),
    (7, 12, 1, 'Fever',           CURRENT_DATE + INTERVAL 1 DAY,  1, 'waiting');

INSERT INTO doc_consults_patients (visit_id, patient_id, doctor_id, appointment_id, bed_id, visit_type, severity_score,
                   current_stage, status, arrival_time, consultation_start_time,
                   admit_date, release_date, treatment_notes) VALUES
    -- finished and paid
    (1,  1,  1, 1,    NULL, 'regular',   3,    'discharged', 'closed',
         CURRENT_DATE - INTERVAL 12 DAY + INTERVAL 9 HOUR, CURRENT_DATE - INTERVAL 12 DAY + INTERVAL 10 HOUR,
         NULL, NULL, 'Viral fever. Rest, fluids and paracetamol.'),
    (2,  2,  4, NULL, 1,    'ambulance', 9,    'discharged', 'closed',
         CURRENT_DATE - INTERVAL 10 DAY + INTERVAL 7 HOUR, CURRENT_DATE - INTERVAL 10 DAY + INTERVAL 7 HOUR,
         CURRENT_DATE - INTERVAL 10 DAY, CURRENT_DATE - INTERVAL 6 DAY, 'Severe infection treated in ICU, recovered.'),
    -- treatment over, money still owed
    (3,  3,  3, NULL, 3,    'emergency', 6,    'ready_for_discharge', 'active',
         CURRENT_DATE - INTERVAL 5 DAY + INTERVAL 14 HOUR, CURRENT_DATE - INTERVAL 5 DAY + INTERVAL 14 HOUR,
         CURRENT_DATE - INTERVAL 5 DAY, CURRENT_DATE - INTERVAL 2 DAY, 'Blood sugar brought under control.'),
    (4,  4,  2, 2,    NULL, 'regular',   2,    'ready_for_discharge', 'active',
         CURRENT_DATE - INTERVAL 1 DAY + INTERVAL 12 HOUR, CURRENT_DATE - INTERVAL 1 DAY + INTERVAL 13 HOUR,
         NULL, NULL, 'Hairline fracture, splint applied.'),
    -- in the two ICU beds
    (5,  5,  4, NULL, 1,    'emergency', 10,   'treatment', 'admitted',
         CURRENT_DATE - INTERVAL 3 DAY + INTERVAL 2 HOUR, CURRENT_DATE - INTERVAL 3 DAY + INTERVAL 2 HOUR,
         CURRENT_DATE - INTERVAL 3 DAY, NULL, 'On ventilator support.'),
    (6,  6,  1, NULL, 2,    'ambulance', 8,    'treatment', 'admitted',
         CURRENT_DATE - INTERVAL 1 DAY + INTERVAL 20 HOUR, CURRENT_DATE - INTERVAL 1 DAY + INTERVAL 20 HOUR,
         CURRENT_DATE - INTERVAL 1 DAY, NULL, 'Under observation.'),
    -- waiting for an ICU bed: 8 goes first, then 9, then 7
    (7,  7,  1, NULL, NULL, 'emergency', 8,    'treatment', 'waiting_for_bed', NOW() - INTERVAL 3 HOUR,    NOW() - INTERVAL 3 HOUR,    NULL, NULL, NULL),
    (8,  8,  4, NULL, NULL, 'emergency', 9,    'treatment', 'waiting_for_bed', NOW() - INTERVAL 1 HOUR,    NOW() - INTERVAL 1 HOUR,    NULL, NULL, NULL),
    (9,  9,  4, NULL, NULL, 'emergency', 9,    'treatment', 'waiting_for_bed', NOW() - INTERVAL 30 MINUTE, NOW() - INTERVAL 30 MINUTE, NULL, NULL, NULL),
    -- in a CCU bed
    (10, 10, 3, 4,    3,    'regular',   5,    'treatment', 'admitted',
         CURRENT_DATE - INTERVAL 2 DAY + INTERVAL 15 HOUR, CURRENT_DATE - INTERVAL 2 DAY + INTERVAL 16 HOUR,
         CURRENT_DATE - INTERVAL 2 DAY, NULL, NULL),
    -- just arrived, not scored yet
    (11, 11, 1, 3,    NULL, 'regular',   NULL, 'registered', 'active', NOW(), NULL, NULL, NULL, NULL);

INSERT INTO diseases (visit_id, diseases) VALUES
    (1, 'Fever'), (2, 'Infections'), (2, 'Fever'), (3, 'Diabetes'), (4, 'Fracture'),
    (5, 'Infections'), (6, 'General Illness'), (7, 'General Illness'), (8, 'Infections'),
    (9, 'Infections'), (10, 'Diabetes'), (11, 'General Illness');

INSERT INTO lab_test (test_id, test_name, price, discount_available) VALUES
    (1, 'Blood Panel', 800.00,  TRUE),
    (2, 'X-Ray',       1000.00, TRUE),
    (3, 'MRI Scan',    6000.00, FALSE);

INSERT INTO doc_cons_patient_lab_test (visit_id, test_id, test_date, discounted_price_test, result) VALUES
    (1, 1, NOW() - INTERVAL 12 DAY, 600.00, 'Normal'),
    (2, 1, NOW() - INTERVAL 10 DAY, 600.00, 'High white cell count'),
    (2, 2, NOW() - INTERVAL 10 DAY, 750.00, 'Chest infection visible'),
    (4, 2, NOW() - INTERVAL 1 DAY,  750.00, 'Hairline fracture, left wrist'),
    (6, 1, NOW() - INTERVAL 5 HOUR, 600.00, NULL);

-- discounted_price is for one unit, 25% already taken off
INSERT INTO prescription (visit_id, medicine_id, dosage, quantity, discounted_price) VALUES
    (1, 1, '1 tablet, 4 times a day, 5 days', 20, 1.50),
    (2, 2, '1 vial, twice a day, 4 days',     8,  90.00),
    (3, 3, '10 units before breakfast',       2,  337.50),
    (4, 5, '1 tablet, twice a day, 5 days',   10, 3.00),
    (5, 2, '1 vial, twice a day',             6,  90.00);

INSERT INTO ambulance (ambulance_vehicle_no, driver_name, status) VALUES
    ('DHK-AMB-01', 'Belal Hossain', 'on_duty'),
    ('DHK-AMB-02', 'Monir Ali',     'on_duty');

INSERT INTO ambulance_request (request_id, staff_id, ambulance_vehicle_no, visit_id, patient_name,
                               pickup_location, caller_contact, status, request_time, dispatch_time) VALUES
    (1, 6, 'DHK-AMB-01', 2,    'Salma Begum',    'Mohakhali',  '01900000001', 'arrived',
        CURRENT_DATE - INTERVAL 10 DAY + INTERVAL 6 HOUR,  CURRENT_DATE - INTERVAL 10 DAY + INTERVAL 370 MINUTE),
    (2, 6, 'DHK-AMB-02', 6,    'Shirin Sultana', 'Badda',      '01900000002', 'arrived',
        CURRENT_DATE - INTERVAL 1 DAY + INTERVAL 19 HOUR,  CURRENT_DATE - INTERVAL 1 DAY + INTERVAL 1150 MINUTE),
    (3, 6, 'DHK-AMB-01', NULL, 'Nasir Uddin',    'Gulshan 1',  '01900000003', 'dispatched', NOW() - INTERVAL 25 MINUTE, NOW() - INTERVAL 20 MINUTE),
    (4, 6, 'DHK-AMB-02', NULL, 'Moushumi Roy',   'Banani',     '01900000004', 'dispatched', NOW() - INTERVAL 15 MINUTE, NOW() - INTERVAL 12 MINUTE),
    (5, NULL, NULL,      NULL, 'Delwar Kabir',   'Rampura',    '01900000005', 'requested',  NOW() - INTERVAL 5 MINUTE,  NULL);

INSERT INTO bill (bill_id, visit_id, consultation_fee, admission_fee, bed_fee, ambulance_fee,
                  medicine_total, lab_total, payment_status) VALUES
    (1, 1, 500, 200, 0,     0,    30.00,  600.00,  'paid'),      -- total 1330
    (2, 2, 500, 200, 12000, 1000, 720.00, 1350.00, 'paid'),      -- total 15770, 4 ICU days
    (3, 3, 500, 200, 6000,  0,    675.00, 0,       'partial');   -- total 7375, 3 CCU days

INSERT INTO demo_card (card_number, holder_name, card_type, password) VALUES
    ('DEMO-1111-0001', 'Arif Chowdhury', 'debit',  @hash),
    ('DEMO-2222-0002', 'Kamal Uddin',    'credit', @hash);

INSERT INTO payment (bill_id, payment_no, method, card_number, amount_paid, due, payment_date) VALUES
    (1, 1, 'card', 'DEMO-1111-0001', 1330.00,  0,       NOW() - INTERVAL 12 DAY),
    (2, 1, 'cash', NULL,             10000.00, 5770.00, NOW() - INTERVAL 6 DAY),
    (2, 2, 'cash', NULL,             5770.00,  0,       NOW() - INTERVAL 6 DAY + INTERVAL 1 HOUR),
    (3, 1, 'cash', NULL,             3000.00,  4375.00, NOW() - INTERVAL 1 DAY);

INSERT INTO report (patient_id, report_id, bill_id, issue_date) VALUES
    (1, 1, 1, CURRENT_DATE - INTERVAL 12 DAY),
    (2, 1, 2, CURRENT_DATE - INTERVAL 6 DAY);

INSERT INTO complaint (complaint_id, patient_id, staff_id, kind, description, status, submitted_date, feedback, solution_date) VALUES
    (1, 1, 5,    'complaint', 'Waited 40 minutes past my slot.',       'resolved',     CURRENT_DATE - INTERVAL 11 DAY, 'Apologised. Slot times are now checked every hour.', CURRENT_DATE - INTERVAL 9 DAY),
    (2, 2, 5,    'feedback',  'The ICU nurses were very kind.',        'resolved',     CURRENT_DATE - INTERVAL 5 DAY,  'Thank you, passed on to the team.', CURRENT_DATE - INTERVAL 4 DAY),
    (3, 3, 7,    'complaint', 'Insulin was not available on day one.', 'under_review', CURRENT_DATE - INTERVAL 2 DAY,  NULL, NULL),
    (4, 4, NULL, 'complaint', 'The X-ray room was hard to find.',      'pending',      CURRENT_DATE,                   NULL, NULL);
