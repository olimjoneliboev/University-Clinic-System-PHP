<?php

session_start();

require_once "includes/functions.php";

// Send logged-in users to their own dashboard.
if (is_logged_in()) {
    if ($_SESSION["role"] === "admin") {
        header("Location: admin/dashboard.php");
        exit();
    } elseif ($_SESSION["role"] === "student") {
        header("Location: student/dashboard.php");
        exit();
    } elseif ($_SESSION["role"] === "doctor") {
        header("Location: doctor/dashboard.php");
        exit();
    }
}

$page_title = "Welcome";
$base_path = "";
$active_nav = "home";

require_once "includes/header.php";

?>

<section class="page-header">
    <div>
        <h1>University Clinic Management System</h1>
        <p class="page-description">
            A simple and convenient way for DEU students to access university clinic services.
        </p>
    </div>
</section>

<section class="content-card hero-section">
    <h2>Welcome to the University Clinic</h2>
    <p>
        Find available doctors, check appointment schedules, and manage your clinic appointments
        through one convenient platform.
    </p>

    <div class="form-actions">
        <a class="btn btn-primary" href="login.php">Log In</a>
        <a class="btn btn-secondary" href="register.php">Create Student Account</a>
    </div>
</section>

<section class="feature-grid">
    <div class="content-card feature-card">
        <h3>Find Doctors</h3>
        <p class="text-muted">
            Browse the doctors available at the university clinic and view their departments.
        </p>
    </div>

    <div class="content-card feature-card">
        <h3>Book Appointments</h3>
        <p class="text-muted">
            Choose an available appointment time and submit your booking request.
        </p>
    </div>

    <div class="content-card feature-card">
        <h3>Manage Appointments</h3>
        <p class="text-muted">
            Review your appointment requests and check their current status.
        </p>
    </div>
</section>

<?php require_once "includes/footer.php"; ?>
