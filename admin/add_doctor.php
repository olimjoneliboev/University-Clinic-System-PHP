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

$full_name = "";
$email = "";
$specialty = "";
$department_id = "";


// Retrieve departments
try {

    $sql = "SELECT department_id, department_name
            FROM departments
            ORDER BY department_name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();

    $departments = $stmt->fetchAll();

} catch (PDOException $e) {

    $departments = [];
    $errors[] = "Unable to retrieve departments.";

}


// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $full_name = trim($_POST["full_name"]);
    $email = strtolower(trim($_POST["email"]));
    $password = $_POST["password"];
    $specialty = trim($_POST["specialty"]);
    $department_id = $_POST["department_id"];


    // Validate full name
    if (empty($full_name)) {
        $errors[] = "Full name is required.";
    }


    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }


    // Validate password
    if (strlen($password) < 8) {
        $errors[] = "Password must contain at least 8 characters.";
    }


    // Validate specialization
    if (empty($specialty)) {
        $errors[] = "Specialization is required.";
    }


    // Validate department
    if (empty($department_id) || !ctype_digit($department_id)) {
        $errors[] = "Please select a valid department.";
    }


    // Check department exists
    if (empty($errors)) {

        $check_department = $pdo->prepare(
            "SELECT department_id
             FROM departments
             WHERE department_id = :department_id"
        );

        $check_department->execute([
            ":department_id" => $department_id
        ]);

        if (!$check_department->fetch()) {
            $errors[] = "Selected department does not exist.";
        }

    }


    // Create doctor account
    if (empty($errors)) {

        try {

            // Check duplicate email
            $check_sql = "SELECT user_id
                          FROM users
                          WHERE email = :email";

            $check_stmt = $pdo->prepare($check_sql);

            $check_stmt->execute([
                ":email" => $email
            ]);

            if ($check_stmt->fetch()) {

                $errors[] = "This email is already registered.";

            } else {

                // Hash password
                $password_hash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );


                // Start transaction
                $pdo->beginTransaction();


                // Insert user account
                $user_sql = "INSERT INTO users (
                                full_name,
                                email,
                                password_hash,
                                role,
                                status
                            )
                            VALUES (
                                :full_name,
                                :email,
                                :password_hash,
                                'doctor',
                                'active'
                            )";

                $user_stmt = $pdo->prepare($user_sql);

                $user_stmt->execute([
                    ":full_name" => $full_name,
                    ":email" => $email,
                    ":password_hash" => $password_hash
                ]);


                // Get newly created user ID
                $user_id = $pdo->lastInsertId();


                // Insert doctor information
                $doctor_sql = "INSERT INTO doctors (
                                    user_id,
                                    department_id,
                                    specialty,
                                    status
                                )
                                VALUES (
                                    :user_id,
                                    :department_id,
                                    :specialty,
                                    'active'
                                )";

                $doctor_stmt = $pdo->prepare($doctor_sql);

                $doctor_stmt->execute([
                    ":user_id" => $user_id,
                    ":department_id" => $department_id,
                    ":specialty" => $specialty
                ]);


                // Save both records
                $pdo->commit();


                // Redirect to doctor management
                header("Location: doctors.php");
                exit();

            }

        } catch (PDOException $e) {

            // Undo incomplete database operations
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = "Unable to create doctor account. Please try again.";

        }

    }

}

?>

<?php
$page_title = "Add New Doctor";
$base_path = "../";
$active_nav = "doctors";
require_once "../includes/header.php";
?>

<h1>Add New Doctor</h1>

    <p>Create a new doctor account for the university clinic.</p>

    <a href="doctors.php">Back to Doctor Management</a>

    <hr>


    <!-- Display errors -->
    <?php if (!empty($errors)): ?>

        <div style="color: red;">

            <?php foreach ($errors as $error): ?>

                <p><?php echo htmlspecialchars($error); ?></p>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>


    <!-- Doctor registration form -->
    <form method="POST" action="">
            <?php echo csrf_field(); ?>

        <label>Full Name:</label><br>

        <input type="text" name="full_name" value="<?php echo htmlspecialchars($full_name); ?>" required>

        <br><br>


        <label>Email:</label><br>

        <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>

        <br><br>


        <label>Initial Password:</label><br>

        <input type="password" name="password" minlength="8" required>

        <br><br>


        <label>Department:</label><br>

        <select name="department_id" required>

            <option value="">Select Department</option>

            <?php foreach ($departments as $department): ?>

                <option value="<?php echo $department["department_id"]; ?>" <?php
                   if ($department_id == $department["department_id"]) {
                       echo "selected";
                   }
                   ?>> <?php echo htmlspecialchars(
                       $department["department_name"]
                   ); ?> </option>

            <?php endforeach; ?>

        </select>

        <br><br>


        <label>Specialization:</label><br>

        <input type="text" name="specialty" value="<?php echo htmlspecialchars($specialty); ?>" required>

        <br><br>


        <button type="submit">Create Doctor Account</button>

    </form>

    <br>

    <a href="dashboard.php">Back to Dashboard</a>

<?php require_once "../includes/footer.php"; ?>
