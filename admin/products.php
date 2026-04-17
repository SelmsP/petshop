<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/functions.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_product'])) {
    $id = $_POST['id'];

    try {
        $stmt = $pdo->prepare("UPDATE products SET is_deleted = 1 WHERE id = ?");
        $stmt->execute([$id]);

        header("Location: products.php?success=Deleted");
        exit();

    } catch (PDOException $e) {
        $error = "Error deleting product: " . $e->getMessage();
    }
}


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_product'])) {
    $id = $_POST['id'];
    $name = trim($_POST['name']);
    $category_id = $_POST['category_id'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
   

    try {
        $stmt = $pdo->prepare("
            UPDATE products 
            SET name = ?, category_id = ?, price = ?, stock = ?
            WHERE id = ?
        ");
        $stmt->execute([$name, $category_id, $price, $stock, $id]);

        header("Location: products.php?success=Updated");
        exit();

    } catch (PDOException $e) {
        $error = "Error updating product: " . $e->getMessage();
    }
}

$products = $pdo->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.is_deleted = 0
    ORDER BY p.created_at DESC
")->fetchAll();

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>
<?php include '../includes/header.php'; ?>

<style>
* {
    box-sizing: border-box;
}

body {
    background: linear-gradient(135deg, #667eea, #764ba2);
    min-height: 100vh;
    overflow-x: hidden;
    margin: 0;
    padding: 0;
}

.sidebar {
    min-height: 100vh;
    height: 100vh;
    background: linear-gradient(180deg, #1f2937, #111827);
    box-shadow: 4px 0 20px rgba(0,0,0,0.3);
    overflow-y: auto;
    position: fixed;
    top: 0;
    left: 0;
    z-index: 1000;
    width: 280px;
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
    margin-left: 300px; 
    margin-top: 2rem;
    padding: 2.5rem;
    min-height: 100vh;
    background: rgba(255,255,255,0.95);
    border-radius: 24px 0 0 24px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.2);
}

/* ✅ PROPER TABLE CONTAINER */
.card {
    border: none;
    border-radius: 20px;
    margin-bottom: 2rem; 
    transition: all 0.3s ease;
    overflow: hidden;
    max-width: 100%;
}

.card-body {
    padding: 2rem; 
}

.table-responsive {
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.table {
    background: white;
    margin: 0;
    font-size: 0.95rem;
}

.table th {
    background: linear-gradient(135deg, #3b82f6, #6366f1);
    color: white;
    font-weight: 700;
    border: none;
    padding: 1.25rem 1rem;
    position: sticky;
    top: 0;
    z-index: 10;
}

.table td {
    vertical-align: middle;
    border-color: rgba(0,0,0,0.05);
    padding: 1.25rem 1rem;
}

.btn {
    border-radius: 12px;
    font-weight: 600;
    transition: all 0.3s ease;
    padding: 0.5rem 0.875rem;
}

.btn:hover {
    transform: translateY(-2px);
}

.badge {
    font-size: 0.85em;
    padding: 0.6em 1.2em;
    border-radius: 25px;
    font-weight: 600;
}

.status-badge {
    font-size: 0.8em;
    padding: 0.5em 1em;
    font-weight: 600;
}

.form-control, .form-select {
    border-radius: 12px;
    border: 2px solid rgba(0,0,0,0.1);
    padding: 0.875rem 1rem;
}

.form-control:focus, .form-select:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 0.2rem rgba(59,130,246,0.25);
}

.modal-content {
    border-radius: 20px;
    border: none;
    box-shadow: 0 20px 40px rgba(0,0,0,0.3);
}

.avatar-lg {
    font-weight: 700;
    font-size: 1.1rem;
    border: 3px solid rgba(255,255,255,0.3);
    min-width: 45px;
    height: 45px;
}


.alert {
    border-radius: 15px;
    margin-bottom: 2rem;
    border: none;
}

/* ✅ HEADER SPACING */
h2 {
    margin-bottom: 1.5rem !important;
}

/* ✅ RESPONSIVE */
@media (max-width: 992px) {
    .sidebar {
        transform: translateX(-100%);
    }
    main {
        margin-left: 0 !important;
        margin: 1rem;
        border-radius: 20px;
    }
}

@media (max-width: 768px) {
    main {
        padding: 1.5rem;
        margin: 0.5rem;
    }
    .table-responsive {
        font-size: 0.9rem;
    }
    .table th, .table td {
        padding: 0.75rem 0.5rem;
    }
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
                    <a class="nav-link text-white active" href="products.php">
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
            <h2 class="mb-4"><i class="fas fa-box me-2 text-primary"></i>Manage Products</h2>
            
            
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fas fa-check-circle me-2"></i><?= $_GET['success'] ?> successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            
            <div class="card bg-success text-white mb-4 shadow">
                <div class="card-body p-4">
                    <h5 class="card-title mb-4"><i class="fas fa-plus me-2"></i>Add New Product</h5>
                    <form action="process_product.php" method="POST" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Product Name</label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Category</label>
                                <select name="category_id" class="form-select" required>
                                    <option value="">-- Select Category --</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Price (₱)</label>
                                <input type="number" name="price" class="form-control" step="0" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Stock</label>
                                <input type="number" name="stock" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Upload Product Image</label>
                            <input type="file" name="product_image" class="form-control" accept="image/*" required>
                        </div>
                       
                        <button type="submit" name="add_product" class="btn btn-light w-100 py-2">
                            <i class="fas fa-save me-2"></i>Save New Product
                        </button>
                    </form>
                </div>
            </div>

           
            <div class="card shadow">
                <div class="card-header bg-primary text-white p-3">
                    <h5 class="mb-0"><i class="fas fa-list me-2"></i>Product Inventory (<?= count($products) ?>)</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Image</th>
                                    <th>Name</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $product): ?>
                                <tr>
                                    <td>
                                        <?php 
                                            $img_path = "../assets/images/" . $product['image'];
                                            $display_img = (!empty($product['image']) && file_exists($img_path)) ? $img_path : 'https://via.placeholder.com/50';
                                        ?>
                                        <img src="<?= $display_img ?>" width="50" height="50" style="object-fit: cover;" class="rounded border shadow-sm" alt="">
                                    </td>
                                    <td><strong><?= htmlspecialchars($product['name']) ?></strong></td>
                                    <td>
                                        <span class="badge bg-info text-dark px-2 py-1">
                                            <?= htmlspecialchars($product['category_name'] ?? 'Uncategorized') ?>
                                        </span>
                                    </td>
                                    <td><strong class="text-success">₱<?= number_format($product['price'], 2) ?></strong></td>
                                    <td>
                                        <span class="badge <?= $product['stock'] > 0 ? 'bg-success' : 'bg-danger' ?> px-2 py-1">
                                            <?= $product['stock'] ?> pcs
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-outline-primary me-1 edit-btn shadow-sm" 
                                                data-bs-toggle="modal" data-bs-target="#editModal"
                                                data-id="<?= $product['id'] ?>"
                                                data-name="<?= htmlspecialchars($product['name']) ?>"
                                                data-cat="<?= $product['category_id'] ?>"
                                                data-price="<?= $product['price'] ?>"
                                                data-stock="<?= $product['stock'] ?>"
                                                data-desc="<?= htmlspecialchars($product['description'] ?? '') ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        
                                        <form method="POST" action="products.php" style="display: inline;" onsubmit="return confirm('Are you sure u want to delete this?')">
                                            <input type="hidden" name="id" value="<?= $product['id'] ?>">
                                            <button type="submit" name="delete_product" class="btn btn-sm btn-outline-danger shadow-sm">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>


<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="products.php">
                <div class="modal-body">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Product Name</label>
                        <input type="text" name="name" id="edit_name" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Category</label>
                        <select name="category_id" id="edit_category" class="form-select" required>
                            <option value="">-- Select Category --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Price ($)</label>
                            <input type="number" name="price" id="edit_price" class="form-control" step="0" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Stock</label>
                            <input type="number" name="stock" id="edit_stock" class="form-control" required>
                        </div>
                    </div>
                    
                  
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_product" class="btn btn-warning">
                        <i class="fas fa-save me-2"></i>Update Product
                    </button>
                </div>
            </form>
        </div>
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

    
    document.querySelectorAll('.edit-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('edit_id').value = this.dataset.id;
            document.getElementById('edit_name').value = this.dataset.name;
            document.getElementById('edit_category').value = this.dataset.cat;
            document.getElementById('edit_price').value = this.dataset.price;
            document.getElementById('edit_stock').value = this.dataset.stock;
          
        });
    });
</script> 