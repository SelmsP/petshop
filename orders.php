<?php
require_once 'includes/functions.php';

global $pdo; 

if (!isLoggedIn($pdo)) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

if (isset($_POST['cancel_order_id'])) {
    $order_id = (int)$_POST['cancel_order_id'];
    
    $check_stmt = $pdo->prepare("SELECT id, status FROM orders WHERE id = ? AND user_id = ?");
    $check_stmt->execute([$order_id, $user_id]);
    $order = $check_stmt->fetch();
    
    if ($order && in_array($order['status'], ['pending', 'processing'])) {
        $cancel_stmt = $pdo->prepare("UPDATE orders SET status = 'cancelled', updated_at = NOW() WHERE id = ?");
        $cancel_stmt->execute([$order_id]);
        $_SESSION['success'] = "Order #{$order_id} has been cancelled successfully!";
    } else {
        $_SESSION['error'] = "Cannot cancel this order. It may already be shipped or doesn't belong to you.";
    }
    
    header('Location: orders.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? AND status != 'cancelled' ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();
?>

<?php include 'includes/header.php'; ?>

<style>
:root {
    --primary: #1e40af;
    --primary-light: #3b82f6;
    --accent: #8b5cf6;
    --gold: #ece8df;
    --glass: rgba(1, 104, 73, 0.1);
    --glass-border: rgba(226, 214, 214, 0.2);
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
    margin: 0 0 0.75rem 0;
    text-shadow: 0 2px 10px rgba(0,0,0,0.3);
}

.page-count {
    font-size: 1.3rem;
    opacity: 0.95;
    font-weight: 700;
    margin-bottom: 2rem;
}

.btn-petshop {
    background: linear-gradient(135deg, var(--gold), #fbbf24);
    border: none;
    border-radius: 25px;
    padding: 1.25rem 2.5rem;
    font-weight: 800;
    font-size: 1.1rem;
    color: #1e293b;
    box-shadow: 0 15px 40px rgba(245,158,11,0.5);
    transition: all 0.4s ease;
    text-transform: uppercase;
    letter-spacing: 1px;
    text-decoration: none;
    display: inline-block;
}

.btn-petshop:hover {
    transform: translateY(-3px);
    box-shadow: 0 25px 50px rgba(226, 221, 212, 0.6);
}

.empty-state {
    background: var(--glass);
    backdrop-filter: blur(30px);
    border: 1px solid var(--glass-border);
    border-radius: 28px;
    padding: 5rem 3rem;
    text-align: center;
    box-shadow: 0 25px 60px rgba(0,0,0,0.4);
    height: 60vh;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
}

.empty-state i {
    font-size: 7rem;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 2rem;
    filter: drop-shadow(0 12px 35px rgba(0,0,0,0.4));
}

.empty-state h2 {
    font-size: 2.5rem;
    font-weight: 900;
    margin-bottom: 1.25rem;
    text-shadow: 0 2px 10px rgba(0,0,0,0.3);
}

.empty-state p {
    font-size: 1.3rem;
    opacity: 0.9;
    max-width: 400px;
    line-height: 1.6;
}

.orders-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(420px, 1fr));
    gap: 2rem;
}

.order-card {
    background: var(--glass);
    backdrop-filter: blur(30px);
    border: 1px solid var(--glass-border);
    border-radius: 28px;
    overflow: hidden;
    box-shadow: 0 25px 60px rgba(0,0,0,0.4);
    transition: all 0.4s ease;
    display: flex;
    flex-direction: column;
    height: 100%;
}

.order-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 35px 70px rgba(0,0,0,0.5);
}

.order-header {
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    padding: 2.5rem 2rem;
    color: white;
    flex-shrink: 0;
}

.order-number {
    font-size: 1.8rem;
    font-weight: 900;
    margin-bottom: 0.5rem;
    letter-spacing: -0.03em;
    text-shadow: 0 2px 10px rgba(0,0,0,0.3);
}

.order-date {
    font-size: 1.1rem;
    opacity: 0.95;
    font-weight: 600;
}

