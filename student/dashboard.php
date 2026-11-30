<?php

session_start();

require_once "../includes/functions.php";
require_once "../config/db.php";

require_role("student");

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Student Dashboard</title>
</head>

<body>

    <h1>University Clinic System</h1>

    <h2>Welcome, <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!</h2>

    <p>Welcome to your student dashboard.</p>

    <hr>

    <h3>Student Menu</h3>

    <ul>
        <li><a href="doctors.php">Browse Doctors</a></li>
        <li><a href="book_appointment.php">Book an Appointment</a></li>
        <li><a href="appointments.php">My Appointments</a></li>
        <li><a href="profile.php">My Profile</a></li>
    </ul>

    <hr>

    <a href="../logout.php">Logout</a>

</body>

</html>