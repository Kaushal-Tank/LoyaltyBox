<?php
require_once '../includes/auth.php';
start_admin_session();

if (isset($_SESSION['admin_id'])) {
    redirect('dashboard.php');
}

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        $admin = db_one($conn, 'SELECT admin_id, name, password_hash FROM admins WHERE email = ?', 's', [$email]);
        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id']   = (int)$admin['admin_id'];
            $_SESSION['admin_name'] = $admin['name'];
            redirect('dashboard.php');
        }
        $error = 'Invalid email or password.';
    }
}

$pageTitle = 'Admin Login';
$bodyClass = 'admin';
include '../includes/head.php';
?>
<div class="auth">
    <div class="auth-side">
        <div class="brand"><span class="brand-logo">📦</span> LoyaltyBox</div>
        <h1>Admin panel</h1>
        <p>Manage customers, products, reward codes, rewards and redemption requests in one place.</p>
        <ul>
            <li>📦 Manage products and codes</li>
            <li>🎁 Control rewards</li>
            <li>🧾 Approve redemptions</li>
        </ul>
    </div>
    <div class="auth-form-wrap">
        <form class="auth-form" action="login.php" method="post">
            <h2>Admin login</h2>
            <p class="muted">Sign in to manage LoyaltyBox</p>
            <?php if ($error != '') { echo '<div class="alert alert-error">' . e($error) . '</div>'; } ?>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="admin@loyaltybox.com" value="<?php echo e($email); ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-icon">
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                    <button type="button" class="toggle-pass" aria-label="Show password">👁</button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Login</button>
            <p class="auth-link"><a href="../customer/login.php">Customer login</a></p>
        </form>
    </div>
</div>
<?php include '../includes/foot.php'; ?>
