<?php
require_once '../includes/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id          = (int)($_POST['reward_id'] ?? 0);
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $points      = $_POST['points'] ?? '';
        $status      = $_POST['status'] ?? '';

        if ($name === '' || strlen($name) > 150) {
            set_flash('error', 'Please enter a reward name (maximum 150 characters).');
        } elseif (!ctype_digit((string)$points) || $points < 1) {
            set_flash('error', 'Points required must be a whole number, 1 or more.');
        } elseif ($status !== 'active' && $status !== 'inactive') {
            set_flash('error', 'Invalid status.');
        } elseif ($id > 0) {
            db_exec($conn, 'UPDATE rewards SET name = ?, description = ?, points_required = ?, status = ? WHERE reward_id = ?', 'ssisi', [$name, $description, $points, $status, $id]);
            set_flash('success', 'Reward updated.');
        } else {
            db_exec($conn, 'INSERT INTO rewards (name, description, points_required, status) VALUES (?, ?, ?, ?)', 'ssis', [$name, $description, $points, $status]);
            set_flash('success', 'Reward added.');
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['reward_id'] ?? 0);
        // A reward that was already redeemed is only deactivated, so history is kept
        $used = db_one($conn, 'SELECT COUNT(*) AS n FROM reward_redemptions WHERE reward_id = ?', 'i', [$id])['n'];
        if ($used > 0) {
            db_exec($conn, "UPDATE rewards SET status = 'inactive' WHERE reward_id = ?", 'i', [$id]);
            set_flash('success', 'This reward has redemption history, so it was deactivated instead of deleted.');
        } else {
            db_exec($conn, 'DELETE FROM rewards WHERE reward_id = ?', 'i', [$id]);
            set_flash('success', 'Reward deleted.');
        }
    }
    redirect('rewards.php');
}

$rewards = db_all($conn, 'SELECT reward_id, name, description, points_required, status FROM rewards ORDER BY reward_id DESC');

$pageTitle  = 'Reward Management';
$activePage = 'rewards';
include '../includes/admin_header.php';
?>
<div class="page-head" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div><h1>Rewards</h1><p>Add and manage rewards customers can redeem.</p></div>
    <button class="btn btn-primary" data-open-modal="rewardModal" data-title="Add reward">+ Add reward</button>
</div>

<div class="card">
    <div class="toolbar">
        <div class="toolbar-left">
            <input type="text" placeholder="Search rewards..." data-table-search="rewardTable">
            <select data-table-filter="rewardTable">
                <option value="all">All statuses</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
        </div>
    </div>
    <div class="table-wrap">
        <table id="rewardTable">
            <thead><tr><th>ID</th><th>Reward</th><th>Description</th><th>Points required</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rewards as $r) { ?>
                <tr data-filter="<?php echo e($r['status']); ?>">
                    <td>#<?php echo $r['reward_id']; ?></td>
                    <td><strong><?php echo e($r['name']); ?></strong></td>
                    <td><?php echo e($r['description']); ?></td>
                    <td><?php echo $r['points_required']; ?></td>
                    <td><?php echo badge($r['status']); ?></td>
                    <td>
                        <div class="btn-group">
                            <button class="btn btn-outline btn-sm" data-open-modal="rewardModal" data-title="Edit reward"
                                data-reward_id="<?php echo $r['reward_id']; ?>" data-name="<?php echo e($r['name']); ?>" data-description="<?php echo e($r['description']); ?>" data-points="<?php echo $r['points_required']; ?>" data-status="<?php echo e($r['status']); ?>">Edit</button>
                            <form action="rewards.php" method="post" onsubmit="return confirm('Delete this reward? (If it was already redeemed it will be deactivated instead.)');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="reward_id" value="<?php echo $r['reward_id']; ?>">
                                <button type="submit" class="btn btn-light-danger btn-sm">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php } ?>
            <?php if (count($rewards) == 0) { ?><tr><td colspan="6" class="muted">No rewards yet. Add your first reward.</td></tr><?php } ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal" id="rewardModal">
    <div class="modal-box">
        <div class="modal-head"><h3 class="modal-title">Add reward</h3><button class="modal-close" data-close-modal>&times;</button></div>
        <div class="modal-body">
            <form action="rewards.php" method="post">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="reward_id" value="">
                <div class="form-group"><label>Reward name</label><input type="text" name="name" maxlength="150" required></div>
                <div class="form-group"><label>Description</label><textarea name="description"></textarea></div>
                <div class="form-row">
                    <div class="form-group"><label>Points required</label><input type="number" name="points" min="1" required></div>
                    <div class="form-group"><label>Status</label>
                        <select name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select>
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-outline" data-close-modal>Cancel</button>
                    <button type="submit" class="btn btn-primary">Save reward</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include '../includes/admin_footer.php'; ?>