.status-badge {
    padding: 0.75rem 1.5rem;
    border-radius: 25px;
    font-weight: 800;
    font-size: 0.95rem;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-top: 1rem;
    display: inline-block;
    box-shadow: 0 8px 25px rgba(0,0,0,0.3);
}

.status-pending { 
    background: linear-gradient(135deg, rgba(245,158,11,0.2), rgba(251,191,36,0.2));
    color: var(--gold); 
    border: 1px solid rgba(245,158,11,0.4);
}
.status-processing { 
    background: linear-gradient(135deg, rgba(59,130,246,0.2), rgba(96,165,250,0.2));
    color: var(--primary-light); 
    border: 1px solid rgba(59,130,246,0.4);
}
.status-shipped { 
    background: linear-gradient(135deg, rgba(34,197,94,0.2), rgba(74,222,128,0.2));
    color: #e9f5ee; 
    border: 1px solid rgba(34,197,94,0.4);
}
.status-delivered { 
    background: linear-gradient(135deg, rgba(16,185,129,0.3), rgba(34,197,94,0.3));
    color: #edf8f5; 
    border: 1px solid rgba(16,185,129,0.5);
}

.order-body {
    flex: 1;
    padding: 2.5rem;
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
    color: rgba(255,255,255,0.95); 
}

.total-preview {
    text-align: center;
    padding: 2rem 1.5rem;
    background: rgba(255,255,255,0.15);
    border-radius: 20px;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.2);
    color: rgba(255,255,255,0.95); 
}

.total-label {
    font-size: 1rem;
    opacity: 0.9;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 0.5rem;
    color: rgba(255,255,255,0.9);
}

