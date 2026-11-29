<?php
require_once '../includes/auth.php';
require_admin();

$customers = db_all($conn, 'SELECT c.customer_id, c.name, c.email, c.mobile, c.created_at, COALESCE(cp.balance, 0) AS balance FROM customers c LEFT JOIN customer_points cp ON cp.customer_id = c.customer_id ORDER BY c.customer_id DESC');

$pageTitle  = 'Customer Management';
$activePage = 'customers';
include '../includes/admin_header.php';
?>
<div class="page-head"><h1>Customers</h1><p>View and search registered customers.</p></div>

<div class="card">
    <div class="toolbar">
        <div class="toolbar-left">
            <input type="text" placeholder="Search name, email or mobile..." data-table-search="customerTable">
            <select data-table-filter="customerTable">
                <option value="all">All customers</option>
                <option value="points">With points</option>
                <option value="nopoints">No points</option>
            </select>
        </div>
    </div>
    <div class="table-wrap">
        <table id="customerTable">
            <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Mobile</th><th>Points</th><th>Joined</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($customers as $c) { ?>
                <tr data-filter="<?php echo ($c['balance'] > 0) ? 'points' : 'nopoints'; ?>">
                    <td>#<?php echo $c['customer_id']; ?></td>
                    <td><strong><?php echo e($c['name']); ?></strong></td>
                    <td><?php echo e($c['email']); ?></td>
                    <td><?php echo e($c['mobile']); ?></td>
                    <td><?php echo $c['balance']; ?></td>
                    <td><?php echo show_date($c['created_at']); ?></td>
                    <td><a class="btn btn-outline btn-sm" href="customer-view.php?id=<?php echo $c['customer_id']; ?>">View</a></td>
                </tr>
            <?php } ?>
            <?php if (count($customers) == 0) { ?><tr><td colspan="7" class="muted">No customers registered yet.</td></tr><?php } ?>
            </tbody>
        </table>
    </div>
</div>
<?php include '../includes/admin_footer.php'; ?>
