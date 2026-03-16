<?php
require_once 'config/db.php';

if (!isLoggedIn()) {
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        echo json_encode(['success' => false, 'message' => 'Please login first']);
        exit;
    }
    redirect('login.php');
}

$action = $_POST['action'] ?? '';
$product_id = intval($_POST['product_id'] ?? 0);
$quantity = intval($_POST['quantity'] ?? 1);

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

switch ($action) {
    case 'add':
        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id] += $quantity;
        } else {
            $_SESSION['cart'][$product_id] = $quantity;
        }
        break;

    case 'update':
        if ($quantity > 0) {
            $_SESSION['cart'][$product_id] = $quantity;
        } else {
            unset($_SESSION['cart'][$product_id]);
        }
        break;

    case 'remove':
        unset($_SESSION['cart'][$product_id]);
        break;

    case 'clear':
        $_SESSION['cart'] = [];
        break;
}

// If AJAX request
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    echo json_encode([
        'success' => true,
        'cart_count' => array_sum($_SESSION['cart']),
        'message' => 'Cart updated'
    ]);
    exit;
}

redirect('cart.php');
?>
