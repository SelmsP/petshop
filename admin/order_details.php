<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


require_once '../includes/functions.php';


if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin' || !isset($_GET['id'])) {
    header('Location: ../login.php');
    exit;
}

$order_id = (int)$_GET['id'];

if ($order_id <= 0) {
    header('Location: orders.php');
    exit;
}


$stmt_order = $pdo->prepare("SELECT o.*, u.name as user_name, u.email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?");
$stmt_order->execute([$order_id]);
$order = $stmt_order->fetch();

if (!$order) {
    $_SESSION['error'] = 'Order not found!';
    header('Location: orders.php');
    exit;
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

<?php include '../includes/header.php'; ?>

<style>
body {
    background: linear-gradient(135deg, #667eea, #764ba2);
    min-height: 100vh;
}


.sidebar {
    min-height: 100vh;
    background: linear-gradient(180deg, #1f2937, #111827);
    box-shadow: 4px 0 20px rgba(0,0,0,0.3);
}

.sidebar h4 {
    font-weight: 800;
    letter-spacing: 1px;
}

.nav-link {
    padding: 12px 15px;
    border-radius: 12px;
    transition: all 0.3s ease;
}

.nav-link:hover {
    background: rgba(255,255,255,0.1);
    transform: translateX(5px);
}

.nav-link.active {
    background: linear-gradient(135deg, #3b82f6, #6366f1);
    box-shadow: 0 4px 12px rgba(59,130,246,0.4);
}


main {
    background: rgba(255,255,255,0.95);
    border-radius: 20px;
    padding: 2rem;
    box-shadow: 0 20px 40px rgba(0,0,0,0.2);
}


.card {
    border: none;
    border-radius: 20px;
    transition: all 0.3s ease;
    overflow: hidden;
}

.card:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 20px 40px rgba(0,0,0,0.25);
}


.card.bg-primary {
    background: linear-gradient(135deg, #3b82f6, #6366f1) !important;
}
.card.bg-success {
    background: linear-gradient(135deg, #10b981, #059669) !important;
}
.card.bg-warning {
    background: linear-gradient(135deg, #f59e0b, #f97316) !important;
}
.card.bg-info {
    background: linear-gradient(135deg, #06b6d4, #0ea5e9) !important;
}


.btn {
    border-radius: 12px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn:hover {
    transform: translateY(-2px);
}


.table {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.table th {
    background: linear-gradient(135deg, #3b82f6, #6366f1);
    color: white;
    font-weight: 700;
    border: none;
}


.status-badge {
    padding: 1rem 2rem;
    border-radius: 25px;
    border: 3px solid;
    font-size: 1.1rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
}


.avatar-lg, img.product-img {
    border: 3px solid rgba(255,255,255,0.3);
}


.nav-link[href*="index.php"], 
.nav-link[href*="cart.php"],
.hero-section, 
#hero,
.carousel { 
    display: none !important; 
}
</style>

<div class="container-fluid">
    <div class="row">
       
        <div class="col-md-3 sidebar">
            <h4 class="text-center mb-4 text-white"><i class="fas fa-cog me-2"></i>Admin Panel</h4>
            <ul class="nav flex-column">
                <li class="nav-item mb-2">
                    <a class="nav-link text-white" href="dashboard.php">
                        <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item mb-2">
                    <a class="nav-link text-white" href="products.php">
                        <i class="fas fa-box me-2"></i>Products
                    </a>
                </li>
                <li class="nav-item mb-2">
                    <a class="nav-link text-white" href="categories.php">
                        <i class="fas fa-list me-2"></i>Categories
                    </a>
                </li>
                <li class="nav-item mb-2">
                    <a class="nav-link text-white active" href="orders.php">
                        <i class="fas fa-shopping-cart me-2"></i>Orders
                    </a>
                </li>
                <li class="nav-item mb-2">
                    <a class="nav-link text-white" href="users.php">
                        <i class="fas fa-users me-2"></i>Users
                    </a>
                </li>
                <li class="nav-item mt-4">
                    <a class="nav-link text-danger" href="../logout.php">
                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                    </a>
                </li>
            </ul>
        </div>


        <main class="col-md-9 p-4">
      
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold mb-1 text-primary">
                        <i class="fas fa-receipt me-2"></i>Order #<?= $order['id'] ?>
                    </h2>
                    <small class="text-muted">Placed: <?= date('M d, Y h:i A', strtotime($order['created_at'])) ?></small>
                </div>
                <a href="orders.php" class="btn btn-outline-primary btn-lg shadow-sm">
                    <i class="fas fa-arrow-left me-2"></i>Back to Orders
                </a>
            </div>

            <div class="row g-4">
          
                <div class="col-lg-8">
                    <div class="card shadow-lg h-100">
                        <div class="card-header bg-primary text-white p-3">
                            <h5 class="mb-0 fw-bold"><i class="fas fa-boxes-stacked me-2"></i>Order Items (<?= count($items) ?> items)</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th class="ps-4 py-3 fw-bold">Product Details</th>
                                            <th class="text-center py-3 fw-bold">Unit Price</th>
                                            <th class="text-center py-3 fw-bold">Quantity</th>
                                            <th class="text-end py-3 pe-4 fw-bold">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($items)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center py-5 border-0">
                                                <i class="fas fa-inbox fa-3x text-muted mb-3 d-block"></i>
                                                <p class="text-muted mb-0">No items in this order</p>
                                            </td>
                                        </tr>
                                        <?php else: ?>
                                            <?php foreach ($items as $item): ?>
                                            <tr class="align-middle">
                                                <td class="ps-4 py-4">
                                                    <div class="d-flex align-items-center">
                                                        <?php 
                                                      
                                                        $img_value = $item['image'] ?? '';
                                                        if (empty($img_value)) {
                                                            $img = '../assets/images/no-image.png';
                                                        } elseif (strpos($img_value, 'http') === 0) {
                                                            $img = $img_value;
                                                        } else {
                                                            $img = '../assets/images/' . $img_value;
                                                        }
                                                        ?>
                                                        <img src="<?= htmlspecialchars($img) ?>" 
                                                             width="65" height="65" 
                                                             class="rounded border shadow-sm me-3 flex-shrink-0 product-img"
                                                             style="object-fit: cover;"
                                                             alt="<?= htmlspecialchars($item['product_name']) ?>"
                                                             onerror="this.src='../assets/images/no-image.png'">
                                                        <div class="flex-grow-1 min-w-0">
                                                            <h6 class="fw-bold mb-1"><?= htmlspecialchars($item['product_name']) ?></h6>
                                                            <small class="text-muted">ID: <?= $item['product_id'] ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="text-center">
                                                    <div class="fw-bold text-primary fs-5">
                                                        ₱<?= number_format($item['price'], 2) ?>
                                                    </div>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-primary text-white px-4 py-2 fs-6 fw-bold">
                                                        <?= $item['quantity'] ?>
                                                    </span>
                                                </td>
                                                <td class="text-end pe-4">
                                                    <div class="fw-bold fs-5 text-success">
                                                        ₱<?= number_format($item['price'] * $item['quantity'], 2) ?>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

           
                <div class="col-lg-4">
                  
                    <div class="card shadow-lg mb-4">
                        <div class="card-header bg-success text-white p-3">
                            <h6 class="mb-0 fw-bold"><i class="fas fa-user-circle me-2"></i>Customer Info</h6>
                        </div>
                        <div class="card-body p-4">
                            <div class="mb-3">
                                <small class="text-muted text-uppercase fw-bold">Name</small>
                                <h6 class="fw-bold"><?= htmlspecialchars($order['user_name']) ?></h6>
                            </div>
                            <div class="mb-3">
                                <small class="text-muted text-uppercase fw-bold">Email</small>
                                <p class="fw-semibold mb-0"><?= htmlspecialchars($order['email']) ?></p>
                            </div>
                        </div>
                    </div>
                        </div>
                    </div>

                    
                    <div class="card shadow-lg">
                        <div class="card-header bg-warning text-dark p-3">
                            <h6 class="mb-0 fw-bold"><i class="fas fa-map-marker-alt me-2"></i>Shipping Details</h6>
                        </div>
                        <div class="card-body p-4">
                            <div class="bg-light p-3 rounded border mb-4 small">
                                <strong><?= nl2br(htmlspecialchars($order['shipping_address'])) ?></strong>
                            </div>
                            
                            <div class="h3 fw-bold text-end text-primary mb-0">
                                <small class="d-block h6 text-muted text-end">Grand Total</small>
                                ₱<?= number_format($order['total_amount'], 2) ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
  
    document.addEventListener("DOMContentLoaded", function() {
        var logo = document.querySelector('.navbar-brand');
        if(logo) {
            logo.setAttribute('href', '#');
            logo.style.pointerEvents = 'none';
            logo.style.cursor = 'default';
        }
    });

    function printOrder(id) {
        window.open('print_order.php?id=' + id, '_blank');
    }
</script>