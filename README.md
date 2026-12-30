# Hospital Management System Project

A hospital patient management system for the CSE370 database course. It is built with PHP (PDO), MySQL, HTML and CSS. Patients, doctors and staff each log in to their own pages.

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
| 9. Feedback and complaints | complaints |

## Database

- `database/1_schema.sql` has the tables, constraints and views.
- `database/2_sample_data.sql` has the sample data.
- `db.php` connects to MySQL and holds `run()`, which runs one SQL query.
