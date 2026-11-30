<?php

session_start();

require_once "config/db.php";
require_once "includes/functions.php";

$errors = [];
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submitted_token = $_POST["csrf_token"] ?? "";

    if (!verify_csrf_token($submitted_token)) {
        $errors[] = "Your session has expired. Please refresh the page and try again.";
    }

    $email_input = $_POST["email"] ?? "";
    $password_input = $_POST["password"] ?? "";

    $email = is_string($email_input) ? strtolower(trim($email_input)) : "";
    $password = is_string($password_input) ? $password_input : "";

    if (empty($email) || empty($password)) {
        $errors[] = "Please enter your email and password.";
    }

    if (empty($errors)) {
        try {
            // Find the account associated with this email address.
            $sql = "SELECT user_id, full_name, email, password_hash, role, status
                    FROM users
                    WHERE email = :email";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ":email" => $email
            ]);

            $user = $stmt->fetch();

            if ($user && password_verify($password, $user["password_hash"])) {

                if ($user["status"] !== "active") {
                    $errors[] = "Your account is inactive.";
                } else {
                    // Regenerate the session ID after successful authentication.
                    session_regenerate_id(true);

                    // Replace the CSRF token after login.
                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                    $_SESSION["user_id"] = $user["user_id"];
                    $_SESSION["full_name"] = $user["full_name"];
                    $_SESSION["email"] = $user["email"];
                    $_SESSION["role"] = $user["role"];

                    if ($user["role"] === "student") {
                        header("Location: student/dashboard.php");
                        exit();
                    } elseif ($user["role"] === "admin") {
                        header("Location: admin/dashboard.php");
                        exit();
                    } elseif ($user["role"] === "doctor") {
                        header("Location: doctor/dashboard.php");
                        exit();
                    }

                    // Do not keep a session for an unexpected account role.
                    $_SESSION = [];
                    session_destroy();
                    $errors[] = "This account has an unsupported role.";
                }

            } else {
                $errors[] = "Invalid email or password.";
            }

        } catch (PDOException $e) {
            // Keep database details out of the page shown to users.
            error_log("Login database error: " . $e->getMessage());
            $errors[] = "Login failed. Please try again later.";
        }
    }
}

$page_title = "Login";
$base_path = "";
$active_nav = "login";

require_once "includes/header.php";

?>

<div class="form-container auth-card">
    <div class="content-card">
        <div class="page-header">
            <div>
                <h1>Welcome Back</h1>
                <p class="page-description">Log in to your university clinic account.</p>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo e($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <?php echo csrf_field(); ?>

            <div class="form-group">
                <label for="email">University Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?php echo e($email); ?>"
                    autocomplete="username"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <div class="form-actions">
                <button class="btn btn-primary w-100" type="submit">Log In</button>
            </div>
        </form>

        <p class="text-center mt-2">
            Don't have a student account?
            <a href="register.php">Register here</a>
        </p>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>
