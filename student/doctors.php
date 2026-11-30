<?php

session_start();

require_once "../includes/functions.php";
require_once "../config/db.php";

require_role("student");

$doctors = [];

try {

    $sql = "SELECT
                doctors.doctor_id,
                users.full_name,
                doctors.specialty,
                departments.department_name

            FROM doctors

            INNER JOIN users
                ON doctors.user_id = users.user_id

            INNER JOIN departments
                ON doctors.department_id = departments.department_id

            WHERE doctors.status = 'active'
            AND users.status = 'active'

            ORDER BY users.full_name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();

    $doctors = $stmt->fetchAll();

} catch (PDOException $e) {

    $error = "Unable to retrieve doctors. Please try again.";

}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Browse Doctors</title>
</head>

<body>

    <h1>Available Doctors</h1>

    <p>Browse our university clinic doctors.</p>

    <a href="dashboard.php">Back to Dashboard</a>

    <hr>

    <?php if (isset($error)): ?>

        <p><?php echo htmlspecialchars($error); ?></p>

    <?php elseif (empty($doctors)): ?>

        <p>No doctors are currently available.</p>

    <?php else: ?>

        <?php foreach ($doctors as $doctor): ?>

            <div>

                <h3>
                    <?php echo htmlspecialchars($doctor["full_name"]); ?>
                </h3>

                <p>
                    **Department:**
                    <?php echo htmlspecialchars($doctor["department_name"]); ?>
                </p>

                <p>
                    **Specialization:**
                    <?php echo htmlspecialchars($doctor["specialty"]); ?>
                </p>

            </div>

            <hr>

        <?php endforeach; ?>

    <?php endif; ?>

</body>

</html>