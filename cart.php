<?php
session_start();
require_once 'includes/functions.php';

global $pdo;

if (!isLoggedIn($pdo)) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
loadCartFromDB($user_id);

$cart_total = 0;
$selected_total = 0; 
$selected_items = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['selected_items'])) {
    $selected_items = array_map('intval', $_POST['selected_items']);
}

if (isset($_POST['remove_item'])) {
    $pid = (int)$_POST['product_id'];
    unset($_SESSION['cart'][$pid]);
    $stmt = $pdo->prepare("DELETE FROM user_carts WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$user_id, $pid]);
    $_SESSION['success'] = 'Item removed from cart!';
    header("Location: cart.php"); 
    exit;
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (isset($_SESSION['checkout_success']) && $_SESSION['checkout_success'] === true) {
    $_SESSION['cart'] = [];
    $stmt = $pdo->prepare("DELETE FROM user_carts WHERE user_id = ?");
    $stmt->execute([$user_id]);
    unset($_SESSION['checkout_success']);
    $_SESSION['success'] = 'Thank you for your purchase! Cart has been cleared.';
}

if (isset($_SESSION['success'])) {
    $success_msg = $_SESSION['success'];
    unset($_SESSION['success']);
}

include 'includes/header.php';
?>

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

.glass-card {
    background: var(--glass);
    backdrop-filter: blur(30px);
    border: 1px solid var(--glass-border);
    border-radius: 28px;
    overflow: hidden;
    box-shadow: 0 25px 60px rgba(0,0,0,0.4);
    margin-bottom: 2rem;
    display: flex;
    flex-direction: column;
    min-height: 500px; 
}

.header-section {
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    padding: 2rem;
    text-align: center;
    flex-shrink: 0;
}

.header-section i {
    font-size: 2.5rem;
    margin-bottom: 1rem;
    display: block;
    filter: drop-shadow(0 4px 12px rgba(0,0,0,0.3));
}

.header-section h4 {
    font-weight: 900;
    margin: 0;
    font-size: 1.8rem;
    text-shadow: 0 2px 10px rgba(0,0,0,0.3);
}

.cart-badge {
    background: rgba(255,255,255,0.2);
    backdrop-filter: blur(10px);
    color: white;
    padding: 0.5rem 1.5rem;
    border-radius: 25px;
    font-weight: 700;
    font-size: 1rem;
    display: inline-block;
    margin-top: 0.5rem;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
}

.card-body {
    flex: 1;
    padding: 2rem;
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.empty-state {
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    text-align: center;
    color: rgba(255,255,255,0.9);
}

.empty-state i {
    font-size: 6rem;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 1.5rem;
    filter: drop-shadow(0 8px 25px rgba(0,0,0,0.4));
}

.empty-state h5 {
    font-size: 1.8rem;
    font-weight: 800;
    margin-bottom: 1rem;
}

.empty-state p {
    font-size: 1.2rem;
    opacity: 0.8;
    max-width: 300px;
}

.select-all-container {
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 20px;
    padding: 1.25rem;
    margin-bottom: 1.5rem;
    flex-shrink: 0;
}

.custom-checkbox {
    width: 24px;
    height: 24px;
    border-radius: 8px;
    border: 2px solid rgba(255,255,255,0.3);
    background: rgba(255,255,255,0.1);
    position: relative;
    cursor: pointer;
    margin-right: 1rem;
    flex-shrink: 0;
    transition: all 0.3s ease;
}

.custom-checkbox:hover {
    border-color: var(--primary-light);
    box-shadow: 0 0 15px rgba(59,130,246,0.4);
}

.custom-checkbox input[type="checkbox"] {
    opacity: 0;
    position: absolute;
    width: 100%;
    height: 100%;
    cursor: pointer;
}

.custom-checkbox input:checked + label {
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    border-color: var(--primary-light);
}

.custom-checkbox input:checked + label::after {
    content: '✓';
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    color: white;
    font-size: 14px;
    font-weight: 900;
}

.custom-checkbox label {
    width: 100%;
    height: 100%;
    border-radius: 8px;
    display: block;
    transition: all 0.3s ease;
}

.cart-item {
    background: rgba(255,255,255,0.08);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.15);
    border-radius: 20px;
    padding: 1.5rem;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    transition: all 0.4s ease;
    flex-shrink: 0;
}

.cart-item:hover {
    background: rgba(255,255,255,0.15);
    transform: translateY(-2px);
    box-shadow: 0 15px 35px rgba(0,0,0,0.3);
}

.cart-img {
    width: 70px;
    height: 70px;
    border-radius: 16px;
    object-fit: cover;
    margin-right: 1.25rem;
    box-shadow: 0 8px 25px rgba(0,0,0,0.4);
    border: 2px solid rgba(255,255,255,0.3);
}

.cart-info h6 {
    font-size: 1.1rem;
    font-weight: 700;
    margin: 0 0 0.25rem 0;
    color: rgba(255,255,255,0.95);
    line-height: 1.3;
}

.cart-info small {
    color: rgba(255,255,255,0.7);
    font-size: 0.85rem;
    background: rgba(255,255,255,0.1);
    padding: 0.3rem 0.8rem;
    border-radius: 15px;
    font-weight: 600;
}

.price-main {
    color: var(--gold);
    font-weight: 900;
    font-size: 1.15rem;
}

.qty-tag {
    background: linear-gradient(135deg, rgba(245,158,11,0.2), rgba(251,191,36,0.2));
    color: var(--gold);
    padding: 0.4rem 0.9rem;
    border-radius: 20px;
    font-weight: 700;
    font-size: 0.9rem;
    border: 1px solid rgba(245,158,11,0.3);
}

.subtotal-price {
    color: rgba(255,255,255,0.95);
    font-weight: 800;
    font-size: 1.25rem;
    min-width: 85px;
}

.btn-remove {
    background: linear-gradient(135deg, rgba(239,68,68,0.2), rgba(248,113,113,0.2));
    border: 1px solid rgba(239,68,68,0.4);
    color: rgba(255,255,255,0.9);
    padding: 0.6rem 1rem;
    border-radius: 15px;
    font-weight: 700;
    font-size: 0.85rem;
    transition: all 0.3s ease;
}

.btn-remove:hover {
    background: linear-gradient(135deg, rgba(239,68,68,0.4), rgba(248,113,113,0.4));
    color: white;
    transform: translateY(-1px);
    box-shadow: 0 8px 20px rgba(239,68,68,0.3);
}

.summary-card {
    background: var(--glass);
    backdrop-filter: blur(30px);
    border: 1px solid var(--glass-border);
    border-radius: 28px;
    box-shadow: 0 25px 60px rgba(0,0,0,0.4);
    display: flex;
    flex-direction: column;
    min-height: 400px; 
}

.summary-header {
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    padding: 2rem;
    text-align: center;
    flex-shrink: 0;
}

.summary-header i { font-size: 2rem; margin-bottom: 0.75rem; }

.summary-body {
    flex: 1;
    padding: 2rem;
    display: flex;
    flex-direction: column;
    gap: 1rem;
    justify-content: space-between; 
}

.summary-item {
    display: flex;
    justify-content: space-between;
    font-weight: 600;
    font-size: 1.1rem;
    padding: 0.75rem 0;
    border-bottom: 1px solid rgba(255,255,255,0.1);
}

.summary-item:last-child { border-bottom: none; }

.summary-item span:first-child { opacity: 0.8; }

.summary-total {
    font-size: 1.6rem;
    font-weight: 900;
    color: var(--gold);
    margin-top: 1rem;
    padding: 1.5rem 0;
    border-top: 2px solid rgba(255,255,255,0.2);
    text-align: center;
    background: rgba(255,255,255,0.05);
    border-radius: 20px;
}

.btn-petshop {
    background: linear-gradient(135deg, var(--gold), #fbbf24);
    border: none;
    border-radius: 20px;
    padding: 1.25rem;
    font-weight: 800;
    font-size: 1.1rem;
    color: #1e293b;
    box-shadow: 0 15px 40px rgba(245,158,11,0.5);
    transition: all 0.4s ease;
    text-transform: uppercase;
    letter-spacing: 1px;
    flex-shrink: 0;
    margin-top: auto;
}

.btn-petshop:hover:not(:disabled) {
    transform: translateY(-3px);
    box-shadow: 0 25px 50px rgba(245,158,11,0.6);
}

.btn-petshop:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    transform: none;
}

@media (max-width: 992px) {
    .glass-card, .summary-card { 
        min-height: auto !important; 
        height: auto; 
    }
    .cart-item { 
        flex-direction: column; 
        gap: 1rem; 
        align-items: flex-start; 
    }
    .cart-img { margin-right: 0; }
    .main-container { padding: 1rem 0.5rem; }
}
</style>

<div class="main-container">
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="glass-card">
                <div class="header-section">
                    <i class="fas fa-shopping-cart"></i>
                    <h4>My Cart 
                        <span class="cart-badge"><?= count($_SESSION['cart']) ?> items</span>
                    </h4>
                </div>
                
                <div class="card-body">
                    <?php if (isset($success_msg)): ?>
                        <div style="background: rgba(16,185,129,0.2); border: 1px solid rgba(16,185,129,0.4); 
                                    border-radius: 20px; padding: 1.25rem; margin-bottom: 1.5rem; 
                                    backdrop-filter: blur(10px); color: rgba(255,255,255,0.95);">
                            <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success_msg) ?>
                        </div>
                    <?php endif; ?>

                    <?php if (empty($_SESSION['cart'])): ?>
                        <div class="empty-state">
                            <i class="fas fa-shopping-cart"></i>
                            <h5>Your cart is empty</h5>
                            <p>Discover amazing products for your pets!</p>
                            <a href="index.php" class="btn-petshop" style="width: auto;">
                                <i class="fas fa-store me-2"></i>Start Shopping
                            </a>
                        </div>
                    <?php else: ?>

                        <div class="select-all-container">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <label style="font-weight: 700; color: rgba(255,255,255,0.95); cursor: pointer;">
                                    <div class="custom-checkbox">
                                        <input type="checkbox" id="selectAll">
                                        <label for="selectAll"></label>
                                    </div>
                                    Select All (<?= count($_SESSION['cart']) ?> items)
                                </label>
                            </div>
                        </div>

                        <form method="POST" action="checkout.php" id="cartForm" style="display: contents;">

                        <?php foreach ($_SESSION['cart'] as $id => $qty): 
                            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
                            $stmt->execute([$id]);
                            $p = $stmt->fetch();
                            if ($p):
                                $sub = $p['price'] * $qty;
                                $cart_total += $sub;
                                $is_selected = in_array($id, $selected_items);
                                if ($is_selected) $selected_total += $sub;
                                
                                $img = 'assets/images/' . ($p['image'] ?? 'no-image.png');
                        ?>

                        <form method="POST" class="remove-form" 
                              onsubmit="return confirm('Remove <?= htmlspecialchars($p['name']) ?> from cart?')">
                            <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                            
                            <div class="cart-item">
                                <div class="custom-checkbox">
                                    <input type="checkbox" name="selected_items[]" value="<?= $id ?>" 
                                           id="item_<?= $id ?>" <?= $is_selected ? 'checked' : '' ?> form="cartForm">
                                    <label for="item_<?= $id ?>"></label>
                                </div>
                                
                                <img src="<?= htmlspecialchars($img) ?>" class="cart-img" 
                                     alt="<?= htmlspecialchars($p['name']) ?>" 
                                     onerror="this.src='assets/images/no-image.png'">
                                
                                <div class="flex-grow-1">
                                    <h6><?= htmlspecialchars($p['name']) ?></h6>
                                    <small><?= htmlspecialchars($p['category_name'] ?? 'Pet Supplies') ?></small>
                                    <div class="mt-2 d-flex align-items-center gap-2">
                                        <span class="price-main">₱<?= number_format($p['price'], 0) ?></span>
                                        <span style="opacity: 0.7;">×</span>
                                        <span class="qty-tag"><?= $qty ?></span>
                                    </div>
                                </div>
                                
                                <div class="text-end">
                                                                       <div class="subtotal-price mb-3">₱<?= number_format($sub, 0) ?></div>
                                    <button type="submit" name="remove_item" class="btn btn-remove">
                                        <i class="fas fa-trash"></i> Remove
                                    </button>
                                </div>
                            </div>
                        </form>
                        
                        <?php endif; endforeach; ?>
                        </form>

                    <?php endif; ?>
                </div>
            </div>
        </div>
        <!-- 🟦 SUMMARY (4 columns) -->
        <div class="col-lg-4">
            <div class="summary-card">
                <div class="summary-header">
                    <i class="fas fa-receipt"></i>
                    <h4>Order Summary</h4>
                </div>
                
                <div class="summary-body">
                    <div class="summary-item">
                        <span>Total Items:</span>
                        <strong id="selectedCount"><?= count($_SESSION['cart']) ?></strong>
                    </div>
                    
                    <?php if (!empty($_SESSION['cart'])): ?>
                    <div class="summary-item">
                        <span>Selected Items:</span>
                        <strong id="selectedCountLive">0</strong>
                    </div>
                    <?php endif; ?>
                    
                    <div class="summary-item">
                        <span>Subtotal:</span>
                        <strong id="selectedSubtotal" class="price-main">₱0</strong>
                    </div>
                    
                    <div class="summary-item">
                        <span>Shipping:</span>
                        <span class="price-main">FREE</span>
                    </div>
                    
                    <div class="summary-total">
                        TOTAL <strong id="selectedTotal">₱0</strong>
                    </div>
                    
                    <?php if (!empty($_SESSION['cart'])): ?>
                    <button type="button" onclick="checkoutSelected()" 
                            class="btn-petshop" id="checkoutBtn">
                        <i class="fas fa-credit-card me-2"></i>
                        Checkout (₱<span id="checkoutAmount">0</span>)
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>


<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<script>
function checkoutSelected() {
    const form = document.getElementById('cartForm');
    const checked = document.querySelectorAll('input[name="selected_items[]"]:checked');
    if (checked.length === 0) {
        alert('Please select at least one item to checkout.');
        return;
    }
    form.submit();
}

document.addEventListener('DOMContentLoaded', function() {
    const checkboxes = document.querySelectorAll('input[name="selected_items[]"]');
    const selectAll = document.getElementById('selectAll');
    const selectedCountLiveEl = document.getElementById('selectedCountLive');
    const selectedSubtotalEl = document.getElementById('selectedSubtotal');
    const selectedTotalEl = document.getElementById('selectedTotal');
    const checkoutAmountEl = document.getElementById('checkoutAmount');
    const checkoutBtn = document.getElementById('checkoutBtn');
    
    let selectedItems = 0;
    let selectedTotal = 0;
    
    checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateSummary);
    });
    
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            checkboxes.forEach(cb => cb.checked = this.checked);
            updateSummary();
        });
    }
    
    function updateSummary() {
        selectedItems = 0;
        selectedTotal = 0;
        
        checkboxes.forEach(checkbox => {
            if (checkbox.checked) {
                selectedItems++;
                const itemDiv = checkbox.closest('.cart-item');
                const subtotalText = itemDiv.querySelector('.subtotal-price').textContent;
                const subtotal = parseFloat(subtotalText.replace(/[₱,]/g, ''));
                selectedTotal += subtotal;
            }
        });
        
        selectedCountLiveEl.textContent = selectedItems;
        selectedSubtotalEl.textContent = '₱' + selectedTotal.toLocaleString('en-PH');
        selectedTotalEl.textContent = '₱' + selectedTotal.toLocaleString('en-PH');
        checkoutAmountEl.textContent = selectedTotal.toLocaleString('en-PH');
        
        checkoutBtn.disabled = selectedItems === 0;
        if (selectAll) {
            selectAll.checked = selectedItems === checkboxes.length;
        }
    }
    
    updateSummary();
});
</script>
