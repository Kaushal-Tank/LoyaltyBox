<?php
// =====================================================================
// LoyaltyBox automated tests (plain PHP, no framework, no Composer)
//
// Run from the project folder:   php tests/run_tests.php
// XAMPP on Windows:              C:\xampp\php\php.exe tests\run_tests.php
//
// What it does:
//   1. Creates a throw-away database called "loyaltybox_test" (your real
//      "loyaltybox" database is NEVER touched).
//   2. Starts PHP's built-in web server on 127.0.0.1:8099 using a temporary
//      COPY of the project, pointed at the test database.
//   3. Acts like a browser (curl + cookies): registers, logs in, claims codes,
//      redeems rewards, uses the admin pages - and checks the page AND the DB.
//   4. Deletes the test database, the temp copy and stops the server.
//
// Needs: php-cli with the mysqli and curl extensions (both are on in XAMPP)
// and MySQL running. Settings come from DB_HOST / DB_USER / DB_PASS
// (defaults = XAMPP defaults).
// =====================================================================

if (PHP_SAPI !== 'cli') {
    die('Run this file from the command line: php tests/run_tests.php');
}
if (!extension_loaded('curl') || !extension_loaded('mysqli')) {
    die("The curl and mysqli PHP extensions are required.\n");
}

mysqli_report(MYSQLI_REPORT_OFF);

$projectRoot = dirname(__DIR__);
$dbHost  = getenv('DB_HOST') ?: 'localhost';
$dbUser  = getenv('DB_USER') ?: 'root';
$dbPass  = getenv('DB_PASS') ?: '';
$testDb  = 'loyaltybox_test';          // fixed on purpose: never the real database
$port    = 8099;
$baseUrl = 'http://127.0.0.1:' . $port;
$schema  = getenv('SCHEMA_FILE') ?: __DIR__ . '/test_schema.sql';
$tmpDir  = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'loyaltybox_test_' . getmypid();
$server  = null;

// ---------------------------------------------------------------------
// Tiny test framework
// ---------------------------------------------------------------------
$passed = 0;
$failed = 0;

function check($id, $description, $condition, $detail = '')
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] $id  $description\n";
    } else {
        $failed++;
        echo "  [FAIL] $id  $description\n";
        if ($detail !== '') {
            echo "         -> " . substr(preg_replace('/\s+/', ' ', $detail), 0, 300) . "\n";
        }
    }
}

function section($title)
{
    echo "\n== $title ==\n";
}

function has($body, $text)
{
    return strpos($body, $text) !== false;
}

// ---------------------------------------------------------------------
// Setup helpers
// ---------------------------------------------------------------------
function copy_project($from, $to)
{
    mkdir($to, 0777, true);
    foreach (scandir($from) as $item) {
        if ($item === '.' || $item === '..' || $item === 'tests' || $item === '.git') {
            continue;
        }
        if (is_dir("$from/$item")) {
            copy_project("$from/$item", "$to/$item");
        } else {
            copy("$from/$item", "$to/$item");
        }
    }
}

function remove_dir($dir)
{
    if (!is_dir($dir)) {
        return;
    }
    foreach (scandir($dir) as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        is_dir("$dir/$item") ? remove_dir("$dir/$item") : @unlink("$dir/$item");
    }
    @rmdir($dir);
}

function cleanup()
{
    global $server, $dbHost, $dbUser, $dbPass, $testDb, $tmpDir;
    if (is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
        $server = null;
    }
    $c = @mysqli_connect($dbHost, $dbUser, $dbPass);
    if ($c) {
        mysqli_query($c, "DROP DATABASE IF EXISTS `$testDb`");
        mysqli_close($c);
    }
    remove_dir($tmpDir);
}
register_shutdown_function('cleanup');

// ---------------------------------------------------------------------
// HTTP client: one instance = one browser with its own cookies
// ---------------------------------------------------------------------
class Browser
{
    public $jar;
    public $lastStatus = 0;

