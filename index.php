<?php
$pageTitle = 'Welcome';
$assets = 'assets';
include 'includes/head.php';
?>
<div class="landing">
    <div class="card">
        <div class="brand-logo" style="margin:0 auto 14px;width:56px;height:56px;border-radius:14px;background:linear-gradient(135deg,#f59e0b,#fb923c);display:grid;place-items:center;font-size:28px">📦</div>
        <h1>LoyaltyBox</h1>
        <p class="muted" style="margin:8px 0 22px">Customer Loyalty Rewards System</p>
        <a class="btn btn-primary btn-block" href="customer/login.php">Customer Login</a>
        <a class="btn btn-outline btn-block" href="admin/login.php">Admin Login</a>
    </div>
</div>
<?php include 'includes/foot.php'; ?>
