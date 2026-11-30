<?php

// Clean user input
function clean_input($data)
{
    return htmlspecialchars(
        trim($data),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Check whether a user is logged in
function is_logged_in()
{
    return isset($_SESSION['user_id']);
}

// Protect pages that require login
function require_login()
{
    if (!is_logged_in()) {
        header("Location: ../login.php");
        exit();
    }
}

// Check the user's role
function require_role($role)
{
    require_login();

    if ($_SESSION['role'] !== $role) {
        die("Access denied.");
    }
}

?>