<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/functions.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_category'])) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    
    if (!empty($name)) {
        $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
        if ($stmt->execute([$name, $description])) {
            $_SESSION['success'] = "Category '{$name}' added successfully!";
        } else {
            $_SESSION['error'] = "Failed to add category!";
        }
    } else {
        $_SESSION['error'] = "Category name is required!";
    }
    header('Location: categories.php');
    exit;
}


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_category'])) {
    $id = intval($_POST['id']);
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    
    $stmt = $pdo->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
    if ($stmt->execute([$name, $description, $id])) {
        $_SESSION['success'] = "Category updated successfully!";
    } else {
        $_SESSION['error'] = "Update failed!";
    }
    header('Location: categories.php');
    exit;
}


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_category'])) {
    $id = intval($_POST['id']);
    
    try {
        $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
        $_SESSION['success'] = "Category deleted successfully!";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Delete failed: " . $e->getMessage();
    }
    header('Location: categories.php');
    exit;
}


$categories = $pdo->query("
    SELECT c.*, 
           (SELECT COUNT(*) FROM products WHERE category_id = c.id) as product_count 
    FROM categories c 
    ORDER BY c.name
")->fetchAll();
?>

<?php include '../includes/header.php'; ?>

<div class="modal fade" id="editCategoryModal" tabindex="-1" aria-labelledby="editCategoryModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="editCategoryModalLabel">Edit Category</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="categories.php" id="editCategoryForm">
                <div class="modal-body">
                    <input type="hidden" name="id" id="edit_cat_id">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Category Name</label>
                        <input type="text" class="form-control" name="name" id="edit_cat_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Description</label>
                        <textarea class="form-control" name="description" id="edit_cat_desc" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_category" class="btn btn-primary">Update Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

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

h2 {
    margin-bottom: 1.5rem !important;
}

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
                    <a class="nav-link text-white" href="products.php">
                                                <i class="fas fa-box me-2"></i>Products
                    </a>
                </li>
                <li class="nav-item mb-2">
                    <a class="nav-link text-white active" href="categories.php">
                        <i class="fas fa-tags me-2"></i>Categories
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
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show shadow mb-4">
                    <i class="fas fa-check-circle me-2"></i><?= $_SESSION['success'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show shadow mb-4">
                    <i class="fas fa-exclamation-circle me-2"></i><?= $_SESSION['error'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0"><i class="fas fa-tags me-2 text-success"></i>Manage Categories</h2>
                <span class="badge bg-info text-dark fs-5 px-3 py-2"><?= count($categories) ?> Categories</span>
            </div>

           
            <div class="card shadow-lg mb-4">
                <div class="card-header bg-success text-white p-3">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-plus me-2"></i>Add New Category</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="categories.php">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Category Name</label>
                                <input type="text" class="form-control" name="name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Description</label>
                                <textarea class="form-control" name="description" rows="2"></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" name="add_category" class="btn btn-success">
                                    <i class="fas fa-plus me-2"></i>Add Category
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>


            <div class="card shadow-lg">
                <div class="card-header bg-info text-white p-3">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-list me-2"></i>All Categories (<?= count($categories) ?>)</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Icon</th>
                                    <th>Name</th>
                                    <th>Description</th>
                                    <th>Products</th>
                                    <th>Created</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $category): ?>
                                <tr class="align-middle">
                                    <td>
                                        <span class="badge bg-dark px-2 py-1">#<?= $category['id'] ?></span>
                                    </td>
                                    <td>
                                        <div class="avatar-lg rounded-circle d-flex align-items-center justify-content-center bg-success text-white fw-bold" 
                                             style="width: 45px; height: 45px; font-size: 1rem;">
                                            <?= strtoupper(substr($category['name'], 0, 2)) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <strong class="text-primary"><?= htmlspecialchars($category['name']) ?></strong>
                                    </td>
                                    <td class="text-truncate" style="max-width: 250px;">
                                        <?= htmlspecialchars($category['description'] ?: 'N/A') ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-info fs-6 px-3 py-2">
                                            <?= $category['product_count'] ?> Products
                                        </span>
                                    </td>
                                    <td>
                                        <small class="text-muted"><?= date('M j, Y', strtotime($category['created_at'])) ?></small>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group" role="group">
                                          
                                            <button type="button" class="btn btn-sm btn-outline-primary shadow-sm me-1 edit-category-btn" 
                                                    data-id="<?= $category['id'] ?>"
                                                    data-name="<?= htmlspecialchars($category['name'], ENT_QUOTES) ?>"
                                                    data-description="<?= htmlspecialchars($category['description'] ?? '', ENT_QUOTES) ?>"
                                                    title="Edit Category">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            
                                            
                                            <form method="POST" action="categories.php" style="display: inline;" 
                                                  onsubmit="return confirm('Delete <?= htmlspecialchars($category['name']) ?>?\nProducts will lose category reference!')">
                                                <input type="hidden" name="id" value="<?= $category['id'] ?>">
                                                <input type="hidden" name="delete_category" value="1">
                                                <button type="submit" class="btn btn-sm btn-outline-danger shadow-sm" title="Delete Category">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>

                                <?php if (empty($categories)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5">
                                        <i class="fas fa-tags fa-3x mb-3 opacity-50 text-muted"></i>
                                        <h5 class="mb-1 text-muted">No categories yet</h5>
                                        <p class="mb-0 text-muted">Add your first category using the form above</p>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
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

    
    const editButtons = document.querySelectorAll('.edit-category-btn');
    const editModal = new bootstrap.Modal(document.getElementById('editCategoryModal'));
    
    editButtons.forEach(button => {
        button.addEventListener('click', function() {
           
            document.getElementById('edit_cat_id').value = this.dataset.id;
            document.getElementById('edit_cat_name').value = this.dataset.name;
            document.getElementById('edit_cat_desc').value = this.dataset.description;
            
          
            document.getElementById('editCategoryModalLabel').textContent = `Edit Category #${this.dataset.id}`;
            
          
            editModal.show();
        });
    });

   
    document.getElementById('editCategoryModal').addEventListener('hidden.bs.modal', function () {
        document.getElementById('editCategoryForm').reset();
    });
});
</script>

<?php include '../includes/footer.php'; ?>