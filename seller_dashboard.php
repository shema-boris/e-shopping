<?php
require_once 'config/db.php';

if (!isLoggedIn() || !isSeller()) {
    redirect('login.php');
}

$seller_id = $_SESSION['user_id'];

// Fetch seller stats
$prodCount = $pdo->prepare("SELECT COUNT(*) FROM products WHERE seller_id = ?");
$prodCount->execute([$seller_id]);
$totalProducts = $prodCount->fetchColumn();

$orderCount = $pdo->prepare("SELECT COUNT(DISTINCT o.id) FROM orders o JOIN order_items oi ON o.id = oi.order_id JOIN products p ON oi.product_id = p.id WHERE p.seller_id = ?");
$orderCount->execute([$seller_id]);
$totalOrders = $orderCount->fetchColumn();

$revenueStmt = $pdo->prepare("SELECT COALESCE(SUM(oi.price * oi.quantity), 0) FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE p.seller_id = ?");
$revenueStmt->execute([$seller_id]);
$totalRevenue = $revenueStmt->fetchColumn();

// Fetch seller's products
$stmt = $pdo->prepare("SELECT * FROM products WHERE seller_id = ? ORDER BY created_at DESC");
$stmt->execute([$seller_id]);
$products = $stmt->fetchAll();

// Fetch orders for seller's products
$ordersStmt = $pdo->prepare("SELECT o.*, oi.quantity, oi.price as item_price, p.name as product_name, u.full_name as customer_name
    FROM orders o
    JOIN order_items oi ON o.id = oi.order_id
    JOIN products p ON oi.product_id = p.id
    JOIN users u ON o.customer_id = u.id
    WHERE p.seller_id = ?
    ORDER BY o.created_at DESC LIMIT 20");
$ordersStmt->execute([$seller_id]);
$orders = $ordersStmt->fetchAll();

// Handle product delete
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ? AND seller_id = ?");
    $stmt->execute([$del_id, $seller_id]);
    redirect('seller_dashboard.php');
}
?>
<?php require_once 'includes/header.php'; ?>

<div class="dashboard">
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="seller_dashboard.php" class="active">Dashboard</a></li>
            <li><a href="add_product.php">Add Product</a></li>
            <li><a href="profile.php">My Profile</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </aside>
    <main class="dashboard-content">
        <h2>Seller Dashboard</h2>
        <p style="color:#777; margin-bottom:25px;">Welcome back, <?= htmlspecialchars($_SESSION['full_name']) ?>!</p>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?= $totalProducts ?></div>
                <div class="stat-label">Products</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $totalOrders ?></div>
                <div class="stat-label">Orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">$<?= number_format($totalRevenue, 2) ?></div>
                <div class="stat-label">Revenue</div>
            </div>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
            <h3>My Products</h3>
            <a href="add_product.php" class="btn btn-primary btn-sm">+ Add Product</a>
        </div>
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr><th>Image</th><th>Name</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr><td colspan="6" style="text-align:center; color:#888;">No products yet. <a href="add_product.php" style="color:#e94560;">Add your first product</a></td></tr>
                    <?php else:
                        foreach ($products as $p): ?>
                        <tr>
                            <td><img src="uploads/products/<?= htmlspecialchars($p['image'] ?: 'default.jpg') ?>" style="width:50px;height:50px;object-fit:cover;border-radius:6px;" alt=""></td>
                            <td><?= htmlspecialchars($p['name']) ?></td>
                            <td>$<?= number_format($p['price'], 2) ?></td>
                            <td><?= $p['stock'] ?></td>
                            <td><span class="badge <?= $p['status'] === 'active' ? 'badge-success' : 'badge-warning' ?>"><?= ucfirst($p['status']) ?></span></td>
                            <td>
                                <a href="edit_product.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-secondary">Edit</a>
                                <a href="seller_dashboard.php?delete=<?= $p['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirmDelete('Delete this product?')">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach;
                    endif; ?>
                </tbody>
            </table>
        </div>

        <h3 style="margin-top:30px; margin-bottom:15px;">Recent Orders</h3>
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr><th>Order #</th><th>Customer</th><th>Product</th><th>Qty</th><th>Amount</th><th>Status</th><th>Date</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr><td colspan="7" style="text-align:center; color:#888;">No orders yet.</td></tr>
                    <?php else:
                        foreach ($orders as $o): ?>
                        <tr>
                            <td>#<?= $o['id'] ?></td>
                            <td><?= htmlspecialchars($o['customer_name']) ?></td>
                            <td><?= htmlspecialchars($o['product_name']) ?></td>
                            <td><?= $o['quantity'] ?></td>
                            <td>$<?= number_format($o['item_price'] * $o['quantity'], 2) ?></td>
                            <td><span class="badge badge-info"><?= ucfirst($o['status']) ?></span></td>
                            <td><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
                        </tr>
                    <?php endforeach;
                    endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php require_once 'includes/footer.php'; ?>
