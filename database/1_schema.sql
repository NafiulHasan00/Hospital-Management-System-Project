-- ===========================================================
--  Hospital Patient Management System  (CSE370 - Group 8)
--  The complete database, all 9 features.
--
--  HOW TO RUN IT
--  The website runs this by itself on the first visit. By hand:
--  phpMyAdmin -> Import -> 1_schema.sql, then 2_sample_data.sql.
--  It makes a new database called hospital_pms, so the older
--  `hospital` database and the current site are not touched.
--  To start again, drop hospital_pms and import both files.
--
--  Every table and column of our relational schema diagram is
--  here under its own name. Names are in lower case, with _ in
--  place of a space (LAB TEST -> lab_test).
--
--  TABLES AND COLUMNS ADDED TO THE DIAGRAM
--  New tables
--    setting          capacity limit, fees and discount
--    disease_catalog  the preset complaints and who treats them
--    bed_rate         daily rate per bed type (3NF: the rate depends
--                     on the type, not on the single bed)
--    demo_card        card payments are checked against it
--  New columns
--    appointment.disease             complaint is picked at booking
--    doc_consults_patients.arrival_time      orders the bed waiting list
--    doc_consults_patients.treatment_notes   for the discharge report
--    doc_cons_patient_lab_test.result        what the test found
--    medicine.low_stock_level        needed by the low-stock rule
--    ambulance_request.patient_name  Feature 6 asks for it
--    ambulance_request.request_time  orders the ambulance queue
--    complaint.kind                  feedback or complaint
--    complaint.about, reference_no   which appointment or visit it is about
--    payment.card_number             which demo card paid
--    report.issue_date               when it was released
--  Changed key
--    doc_cons_patient_lab_test   test_date joined the key, so a
--                    test can be repeated during one stay
--  Generated columns (the database fills them in by itself)
--    stay_days and total_amount are the derived attributes of the EER
--    care_category works out Regular, CCU or ICU from the score
--    booked_slot, occupied_bed, busy_vehicle  -> these three are
--    NULL when not in use. UNIQUE ignores NULL, so only rows that
--    really hold a slot, bed or ambulance can clash.
-- ===========================================================

CREATE DATABASE IF NOT EXISTS hospital_pms CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE hospital_pms;


-- ===========================================================
--  SHARED: settings and logins
-- ===========================================================

CREATE TABLE IF NOT EXISTS setting (
    name  VARCHAR(40) PRIMARY KEY,
    value INT NOT NULL
);

-- superclass of doctor and staff
CREATE TABLE IF NOT EXISTS user (
    employee_id INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(60)  NOT NULL CHECK (TRIM(name) <> ''),
    phone_num   VARCHAR(20)  NOT NULL UNIQUE,
    join_date   DATE         NOT NULL DEFAULT (CURRENT_DATE),
    role        ENUM('doctor','staff') NOT NULL,
    password    VARCHAR(255) NOT NULL                    -- a hash, never the typed password
);

