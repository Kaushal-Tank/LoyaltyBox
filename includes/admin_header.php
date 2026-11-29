<?php
// Admin layout: separate sidebar + top bar. Set $pageTitle and $activePage before including.
// Logged-in admin (from the admin session)
require_admin();
$adminName = $_SESSION['admin_name'];

$menu = [
    'dashboard'    => ['📊', 'Dashboard',    'dashboard.php'],
    'customers'    => ['👥', 'Customers',    'customers.php'],
    'products'     => ['📦', 'Products',     'products.php'],
    'codes'        => ['🔑', 'Product Codes','product-codes.php'],
    'rewards'      => ['🎁', 'Rewards',      'rewards.php'],
    'redemptions'  => ['🧾', 'Redemptions',  'redemptions.php'],
    'transactions' => ['💳', 'Transactions', 'transactions.php'],
    'profile'      => ['👤', 'Admin Profile','profile.php'],
];
$bodyClass = 'admin';
include __DIR__ . '/head.php';
?>
<div class="overlay"></div>
<aside class="sidebar">
    <a class="brand" href="dashboard.php"><span class="brand-logo">📦</span> LoyaltyBox</a>
    <nav class="nav">
        <div class="nav-label">Management</div>
        <?php foreach ($menu as $key => $item) { ?>
            <a href="<?php echo $item[2]; ?>" class="<?php echo ($activePage == $key) ? 'active' : ''; ?>">
                <span><?php echo $item[0]; ?></span> <?php echo $item[1]; ?>
            </a>
        <?php } ?>
        <div class="nav-label">Account</div>
        <a href="logout.php"><span>🚪</span> Logout</a>
    </nav>
    <div class="sidebar-foot">Admin Panel</div>
</aside>
<div class="main">
    <header class="topbar">
        <div class="topbar-left">
            <button class="menu-btn" type="button" aria-label="Open menu">☰</button>
            <h3><?php echo $pageTitle; ?></h3>
        </div>
        <div class="topbar-right">
            <span class="badge badge-info">Admin</span>
            <a class="user-chip" href="profile.php">
                <div class="avatar"><?php echo e(initials($adminName)); ?></div><span><?php echo e($adminName); ?></span>
            </a>
        </div>
    </header>
    <main class="content">
    <?php show_flash(); ?>
