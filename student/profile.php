<?php
session_start();

require_once "../includes/functions.php";
require_once "../config/db.php";

require_role("student");

$errors = [];
$success = "";

$sql = "SELECT user_id, full_name, email, password_hash, created_at
        FROM users
        WHERE user_id = :user_id
        AND role = 'student'";
$stmt = $pdo->prepare($sql);
$stmt->execute([":user_id" => $_SESSION["user_id"]]);
$student = $stmt->fetch();

if (!$student) {
    http_response_code(404);
    exit("Student account not found.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verify_csrf_token($_POST["csrf_token"] ?? null)) {
        $errors[] = "Your session token is invalid. Please refresh the page and try again.";
    } else {
        $full_name = trim($_POST["full_name"] ?? "");
        $current_password = $_POST["current_password"] ?? "";
        $new_password = $_POST["new_password"] ?? "";
        $confirm_password = $_POST["confirm_password"] ?? "";

        if ($full_name === "") {
            $errors[] = "Full name is required.";
        } elseif (strlen($full_name) > 100) {
            $errors[] = "Full name must not exceed 100 characters.";
        }

        if ($current_password !== "" || $new_password !== "" || $confirm_password !== "") {
            if ($current_password === "" || $new_password === "" || $confirm_password === "") {
                $errors[] = "Complete all password fields to change your password.";
            } elseif (!password_verify($current_password, $student["password_hash"])) {
                $errors[] = "Current password is incorrect.";
            } elseif (strlen($new_password) < 8) {
                $errors[] = "New password must contain at least 8 characters.";
            } elseif ($new_password !== $confirm_password) {
                $errors[] = "New password and confirmation do not match.";
            }
        }

        if (empty($errors)) {
            try {
                if ($new_password !== "") {
                    $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $update_sql = "UPDATE users
                                   SET full_name = :full_name, password_hash = :password_hash
                                   WHERE user_id = :user_id AND role = 'student'";
                    $update_stmt = $pdo->prepare($update_sql);
                    $update_stmt->execute([
                        ":full_name" => $full_name,
                        ":password_hash" => $password_hash,
                        ":user_id" => $_SESSION["user_id"]
                    ]);
                } else {
                    $update_sql = "UPDATE users
                                   SET full_name = :full_name
                                   WHERE user_id = :user_id AND role = 'student'";
                    $update_stmt = $pdo->prepare($update_sql);
                    $update_stmt->execute([
                        ":full_name" => $full_name,
                        ":user_id" => $_SESSION["user_id"]
                    ]);
                }

                $_SESSION["full_name"] = $full_name;
                $success = "Your profile has been updated successfully.";

                $stmt->execute([":user_id" => $_SESSION["user_id"]]);
                $student = $stmt->fetch();
            } catch (PDOException $e) {
                $errors[] = "Profile update failed. Please try again.";
            }
        }
    }
}

$page_title = "My Profile";
$base_path = "../";
$active_nav = "profile";
require_once "../includes/header.php";
?>

<div class="page-header">
    <div>
        <h1>My Profile</h1>
        <p class="page-description">View your account information and update your profile details.</p>
    </div>
</div>

<?php if ($success !== ""): ?>
    <div class="alert alert-success"><?php echo e($success); ?></div>
<?php endif; ?>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-error"><?php echo e($error); ?></div>
<?php endforeach; ?>

<div class="content-card">
    <h2>Account Information</h2>
    <div class="table-wrapper">
        <table>
            <tbody>
                <tr><th>Student ID</th><td><?php echo (int) $student["user_id"]; ?></td></tr>
                <tr><th>University Email</th><td><?php echo e($student["email"]); ?></td></tr>
                <tr><th>Account Created</th><td><?php echo e($student["created_at"]); ?></td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="content-card form-container">
    <h2>Update Profile</h2>
    <form method="POST" action="profile.php">
        <?php echo csrf_field(); ?>
        <div class="form-group">
            <label for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name" maxlength="100" value="<?php echo e($student["full_name"]); ?>" required>
        </div>

        <h3>Change Password</h3>
        <p class="text-muted">Leave these fields empty if you do not want to change your password.</p>

        <div class="form-group">
            <label for="current_password">Current Password</label>
            <input type="password" id="current_password" name="current_password" autocomplete="current-password">
        </div>
        <div class="form-group">
            <label for="new_password">New Password</label>
            <input type="password" id="new_password" name="new_password" minlength="8" autocomplete="new-password">
        </div>
        <div class="form-group">
            <label for="confirm_password">Confirm New Password</label>
            <input type="password" id="confirm_password" name="confirm_password" minlength="8" autocomplete="new-password">
        </div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Save Changes</button>
            <a class="btn btn-secondary" href="dashboard.php">Back to Dashboard</a>
        </div>
    </form>
</div>

<?php require_once "../includes/footer.php"; ?>
