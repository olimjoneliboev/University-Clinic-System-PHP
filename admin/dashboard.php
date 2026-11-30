<?php

session_start();

require_once "../includes/functions.php";
require_once "../config/db.php";

require_role("admin");

$page_title = "Admin Dashboard";
$base_path = "../";
$active_nav = "dashboard";

$statistics = [
    "doctors" => 0,
    "appointments" => 0,
    "supplies" => 0,
    "transactions" => 0
];

try {
    $statistics["doctors"] = (int) $pdo->query(
        "SELECT COUNT(*) FROM doctors"
    )->fetchColumn();

    $statistics["appointments"] = (int) $pdo->query(
        "SELECT COUNT(*) FROM appointments"
    )->fetchColumn();

    $statistics["supplies"] = (int) $pdo->query(
        "SELECT COUNT(*) FROM medical_supplies"
    )->fetchColumn();

    $statistics["transactions"] = (int) $pdo->query(
        "SELECT COUNT(*) FROM inventory_transactions"
    )->fetchColumn();
} catch (PDOException $e) {
    $dashboard_error = "Some dashboard statistics could not be loaded.";
}

require_once "../includes/header.php";

?>

<section class="page-header">
    <h1>Administrator Dashboard</h1>
    <p class="page-description">Manage clinic operations from one place.</p>
</section>

<?php if (isset($dashboard_error)): ?>
    <div class="alert alert-error"><?php echo e($dashboard_error); ?></div>
<?php endif; ?>

<div class="dashboard-grid">
    <div class="stat-card">
        <h3>Doctors</h3>
        <p class="stat-number"><?php echo $statistics["doctors"]; ?></p>
        <p class="stat-description">Registered doctor accounts</p>
        <a class="btn btn-primary btn-small" href="doctors.php">Manage Doctors</a>
    </div>

    <div class="stat-card">
        <h3>Appointments</h3>
        <p class="stat-number"><?php echo $statistics["appointments"]; ?></p>
        <p class="stat-description">All clinic appointments</p>
        <a class="btn btn-primary btn-small" href="appointments.php">View Appointments</a>
    </div>

    <div class="stat-card">
        <h3>Medical Supplies</h3>
        <p class="stat-number"><?php echo $statistics["supplies"]; ?></p>
        <p class="stat-description">Registered inventory items</p>
        <a class="btn btn-primary btn-small" href="supplies.php">Manage Supplies</a>
    </div>

    <div class="stat-card">
        <h3>Stock Transactions</h3>
        <p class="stat-number"><?php echo $statistics["transactions"]; ?></p>
        <p class="stat-description">Recorded inventory movements</p>
        <a class="btn btn-primary btn-small" href="transaction_history.php">View History</a>
    </div>
</div>

<section class="content-card mt-2">
    <h2 class="section-title">Quick Management</h2>
    <div class="d-flex">
        <a class="btn btn-secondary" href="add_doctor.php">Add Doctor</a>
        <a class="btn btn-secondary" href="add_schedule.php">Add Schedule</a>
        <a class="btn btn-secondary" href="add_supply.php">Add Supply</a>
        <a class="btn btn-secondary" href="stock_transaction.php">Record Stock</a>
    </div>
</section>

<?php require_once "../includes/footer.php"; ?>
