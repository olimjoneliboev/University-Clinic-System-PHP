<?php

function clean_input($data)
{
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function is_logged_in()
{
    return isset($_SESSION['user_id']);
}

function require_login()
{
    if (!is_logged_in()) {
        header("Location: ../login.php");
        exit();
    }
}

function require_role($role)
{
    require_login();

    if ($_SESSION['role'] !== $role) {
        die("Access denied.");
    }
}

?>