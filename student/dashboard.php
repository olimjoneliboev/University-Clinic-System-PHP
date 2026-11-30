<?php
session_start();

require_once "../includes/functions.php";
require_once "../config/db.php";

require_role("student");

// Get a few appointment totals for the dashboard.
$student_id = (int) $_SESSION["user_id"];

$count_sql = "SELECT
                COUNT(*) AS total_appointments,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_appointments,
                SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) AS confirmed_appointments
              FROM appointments
              WHERE student_id = :student_id";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute([":student_id" => $student_id]);
$appointment_counts = $count_stmt->fetch();

$page_title = "Student Dashboard";
$base_path = "../";
$active_nav = "dashboard";
require_once "../includes/header.php";
?>

<div class="page-header">
    <div>
        <h1>Student Dashboard</h1>
        <p class="page-description">Welcome back, <?php echo e($_SESSION["full_name"] ?? "Student"); ?>. Manage your university clinic appointments here.</p>
    </div>
</div>

<div class="dashboard-grid">
    <div class="stat-card">
        <h3>Total Appointments</h3>
        <div class="stat-number"><?php echo (int) ($appointment_counts["total_appointments"] ?? 0); ?></div>
        <div class="stat-description">All your appointments</div>
    </div>
    <div class="stat-card">
        <h3>Pending</h3>
        <div class="stat-number"><?php echo (int) ($appointment_counts["pending_appointments"] ?? 0); ?></div>
        <div class="stat-description">Awaiting doctor confirmation</div>
    </div>
    <div class="stat-card">
        <h3>Confirmed</h3>
        <div class="stat-number"><?php echo (int) ($appointment_counts["confirmed_appointments"] ?? 0); ?></div>
        <div class="stat-description">Appointments confirmed</div>
    </div>
</div>

<div class="content-card">
    <h2>Quick Actions</h2>
    <p class="text-muted">Choose what you would like to do next.</p>
    <div class="form-actions">
        <a class="btn btn-primary" href="book_appointment.php">Book an Appointment</a>
        <a class="btn btn-secondary" href="doctors.php">Browse Doctors</a>
        <a class="btn btn-secondary" href="appointments.php">My Appointments</a>
        <a class="btn btn-secondary" href="profile.php">My Profile</a>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
