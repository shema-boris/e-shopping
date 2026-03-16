<?php
require_once 'config/db.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('login.php');
}

$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) {
    redirect('cart.php');
}

$error = '';
$success = '';

// Fetch cart items
$ids = implode(',', array_map('intval', array_keys($cart)));
$stmt = $pdo->query("SELECT * FROM products WHERE id IN ($ids) AND status = 'active'");
$cart_items = $stmt->fetchAll();
$total = 0;
foreach ($cart_items as $item) {
    $total += $item['price'] * ($cart[$item['id']] ?? 1);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address = sanitize($_POST['shipping_address'] ?? '');

    if (empty($address)) {
        $error = 'Please enter a shipping address.';
    } else {
        try {
            $pdo->beginTransaction();

            // Create order
            $stmt = $pdo->prepare("INSERT INTO orders (customer_id, total_amount, shipping_address) VALUES (?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $total, $address]);
            $order_id = $pdo->lastInsertId();

            // Create order items and update stock
            foreach ($cart_items as $item) {
                $qty = $cart[$item['id']] ?? 1;
                $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                $stmt->execute([$order_id, $item['id'], $qty, $item['price']]);

                $stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                $stmt->execute([$qty, $item['id']]);
            }

            $pdo->commit();
            $_SESSION['cart'] = [];
            $success = "Order #$order_id placed successfully! Thank you for your purchase.";
            $cart_items = [];
            $total = 0;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Failed to place order. Please try again.';
        }
    }
}
?>
<?php require_once 'includes/header.php'; ?>

<section class="section">
    <div class="container" style="max-width:800px;">
        <h2 class="section-title">Checkout</h2>
        <p class="section-subtitle">Complete your order</p>

        <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
            <div style="text-align:center; margin-top:20px;">
                <a href="products.php" class="btn btn-primary">Continue Shopping</a>
            </div>
        <?php else: ?>

        <div style="background:#fff; padding:30px; border-radius:12px; box-shadow:0 3px 15px rgba(0,0,0,0.08);">
            <h3 style="margin-bottom:20px;">Order Summary</h3>
            <table class="data-table" style="margin-bottom:20px;">
                <thead>
                    <tr><th>Product</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($cart_items as $item):
                        $qty = $cart[$item['id']] ?? 1;
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($item['name']) ?></td>
                        <td><?= $qty ?></td>
                        <td>$<?= number_format($item['price'], 2) ?></td>
                        <td><strong>$<?= number_format($item['price'] * $qty, 2) ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" style="text-align:right; font-weight:700;">Total:</td>
                        <td><strong style="color:#e94560; font-size:1.2rem;">$<?= number_format($total, 2) ?></strong></td>
                    </tr>
                </tfoot>
            </table>

            <form method="POST">
                <div class="form-group">
                    <label for="shipping_address">Shipping Address *</label>
                    <textarea name="shipping_address" id="shipping_address" placeholder="Enter your full shipping address" required></textarea>
                </div>
                <div style="display:flex; gap:10px; justify-content:flex-end;">
                    <a href="cart.php" class="btn btn-outline">Back to Cart</a>
                    <button type="submit" class="btn btn-primary">Place Order</button>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
