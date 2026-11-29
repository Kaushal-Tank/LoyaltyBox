<?php
// =====================================================================
// DATABASE CONNECTION (the only place where connection details are kept)
// Every page loads this file through includes/auth.php, so the variable
// $conn is available everywhere. Do not connect to MySQL anywhere else.
// =====================================================================

// ---- Settings: change these if your setup is different ----
$db_host = 'localhost';   // XAMPP default
$db_user = 'root';        // XAMPP default
$db_pass = '';            // XAMPP default is an empty password
$db_name = 'loyaltybox';  // must match the database name in phpMyAdmin
// -----------------------------------------------------------

try {
    $conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
    if (!$conn) {
        throw new Exception(mysqli_connect_error());
    }
    mysqli_set_charset($conn, 'utf8mb4');
} catch (Exception $error) {
    die('Database connection failed: ' . $error->getMessage()
        . '<br>Check that MySQL is running in XAMPP and that the settings in includes/db.php are correct.');
}