<?php
// Customer layout: sidebar + top bar. Set $pageTitle and $activePage before including.
// Logged-in customer: name and current points come from the database
require_customer();
$me = db_one($conn, 'SELECT c.name, COALESCE(cp.balance, 0) AS balance FROM customers c LEFT JOIN customer_points cp ON cp.customer_id = c.customer_id WHERE c.customer_id = ?', 'i', [$_SESSION['customer_id']]);
if (!$me) {
    session_destroy();
    redirect('login.php');
}
$customerName   = $me['name'];
$customerPoints = (int)$me['balance'];

$menu = [
    'dashboard'   => ['🏠', 'Dashboard',          'dashboard.php'],
    'claim'       => ['🎟️', 'Claim Code',         'claim-code.php'],
    'rewards'     => ['🎁', 'Rewards',            'rewards.php'],
    'points'      => ['📈', 'Points History',     'points-history.php'],
    'redemptions' => ['🧾', 'Redemption History', 'redemption-history.php'],
    'profile'     => ['👤', 'My Profile',         'profile.php'],
];
$bodyClass = 'customer';
include __DIR__ . '/head.php';
?>
<div class="overlay"></div>
<aside class="sidebar">
    <a class="brand" href="dashboard.php"><span class="brand-logo">📦</span> LoyaltyBox</a>
    <nav class="nav">
        <div class="nav-label">Menu</div>
        <?php foreach ($menu as $key => $item) { ?>
            <a href="<?php echo $item[2]; ?>" class="<?php echo ($activePage == $key) ? 'active' : ''; ?>">
                <span><?php echo $item[0]; ?></span> <?php echo $item[1]; ?>
            </a>
        <?php } ?>
        <div class="nav-label">Account</div>
        <a href="logout.php"><span>🚪</span> Logout</a>
    </nav>
    <div class="sidebar-foot">Customer Portal</div>
</aside>
<div class="main">
    <header class="topbar">
        <div class="topbar-left">
            <button class="menu-btn" type="button" aria-label="Open menu">☰</button>
            <h3><?php echo $pageTitle; ?></h3>
        </div>
        <div class="topbar-right">
            <span class="points-chip">⭐ <?php echo $customerPoints; ?> pts</span>
            <a class="user-chip" href="profile.php">
                <div class="avatar"><?php echo e(initials($customerName)); ?></div><span><?php echo e($customerName); ?></span>
            </a>
        </div>
    </header>
    <main class="content">
    <?php show_flash(); ?>
