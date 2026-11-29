<?php
require_once '../includes/auth.php';
start_customer_session();

if (isset($_SESSION['customer_id'])) {
    redirect('dashboard.php');
}

$error  = '';
$name   = '';
$email  = '';
$mobile = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $mobile   = trim($_POST['mobile'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validate input
    if ($name === '' || strlen($name) > 100) {
        $error = 'Please enter your name (maximum 100 characters).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $error = 'Please enter a valid email address.';
    } elseif (!preg_match('/^[0-9]{10}$/', $mobile)) {
        $error = 'Mobile number must be exactly 10 digits.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif (db_one($conn, 'SELECT customer_id FROM customers WHERE email = ?', 's', [$email])) {
        $error = 'This email is already registered. Please login.';
    } else {
        // Save the customer and their points row together
        try {
            mysqli_begin_transaction($conn);
            $hash = password_hash($password, PASSWORD_DEFAULT);
            db_exec($conn, 'INSERT INTO customers (name, email, mobile, password_hash) VALUES (?, ?, ?, ?)', 'ssss', [$name, $email, $mobile, $hash]);
            $newId = mysqli_insert_id($conn);
            db_exec($conn, 'INSERT INTO customer_points (customer_id, balance) VALUES (?, 0)', 'i', [$newId]);
            mysqli_commit($conn);
            set_flash('success', 'Registration successful. Please login.');
            redirect('login.php');
        } catch (Exception $ex) {
            mysqli_rollback($conn);
            $error = 'Registration failed. Please try again.';
        }
    }
}

$pageTitle = 'Register';
include '../includes/head.php';
?>
<div class="auth">
    <div class="auth-side">
        <div class="brand"><span class="brand-logo">📦</span> LoyaltyBox</div>
        <h1>Join and start earning.</h1>
        <p>Create your free account and turn every product box into reward points.</p>
        <ul>
            <li>✅ Free to register</li>
            <li>✅ Track your points anytime</li>
            <li>✅ Redeem rewards easily</li>
        </ul>
    </div>
    <div class="auth-form-wrap">
        <form class="auth-form" action="register.php" method="post">
            <h2>Create account</h2>
            <p class="muted">Fill in your details to register</p>
            <?php if ($error != '') { echo '<div class="alert alert-error">' . e($error) . '</div>'; } ?>
            <div class="form-group">
                <label for="name">Full name</label>
                <input type="text" id="name" name="name" placeholder="Your full name" value="<?php echo e($name); ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="you@example.com" value="<?php echo e($email); ?>" required>
            </div>
            <div class="form-group">
                <label for="mobile">Mobile number</label>
                <input type="tel" id="mobile" name="mobile" placeholder="9876543210" value="<?php echo e($mobile); ?>" pattern="[0-9]{10}" title="Enter a 10 digit mobile number" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-icon">
                    <input type="password" id="password" name="password" placeholder="Minimum 6 characters" minlength="6" required>
                    <button type="button" class="toggle-pass" aria-label="Show password">👁</button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Register</button>
            <p class="auth-link">Already have an account? <a href="login.php">Login</a></p>
        </form>
    </div>
</div>
<?php include '../includes/foot.php'; ?>