    public function __construct()
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'lbjar');
    }

    public function request($method, $path, $data = [])
    {
        global $baseUrl;
        $ch = curl_init($baseUrl . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEJAR      => $this->jar,
            CURLOPT_COOKIEFILE     => $this->jar,
            CURLOPT_TIMEOUT        => 20,
        ]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        }
        $raw        = curl_exec($ch);
        $status     = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);

        $headers  = substr($raw, 0, $headerSize);
        $location = '';
        if (preg_match('/^Location:\s*(\S+)/mi', $headers, $m)) {
            $location = $m[1];
        }
        $this->lastStatus = $status;
        return ['status' => $status, 'location' => $location, 'body' => (string)substr($raw, $headerSize)];
    }

    public function get($path)
    {
        return $this->request('GET', $path);
    }

    // POST, then follow the redirect (if any) so flash messages become visible.
    // Returns ['first' => first response, 'body' => final page body]
    public function post($path, $data = [])
    {
        $first = $this->request('POST', $path, $data);
        $body  = $first['body'];
        if ($first['status'] >= 300 && $first['status'] < 400 && $first['location'] !== '') {
            $next = $this->get(dirname($path) . '/' . $first['location']);
            $body = $next['body'];
        }
        return ['first' => $first, 'body' => $body];
    }
}

// ---------------------------------------------------------------------
// 1. Prepare the test database
// ---------------------------------------------------------------------
echo "LoyaltyBox test run\n";
$admin = @mysqli_connect($dbHost, $dbUser, $dbPass);
if (!$admin) {
    die("Cannot connect to MySQL ($dbHost / $dbUser): " . mysqli_connect_error() . "\nIs MySQL running in XAMPP?\n");
}
mysqli_query($admin, "DROP DATABASE IF EXISTS `$testDb`");
mysqli_query($admin, "CREATE DATABASE `$testDb` CHARACTER SET utf8mb4");
mysqli_select_db($admin, $testDb);

$sql = file_get_contents($schema);
if ($sql === false) {
    die("Schema file not found: $schema\n");
}
// Safety: remove any CREATE/DROP DATABASE or USE line so a real loyaltybox.sql
// can never redirect the tests into the real database.
$sql = preg_replace('/^\s*(CREATE\s+DATABASE|DROP\s+DATABASE|USE)\b[^;]*;/im', '', $sql);
if (!mysqli_multi_query($admin, $sql)) {
    die('Schema error: ' . mysqli_error($admin) . "\n");
}
do {
    if ($r = mysqli_store_result($admin)) {
        mysqli_free_result($r);
    }
} while (mysqli_more_results($admin) && mysqli_next_result($admin));
if (mysqli_errno($admin)) {
    die('Schema error: ' . mysqli_error($admin) . "\n");
}

// Seed data: one admin, one product with codes, three rewards
$adminHash = password_hash('Admin@123', PASSWORD_DEFAULT);
mysqli_query($admin, "INSERT INTO admins (name, email, password_hash) VALUES ('Test Admin', 'admin@test.com', '$adminHash')");
mysqli_query($admin, "INSERT INTO products (name, description, price, points) VALUES ('Seed Product', 'for tests', 99.50, 50)");
$seedProduct = mysqli_insert_id($admin);
foreach (['LB-TEST-0001', 'LB-TEST-0002', 'LB-TEST-0003'] as $c) {
    mysqli_query($admin, "INSERT INTO product_codes (product_id, reward_code) VALUES ($seedProduct, '$c')");
}
mysqli_query($admin, "INSERT INTO rewards (name, description, points_required, status) VALUES ('Cheap Reward', 'x', 30, 'active')");
$cheapReward = mysqli_insert_id($admin);
mysqli_query($admin, "INSERT INTO rewards (name, description, points_required, status) VALUES ('Big Reward', 'x', 500, 'active')");
$bigReward = mysqli_insert_id($admin);
mysqli_query($admin, "INSERT INTO rewards (name, description, points_required, status) VALUES ('Hidden Reward', 'x', 10, 'inactive')");
$hiddenReward = mysqli_insert_id($admin);

function one($sql)
{
    global $admin;
    $r = mysqli_query($admin, $sql);
    if (!$r) {
        return null;
    }
    $row = mysqli_fetch_row($r);
    return $row ? $row[0] : null;
}

// ---------------------------------------------------------------------
// 2. Temporary copy of the project + built-in web server
// ---------------------------------------------------------------------
copy_project($projectRoot, $tmpDir);
// Some layout files may be missing from the project. Add empty stand-ins in the
// TEMP copy only, so pages can render. Real files are used when they exist.
$stubs = [
    'head.php'            => "<!DOCTYPE html><html><head><meta charset=\"utf-8\"></head><body>\n",
    'foot.php'            => "</body></html>\n",
    'customer_footer.php' => "</div></body></html>\n",
    'admin_footer.php'    => "</div></body></html>\n",
];
$stubbed = [];
foreach ($stubs as $file => $content) {
    if (!file_exists("$tmpDir/includes/$file")) {
        file_put_contents("$tmpDir/includes/$file", $content);
        $stubbed[] = $file;
    }
}
if ($stubbed) {
    echo 'Note: missing layout files replaced by empty stand-ins for this run: ' . implode(', ', $stubbed) . "\n";
}

