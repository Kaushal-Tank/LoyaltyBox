<?php
require_once '../includes/auth.php';
require_admin();

// Statistics
$totalCustomers = db_one($conn, 'SELECT COUNT(*) AS n FROM customers')['n'];
$totalProducts  = db_one($conn, 'SELECT COUNT(*) AS n FROM products')['n'];
$totalCodes     = db_one($conn, 'SELECT COUNT(*) AS n FROM product_codes')['n'];
$claimedCodes   = db_one($conn, "SELECT COUNT(*) AS n FROM product_codes WHERE status = 'claimed'")['n'];
// Points given for claimed codes (refunds are not counted)
$pointsGiven    = db_one($conn, "SELECT COALESCE(SUM(points), 0) AS n FROM points_transactions WHERE type = 'earned' AND code_id IS NOT NULL")['n'];
$pendingCount   = db_one($conn, "SELECT COUNT(*) AS n FROM reward_redemptions WHERE status = 'Pending'")['n'];

$stats = [
    ['👥', $totalCustomers, 'Total customers'],
    ['📦', $totalProducts,  'Total products'],
    ['🔑', $totalCodes,     'Codes generated'],
    ['✅', $claimedCodes,   'Codes claimed'],
    ['⭐', $pointsGiven,    'Points distributed'],
    ['⏳', $pendingCount,   'Pending redemptions'],
];
$claimedPercent = $totalCodes > 0 ? round($claimedCodes / $totalCodes * 100) : 0;

// Codes claimed in each of the last 6 months
$chart = db_all($conn, "SELECT DATE_FORMAT(claimed_at, '%Y-%m') AS ym, DATE_FORMAT(claimed_at, '%b') AS month, COUNT(*) AS total FROM product_codes WHERE status = 'claimed' AND claimed_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY ym, month ORDER BY ym");
$maxValue = 1;
foreach ($chart as $c) {
    if ($c['total'] > $maxValue) { $maxValue = $c['total']; }
}

$activities = db_all($conn, "SELECT c.name, t.type, t.points, t.description FROM points_transactions t JOIN customers c ON c.customer_id = t.customer_id ORDER BY t.transaction_date DESC, t.transaction_id DESC LIMIT 5");
$pending = db_all($conn, "SELECT c.name, r.name AS reward, rr.points_used FROM reward_redemptions rr JOIN customers c ON c.customer_id = rr.customer_id JOIN rewards r ON r.reward_id = rr.reward_id WHERE rr.status = 'Pending' ORDER BY rr.redeemed_at LIMIT 3");

$pageTitle  = 'Admin Dashboard';
$activePage = 'dashboard';
include '../includes/admin_header.php';
?>
<div class="page-head"><h1>Dashboard</h1><p>Overview of the LoyaltyBox programme.</p></div>

<div class="stats-grid">
    <?php foreach ($stats as $s) { ?>
        <div class="card stat-card">
            <div class="stat-icon"><?php echo $s[0]; ?></div>
            <div><div class="stat-num"><?php echo number_format($s[1]); ?></div><div class="stat-label"><?php echo $s[2]; ?></div></div>
        </div>
    <?php } ?>
</div>

<div class="grid-2" style="margin-top:0">
    <div class="card">
        <div class="card-head"><h2>Codes claimed per month</h2></div>
        <div class="card-body">
            <?php if (count($chart) == 0) { ?>
                <p class="muted">No codes have been claimed yet.</p>
            <?php } ?>
            <div class="bar-chart">
                <?php foreach ($chart as $c) { ?>
                    <div class="bar-col">
                        <strong><?php echo $c['total']; ?></strong>
                        <div class="bar" style="height:<?php echo round($c['total'] / $maxValue * 75); ?>%"></div>
                        <?php echo e($c['month']); ?>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-head"><h2>Claimed vs unused</h2></div>
        <div class="card-body">
            <p class="small muted"><?php echo number_format($claimedCodes); ?> of <?php echo number_format($totalCodes); ?> codes claimed (<?php echo $claimedPercent; ?>%)</p>
            <div class="progress" style="margin:10px 0 22px"><span style="width:<?php echo $claimedPercent; ?>%"></span></div>
            <p class="small muted">Pending redemptions</p>
            <div class="stat-num"><?php echo $pendingCount; ?></div>
            <a class="btn btn-outline btn-sm" style="margin-top:12px" href="redemptions.php">Review requests</a>
        </div>
    </div>
</div>

<div class="grid-eq">
    <div class="card">
        <div class="card-head"><h2>Recent activities</h2></div>
        <div class="card-body">
            <ul class="activity">
                <?php foreach ($activities as $a) { ?>
                    <li><span class="dot"></span><?php echo e($a['name']); ?> - <?php echo e($a['description']); ?> (<?php echo ($a['type'] == 'earned') ? '+' : '-'; echo $a['points']; ?> pts)</li>
                <?php } ?>
                <?php if (count($activities) == 0) { ?><li class="muted">No activity yet.</li><?php } ?>
            </ul>
        </div>
    </div>
    <div class="card">
        <div class="card-head"><h2>Pending redemptions</h2><a class="btn btn-outline btn-sm" href="redemptions.php">View all</a></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Customer</th><th>Reward</th><th>Points</th></tr></thead>
                <tbody>
                <?php foreach ($pending as $p) { ?>
                    <tr><td><?php echo e($p['name']); ?></td><td><?php echo e($p['reward']); ?></td><td><?php echo $p['points_used']; ?></td></tr>
                <?php } ?>
                <?php if (count($pending) == 0) { ?><tr><td colspan="3" class="muted">No pending requests.</td></tr><?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include '../includes/admin_footer.php'; ?>
