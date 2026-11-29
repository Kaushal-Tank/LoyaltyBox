<?php
require_once '../includes/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = (int)($_POST['product_id'] ?? 0);
    $quantity  = (int)($_POST['quantity'] ?? 0);
    $product   = db_one($conn, 'SELECT product_id, name FROM products WHERE product_id = ?', 'i', [$productId]);

    if (!$product) {
        set_flash('error', 'Please select a valid product.');
    } elseif ($quantity < 1 || $quantity > 500) {
        set_flash('error', 'Number of codes must be between 1 and 500.');
    } else {
        $chars     = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $generated = [];
        $attempts  = 0;

        // Make codes like LB-AB12-CD34. reward_code is UNIQUE, so a duplicate is skipped and a new code is tried.
        while (count($generated) < $quantity && $attempts < $quantity * 20) {
            $attempts++;
            $code = 'LB-';
            for ($i = 0; $i < 4; $i++) { $code .= $chars[random_int(0, strlen($chars) - 1)]; }
            $code .= '-';
            for ($i = 0; $i < 4; $i++) { $code .= $chars[random_int(0, strlen($chars) - 1)]; }

            $added = db_exec($conn, 'INSERT IGNORE INTO product_codes (product_id, reward_code) VALUES (?, ?)', 'is', [$productId, $code]);
            if ($added === 1) {
                $generated[] = $code;
            }
        }

        $_SESSION['generated_codes'] = $generated;
        set_flash('success', count($generated) . ' new codes generated for ' . $product['name'] . '.');
    }
    redirect('product-codes.php');
}

// Codes just generated (shown once)
$justGenerated = [];
if (isset($_SESSION['generated_codes'])) {
    $justGenerated = $_SESSION['generated_codes'];
    unset($_SESSION['generated_codes']);
}

$products   = db_all($conn, 'SELECT product_id, name FROM products ORDER BY name');
$totalCodes = db_one($conn, 'SELECT COUNT(*) AS n FROM product_codes')['n'];
$claimed    = db_one($conn, "SELECT COUNT(*) AS n FROM product_codes WHERE status = 'claimed'")['n'];
$codes = db_all($conn, 'SELECT pc.reward_code, pc.status, pc.claimed_at, p.name AS product, c.name AS customer FROM product_codes pc JOIN products p ON p.product_id = pc.product_id LEFT JOIN customers c ON c.customer_id = pc.claimed_by ORDER BY pc.code_id DESC LIMIT 200');

$pageTitle  = 'Product Codes';
$activePage = 'codes';
include '../includes/admin_header.php';
?>
<div class="page-head"><h1>Product codes</h1><p>Generate reward codes and see which are claimed.</p></div>

<div class="grid-2" style="margin-top:0">
    <div class="card">
        <div class="card-head"><h2>Generate codes</h2></div>
        <div class="card-body">
            <form action="product-codes.php" method="post">
                <div class="form-row">
                    <div class="form-group">
                        <label for="genProduct">Product</label>
                        <select id="genProduct" name="product_id" required>
                            <?php foreach ($products as $p) { ?>
                                <option value="<?php echo $p['product_id']; ?>"><?php echo e($p['name']); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="genQty">Number of codes</label>
                        <input type="number" id="genQty" name="quantity" min="1" max="500" value="10" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Generate codes</button>
            </form>
            <?php if (count($justGenerated) > 0) { ?>
                <div style="margin-top:20px">
                    <p class="small muted" style="margin-bottom:8px">Newly generated codes:</p>
                    <div class="code-list">
                        <?php foreach ($justGenerated as $g) { ?><span class="code-chip"><?php echo e($g); ?></span><?php } ?>
                    </div>
                </div>
            <?php } ?>
        </div>
    </div>
    <div class="card">
        <div class="card-head"><h2>Summary</h2></div>
        <div class="card-body">
            <ul class="detail-list">
                <li><span class="muted">Total codes</span><strong><?php echo number_format($totalCodes); ?></strong></li>
                <li><span class="muted">Claimed</span><strong class="text-success"><?php echo number_format($claimed); ?></strong></li>
                <li><span class="muted">Unused</span><strong><?php echo number_format($totalCodes - $claimed); ?></strong></li>
            </ul>
        </div>
    </div>
</div>

<div class="card" style="margin-top:22px">
    <div class="toolbar">
        <div class="toolbar-left">
            <input type="text" placeholder="Search code, product or customer..." data-table-search="codeTable">
            <select data-table-filter="codeTable">
                <option value="all">All codes</option>
                <option value="claimed">Claimed</option>
                <option value="unused">Unused</option>
            </select>
        </div>
        <span class="muted small">Showing the latest 200 codes</span>
    </div>
    <div class="table-wrap">
        <table id="codeTable">
            <thead><tr><th>Code</th><th>Product</th><th>Status</th><th>Claimed by</th><th>Claimed at</th></tr></thead>
            <tbody>
            <?php foreach ($codes as $c) { ?>
                <tr data-filter="<?php echo e($c['status']); ?>">
                    <td class="mono"><strong><?php echo e($c['reward_code']); ?></strong></td>
                    <td><?php echo e($c['product']); ?></td>
                    <td><?php echo badge($c['status']); ?></td>
                    <td><?php echo $c['customer'] ? e($c['customer']) : '-'; ?></td>
                    <td><?php echo $c['claimed_at'] ? show_date($c['claimed_at']) : '-'; ?></td>
                </tr>
            <?php } ?>
            <?php if (count($codes) == 0) { ?><tr><td colspan="5" class="muted">No codes generated yet.</td></tr><?php } ?>
            </tbody>
        </table>
    </div>
</div>
<?php include '../includes/admin_footer.php'; ?>
