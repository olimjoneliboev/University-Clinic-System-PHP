<?php

// Input and output helpers

function clean_input($data)
{
    if (!is_string($data)) {
        return "";
    }

    return trim($data);
}

function e($data)
{
    return htmlspecialchars(
        (string) $data,
        ENT_QUOTES | ENT_SUBSTITUTE,
        "UTF-8"
    );
}

// Authentication helpers

function is_logged_in()
{
    return isset($_SESSION["user_id"]);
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

    if (!isset($_SESSION["role"]) || $_SESSION["role"] !== $role) {
        http_response_code(403);
        die("Access denied.");
    }
}

// CSRF protection helpers

function csrf_token()
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf_token"];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' .
        e(csrf_token()) . '">';
}

function verify_csrf_token($token)
{
    if (
        session_status() !== PHP_SESSION_ACTIVE ||
        !isset($_SESSION["csrf_token"]) ||
        !is_string($token)
    ) {
        return false;
    }

    return hash_equals($_SESSION["csrf_token"], $token);
}

// Status badge helper

function status_badge($status)
{
    $status = strtolower(trim((string) $status));

    $status_classes = [
        "pending" => "status-pending",
        "confirmed" => "status-confirmed",
        "completed" => "status-completed",
        "cancelled" => "status-cancelled",
        "rejected" => "status-rejected",
        "active" => "status-active",
        "inactive" => "status-inactive",
        "available" => "status-available",
        "unavailable" => "status-unavailable",
        "in" => "status-in",
        "out" => "status-out",
        "low stock" => "status-low-stock",
        "in stock" => "status-active"
    ];

    $class = $status_classes[$status] ?? "status-unknown";

    $label = ucwords(str_replace("_", " ", $status));

    return '<span class="status-badge ' . e($class) . '">' .
        e($label) .
        '</span>';
}

?>