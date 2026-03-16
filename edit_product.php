<?php
require_once 'config/db.php';

if (!isLoggedIn() || !isSeller()) {
    redirect('login.php');
}

$id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND seller_id = ?");
$stmt->execute([$id, $_SESSION['user_id']]);
$product = $stmt->fetch();

if (!$product) { redirect('seller_dashboard.php'); }

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $category = sanitize($_POST['category'] ?? '');
    $location = sanitize($_POST['location'] ?? '');
    $stock = intval($_POST['stock'] ?? 0);
    $status = sanitize($_POST['status'] ?? 'active');

    if (empty($name) || $price <= 0) {
        $error = 'Product name and a valid price are required.';
    } else {
        $image_name = $product['image'];
        $doc_name = $product['document'];

        // Handle image upload
        if (!empty($_FILES['image']['name'])) {
            $allowed_img = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed_img)) {
                $image_name = uniqid('prod_') . '.' . $ext;
                $upload_dir = 'uploads/products/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image_name);
            }
        }

        // Handle document upload
        if (!empty($_FILES['document']['name'])) {
            $allowed_doc = ['pdf', 'doc', 'docx', 'txt', 'xls', 'xlsx'];
            $ext = strtolower(pathinfo($_FILES['document']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed_doc)) {
                $doc_name = uniqid('doc_') . '.' . $ext;
                $doc_dir = 'uploads/documents/';
                if (!is_dir($doc_dir)) mkdir($doc_dir, 0777, true);
                move_uploaded_file($_FILES['document']['tmp_name'], $doc_dir . $doc_name);
            }
        }

        $stmt = $pdo->prepare("UPDATE products SET name=?, description=?, price=?, category=?, image=?, document=?, location=?, stock=?, status=? WHERE id=? AND seller_id=?");
        $stmt->execute([$name, $description, $price, $category, $image_name, $doc_name, $location, $stock, $status, $id, $_SESSION['user_id']]);
        $success = 'Product updated successfully!';

        // Refresh product data
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch();
    }
}
?>
<?php require_once 'includes/header.php'; ?>

<div class="dashboard">
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="seller_dashboard.php">Dashboard</a></li>
            <li><a href="add_product.php">Add Product</a></li>
            <li><a href="profile.php">My Profile</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </aside>
    <main class="dashboard-content">
        <h2>Edit Product</h2>

        <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

        <div style="background:#fff; padding:30px; border-radius:12px; box-shadow:0 3px 15px rgba(0,0,0,0.08); max-width:700px;">
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="name">Product Name *</label>
                    <input type="text" id="name" name="name" required value="<?= htmlspecialchars($product['name']) ?>">
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description"><?= htmlspecialchars($product['description']) ?></textarea>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                    <div class="form-group">
                        <label for="price">Price ($) *</label>
                        <input type="number" id="price" name="price" step="0.01" min="0.01" required value="<?= $product['price'] ?>">
                    </div>
                    <div class="form-group">
                        <label for="stock">Stock Quantity</label>
                        <input type="number" id="stock" name="stock" min="0" value="<?= $product['stock'] ?>">
                    </div>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                    <div class="form-group">
                        <label for="category">Category</label>
                        <select id="category" name="category">
                            <option value="">Select category</option>
                            <?php
                            $cats = ['Electronics','Clothing','Home & Garden','Books','Sports','Toys','Food','Other'];
                            foreach ($cats as $cat): ?>
                                <option value="<?= $cat ?>" <?= $product['category'] === $cat ? 'selected' : '' ?>><?= $cat ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="location">Location</label>
                        <input type="text" id="location" name="location" value="<?= htmlspecialchars($product['location']) ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="active" <?= $product['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $product['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Current Image</label>
                    <?php if ($product['image']): ?>
                        <img src="uploads/products/<?= htmlspecialchars($product['image']) ?>" style="max-height:150px; border-radius:8px; display:block; margin-bottom:10px;">
                    <?php else: ?>
                        <p style="color:#888;">No image uploaded</p>
                    <?php endif; ?>
                    <label for="image">Upload New Image</label>
                    <input type="file" id="image" name="image" accept="image/*">
                </div>
                <div class="form-group">
                    <label for="document">Upload New Document</label>
                    <?php if ($product['document']): ?>
                        <p style="margin-bottom:8px;">Current: <a href="uploads/documents/<?= htmlspecialchars($product['document']) ?>" style="color:#e94560;"><?= htmlspecialchars($product['document']) ?></a></p>
                    <?php endif; ?>
                    <input type="file" id="document" name="document" accept=".pdf,.doc,.docx,.txt,.xls,.xlsx">
                </div>
                <button type="submit" class="btn btn-primary">Update Product</button>
                <a href="seller_dashboard.php" class="btn btn-outline" style="margin-left:10px;">Cancel</a>
            </form>
        </div>
    </main>
</div>

<?php require_once 'includes/footer.php'; ?>
