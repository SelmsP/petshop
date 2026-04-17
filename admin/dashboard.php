<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/functions.php';


if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}


$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_products = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$total_orders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$total_categories = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();


include '../includes/header.php'; 
?>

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
    background: linear-gradient(135deg, #78b5e7, #75b1e9) !important;
}
.card.bg-info {
    background: linear-gradient(135deg, #06b6d4, #0ea5e9) !important;
}


.card h4 {
    font-size: 2rem;
    font-weight: 900;
}


.btn {
    border-radius: 12px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn:hover {
    transform: translateY(-2px);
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
        
        <div class="col-md-3 bg-dark text-white p-4" style="min-height: 100vh;">
            <h4 class="text-center mb-4"><i class="fas fa-cog me-2"></i>Admin Panel</h4>
            <ul class="nav flex-column">
                <li class="nav-item mb-2">
                    <a class="nav-link text-white active bg-primary rounded" href="dashboard.php">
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
                    <a class="nav-link text-white" href="orders.php">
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
            <h2 class="mb-4">Admin Dashboard Overview</h2>
            
            <div class="row text-center">
                
                <div class="col-md-3 mb-4">
                    <div class="card bg-primary text-white shadow">
                        <div class="card-body">
                            <i class="fas fa-box fa-2x mb-2"></i>
                            <h4><?= $total_products ?></h4>
                            <p>Products</p>
                            <a href="products.php" class="btn btn-light btn-sm">Manage</a>
                        </div>
                    </div>
                </div>
               
                <div class="col-md-3 mb-4">
                    <div class="card bg-success text-white shadow">
                        <div class="card-body">
                            <i class="fas fa-users fa-2x mb-2"></i>
                            <h4><?= $total_users ?></h4>
                            <p>Users</p>
                            <a href="users.php" class="btn btn-light btn-sm">Manage</a>
                        </div>
                    </div>
                </div>
              
                <div class="col-md-3 mb-4">
                    <div class="card bg-warning text-light shadow">
                        <div class="card-body">
                            <i class="fas fa-shopping-cart fa-2x mb-2"></i>
                            <h4><?= $total_orders ?></h4>
                            <p>Orders</p>
                            <a href="orders.php" class="btn btn-light btn-sm text-dark">View</a>
                        </div>
                    </div>
                </div>
               
                <div class="col-md-3 mb-4">
                    <div class="card bg-info text-white shadow">
                        <div class="card-body">
                            <i class="fas fa-tags fa-2x mb-2"></i>
                            <h4><?= $total_categories ?></h4>
                            <p>Categories</p>
                            <a href="categories.php" class="btn btn-light btn-sm">Manage</a>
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
</script>


