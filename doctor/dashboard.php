<?php

session_start();

require_once "../includes/functions.php";
require_once "../config/db.php";

require_role("doctor");

// Load the active doctor's profile.
$sql = "
    SELECT
        doctors.doctor_id,
        doctors.specialty,
        departments.department_name
    FROM doctors
    INNER JOIN departments
        ON doctors.department_id = departments.department_id
    INNER JOIN users
        ON doctors.user_id = users.user_id
    WHERE doctors.user_id = :user_id
        AND doctors.status = 'active'
        AND users.status = 'active'
        AND users.role = 'doctor'
";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ":user_id" => $_SESSION["user_id"]
]);

$doctor = $stmt->fetch();

if (!$doctor) {
    http_response_code(403);
    die("Doctor account not found or inactive. Please contact the administrator.");
}

// Get appointment counts for the dashboard.
$count_sql = "
    SELECT
        COUNT(*) AS total_count,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
        SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) AS confirmed_count,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_count
    FROM appointments
    WHERE doctor_id = :doctor_id
";

$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute([
    ":doctor_id" => $doctor["doctor_id"]
]);

$appointment_counts = $count_stmt->fetch();

$page_title = "Doctor Dashboard";
$base_path = "../";
$active_nav = "dashboard";

require_once "../includes/header.php";

?>

<div class="page-header">
    <div>
        <h1>Doctor Dashboard</h1>
        <p class="page-description">
            Welcome back, <?php echo e($_SESSION["full_name"]); ?>. Here is your clinic overview.
        </p>
    </div>
    <a href="appointments.php" class="btn btn-primary">View Appointments</a>
</div>

<div class="dashboard-grid">
    <div class="stat-card">
        <h3>Total Appointments</h3>
        <div class="stat-number"><?php echo (int) $appointment_counts["total_count"]; ?></div>
        <p class="stat-description">All appointments assigned to you</p>
    </div>

    <div class="stat-card">
        <h3>Pending</h3>
        <div class="stat-number"><?php echo (int) $appointment_counts["pending_count"]; ?></div>
        <p class="stat-description">Waiting for your decision</p>
    </div>

    <div class="stat-card">
        <h3>Confirmed</h3>
        <div class="stat-number"><?php echo (int) $appointment_counts["confirmed_count"]; ?></div>
        <p class="stat-description">Scheduled appointments</p>
    </div>

    <div class="stat-card">
        <h3>Completed</h3>
        <div class="stat-number"><?php echo (int) $appointment_counts["completed_count"]; ?></div>
        <p class="stat-description">Appointments already completed</p>
    </div>
</div>

<div class="content-card">
    <div class="page-header">
        <div>
            <h2>Professional Information</h2>
            <p class="page-description">Your registered clinic information.</p>
        </div>
        <?php echo status_badge("active"); ?>
    </div>

    <div class="dashboard-grid">
        <div>
            <p class="text-muted">Doctor ID</p>
            <strong><?php echo e($doctor["doctor_id"]); ?></strong>
        </div>
        <div>
            <p class="text-muted">Department</p>
            <strong><?php echo e($doctor["department_name"]); ?></strong>
        </div>
        <div>
            <p class="text-muted">Specialty</p>
            <strong><?php echo e($doctor["specialty"]); ?></strong>
        </div>
    </div>
</div>

<div class="content-card">
    <h2>Quick Actions</h2>
    <p class="page-description">Manage your appointments from one place.</p>
    <div class="form-actions">
        <a href="appointments.php" class="btn btn-primary">Manage Appointments</a>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
