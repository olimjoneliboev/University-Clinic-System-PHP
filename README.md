# University Clinic Management System

A PHP and MySQL/MariaDB web application for managing university clinic appointments and medical supplies. The system provides separate dashboards and permissions for students, doctors, and administrators.

## 1. Technologies

- PHP 8 or later
- MySQL or MariaDB
- PDO (PHP Data Objects)
- HTML and CSS
- XAMPP (Apache and MySQL/MariaDB)

## 2. Main Features

### Student

- Register with a university email address ending in `@deu.ac.kr`
- Log in and update the student profile
- Browse doctors and available appointment times
- Book one-hour appointments
- View appointment history
- Cancel eligible appointments

### Doctor

- Log in using an account created by an administrator
- View assigned appointments
- Confirm or reject pending appointments
- Mark eligible appointments as completed

### Administrator

- Create doctor accounts
- Manage doctor schedules
- View and manage appointments
- Add medical supplies
- Record inventory stock IN and OUT transactions
- View inventory transaction history
- Identify supplies that are below their minimum stock quantity

## 3. Database

**Database name:** `hospital_system`

The database contains seven tables:

1. `users`
2. `departments`
3. `doctors`
4. `doctor_schedules`
5. `appointments`
6. `medical_supplies`
7. `inventory_transactions`

The SQL file creates the table structures, primary keys, foreign keys, indexes, and sample department and medical-supply records.

**Note:** The SQL dump does not contain user accounts, doctor profiles, schedules, appointments, or inventory transaction history. Create the local test accounts and doctor schedule by following Step 6 below.

## 4. Installation and Setup

Follow these steps for a fresh local installation.

### Step 1: Install and start XAMPP

1. Install XAMPP on your computer.
2. Open the XAMPP Control Panel or Manager.
3. Start **Apache** and **MySQL**.

### Step 2: Copy the project into `htdocs`

Extract the project ZIP and copy the complete project folder into XAMPP's `htdocs` directory.

Common locations:

**macOS**

```text
/Applications/XAMPP/xamppfiles/htdocs/
```

**Windows**

```text
C:\xampp\htdocs\
```

Keep the project folder name as extracted, or choose another folder name. The local URL in Step 7 must use that exact folder name.

### Step 3: Create the database

1. Open phpMyAdmin at `http://localhost/phpmyadmin`.
2. Create a database named `hospital_system`.
3. Select the new database.

### Step 4: Import the SQL file

1. With `hospital_system` selected in phpMyAdmin, open the **Import** tab.
2. Choose `database/hospital_system.sql` from the extracted project folder.
3. Start the import.
4. Confirm that the seven tables listed in Section 3 appear in the database.

### Step 5: Configure the database connection

The application reads its local database connection settings from `config/db.php`.

1. Open the project's `config` folder.
2. Make a copy of `db.example.php`.
3. Rename the copied file to `db.php`.
4. Open `db.php` and set the values to match your local MySQL/MariaDB installation.

Example for a default local XAMPP setup:

```php
<?php

$host = "localhost";
$dbname = "hospital_system";
$username = "root";
$password = "";

```

The MySQL username and password may be different on your computer. Use your own local database credentials.

**Important:** `config/db.php` contains local connection settings. Do not upload this file to GitHub or share it in the submission ZIP. The project includes `config/db.example.php` as the configuration template.

### Step 6: Create the local test accounts and doctor schedule

The project includes `database/seed_test_accounts.php`. Run this script **from the project root directory** after importing the SQL file and configuring `config/db.php`.

**macOS (XAMPP PHP)**

```bash
/Applications/XAMPP/xamppfiles/bin/php database/seed_test_accounts.php
```

**Windows (XAMPP PHP)**

```cmd
C:\xampp\php\php.exe database\seed_test_accounts.php
```

If the `php` command is already available in your terminal, you can also run:

```bash
php database/seed_test_accounts.php
```

The script creates or refreshes three dedicated local test accounts, creates the doctor profile, and adds a future doctor availability window from **09:00 to 17:00**. The script prints the availability date after it runs. Use one of the available one-hour slots on that date when testing student appointment booking.

The script is intended for local development and demonstration databases. It resets the password, role, name, and active status of these three test accounts when run again. Do not use these test accounts on a public or production deployment.

#### Test login credentials

| Role          | Email                    | Password            |
| ------------- | ------------------------ | ------------------- |
| Administrator | `test.admin@deu.ac.kr`   | `TestAdmin#2026!`   |
| Student       | `test.student@deu.ac.kr` | `TestStudent#2026!` |
| Doctor        | `test.doctor@deu.ac.kr`  | `TestDoctor#2026!`  |

These accounts are for local testing only. The student registration page can also create additional student accounts using a valid `@deu.ac.kr` email address. Doctor accounts are created by an administrator; admin and doctor accounts cannot be created through public student registration.

### Step 7: Open the application

In a browser, open:

```text
http://localhost/PROJECT_FOLDER_NAME/
```

Replace `PROJECT_FOLDER_NAME` with the exact name of the extracted project folder inside `htdocs`.

For example, if the folder is named `University_Clinic_Management_System`, use:

```text
http://localhost/University_Clinic_Management_System/
```

## 5. Suggested Testing Workflow

1. Log in with the test student account.
2. Browse the available doctor and choose an available one-hour slot on the date printed by the setup script.
3. Book the appointment and review it in the student appointment history.
4. Log out and log in with the test doctor account.
5. Open the assigned appointment and confirm or reject it.
6. Log out and log in with the test administrator account.
7. Review appointments and open the medical supplies section.
8. Record a small stock IN or OUT transaction and check the inventory transaction history.

For repeat testing, choose a different available appointment slot. The setup script creates availability; it does not create a sample appointment.

## 6. Security Features

The application includes:

- Password hashing with PHP `password_hash()` and verification with `password_verify()`
- PDO prepared statements for database queries
- Session-based authentication
- Role-based access control
- Session ID regeneration after successful login
- CSRF token validation for protected form submissions
- Server-side input validation
- Output escaping to reduce cross-site scripting (XSS) risks
- Server-side authorization checks

## 7. Project Structure

```text
project-folder/
├── admin/
├── student/
├── doctor/
├── assets/
├── config/
├── database/
├── includes/
├── uploads/
├── index.php
├── login.php
├── register.php
├── logout.php
└── README.md
```

## 8. Troubleshooting

### Database connection failed

- Confirm that MySQL is running in XAMPP.
- Confirm that the database is named `hospital_system`.
- Check the host, username, and password in `config/db.php`.
- Confirm that the SQL import completed successfully.

### Access denied for database user

The database username or password in `config/db.php` does not match the local MySQL account. Update the file with the credentials configured on that computer.

### Test-account setup script cannot connect

- Run the command from the project root directory.
- Confirm that `config/db.php` exists and contains the correct local settings.
- Confirm that the SQL file has already been imported into `hospital_system`.
- Use the XAMPP PHP executable shown in Step 6 if the `php` command is not recognized.

### The project URL does not open

- Confirm that Apache is running.
- Confirm that the project folder is inside `htdocs`.
- Check that the URL uses the exact project folder name.

## 9. Important Notes

- Each local installation has its own database. Import the SQL file and run the test-account script on every computer that will be used for local testing.
- GitHub stores the project files, not the contents of each developer's local MySQL database.
- The application uses one-hour appointment slots.
- The test-account setup script creates a future doctor availability window; its exact date is printed when the script runs.
- Use the test accounts only in local development and demonstration environments.