$env = array_merge(getenv(), [
    'DB_HOST' => $dbHost, 'DB_USER' => $dbUser, 'DB_PASS' => $dbPass, 'DB_NAME' => $testDb,
]);
$log = $tmpDir . DIRECTORY_SEPARATOR . 'server.log';
$server = proc_open(
    [PHP_BINARY, '-S', "127.0.0.1:$port", '-t', $tmpDir],
    [0 => ['pipe', 'r'], 1 => ['file', $log, 'w'], 2 => ['file', $log, 'a']],
    $pipes,
    $tmpDir,
    $env
);
$up = false;
for ($i = 0; $i < 50 && !$up; $i++) {
    $sock = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2);
    if ($sock) {
        fclose($sock);
        $up = true;
    } else {
        usleep(100000);
    }
}
if (!$up) {
    die("Could not start the test web server on port $port (is the port already in use?)\n");
}

// =====================================================================
// TESTS
// =====================================================================

// ---------- A. Database connection (includes/db.php) ----------
section('A. Database connection');
$probe = $tmpDir . DIRECTORY_SEPARATOR . 'probe.php';
$dbFile = $tmpDir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'db.php';

// The probe runs as a separate PHP process, so give it the TEST database settings
putenv('DB_HOST=' . $dbHost);
putenv('DB_USER=' . $dbUser);
putenv('DB_PASS=' . $dbPass);
putenv('DB_NAME=' . $testDb);
file_put_contents($probe, "<?php require " . var_export($dbFile, true) . "; echo 'CHARSET=' . mysqli_character_set_name(\$conn) . ';DB=' . \$db_name;");
$out = shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($probe) . ' 2>&1');
check('A1', 'db.php connects with valid settings', has((string)$out, 'DB=' . $testDb), $out);
check('A2', 'connection uses utf8mb4', has((string)$out, 'CHARSET=utf8mb4'), $out);

putenv('DB_NAME=this_database_does_not_exist');
$out = shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($probe) . ' 2>&1');
check('A3', 'wrong database name shows a friendly error (no crash trace)', has((string)$out, 'Database connection failed') && !has((string)$out, 'Stack trace'), $out);

putenv('DB_PASS=definitely-wrong-password');
putenv('DB_USER=no_such_user');
putenv('DB_NAME=' . $testDb);
$out = shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($probe) . ' 2>&1');
check('A4', 'wrong username/password shows a friendly error', has((string)$out, 'Database connection failed'), $out);
putenv('DB_USER=' . $dbUser);
putenv('DB_PASS=' . $dbPass);

// ---------- B. Access control ----------
section('B. Access control');
$anon = new Browser();
$r = $anon->get('/customer/dashboard.php');
check('B1', 'customer dashboard redirects to login when logged out', $r['status'] === 302 && has($r['location'], 'login.php'), $r['status'] . ' ' . $r['location']);
$r = $anon->get('/admin/dashboard.php');
check('B2', 'admin dashboard redirects to login when logged out', $r['status'] === 302 && has($r['location'], 'login.php'), $r['status'] . ' ' . $r['location']);
$r = $anon->get('/customer/login.php');
check('B3', 'customer login page loads (HTTP 200)', $r['status'] === 200, (string)$r['status']);

// ---------- C. Customer registration ----------
section('C. Customer registration');
$cust = new Browser();
$good = ['name' => 'Asha Patel', 'email' => 'asha@test.com', 'mobile' => '9876543210', 'password' => 'secret1'];

$r = $cust->post('/customer/register.php', array_merge($good, ['email' => 'not-an-email']));
check('C1', 'invalid email is rejected', has($r['body'], 'valid email'), $r['body']);
$r = $cust->post('/customer/register.php', array_merge($good, ['mobile' => '12345']));
check('C2', 'mobile with fewer than 10 digits is rejected', has($r['body'], 'exactly 10 digits'), $r['body']);
$r = $cust->post('/customer/register.php', array_merge($good, ['password' => '123']));
check('C3', 'password shorter than 6 characters is rejected', has($r['body'], 'at least 6 characters'), $r['body']);
check('C4', 'nothing was saved by the invalid attempts', (int)one('SELECT COUNT(*) FROM customers') === 0);

