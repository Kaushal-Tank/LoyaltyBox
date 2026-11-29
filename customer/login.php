<?php
require_once '../includes/auth.php';
start_customer_session();

// Already logged in? Go to the dashboard.
if (isset($_SESSION['customer_id'])) {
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
        $customer = db_one($conn, 'SELECT customer_id, name, password_hash FROM customers WHERE email = ?', 's', [$email]);
        if ($customer && password_verify($password, $customer['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['customer_id']   = (int)$customer['customer_id'];
            $_SESSION['customer_name'] = $customer['name'];
            redirect('dashboard.php');
        }
        $error = 'Invalid email or password.';
    }
}

$pageTitle = 'Customer Login';
include '../includes/head.php';
?>
<div class="auth">
    <div class="auth-side">
        <div class="brand"><span class="brand-logo">📦</span> LoyaltyBox</div>
        <h1>Every box rewards you.</h1>
        <p>Enter the code inside your product box, collect points and redeem them for rewards.</p>
        <ul>
            <li>🎟️ Claim reward codes</li>
            <li>⭐ Collect loyalty points</li>
            <li>🎁 Redeem exciting rewards</li>
        </ul>
    </div>
    <div class="auth-form-wrap">
        <form class="auth-form" action="login.php" method="post">
            <h2>Welcome back</h2>
            <p class="muted">Login to your customer account</p>
            <?php show_flash(); ?>
            <?php if ($error != '') { echo '<div class="alert alert-error">' . e($error) . '</div>'; } ?>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="you@example.com" value="<?php echo e($email); ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-icon">
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                    <button type="button" class="toggle-pass" aria-label="Show password">👁</button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Login</button>
            <p class="auth-link">New here? <a href="register.php">Create an account</a></p>
            <p class="auth-link"><a href="../admin/login.php">Admin login</a></p>
        </form>
    </div>
</div>
<?php include '../includes/foot.php'; ?>
