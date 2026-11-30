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

$doctor_id = "";
$available_date = "";
$start_time = "";
$end_time = "";

$doctors = [];


// Retrieve active doctors
try {

    $sql = "SELECT
                doctors.doctor_id,
                users.full_name,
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

    $errors[] = "Unable to retrieve doctors.";

}


// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $doctor_id = $_POST["doctor_id"] ?? "";
    $available_date = $_POST["available_date"] ?? "";
    $start_time = $_POST["start_time"] ?? "";
    $end_time = $_POST["end_time"] ?? "";


    // Validate doctor
    if (empty($doctor_id) || !ctype_digit($doctor_id)) {

        $errors[] = "Please select a valid doctor.";

    }


    // Validate date
    if (empty($available_date)) {

        $errors[] = "Please select a date.";

    } else {

        $date_object = DateTime::createFromFormat(
            '!Y-m-d',
            $available_date
        );

        if (
            !$date_object ||
            $date_object->format('Y-m-d') !== $available_date
        ) {

            $errors[] = "Please enter a valid date.";

        } elseif ($available_date < date("Y-m-d")) {

            $errors[] = "Schedule date cannot be in the past.";

        }

    }


    // Validate start and end times
    if (empty($start_time) || empty($end_time)) {

        $errors[] = "Please select start and end times.";

    } else {

        if ($start_time >= $end_time) {

            $errors[] = "End time must be later than start time.";

        }

    }


    // Check whether the doctor exists
    if (empty($errors)) {

        $check_doctor = $pdo->prepare(
            "SELECT doctor_id
             FROM doctors
             WHERE doctor_id = :doctor_id
             AND status = 'active'"
        );

        $check_doctor->execute([
            ":doctor_id" => $doctor_id
        ]);

        if (!$check_doctor->fetch()) {

            $errors[] = "Selected doctor is not available.";

        }

    }


    // Check overlapping schedules
    if (empty($errors)) {

        try {

            $overlap_sql = "SELECT schedule_id

                            FROM doctor_schedules

                            WHERE doctor_id = :doctor_id

                            AND available_date = :available_date

                            AND status = 'available'

                            AND start_time < :end_time

                            AND end_time > :start_time";

            $overlap_stmt = $pdo->prepare($overlap_sql);

            $overlap_stmt->execute([
                ":doctor_id" => $doctor_id,
                ":available_date" => $available_date,
                ":start_time" => $start_time,
                ":end_time" => $end_time
            ]);

            if ($overlap_stmt->fetch()) {

                $errors[] = "This schedule overlaps with an existing schedule.";

            }


            // Insert schedule
            if (empty($errors)) {

                $insert_sql = "INSERT INTO doctor_schedules (
                                    doctor_id,
                                    available_date,
                                    start_time,
                                    end_time,
                                    status
                                )

                                VALUES (
                                    :doctor_id,
                                    :available_date,
                                    :start_time,
                                    :end_time,
                                    'available'
                                )";

                $insert_stmt = $pdo->prepare($insert_sql);

                $insert_stmt->execute([
                    ":doctor_id" => $doctor_id,
                    ":available_date" => $available_date,
                    ":start_time" => $start_time,
                    ":end_time" => $end_time
                ]);

                header("Location: schedules.php");
                exit();

            }

        } catch (PDOException $e) {

            $errors[] = "Unable to create schedule. Please try again.";

        }

    }

}

?>


<?php
$page_title = "Add Doctor Schedule";
$base_path = "../";
$active_nav = "schedules";
require_once "../includes/header.php";
?>

<h1>Add Doctor Schedule</h1>

    <p>Create an availability period for a doctor.</p>

    <a href="schedules.php">Back to Schedule Management</a>

    <hr>


    <?php if (!empty($errors)): ?>

        <div style="color: red;">

            <?php foreach ($errors as $error): ?>

                <p>
                    <?php echo htmlspecialchars($error); ?>
                </p>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>


    <?php if (empty($doctors)): ?>

        <p>No active doctors are available.</p>

    <?php else: ?>

        <form method="POST" action="">
            <?php echo csrf_field(); ?>

            <label>Select Doctor:</label><br>

            <select name="doctor_id" required>

                <option value="">Select Doctor</option>

                <?php foreach ($doctors as $doctor): ?>

                    <option value="<?php echo $doctor["doctor_id"]; ?>"
                        <?php
                        if ($doctor_id == $doctor["doctor_id"]) {
                            echo "selected";
                        }
                        ?>
                        >

                        <?php echo htmlspecialchars($doctor["full_name"]); ?>

                        -
                        <?php echo htmlspecialchars($doctor["department_name"]); ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <br><br>


            <label>Available Date:</label><br>

            <input type="date" name="available_date" value="<?php echo htmlspecialchars($available_date); ?>"
                min="<?php echo date('Y-m-d'); ?>" required>

            <br><br>


            <label>Start Time:</label><br>

            <input type="time" name="start_time" value="<?php echo htmlspecialchars($start_time); ?>" required>

            <br><br>


            <label>End Time:</label><br>

            <input type="time" name="end_time" value="<?php echo htmlspecialchars($end_time); ?>" required>

            <br><br>


            <button type="submit">Create Schedule</button>

        </form>

    <?php endif; ?>


    <br>

    <a href="dashboard.php">Back to Dashboard</a>

<?php require_once "../includes/footer.php"; ?>
