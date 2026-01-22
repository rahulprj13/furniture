<?php
// Immediately redirect any debug link to production reset page
$token = isset($_GET['token']) ? $_GET['token'] : '';
header('Location: reset_password.php?token=' . urlencode($token));
exit();
