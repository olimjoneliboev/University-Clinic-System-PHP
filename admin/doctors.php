<?php

session_start();

require_once "../includes/functions.php";
require_once "../config/db.php";

require_role("admin");

$doctors = [];

try {

    $sql = "SELECT
                doctors.doctor_id,
                users.full_name,
                users.email,
                departments.department_name,
                doctors.specialty,
                doctors.status

            FROM doctors

            INNER JOIN users
                ON doctors.user_id = users.user_id

            INNER JOIN departments
                ON doctors.department_id = departments.department_id

            ORDER BY users.full_name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();

    $doctors = $stmt->fetchAll();

} catch (PDOException $e) {

    $error = "Unable to retrieve doctors.";

}

?>

<?php
$page_title = "Doctor Management";
$base_path = "../";
$active_nav = "doctors";
require_once "../includes/header.php";
?>

<h1>Doctor Management</h1>

    <p>Manage university clinic doctors.</p>

    <a href="dashboard.php">Back to Dashboard</a>

    <hr>

    <a href="add_doctor.php">Add New Doctor</a>

    <hr>

    <?php if (isset($error)): ?>

        <p><?php echo htmlspecialchars($error); ?></p>

    <?php elseif (empty($doctors)): ?>

        <p>No doctors have been registered yet.</p>

    <?php else: ?>
        <div class="table-wrapper">
            <table border="1" cellpadding="10">

            <tr>
                <th>Doctor ID</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Department</th>
                <th>Specialization</th>
                <th>Status</th>
            </tr>

            <?php foreach ($doctors as $doctor): ?>

                <tr>

                    <td>
                        <?php echo htmlspecialchars($doctor["doctor_id"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($doctor["full_name"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($doctor["email"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($doctor["department_name"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($doctor["specialty"]); ?>
                    </td>

                    <td>
                        <?php echo status_badge($doctor["status"]); ?>
                    </td>

                </tr>

            <?php endforeach; ?>

        </table>
        </div>

    <?php endif; ?>

<?php require_once "../includes/footer.php"; ?>
