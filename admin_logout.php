<?php
// ============================================
// admin/admin_logout.php - Admin Logout
// ============================================
session_start();
session_destroy();
header("Location: admin_login.php");
exit();
?>
