<?php
// Small helper: shows a coloured status badge
function badge($text)
{
    $colors = [
        'pending'   => 'warning',
        'approved'  => 'info',
        'rejected'  => 'danger',
        'completed' => 'success',
        'earned'    => 'success',
        'redeemed'  => 'danger',
        'active'    => 'success',
        'inactive'  => 'muted',
        'unused'    => 'info',
        'claimed'   => 'success',
    ];
    $key = strtolower($text);
    $class = isset($colors[$key]) ? $colors[$key] : 'muted';
    return '<span class="badge badge-' . $class . '">' . htmlspecialchars($text) . '</span>';
}

// ---------- Database helpers (all queries use prepared statements) ----------

// Prepares and runs a query. $types is like 'si' (s = string, i = integer), $params is the matching list.
function db_query($conn, $sql, $types = '', $params = [])
{
    $stmt = mysqli_prepare($conn, $sql);
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    return $stmt;
}

// SELECT: returns all rows as an array
function db_all($conn, $sql, $types = '', $params = [])
{
    $stmt = db_query($conn, $sql, $types, $params);
    $result = mysqli_stmt_get_result($stmt);
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

// SELECT: returns the first row, or null if there is none
function db_one($conn, $sql, $types = '', $params = [])
{
    $rows = db_all($conn, $sql, $types, $params);
    return count($rows) > 0 ? $rows[0] : null;
}

// INSERT / UPDATE / DELETE: returns the number of affected rows
function db_exec($conn, $sql, $types = '', $params = [])
{
    $stmt = db_query($conn, $sql, $types, $params);
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $affected;
}

// ---------- Small helpers ----------

// Escape text before showing it on a page
function e($text)
{
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

function show_date($dateTime)
{
    return date('d M Y', strtotime($dateTime));
}

function initials($name)
{
    $parts = explode(' ', trim($name));
    $letters = strtoupper(substr($parts[0], 0, 1));
    if (count($parts) > 1) {
        $letters .= strtoupper(substr(end($parts), 0, 1));
    }
    return $letters;
}

// One-time message shown after a redirect (type: success or error)
function set_flash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function show_flash()
{
    if (isset($_SESSION['flash'])) {
        echo '<div class="alert alert-' . e($_SESSION['flash']['type']) . '">' . e($_SESSION['flash']['message']) . '</div>';
        unset($_SESSION['flash']);
    }
}
