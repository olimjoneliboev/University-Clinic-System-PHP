<?php

session_start();

require_once "../includes/functions.php";

require_role("student");

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Student Dashboard</title>
</head>

<body>

    <h1>Welcome to the University Clinic</h1>

    <p>
        Hello,
        <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!
    </p>

    <p>You are successfully logged in as a student.</p>

    <a href="../logout.php">Logout</a>

</body>

</html>