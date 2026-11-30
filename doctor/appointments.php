<?php

session_start();

require_once "../includes/functions.php";
require_once "../config/db.php";

require_role("doctor");

$errors = [];
$success = "";

// Get the logged-in doctor's active account.
$sql = "
    SELECT doctors.doctor_id
    FROM doctors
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

$doctor_id = $doctor["doctor_id"];

// Handle appointment status changes.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!verify_csrf_token($_POST["csrf_token"] ?? null)) {
        $errors[] = "Your session validation failed. Please refresh the page and try again.";
    } else {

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
                // Confirm that the appointment belongs to this doctor.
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

                    if ($action === "confirm" && $appointment["status"] === "pending") {
                        $new_status = "confirmed";
                    } elseif ($action === "reject" && $appointment["status"] === "pending") {
                        $new_status = "rejected";
                    } elseif ($action === "complete" && $appointment["status"] === "confirmed") {
                        // Completion is allowed only after the appointment time.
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
                error_log("Doctor appointment update failed: " . $e->getMessage());
                $errors[] = "Something went wrong while updating the appointment. Please try again.";
            }
        }
    }
}

// Load appointments assigned to this doctor.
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

$page_title = "My Appointments";
$base_path = "../";
$active_nav = "appointments";

require_once "../includes/header.php";

?>

<div class="page-header">
    <div>
        <h1>My Appointments</h1>
        <p class="page-description">
            Review student appointment requests and manage their status.
        </p>
    </div>
    <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
</div>

<?php if ($success !== ""): ?>
    <div class="alert alert-success">
        <?php echo e($success); ?>
    </div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <?php foreach ($errors as $error): ?>
            <p><?php echo e($error); ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="content-card">
    <div class="page-header">
        <div>
            <h2>Appointment List</h2>
            <p class="page-description">
                <?php echo count($appointments); ?> appointment(s) assigned to you.
            </p>
        </div>
    </div>

    <?php if (!empty($appointments)): ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Appointment ID</th>
                        <th>Student</th>
                        <th>Email</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $appointment): ?>
                        <?php
                        $appointment_timestamp = strtotime($appointment["appointment_datetime"]);
                        $appointment_date = date("Y-m-d", $appointment_timestamp);
                        $appointment_time = date("H:i", $appointment_timestamp);
                        ?>
                        <tr>
                            <td><?php echo e($appointment["appointment_id"]); ?></td>
                            <td><?php echo e($appointment["student_name"]); ?></td>
                            <td><?php echo e($appointment["student_email"]); ?></td>
                            <td><?php echo e($appointment_date); ?></td>
                            <td><?php echo e($appointment_time); ?></td>
                            <td><?php echo status_badge($appointment["status"]); ?></td>
                            <td>
                                <?php if ($appointment["status"] === "pending"): ?>
                                    <div class="form-actions">
                                        <form method="POST">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="appointment_id" value="<?php echo e($appointment["appointment_id"]); ?>">
                                            <button type="submit" name="action" value="confirm" class="btn btn-primary btn-small">
                                                Confirm
                                            </button>
                                        </form>

                                        <form method="POST">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="appointment_id" value="<?php echo e($appointment["appointment_id"]); ?>">
                                            <button type="submit" name="action" value="reject" class="btn btn-danger btn-small">
                                                Reject
                                            </button>
                                        </form>
                                    </div>
                                <?php elseif ($appointment["status"] === "confirmed"): ?>
                                    <?php if ($appointment_timestamp <= time()): ?>
                                        <form method="POST">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="appointment_id" value="<?php echo e($appointment["appointment_id"]); ?>">
                                            <button type="submit" name="action" value="complete" class="btn btn-primary btn-small">
                                                Mark Completed
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted">Upcoming appointment</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">No actions available</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <h3>No appointments yet</h3>
            <p>You currently have no appointments assigned to you.</p>
        </div>
    <?php endif; ?>
</div>

<?php require_once "../includes/footer.php"; ?>