$r = $cust->post('/customer/register.php', $good);
check('C5', 'valid registration redirects to login', $r['first']['status'] === 302 && has($r['first']['location'], 'login.php'), $r['first']['status'] . ' ' . $r['first']['location']);
$cid = (int)one("SELECT customer_id FROM customers WHERE email = 'asha@test.com'");
check('C6', 'customer row was created', $cid > 0);
check('C7', 'points account created with balance 0', one("SELECT balance FROM customer_points WHERE customer_id = $cid") === '0');
$hash = (string)one("SELECT password_hash FROM customers WHERE customer_id = $cid");
check('C8', 'password is stored hashed, not as plain text', $hash !== 'secret1' && password_verify('secret1', $hash));

$r = $cust->post('/customer/register.php', $good);
check('C9', 'duplicate email is rejected', has($r['body'], 'already registered') && (int)one('SELECT COUNT(*) FROM customers') === 1, $r['body']);

// ---------- D. Customer login ----------
section('D. Customer login');
$r = $cust->post('/customer/login.php', ['email' => 'asha@test.com', 'password' => 'wrong-password']);
check('D1', 'wrong password is rejected', has($r['body'], 'Invalid email or password'), $r['body']);
$r = $cust->post('/customer/login.php', ['email' => "' OR '1'='1", 'password' => "' OR '1'='1"]);
check('D2', 'SQL injection attempt on login does not log in', has($r['body'], 'Invalid email or password') && $r['first']['status'] === 200, $r['first']['status'] . ' ' . $r['body']);
$r = $cust->post('/customer/login.php', ['email' => 'asha@test.com', 'password' => 'secret1']);
check('D3', 'correct login redirects to dashboard', $r['first']['status'] === 302 && has($r['first']['location'], 'dashboard.php'), $r['first']['status'] . ' ' . $r['first']['location']);
$r = $cust->get('/customer/dashboard.php');
check('D4', 'dashboard opens after login and shows the customer name', $r['status'] === 200 && has($r['body'], 'Asha Patel'), $r['status'] . ' ' . substr($r['body'], 0, 200));

// ---------- E. Claiming product codes ----------
section('E. Claiming product codes');
$r = $cust->post('/customer/claim-code.php', ['reward_code' => 'ab']);
check('E1', 'badly formatted code is rejected', has($r['body'], 'Invalid code format'), $r['body']);
$r = $cust->post('/customer/claim-code.php', ['reward_code' => 'LB-NOPE-0000']);
check('E2', 'unknown code is rejected', has($r['body'], 'Invalid code'), $r['body']);
check('E3', 'no points were added by failed claims', one("SELECT balance FROM customer_points WHERE customer_id = $cid") === '0');

$r = $cust->post('/customer/claim-code.php', ['reward_code' => 'LB-TEST-0001']);
check('E4', 'valid code is accepted', has($r['body'], 'points have been added'), $r['body']);
check('E5', 'balance increased by the product points (50)', one("SELECT balance FROM customer_points WHERE customer_id = $cid") === '50');
check('E6', 'code is marked claimed by this customer', one("SELECT CONCAT(status, '/', claimed_by) FROM product_codes WHERE reward_code = 'LB-TEST-0001'") === "claimed/$cid");
check('E7', 'an "earned" transaction was recorded', one("SELECT COUNT(*) FROM points_transactions WHERE customer_id = $cid AND type = 'earned' AND points = 50 AND code_id IS NOT NULL") === '1');

$r = $cust->post('/customer/claim-code.php', ['reward_code' => 'LB-TEST-0001']);
check('E8', 'same code cannot be claimed twice', has($r['body'], 'already been claimed') && one("SELECT balance FROM customer_points WHERE customer_id = $cid") === '50', $r['body']);

$cust2 = new Browser();
$cust2->post('/customer/register.php', ['name' => 'Ravi Shah', 'email' => 'ravi@test.com', 'mobile' => '9123456780', 'password' => 'secret2']);
$cust2->post('/customer/login.php', ['email' => 'ravi@test.com', 'password' => 'secret2']);
$cid2 = (int)one("SELECT customer_id FROM customers WHERE email = 'ravi@test.com'");
$r = $cust2->post('/customer/claim-code.php', ['reward_code' => 'LB-TEST-0001']);
check('E9', 'a different customer cannot claim an already-claimed code', has($r['body'], 'already been claimed') && one("SELECT balance FROM customer_points WHERE customer_id = $cid2") === '0', $r['body']);

$r = $cust->post('/customer/claim-code.php', ['reward_code' => 'lb-test-0002']);
check('E10', 'code entered in lower case is accepted', has($r['body'], 'points have been added') && one("SELECT balance FROM customer_points WHERE customer_id = $cid") === '100', $r['body']);

