<?php
require_once '../includes/auth.php';
require_customer();

$history = db_all($conn, 'SELECT type, points, description, transaction_date FROM points_transactions WHERE customer_id = ? ORDER BY transaction_date DESC, transaction_id DESC', 'i', [$_SESSION['customer_id']]);

$pageTitle  = 'Points History';
$activePage = 'points';
include '../includes/customer_header.php';
?>
<div class="page-head"><h1>Points history</h1><p>All points you have earned and spent.</p></div>

<div class="card">
    <div class="toolbar">
        <div class="toolbar-left">
            <input type="text" placeholder="Search description..." data-table-search="historyTable">
            <select data-table-filter="historyTable">
                <option value="all">All transactions</option>
                <option value="earned">Earned</option>
                <option value="redeemed">Redeemed</option>
            </select>
        </div>
    </div>
    <div class="table-wrap">
        <table id="historyTable">
            <thead><tr><th>Date</th><th>Description</th><th>Type</th><th>Points</th></tr></thead>
            <tbody>
            <?php foreach ($history as $h) { ?>
                <tr data-filter="<?php echo e($h['type']); ?>">
                    <td><?php echo show_date($h['transaction_date']); ?></td>
                    <td><?php echo e($h['description']); ?></td>
                    <td><?php echo badge($h['type']); ?></td>
                    <td class="<?php echo ($h['type'] == 'earned') ? 'text-success' : 'text-danger'; ?>">
                        <?php echo ($h['type'] == 'earned') ? '+' : '-'; echo $h['points']; ?>
                    </td>
                </tr>
            <?php } ?>
            <?php if (count($history) == 0) { ?>
                <tr><td colspan="4" class="muted">No transactions yet.</td></tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</div>
<?php include '../includes/customer_footer.php'; ?>
