<?php
/**
 * Logout Handler
 * Destroys user session and redirects to login
 */

// Use centralized logout helper
require_once __DIR__ . '/../functions/auth.php';

$result = logoutUser();

// Redirect to login page (relative)
header('Location: login.php');
exit();
?>
