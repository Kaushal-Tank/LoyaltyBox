<?php
require_once '../includes/auth.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$customer = db_one($conn, 'SELECT c.customer_id, c.name, c.email, c.mobile, c.created_at, COALESCE(cp.balance, 0) AS balance FROM customers c LEFT JOIN customer_points cp ON cp.customer_id = c.customer_id WHERE c.customer_id = ?', 'i', [$id]);
if (!$customer) {
    set_flash('error', 'Customer not found.');
    redirect('customers.php');
}

$codesClaimed = db_one($conn, 'SELECT COUNT(*) AS n FROM product_codes WHERE claimed_by = ?', 'i', [$id])['n'];
$transactions = db_all($conn, 'SELECT type, points, description, transaction_date FROM points_transactions WHERE customer_id = ? ORDER BY transaction_date DESC, transaction_id DESC LIMIT 20', 'i', [$id]);
$redemptions  = db_all($conn, 'SELECT r.name, rr.points_used, rr.status, rr.redeemed_at FROM reward_redemptions rr JOIN rewards r ON r.reward_id = rr.reward_id WHERE rr.customer_id = ? ORDER BY rr.redeemed_at DESC', 'i', [$id]);

$pageTitle  = 'Customer Details';
$activePage = 'customers';
include '../includes/admin_header.php';
?>
<div class="page-head"><h1><?php echo e($customer['name']); ?></h1><p><a href="customers.php">&larr; Back to customers</a></p></div>

<div class="grid-2" style="margin-top:0">
    <div class="card">
        <div class="card-head"><h2>Points activity</h2></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>Description</th><th>Points</th></tr></thead>
                <tbody>
                <?php foreach ($transactions as $t) { ?>
                    <tr>
                        <td><?php echo show_date($t['transaction_date']); ?></td>
                        <td><?php echo e($t['description']); ?></td>
                        <td class="<?php echo ($t['type'] == 'earned') ? 'text-success' : 'text-danger'; ?>"><?php echo ($t['type'] == 'earned') ? '+' : '-'; echo $t['points']; ?></td>
                    </tr>
                <?php } ?>
                <?php if (count($transactions) == 0) { ?><tr><td colspan="3" class="muted">No activity yet.</td></tr><?php } ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-head"><h2>Details</h2></div>
        <div class="card-body">
            <ul class="detail-list">
                <li><span class="muted">Email</span><strong><?php echo e($customer['email']); ?></strong></li>
                <li><span class="muted">Mobile</span><strong><?php echo e($customer['mobile']); ?></strong></li>
                <li><span class="muted">Current points</span><strong><?php echo $customer['balance']; ?></strong></li>
                <li><span class="muted">Codes claimed</span><strong><?php echo $codesClaimed; ?></strong></li>
                <li><span class="muted">Joined</span><strong><?php echo show_date($customer['created_at']); ?></strong></li>
            </ul>
        </div>
    </div>
</div>

<div class="card" style="margin-top:22px">
    <div class="card-head"><h2>Redemptions</h2></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Reward</th><th>Points used</th><th>Date</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($redemptions as $r) { ?>
                <tr><td><?php echo e($r['name']); ?></td><td><?php echo $r['points_used']; ?></td><td><?php echo show_date($r['redeemed_at']); ?></td><td><?php echo badge($r['status']); ?></td></tr>
            <?php } ?>
            <?php if (count($redemptions) == 0) { ?><tr><td colspan="4" class="muted">No redemptions yet.</td></tr><?php } ?>
            </tbody>
        </table>
    </div>
</div>
<?php include '../includes/admin_footer.php'; ?>
