<?php require_once 'config/db.php'; ?>
<?php require_once 'includes/header.php'; ?>

<section class="hero">
    <div class="container">
        <h1>Welcome to <span>E-Shopping</span></h1>
        <p>Discover amazing products from verified sellers. Shop with confidence and enjoy great deals every day.</p>
        <a href="products.php" class="btn-hero">Browse Products</a>
    </div>
</section>

<section class="section">
    <div class="container">
        <h2 class="section-title">Featured Products</h2>
        <p class="section-subtitle">Handpicked products just for you</p>
        <div class="products-grid">
            <?php
            $stmt = $pdo->query("SELECT p.*, u.full_name as seller_name FROM products p JOIN users u ON p.seller_id = u.id WHERE p.status = 'active' ORDER BY p.created_at DESC LIMIT 8");
            $products = $stmt->fetchAll();

            if (empty($products)): ?>
                <p style="text-align:center; grid-column:1/-1; color:#888; padding:40px 0;">No products available yet. Check back soon!</p>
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

<section class="section" style="background:#fff;">
    <div class="container">
        <h2 class="section-title">Why Choose Us?</h2>
        <p class="section-subtitle">We offer the best online shopping experience</p>
        <div class="features-grid">
            <div class="feature-card">
                <div class="icon">&#128722;</div>
                <h3>Wide Selection</h3>
                <p>Browse through thousands of products from verified sellers across multiple categories.</p>
            </div>
            <div class="feature-card">
                <div class="icon">&#128274;</div>
                <h3>Secure Shopping</h3>
                <p>Your data and transactions are protected with top-notch security measures.</p>
            </div>
            <div class="feature-card">
                <div class="icon">&#128666;</div>
                <h3>Fast Delivery</h3>
                <p>Get your orders delivered quickly with our reliable shipping partners.</p>
            </div>
            <div class="feature-card">
                <div class="icon">&#11088;</div>
                <h3>Quality Guaranteed</h3>
                <p>Read real reviews from customers and shop with confidence.</p>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
