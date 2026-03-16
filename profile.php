<?php
require_once 'config/db.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$error = '';
$success = '';

// Fetch user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize($_POST['full_name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';

    if (empty($full_name)) {
        $error = 'Full name is required.';
    } else {
        // Update basic info
        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, address = ? WHERE id = ?");
        $stmt->execute([$full_name, $phone, $address, $_SESSION['user_id']]);
        $_SESSION['full_name'] = $full_name;

        // Update password if provided
        if (!empty($current_password) && !empty($new_password)) {
            if (password_verify($current_password, $user['password'])) {
                if (strlen($new_password) >= 6) {
                    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                    $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hashed, $_SESSION['user_id']]);
                    $success = 'Profile and password updated successfully!';
                } else {
                    $error = 'New password must be at least 6 characters.';
                }
            } else {
                $error = 'Current password is incorrect.';
            }
        } else {
            $success = 'Profile updated successfully!';
        }

        // Handle profile picture
        if (!empty($_FILES['profile_picture']['name'])) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $ext = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed)) {
                $filename = 'user_' . $_SESSION['user_id'] . '.' . $ext;
                $upload_dir = 'uploads/profiles/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_dir . $filename);
                $pdo->prepare("UPDATE users SET profile_picture = ? WHERE id = ?")->execute([$filename, $_SESSION['user_id']]);
            }
        }

        // Refresh user data
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
    }
}

// Fetch user's orders if customer
$orders = [];
if (isCustomer()) {
    $stmt = $pdo->prepare("SELECT o.*, GROUP_CONCAT(p.name SEPARATOR ', ') as products
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE o.customer_id = ?
        GROUP BY o.id
        ORDER BY o.created_at DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $orders = $stmt->fetchAll();
}
?>
<?php require_once 'includes/header.php'; ?>

<section class="section">
    <div class="container" style="max-width:800px;">
        <h2 class="section-title">My Profile</h2>
        <p class="section-subtitle">Manage your account settings</p>

        <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

        <div style="background:#fff; padding:30px; border-radius:12px; box-shadow:0 3px 15px rgba(0,0,0,0.08); margin-bottom:30px;">
            <div style="text-align:center; margin-bottom:20px;">
                <img src="uploads/profiles/<?= htmlspecialchars($user['profile_picture'] ?: 'default.png') ?>" alt="Profile" style="width:100px; height:100px; border-radius:50%; object-fit:cover; border:3px solid #e94560;">
                <h3 style="margin-top:10px;"><?= htmlspecialchars($user['full_name']) ?></h3>
                <span class="badge <?= $user['role'] === 'admin' ? 'badge-danger' : ($user['role'] === 'seller' ? 'badge-warning' : 'badge-info') ?>"><?= ucfirst($user['role']) ?></span>
            </div>

            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" required value="<?= htmlspecialchars($user['full_name']) ?>">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled style="background:#f5f5f5;">
                </div>
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea id="address" name="address"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label for="profile_picture">Profile Picture</label>
                    <input type="file" id="profile_picture" name="profile_picture" accept="image/*">
                </div>
                <hr style="margin:20px 0; border:none; border-top:1px solid #eee;">
                <h3 style="margin-bottom:15px;">Change Password</h3>
                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" placeholder="Leave blank to keep current">
                </div>
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" placeholder="Min 6 characters">
                </div>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </form>
        </div>

        <?php if (isCustomer() && !empty($orders)): ?>
        <h3 style="margin-bottom:15px;">My Orders</h3>
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr><th>Order #</th><th>Products</th><th>Total</th><th>Status</th><th>Date</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                    <tr>
                        <td>#<?= $o['id'] ?></td>
                        <td><?= htmlspecialchars($o['products']) ?></td>
                        <td>$<?= number_format($o['total_amount'], 2) ?></td>
                        <td><span class="badge badge-info"><?= ucfirst($o['status']) ?></span></td>
                        <td><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
