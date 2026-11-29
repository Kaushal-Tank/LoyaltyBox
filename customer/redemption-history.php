<?php
require_once '../includes/auth.php';
require_customer();

$redemptions = db_all($conn, 'SELECT rr.points_used, rr.status, rr.redeemed_at, r.name FROM reward_redemptions rr JOIN rewards r ON r.reward_id = rr.reward_id WHERE rr.customer_id = ? ORDER BY rr.redeemed_at DESC, rr.redemption_id DESC', 'i', [$_SESSION['customer_id']]);

$pageTitle  = 'Redemption History';
$activePage = 'redemptions';
include '../includes/customer_header.php';
?>
<div class="page-head"><h1>Redemption history</h1><p>Track the rewards you have requested.</p></div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Reward</th><th>Points used</th><th>Date</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($redemptions as $r) { ?>
                <tr>
                    <td><strong><?php echo e($r['name']); ?></strong></td>
                    <td><?php echo $r['points_used']; ?></td>
                    <td><?php echo show_date($r['redeemed_at']); ?></td>
                    <td><?php echo badge($r['status']); ?></td>
                </tr>
            <?php } ?>
            <?php if (count($redemptions) == 0) { ?>
                <tr><td colspan="4" class="muted">You have not redeemed any rewards yet.</td></tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</div>
<?php include '../includes/customer_footer.php'; ?>