.total-amount {
    font-size: 2.2rem;
    font-weight: 900;
    background: linear-gradient(135deg, var(--gold), #fbbf24);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    color: rgba(255,255,255,0.95) !important; 
}

.address-preview {
    background: rgba(255,255,255,0.12);
    padding: 1.5rem;
    border-radius: 20px;
    font-size: 1rem;
    line-height: 1.6;
    border: 1px solid rgba(255,255,255,0.15);
    backdrop-filter: blur(10px);
    color: rgba(255,255,255,0.9); 
}

.action-buttons {
    display: flex;
    flex-direction: column;
    gap: 1rem;
    margin-top: auto;
}

.btn-view {
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    border: none;
    color: white;
    padding: 1.25rem;
    border-radius: 20px;
    font-weight: 800;
    font-size: 1rem;
    box-shadow: 0 15px 40px rgba(30,64,175,0.4);
    transition: all 0.4s ease;
    text-decoration: none;
    text-align: center;
}

.btn-view:hover {
    transform: translateY(-3px);
    box-shadow: 0 25px 50px rgba(30,64,175,0.5);
    color: white;
}

.btn-cancel {
    background: linear-gradient(135deg, rgba(239,68,68,0.2), rgba(248,113,113,0.2));
    border: 2px solid rgba(239,68,68,0.4);
    color: rgba(255,255,255,0.95);
    padding: 1.25rem;
    border-radius: 20px;
    font-weight: 800;
    font-size: 1rem;
    box-shadow: 0 15px 40px rgba(239,68,68,0.3);
    transition: all 0.4s ease;
    cursor: pointer;
}

.btn-cancel:hover:not(:disabled) {
    background: linear-gradient(135deg, rgba(239,68,68,0.4), rgba(248,113,113,0.4));
    color: white;
    transform: translateY(-3px);
    box-shadow: 0 25px 50px rgba(239,68,68,0.4);
}

.btn-cancel:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

@media (max-width: 992px) {
    .orders-grid {
        grid-template-columns: 1fr;
        gap: 1.5rem;
    }
    
    .page-header {
        padding: 2.5rem 2rem;
    }
    
    .page-header h1 {
        font-size: 2.2rem;
    }
    
    .order-body {
        padding: 2rem 1.5rem;
    }
}
</style>

<div class="main-container">
    <?php if (isset($_SESSION['success'])): ?>
        <div style="background: rgba(16,185,129,0.2); border: 1px solid rgba(16,185,129,0.4); 
                    border-radius: 20px; padding: 1.5rem; margin-bottom: 2rem; 
                    backdrop-filter: blur(10px); color: rgba(255,255,255,0.95); text-align: center;">
            <i class="fas fa-check-circle me-3" style="font-size: 1.5rem;"></i>
            <?= htmlspecialchars($_SESSION['success']) ?>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div style="background: rgba(239,68,68,0.2); border: 1px solid rgba(239,68,68,0.4); 
                    border-radius: 20px; padding: 1.5rem; margin-bottom: 2rem; 
                    backdrop-filter: blur(10px); color: rgba(255,255,255,0.95); text-align: center;">
            <i class="fas fa-exclamation-triangle me-3" style="font-size: 1.5rem;"></i>
            <?= htmlspecialchars($_SESSION['error']) ?>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <div class="page-header">
        <i class="fas fa-boxes-stacked"></i>
        <h1>My Orders</h1>
        <div class="page-count"><?= count($orders) ?> total orders</div>
        <a href="index.php" class="btn-petshop">
            <i class="fas fa-shopping-bag me-2"></i>Continue Shopping
        </a>
    </div>

    <?php if (empty($orders)): ?>
        <div class="empty-state">
            <i class="fas fa-box-open"></i>
            <h2>No Orders Yet</h2>
            <p>Add amazing products to your cart and complete your first purchase!</p>
            <a href="index.php" class="btn-petshop">
                <i class="fas fa-store me-2"></i>Start Shopping
            </a>
        </div>
    <?php else: ?>
        <div class="orders-grid">
            <?php foreach ($orders as $order): ?>
                <?php 
                $status = strtolower($order['status'] ?? 'pending');
                $statusConfig = [
                    'pending' => ['status-pending', 'Pending'],
                    'processing' => ['status-processing', 'Processing'],
                    'shipped' => ['status-shipped', 'Shipped'],
                    'delivered' => ['status-delivered', 'Delivered']
                ];
                $badgeClass = $statusConfig[$status][0] ?? 'status-pending';
                $badgeText = $statusConfig[$status][1] ?? ucfirst($status);
                $canCancel = in_array($status, ['pending', 'processing']);
                ?>
                
                <div class="order-card">
                    <div class="order-header">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
                            <div>
                                <div class="order-number">Order #<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></div>
                                <div class="order-date"><?= date('M j, Y \a\t g:i A', strtotime($order['created_at'])) ?></div>
                            </div>
                            <span class="status-badge <?= $badgeClass ?>"><?= $badgeText ?></span>
                        </div>
                    </div>
                    
                    <div class="order-body">
                        <div class="total-preview">
                            <div class="total-label">Total Amount</div>
                            <div class="total-amount">₱<?= number_format($order['total_amount'], 2) ?></div>
                        </div>
                        
                        <div class="address-preview">
                            <?= htmlspecialchars($order['shipping_address'] ?? 'Shipping address not available') ?>
                        </div>
                        
                        <div class="action-buttons">
                            <a href="order_details.php?id=<?= $order['id'] ?>" class="btn-view">
                                <i class="fas fa-eye me-2"></i>View Details
                            </a>
                            
                            <?php if ($canCancel): ?>
                                <form method="POST" style="display: contents;" onsubmit="return confirmCancel(event, <?= $order['id'] ?>)">
                                    <input type="hidden" name="cancel_order_id" value="<?= $order['id'] ?>">
                                    <button type="submit" class="btn-cancel" id="cancel-btn-<?= $order['id'] ?>">
                                        <i class="fas fa-times-circle me-2"></i>Cancel Order
                                    </button>
                                </form>
                            <?php endif; ?>
                                                </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>


<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<script>
function confirmCancel(event, orderId) {
    if (!confirm('Are you sure you want to cancel this order? This action cannot be undone.')) {
        event.preventDefault();
        return false;
    }
    
    const btn = document.getElementById('cancel-btn-' + orderId);
    const originalText = btn.innerHTML;
    

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Cancelling...';
    btn.style.opacity = '0.7';
    
    return true;
}
</script>