<?php

session_start();

require_once "config/db.php";
require_once "includes/functions.php";

$errors = [];
$success = "";

$full_name = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submitted_token = $_POST["csrf_token"] ?? "";

    if (!verify_csrf_token($submitted_token)) {
        $errors[] = "Your session has expired. Please refresh the page and try again.";
    }

    // Read submitted values safely.
    $full_name_input = $_POST["full_name"] ?? "";
    $email_input = $_POST["email"] ?? "";
    $password_input = $_POST["password"] ?? "";

    $full_name = is_string($full_name_input) ? trim($full_name_input) : "";
    $email = is_string($email_input) ? strtolower(trim($email_input)) : "";
    $password = is_string($password_input) ? $password_input : "";

    // Validate full name.
    if ($full_name === "") {
        $errors[] = "Full name is required.";
    } elseif (strlen($full_name) > 100) {
        $errors[] = "Full name cannot exceed 100 characters.";
    }

    // Validate university email.
    if ($email === "") {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    } elseif (!str_ends_with($email, "@deu.ac.kr")) {
        $errors[] = "Please use your university email (@deu.ac.kr).";
    } elseif (strlen($email) > 150) {
        $errors[] = "Email address is too long.";
    }

    // Validate password.
    if ($password === "") {
        $errors[] = "Password is required.";
    } elseif (strlen($password) < 8) {
        $errors[] = "Password must contain at least 8 characters.";
    }

    if (empty($errors)) {
        try {
            // Check whether the email address is already registered.
            $check_sql = "SELECT user_id FROM users WHERE email = :email LIMIT 1";
            $check_stmt = $pdo->prepare($check_sql);
            $check_stmt->execute([
                ":email" => $email
            ]);

            if ($check_stmt->fetch()) {
                $errors[] = "This email is already registered.";
            } else {
                // Store only a secure password hash in the database.
                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                $sql = "INSERT INTO users
                        (full_name, email, password_hash, role)
                        VALUES
                        (:full_name, :email, :password_hash, 'student')";

                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ":full_name" => $full_name,
                    ":email" => $email,
                    ":password_hash" => $password_hash
                ]);

                $success = "Registration successful! You can now log in.";
                $full_name = "";
                $email = "";
            }

        } catch (PDOException $e) {
            // Keep database details out of the page shown to users.
            error_log("Registration database error: " . $e->getMessage());
            $errors[] = "Registration failed. Please try again later.";
        }
    }
}

$page_title = "Student Registration";
$base_path = "";
$active_nav = "register";

require_once "includes/header.php";

?>

<div class="form-container auth-card">
    <div class="content-card">
        <div class="page-header">
            <div>
                <h1>Create Student Account</h1>
                <p class="page-description">Register with your DEU university email.</p>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo e($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($success !== ""): ?>
            <div class="alert alert-success" role="status">
                <?php echo e($success); ?>
                <p class="mt-1 mb-1">
                    <a href="login.php">Go to Login</a>
                </p>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php">
            <?php echo csrf_field(); ?>

            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    value="<?php echo e($full_name); ?>"
                    maxlength="100"
                    autocomplete="name"
                    required
                >
            </div>

            <div class="form-group">
                <label for="email">University Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?php echo e($email); ?>"
                    placeholder="example@deu.ac.kr"
                    maxlength="150"
                    autocomplete="email"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >
                <small class="text-muted">Password must contain at least 8 characters.</small>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary w-100" type="submit">Create Account</button>
            </div>
        </form>

        <p class="text-center mt-2">
            Already have an account?
            <a href="login.php">Log in here</a>
        </p>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>
