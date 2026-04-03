<?php
// ============================================
// db.php - Database Connection File
// ============================================
// Place this file in your project root.
// All other PHP files will include this file
// to connect to the MySQL database.

define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Default XAMPP username
define('DB_PASS', '');           // Default XAMPP password (empty)
define('DB_NAME', 'bike_rental');

// Create connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if (!$conn) {
    die("<div style='font-family:sans-serif;padding:20px;color:red;'>
        <h3>Database Connection Failed!</h3>
        <p>Error: " . mysqli_connect_error() . "</p>
        <p>Please make sure XAMPP MySQL is running and the database <b>bike_rental</b> exists.</p>
        </div>");
}

// Set character set for proper Indian character support
mysqli_set_charset($conn, "utf8");
?>
