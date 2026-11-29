<?php
require_once '../includes/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int)($_POST['redemption_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    try {
        mysqli_begin_transaction($conn);

        // Lock the request so it cannot be handled twice
        $req = db_one($conn, 'SELECT redemption_id, customer_id, points_used, status FROM reward_redemptions WHERE redemption_id = ? FOR UPDATE', 'i', [$id]);

        if (!$req) {
            mysqli_rollback($conn);
            set_flash('error', 'Redemption request not found.');
        } elseif ($action === 'approve' && $req['status'] === 'Pending') {
            db_exec($conn, "UPDATE reward_redemptions SET status = 'Approved' WHERE redemption_id = ?", 'i', [$id]);
            mysqli_commit($conn);
            set_flash('success', 'Request #' . $id . ' approved.');
        } elseif ($action === 'complete' && $req['status'] === 'Approved') {
            db_exec($conn, "UPDATE reward_redemptions SET status = 'Completed' WHERE redemption_id = ?", 'i', [$id]);
            mysqli_commit($conn);
            set_flash('success', 'Request #' . $id . ' marked as completed.');
        } elseif ($action === 'reject' && $req['status'] === 'Pending') {
            // Only a Pending request can be rejected, so the refund can happen only once
            db_exec($conn, "UPDATE reward_redemptions SET status = 'Rejected' WHERE redemption_id = ?", 'i', [$id]);
            db_exec($conn, "INSERT INTO points_transactions (customer_id, type, points, description) VALUES (?, 'earned', ?, ?)", 'iis', [$req['customer_id'], $req['points_used'], 'Refund: redemption #' . $id . ' was rejected']);
            db_exec($conn, 'INSERT IGNORE INTO customer_points (customer_id, balance) VALUES (?, 0)', 'i', [$req['customer_id']]);
            db_exec($conn, 'UPDATE customer_points SET balance = balance + ? WHERE customer_id = ?', 'ii', [$req['points_used'], $req['customer_id']]);
            mysqli_commit($conn);
            set_flash('success', 'Request #' . $id . ' rejected and ' . $req['points_used'] . ' points refunded.');
        } else {
            mysqli_rollback($conn);
            set_flash('error', 'This request cannot be changed (current status: ' . $req['status'] . ').');
        }
    } catch (Exception $ex) {
        mysqli_rollback($conn);
        set_flash('error', 'Something went wrong. Please try again.');
    }
    redirect('redemptions.php');
}

$requests = db_all($conn, 'SELECT rr.redemption_id, rr.points_used, rr.status, rr.redeemed_at, c.name AS customer, r.name AS reward FROM reward_redemptions rr JOIN customers c ON c.customer_id = rr.customer_id JOIN rewards r ON r.reward_id = rr.reward_id ORDER BY rr.redemption_id DESC');

$pageTitle  = 'Redemption Management';
$activePage = 'redemptions';
include '../includes/admin_header.php';
?>
<div class="page-head"><h1>Redemptions</h1><p>Review reward requests from customers.</p></div>

<div class="card">
    <div class="toolbar">
        <div class="toolbar-left">
            <input type="text" placeholder="Search customer or reward..." data-table-search="redemptionTable">
            <select data-table-filter="redemptionTable">
                <option value="all">All statuses</option>
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
                <option value="completed">Completed</option>
            </select>
        </div>
    </div>
    <div class="table-wrap">
        <table id="redemptionTable">
            <thead><tr><th>ID</th><th>Customer</th><th>Reward</th><th>Points</th><th>Date</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($requests as $r) { ?>
                <tr data-filter="<?php echo strtolower($r['status']); ?>">
                    <td>#<?php echo $r['redemption_id']; ?></td>
                    <td><strong><?php echo e($r['customer']); ?></strong></td>
                    <td><?php echo e($r['reward']); ?></td>
                    <td><?php echo $r['points_used']; ?></td>
                    <td><?php echo show_date($r['redeemed_at']); ?></td>
                    <td><?php echo badge($r['status']); ?></td>
                    <td>
                        <?php if ($r['status'] == 'Pending') { ?>
                            <form action="redemptions.php" method="post" class="btn-group">
                                <input type="hidden" name="redemption_id" value="<?php echo $r['redemption_id']; ?>">
                                <button type="submit" name="action" value="approve" class="btn btn-success btn-sm">Approve</button>
                                <button type="submit" name="action" value="reject" class="btn btn-light-danger btn-sm" onclick="return confirm('Reject this request? The points will be refunded.');">Reject</button>
                            </form>
                        <?php } elseif ($r['status'] == 'Approved') { ?>
                            <form action="redemptions.php" method="post">
                                <input type="hidden" name="redemption_id" value="<?php echo $r['redemption_id']; ?>">
                                <button type="submit" name="action" value="complete" class="btn btn-outline btn-sm">Mark completed</button>
                            </form>
                        <?php } else { ?>
                            <span class="muted small">No action</span>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
            <?php if (count($requests) == 0) { ?><tr><td colspan="7" class="muted">No redemption requests yet.</td></tr><?php } ?>
            </tbody>
        </table>
    </div>
</div>
<?php include '../includes/admin_footer.php'; ?>
