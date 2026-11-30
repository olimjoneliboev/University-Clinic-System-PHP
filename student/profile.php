<?php

session_start();

require_once "../includes/functions.php";
require_once "../config/db.php";

require_role("student");

$errors = [];
$success = "";

// Get current student information
$sql = "SELECT user_id, full_name, email, password_hash, created_at
        FROM users
        WHERE user_id = :user_id
        AND role = 'student'";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ":user_id" => $_SESSION["user_id"]
]);

$student = $stmt->fetch();

if (!$student) {
    die("Student account not found.");
}


// Handle profile update
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $full_name = trim($_POST["full_name"]);
    $current_password = $_POST["current_password"];
    $new_password = $_POST["new_password"];
    $confirm_password = $_POST["confirm_password"];

    // Validate full name
    if (empty($full_name)) {
        $errors[] = "Full name is required.";
    }

    // Check whether the student wants to change password
    if (!empty($current_password) || !empty($new_password) || !empty($confirm_password)) {

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {

            $errors[] = "Complete all password fields to change your password.";

        } elseif (!password_verify($current_password, $student["password_hash"])) {

            $errors[] = "Current password is incorrect.";

        } elseif (strlen($new_password) < 8) {

            $errors[] = "New password must contain at least 8 characters.";

        } elseif ($new_password !== $confirm_password) {

            $errors[] = "New password and confirmation do not match.";

        }
    }


    // Update profile if validation succeeds
    if (empty($errors)) {

        try {

            if (!empty($new_password)) {

                $password_hash = password_hash($new_password, PASSWORD_DEFAULT);

                $update_sql = "UPDATE users
                               SET full_name = :full_name,
                                   password_hash = :password_hash
                               WHERE user_id = :user_id
                               AND role = 'student'";

                $update_stmt = $pdo->prepare($update_sql);

                $update_stmt->execute([
                    ":full_name" => $full_name,
                    ":password_hash" => $password_hash,
                    ":user_id" => $_SESSION["user_id"]
                ]);

            } else {

                $update_sql = "UPDATE users
                               SET full_name = :full_name
                               WHERE user_id = :user_id
                               AND role = 'student'";

                $update_stmt = $pdo->prepare($update_sql);

                $update_stmt->execute([
                    ":full_name" => $full_name,
                    ":user_id" => $_SESSION["user_id"]
                ]);

            }

            // Update session name
            $_SESSION["full_name"] = $full_name;

            $success = "Your profile has been updated successfully.";

            // Refresh student information
            $stmt->execute([
                ":user_id" => $_SESSION["user_id"]
            ]);

            $student = $stmt->fetch();

        } catch (PDOException $e) {

            $errors[] = "Profile update failed. Please try again.";

        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>My Profile</title>
</head>

<body>

    <h1>My Profile</h1>

    <p>View and manage your student account information.</p>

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


    <h2>Account Information</h2>

    <p>
        Student ID:
        <?php echo htmlspecialchars($student["user_id"]); ?>
    </p>

    <p>
        University Email:
        <?php echo htmlspecialchars($student["email"]); ?>
    </p>

    <p>
        Account Created:
        <?php echo htmlspecialchars($student["created_at"]); ?>
    </p>


    <hr>

    <h2>Update Profile</h2>

    <form method="POST" action="profile.php">

        <label>Full Name</label>
        <br>

        <input type="text" name="full_name" value="<?php echo htmlspecialchars($student["full_name"]); ?>"
        required
        >

        <br><br>

        <h3>Change Password</h3>

        <p>Leave these fields empty if you do not want to change your password.</p>

        <label>Current Password</label>
        <br>

        <input type="password" name="current_password">

        <br><br>

        <label>New Password</label>
        <br>

        <input type="password" name="new_password">

        <br><br>

        <label>Confirm New Password</label>
        <br>

        <input type="password" name="confirm_password">

        <br><br>

        <button type="submit">Save Changes</button>

    </form>

    <hr>

    <a href="dashboard.php">Back to Dashboard</a>

</body>

</html>