<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . '/functions.php');

global $pdo;

$base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]/petshop/";


function getValidCartCount() {
    global $pdo;
    if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
        return 0;
    }
    $valid_count = 0;
    foreach ($_SESSION['cart'] as $id => $qty) {
        $stmt = $pdo->prepare("SELECT id FROM products WHERE id = ?");
        $stmt->execute([$id]);
        if ($stmt->fetch()) {
            $valid_count++;
        }
    }
    return $valid_count;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PetShop Supply - Premium Pet Products</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="<?= $base_url ?>assets/css/style.css" rel="stylesheet">
    
    <style>
    .custom-dropdown {
        position: relative;
    }
    .custom-dropdown-toggle {
        cursor: pointer !important;
        text-decoration: none !important;
    }
    .custom-dropdown-menu {
        position: absolute;
        top: 100%;
        right: 0;
        background: white;
        border-radius: 15px;
        box-shadow: 0 15px 35px rgba(0,0,0,0.2);
        border: none;
        min-width: 250px;
        z-index: 1060;
        opacity: 0;
        visibility: hidden;
        transform: translateY(-10px);
        transition: all 0.3s ease;
        margin-top: 10px;
    }
    .custom-dropdown.open .custom-dropdown-menu {
        opacity: 1;
        visibility: visible;
        transform: translateY(0);
    }
    .dropdown-item-custom {
        padding: 12px 20px;
        color: #333 !important;
        text-decoration: none;
        display: block;
        border-radius: 10px;
        margin: 2px 8px;
        transition: all 0.3s ease;
        font-weight: 500;
    }
    .dropdown-item-custom:hover {
        background: linear-gradient(135deg, #f6d365 0%, #fda085 100%);
        color: #2c3e50 !important;
        transform: translateX(5px);
    }
    <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
    .nav-link[href*="index.php"] { display: block !important; }
    .navbar-brand { pointer-events: auto !important; cursor: pointer !important; }
    <?php endif; ?>
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-lg fixed-top">
        <div class="container">
            <a class="navbar-brand fw-bold fs-4" href="<?= $base_url ?>index.php">
                <i class="fas fa-paw me-2" style="color: #f6d365;"></i>Paw<span class="text-warning">Mart</span>
            </a>

           
<button class="sidebar-toggle d-md-none d-block btn">
    <i class="fas fa-bars"></i>
</button>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                
              
                <ul class="navbar-nav me-auto">
                    <?php if (!isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link fw-semibold active" href="<?= $base_url ?>index.php#products">
                                <i class="fas fa-home me-1"></i>Home
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>

               
                <?php if (isLoggedIn() && isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') !== 'admin'): ?>
                    <ul class="navbar-nav mx-auto">
                       
                        <li class="nav-item">
                            <a class="nav-link fw-semibold" href="<?= $base_url ?>index.php">
                                <i class="fas fa-store me-1"></i>Shop
                            </a>
                        </li>
                        
                      
                        <li class="nav-item position-relative">
                            <a class="nav-link fw-semibold" href="<?= $base_url ?>cart.php">
                                <i class="fas fa-shopping-cart me-1"></i>Cart
                                <?php if (getValidCartCount() > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                        <?= getValidCartCount() ?>  
                                    </span>
                                <?php endif; ?>
                            </a>
                        </li>
                        
                      
                        <li class="nav-item">
                            <a class="nav-link fw-semibold" href="<?= $base_url ?>orders.php">
                                <i class="fas fa-box me-1"></i>Orders
                            </a>
                        </li>
                    </ul>
                <?php endif; ?>

               
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <ul class="navbar-nav mx-auto">
                        <li class="nav-item">
                            <a class="nav-link fw-bold text-warning" href="<?= $base_url ?>admin/dashboard.php">
                                <i class="fas fa-tachometer-alt me-1"></i>Admin Dashboard
                            </a>
                        </li>
                    </ul>
                <?php endif; ?>

               
                <ul class="navbar-nav">
                    <?php if (isLoggedIn()): ?>
                        <li class="nav-item custom-dropdown" id="userDropdown">
                            <a class="nav-link fw-semibold p-2 custom-dropdown-toggle" href="#" id="userToggle">
                                <i class="fas fa-user-circle me-1" style="font-size: 1.3rem;"></i>
                                <?php 
                                if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
                                    echo '<span class="badge bg-warning text-dark ms-1">ADMIN</span>';
                                } else {
                                    $fullName = $_SESSION['name'] ?? 'User';
                                    $nameParts = explode(' ', trim($fullName));
                                    $firstName = $nameParts[0];
                                    echo htmlspecialchars($firstName);
                                }
                                ?>
                                <i class="fas fa-chevron-down ms-1"></i>
                            </a>
                            <div class="custom-dropdown-menu">
                                <div class="p-3 border-bottom bg-light">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-user-circle text-primary fs-2 me-3"></i>
                                        <div>
                                            <strong><?= htmlspecialchars($_SESSION['name'] ?? 'User') ?></strong>
                                            <br><small class="text-muted"><?= strtoupper($_SESSION['role'] ?? 'user') ?></small>
                                        </div>
                                    </div>
                                </div>
                                <a href="<?= $base_url ?>profile.php" class="dropdown-item-custom">
                                    <i class="fas fa-user-edit me-2 text-info"></i>Profile
                                </a>
                                <?php if ($_SESSION['role'] === 'admin'): ?>
                                <a href="<?= $base_url ?>admin/dashboard.php" class="dropdown-item-custom text-warning">
                                    <i class="fas fa-tachometer-alt me-2"></i>Admin Panel
                                </a>
                                <?php endif; ?>
                                <div class="dropdown-divider mx-3 my-2"></div>
                                <a href="<?= $base_url ?>logout.php" class="dropdown-item-custom text-danger">
                                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                                </a>
                            </div>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link fw-semibold btn btn-outline-light btn-sm px-3 me-2" href="<?= $base_url ?>login.php">
                                <i class="fas fa-sign-in-alt me-1"></i>Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fw-semibold btn btn-warning btn-sm px-3" href="<?= $base_url ?>register.php">
                                <i class="fas fa-user-plus me-1"></i>Register
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-5 pt-4">
       
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const dropdown = document.getElementById('userDropdown');
        const toggle = document.getElementById('userToggle');
        if (dropdown && toggle) {
            toggle.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                dropdown.classList.toggle('open');
            });
            document.addEventListener('click', function(e) {
                if (!dropdown.contains(e.target)) {
                    dropdown.classList.remove('open');
                }
            });
            document.querySelector('.navbar-toggler')?.addEventListener('click', function() {
                setTimeout(() => dropdown.classList.remove('open'), 300);
            });
        }
    });
    </script>
</body>
</html>