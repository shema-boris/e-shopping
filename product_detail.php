<?php
require_once 'config/db.php';

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) { redirect('products.php'); }

$stmt = $pdo->prepare("SELECT p.*, u.full_name as seller_name FROM products p JOIN users u ON p.seller_id = u.id WHERE p.id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) { redirect('products.php'); }

// Handle comment submission
$comment_error = '';
$comment_success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn() && isCustomer()) {
    $rating = intval($_POST['rating'] ?? 0);
    $comment_text = sanitize($_POST['comment'] ?? '');

    if ($rating < 1 || $rating > 5) {
        $comment_error = 'Please select a rating (1-5).';
    } elseif (empty($comment_text)) {
        $comment_error = 'Please write a comment.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO comments (product_id, customer_id, rating, comment) VALUES (?, ?, ?, ?)");
        $stmt->execute([$id, $_SESSION['user_id'], $rating, $comment_text]);
        $comment_success = 'Your review has been posted!';
    }
}

// Fetch comments
$stmt = $pdo->prepare("SELECT c.*, u.full_name FROM comments c JOIN users u ON c.customer_id = u.id WHERE c.product_id = ? ORDER BY c.created_at DESC");
$stmt->execute([$id]);
$comments = $stmt->fetchAll();

// Average rating
$avgStmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total FROM comments WHERE product_id = ?");
$avgStmt->execute([$id]);
$ratings = $avgStmt->fetch();
?>
<?php require_once 'includes/header.php'; ?>

<section class="section">
    <div class="container">
        <div class="product-detail">
            <img src="uploads/products/<?= htmlspecialchars($product['image'] ?: 'default.jpg') ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="product-image">
            <div class="product-info">
                <h1><?= htmlspecialchars($product['name']) ?></h1>
                <div class="price">$<?= number_format($product['price'], 2) ?></div>
                <p class="meta"><strong>Category:</strong> <?= htmlspecialchars($product['category']) ?></p>
                <p class="meta"><strong>Seller:</strong> <?= htmlspecialchars($product['seller_name']) ?></p>
                <p class="meta"><strong>Location:</strong> <?= htmlspecialchars($product['location'] ?: 'Not specified') ?></p>
                <p class="meta"><strong>Stock:</strong> <?= $product['stock'] ?> available</p>
                <p class="meta"><strong>Rating:</strong> <?= $ratings['total'] > 0 ? number_format($ratings['avg_rating'], 1) . '/5 (' . $ratings['total'] . ' reviews)' : 'No reviews yet' ?></p>
                <p class="description"><?= nl2br(htmlspecialchars($product['description'])) ?></p>

                <?php if ($product['document']): ?>
                    <a href="uploads/documents/<?= htmlspecialchars($product['document']) ?>" class="btn btn-secondary btn-sm" download>&#128196; Download Document</a>
                <?php endif; ?>

                <?php if (isLoggedIn() && isCustomer()): ?>
                    <div style="margin-top:20px; display:flex; align-items:center; gap:15px;">
                        <div class="qty-input">
                            <button type="button" onclick="decreaseQty(this.nextElementSibling)">-</button>
                            <input type="number" id="qty" value="1" min="1" max="<?= $product['stock'] ?>">
                            <button type="button" onclick="increaseQty(this.previousElementSibling)">+</button>
                        </div>
                        <button onclick="addToCart(<?= $product['id'] ?>, document.getElementById('qty').value)" class="btn btn-primary">Add to Cart</button>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="comments-section">
            <h2 class="section-title" style="text-align:left; margin-top:20px;">Customer Reviews</h2>

            <?php if (isLoggedIn() && isCustomer()): ?>
                <?php if ($comment_error): ?><div class="alert alert-danger"><?= $comment_error ?></div><?php endif; ?>
                <?php if ($comment_success): ?><div class="alert alert-success"><?= $comment_success ?></div><?php endif; ?>
                <form method="POST" style="background:#fff; padding:25px; border-radius:12px; box-shadow:0 2px 8px rgba(0,0,0,0.06); margin-bottom:25px;">
                    <h3 style="margin-bottom:15px;">Leave a Review</h3>
                    <div class="form-group">
                        <label>Rating</label>
                        <div style="font-size:1.8rem; cursor:pointer;">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <span id="star-<?= $i ?>" onclick="setRating(<?= $i ?>)" style="color:#ddd;">&#9733;</span>
                            <?php endfor; ?>
                        </div>
                        <input type="hidden" name="rating" id="rating-input" value="0">
                    </div>
                    <div class="form-group">
                        <label for="comment">Your Comment</label>
                        <textarea name="comment" id="comment" placeholder="Share your experience with this product..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Submit Review</button>
                </form>
            <?php endif; ?>

            <?php if (empty($comments)): ?>
                <p style="color:#888; padding:20px 0;">No reviews yet. Be the first to review this product!</p>
            <?php else:
                foreach ($comments as $c): ?>
                <div class="comment-card">
                    <div class="comment-header">
                        <span class="comment-author"><?= htmlspecialchars($c['full_name']) ?></span>
                        <span class="comment-date"><?= date('M d, Y', strtotime($c['created_at'])) ?></span>
                    </div>
                    <div class="stars">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <span style="color:<?= $i <= $c['rating'] ? '#f1c40f' : '#ddd' ?>;">&#9733;</span>
                        <?php endfor; ?>
                    </div>
                    <p><?= htmlspecialchars($c['comment']) ?></p>
                </div>
            <?php endforeach;
            endif; ?>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
