<?php
// =====================================================================
// DATABASE CONNECTION (the only place where connection details are kept)
// Every page loads this file through includes/auth.php, so the variable
// $conn is available everywhere. Do not connect to MySQL anywhere else.
// =====================================================================

// ---- Settings ----
// On XAMPP you do not need to change anything unless your setup is different.
// The value after "?:" is the default. It is used when no environment
// variable (see .env.example) has been set, which is the normal case on XAMPP.
$db_host = getenv('DB_HOST') ?: 'localhost';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') ?: '';           // XAMPP default is an empty password
$db_name = getenv('DB_NAME') ?: 'loyaltybox'; // must match the database name in phpMyAdmin
// ------------------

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
