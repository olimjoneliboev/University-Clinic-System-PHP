# University Clinic Management System

A web-based University Clinic Management System developed using PHP and MySQL/MariaDB. The system supports student appointment booking, doctor appointment management, and administrator management of clinic operations and medical supplies.

## 1. Technologies

- PHP
- MySQL / MariaDB
- PDO
- HTML
- CSS
- XAMPP

## 2. Main Features

### Administrator

- Create doctor accounts
- Manage doctor schedules
- View and manage appointments
- Add medical supplies
- Record inventory stock IN and OUT transactions
- View inventory transaction history

### Student

- Register and log in using a university email address (`@deu.ac.kr`)
- Browse available doctors
- View doctor availability
- Book appointments
- View appointment history
- Cancel eligible appointments
- Update profile information

### Doctor

- Log in using an administrator-created account
- View assigned appointments
- Confirm or reject pending appointments
- Mark eligible appointments as completed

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

The database uses primary keys, foreign keys, unique constraints, and InnoDB tables to maintain data relationships and integrity.

## 4. Installation and Setup

### Step 1: Install XAMPP

Install XAMPP and start Apache and MySQL.

### Step 2: Copy the project

Copy the project folder into XAMPP's `htdocs` directory.

Example macOS path:

```text
/Applications/XAMPP/xamppfiles/htdocs/hospital_system_git
```

### Step 3: Create and import the database

1. Open phpMyAdmin at `http://localhost/phpmyadmin`.
2. Create a database named `hospital_system`.
3. Select the database.
4. Import `database/hospital_system.sql`.

### Step 4: Configure the database connection

1. Open the `config` folder.
2. Copy `db.example.php`.
3. Rename the copy to `db.php`.
4. Update the database host, database name, username, and password according to your local environment.

Do not upload `config/db.php` to GitHub because it contains local database connection settings.

### Step 5: Create the first administrator account

The SQL dump does not include an administrator account. The first administrator must be created manually after importing the database.

First, generate a password hash using PHP:

```bash
php -r 'echo password_hash("CHANGE_THIS_PASSWORD", PASSWORD_DEFAULT) . PHP_EOL;'
```

Replace `CHANGE_THIS_PASSWORD` with a strong password of your choice before running the command.

Next, open phpMyAdmin, select the `hospital_system` database, open the SQL tab, and execute the following query. Replace the example name, email, and password hash with your own values.

```sql
INSERT INTO users (full_name, email, password_hash, role, status)
VALUES (
    'System Administrator',
    'admin@example.com',
    'PASTE_GENERATED_HASH_HERE',
    'admin',
    'active'
);
```

Keep your administrator credentials secure. Public registration creates student accounts only; administrator and doctor accounts are not created through public registration.

### Step 6: Open the application

If the project folder is named `hospital_system_git`, open:

```text
http://localhost/hospital_system_git/
```

If you use a different folder name, replace `hospital_system_git` in the URL with that folder name.

## 5. Security Features

The application includes:

- Password hashing using PHP `password_hash()`
- Password verification during login
- PDO prepared statements
- Session-based authentication
- Role-based access control
- CSRF token validation for protected form submissions
- Input validation
- Output escaping to reduce XSS risks
- Server-side authorization checks

## 6. Project Structure

```text
hospital_system_git/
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

## 7. Notes

- Students can register using a valid `@deu.ac.kr` email address.
- Doctor accounts are created by an administrator.
- The system uses one-hour appointment slots.
- Appointment and inventory information is stored in the MySQL/MariaDB database.
- The administrator account must be created separately after a fresh database installation.
