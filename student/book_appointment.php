<?php

session_start();

require_once "../includes/functions.php";
require_once "../config/db.php";

require_role("student");

// Initialize variables
$selected_doctor = null;
$schedules = [];
$available_slots = [];
$errors = [];
$success = "";

// Handle appointment booking
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $doctor_id = (int) $_POST["doctor_id"];
    $schedule_id = (int) $_POST["schedule_id"];
    $slot_start = $_POST["slot_start"];

    // Validate submitted information
    if ($doctor_id <= 0 || $schedule_id <= 0) {
        $errors[] = "Invalid appointment information.";
    } elseif (!preg_match('/^\d{2}:\d{2}:\d{2}$/', $slot_start)) {
        $errors[] = "Invalid appointment time.";
    } else {

        try {

            $pdo->beginTransaction();

            // Lock the selected schedule while booking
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

            } else {

                // Validate that the selected slot belongs to this schedule
                $schedule_start = strtotime($schedule["available_date"] . " " . $schedule["start_time"]);
                $schedule_end = strtotime($schedule["available_date"] . " " . $schedule["end_time"]);

                $appointment_start = strtotime($schedule["available_date"] . " " . $slot_start);

                $valid_slot = (
                    $appointment_start >= $schedule_start &&
                    ($appointment_start + 3600) <= $schedule_end &&
                    (($appointment_start - $schedule_start) % 3600 == 0)
                );

                if (!$valid_slot) {

                    throw new Exception("Invalid appointment time.");

                }

                $appointment_datetime = $schedule["available_date"] . " " . $slot_start;

                // Check that the appointment is in the future
                $time_sql = "SELECT :appointment_datetime > NOW()";

                $time_stmt = $pdo->prepare($time_sql);

                $time_stmt->execute([
                    ":appointment_datetime" => $appointment_datetime
                ]);

                if (!$time_stmt->fetchColumn()) {

                    throw new Exception("You cannot book a past appointment.");

                }

                // Check existing appointments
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

                // Save appointment
                $insert_sql = "INSERT INTO appointments
                               (student_id, doctor_id, appointment_datetime, status)
                               VALUES
                               (:student_id, :doctor_id, :appointment_datetime, 'pending')";

                $insert_stmt = $pdo->prepare($insert_sql);

                $insert_stmt->execute([
                    ":student_id" => $_SESSION["user_id"],
                    ":doctor_id" => $doctor_id,
                    ":appointment_datetime" => $appointment_datetime
                ]);

                $pdo->commit();

                // Redirect after successful booking
                header("Location: book_appointment.php?doctor_id=" . $doctor_id . "&booked=1");
                exit();

            }

        } catch (Exception $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = $e->getMessage();

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = "Booking failed. Please try again.";

        }
    }
}


// Show success message after redirect
if (isset($_GET["booked"])) {
    $success = "Your appointment has been booked successfully and is awaiting doctor confirmation.";
}


// Get all active doctors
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


