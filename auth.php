<?php
session_start();

/**
 * Require user login
 */
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}

/**
 * Require exact role
 * Example: require_role('admin');
 */
function require_role($role) {
    require_login();
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== $role) {
        http_response_code(403);
        echo "Forbidden";
        exit();
    }
}

/**
 * Require one of multiple allowed roles
 * Example: require_roles(['admin', 'staff']);
 */
function require_roles($roles = []) {
    require_login();
    if (!in_array($_SESSION['role'] ?? '', $roles)) {
        http_response_code(403);
        echo "Forbidden";
        exit();
    }
}
?>
