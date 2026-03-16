<?php
require_once 'config/db.php';

$category = sanitize($_GET['category'] ?? '');
$search = sanitize($_GET['search'] ?? '');

$sql = "SELECT p.*, u.full_name as seller_name FROM products p JOIN users u ON p.seller_id = u.id WHERE p.status = 'active'";
$params = [];

if (!empty($category)) {
    $sql .= " AND p.category = ?";
    $params[] = $category;
}

if (!empty($search)) {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$catStmt = $pdo->query("SELECT DISTINCT category FROM products WHERE status = 'active' AND category IS NOT NULL ORDER BY category");
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);
?>
<?php require_once 'includes/header.php'; ?>

<section class="section">
    <div class="container">
        <h2 class="section-title">Our Products</h2>
        <p class="section-subtitle">Browse our full collection</p>

        <div style="display:flex; gap:15px; margin-bottom:30px; flex-wrap:wrap; justify-content:center;">
            <form method="GET" action="" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                <input type="text" name="search" id="search-input" placeholder="Search products..." value="<?= htmlspecialchars($search) ?>" style="padding:10px 15px; border:2px solid #e0e0e0; border-radius:8px; font-size:0.95rem;">
                <select name="category" style="padding:10px 15px; border:2px solid #e0e0e0; border-radius:8px; font-size:0.95rem;">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary">Search</button>
                <?php if (!empty($search) || !empty($category)): ?>
                    <a href="products.php" class="btn btn-outline">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="products-grid">
            <?php if (empty($products)): ?>
                <p style="text-align:center; grid-column:1/-1; color:#888; padding:40px 0;">No products found.</p>
            <?php else:
                foreach ($products as $product): ?>
                <div class="product-card">
                    <img src="uploads/products/<?= htmlspecialchars($product['image'] ?: 'default.jpg') ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="card-img">
                    <div class="card-body">
                        <div class="card-category"><?= htmlspecialchars($product['category']) ?></div>
                        <h3 class="card-title"><?= htmlspecialchars($product['name']) ?></h3>
                        <div class="card-price">$<?= number_format($product['price'], 2) ?></div>
                        <div class="card-location">&#128205; <?= htmlspecialchars($product['location'] ?: 'Not specified') ?></div>
                        <div class="card-actions">
                            <a href="product_detail.php?id=<?= $product['id'] ?>" class="btn btn-outline btn-sm">View Details</a>
                            <?php if (isLoggedIn() && isCustomer()): ?>
                                <button onclick="addToCart(<?= $product['id'] ?>)" class="btn btn-primary btn-sm">Add to Cart</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach;
            endif; ?>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
