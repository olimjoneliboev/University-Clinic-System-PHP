<?php
session_start();

require_once "../includes/functions.php";
require_once "../config/db.php";

require_role("student");

$selected_doctor = null;
$schedules = [];
$available_slots = [];
$errors = [];
$success = "";

// Process a booking request.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verify_csrf_token($_POST["csrf_token"] ?? null)) {
        $errors[] = "Your session token is invalid. Please refresh the page and try again.";
    } else {
        $doctor_id = filter_input(INPUT_POST, "doctor_id", FILTER_VALIDATE_INT);
        $schedule_id = filter_input(INPUT_POST, "schedule_id", FILTER_VALIDATE_INT);
        $slot_start = $_POST["slot_start"] ?? "";

        if (!$doctor_id || !$schedule_id || $doctor_id <= 0 || $schedule_id <= 0) {
            $errors[] = "Invalid appointment information.";
        } elseif (!is_string($slot_start) || !preg_match('/^\d{2}:\d{2}:\d{2}$/', $slot_start)) {
            $errors[] = "Invalid appointment time.";
        } else {
            try {
                $pdo->beginTransaction();

                // Confirm that the doctor is still active before accepting a booking.
                $doctor_check = $pdo->prepare("SELECT doctors.doctor_id
                    FROM doctors
                    INNER JOIN users ON doctors.user_id = users.user_id
                    WHERE doctors.doctor_id = :doctor_id
                    AND doctors.status = 'active'
                    AND users.status = 'active'
                    AND users.role = 'doctor'");
                $doctor_check->execute([":doctor_id" => $doctor_id]);
                if (!$doctor_check->fetch()) {
                    throw new Exception("This doctor is no longer available.");
                }

                // Lock the selected schedule while booking to prevent simultaneous bookings.
                $schedule_sql = "SELECT *
                                 FROM doctor_schedules
                                 WHERE schedule_id = :schedule_id
                                 AND doctor_id = :doctor_id
                                 AND status = 'available'
                                 AND available_date >= CURDATE()
                                 FOR UPDATE";
                $schedule_stmt = $pdo->prepare($schedule_sql);
                $schedule_stmt->execute([
                    ":schedule_id" => $schedule_id,
                    ":doctor_id" => $doctor_id
                ]);
                $schedule = $schedule_stmt->fetch();

                if (!$schedule) {
                    throw new Exception("This schedule is no longer available.");
                }

                $schedule_start = strtotime($schedule["available_date"] . " " . $schedule["start_time"]);
                $schedule_end = strtotime($schedule["available_date"] . " " . $schedule["end_time"]);
                $appointment_start = strtotime($schedule["available_date"] . " " . $slot_start);

                $valid_slot = (
                    $appointment_start !== false &&
                    $appointment_start >= $schedule_start &&
                    ($appointment_start + 3600) <= $schedule_end &&
                    (($appointment_start - $schedule_start) % 3600 === 0)
                );

                if (!$valid_slot) {
                    throw new Exception("Invalid appointment time.");
                }

                $appointment_datetime = $schedule["available_date"] . " " . $slot_start;
                $time_stmt = $pdo->prepare("SELECT :appointment_datetime > NOW()");
                $time_stmt->execute([":appointment_datetime" => $appointment_datetime]);
                if (!$time_stmt->fetchColumn()) {
                    throw new Exception("You cannot book a past appointment.");
                }

                $check_sql = "SELECT appointment_id
                              FROM appointments
                              WHERE doctor_id = :doctor_id
                              AND appointment_datetime = :appointment_datetime
                              AND status IN ('pending', 'confirmed')";
                $check_stmt = $pdo->prepare($check_sql);
                $check_stmt->execute([
                    ":doctor_id" => $doctor_id,
                    ":appointment_datetime" => $appointment_datetime
                ]);
                if ($check_stmt->fetch()) {
                    throw new Exception("This appointment slot has already been booked.");
                }

                $insert_sql = "INSERT INTO appointments
                               (student_id, doctor_id, appointment_datetime, status)
                               VALUES (:student_id, :doctor_id, :appointment_datetime, 'pending')";
                $insert_stmt = $pdo->prepare($insert_sql);
                $insert_stmt->execute([
                    ":student_id" => $_SESSION["user_id"],
                    ":doctor_id" => $doctor_id,
                    ":appointment_datetime" => $appointment_datetime
                ]);

                $pdo->commit();
                header("Location: book_appointment.php?doctor_id=" . (int) $doctor_id . "&booked=1");
                exit();
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = "Booking failed. Please try again.";
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = $e->getMessage();
            }
        }
    }
}

if (isset($_GET["booked"])) {
    $success = "Your appointment has been booked successfully and is awaiting doctor confirmation.";
}

// Retrieve active doctors.
$doctor_sql = "SELECT
                    doctors.doctor_id,
                    users.full_name,
                    doctors.specialty,
                    departments.department_name
               FROM doctors
               INNER JOIN users ON doctors.user_id = users.user_id
               INNER JOIN departments ON doctors.department_id = departments.department_id
               WHERE doctors.status = 'active'
               AND users.status = 'active'
               ORDER BY users.full_name ASC";
$doctor_stmt = $pdo->prepare($doctor_sql);
$doctor_stmt->execute();
$doctors = $doctor_stmt->fetchAll();

