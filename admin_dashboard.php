<?php
require_once 'config/db.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('login.php');
}

// Stats
$userCount = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$productCount = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$orderCount = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$revenue = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders")->fetchColumn();

// Handle user delete
if (isset($_GET['delete_user'])) {
    $del_id = intval($_GET['delete_user']);
    if ($del_id !== $_SESSION['user_id']) {
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$del_id]);
    }
    redirect('admin_dashboard.php');
}

// Handle product delete
if (isset($_GET['delete_product'])) {
    $del_id = intval($_GET['delete_product']);
    $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$del_id]);
    redirect('admin_dashboard.php');
}

// Handle order status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order'])) {
    $order_id = intval($_POST['order_id']);
    $new_status = sanitize($_POST['new_status']);
    $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$new_status, $order_id]);
    redirect('admin_dashboard.php');
}

// Fetch all users
$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();

// Fetch all products
$products = $pdo->query("SELECT p.*, u.full_name as seller_name FROM products p JOIN users u ON p.seller_id = u.id ORDER BY p.created_at DESC")->fetchAll();

// Fetch all orders
$orders = $pdo->query("SELECT o.*, u.full_name as customer_name FROM orders o JOIN users u ON o.customer_id = u.id ORDER BY o.created_at DESC LIMIT 30")->fetchAll();

// Fetch contact messages
$messages = $pdo->query("SELECT * FROM contacts ORDER BY created_at DESC LIMIT 10")->fetchAll();
?>
<?php require_once 'includes/header.php'; ?>

<div class="dashboard">
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="admin_dashboard.php" class="active">Dashboard</a></li>
            <li><a href="#users-section" onclick="showSection('users')">Users</a></li>
            <li><a href="#products-section" onclick="showSection('products')">Products</a></li>
            <li><a href="#orders-section" onclick="showSection('orders')">Orders</a></li>
            <li><a href="#messages-section" onclick="showSection('messages')">Messages</a></li>
            <li><a href="add_product.php">Add Product</a></li>
            <li><a href="profile.php">My Profile</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </aside>
    <main class="dashboard-content">
        <h2>Admin Dashboard</h2>
        <p style="color:#777; margin-bottom:25px;">Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?>!</p>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?= $userCount ?></div>
                <div class="stat-label">Total Users</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $productCount ?></div>
                <div class="stat-label">Total Products</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $orderCount ?></div>
                <div class="stat-label">Total Orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">$<?= number_format($revenue, 2) ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>
        </div>

        <!-- Users Section -->
        <div id="users-section" class="admin-section">
            <h3 style="margin-bottom:15px;">All Users</h3>
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Joined</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?= $u['id'] ?></td>
                            <td><?= htmlspecialchars($u['full_name']) ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><span class="badge <?= $u['role'] === 'admin' ? 'badge-danger' : ($u['role'] === 'seller' ? 'badge-warning' : 'badge-info') ?>"><?= ucfirst($u['role']) ?></span></td>
                            <td><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                            <td>
                                <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                    <a href="admin_dashboard.php?delete_user=<?= $u['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirmDelete('Delete this user?')">Delete</a>
                                <?php else: ?>
                                    <span style="color:#888;">You</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Products Section -->
        <div id="products-section" class="admin-section" style="margin-top:30px;">
            <h3 style="margin-bottom:15px;">All Products</h3>
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr><th>ID</th><th>Name</th><th>Seller</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $p): ?>
                        <tr>
                            <td><?= $p['id'] ?></td>
                            <td><?= htmlspecialchars($p['name']) ?></td>
                            <td><?= htmlspecialchars($p['seller_name']) ?></td>
                            <td>$<?= number_format($p['price'], 2) ?></td>
                            <td><?= $p['stock'] ?></td>
                            <td><span class="badge <?= $p['status'] === 'active' ? 'badge-success' : 'badge-warning' ?>"><?= ucfirst($p['status']) ?></span></td>
                            <td>
                                <a href="product_detail.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-secondary">View</a>
                                <a href="admin_dashboard.php?delete_product=<?= $p['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirmDelete('Delete this product?')">Delete</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Orders Section -->
        <div id="orders-section" class="admin-section" style="margin-top:30px;">
            <h3 style="margin-bottom:15px;">Recent Orders</h3>
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr><th>Order #</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $o): ?>
                        <tr>
                            <td>#<?= $o['id'] ?></td>
                            <td><?= htmlspecialchars($o['customer_name']) ?></td>
                            <td>$<?= number_format($o['total_amount'], 2) ?></td>
                            <td><span class="badge badge-info"><?= ucfirst($o['status']) ?></span></td>
                            <td><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
                            <td>
                                <form method="POST" style="display:inline-flex; gap:5px; align-items:center;">
                                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                    <select name="new_status" style="padding:4px 8px; border:1px solid #ddd; border-radius:4px; font-size:0.85rem;">
                                        <?php foreach (['pending','processing','shipped','delivered','cancelled'] as $s): ?>
                                            <option value="<?= $s ?>" <?= $o['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" name="update_order" class="btn btn-sm btn-success">Update</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Messages Section -->
        <div id="messages-section" class="admin-section" style="margin-top:30px;">
            <h3 style="margin-bottom:15px;">Contact Messages</h3>
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr><th>Name</th><th>Email</th><th>Subject</th><th>Message</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($messages)): ?>
                            <tr><td colspan="5" style="text-align:center; color:#888;">No messages yet.</td></tr>
                        <?php else:
                            foreach ($messages as $m): ?>
                            <tr>
                                <td><?= htmlspecialchars($m['name']) ?></td>
                                <td><?= htmlspecialchars($m['email']) ?></td>
                                <td><?= htmlspecialchars($m['subject']) ?></td>
                                <td><?= htmlspecialchars(substr($m['message'], 0, 100)) ?>...</td>
                                <td><?= date('M d, Y', strtotime($m['created_at'])) ?></td>
                            </tr>
                        <?php endforeach;
                        endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<script>
function showSection(section) {
    document.querySelectorAll('.admin-section').forEach(el => el.style.display = 'none');
    document.getElementById(section + '-section').style.display = 'block';
}
</script>

<?php require_once 'includes/footer.php'; ?>
