<?php
require_once '../includes/auth.php';
require_customer();
$customerId = $_SESSION['customer_id'];

// Customer pressed "Confirm" on a reward
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rewardId = (int)($_POST['reward_id'] ?? 0);

    try {
        mysqli_begin_transaction($conn);

        $reward = db_one($conn, 'SELECT reward_id, name, points_required, status FROM rewards WHERE reward_id = ? FOR UPDATE', 'i', [$rewardId]);
        db_exec($conn, 'INSERT IGNORE INTO customer_points (customer_id, balance) VALUES (?, 0)', 'i', [$customerId]);
        $account = db_one($conn, 'SELECT balance FROM customer_points WHERE customer_id = ? FOR UPDATE', 'i', [$customerId]);

        if (!$reward || $reward['status'] !== 'active') {
            mysqli_rollback($conn);
            set_flash('error', 'This reward is not available.');
        } elseif ($account['balance'] < $reward['points_required']) {
            mysqli_rollback($conn);
            set_flash('error', 'You do not have enough points for this reward.');
        } else {
            $points = (int)$reward['points_required'];

            // 1. Create the redemption request (starts as Pending)
            db_exec($conn, "INSERT INTO reward_redemptions (customer_id, reward_id, points_used, status) VALUES (?, ?, ?, 'Pending')", 'iii', [$customerId, $rewardId, $points]);
            $redemptionId = mysqli_insert_id($conn);

            // 2. Record the deduction in the transaction history
            $description = 'Redeemed: ' . $reward['name'];
            db_exec($conn, "INSERT INTO points_transactions (customer_id, type, points, description, redemption_id) VALUES (?, 'redeemed', ?, ?, ?)", 'iisi', [$customerId, $points, $description, $redemptionId]);

            // 3. Deduct the points (the balance must still be enough)
            $changed = db_exec($conn, 'UPDATE customer_points SET balance = balance - ? WHERE customer_id = ? AND balance >= ?', 'iii', [$points, $customerId, $points]);
            if ($changed !== 1) {
                mysqli_rollback($conn);
                set_flash('error', 'You do not have enough points for this reward.');
            } else {
                mysqli_commit($conn);
                set_flash('success', 'Redemption request sent! ' . $points . ' points were deducted. Status: Pending.');
            }
        }
    } catch (Exception $ex) {
        mysqli_rollback($conn);
        set_flash('error', 'Something went wrong. Please try again.');
    }
    redirect('rewards.php');
}

$rewards = db_all($conn, "SELECT reward_id, name, description, points_required FROM rewards WHERE status = 'active' ORDER BY points_required");
$icons   = ['🍪', '🥠', '☕', '🎁', '👜', '🏆'];

$pageTitle  = 'Rewards';
$activePage = 'rewards';
include '../includes/customer_header.php';
?>
<div class="page-head" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div><h1>Rewards</h1><p>Redeem your points for these rewards.</p></div>
    <span class="points-chip">Your points: ⭐ <?php echo $customerPoints; ?></span>
</div>

<?php if (count($rewards) == 0) { ?>
    <div class="card"><div class="card-body muted">No rewards are available right now.</div></div>
<?php } ?>

<div class="reward-grid">
    <?php foreach ($rewards as $i => $r) {
        $required = (int)$r['points_required'];
        $enough   = $customerPoints >= $required;
        $percent  = $required > 0 ? min(100, round($customerPoints / $required * 100)) : 100;
    ?>
    <div class="card reward-card">
        <div class="reward-img"><?php echo $icons[$i % count($icons)]; ?></div>
        <div class="reward-body">
            <h3><?php echo e($r['name']); ?></h3>
            <p><?php echo e($r['description']); ?></p>
            <div class="reward-points"><?php echo $required; ?> points</div>
            <div class="progress"><span style="width:<?php echo $percent; ?>%"></span></div>
            <?php if ($enough) { ?>
                <button class="btn btn-primary" data-open-modal="redeemModal" data-reward_id="<?php echo $r['reward_id']; ?>" data-name="<?php echo e($r['name']); ?>" data-points="<?php echo $required; ?>">Redeem</button>
            <?php } else { ?>
                <button class="btn btn-outline" disabled>Need <?php echo $required - $customerPoints; ?> more points</button>
            <?php } ?>
        </div>
    </div>
    <?php } ?>
</div>

<!-- Confirm popup -->
<div class="modal" id="redeemModal">
    <div class="modal-box">
        <div class="modal-head"><h3>Confirm redemption</h3><button class="modal-close" data-close-modal>&times;</button></div>
        <div class="modal-body">
            <form action="rewards.php" method="post">
                <input type="hidden" name="reward_id" value="">
                <p>Redeem <strong data-field="name"></strong> for <strong data-field="points"></strong> points?</p>
                <p class="hint" style="margin:10px 0 18px">The points are deducted now. If the admin rejects your request, they are refunded.</p>
                <div class="modal-foot">
                    <button type="button" class="btn btn-outline" data-close-modal>Cancel</button>
                    <button type="submit" class="btn btn-primary">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include '../includes/customer_footer.php'; ?>
