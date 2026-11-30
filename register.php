<?php

session_start();

require_once "config/db.php";

$errors = [];
$success = "";

$full_name = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Get form data
    $full_name = trim($_POST["full_name"]);
    $email = strtolower(trim($_POST["email"]));
    $password = $_POST["password"];

    // Validate full name
    if (empty($full_name)) {
        $errors[] = "Full name is required.";
    }

    // Validate email
    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    } elseif (!str_ends_with($email, "@deu.ac.kr")) {
        $errors[] = "Please use your university email (@deu.ac.kr).";
    }

    // Validate password
    if (empty($password)) {
        $errors[] = "Password is required.";
    } elseif (strlen($password) < 8) {
        $errors[] = "Password must contain at least 8 characters.";
    }

    // Register student if there are no errors
    if (empty($errors)) {

        try {

            // Check whether email already exists
            $check_sql = "SELECT user_id FROM users WHERE email = :email";

            $check_stmt = $pdo->prepare($check_sql);

            $check_stmt->execute([
                ":email" => $email
            ]);

            if ($check_stmt->rowCount() > 0) {

                $errors[] = "This email is already registered.";

            } else {

                // Hash password
                $password_hash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Insert student into database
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

                // Clear form values
                $full_name = "";
                $email = "";

            }

        } catch (PDOException $e) {

            $errors[] = "Registration failed. Please try again.";

        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Student Registration</title>
</head>

<body>

    <h1>Student Registration</h1>

    <p>Create your university clinic account.</p>

    <?php if (!empty($errors)): ?>

        <div style="color: red;">

            <?php foreach ($errors as $error): ?>

                <p><?php echo htmlspecialchars($error); ?></p>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>


    <?php if (!empty($success)): ?>

        <p style="color: green;">
            <?php echo htmlspecialchars($success); ?>
        </p>

        <a href="login.php">Go to Login</a>

    <?php endif; ?>


    <form method="POST" action="">

        <label>Full Name:</label>
        <br>

        <input type="text" name="full_name" value="<?php echo htmlspecialchars($full_name); ?>" required>

        <br><br>

        <label>University Email:</label>
        <br>

        <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" placeholder="example@deu.ac.kr"
            required>

        <br><br>

        <label>Password:</label>
        <br>

        <input type="password" name="password" required>

        <br><br>

        <button type="submit">Register</button>

    </form>

    <p>
        Already have an account?
        <a href="login.php">Login here</a>
    </p>

</body>

</html>