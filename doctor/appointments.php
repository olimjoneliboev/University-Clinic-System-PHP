<?php

session_start();

require_once "../includes/functions.php";
require_once "../config/db.php";

require_role("doctor");

$errors = [];
$success = "";

// Get the logged-in doctor's ID
$sql = "
    SELECT doctor_id
    FROM doctors
    WHERE user_id = :user_id
    AND status = 'active'
";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ":user_id" => $_SESSION["user_id"]
]);

$doctor = $stmt->fetch();

if (!$doctor) {
    die("Doctor account not found or inactive.");
}

$doctor_id = $doctor["doctor_id"];

// Handle appointment actions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $appointment_id = filter_input(
        INPUT_POST,
        "appointment_id",
        FILTER_VALIDATE_INT
    );

    $action = $_POST["action"] ?? "";

    if (!$appointment_id) {

        $errors[] = "Invalid appointment.";

    } elseif (!in_array($action, ["confirm", "reject", "complete"], true)) {

        $errors[] = "Invalid action.";

    } else {

        try {

            // Check whether this appointment belongs to this doctor
            $sql = "
                SELECT appointment_id, status, appointment_datetime
                FROM appointments
                WHERE appointment_id = :appointment_id
                AND doctor_id = :doctor_id
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ":appointment_id" => $appointment_id,
                ":doctor_id" => $doctor_id
            ]);

            $appointment = $stmt->fetch();

            if (!$appointment) {

                $errors[] = "Appointment not found.";

            } else {

                $new_status = "";

                if (
                    $action === "confirm" &&
                    $appointment["status"] === "pending"
                ) {
                    $new_status = "confirmed";

                } elseif (
                    $action === "reject" &&
                    $appointment["status"] === "pending"
                ) {
                    $new_status = "rejected";

                } elseif (
                    $action === "complete" &&
                    $appointment["status"] === "confirmed"
                ) {

                    // An appointment can only be completed
                    // after its scheduled date and time.
                    $check_sql = "
                        SELECT appointment_id
                        FROM appointments
                        WHERE appointment_id = :appointment_id
                        AND appointment_datetime <= NOW()
                    ";

                    $check_stmt = $pdo->prepare($check_sql);

                    $check_stmt->execute([
                        ":appointment_id" => $appointment_id
                    ]);

                    if ($check_stmt->fetch()) {
                        $new_status = "completed";
                    } else {
                        $errors[] = "You can only complete an appointment after its scheduled time.";
                    }

                } else {

                    $errors[] = "This appointment cannot be updated with the selected action.";

                }

                if ($new_status !== "") {

                    $update_sql = "
                        UPDATE appointments
                        SET status = :new_status
                        WHERE appointment_id = :appointment_id
                        AND doctor_id = :doctor_id
                        AND status = :old_status
                    ";

                    $update_stmt = $pdo->prepare($update_sql);

                    $update_stmt->execute([
                        ":new_status" => $new_status,
                        ":appointment_id" => $appointment_id,
                        ":doctor_id" => $doctor_id,
                        ":old_status" => $appointment["status"]
                    ]);

                    if ($update_stmt->rowCount() > 0) {

                        $success = "Appointment successfully updated.";

                    } else {

                        $errors[] = "The appointment could not be updated. Please refresh and try again.";

                    }
                }
            }

        } catch (PDOException $e) {

            $errors[] = "Something went wrong. Please try again.";

        }
    }
}

// Get all appointments assigned to this doctor
$sql = "
    SELECT
        appointments.appointment_id,
        appointments.appointment_datetime,
        appointments.status,
        users.full_name AS student_name,
        users.email AS student_email

    FROM appointments

    INNER JOIN users
        ON appointments.student_id = users.user_id

    WHERE appointments.doctor_id = :doctor_id

    ORDER BY appointments.appointment_datetime DESC
";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ":doctor_id" => $doctor_id
]);

$appointments = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>My Appointments</title>
</head>

<body>

    <h1>My Appointments</h1>

    <p>
        Doctor: <?php echo htmlspecialchars($_SESSION["full_name"]); ?>
    </p>

    <hr>

    <!-- Success messages -->
    <?php if (!empty($success)): ?>

        <p style="color: green;">
            <?php echo htmlspecialchars($success); ?>
        </p>

    <?php endif; ?>

    <!-- Error messages -->
    <?php if (!empty($errors)): ?>

        <?php foreach ($errors as $error): ?>

            <p style="color: red;">
                <?php echo htmlspecialchars($error); ?>
            </p>

        <?php endforeach; ?>

    <?php endif; ?>

    <h2>Appointment List</h2>

    <?php if (count($appointments) > 0): ?>

        <table border="1" cellpadding="10" cellspacing="0">

            <tr>
                <th>Appointment ID</th>
                <th>Student Name</th>
                <th>Student Email</th>
                <th>Date</th>
                <th>Time</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>

            <?php foreach ($appointments as $appointment): ?>

                <tr>

                    <td>
                        <?php echo htmlspecialchars($appointment["appointment_id"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($appointment["student_name"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($appointment["student_email"]); ?>
                    </td>

                    <td>
                        <?php
                        echo date(
                            "Y-m-d",
                            strtotime($appointment["appointment_datetime"])
                        );
                        ?>
                    </td>

                    <td>
                        <?php
                        echo date(
                            "H:i",
                            strtotime($appointment["appointment_datetime"])
                        );
                        ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars(ucfirst($appointment["status"])); ?>
                    </td>

                    <td>

                        <?php if ($appointment["status"] === "pending"): ?>

                            <form method="POST" style="display: inline;">

                                <input type="hidden" name="appointment_id"
                                    value="<?php echo htmlspecialchars($appointment["appointment_id"]); ?>">

                                <button type="submit" name="action" value="confirm">
                                    Confirm
                                </button>

                            </form>

                            <form method="POST" style="display: inline;">

                                <input type="hidden" name="appointment_id"
                                    value="<?php echo htmlspecialchars($appointment["appointment_id"]); ?>">

                                <button type="submit" name="action" value="reject">
                                    Reject
                                </button>

                            </form>

                        <?php elseif (
                            $appointment["status"] === "confirmed"
                        ): ?>

                            <?php
                            $appointment_time = strtotime(
                                $appointment["appointment_datetime"]
                            );
                            ?>

                            <?php if ($appointment_time <= time()): ?>

                                <form method="POST">

                                    <input type="hidden" name="appointment_id"
                                        value="<?php echo htmlspecialchars($appointment["appointment_id"]); ?>">

                                    <button type="submit" name="action" value="complete">
                                        Mark Completed
                                    </button>

                                </form>

                            <?php else: ?>

                                <span>Waiting for appointment</span>

                            <?php endif; ?>

                        <?php else: ?>

                            <span>No actions available</span>

                        <?php endif; ?>

                    </td>

                </tr>

            <?php endforeach; ?>

        </table>

    <?php else: ?>

        <p>You currently have no appointments.</p>

    <?php endif; ?>

    <hr>

    <a href="dashboard.php">Back to Dashboard</a>

    <br><br>

    <a href="../logout.php">Logout</a>

</body>

</html>