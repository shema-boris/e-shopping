<?php
require_once 'config/db.php';

if (!isLoggedIn() || !isSeller()) {
    redirect('login.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $category = sanitize($_POST['category'] ?? '');
    $location = sanitize($_POST['location'] ?? '');
    $stock = intval($_POST['stock'] ?? 0);

    if (empty($name) || $price <= 0) {
        $error = 'Product name and a valid price are required.';
    } else {
        $image_name = '';
        $doc_name = '';

        // Handle image upload
        if (!empty($_FILES['image']['name'])) {
            $allowed_img = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed_img)) {
                $image_name = uniqid('prod_') . '.' . $ext;
                $upload_dir = 'uploads/products/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image_name);
            } else {
                $error = 'Invalid image format. Allowed: jpg, jpeg, png, gif, webp.';
            }
        }

        // Handle document upload
        if (empty($error) && !empty($_FILES['document']['name'])) {
            $allowed_doc = ['pdf', 'doc', 'docx', 'txt', 'xls', 'xlsx'];
            $ext = strtolower(pathinfo($_FILES['document']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed_doc)) {
                $doc_name = uniqid('doc_') . '.' . $ext;
                $doc_dir = 'uploads/documents/';
                if (!is_dir($doc_dir)) mkdir($doc_dir, 0777, true);
                move_uploaded_file($_FILES['document']['tmp_name'], $doc_dir . $doc_name);
            } else {
                $error = 'Invalid document format. Allowed: pdf, doc, docx, txt, xls, xlsx.';
            }
        }

        if (empty($error)) {
            $stmt = $pdo->prepare("INSERT INTO products (seller_id, name, description, price, category, image, document, location, stock) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $name, $description, $price, $category, $image_name, $doc_name, $location, $stock]);
            $success = 'Product added successfully!';
        }
    }
}
?>
<?php require_once 'includes/header.php'; ?>

<div class="dashboard">
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="seller_dashboard.php">Dashboard</a></li>
            <li><a href="add_product.php" class="active">Add Product</a></li>
            <li><a href="profile.php">My Profile</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </aside>
    <main class="dashboard-content">
        <h2>Add New Product</h2>

        <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

        <div style="background:#fff; padding:30px; border-radius:12px; box-shadow:0 3px 15px rgba(0,0,0,0.08); max-width:700px;">
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="name">Product Name *</label>
                    <input type="text" id="name" name="name" placeholder="Enter product name" required value="<?= htmlspecialchars($name ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" placeholder="Describe your product..."><?= htmlspecialchars($description ?? '') ?></textarea>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                    <div class="form-group">
                        <label for="price">Price ($) *</label>
                        <input type="number" id="price" name="price" placeholder="0.00" step="0.01" min="0.01" required value="<?= htmlspecialchars($price ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="stock">Stock Quantity</label>
                        <input type="number" id="stock" name="stock" placeholder="0" min="0" value="<?= htmlspecialchars($stock ?? 0) ?>">
                    </div>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                    <div class="form-group">
                        <label for="category">Category</label>
                        <select id="category" name="category">
                            <option value="">Select category</option>
                            <option value="Electronics" <?= (isset($category) && $category === 'Electronics') ? 'selected' : '' ?>>Electronics</option>
                            <option value="Clothing" <?= (isset($category) && $category === 'Clothing') ? 'selected' : '' ?>>Clothing</option>
                            <option value="Home & Garden" <?= (isset($category) && $category === 'Home & Garden') ? 'selected' : '' ?>>Home & Garden</option>
                            <option value="Books" <?= (isset($category) && $category === 'Books') ? 'selected' : '' ?>>Books</option>
                            <option value="Sports" <?= (isset($category) && $category === 'Sports') ? 'selected' : '' ?>>Sports</option>
                            <option value="Toys" <?= (isset($category) && $category === 'Toys') ? 'selected' : '' ?>>Toys</option>
                            <option value="Food" <?= (isset($category) && $category === 'Food') ? 'selected' : '' ?>>Food</option>
                            <option value="Other" <?= (isset($category) && $category === 'Other') ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="location">Location</label>
                        <input type="text" id="location" name="location" placeholder="e.g., Nairobi, Kenya" value="<?= htmlspecialchars($location ?? '') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="image">Product Photo</label>
                    <input type="file" id="image" name="image" accept="image/*" onchange="previewImage(this, 'img-preview')">
                    <img id="img-preview" src="" alt="" style="display:none; margin-top:10px; max-height:200px; border-radius:8px;">
                </div>
                <div class="form-group">
                    <label for="document">Related Document (PDF, DOC, etc.)</label>
                    <input type="file" id="document" name="document" accept=".pdf,.doc,.docx,.txt,.xls,.xlsx">
                </div>
                <button type="submit" class="btn btn-primary">Add Product</button>
                <a href="seller_dashboard.php" class="btn btn-outline" style="margin-left:10px;">Cancel</a>
            </form>
        </div>
    </main>
</div>

<?php require_once 'includes/footer.php'; ?>
