<?php

session_start();

require_once "../includes/functions.php";
require_once "../config/db.php";

require_role("student");

$errors = [];
$success = "";

// Handle appointment cancellation
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["cancel_appointment"])) {

    $appointment_id = (int) $_POST["appointment_id"];

    if ($appointment_id <= 0) {

        $errors[] = "Invalid appointment.";

    } else {

        try {

            $sql = "UPDATE appointments
                    SET status = 'cancelled'
                    WHERE appointment_id = :appointment_id
                    AND student_id = :student_id
                    AND status IN ('pending', 'confirmed')
                    AND appointment_datetime > NOW()";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ":appointment_id" => $appointment_id,
                ":student_id" => $_SESSION["user_id"]
            ]);

            if ($stmt->rowCount() > 0) {
                $success = "Appointment cancelled successfully.";
            } else {
                $errors[] = "Appointment could not be cancelled. It may already be completed, cancelled, or started.";
            }

        } catch (PDOException $e) {

            $errors[] = "Cancellation failed. Please try again.";

        }
    }
}


// Get all appointments belonging to the logged-in student
$sql = "SELECT
            appointments.appointment_id,
            appointments.appointment_datetime,
            appointments.status,
            users.full_name AS doctor_name,
            doctors.specialty,
            departments.department_name
        FROM appointments
        INNER JOIN doctors
            ON appointments.doctor_id = doctors.doctor_id
        INNER JOIN users
            ON doctors.user_id = users.user_id
        INNER JOIN departments
            ON doctors.department_id = departments.department_id
        WHERE appointments.student_id = :student_id
        ORDER BY appointments.appointment_datetime DESC";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ":student_id" => $_SESSION["user_id"]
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

    <p>View and manage your clinic appointments.</p>

    <hr>


    <?php if (!empty($success)): ?>

        <p style="color: green;">
            <?php echo htmlspecialchars($success); ?>
        </p>

    <?php endif; ?>


    <?php if (!empty($errors)): ?>

        <?php foreach ($errors as $error): ?>

            <p style="color: red;">
                <?php echo htmlspecialchars($error); ?>
            </p>

        <?php endforeach; ?>

    <?php endif; ?>


    <h2>Appointment History</h2>

    <?php if (count($appointments) > 0): ?>

        <?php foreach ($appointments as $appointment): ?>

            <div>

                <h3>
                    Appointment #
                    <?php echo $appointment["appointment_id"]; ?>
                </h3>

                <p>
                    Doctor:
                    <?php echo htmlspecialchars($appointment["doctor_name"]); ?>
                </p>

                <p>
                    Department:
                    <?php echo htmlspecialchars($appointment["department_name"]); ?>
                </p>

                <p>
                    Specialty:
                    <?php echo htmlspecialchars($appointment["specialty"]); ?>
                </p>

                <p>
                    Date:
                    <?php echo htmlspecialchars(date("Y-m-d", strtotime($appointment["appointment_datetime"]))); ?>
                </p>

                <p>
                    Time:
                    <?php echo htmlspecialchars(date("H:i", strtotime($appointment["appointment_datetime"]))); ?>
                </p>

                <p>
                    Status:
                    <strong>
                        <?php echo htmlspecialchars(ucfirst($appointment["status"])); ?>
                    </strong>
                </p>


                <?php if (
                    in_array($appointment["status"], ["pending", "confirmed"]) &&
                    strtotime($appointment["appointment_datetime"]) > time()
                ): ?>

                    <form method="POST" action="appointments.php">

                        <input type="hidden" name="appointment_id" value="<?php echo $appointment["appointment_id"]; ?>"
                        >

                        <button type="submit" name="cancel_appointment" value="1">
                            Cancel Appointment
                        </button>

                    </form>

                <?php endif; ?>

            </div>

            <hr>

        <?php endforeach; ?>

    <?php else: ?>

        <p>You have not booked any appointments yet.</p>

        <a href="book_appointment.php">Book an Appointment</a>

    <?php endif; ?>


    <br>

    <a href="dashboard.php">Back to Dashboard</a>

</body>

</html>