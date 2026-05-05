<?php
/**
 * WMSU ARL Hub: Logout Handler
 * Handles session destruction and redirects to login page
 */
require_once '../config/paths.php';
session_start();
require_once '../config/db.php';

// Log the logout action if user is logged in
if (isset($_SESSION['user_id'])) {
    logAudit($pdo, $_SESSION['user_id'], 'Logout', 'User logged out.');
}

session_destroy();
header("Location: " . BASE_URL . "auth/login.php?msg=logged_out");
exit();
?>
