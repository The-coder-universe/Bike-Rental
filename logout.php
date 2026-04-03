<?php
// ============================================
// logout.php - Logout Handler
// ============================================
session_start();
session_destroy(); // Destroy all session data
header("Location: login.php");
exit();
?>
