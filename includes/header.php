<?php

// Page settings
$page_title = $page_title ?? "University Clinic System";
$base_path = $base_path ?? "";

// Get logged-in user information
$user_name = $_SESSION["full_name"] ?? "";
$user_role = $_SESSION["role"] ?? "";

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo htmlspecialchars($page_title); ?> | University Clinic System</title>

    <link rel="stylesheet" href="<?php echo htmlspecialchars($base_path); ?>assets/style.css">
</head>

<body>

    <header class="main-header">

        <div class="header-container">

            <div class="logo">
                <a href="<?php echo htmlspecialchars($base_path); ?>index.php">
                    University Clinic System
                </a>
            </div>

            <nav class="main-navigation">

                <?php if ($user_role === "admin"): ?>

                    <a href="<?php echo $base_path; ?>admin/dashboard.php">Dashboard</a>
                    <a href="<?php echo $base_path; ?>admin/doctors.php">Doctors</a>
                    <a href="<?php echo $base_path; ?>admin/schedules.php">Schedules</a>
                    <a href="<?php echo $base_path; ?>admin/appointments.php">Appointments</a>
                    <a href="<?php echo $base_path; ?>admin/supplies.php">Supplies</a>

                <?php elseif ($user_role === "student"): ?>

                    <a href="<?php echo $base_path; ?>student/dashboard.php">Dashboard</a>
                    <a href="<?php echo $base_path; ?>student/doctors.php">Doctors</a>
                    <a href="<?php echo $base_path; ?>student/book_appointment.php">Book Appointment</a>
                    <a href="<?php echo $base_path; ?>student/appointments.php">My Appointments</a>
                    <a href="<?php echo $base_path; ?>student/profile.php">My Profile</a>

                <?php elseif ($user_role === "doctor"): ?>

                    <a href="<?php echo $base_path; ?>doctor/dashboard.php">Dashboard</a>
                    <a href="<?php echo $base_path; ?>doctor/appointments.php">Appointments</a>

                <?php else: ?>

                    <a href="<?php echo $base_path; ?>login.php">Login</a>
                    <a href="<?php echo $base_path; ?>register.php">Register</a>

                <?php endif; ?>

            </nav>

            <?php if ($user_name !== ""): ?>

                <div class="header-user">
                    <span>
                        Welcome, <?php echo htmlspecialchars($user_name); ?>
                    </span>

                    <a href="<?php echo $base_path; ?>logout.php">Logout</a>
                </div>

            <?php endif; ?>

        </div>

    </header>

    <main class="main-content"></main>