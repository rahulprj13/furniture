<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Destroy all session data
session_destroy();

// Clear all session variables
$_SESSION = array();

// Redirect to index page
header("Location: index.php");
exit();
?>
