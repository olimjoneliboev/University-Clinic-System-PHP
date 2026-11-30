<?php

session_start();

require_once "../includes/functions.php";
require_once "../config/db.php";

require_role("doctor");

// Get doctor's information
$sql = "
    SELECT
        doctors.doctor_id,
        doctors.specialty,
        departments.department_name
    FROM doctors
    INNER JOIN departments
        ON doctors.department_id = departments.department_id
    WHERE doctors.user_id = :user_id
    AND doctors.status = 'active'
";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ":user_id" => $_SESSION["user_id"]
]);

$doctor = $stmt->fetch();

if (!$doctor) {
    die("Doctor account not found or inactive.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Doctor Dashboard</title>
</head>

<body>

    <h1>University Clinic System</h1>

    <h2>
        Welcome,
        <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!
    </h2>

    <p>Welcome to your doctor dashboard.</p>

    <hr>

    <h3>Doctor Information</h3>

    <p>
        <strong>Doctor ID:</strong>
        <?php echo htmlspecialchars($doctor["doctor_id"]); ?>
    </p>

    <p>
        <strong>Department:</strong>
        <?php echo htmlspecialchars($doctor["department_name"]); ?>
    </p>

    <p>
        <strong>Specialty:</strong>
        <?php echo htmlspecialchars($doctor["specialty"]); ?>
    </p>

    <hr>

    <h3>Doctor Menu</h3>

    <ul>
        <li>
            <a href="appointments.php">My Appointments</a>
        </li>
    </ul>

    <hr>

    <a href="../logout.php">Logout</a>

</body>

</html>