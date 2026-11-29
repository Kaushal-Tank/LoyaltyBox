<?php
require_once '../includes/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id          = (int)($_POST['product_id'] ?? 0);
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price       = $_POST['price'] ?? '';
        $points      = $_POST['points'] ?? '';

        if ($name === '' || strlen($name) > 150) {
            set_flash('error', 'Please enter a product name (maximum 150 characters).');
        } elseif (!is_numeric($price) || $price < 0) {
            set_flash('error', 'Price must be a number, 0 or more.');
        } elseif (!ctype_digit((string)$points)) {
            set_flash('error', 'Points must be a whole number, 0 or more.');
        } elseif ($id > 0) {
            db_exec($conn, 'UPDATE products SET name = ?, description = ?, price = ?, points = ? WHERE product_id = ?', 'ssdii', [$name, $description, $price, $points, $id]);
            set_flash('success', 'Product updated.');
        } else {
            db_exec($conn, 'INSERT INTO products (name, description, price, points) VALUES (?, ?, ?, ?)', 'ssdi', [$name, $description, $price, $points]);
            set_flash('success', 'Product added.');
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['product_id'] ?? 0);
        // A product that already has codes cannot be deleted
        $codes = db_one($conn, 'SELECT COUNT(*) AS n FROM product_codes WHERE product_id = ?', 'i', [$id])['n'];
        if ($codes > 0) {
            set_flash('error', 'This product has ' . $codes . ' reward codes, so it cannot be deleted.');
        } else {
            db_exec($conn, 'DELETE FROM products WHERE product_id = ?', 'i', [$id]);
            set_flash('success', 'Product deleted.');
        }
    }
    redirect('products.php');
}

$products = db_all($conn, 'SELECT product_id, name, description, price, points FROM products ORDER BY product_id DESC');

$pageTitle  = 'Product Management';
$activePage = 'products';
include '../includes/admin_header.php';
?>
<div class="page-head" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div><h1>Products</h1><p>Manage products and the points each box gives.</p></div>
    <button class="btn btn-primary" data-open-modal="productModal" data-title="Add product">+ Add product</button>
</div>

<div class="card">
    <div class="toolbar">
        <div class="toolbar-left"><input type="text" placeholder="Search products..." data-table-search="productTable"></div>
    </div>
    <div class="table-wrap">
        <table id="productTable">
            <thead><tr><th>ID</th><th>Name</th><th>Description</th><th>Price</th><th>Points / box</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($products as $p) { ?>
                <tr>
                    <td>#<?php echo $p['product_id']; ?></td>
                    <td><strong><?php echo e($p['name']); ?></strong></td>
                    <td><?php echo e($p['description']); ?></td>
                    <td>₹<?php echo e($p['price']); ?></td>
                    <td><?php echo $p['points']; ?></td>
                    <td>
                        <div class="btn-group">
                            <button class="btn btn-outline btn-sm" data-open-modal="productModal" data-title="Edit product"
                                data-product_id="<?php echo $p['product_id']; ?>" data-name="<?php echo e($p['name']); ?>" data-description="<?php echo e($p['description']); ?>" data-price="<?php echo e($p['price']); ?>" data-points="<?php echo $p['points']; ?>">Edit</button>
                            <form action="products.php" method="post" onsubmit="return confirm('Delete this product?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="product_id" value="<?php echo $p['product_id']; ?>">
                                <button type="submit" class="btn btn-light-danger btn-sm">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php } ?>
            <?php if (count($products) == 0) { ?><tr><td colspan="6" class="muted">No products yet. Add your first product.</td></tr><?php } ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal" id="productModal">
    <div class="modal-box">
        <div class="modal-head"><h3 class="modal-title">Add product</h3><button class="modal-close" data-close-modal>&times;</button></div>
        <div class="modal-body">
            <form action="products.php" method="post">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="product_id" value="">
                <div class="form-group"><label>Product name</label><input type="text" name="name" maxlength="150" required></div>
                <div class="form-group"><label>Description</label><textarea name="description"></textarea></div>
                <div class="form-row">
                    <div class="form-group"><label>Price (₹)</label><input type="number" name="price" min="0" step="0.01" required></div>
                    <div class="form-group"><label>Points per box</label><input type="number" name="points" min="0" required></div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-outline" data-close-modal>Cancel</button>
                    <button type="submit" class="btn btn-primary">Save product</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include '../includes/admin_footer.php'; ?>
