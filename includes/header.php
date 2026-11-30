<?php

$page_title = $page_title ?? "University Clinic System";
$base_path = $base_path ?? "";
$active_nav = $active_nav ?? "";

$user_name = $_SESSION["full_name"] ?? "";
$user_role = $_SESSION["role"] ?? "";

$escaped_base_path = htmlspecialchars($base_path, ENT_QUOTES, "UTF-8");

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?php echo htmlspecialchars($page_title, ENT_QUOTES, "UTF-8"); ?>
        | University Clinic System
    </title>

    <link rel="stylesheet" href="<?php echo $escaped_base_path; ?>assets/style.css">
</head>

<body>

    <header class="main-header">

        <div class="header-container">

            <div class="logo">
                <a href="<?php echo $escaped_base_path; ?>index.php">
                    University Clinic System
                </a>
            </div>

            <nav class="main-navigation">

                <?php if ($user_role === "admin"): ?>

                    <a class="<?php echo $active_nav === 'dashboard' ? 'active' : ''; ?>"
                        href="<?php echo $escaped_base_path; ?>admin/dashboard.php">
                        Dashboard
                    </a>

                    <a class="<?php echo $active_nav === 'doctors' ? 'active' : ''; ?>"
                        href="<?php echo $escaped_base_path; ?>admin/doctors.php">
                        Doctors
                    </a>

                    <a class="<?php echo $active_nav === 'schedules' ? 'active' : ''; ?>"
                        href="<?php echo $escaped_base_path; ?>admin/schedules.php">
                        Schedules
                    </a>

                    <a class="<?php echo $active_nav === 'appointments' ? 'active' : ''; ?>"
                        href="<?php echo $escaped_base_path; ?>admin/appointments.php">
                        Appointments
                    </a>

                    <a class="<?php echo $active_nav === 'supplies' ? 'active' : ''; ?>"
                        href="<?php echo $escaped_base_path; ?>admin/supplies.php">
                        Supplies
                    </a>

                    <a class="<?php echo $active_nav === 'history' ? 'active' : ''; ?>"
                        href="<?php echo $escaped_base_path; ?>admin/transaction_history.php">
                        History
                    </a>

                <?php elseif ($user_role === "student"): ?>

                    <a class="<?php echo $active_nav === 'dashboard' ? 'active' : ''; ?>"
                        href="<?php echo $escaped_base_path; ?>student/dashboard.php">
                        Dashboard
                    </a>

                    <a class="<?php echo $active_nav === 'doctors' ? 'active' : ''; ?>"
                        href="<?php echo $escaped_base_path; ?>student/doctors.php">
                        Doctors
                    </a>

                    <a class="<?php echo $active_nav === 'book_appointment' ? 'active' : ''; ?>"
                        href="<?php echo $escaped_base_path; ?>student/book_appointment.php">
                        Book Appointment
                    </a>

                    <a class="<?php echo $active_nav === 'appointments' ? 'active' : ''; ?>"
                        href="<?php echo $escaped_base_path; ?>student/appointments.php">
                        My Appointments
                    </a>

                    <a class="<?php echo $active_nav === 'profile' ? 'active' : ''; ?>"
                        href="<?php echo $escaped_base_path; ?>student/profile.php">
                        My Profile
                    </a>

                <?php elseif ($user_role === "doctor"): ?>

                    <a class="<?php echo $active_nav === 'dashboard' ? 'active' : ''; ?>"
                        href="<?php echo $escaped_base_path; ?>doctor/dashboard.php">
                        Dashboard
                    </a>

                    <a class="<?php echo $active_nav === 'appointments' ? 'active' : ''; ?>"
                        href="<?php echo $escaped_base_path; ?>doctor/appointments.php">
                        Appointments
                    </a>

                <?php else: ?>

                    <a class="<?php echo $active_nav === 'home' ? 'active' : ''; ?>"
                        href="<?php echo $escaped_base_path; ?>index.php">
                        Home
                    </a>

                    <a class="<?php echo $active_nav === 'login' ? 'active' : ''; ?>"
                        href="<?php echo $escaped_base_path; ?>login.php">
                        Login
                    </a>

                    <a class="<?php echo $active_nav === 'register' ? 'active' : ''; ?>"
                        href="<?php echo $escaped_base_path; ?>register.php">
                        Register
                    </a>

                <?php endif; ?>

            </nav>

            <?php if (isset($_SESSION["user_id"])): ?>

                <div class="header-user">

                    <span>
                        Welcome,
                        <?php echo htmlspecialchars($user_name, ENT_QUOTES, "UTF-8"); ?>
                    </span>

                    <a href="<?php echo $escaped_base_path; ?>logout.php">
                        Logout
                    </a>

                </div>

            <?php endif; ?>

        </div>

    </header>

    <main class="main-content">