// ---------- F. Redeeming rewards ----------
section('F. Redeeming rewards');
$r = $cust->post('/customer/rewards.php', ['reward_id' => $bigReward]);
check('F1', 'reward costing more than the balance is refused', has($r['body'], 'not have enough points'), $r['body']);
$r = $cust->post('/customer/rewards.php', ['reward_id' => $hiddenReward]);
check('F2', 'inactive reward cannot be redeemed', has($r['body'], 'not available'), $r['body']);
check('F3', 'refused redemptions created nothing and kept the balance', (int)one('SELECT COUNT(*) FROM reward_redemptions') === 0 && one("SELECT balance FROM customer_points WHERE customer_id = $cid") === '100');

$r = $cust->post('/customer/rewards.php', ['reward_id' => $cheapReward]);
check('F4', 'redeeming an affordable reward succeeds', has($r['body'], 'Redemption request sent'), $r['body']);
check('F5', 'points were deducted (100 - 30 = 70)', one("SELECT balance FROM customer_points WHERE customer_id = $cid") === '70');
$redemption1 = (int)one("SELECT redemption_id FROM reward_redemptions WHERE customer_id = $cid ORDER BY redemption_id DESC LIMIT 1");
check('F6', 'redemption saved as Pending with 30 points used', one("SELECT CONCAT(status, '/', points_used) FROM reward_redemptions WHERE redemption_id = $redemption1") === 'Pending/30');
check('F7', 'a "redeemed" transaction was recorded', one("SELECT COUNT(*) FROM points_transactions WHERE customer_id = $cid AND type = 'redeemed' AND points = 30 AND redemption_id = $redemption1") === '1');

// ---------- G. Customer profile & security of output ----------
section('G. Customer profile');
$r = $cust->post('/customer/profile.php', ['action' => 'profile', 'name' => 'Asha Patel', 'email' => 'asha@test.com', 'mobile' => '123']);
check('G1', 'invalid mobile on profile is rejected', has($r['body'], 'exactly 10 digits'), $r['body']);
$r = $cust->post('/customer/profile.php', ['action' => 'profile', 'name' => 'Asha Patel', 'email' => 'ravi@test.com', 'mobile' => '9876543210']);
check('G2', 'email already used by another customer is rejected', has($r['body'], 'already used'), $r['body']);

$xss = '<script>alert(1)</script>';
$r = $cust->post('/customer/profile.php', ['action' => 'profile', 'name' => $xss, 'email' => 'asha@test.com', 'mobile' => '9876543210']);
check('G3', 'profile update with valid data succeeds', has($r['body'], 'Profile updated'), $r['body']);
check('G4', 'HTML in a name is escaped on the page (no XSS)', !has($r['body'], $xss) && has($r['body'], '&lt;script&gt;'), substr($r['body'], 0, 300));
$cust->post('/customer/profile.php', ['action' => 'profile', 'name' => 'Asha Patel', 'email' => 'asha@test.com', 'mobile' => '9876543210']);

$r = $cust->post('/customer/profile.php', ['action' => 'password', 'current_password' => 'nope', 'new_password' => 'newpass1', 'confirm_password' => 'newpass1']);
check('G5', 'wrong current password is rejected', has($r['body'], 'Current password is incorrect'), $r['body']);
$r = $cust->post('/customer/profile.php', ['action' => 'password', 'current_password' => 'secret1', 'new_password' => 'newpass1', 'confirm_password' => 'different']);
check('G6', 'mismatched confirm password is rejected', has($r['body'], 'do not match'), $r['body']);
$r = $cust->post('/customer/profile.php', ['action' => 'password', 'current_password' => 'secret1', 'new_password' => 'newpass1', 'confirm_password' => 'newpass1']);
check('G7', 'password change succeeds', has($r['body'], 'Password changed'), $r['body']);
$fresh = new Browser();
$r = $fresh->post('/customer/login.php', ['email' => 'asha@test.com', 'password' => 'newpass1']);
check('G8', 'can log in with the new password', $r['first']['status'] === 302 && has($r['first']['location'], 'dashboard.php'), $r['first']['status']);
$r = (new Browser())->post('/customer/login.php', ['email' => 'asha@test.com', 'password' => 'secret1']);
check('G9', 'old password no longer works', has($r['body'], 'Invalid email or password'), $r['body']);

