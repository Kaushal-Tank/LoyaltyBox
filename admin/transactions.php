<?php
require_once '../includes/auth.php';
require_admin();

$transactions = db_all($conn, 'SELECT t.transaction_id, t.type, t.points, t.description, t.transaction_date, c.name AS customer FROM points_transactions t JOIN customers c ON c.customer_id = t.customer_id ORDER BY t.transaction_date DESC, t.transaction_id DESC LIMIT 500');

$pageTitle  = 'Transactions';
$activePage = 'transactions';
include '../includes/admin_header.php';
?>
<div class="page-head"><h1>Transactions</h1><p>All points earned and spent by customers.</p></div>

<div class="card">
    <div class="toolbar">
        <div class="toolbar-left">
            <input type="text" placeholder="Search customer or description..." data-table-search="txTable">
            <select data-table-filter="txTable">
                <option value="all">All types</option>
                <option value="earned">Earned</option>
                <option value="redeemed">Redeemed</option>
            </select>
        </div>
        <span class="muted small">Showing the latest 500</span>
    </div>
    <div class="table-wrap">
        <table id="txTable">
            <thead><tr><th>ID</th><th>Date</th><th>Customer</th><th>Description</th><th>Type</th><th>Points</th></tr></thead>
            <tbody>
            <?php foreach ($transactions as $t) { ?>
                <tr data-filter="<?php echo e($t['type']); ?>">
                    <td>#<?php echo $t['transaction_id']; ?></td>
                    <td><?php echo show_date($t['transaction_date']); ?></td>
                    <td><strong><?php echo e($t['customer']); ?></strong></td>
                    <td><?php echo e($t['description']); ?></td>
                    <td><?php echo badge($t['type']); ?></td>
                    <td class="<?php echo ($t['type'] == 'earned') ? 'text-success' : 'text-danger'; ?>">
                        <?php echo ($t['type'] == 'earned') ? '+' : '-'; echo $t['points']; ?>
                    </td>
                </tr>
            <?php } ?>
            <?php if (count($transactions) == 0) { ?><tr><td colspan="6" class="muted">No transactions yet.</td></tr><?php } ?>
            </tbody>
        </table>
    </div>
</div>
<?php include '../includes/admin_footer.php'; ?>
