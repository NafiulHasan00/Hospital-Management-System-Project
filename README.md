# Hospital Management System Project

A hospital patient management system for the CSE370 database course. It is built with PHP (PDO), MySQL, HTML and CSS. Patients, doctors and staff each log in to their own pages.

## About the project

The system follows a patient through the whole hospital visit: registration, doctor booking, treatment, bed admission, billing, payment and discharge. It keeps patient records, appointments, treatments, bills and hospital resources in one place, which reduces manual work and mistakes.

| Role | What they do in the system |
|---|---|
| Patient | Signs up, books a doctor and time slot, pays the bill, requests an ambulance, sends feedback or a complaint |
| Doctor | Gives the severity score, records the diagnosis, orders lab tests, prescribes medicine, releases the bed, finishes the treatment |
| Staff | Registers arrivals, checks patients in, dispatches ambulances, manages beds, medicines and equipment, handles bills and complaints, sets the hospital capacity, creates doctor and staff accounts |

**Technology:** PHP with PDO, MySQL (through XAMPP), HTML, CSS and a little JavaScript.

## How to run it (Mac with XAMPP)

1. Install [XAMPP](https://www.apachefriends.org).
2. Start MySQL from the XAMPP control panel, or run:
   `sudo /Applications/XAMPP/xamppfiles/xampp startmysql`
3. Check the MySQL port. The code connects on port **3307**. If your MySQL uses 3306, change the port near the top of `db.php`.
4. In Terminal, go into this folder and run `bash start.command`.
5. The browser opens http://localhost:6869

The first visit creates the `hospital_pms` database and fills it with sample data.
To go back to the clean sample data later, run `RESET=1 bash start.command`.

**On Windows:** start MySQL in XAMPP, open a terminal in this folder, run `C:\xampp\php\php.exe -S localhost:6869`, then open http://localhost:6869. Check the port in step 3 first.

## Sample logins

All people in the sample data are made up. The password is `demo1234` for every account.

| Role | IDs |
|---|---|
| Staff | 5 receptionist, 6 dispatcher, 7 pharmacy |
| Doctor | 1 General Medicine, 2 Orthopedics, 3 Endocrinology, 4 Infectious Diseases |
| Patient | 1 to 12 |

Demo cards for payment: `DEMO-1111-0001` and `DEMO-2222-0002`, password `demo1234`.

## Features

| Feature | Pages |
|---|---|
| 1. Patient registration and hospital capacity | signup, arrival, dashboard, patient_form |
| 2. Appointment booking and waiting list | booking, appointments |
| 3. Treatment stages | visit |
| 4. Bill and discount | billing, bill, bill_lines |
| 5. Payment and discharge report | bill, report |
| 6. Severity score and ambulances | visit, ambulance_request, ambulances |
| 7. Inventory | medicines, equipment, beds, ambulances |
| 8. Beds and emergencies | beds, emergencies, arrival, patient_edit |
| 9. Feedback and complaints | complaints, dashboard |

## Main rules

- A doctor's time slot holds one patient per date. Others join a first in, first out waiting list and get the slot when it opens.
- Regular registration is blocked when the hospital is full. Emergency and ambulance patients are always registered.
- The severity score runs from 1 to 10: 1 to 4 is Regular (outdoor, no bed), 5 to 7 is CCU, 8 to 10 is ICU.
- If no ICU or CCU bed is free, patients wait in order of severity score, then arrival time.
- A bill is made only when the visit is Ready for Discharge. Medicines and eligible lab tests get 25% off.
- The discharge report is held back until the bill is fully paid.
- Expired medicine cannot be prescribed, and stock cannot go below zero.
- An ambulance serves one request at a time. Other requests are queued.
- A complaint can name an appointment number, a visit number or "others". The number is optional and is not checked when sending. Staff see a note if it is not in the patient's records.
- A complaint goes from Pending to Under Review, then to Resolved or Rejected, and only the assigned staff member can answer it.

## Database

The database has 24 tables and 5 views.

- `database/1_schema.sql` has the tables, constraints and views.
- `database/2_sample_data.sql` has the sample data.
- `db.php` connects to MySQL and holds `run()`, which runs one SQL query.

### EER diagram

![EER diagram](diagrams/Group_8_EER_colored.jpg)

Blue is an entity (darker blue is a weak entity), orange is a relationship, yellow is a key, green is an attribute, purple is derived and pink is multivalued.

### Relational schema

![Relational schema](diagrams/Group_8_Relational_Schema_colored.jpg)

Yellow is a primary key, blue is a foreign key, green is both, and grey is any other column.

The [diagrams](diagrams) folder also has black-and-white versions and the `.drawio.xml` files, which open in [draw.io](https://app.diagrams.net).