// ---------- H. Admin login & session separation ----------
section('H. Admin login and session separation');
$adm = new Browser();
$r = $adm->post('/admin/login.php', ['email' => 'admin@test.com', 'password' => 'wrong']);
check('H1', 'admin wrong password is rejected', has($r['body'], 'Invalid email or password'), $r['body']);
$r = $adm->post('/admin/login.php', ['email' => "admin@test.com' --", 'password' => 'x']);
check('H2', 'SQL injection attempt on admin login fails', has($r['body'], 'Invalid email or password'), $r['body']);
$r = $adm->post('/admin/login.php', ['email' => 'admin@test.com', 'password' => 'Admin@123']);
check('H3', 'admin login succeeds and redirects to dashboard', $r['first']['status'] === 302 && has($r['first']['location'], 'dashboard.php'), $r['first']['status'] . ' ' . $r['first']['location']);
$r = $adm->get('/admin/dashboard.php');
check('H4', 'admin dashboard opens (HTTP 200)', $r['status'] === 200, $r['status'] . ' ' . substr($r['body'], 0, 300));
$r = $cust->get('/admin/dashboard.php');
check('H5', 'a logged-in customer cannot open admin pages', $r['status'] === 302 && has($r['location'], 'login.php'), $r['status'] . ' ' . $r['location']);
$r = $adm->get('/customer/dashboard.php');
check('H6', 'a logged-in admin cannot open customer pages', $r['status'] === 302 && has($r['location'], 'login.php'), $r['status'] . ' ' . $r['location']);

// ---------- I. Admin: products ----------
section('I. Admin products');
$r = $adm->post('/admin/products.php', ['action' => 'save', 'product_id' => 0, 'name' => 'Biscuit Box', 'description' => 'd', 'price' => 'abc', 'points' => '10']);
check('I1', 'non-numeric price is rejected', has($r['body'], 'Price must be a number'), $r['body']);
$r = $adm->post('/admin/products.php', ['action' => 'save', 'product_id' => 0, 'name' => 'Biscuit Box', 'description' => 'd', 'price' => '20.50', 'points' => '-5']);
check('I2', 'negative points are rejected', has($r['body'], 'Points must be a whole number'), $r['body']);
$r = $adm->post('/admin/products.php', ['action' => 'save', 'product_id' => 0, 'name' => 'Biscuit Box', 'description' => 'd', 'price' => '20.50', 'points' => '10']);
check('I3', 'valid product is added', has($r['body'], 'Product added') && (int)one("SELECT COUNT(*) FROM products WHERE name = 'Biscuit Box'") === 1, $r['body']);
$biscuit = (int)one("SELECT product_id FROM products WHERE name = 'Biscuit Box'");

// ---------- J. Admin: product codes ----------
section('J. Admin product codes');
$before = (int)one("SELECT COUNT(*) FROM product_codes WHERE product_id = $biscuit");
$r = $adm->post('/admin/product-codes.php', ['product_id' => $biscuit, 'quantity' => 0]);
check('J1', 'quantity 0 is rejected', has($r['body'], 'between 1 and 500'), $r['body']);
$r = $adm->post('/admin/product-codes.php', ['product_id' => $biscuit, 'quantity' => 501]);
check('J2', 'quantity 501 is rejected', has($r['body'], 'between 1 and 500'), $r['body']);
$r = $adm->post('/admin/product-codes.php', ['product_id' => 99999, 'quantity' => 5]);
check('J3', 'unknown product is rejected', has($r['body'], 'valid product'), $r['body']);
check('J4', 'no codes were created by invalid requests', (int)one("SELECT COUNT(*) FROM product_codes WHERE product_id = $biscuit") === $before);

$r = $adm->post('/admin/product-codes.php', ['product_id' => $biscuit, 'quantity' => 25]);
check('J5', 'generating 25 codes reports success', has($r['body'], '25 new codes generated'), $r['body']);
$codes = [];
$res = mysqli_query($admin, "SELECT reward_code, status FROM product_codes WHERE product_id = $biscuit");
while ($row = mysqli_fetch_assoc($res)) {
    $codes[] = $row;
}
check('J6', '25 codes exist in the database', count($codes) === 25, (string)count($codes));
$formatOk = true;
$allUnused = true;
foreach ($codes as $c) {
    if (!preg_match('/^LB-[A-Z2-9]{4}-[A-Z2-9]{4}$/', $c['reward_code'])) {
        $formatOk = false;
    }
    if ($c['status'] !== 'unused') {
        $allUnused = false;
    }
}
check('J7', 'every code looks like LB-XXXX-XXXX and starts as unused', $formatOk && $allUnused);
check('J8', 'all generated codes are unique', count(array_unique(array_column($codes, 'reward_code'))) === 25);