CREATE TABLE IF NOT EXISTS doctor (
    employee_id    INT PRIMARY KEY,
    specialization VARCHAR(60) NOT NULL,
    FOREIGN KEY (employee_id) REFERENCES user(employee_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS staff (
    employee_id INT PRIMARY KEY,
    job_role    ENUM('receptionist','dispatcher','pharmacy') NOT NULL,
    FOREIGN KEY (employee_id) REFERENCES user(employee_id) ON DELETE CASCADE
);


-- ===========================================================
--  MEMBER 1  |  FEATURE 1: registration
-- ===========================================================

CREATE TABLE IF NOT EXISTS patient (
    patient_id  INT AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(60) NOT NULL CHECK (TRIM(full_name) <> ''),
    age         INT NOT NULL CHECK (age BETWEEN 1 AND 120),
    gender      ENUM('male','female') NOT NULL,
    blood_group ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    phone_num   VARCHAR(20)  NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL
);


-- ===========================================================
--  MEMBER 1  |  FEATURE 2: booking
-- ===========================================================

CREATE TABLE IF NOT EXISTS disease_catalog (
    disease_name   VARCHAR(40) PRIMARY KEY,
    specialization VARCHAR(60) NOT NULL                  -- which doctors to suggest
);

-- slot 1 = 10:00 AM, slot 2 = 1:00 PM, slot 3 = 4:00 PM
-- A 'waiting' row is the waiting list. Lowest appointment_id is
-- first in line, because ids are given out in order of asking.
CREATE TABLE IF NOT EXISTS appointment (
    appointment_id   INT AUTO_INCREMENT PRIMARY KEY,
    patient_id       INT NOT NULL,
    doctor_id        INT NOT NULL,
    disease          VARCHAR(40) NOT NULL,
    appointment_date DATE NOT NULL,
    slot_number      TINYINT NOT NULL CHECK (slot_number BETWEEN 1 AND 3),
    status           ENUM('booked','waiting','completed','cancelled') NOT NULL DEFAULT 'booked',

    booked_slot TINYINT AS (IF(status IN ('booked','completed'), slot_number, NULL)) STORED,

    -- RULE: one patient per doctor, date and slot
    UNIQUE KEY one_patient_per_slot (doctor_id, appointment_date, booked_slot),

    FOREIGN KEY (patient_id) REFERENCES patient(patient_id),
    FOREIGN KEY (doctor_id)  REFERENCES doctor(employee_id),
    FOREIGN KEY (disease)    REFERENCES disease_catalog(disease_name)
);


-- ===========================================================
--  MEMBER 2  |  FEATURE 7: beds, medicines, equipment
-- ===========================================================

CREATE TABLE IF NOT EXISTS bed_rate (
    bed_type   ENUM('ICU','CCU') PRIMARY KEY,
    daily_rate DECIMAL(8,2) NOT NULL CHECK (daily_rate > 0)
);

CREATE TABLE IF NOT EXISTS unit (
    bed_id   INT AUTO_INCREMENT PRIMARY KEY,
    bed_type ENUM('ICU','CCU') NOT NULL,
    status   ENUM('free','occupied') NOT NULL DEFAULT 'free',
    FOREIGN KEY (bed_type) REFERENCES bed_rate(bed_type)
);

CREATE TABLE IF NOT EXISTS medicine (
    medicine_id     INT AUTO_INCREMENT PRIMARY KEY,
    medicine_name   VARCHAR(60)  NOT NULL,
    unit_price      DECIMAL(8,2) NOT NULL CHECK (unit_price > 0),
    expiry_date     DATE NOT NULL,
    stock_quantity  INT NOT NULL CHECK (stock_quantity >= 0),   -- RULE: never below zero
    low_stock_level INT NOT NULL DEFAULT 10 CHECK (low_stock_level >= 0)
);

-- date AND time, so the same person can restock twice in one day
CREATE TABLE IF NOT EXISTS medicine_restock (
    staff_id         INT NOT NULL,
    medicine_id      INT NOT NULL,
    restock_date     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    restock_quantity INT NOT NULL CHECK (restock_quantity > 0),
    PRIMARY KEY (staff_id, medicine_id, restock_date),
    FOREIGN KEY (staff_id)    REFERENCES staff(employee_id),
    FOREIGN KEY (medicine_id) REFERENCES medicine(medicine_id)
);

CREATE TABLE IF NOT EXISTS equipment (
    equipment_id   INT AUTO_INCREMENT PRIMARY KEY,
    equipment_name VARCHAR(60) NOT NULL,
    quantity       INT  NOT NULL CHECK (quantity >= 0),
    bought_date    DATE NOT NULL,
    staff_id       INT,
    FOREIGN KEY (staff_id) REFERENCES staff(employee_id)
);


-- ===========================================================
--  THE VISIT (Doc_Consults_Patients): the centre of the system
--  Member 3 Feature 3 (stages), Member 1 Feature 6 (severity),
--  Member 2 Feature 8 (beds and emergencies)
--
--  current_stage = how far the treatment has got
--  status        = where the patient is right now
-- ===========================================================

CREATE TABLE IF NOT EXISTS doc_consults_patients (
    visit_id       INT AUTO_INCREMENT PRIMARY KEY,
    patient_id     INT NOT NULL,
    doctor_id      INT NOT NULL,
    appointment_id INT UNIQUE,                           -- empty for emergency and ambulance
    bed_id         INT,                                  -- empty for outdoor patients

    visit_type     ENUM('regular','emergency','ambulance') NOT NULL DEFAULT 'regular',
    severity_score TINYINT CHECK (severity_score BETWEEN 1 AND 10),

    -- RULE: 1-4 Regular, 5-7 CCU, 8-10 ICU
    care_category  VARCHAR(10) AS (CASE WHEN severity_score >= 8 THEN 'ICU'
                                        WHEN severity_score >= 5 THEN 'CCU'
                                        WHEN severity_score >= 1 THEN 'Regular' END) STORED,

    current_stage  ENUM('registered','consultation','treatment','ready_for_discharge','discharged')
                   NOT NULL DEFAULT 'registered',
    status         ENUM('active','waiting_for_bed','admitted','closed') NOT NULL DEFAULT 'active',

    arrival_time            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    consultation_start_time DATETIME,
    admit_date              DATE,
    release_date            DATE,
    treatment_notes         TEXT,

    -- a same-day stay is charged as one day
    stay_days    INT AS (GREATEST(1, DATEDIFF(release_date, admit_date))) STORED,
    occupied_bed INT AS (IF(release_date IS NULL, bed_id, NULL)) STORED,

    -- RULE: a bed holds one patient at a time
    UNIQUE KEY one_patient_per_bed (occupied_bed),

    CONSTRAINT bed_only_for_icu_ccu CHECK (bed_id IS NULL OR COALESCE(severity_score, 0) >= 5),
    CONSTRAINT bed_needs_admit_date CHECK ((bed_id IS NULL) = (admit_date IS NULL)),
    CONSTRAINT release_after_admit  CHECK (release_date IS NULL
                                        OR (admit_date IS NOT NULL AND release_date >= admit_date)),
    CONSTRAINT waiting_has_no_bed   CHECK (status <> 'waiting_for_bed'
                                        OR (bed_id IS NULL AND COALESCE(severity_score, 0) >= 5)),
    CONSTRAINT admitted_has_bed     CHECK (status <> 'admitted'
                                        OR (bed_id IS NOT NULL AND release_date IS NULL)),
    CONSTRAINT treatment_needs_score CHECK (current_stage IN ('registered','consultation')
                                        OR severity_score IS NOT NULL),
    -- RULE: not ready for discharge while in a bed or waiting for one
    CONSTRAINT discharge_needs_release CHECK (current_stage NOT IN ('ready_for_discharge','discharged')
                                        OR (status IN ('active','closed')
                                            AND (bed_id IS NULL OR release_date IS NOT NULL))),
    CONSTRAINT closed_means_discharged CHECK ((status = 'closed') = (current_stage = 'discharged')),

    FOREIGN KEY (patient_id)     REFERENCES patient(patient_id),
    FOREIGN KEY (doctor_id)      REFERENCES doctor(employee_id),
    FOREIGN KEY (appointment_id) REFERENCES appointment(appointment_id),
    FOREIGN KEY (bed_id)         REFERENCES unit(bed_id)
);

-- disease is multivalued in the EER, so it gets its own table
CREATE TABLE IF NOT EXISTS diseases (
    visit_id INT NOT NULL,
    diseases VARCHAR(40) NOT NULL,
    PRIMARY KEY (visit_id, diseases),
    FOREIGN KEY (visit_id) REFERENCES doc_consults_patients(visit_id),
    FOREIGN KEY (diseases) REFERENCES disease_catalog(disease_name)
);


-- ===========================================================
--  MEMBER 3  |  FEATURE 3: lab tests and prescriptions
--  The discounted price is copied in when ordered, so a later
--  price change does not alter an old bill.
-- ===========================================================

CREATE TABLE IF NOT EXISTS lab_test (
    test_id            INT AUTO_INCREMENT PRIMARY KEY,
    test_name          VARCHAR(60)  NOT NULL UNIQUE,
    price              DECIMAL(8,2) NOT NULL CHECK (price > 0),
    discount_available BOOLEAN NOT NULL DEFAULT TRUE     -- 25% off only where this is true
);

CREATE TABLE IF NOT EXISTS doc_cons_patient_lab_test (
    visit_id              INT NOT NULL,
    test_id               INT NOT NULL,
    test_date             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    discounted_price_test DECIMAL(8,2) NOT NULL CHECK (discounted_price_test >= 0),
    result                VARCHAR(255),                  -- empty until the lab reports
    PRIMARY KEY (visit_id, test_id, test_date),
    FOREIGN KEY (visit_id) REFERENCES doc_consults_patients(visit_id),
    FOREIGN KEY (test_id)  REFERENCES lab_test(test_id)
);

CREATE TABLE IF NOT EXISTS prescription (
    visit_id         INT NOT NULL,
    medicine_id      INT NOT NULL,
    dosage           VARCHAR(100) NOT NULL,
    quantity         INT NOT NULL CHECK (quantity > 0),
    discounted_price DECIMAL(8,2) NOT NULL CHECK (discounted_price >= 0),   -- for ONE unit
    PRIMARY KEY (visit_id, medicine_id),
    FOREIGN KEY (visit_id)    REFERENCES doc_consults_patients(visit_id),
    FOREIGN KEY (medicine_id) REFERENCES medicine(medicine_id)
);


-- ===========================================================
--  MEMBER 1  |  FEATURE 6: ambulances
-- ===========================================================

CREATE TABLE IF NOT EXISTS ambulance (
    ambulance_vehicle_no VARCHAR(20) PRIMARY KEY,
    driver_name          VARCHAR(60) NOT NULL,
    status               ENUM('available','on_duty') NOT NULL DEFAULT 'available'
);

-- 'requested' with no vehicle = in the queue, oldest request_time first
CREATE TABLE IF NOT EXISTS ambulance_request (
    request_id           INT AUTO_INCREMENT PRIMARY KEY,
    staff_id             INT,                            -- empty until staff handle a web request
    ambulance_vehicle_no VARCHAR(20),
    visit_id             INT UNIQUE,                     -- filled in on arrival
    patient_name         VARCHAR(60)  NOT NULL,
    pickup_location      VARCHAR(150) NOT NULL,
    caller_contact       VARCHAR(20)  NOT NULL,
    status               ENUM('requested','dispatched','arrived') NOT NULL DEFAULT 'requested',
    request_time         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    dispatch_time        DATETIME,

    busy_vehicle VARCHAR(20) AS (IF(status = 'dispatched', ambulance_vehicle_no, NULL)) STORED,

    -- RULE: an ambulance serves one request at a time
    UNIQUE KEY one_request_per_ambulance (busy_vehicle),

    CONSTRAINT dispatch_is_complete CHECK (
        (status = 'requested' AND ambulance_vehicle_no IS NULL AND dispatch_time IS NULL)
        OR (status <> 'requested' AND ambulance_vehicle_no IS NOT NULL
            AND dispatch_time IS NOT NULL AND staff_id IS NOT NULL)),

    FOREIGN KEY (staff_id)             REFERENCES staff(employee_id),
    FOREIGN KEY (ambulance_vehicle_no) REFERENCES ambulance(ambulance_vehicle_no),
    FOREIGN KEY (visit_id)             REFERENCES doc_consults_patients(visit_id)
);


-- ===========================================================
--  MEMBER 3  |  FEATURE 4: the bill
-- ===========================================================

CREATE TABLE IF NOT EXISTS bill (
    bill_id          INT AUTO_INCREMENT PRIMARY KEY,
    visit_id         INT NOT NULL UNIQUE,                -- one bill per visit
    consultation_fee DECIMAL(10,2) NOT NULL CHECK (consultation_fee >= 0),
    admission_fee    DECIMAL(10,2) NOT NULL CHECK (admission_fee >= 0),
    bed_fee          DECIMAL(10,2) NOT NULL DEFAULT 0 CHECK (bed_fee >= 0),
    ambulance_fee    DECIMAL(10,2) NOT NULL DEFAULT 0 CHECK (ambulance_fee >= 0),
    medicine_total   DECIMAL(10,2) NOT NULL DEFAULT 0 CHECK (medicine_total >= 0),
    lab_total        DECIMAL(10,2) NOT NULL DEFAULT 0 CHECK (lab_total >= 0),

    total_amount DECIMAL(10,2) AS (consultation_fee + admission_fee + bed_fee
                                 + ambulance_fee + medicine_total + lab_total) STORED,

    payment_status ENUM('unpaid','partial','paid') NOT NULL DEFAULT 'unpaid',
    FOREIGN KEY (visit_id) REFERENCES doc_consults_patients(visit_id)
);


-- ===========================================================
--  MEMBER 3  |  FEATURE 5: payments and discharge report
-- ===========================================================

-- made-up cards for the demonstration, never real ones
CREATE TABLE IF NOT EXISTS demo_card (
    card_number VARCHAR(20) PRIMARY KEY,
    holder_name VARCHAR(60)  NOT NULL,
    card_type   ENUM('credit','debit') NOT NULL,
    password    VARCHAR(255) NOT NULL                    -- a hash
);

-- weak entity: payment_no counts 1, 2, 3 inside each bill
CREATE TABLE IF NOT EXISTS payment (
    bill_id      INT NOT NULL,
    payment_no   INT NOT NULL,
    method       ENUM('cash','card') NOT NULL,
    card_number  VARCHAR(20),
    amount_paid  DECIMAL(10,2) NOT NULL CHECK (amount_paid > 0),   -- after giving change
    due          DECIMAL(10,2) NOT NULL CHECK (due >= 0),          -- left after this payment
    payment_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (bill_id, payment_no),
    CONSTRAINT card_needs_number  CHECK ((method = 'card') = (card_number IS NOT NULL)),
    -- RULE: a card must pay everything that is left
    CONSTRAINT card_pays_in_full  CHECK (method <> 'card' OR due = 0),
    FOREIGN KEY (bill_id)     REFERENCES bill(bill_id),
    FOREIGN KEY (card_number) REFERENCES demo_card(card_number)
);

-- weak entity: report_id counts 1, 2, 3 inside each patient
-- a row is added only once the bill is fully paid
CREATE TABLE IF NOT EXISTS report (
    patient_id INT NOT NULL,
    report_id  INT NOT NULL,
    bill_id    INT NOT NULL UNIQUE,
    issue_date DATE NOT NULL DEFAULT (CURRENT_DATE),
    PRIMARY KEY (patient_id, report_id),
    FOREIGN KEY (patient_id) REFERENCES patient(patient_id),
    FOREIGN KEY (bill_id)    REFERENCES bill(bill_id)
);


-- ===========================================================
--  MEMBER 2  |  FEATURE 9: feedback and complaints
-- ===========================================================

CREATE TABLE IF NOT EXISTS complaint (
    complaint_id   INT AUTO_INCREMENT PRIMARY KEY,
    patient_id     INT NOT NULL,
    staff_id       INT,                                  -- who was asked to answer
    kind           ENUM('feedback','complaint') NOT NULL DEFAULT 'complaint',
    about          ENUM('appointment','visit','others') NOT NULL DEFAULT 'others',
    reference_no   VARCHAR(20),                          -- as typed by the patient. Not a foreign key: a wrong number is allowed
    description    TEXT NOT NULL,
    status         ENUM('pending','under_review','resolved','rejected') NOT NULL DEFAULT 'pending',
    submitted_date DATE NOT NULL DEFAULT (CURRENT_DATE),
    feedback       TEXT,                                 -- the staff member's answer
    solution_date  DATE,

    -- RULE: an answer is recorded before it is closed
    CONSTRAINT closing_needs_answer CHECK (status IN ('pending','under_review')
        OR (staff_id IS NOT NULL AND feedback IS NOT NULL AND solution_date IS NOT NULL)),

    FOREIGN KEY (patient_id) REFERENCES patient(patient_id),
    FOREIGN KEY (staff_id)   REFERENCES staff(employee_id)
);


-- ===========================================================
--  VIEWS: saved queries the pages will read from
-- ===========================================================

-- Feature 1: patients in the hospital now, against the limit
CREATE OR REPLACE VIEW hospital_occupancy AS
SELECT COUNT(DISTINCT v.patient_id) AS current_patients,
       (SELECT s.value FROM setting s WHERE s.name = 'max_capacity') AS max_capacity
  FROM doc_consults_patients v
 WHERE v.status <> 'closed';

-- Feature 7: total, occupied and free beds per unit
CREATE OR REPLACE VIEW bed_availability AS
SELECT bed_type,
       COUNT(*)                 AS total,
       SUM(status = 'occupied') AS occupied,
       SUM(status = 'free')     AS free
  FROM unit
 GROUP BY bed_type;

-- Feature 7: what to restock and what must not be prescribed
CREATE OR REPLACE VIEW medicine_alert AS
SELECT medicine_id, medicine_name, stock_quantity, low_stock_level, expiry_date,
       stock_quantity <= low_stock_level AS is_low_stock,
       expiry_date < CURRENT_DATE        AS is_expired
  FROM medicine
 WHERE stock_quantity <= low_stock_level OR expiry_date < CURRENT_DATE;

-- Feature 8: read it with ORDER BY severity_score DESC, arrival_time, visit_id
CREATE OR REPLACE VIEW bed_waiting_list AS
SELECT v.visit_id, p.full_name, v.care_category, v.severity_score, v.arrival_time
  FROM doc_consults_patients v
  JOIN patient p ON p.patient_id = v.patient_id
 WHERE v.status = 'waiting_for_bed';

-- Feature 5: what is still owed on each bill
CREATE OR REPLACE VIEW bill_balance AS
SELECT b.bill_id, b.visit_id, b.total_amount,
       COALESCE(SUM(p.amount_paid), 0)                  AS paid,
       b.total_amount - COALESCE(SUM(p.amount_paid), 0) AS balance
  FROM bill b
  LEFT JOIN payment p ON p.bill_id = b.bill_id
 GROUP BY b.bill_id, b.visit_id, b.total_amount;