// Check whether a doctor has been selected
if (isset($_GET["doctor_id"])) {

    $doctor_id = (int) $_GET["doctor_id"];

    // Get selected doctor
    $doctor_sql = "SELECT
                        doctors.doctor_id,
                        users.full_name,
                        doctors.specialty,
                        departments.department_name
                   FROM doctors
                   INNER JOIN users
                       ON doctors.user_id = users.user_id
                   INNER JOIN departments
                       ON doctors.department_id = departments.department_id
                   WHERE doctors.doctor_id = :doctor_id
                   AND doctors.status = 'active'
                   AND users.status = 'active'";

    $doctor_stmt = $pdo->prepare($doctor_sql);

    $doctor_stmt->execute([
        ":doctor_id" => $doctor_id
    ]);

    $selected_doctor = $doctor_stmt->fetch();


    // Get available schedules
    if ($selected_doctor) {

        $schedule_sql = "SELECT *
                         FROM doctor_schedules
                         WHERE doctor_id = :doctor_id
                         AND status = 'available'
                         AND available_date >= CURDATE()
                         ORDER BY available_date, start_time";

        $schedule_stmt = $pdo->prepare($schedule_sql);

        $schedule_stmt->execute([
            ":doctor_id" => $doctor_id
        ]);

        $schedules = $schedule_stmt->fetchAll();


        // Prepare appointment checking query
        $booking_check_sql = "SELECT appointment_id
                              FROM appointments
                              WHERE doctor_id = :doctor_id
                              AND appointment_datetime = :appointment_datetime
                              AND status IN ('pending', 'confirmed')";

        $booking_check_stmt = $pdo->prepare($booking_check_sql);

        // Get current database time
        $database_now = strtotime($pdo->query("SELECT NOW()")->fetchColumn());


        // Generate available one-hour slots
        foreach ($schedules as $schedule) {

            $start_time = strtotime($schedule["start_time"]);
            $end_time = strtotime($schedule["end_time"]);

            while (($start_time + 3600) <= $end_time) {

                $slot_start = date("H:i:s", $start_time);
                $slot_end = date("H:i:s", $start_time + 3600);

                $appointment_datetime = $schedule["available_date"] . " " . $slot_start;

                // Skip past appointment slots
                if (strtotime($appointment_datetime) <= $database_now) {
                    $start_time += 3600;
                    continue;
                }

                // Check whether the slot is already booked
                $booking_check_stmt->execute([
                    ":doctor_id" => $selected_doctor["doctor_id"],
                    ":appointment_datetime" => $appointment_datetime
                ]);

                $existing_booking = $booking_check_stmt->fetch();

                // Only show available slots
                if (!$existing_booking) {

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

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Book an Appointment</title>
</head>

<body>

    <h1>Book a Clinic Appointment</h1>

    <p>Choose a doctor and select an available appointment time.</p>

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


    <h2>Available Doctors</h2>

    <?php if (count($doctors) > 0): ?>

        <?php foreach ($doctors as $doctor): ?>

            <div>

                <h3>
                    <?php echo htmlspecialchars($doctor["full_name"]); ?>
                </h3>

                <p>
                    Department:
                    <?php echo htmlspecialchars($doctor["department_name"]); ?>
                </p>

                <p>
                    Specialty:
                    <?php echo htmlspecialchars($doctor["specialty"]); ?>
                </p>

                <a href="book_appointment.php?doctor_id=<?php echo $doctor["doctor_id"]; ?>">
                    View Available Schedules
                </a>

            </div>

            <hr>

        <?php endforeach; ?>

    <?php else: ?>

        <p>No doctors are currently available.</p>

    <?php endif; ?>


    <?php if ($selected_doctor): ?>

        <h2>Available Appointment Slots</h2>

        <h3>
            <?php echo htmlspecialchars($selected_doctor["full_name"]); ?>
        </h3>

        <p>
            Department:
            <?php echo htmlspecialchars($selected_doctor["department_name"]); ?>
        </p>

        <?php if (count($available_slots) > 0): ?>

            <?php foreach ($available_slots as $slot): ?>

                <div>

                    <h4>
                        Date:
                        <?php echo htmlspecialchars($slot["date"]); ?>
                    </h4>

                    <p>
                        Time:

                        <?php echo htmlspecialchars(date("H:i", strtotime($slot["start_time"]))); ?>

                        -

                        <?php echo htmlspecialchars(date("H:i", strtotime($slot["end_time"]))); ?>
                    </p>

                    <form method="POST" action="book_appointment.php">

                        <input type="hidden" name="doctor_id" value="<?php echo $selected_doctor["doctor_id"]; ?>">

                        <input type="hidden" name="schedule_id" value="<?php echo $slot["schedule_id"]; ?>">

                        <input type="hidden" name="slot_start" value="<?php echo htmlspecialchars($slot["start_time"]); ?>">

                        <button type="submit">
                            Book This Appointment
                        </button>

                    </form>

                </div>

                <hr>

            <?php endforeach; ?>

        <?php else: ?>

            <p>No available appointment slots for this doctor.</p>

        <?php endif; ?>

    <?php elseif (isset($_GET["doctor_id"])): ?>

        <p>Selected doctor was not found or is inactive.</p>

    <?php endif; ?>


    <br>

    <a href="dashboard.php">Back to Dashboard</a>

</body>

</html>