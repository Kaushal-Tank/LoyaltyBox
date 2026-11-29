<?php
require_once '../includes/auth.php';
require_customer();
$customerId = $_SESSION['customer_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'profile') {
        $name   = trim($_POST['name'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $mobile = trim($_POST['mobile'] ?? '');

        if ($name === '' || strlen($name) > 100) {
            set_flash('error', 'Please enter your name (maximum 100 characters).');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            set_flash('error', 'Please enter a valid email address.');
        } elseif (!preg_match('/^[0-9]{10}$/', $mobile)) {
            set_flash('error', 'Mobile number must be exactly 10 digits.');
        } elseif (db_one($conn, 'SELECT customer_id FROM customers WHERE email = ? AND customer_id <> ?', 'si', [$email, $customerId])) {
            set_flash('error', 'This email is already used by another account.');
        } else {
            db_exec($conn, 'UPDATE customers SET name = ?, email = ?, mobile = ? WHERE customer_id = ?', 'sssi', [$name, $email, $mobile, $customerId]);
            $_SESSION['customer_name'] = $name;
            set_flash('success', 'Profile updated.');
        }
    } elseif ($action === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $me = db_one($conn, 'SELECT password_hash FROM customers WHERE customer_id = ?', 'i', [$customerId]);

        if (!password_verify($current, $me['password_hash'])) {
            set_flash('error', 'Current password is incorrect.');
        } elseif (strlen($new) < 6) {
            set_flash('error', 'New password must be at least 6 characters.');
        } elseif ($new !== $confirm) {
            set_flash('error', 'New password and confirm password do not match.');
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            db_exec($conn, 'UPDATE customers SET password_hash = ? WHERE customer_id = ?', 'si', [$hash, $customerId]);
            set_flash('success', 'Password changed successfully.');
        }
    }
    redirect('profile.php');
}

$customer     = db_one($conn, 'SELECT name, email, mobile, created_at FROM customers WHERE customer_id = ?', 'i', [$customerId]);
$codesClaimed = db_one($conn, 'SELECT COUNT(*) AS total FROM product_codes WHERE claimed_by = ?', 'i', [$customerId])['total'];
$redeemed     = db_one($conn, "SELECT COUNT(*) AS total FROM reward_redemptions WHERE customer_id = ? AND status <> 'Rejected'", 'i', [$customerId])['total'];

$pageTitle  = 'My Profile';
$activePage = 'profile';
include '../includes/customer_header.php';
?>
<div class="page-head"><h1>My profile</h1><p>View and update your personal details.</p></div>

<div class="grid-2" style="margin-top:0">
    <div>
        <div class="card">
            <div class="card-head">
                <h2>Personal information</h2>
                <button type="button" class="btn btn-outline btn-sm" id="editProfileBtn">✏️ Edit profile</button>
            </div>
            <div class="card-body">
                <form id="profileForm" action="profile.php" method="post">
                    <input type="hidden" name="action" value="profile">
                    <fieldset disabled>
                        <div class="form-group"><label for="pName">Full name</label><input type="text" id="pName" name="name" value="<?php echo e($customer['name']); ?>" required></div>
                        <div class="form-row">
                            <div class="form-group"><label for="pEmail">Email</label><input type="email" id="pEmail" name="email" value="<?php echo e($customer['email']); ?>" required></div>
                            <div class="form-group"><label for="pMobile">Mobile</label><input type="tel" id="pMobile" name="mobile" value="<?php echo e($customer['mobile']); ?>" pattern="[0-9]{10}" title="Enter a 10 digit mobile number" required></div>
                        </div>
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
            <div class="profile-head"><div class="avatar"><?php echo e(initials($customer['name'])); ?></div><div><h3><?php echo e($customer['name']); ?></h3><span class="muted small">Customer</span></div></div>
            <ul class="detail-list">
                <li><span class="muted">Member since</span><strong><?php echo show_date($customer['created_at']); ?></strong></li>
                <li><span class="muted">Current points</span><strong><?php echo $customerPoints; ?></strong></li>
                <li><span class="muted">Codes claimed</span><strong><?php echo $codesClaimed; ?></strong></li>
                <li><span class="muted">Rewards redeemed</span><strong><?php echo $redeemed; ?></strong></li>
            </ul>
        </div>
    </div>
</div>
<?php include '../includes/customer_footer.php'; ?>
