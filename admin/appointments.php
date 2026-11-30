<?php

session_start();

require_once "../includes/functions.php";
require_once "../config/db.php";

require_role("admin");

// Reject POST requests that do not contain a valid security token.
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    !verify_csrf_token($_POST["csrf_token"] ?? null)
) {
    http_response_code(400);
    exit("Invalid or expired form submission. Please go back and try again.");
}

$errors = [];
$success = "";

// Handle appointment cancellation
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $appointment_id = filter_input(
        INPUT_POST,
        "appointment_id",
        FILTER_VALIDATE_INT
    );

    if (!$appointment_id) {

        $errors[] = "Invalid appointment.";

    } else {

        try {

            $sql = "
                UPDATE appointments
                SET status = 'cancelled'
                WHERE appointment_id = :appointment_id
                AND status IN ('pending', 'confirmed')
                AND appointment_datetime > NOW()
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ":appointment_id" => $appointment_id
            ]);

            if ($stmt->rowCount() > 0) {

                $success = "Appointment successfully cancelled.";

            } else {

                $errors[] = "Appointment could not be cancelled. It may already be completed, rejected, cancelled, or in the past.";

            }

        } catch (PDOException $e) {

            $errors[] = "Something went wrong. Please try again.";

        }
    }
}

// Get all appointments
$sql = "
    SELECT
        appointments.appointment_id,
        appointments.appointment_datetime,
        appointments.status,

        student.full_name AS student_name,
        student.email AS student_email,

        doctor_user.full_name AS doctor_name,

        doctors.specialty,

        departments.department_name

    FROM appointments

    INNER JOIN users AS student
        ON appointments.student_id = student.user_id

    INNER JOIN doctors
        ON appointments.doctor_id = doctors.doctor_id

    INNER JOIN users AS doctor_user
        ON doctors.user_id = doctor_user.user_id

    INNER JOIN departments
        ON doctors.department_id = departments.department_id

    ORDER BY appointments.appointment_datetime DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$appointments = $stmt->fetchAll();

?>

<?php
$page_title = "Appointment Management";
$base_path = "../";
$active_nav = "appointments";
require_once "../includes/header.php";
?>

<h1>Appointment Management</h1>

    <p>Welcome,
        <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!
    </p>

    <hr>

    <!-- Success message -->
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

    <h2>All Appointments</h2>

    <p>
        Total appointments:
        <strong>
            <?php echo count($appointments); ?>
        </strong>
    </p>

    <?php if (count($appointments) > 0): ?>
        <div class="table-wrapper">
            <table border="1" cellpadding="10" cellspacing="0">

            <tr>
                <th>Appointment ID</th>
                <th>Student</th>
                <th>Student Email</th>
                <th>Doctor</th>
                <th>Department</th>
                <th>Specialty</th>
                <th>Date</th>
                <th>Time</th>
                <th>Status</th>
                <th>Action</th>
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
                        <?php echo htmlspecialchars($appointment["doctor_name"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($appointment["department_name"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($appointment["specialty"]); ?>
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
                        <?php echo status_badge($appointment["status"]); ?>
                    </td>

                    <td>

                        <?php if (
                            in_array(
                                $appointment["status"],
                                ["pending", "confirmed"],
                                true
                            ) &&
                            strtotime($appointment["appointment_datetime"]) > time()
                        ): ?>

                            <form method="POST">
            <?php echo csrf_field(); ?>

                                <input type="hidden" name="appointment_id"
                                    value="<?php echo htmlspecialchars($appointment["appointment_id"]); ?>">

                                <button type="submit">
                                    Cancel
                                </button>

                            </form>

                        <?php else: ?>

                            No actions available

                        <?php endif; ?>

                    </td>

                </tr>

            <?php endforeach; ?>

        </table>
        </div>

    <?php else: ?>

        <p>No appointments have been booked yet.</p>

    <?php endif; ?>

    <hr>

    <a href="dashboard.php">Back to Dashboard</a>

    <br><br>

    <a href="../logout.php">Logout</a>

<?php require_once "../includes/footer.php"; ?>
