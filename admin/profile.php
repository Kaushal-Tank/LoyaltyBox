<?php
require_once '../includes/auth.php';
require_admin();
$adminId = $_SESSION['admin_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'profile') {
        $name  = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($name === '' || strlen($name) > 100) {
            set_flash('error', 'Please enter a name (maximum 100 characters).');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            set_flash('error', 'Please enter a valid email address.');
        } elseif (db_one($conn, 'SELECT admin_id FROM admins WHERE email = ? AND admin_id <> ?', 'si', [$email, $adminId])) {
            set_flash('error', 'This email is already used by another admin.');
        } else {
            db_exec($conn, 'UPDATE admins SET name = ?, email = ? WHERE admin_id = ?', 'ssi', [$name, $email, $adminId]);
            $_SESSION['admin_name'] = $name;
            set_flash('success', 'Profile updated.');
        }
    } elseif ($action === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $me = db_one($conn, 'SELECT password_hash FROM admins WHERE admin_id = ?', 'i', [$adminId]);

        if (!password_verify($current, $me['password_hash'])) {
            set_flash('error', 'Current password is incorrect.');
        } elseif (strlen($new) < 6) {
            set_flash('error', 'New password must be at least 6 characters.');
        } elseif ($new !== $confirm) {
            set_flash('error', 'New password and confirm password do not match.');
        } else {
            db_exec($conn, 'UPDATE admins SET password_hash = ? WHERE admin_id = ?', 'si', [password_hash($new, PASSWORD_DEFAULT), $adminId]);
            set_flash('success', 'Password changed successfully.');
        }
    }
    redirect('profile.php');
}

$admin = db_one($conn, 'SELECT name, email, created_at FROM admins WHERE admin_id = ?', 'i', [$adminId]);

$pageTitle  = 'Admin Profile';
$activePage = 'profile';
include '../includes/admin_header.php';
?>
<div class="page-head"><h1>Admin profile</h1><p>View and update your admin account.</p></div>

<div class="grid-2" style="margin-top:0">
    <div>
        <div class="card">
            <div class="card-head">
                <h2>Account details</h2>
                <button type="button" class="btn btn-outline btn-sm" id="editProfileBtn">✏️ Edit profile</button>
            </div>
            <div class="card-body">
                <form id="profileForm" action="profile.php" method="post">
                    <input type="hidden" name="action" value="profile">
                    <fieldset disabled>
                        <div class="form-group"><label for="aName">Name</label><input type="text" id="aName" name="name" value="<?php echo e($admin['name']); ?>" required></div>
                        <div class="form-group"><label for="aEmail">Email</label><input type="email" id="aEmail" name="email" value="<?php echo e($admin['email']); ?>" required></div>
                    </fieldset>
                    <div id="profileActions" class="btn-group hidden">
                        <button type="submit" class="btn btn-primary">Save changes</button>
                        <button type="button" class="btn btn-outline" id="cancelEditBtn">Cancel</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card" style="margin-top:22px">
            <div class="card-head"><h2>Change password</h2></div>
            <div class="card-body">
                <form action="profile.php" method="post">
                    <input type="hidden" name="action" value="password">
                    <div class="form-group"><label for="curPass">Current password</label><input type="password" id="curPass" name="current_password" required></div>
                    <div class="form-row">
                        <div class="form-group"><label for="newPass">New password</label><input type="password" id="newPass" name="new_password" minlength="6" required></div>
                        <div class="form-group"><label for="conPass">Confirm new password</label><input type="password" id="conPass" name="confirm_password" minlength="6" required></div>
                    </div>
                    <button type="submit" class="btn btn-primary">Update password</button>
                </form>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <div class="profile-head"><div class="avatar"><?php echo e(initials($admin['name'])); ?></div><div><h3><?php echo e($admin['name']); ?></h3><span class="muted small">Administrator</span></div></div>
            <ul class="detail-list">
                <li><span class="muted">Role</span><strong>Admin</strong></li>
                <li><span class="muted">Account created</span><strong><?php echo show_date($admin['created_at']); ?></strong></li>
            </ul>
        </div>
    </div>
</div>
<?php include '../includes/admin_footer.php'; ?>