// ---------- K. Admin: deleting products ----------
section('K. Deleting products');
$r = $adm->post('/admin/products.php', ['action' => 'delete', 'product_id' => $biscuit]);
check('K1', 'product that has codes cannot be deleted', has($r['body'], 'cannot be deleted') && (int)one("SELECT COUNT(*) FROM products WHERE product_id = $biscuit") === 1, $r['body']);
$adm->post('/admin/products.php', ['action' => 'save', 'product_id' => 0, 'name' => 'No Codes Product', 'description' => '', 'price' => '1', 'points' => '1']);
$empty = (int)one("SELECT product_id FROM products WHERE name = 'No Codes Product'");
$r = $adm->post('/admin/products.php', ['action' => 'delete', 'product_id' => $empty]);
check('K2', 'product without codes can be deleted', has($r['body'], 'Product deleted') && (int)one("SELECT COUNT(*) FROM products WHERE product_id = $empty") === 0, $r['body']);

// ---------- L. Admin: rewards ----------
section('L. Admin rewards');
$r = $adm->post('/admin/rewards.php', ['action' => 'save', 'reward_id' => 0, 'name' => 'Mug', 'description' => '', 'points' => '0', 'status' => 'active']);
check('L1', 'reward with 0 points is rejected', has($r['body'], 'whole number, 1 or more'), $r['body']);
$r = $adm->post('/admin/rewards.php', ['action' => 'save', 'reward_id' => 0, 'name' => 'Mug', 'description' => '', 'points' => 'abc', 'status' => 'active']);
check('L2', 'non-numeric reward points are rejected', has($r['body'], 'whole number, 1 or more'), $r['body']);
$r = $adm->post('/admin/rewards.php', ['action' => 'save', 'reward_id' => 0, 'name' => 'Mug', 'description' => '', 'points' => '40', 'status' => 'hacked']);
check('L3', 'invalid status value is rejected', has($r['body'], 'Invalid status'), $r['body']);
$r = $adm->post('/admin/rewards.php', ['action' => 'save', 'reward_id' => 0, 'name' => 'Mug', 'description' => '', 'points' => '40', 'status' => 'active']);
check('L4', 'valid reward is added', has($r['body'], 'Reward added') && (int)one("SELECT COUNT(*) FROM rewards WHERE name = 'Mug'") === 1, $r['body']);
$mug = (int)one("SELECT reward_id FROM rewards WHERE name = 'Mug'");
$r = $adm->post('/admin/rewards.php', ['action' => 'delete', 'reward_id' => $mug]);
check('L5', 'reward with no redemptions is deleted', has($r['body'], 'Reward deleted') && (int)one("SELECT COUNT(*) FROM rewards WHERE reward_id = $mug") === 0, $r['body']);
$r = $adm->post('/admin/rewards.php', ['action' => 'delete', 'reward_id' => $cheapReward]);
check('L6', 'reward with redemption history is deactivated, not deleted', has($r['body'], 'deactivated') && one("SELECT status FROM rewards WHERE reward_id = $cheapReward") === 'inactive', $r['body']);
mysqli_query($admin, "UPDATE rewards SET status = 'active' WHERE reward_id = $cheapReward");

// ---------- M. Admin: redemption workflow ----------
section('M. Redemption workflow');
$r = $adm->post('/admin/redemptions.php', ['redemption_id' => $redemption1, 'action' => 'complete']);
check('M1', 'a Pending request cannot jump straight to Completed', has($r['body'], 'cannot be changed') && one("SELECT status FROM reward_redemptions WHERE redemption_id = $redemption1") === 'Pending', $r['body']);
$r = $adm->post('/admin/redemptions.php', ['redemption_id' => $redemption1, 'action' => 'approve']);
check('M2', 'Pending -> Approved works', has($r['body'], 'approved') && one("SELECT status FROM reward_redemptions WHERE redemption_id = $redemption1") === 'Approved', $r['body']);
$r = $adm->post('/admin/redemptions.php', ['redemption_id' => $redemption1, 'action' => 'reject']);
check('M3', 'an Approved request can no longer be rejected', has($r['body'], 'cannot be changed') && one("SELECT status FROM reward_redemptions WHERE redemption_id = $redemption1") === 'Approved', $r['body']);
$r = $adm->post('/admin/redemptions.php', ['redemption_id' => $redemption1, 'action' => 'complete']);
check('M4', 'Approved -> Completed works', has($r['body'], 'completed') && one("SELECT status FROM reward_redemptions WHERE redemption_id = $redemption1") === 'Completed', $r['body']);
check('M5', 'approving/completing did not change the balance', one("SELECT balance FROM customer_points WHERE customer_id = $cid") === '70');
$r = $adm->post('/admin/redemptions.php', ['redemption_id' => 99999, 'action' => 'approve']);
check('M6', 'unknown redemption id is handled', has($r['body'], 'not found'), $r['body']);

