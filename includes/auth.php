<?php
// Loaded at the top of every backend page: connection, helpers and sessions.
require_once __DIR__ . '/functions.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); // show database errors as exceptions

require_once __DIR__ . '/db.php';
if (!isset($conn)) {
    die('Database connection is missing. Add it in includes/db.php');
}

// Customers and admins use different session names, so they never share a login.
function start_customer_session()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name('loyaltybox_customer');
        session_start();
    }
}

function start_admin_session()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name('loyaltybox_admin');
        session_start();
    }
}

// Call at the top of every customer page
function require_customer()
{
    start_customer_session();
    if (!isset($_SESSION['customer_id'])) {
        redirect('login.php');
    }
}

// Call at the top of every admin page
function require_admin()
{
    start_admin_session();
    if (!isset($_SESSION['admin_id'])) {
        redirect('login.php');
    }
}
