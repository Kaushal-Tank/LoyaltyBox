<?php
require_once '../includes/auth.php';
require_customer();
$customerId = $_SESSION['customer_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = strtoupper(trim($_POST['reward_code'] ?? ''));

    if ($code === '') {
        set_flash('error', 'Please enter your reward code.');
    } elseif (!preg_match('/^[A-Z0-9-]{5,50}$/', $code)) {
        set_flash('error', 'Invalid code format. Example: LB-AAAA-1111');
    } else {
        // All steps below succeed together or none of them are saved
        try {
            mysqli_begin_transaction($conn);

            // Lock the code row so two people cannot claim it at the same time
            $row = db_one($conn, 'SELECT pc.code_id, pc.status, p.name, p.points FROM product_codes pc JOIN products p ON p.product_id = pc.product_id WHERE pc.reward_code = ? FOR UPDATE', 's', [$code]);

            if (!$row) {
                mysqli_rollback($conn);
                set_flash('error', 'Invalid code. Please check and try again.');
            } elseif ($row['status'] !== 'unused') {
                mysqli_rollback($conn);
                set_flash('error', 'This code has already been claimed.');
            } else {
                // 1. Mark the code as claimed (only if it is still unused)
                $changed = db_exec($conn, "UPDATE product_codes SET status = 'claimed', claimed_by = ?, claimed_at = NOW() WHERE code_id = ? AND status = 'unused'", 'ii', [$customerId, $row['code_id']]);
                if ($changed !== 1) {
                    mysqli_rollback($conn);
                    set_flash('error', 'This code has already been claimed.');
                } else {
                    // 2. Record the transaction
                    $description = 'Claimed code ' . $code . ' (' . $row['name'] . ')';
                    db_exec($conn, "INSERT INTO points_transactions (customer_id, type, points, description, code_id) VALUES (?, 'earned', ?, ?, ?)", 'iisi', [$customerId, $row['points'], $description, $row['code_id']]);
                    // 3. Add the points to the balance
                    db_exec($conn, 'INSERT IGNORE INTO customer_points (customer_id, balance) VALUES (?, 0)', 'i', [$customerId]);
                    db_exec($conn, 'UPDATE customer_points SET balance = balance + ? WHERE customer_id = ?', 'ii', [$row['points'], $customerId]);

                    mysqli_commit($conn);
                    set_flash('success', 'Success! ' . $row['points'] . ' points have been added to your account.');
                }
            }
        } catch (Exception $ex) {
            mysqli_rollback($conn);
            set_flash('error', 'Something went wrong. Please try again.');
        }
    }
    redirect('claim-code.php');
}

// Last 5 codes claimed by this customer
$claimed = db_all($conn, 'SELECT pc.reward_code, pc.claimed_at, p.name, p.points FROM product_codes pc JOIN products p ON p.product_id = pc.product_id WHERE pc.claimed_by = ? ORDER BY pc.claimed_at DESC LIMIT 5', 'i', [$customerId]);

$pageTitle  = 'Claim Reward Code';
$activePage = 'claim';
include '../includes/customer_header.php';
?>
<div class="page-head">
    <h1>Claim reward code</h1>
    <p>Enter the unique code printed inside your product box.</p>
</div>

<div class="grid-eq" style="margin-top:0">
    <div class="card">
        <div class="card-head"><h2>Enter code</h2></div>
        <div class="card-body">
            <form action="claim-code.php" method="post">
                <div class="form-group">
                    <label for="rewardCode">Reward code</label>
                    <input type="text" id="rewardCode" name="reward_code" placeholder="LB-XXXX-XXXX" style="text-transform:uppercase" required>
                    <p class="hint">Example format: LB-AAAA-1111</p>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Claim points</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>Recently claimed codes</h2></div>
        <div class="card-body">
            <?php if (count($claimed) == 0) { ?>
                <p class="muted">You have not claimed any codes yet.</p>
            <?php } ?>
            <ul class="activity">
                <?php foreach ($claimed as $c) { ?>
                    <li><span class="dot"></span><span><strong class="mono"><?php echo e($c['reward_code']); ?></strong><br>
                    <span class="muted small"><?php echo e($c['name']); ?> · +<?php echo $c['points']; ?> pts · <?php echo show_date($c['claimed_at']); ?></span></span></li>
                <?php } ?>
            </ul>
        </div>
    </div>
</div>
<?php include '../includes/customer_footer.php'; ?>