// Rejection refunds the points exactly once
$cust->post('/customer/rewards.php', ['reward_id' => $cheapReward]);
$redemption2 = (int)one("SELECT redemption_id FROM reward_redemptions WHERE customer_id = $cid ORDER BY redemption_id DESC LIMIT 1");
check('M7', 'second redemption deducted points (70 - 30 = 40)', one("SELECT balance FROM customer_points WHERE customer_id = $cid") === '40' && $redemption2 !== $redemption1);
$r = $adm->post('/admin/redemptions.php', ['redemption_id' => $redemption2, 'action' => 'reject']);
check('M8', 'rejecting refunds the points (40 + 30 = 70)', has($r['body'], 'refunded') && one("SELECT balance FROM customer_points WHERE customer_id = $cid") === '70', $r['body']);
check('M9', 'a refund transaction was recorded', (int)one("SELECT COUNT(*) FROM points_transactions WHERE customer_id = $cid AND type = 'earned' AND description LIKE 'Refund%'") === 1);
$r = $adm->post('/admin/redemptions.php', ['redemption_id' => $redemption2, 'action' => 'reject']);
check('M10', 'rejecting twice does NOT refund twice', has($r['body'], 'cannot be changed') && one("SELECT balance FROM customer_points WHERE customer_id = $cid") === '70', $r['body']);

// ---------- N. Admin: customer pages ----------
section('N. Admin customer pages');
$r = $adm->get('/admin/customers.php');
check('N1', 'customers list opens and shows registered customers', $r['status'] === 200 && has($r['body'], 'ravi@test.com'), $r['status']);
$r = $adm->get('/admin/customer-view.php?id=' . $cid);
check('N2', 'customer details page opens', $r['status'] === 200 && has($r['body'], 'Asha Patel'), $r['status'] . ' ' . substr($r['body'], 0, 200));
$r = $adm->get('/admin/customer-view.php?id=99999');
check('N3', 'unknown customer id redirects back to the list', $r['status'] === 302 && has($r['location'], 'customers.php'), $r['status'] . ' ' . $r['location']);
foreach (['transactions.php', 'redemptions.php', 'rewards.php', 'products.php', 'product-codes.php', 'profile.php'] as $page) {
    $r = $adm->get('/admin/' . $page);
    check('N4:' . $page, "admin/$page loads without error", $r['status'] === 200 && !has($r['body'], 'Fatal error') && !has($r['body'], 'Warning:'), $r['status'] . ' ' . substr($r['body'], 0, 200));
}
foreach (['claim-code.php', 'rewards.php', 'points-history.php', 'redemption-history.php', 'profile.php'] as $page) {
    $r = $cust->get('/customer/' . $page);
    check('N5:' . $page, "customer/$page loads without error", $r['status'] === 200 && !has($r['body'], 'Fatal error') && !has($r['body'], 'Warning:'), $r['status'] . ' ' . substr($r['body'], 0, 200));
}

// ---------- O. Logout ----------
section('O. Logout');
$r = $cust->get('/customer/logout.php');
check('O1', 'customer logout redirects to login', $r['status'] === 302 && has($r['location'], 'login.php'), $r['status']);
$r = $cust->get('/customer/dashboard.php');
check('O2', 'customer pages are locked again after logout', $r['status'] === 302, (string)$r['status']);
$r = $adm->get('/admin/logout.php');
check('O3', 'admin logout redirects to login', $r['status'] === 302 && has($r['location'], 'login.php'), $r['status']);
$r = $adm->get('/admin/dashboard.php');
check('O4', 'admin pages are locked again after logout', $r['status'] === 302, (string)$r['status']);

// ---------------------------------------------------------------------
// Summary
// ---------------------------------------------------------------------
$total = $passed + $failed;
echo "\n------------------------------------------\n";
echo "Result: $passed of $total checks passed";
echo $failed ? ", $failed FAILED\n" : "\n";
echo "(Test database and temporary files are removed automatically.)\n";
exit($failed ? 1 : 0);