// Load the selected doctor's future schedules and generate one-hour slots.
if (isset($_GET["doctor_id"])) {
    $selected_doctor_id = filter_input(INPUT_GET, "doctor_id", FILTER_VALIDATE_INT);

    if ($selected_doctor_id && $selected_doctor_id > 0) {
        $selected_sql = "SELECT
                            doctors.doctor_id,
                            users.full_name,
                            doctors.specialty,
                            departments.department_name
                         FROM doctors
                         INNER JOIN users ON doctors.user_id = users.user_id
                         INNER JOIN departments ON doctors.department_id = departments.department_id
                         WHERE doctors.doctor_id = :doctor_id
                         AND doctors.status = 'active'
                         AND users.status = 'active'";
        $selected_stmt = $pdo->prepare($selected_sql);
        $selected_stmt->execute([":doctor_id" => $selected_doctor_id]);
        $selected_doctor = $selected_stmt->fetch();

        if ($selected_doctor) {
            $schedule_sql = "SELECT *
                             FROM doctor_schedules
                             WHERE doctor_id = :doctor_id
                             AND status = 'available'
                             AND available_date >= CURDATE()
                             ORDER BY available_date, start_time";
            $schedule_stmt = $pdo->prepare($schedule_sql);
            $schedule_stmt->execute([":doctor_id" => $selected_doctor_id]);
            $schedules = $schedule_stmt->fetchAll();

            $booking_check_sql = "SELECT appointment_id
                                  FROM appointments
                                  WHERE doctor_id = :doctor_id
                                  AND appointment_datetime = :appointment_datetime
                                  AND status IN ('pending', 'confirmed')";
            $booking_check_stmt = $pdo->prepare($booking_check_sql);
            $database_now = strtotime($pdo->query("SELECT NOW()")->fetchColumn());

            foreach ($schedules as $schedule) {
                $start_time = strtotime($schedule["available_date"] . " " . $schedule["start_time"]);
                $end_time = strtotime($schedule["available_date"] . " " . $schedule["end_time"]);

                while (($start_time + 3600) <= $end_time) {
                    $slot_start = date("H:i:s", $start_time);
                    $slot_end = date("H:i:s", $start_time + 3600);
                    $appointment_datetime = $schedule["available_date"] . " " . $slot_start;

                    if (strtotime($appointment_datetime) <= $database_now) {
                        $start_time += 3600;
                        continue;
                    }

                    $booking_check_stmt->execute([
                        ":doctor_id" => $selected_doctor_id,
                        ":appointment_datetime" => $appointment_datetime
                    ]);

                    if (!$booking_check_stmt->fetch()) {
                        $available_slots[] = [
                            "schedule_id" => $schedule["schedule_id"],
                            "date" => $schedule["available_date"],
                            "start_time" => $slot_start,
                            "end_time" => $slot_end
                        ];
                    }

                    $start_time += 3600;
                }
            }
        }
    }
}

$page_title = "Book an Appointment";
$base_path = "../";
$active_nav = "book_appointment";
require_once "../includes/header.php";
?>

<div class="page-header">
    <div>
        <h1>Book a Clinic Appointment</h1>
        <p class="page-description">Choose an active doctor and select an available one-hour appointment time.</p>
    </div>
</div>

<?php if ($success !== ""): ?>
    <div class="alert alert-success"><?php echo e($success); ?></div>
<?php endif; ?>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-error"><?php echo e($error); ?></div>
<?php endforeach; ?>

<h2 class="section-title">Available Doctors</h2>
<?php if (empty($doctors)): ?>
    <div class="empty-state"><h3>No doctors available</h3><p>There are currently no active doctors at the clinic.</p></div>
<?php else: ?>
    <div class="dashboard-grid">
        <?php foreach ($doctors as $doctor): ?>
            <div class="card">
                <h3><?php echo e($doctor["full_name"]); ?></h3>
                <p><strong>Department:</strong> <?php echo e($doctor["department_name"]); ?></p>
                <p><strong>Specialty:</strong> <?php echo e($doctor["specialty"]); ?></p>
                <a class="btn btn-secondary" href="book_appointment.php?doctor_id=<?php echo (int) $doctor["doctor_id"]; ?>">View Available Times</a>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($selected_doctor): ?>
    <div class="content-card">
        <h2>Available Appointment Slots</h2>
        <p><strong>Doctor:</strong> <?php echo e($selected_doctor["full_name"]); ?></p>
        <p><strong>Department:</strong> <?php echo e($selected_doctor["department_name"]); ?></p>
        <p><strong>Specialty:</strong> <?php echo e($selected_doctor["specialty"]); ?></p>

        <?php if (empty($available_slots)): ?>
            <div class="empty-state"><h3>No available slots</h3><p>This doctor currently has no future one-hour appointment slots available.</p></div>
        <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>Date</th><th>Available Time</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($available_slots as $slot): ?>
                            <tr>
                                <td><?php echo e($slot["date"]); ?></td>
                                <td><?php echo e(date("H:i", strtotime($slot["start_time"]))); ?> – <?php echo e(date("H:i", strtotime($slot["end_time"]))); ?></td>
                                <td>
                                    <form method="POST" action="book_appointment.php">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="doctor_id" value="<?php echo (int) $selected_doctor["doctor_id"]; ?>">
                                        <input type="hidden" name="schedule_id" value="<?php echo (int) $slot["schedule_id"]; ?>">
                                        <input type="hidden" name="slot_start" value="<?php echo e($slot["start_time"]); ?>">
                                        <button class="btn btn-primary btn-small" type="submit">Book This Slot</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php elseif (isset($_GET["doctor_id"])): ?>
    <div class="alert alert-warning">The selected doctor was not found or is inactive.</div>
<?php endif; ?>

<div class="form-actions">
    <a class="btn btn-secondary" href="dashboard.php">Back to Dashboard</a>
</div>

<?php require_once "../includes/footer.php"; ?>
