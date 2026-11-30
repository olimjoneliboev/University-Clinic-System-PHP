<?php
session_start();

require_once "../includes/functions.php";
require_once "../config/db.php";

require_role("student");

$doctors = [];
$error = "";

try {
    $sql = "SELECT
                doctors.doctor_id,
                users.full_name,
                doctors.specialty,
                departments.department_name
            FROM doctors
            INNER JOIN users ON doctors.user_id = users.user_id
            INNER JOIN departments ON doctors.department_id = departments.department_id
            WHERE doctors.status = 'active'
            AND users.status = 'active'
            ORDER BY users.full_name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $doctors = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Unable to retrieve doctors. Please try again.";
}

$page_title = "Browse Doctors";
$base_path = "../";
$active_nav = "doctors";
require_once "../includes/header.php";
?>

<div class="page-header">
    <div>
        <h1>Available Doctors</h1>
        <p class="page-description">Browse the doctors currently available at the university clinic.</p>
    </div>
    <a class="btn btn-primary" href="book_appointment.php">Book an Appointment</a>
</div>

<?php if ($error !== ""): ?>
    <div class="alert alert-error"><?php echo e($error); ?></div>
<?php elseif (empty($doctors)): ?>
    <div class="empty-state">
        <h3>No doctors available</h3>
        <p>There are currently no active doctors listed. Please check again later.</p>
    </div>
<?php else: ?>
    <div class="dashboard-grid">
        <?php foreach ($doctors as $doctor): ?>
            <div class="card">
                <h2><?php echo e($doctor["full_name"]); ?></h2>
                <p><strong>Department:</strong> <?php echo e($doctor["department_name"]); ?></p>
                <p><strong>Specialty:</strong> <?php echo e($doctor["specialty"]); ?></p>
                <a class="btn btn-primary" href="book_appointment.php?doctor_id=<?php echo (int) $doctor["doctor_id"]; ?>">View Available Times</a>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once "../includes/footer.php"; ?>
