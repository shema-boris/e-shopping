<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Shopping - Your Online Store</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="index.php" class="logo"><span>E-</span>Shopping</a>
            <div class="hamburger" onclick="this.nextElementSibling.classList.toggle('active')">
                <span></span><span></span><span></span>
            </div>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="products.php">Products</a></li>
                <li><a href="contact.php">Contact</a></li>
                <?php if (isLoggedIn()): ?>
                    <?php if (isAdmin()): ?>
                        <li><a href="admin_dashboard.php">Admin Panel</a></li>
                    <?php elseif (isSeller()): ?>
                        <li><a href="seller_dashboard.php">Dashboard</a></li>
                    <?php endif; ?>
                    <?php if (isCustomer()): ?>
                        <li><a href="cart.php">Cart <span class="cart-count"><?= isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0 ?></span></a></li>
                    <?php endif; ?>
                    <li><a href="profile.php">Profile</a></li>
                    <li><a href="logout.php" class="btn-nav">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php" class="btn-nav">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
