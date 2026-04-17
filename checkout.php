<?php
session_start();
require_once 'includes/functions.php';

global $pdo;

if (!isLoggedIn($pdo) || empty($_SESSION['cart'])) {
    header('Location: index.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$selected_items = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['selected_items'])) {
    $selected_items = array_map('intval', $_POST['selected_items']);
}

if (empty($selected_items)) {
    header("Location: cart.php");
    exit;
}

$error = '';
$cart_total = 0;
$checkout_items = [];

foreach ($selected_items as $id) {
    if (!isset($_SESSION['cart'][$id])) continue;

    $qty = $_SESSION['cart'][$id];

    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $p = $stmt->fetch();

    if ($p) {
        $cart_total += ($p['price'] * $qty);
        $checkout_items[] = ['product' => $p, 'qty' => $qty];
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['place_order'])) {
    $full_name = trim($_POST['full_name']);
    $address = trim($_POST['shipping_address']);

    if (empty($full_name) || empty($address)) {
        $error = "Palihog butangi og Full Name ug Shipping Address!";
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, shipping_address, status) VALUES (?, ?, ?, 'pending')");
            $stmt->execute([$user_id, $cart_total, $address]);
            $order_id = $pdo->lastInsertId();
            
            foreach ($checkout_items as $item) {
                $p_id = $item['product']['id'];
                $qty = $item['qty'];
                $price = $item['product']['price'];

                $stmt_item = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                $stmt_item->execute([$order_id, $p_id, $qty, $price]);

                $stmt_stock = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                $stmt_stock->execute([$qty, $p_id]);

                unset($_SESSION['cart'][$p_id]);
                $stmt_del = $pdo->prepare("DELETE FROM user_carts WHERE user_id = ? AND product_id = ?");
                $stmt_del->execute([$user_id, $p_id]);
            }

            $pdo->commit();
            $_SESSION['success'] = "Order placed successfully!";
            header("Location: orders.php");
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Naay problema: " . $e->getMessage();
        }
    }
}
?>

<?php include 'includes/header.php'; ?>

<style>
:root {
    --primary: #1e40af;
    --primary-light: #3b82f6;
    --accent: #8b5cf6;
    --gold: #f59e0b;
    --glass: rgba(255, 255, 255, 0.1);
    --glass-border: rgba(255, 255, 255, 0.2);
}

* { font-family: 'Inter', sans-serif; box-sizing: border-box; }

body {
    background: 
        radial-gradient(ellipse 80% 50% at 50% -20%, rgba(27, 100, 240, 0.3) 0%, transparent 50%),
        radial-gradient(ellipse 50% 50% at 20% 80%, rgba(139, 92, 246, 0.3) 0%, transparent 50%),
        radial-gradient(ellipse 50% 50% at 80% 20%, rgba(245, 158, 11, 0.2) 0%, transparent 50%),
        linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #1e3a8a 100%);
    min-height: 100vh;
    color: white;
    position: relative;
    overflow-x: hidden;
    padding: 2rem 1rem;
}

.main-container {
    max-width: 1400px;
    margin: 0 auto;
    position: relative;
    z-index: 10;
}

.page-header {
    background: var(--glass);
    backdrop-filter: blur(30px);
    border: 1px solid var(--glass-border);
    border-radius: 28px;
    padding: 3rem 2.5rem;
    text-align: center;
    box-shadow: 0 25px 60px rgba(0,0,0,0.4);
    margin-bottom: 2.5rem;
}

.page-header i {
    font-size: 3.5rem;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 1.5rem;
    filter: drop-shadow(0 8px 25px rgba(0,0,0,0.4));
}

.page-header h1 {
    font-weight: 900;
    font-size: 2.8rem;
    margin: 0 0 0.5rem 0;
    text-shadow: 0 2px 10px rgba(0,0,0,0.3);
}

.checkout-grid {
    display: grid;
    grid-template-columns: 1fr 420px;
    gap: 2.5rem;
    align-items: start;
}

.form-card {
    background: var(--glass);
    backdrop-filter: blur(30px);
    border: 1px solid var(--glass-border);
    border-radius: 28px;
    padding: 2.5rem;
    box-shadow: 0 25px 60px rgba(0,0,0,0.4);
    height: fit-content;
}

.form-header {
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    padding: 1.75rem 2rem;
    border-radius: 20px;
    text-align: center;
    color: white;
    margin: -2.5rem -2.5rem 2rem -2.5rem;
}

.form-header h4 {
    font-weight: 900;
    margin: 0;
    font-size: 1.4rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 1rem;
}

.form-group {
    margin-bottom: 1.75rem;
}

