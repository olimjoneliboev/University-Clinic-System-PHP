# University Clinic Management System

A web-based University Clinic Management System developed using PHP and MySQL.

## Technologies

- PHP
- MySQL / MariaDB
- PDO
- HTML
- CSS
- XAMPP

## Main Features

### Administrator

- Manage departments
- Manage doctor accounts
- Manage doctor schedules
- Manage appointments
- Manage medical supplies
- Track inventory transactions

### Student

- Register and log in
- Browse doctors and departments
- View doctor availability
- Book appointments
- View appointment history
- Cancel appointments

### Doctor

- Log in using an administrator-created account
- View assigned appointments
- Confirm or reject appointments
- View schedules

## Database

Database name: `hospital_system`

Main tables:

1. users
2. departments
3. doctors
4. doctor_schedules
5. appointments
6. medical_supplies
7. inventory_transactions

## Installation

1. Install and start XAMPP.
2. Place the project inside `htdocs`.
3. Import `database/hospital_system.sql` using phpMyAdmin.
4. Configure the database connection in `config/db.php`.
5. Open `http://localhost/hospital_system/`.

## Project Status

Currently under development.
