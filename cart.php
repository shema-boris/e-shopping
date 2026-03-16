<?php
require_once 'config/db.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('login.php');
}

$cart = $_SESSION['cart'] ?? [];
$cart_items = [];
$total = 0;

if (!empty($cart)) {
    $ids = implode(',', array_map('intval', array_keys($cart)));
    $stmt = $pdo->query("SELECT * FROM products WHERE id IN ($ids) AND status = 'active'");
    $cart_items = $stmt->fetchAll();
}
?>
<?php require_once 'includes/header.php'; ?>

<section class="section">
    <div class="container">
        <h2 class="section-title">Shopping Cart</h2>
        <p class="section-subtitle">Review your items before checkout</p>

        <?php if (empty($cart_items)): ?>
            <div style="text-align:center; padding:60px 0;">
                <p style="font-size:3rem; margin-bottom:15px;">&#128722;</p>
                <p style="color:#888; font-size:1.1rem; margin-bottom:20px;">Your cart is empty</p>
                <a href="products.php" class="btn btn-primary">Browse Products</a>
            </div>
        <?php else: ?>
            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart_items as $item):
                        $qty = $cart[$item['id']] ?? 1;
                        $subtotal = $item['price'] * $qty;
                        $total += $subtotal;
                    ?>
                    <tr>
                        <td><img src="uploads/products/<?= htmlspecialchars($item['image'] ?: 'default.jpg') ?>" class="cart-img" alt=""></td>
                        <td><?= htmlspecialchars($item['name']) ?></td>
                        <td>$<?= number_format($item['price'], 2) ?></td>
                        <td>
                            <form method="POST" action="cart_action.php" style="display:inline;">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                <div class="qty-input">
                                    <button type="button" onclick="decreaseQty(this.nextElementSibling)">-</button>
                                    <input type="number" name="quantity" value="<?= $qty ?>" min="1" max="<?= $item['stock'] ?>">
                                    <button type="button" onclick="increaseQty(this.previousElementSibling)">+</button>
                                    <button type="submit" class="btn btn-sm btn-secondary" style="margin-left:5px;">Update</button>
                                </div>
                            </form>
                        </td>
                        <td><strong>$<?= number_format($subtotal, 2) ?></strong></td>
                        <td>
                            <form method="POST" action="cart_action.php" style="display:inline;">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirmDelete('Remove this item?')">Remove</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="cart-summary">
                <div class="total">Total: $<?= number_format($total, 2) ?></div>
                <a href="products.php" class="btn btn-outline" style="margin-right:10px;">Continue Shopping</a>
                <a href="checkout.php" class="btn btn-primary">Proceed to Checkout</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