.form-label {
    font-weight: 700;
    margin-bottom: 0.75rem;
    color: rgba(255,255,255,0.95);
    font-size: 1.05rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.form-control, .form-select, textarea.form-control {
    background: rgba(255,255,255,0.15);
    backdrop-filter: blur(15px);
    border: 1px solid rgba(255,255,255,0.3);
    border-radius: 20px;
    color: rgba(0, 0, 0, 0.95);
    padding: 1rem 1.25rem;
    font-size: 1rem;
    transition: all 0.3s ease;
    height: auto;
}

.form-control:focus, .form-select:focus, textarea.form-control:focus {
    background: rgba(255,255,255,0.2);
    border-color: var(--primary-light);
    box-shadow: 0 0 0 0.25rem rgba(59,130,246,0.25);
    color: white;
    transform: translateY(-1px);
}

.form-control::placeholder {
    color: rgba(10, 9, 9, 0.6);
}

.form-control option {
    background: #1e293b;
    color: white;
}


.summary-card {
    background: var(--glass);
    backdrop-filter: blur(30px);
    border: 1px solid var(--glass-border);
    border-radius: 28px;
    padding: 0;
    box-shadow: 0 25px 60px rgba(0,0,0,0.4);
    height: fit-content;
    display: flex;
    flex-direction: column;
    min-height: 480px; 
}

.summary-header {
    background: linear-gradient(135deg, var(--gold), #fbbf24);
    padding: 2rem 2rem;
    color: #1e293b;
    text-align: center;
    flex-shrink: 0;
}

.summary-header h4 {
    font-weight: 900;
    margin: 0 0 0.25rem 0;
    font-size: 1.6rem;
    text-shadow: 0 2px 8px rgba(0,0,0,0.2);
}

.summary-items-container {
    flex: 1;
    padding: 1.5rem 2rem;
    display: flex;
    flex-direction: column;
    gap: 1rem;
    overflow-y: auto;
    max-height: 300px; 
}

.summary-item {
    padding: 1rem 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid rgba(255,255,255,0.1);
    color: rgba(255,255,255,0.9);
    font-weight: 600;
    font-size: 1rem;
}

.summary-item:last-child {
    border-bottom: none;
    margin-top: auto;
    padding-top: 1.5rem;
    padding-bottom: 0;
    background: rgba(255,255,255,0.08);
    border-radius: 0 0 0 20px;
    margin: 1rem -2rem -1.5rem -2rem;
    padding: 1.5rem 2rem;
}

.summary-item span:first-child {
    opacity: 0.85;
    font-weight: 600;
}

.summary-total {
    color: var(--gold) !important;
    font-weight: 900 !important;
    font-size: 1.6rem !important;
}

.order-btn-container {
    padding: 0 2rem 2rem 2rem;
    border-top: 1px solid rgba(255,255,255,0.15);
}

.order-btn {
    background: linear-gradient(135deg, var(--gold), #fbbf24);
    border: none;
    border-radius: 25px;
    padding: 1.5rem 2rem;
    font-weight: 900;
    font-size: 1.2rem;
    color: #1e293b;
    box-shadow: 0 20px 50px rgba(245,158,11,0.5);
    transition: all 0.4s ease;
    text-transform: uppercase;
    letter-spacing: 1px;
    width: 100%;
    cursor: pointer;
}

.order-btn:hover:not(:disabled) {
    transform: translateY(-4px);
    box-shadow: 0 30px 60px rgba(245,158,11,0.6);
    color: #1e293b;
}

.payment-info {
    background: rgba(255,255,255,0.15);
    border-radius: 16px;
    padding: 1rem;
    margin-top: 0.75rem;
    text-align: center;
    color: #1e293b !important; 
    font-weight: 700;
    font-size: 0.95rem;
    border: 1px solid rgba(255,255,255,0.2);
}

.error-alert {
    background: rgba(239,68,68,0.2);
    border: 1px solid rgba(239,68,68,0.4);
    border-radius: 20px;
    padding: 1.5rem;
    backdrop-filter: blur(10px);
    color: rgba(255,255,255,0.95);
    margin-bottom: 2rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}

@media (max-width: 992px) {
    .checkout-grid {
        grid-template-columns: 1fr;
        gap: 2rem;
    }
    
    .form-card, .summary-card {
        margin-bottom: 2rem;
    }
}
</style>

<div class="main-container">
    <div class="page-header">
        <i class="fas fa-credit-card"></i>
        <h1>Secure Checkout</h1>
        <p style="opacity: 0.9; font-size: 1.2rem; font-weight: 500;">Review your order and complete purchase</p>
    </div>

    <?php if ($error): ?>
        <div class="error-alert">
            <i class="fas fa-exclamation-triangle" style="font-size: 1.5rem;"></i>
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        
        <?php foreach ($selected_items as $id): ?>
            <input type="hidden" name="selected_items[]" value="<?= $id ?>">
        <?php endforeach; ?>

        <div class="checkout-grid">
          
            <div class="form-card">
                <div class="form-header">
                    <i class="fas fa-truck"></i>
                    <h4>Shipping Information</h4>
                </div>

                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-user"></i> Full Name
                    </label>
                    <input type="text" name="full_name" class="form-control" 
                           value="<?= htmlspecialchars($_SESSION['name'] ?? '') ?>" required
                           placeholder="Enter your full name">
                </div>

                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-map-marker-alt"></i> Shipping Address
                    </label>
                    <textarea name="shipping_address" class="form-control" rows="5" required
                              placeholder="Enter complete shipping address (house no., street, barangay, city)"></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-wallet"></i> Payment Method
                    </label>
                    <select class="form-select" disabled>
                        <option selected>Cash on Delivery (COD)</option>
                    </select>
                    <small style="opacity: 0.8; font-size: 0.9rem;">COD available nationwide</small>
                </div>
            </div>

           
<div class="summary-card">
    <div class="summary-header">
        <h4>Order Summary</h4>
        <div style="font-size: 1.1rem; opacity: 0.9;"><?= count($checkout_items) ?> Items</div>
    </div>

    <div class="summary-items-container">
        <?php foreach ($checkout_items as $item): ?>
            <div class="summary-item">
                <span><?= $item['qty'] ?>x <?= htmlspecialchars(substr($item['product']['name'], 0, 30)) ?><?= strlen($item['product']['name']) > 30 ? '...' : '' ?></span>
                <span>₱<?= number_format($item['product']['price'] * $item['qty'], 0) ?></span>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="order-btn-container">
        <div class="summary-item">
            <span>Total:</span>
            <span class="summary-total">₱<?= number_format($cart_total, 0) ?></span>
        </div>
        
        <button type="submit" name="place_order" class="order-btn">
            <i class="fas fa-check-circle me-2"></i>
            PLACE ORDER NOW
        </button>
    </div>
</div>
    </form>
</div>


<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

