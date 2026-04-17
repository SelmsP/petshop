<?php
require_once 'includes/functions.php';

global $pdo;

if (!isLoggedIn($pdo) || !isset($_GET['id'])) {
    exit('<div class="alert alert-danger">Access Denied.</div>');
}

$order_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("
    SELECT o.*, u.name as user_name, u.email as user_email
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch();

if (!$order) {
    exit('<div class="alert alert-danger">Order not found.</div>');
}

$stmt_items = $pdo->prepare("
    SELECT oi.*, p.name as product_name, p.image
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$stmt_items->execute([$order_id]);
$items = $stmt_items->fetchAll();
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

.back-btn {
    background: rgba(255,255,255,0.15);
    backdrop-filter: blur(20px);
    border: 1px solid var(--glass-border);
    color: rgba(255,255,255,0.95);
    padding: 1rem 2rem;
    border-radius: 25px;
    text-decoration: none;
    font-weight: 700;
    font-size: 1.1rem;
    display: inline-flex;
    align-items: center;
    gap: 0.75rem;
    box-shadow: 0 15px 40px rgba(0,0,0,0.3);
    transition: all 0.4s ease;
    margin-bottom: 2rem;
}

.back-btn:hover {
    background: rgba(255,255,255,0.2);
    transform: translateY(-3px);
    box-shadow: 0 25px 50px rgba(0,0,0,0.4);
    color: white;
}

.order-header-card {
    background: var(--glass);
    backdrop-filter: blur(30px);
    border: 1px solid var(--glass-border);
    border-radius: 28px;
    padding: 2.5rem;
    text-align: center;
    box-shadow: 0 25px 60px rgba(0,0,0,0.4);
    margin-bottom: 2rem;
}

.order-header-card h2 {
    font-weight: 900;
    font-size: 2.3rem;
    margin-bottom: 0.75rem;
    text-shadow: 0 2px 10px rgba(0,0,0,0.3);
}

.order-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    margin-top: 1.5rem;
    padding-top: 1.5rem;
    border-top: 1px solid rgba(255,255,255,0.15);
}

.order-date {
    font-size: 1.15rem;
    opacity: 0.9;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.status-badge {
    padding: 0.875rem 1.75rem;
    border-radius: 25px;
    font-weight: 800;
    font-size: 1rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.3);
}

.status-pending { 
    background: linear-gradient(135deg, rgba(245,158,11,0.3), rgba(251,191,36,0.3));
    color: var(--gold); 
    border: 1px solid rgba(245,158,11,0.5);
}
.status-processing { 
    background: linear-gradient(135deg, rgba(59,130,246,0.3), rgba(96,165,250,0.3));
    color: var(--primary-light); 
    border: 1px solid rgba(59,130,246,0.5);
}
.status-shipped { 
    background: linear-gradient(135deg, rgba(34,197,94,0.3), rgba(74,222,128,0.3));
    color: #22c55e; 
    border: 1px solid rgba(34,197,94,0.5);
}
.status-delivered { 
    background: linear-gradient(135deg, rgba(16,185,129,0.4), rgba(34,197,94,0.4));
    color: #ecf1f0; 
    border: 1px solid rgba(16,185,129,0.6);
}

.items-card {
    background: var(--glass);
    backdrop-filter: blur(30px);
    border: 1px solid var(--glass-border);
    border-radius: 28px;
    box-shadow: 0 25px 60px rgba(0,0,0,0.4);
    overflow: hidden;
    max-height: 550px;
}

.items-header {
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    padding: 1.75rem 2rem;
    color: white;
    flex-shrink: 0;
}

.items-header h4 {
    font-weight: 900;
    font-size: 1.6rem;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.items-table {
    width: 100%;
    border-collapse: collapse;
}

.items-table th {
    padding: 1.25rem 1.75rem;
    text-align: left;
    font-weight: 700;
    font-size: 1rem;
    color: rgba(255,255,255,0.95);
    border-bottom: 1px solid rgba(255,255,255,0.15);
}

.items-table td {
    padding: 1.25rem 1.75rem;
    vertical-align: middle;
    border-bottom: 1px solid rgba(255,255,255,0.1);
    color: rgba(255,255,255,0.9);
}

.product-row {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.product-img {
    width: 60px;
    height: 60px;
    border-radius: 16px;
    object-fit: cover;
    box-shadow: 0 8px 25px rgba(0,0,0,0.4);
    border: 2px solid rgba(255,255,255,0.3);
}

.product-info h6 {
    font-weight: 700;
    margin: 0 0 0.25rem 0;
    font-size: 1.1rem;
}

.price-col {
    font-weight: 700;
    color: var(--gold);
    font-size: 1.15rem;
    text-align: center;
    min-width: 80px;
}

.qty-col {
    font-weight: 700;
    text-align: center;
    background: rgba(255,255,255,0.15);
    padding: 0.75rem 1.25rem;
    border-radius: 20px;
    font-size: 1.1rem;
    min-width: 60px;
}

.subtotal-col {
    font-weight: 900;
    font-size: 1.25rem;
    color: var(--gold);
    text-align: right;
    min-width: 100px;
}

.total-row {
    background: rgba(255,255,255,0.15);
    border-top: 2px solid rgba(255,255,255,0.2);
}

.total-row td {
    padding: 1.75rem 2rem;
    font-size: 1.4rem;
}

.total-label {
    font-weight: 800;
    opacity: 0.95;
}

.total-amount {
    font-weight: 900;
    color: var(--gold) !important;
    font-size: 1.8rem;
    text-align: right;
}

.info-section {
    height: 100%;
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.info-card {
    background: var(--glass);
    backdrop-filter: blur(25px);
    border: 1px solid var(--glass-border);
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 20px 50px rgba(0,0,0,0.35);
    display: flex;
    flex-direction: column;
    flex: 1;
    max-height: 320px;
}

.info-header {
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    padding: 1.25rem 1.75rem;
    text-align: center;
    color: white;
    flex-shrink: 0;
}

.info-header h5 {
    font-weight: 800;
    margin: 0;
    font-size: 1.15rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}

.info-header i {
    font-size: 1.25rem;
}

.info-content {
    padding: 1.75rem;
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.info-content p {
    margin: 0;
    font-size: 1rem;
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    color: rgba(255,255,255,0.95);
    line-height: 1.5;
}

.info-content strong {
    color: var(--gold);
    min-width: 85px;
    font-weight: 700;
    font-size: 0.95rem;
}

.info-content i {
    width: 18px;
    font-size: 1rem;
    margin-top: 0.1rem;
    color: var(--gold);
}

.address-content {
    line-height: 1.6;
    color: rgba(255,255,255,0.92);
    font-size: 1rem;
    padding: 1.25rem;
    background: rgba(255,255,255,0.08);
    border-radius: 16px;
    border: 1px solid rgba(255,255,255,0.12);
    backdrop-filter: blur(10px);
    flex: 1;
    overflow: hidden;
}

@media (max-width: 992px) {
    .info-card {
        max-height: none;
    }
    
    .items-table th,
    .items-table td {
        padding: 1rem 1.25rem;
    }
    
    .order-meta {
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 1rem;
    }
    
    .main-container {
        padding: 1rem 0.5rem;
    }
}
</style>

<div class="main-container">
    <a href="orders.php" class="back-btn">
        <i class="fas fa-arrow-left"></i>
        Back to Orders
    </a>

    <div class="order-header-card">
        <h2>Order #<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></h2>
        <div class="order-meta">
            <div class="order-date">
                <i class="fas fa-calendar"></i>
                <?= date('M j, Y \a\t g:i A', strtotime($order['created_at'])) ?>
            </div>
            <?php 
            $status = strtolower($order['status'] ?? 'pending');
            $statusClass = "status-$status";
            ?>
            <span class="status-badge <?= $statusClass ?>">
                <?= ucfirst($status) ?>
            </span>
        </div>
    </div>

    <div class="row g-4">
      
        <div class="col-lg-8">
            <div class="items-card">
                <div class="items-header">
                    <h4>
                        <i class="fas fa-boxes-stacked"></i>
                        Order Items (<?= count($items) ?>)
                    </h4>
                </div>
                
                <?php if (empty($items)): ?>
                    <div style="padding: 3rem 2rem; text-align: center; color: rgba(255,255,255,0.7);">
                        <i class="fas fa-inbox" style="font-size: 3.5rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                        <h5 style="font-size: 1.4rem; margin-bottom: 0.5rem;">No items in this order</h5>
                    </div>
                <?php else: ?>
                    <div style="max-height: 420px; overflow-y: auto;">
                        <table class="items-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Price</th>
                                    <th>Qty</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): 
                                    $img = $item['image'] ? 'assets/images/' . $item['image'] : 'assets/images/no-image.png';
                                    $subtotal = $item['price'] * $item['quantity'];
                                ?>
                                <tr>
                                    <td>
                                        <div class="product-row">
                                            <img src="<?= htmlspecialchars($img) ?>" class="product-img" 
                                                 alt="<?= htmlspecialchars($item['product_name']) ?>" 
                                                 onerror="this.src='assets/images/no-image.png'">
                                            <div class="product-info">
                                                <h6><?= htmlspecialchars($item['product_name']) ?></h6>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="price-col">₱<?= number_format($item['price'], 0) ?></td>
                                    <td class="qty-col"><?= $item['quantity'] ?></td>
                                    <td class="subtotal-col">₱<?= number_format($subtotal, 0) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="total-row">
                                    <td colspan="3" class="total-label">TOTAL</td>
                                    <td class="total-amount">₱<?= number_format($order['total_amount'], 0) ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>


        <div class="col-lg-4">
            <div class="info-section">
           
                <div class="info-card">
                    <div class="info-header">
                        <i class="fas fa-user-circle"></i>
                        <h5>Customer Info</h5>
                    </div>
                    <div class="info-content">
                        <p><i class="fas fa-user"></i><strong>Name:</strong> <?= htmlspecialchars($order['user_name']) ?></p>
                        <p><i class="fas fa-envelope"></i><strong>Email:</strong> <?= htmlspecialchars($order['user_email']) ?></p>
                        <p><i class="fas fa-phone"></i><strong>Phone:</strong> <?= htmlspecialchars($order['phone'] ?? 'N/A') ?></p>
                    </div>
                </div>

    
                <div class="info-card">
                    <div class="info-header">
                        <i class="fas fa-map-marker-alt"></i>
                        <h5>Shipping Address</h5>
                    </div>
                    <div class="info-content">
                        <div class="address-content">
                            <?= nl2br(htmlspecialchars($order['shipping_address'])) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
