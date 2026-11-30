<?php

session_start();

require_once "config/db.php";

$errors = [];
$email = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = strtolower(trim($_POST["email"]));
    $password = $_POST["password"];

    if (empty($email) || empty($password)) {

        $errors[] = "Please enter your email and password.";

    } else {

        try {

            // Find user by email
            $sql = "SELECT * FROM users WHERE email = :email";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ":email" => $email
            ]);

            $user = $stmt->fetch();

            // Verify account and password
            if ($user && password_verify($password, $user["password_hash"])) {

                if ($user["status"] !== "active") {

                    $errors[] = "Your account is inactive.";

                } else {

                    // Regenerate session ID after login
                    session_regenerate_id(true);

                    // Store user information in session
                    $_SESSION["user_id"] = $user["user_id"];
                    $_SESSION["full_name"] = $user["full_name"];
                    $_SESSION["email"] = $user["email"];
                    $_SESSION["role"] = $user["role"];

                    // Redirect according to role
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

                }

            } else {

                $errors[] = "Invalid email or password.";

            }

        } catch (PDOException $e) {

            $errors[] = "Login failed. Please try again.";

        }

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Login</title>
</head>

<body>

    <h1>University Clinic Login</h1>

    <?php if (!empty($errors)): ?>

        <div style="color: red;">

            <?php foreach ($errors as $error): ?>

                <p><?php echo htmlspecialchars($error); ?></p>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

    <form method="POST" action="">

        <label>Email:</label>
        <br>

        <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>

        <br><br>

        <label>Password:</label>
        <br>

        <input type="password" name="password" required>

        <br><br>

        <button type="submit">Login</button>

    </form>

    <p>
        Don't have an account?
        <a href="register.php">Register here</a>
    </p>

</body>

</html>