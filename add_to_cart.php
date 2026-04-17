<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/functions.php';

if (isset($_POST['add_to_cart'])) {
    $product_id = (int)$_POST['product_id']; 
    $quantity = 1;
    $stmt = $pdo->prepare("SELECT id, name, price, stock FROM products WHERE id = ? AND status = 'active'");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        $_SESSION['error'] = "Product not found!";
        header("Location: index.php");
        exit();
    }
    
    if ($product['stock'] < 1) {
        $_SESSION['error'] = "Out of stock!";
        header("Location: index.php");
        exit();
    }

  
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }


    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id] += $quantity;
    } else {
        $_SESSION['cart'][$product_id] = $quantity;
    }


    if (isLoggedIn()) {
        if (function_exists('saveCartToDB')) {
            saveCartToDB($_SESSION['user_id']);
        }
    }
    
    $_SESSION['success'] = "Added to cart: " . $product['name'];
    
  
    $referer = $_SERVER['HTTP_REFERER'] ?? 'index.php';
    header("Location: " . $referer);
    exit();
} else {
    header("Location: index.php");
    exit();
}
?>