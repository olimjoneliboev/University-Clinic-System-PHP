<?php
session_start();

require_once "../includes/functions.php";
require_once "../config/db.php";

require_role("student");

$errors = [];
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["cancel_appointment"])) {
    if (!verify_csrf_token($_POST["csrf_token"] ?? null)) {
        $errors[] = "Your session token is invalid. Please refresh the page and try again.";
    } else {
        $appointment_id = filter_input(INPUT_POST, "appointment_id", FILTER_VALIDATE_INT);

        if (!$appointment_id || $appointment_id <= 0) {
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
}

$sql = "SELECT
            appointments.appointment_id,
            appointments.appointment_datetime,
            appointments.status,
            users.full_name AS doctor_name,
            doctors.specialty,
            departments.department_name
        FROM appointments
        INNER JOIN doctors ON appointments.doctor_id = doctors.doctor_id
        INNER JOIN users ON doctors.user_id = users.user_id
        INNER JOIN departments ON doctors.department_id = departments.department_id
        WHERE appointments.student_id = :student_id
        ORDER BY appointments.appointment_datetime DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([":student_id" => $_SESSION["user_id"]]);
$appointments = $stmt->fetchAll();

$page_title = "My Appointments";
$base_path = "../";
$active_nav = "appointments";
require_once "../includes/header.php";
?>

<div class="page-header">
    <div>
        <h1>My Appointments</h1>
        <p class="page-description">View your appointment history and manage upcoming appointments.</p>
    </div>
    <a class="btn btn-primary" href="book_appointment.php">Book an Appointment</a>
</div>

<?php if ($success !== ""): ?>
    <div class="alert alert-success"><?php echo e($success); ?></div>
<?php endif; ?>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-error"><?php echo e($error); ?></div>
<?php endforeach; ?>

<?php if (empty($appointments)): ?>
    <div class="empty-state">
        <h3>No appointments yet</h3>
        <p>You have not booked any clinic appointments.</p>
        <a class="btn btn-primary" href="book_appointment.php">Book Your First Appointment</a>
    </div>
<?php else: ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Appointment</th>
                    <th>Doctor</th>
                    <th>Department</th>
                    <th>Specialty</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($appointments as $appointment): ?>
                    <tr>
                        <td>#<?php echo (int) $appointment["appointment_id"]; ?></td>
                        <td><?php echo e($appointment["doctor_name"]); ?></td>
                        <td><?php echo e($appointment["department_name"]); ?></td>
                        <td><?php echo e($appointment["specialty"]); ?></td>
                        <td><?php echo e(date("Y-m-d", strtotime($appointment["appointment_datetime"]))); ?></td>
                        <td><?php echo e(date("H:i", strtotime($appointment["appointment_datetime"]))); ?></td>
                        <td><?php echo status_badge($appointment["status"]); ?></td>
                        <td>
                            <?php if (in_array($appointment["status"], ["pending", "confirmed"], true) && strtotime($appointment["appointment_datetime"]) > time()): ?>
                                <form method="POST" action="appointments.php">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="appointment_id" value="<?php echo (int) $appointment["appointment_id"]; ?>">
                                    <button class="btn btn-danger btn-small" type="submit" name="cancel_appointment" value="1">Cancel</button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require_once "../includes/footer.php"; ?>
