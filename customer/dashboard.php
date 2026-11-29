<?php
require_once '../includes/auth.php';
require_customer();
$customerId = $_SESSION['customer_id'];

// Totals for this customer
$codesClaimed = db_one($conn, 'SELECT COUNT(*) AS total FROM product_codes WHERE claimed_by = ?', 'i', [$customerId])['total'];
// Rejected requests are not counted as redeemed (their points were refunded)
$rewardsRedeemed = db_one($conn, "SELECT COUNT(*) AS total FROM reward_redemptions WHERE customer_id = ? AND status <> 'Rejected'", 'i', [$customerId])['total'];

// Last 5 transactions
$recent = db_all($conn, 'SELECT type, points, description, transaction_date FROM points_transactions WHERE customer_id = ? ORDER BY transaction_date DESC, transaction_id DESC LIMIT 5', 'i', [$customerId]);

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';
include '../includes/customer_header.php';
?>
<div class="hero">
    <div>
        <h1>Welcome back, <?php echo e($customerName); ?>! 👋</h1>
        <p>Keep scanning your boxes and earn more rewards.</p>
    </div>
    <div class="hero-points"><strong><?php echo $customerPoints; ?></strong>reward points</div>
</div>

<div class="stats-grid">
    <div class="card stat-card"><div class="stat-icon">⭐</div><div><div class="stat-num"><?php echo $customerPoints; ?></div><div class="stat-label">Current points</div></div></div>
    <div class="card stat-card"><div class="stat-icon">🎟️</div><div><div class="stat-num"><?php echo $codesClaimed; ?></div><div class="stat-label">Codes claimed</div></div></div>
    <div class="card stat-card"><div class="stat-icon">🎁</div><div><div class="stat-num"><?php echo $rewardsRedeemed; ?></div><div class="stat-label">Rewards redeemed</div></div></div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-head"><h2>Recent transactions</h2><a class="btn btn-outline btn-sm" href="points-history.php">View all</a></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>Description</th><th>Points</th></tr></thead>
                <tbody>
                <?php foreach ($recent as $row) { ?>
                    <tr>
                        <td><?php echo show_date($row['transaction_date']); ?></td>
                        <td><?php echo e($row['description']); ?></td>
                        <td class="<?php echo ($row['type'] == 'earned') ? 'text-success' : 'text-danger'; ?>">
                            <?php echo ($row['type'] == 'earned') ? '+' : '-'; echo $row['points']; ?>
                        </td>
                    </tr>
                <?php } ?>
                <?php if (count($recent) == 0) { ?>
                    <tr><td colspan="3" class="muted">No transactions yet. Claim your first code!</td></tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-head"><h2>Quick actions</h2></div>
        <div class="card-body quick">
            <a href="claim-code.php"><span>🎟️</span>Claim code</a>
            <a href="rewards.php"><span>🎁</span>Rewards</a>
            <a href="points-history.php"><span>📈</span>Points</a>
            <a href="profile.php"><span>👤</span>Profile</a>
        </div>
    </div>
</div>
<?php include '../includes/customer_footer.php'; ?>
