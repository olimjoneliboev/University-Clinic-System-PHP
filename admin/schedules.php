<?php

session_start();

require_once "../includes/functions.php";
require_once "../config/db.php";

require_role("admin");

$schedules = [];
$error = "";


// Retrieve doctor schedules
try {

    $sql = "SELECT
                doctor_schedules.schedule_id,
                users.full_name,
                departments.department_name,
                doctor_schedules.available_date,
                doctor_schedules.start_time,
                doctor_schedules.end_time,
                doctor_schedules.status

            FROM doctor_schedules

            INNER JOIN doctors
                ON doctor_schedules.doctor_id = doctors.doctor_id

            INNER JOIN users
                ON doctors.user_id = users.user_id

            INNER JOIN departments
                ON doctors.department_id = departments.department_id

            ORDER BY
                doctor_schedules.available_date ASC,
                doctor_schedules.start_time ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();

    $schedules = $stmt->fetchAll();

} catch (PDOException $e) {

    $error = "Unable to retrieve doctor schedules.";

}

?>

<?php
$page_title = "Doctor Schedules";
$base_path = "../";
$active_nav = "schedules";
require_once "../includes/header.php";
?>

<h1>Doctor Schedule Management</h1>

    <p>Manage doctor availability periods.</p>

    <a href="dashboard.php">Back to Dashboard</a>

    <hr>

    <a href="add_schedule.php">Add New Schedule</a>

    <hr>


    <?php if (!empty($error)): ?>

        <p style="color: red;">
            <?php echo htmlspecialchars($error); ?>
        </p>

    <?php elseif (empty($schedules)): ?>

        <p>No doctor schedules have been created yet.</p>

    <?php else: ?>
        <div class="table-wrapper">
            <table border="1" cellpadding="10">

            <tr>
                <th>Schedule ID</th>
                <th>Doctor Name</th>
                <th>Department</th>
                <th>Date</th>
                <th>Start Time</th>
                <th>End Time</th>
                <th>Status</th>
            </tr>

            <?php foreach ($schedules as $schedule): ?>

                <tr>

                    <td>
                        <?php echo htmlspecialchars($schedule["schedule_id"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($schedule["full_name"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($schedule["department_name"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($schedule["available_date"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($schedule["start_time"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($schedule["end_time"]); ?>
                    </td>

                    <td>
                        <?php echo status_badge($schedule["status"]); ?>
                    </td>

                </tr>

            <?php endforeach; ?>

        </table>
        </div>

    <?php endif; ?>



    <br><br>

    <a href="../logout.php">Logout</a>

<?php require_once "../includes/footer.php"; ?>
