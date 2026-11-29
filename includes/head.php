<?php
// Opens the HTML page. Set $pageTitle and $bodyClass before including.
require_once __DIR__ . '/functions.php';
if (!isset($pageTitle))  { $pageTitle = 'LoyaltyBox'; }
if (!isset($bodyClass))  { $bodyClass = ''; }
if (!isset($assets))     { $assets = '../assets'; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> | LoyaltyBox</title>
    <link rel="stylesheet" href="<?php echo $assets; ?>/css/style.css">
</head>
<body class="<?php echo $bodyClass; ?>">
