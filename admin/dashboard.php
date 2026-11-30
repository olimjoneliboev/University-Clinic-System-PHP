<?php

session_start();

require_once "../includes/functions.php";
require_role("admin");

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
</head>

<body>

    <h1>University Clinic System</h1>

    <h2>Administrator Dashboard</h2>

    <p>
        Welcome,
        <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!
    </p>

    <hr>

    <h3>Management Menu</h3>

    <ul>
        <li><a href="doctors.php">Manage Doctors</a></li>
        <li><a href="schedules.php">Manage Doctor Schedules</a></li>
        <li><a href="appointments.php">Manage Appointments</a></li>
        <li><a href="supplies.php">Manage Medical Supplies</a></li>
    </ul>

    <hr>

    <a href="../logout.php">Logout</a>

</body>

</html>