
<?php
session_start();

// Clear all session data.
$_SESSION = [];

// Destroy the session.
session_destroy();

// Return the student to the login page.
header("Location: login.php");
exit();
?>
