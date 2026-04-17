<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/functions.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}


if (isset($_POST['delete_user'])) {
    $id = intval($_POST['user_id']);
    
    $stmt = $pdo->prepare("SELECT role, name FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    
    if ($user && $user['role'] !== 'admin') {
        try {
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM order_items WHERE order_id IN (SELECT id FROM orders WHERE user_id = ?)")->execute([$id]);
            $pdo->prepare("DELETE FROM orders WHERE user_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
            $pdo->commit();
            $_SESSION['success'] = "User '{$user['name']}' and their orders deleted successfully!";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Database Error: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Cannot delete admin users!";
    }
    header('Location: users.php');
    exit;
}


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_user'])) {
    $id = intval($_POST['id']);
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $role = $_POST['role'];
    
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $id]);
    
    if ($stmt->fetch()) {
        $_SESSION['error'] = "Email already exists!";
    } else {
        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ?, address = ?, role = ? WHERE id = ?");
        if ($stmt->execute([$name, $email, $phone, $address, $role, $id])) {
            $_SESSION['success'] = "User updated successfully!";
        } else {
            $_SESSION['error'] = "Update failed!";
        }
    }
    header('Location: users.php');
    exit;
}


$users = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll();
?>

<?php include '../includes/header.php'; ?>


<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="editUserModalLabel">Edit User</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="users.php" id="editUserForm">
                <div class="modal-body">
                    <input type="hidden" name="id" id="edit_user_id">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Name</label>
                        <input type="text" class="form-control" name="name" id="edit_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Email</label>
                        <input type="email" class="form-control" name="email" id="edit_email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Phone</label>
                        <input type="text" class="form-control" name="phone" id="edit_phone">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Address</label>
                        <textarea class="form-control" name="address" id="edit_address" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Role</label>
                        <select class="form-select" name="role" id="edit_role">
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_user" class="btn btn-primary">Update User</button>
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
    margin: 0; /* ✅ No extra margin */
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

/* ✅ ALERT SPACING */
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
                    <a class="nav-link text-white active" href="users.php">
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

        <!-- Main Content -->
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
                <h2 class="mb-0"><i class="fas fa-users me-2 text-info"></i>Manage Users</h2>
                <span class="badge bg-info text-dark fs-5 px-3 py-2"><?= count($users) ?> Users</span>
            </div>

            <div class="card shadow-lg">
                <div class="card-header bg-info text-white p-3">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-list me-2"></i>All Users (<?= count($users) ?>)</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Avatar</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Role</th>
                                    <th>Joined</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                <tr class="align-middle">
                                    <td>
                                        <span class="badge bg-dark px-2 py-1">#<?= $user['id'] ?></span>
                                    </td>
                                    <td>
                                        <div class="avatar-lg rounded-circle d-flex align-items-center justify-content-center bg-primary text-white fw-bold" 
                                             style="width: 45px; height: 45px; font-size: 1rem;">
                                            <?= strtoupper(substr($user['name'] ?? $user['email'] ?? 'U', 0, 2)) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <strong class="text-primary"><?= htmlspecialchars($user['name'] ?? 'N/A') ?></strong>
                                    </td>
                                    <td class="text-truncate" style="max-width: 200px;">
                                        <?= htmlspecialchars($user['email']) ?>
                                    </td>
                                      <td>
        <?php if (!empty($user['phone'])): ?>
            <?= htmlspecialchars($user['phone']) ?>
        <?php else: ?>
            <span class="text-muted">N/A</span>
        <?php endif; ?>
    </td>
                                    <td>
                                        <span class="badge 
                                            <?= ($user['role'] ?? 'user') == 'admin' ? 'bg-danger fs-6 px-3 py-2' : 'bg-success fs-6 px-3 py-2' ?>">
                                            <?= ucfirst($user['role'] ?? 'user') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small class="text-muted"><?= date('M j, Y', strtotime($user['created_at'])) ?></small>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group" role="group">
                                            <!-- FIXED Edit Button -->
                                            <button type="button" class="btn btn-sm btn-outline-primary shadow-sm me-1 edit-user-btn" 
                                                    data-id="<?= $user['id'] ?>"
                                                    data-name="<?= htmlspecialchars($user['name'], ENT_QUOTES) ?>"
                                                    data-email="<?= htmlspecialchars($user['email'], ENT_QUOTES) ?>"
                                                    data-phone="<?= htmlspecialchars($user['phone'] ?? '', ENT_QUOTES) ?>"
                                                    data-address="<?= htmlspecialchars($user['address'] ?? '', ENT_QUOTES) ?>"
                                                    data-role="<?= htmlspecialchars($user['role'] ?? 'user', ENT_QUOTES) ?>"
                                                    title="Edit User">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            
                                           
                                            <?php if (($user['role'] ?? 'user') !== 'admin'): ?>
                                                <form method="POST" action="users.php" style="display: inline;" 
                                                      onsubmit="return confirm('Are you sure you want to delete <?= htmlspecialchars($user['name']) ?>?\nThis will also delete all their orders!')">
                                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                    <input type="hidden" name="delete_user" value="1">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger shadow-sm" title="Delete User">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-outline-secondary shadow-sm" disabled title="Cannot delete admin users">
                                                    <i class="fas fa-shield-alt"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>

                                <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="8" class="empty-state">
                                        <i class="fas fa-users fa-3x mb-3 opacity-50"></i>
                                        <h5 class="mb-1">No users yet</h5>
                                        <p class="mb-0">Users will appear here after registration</p>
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

  
    const editButtons = document.querySelectorAll('.edit-user-btn');
    const editModal = new bootstrap.Modal(document.getElementById('editUserModal'));
    
    editButtons.forEach(button => {
        button.addEventListener('click', function() {
       
            document.getElementById('edit_user_id').value = this.dataset.id;
            document.getElementById('edit_name').value = this.dataset.name;
            document.getElementById('edit_email').value = this.dataset.email;
            document.getElementById('edit_phone').value = this.dataset.phone;
            document.getElementById('edit_address').value = this.dataset.address;
            document.getElementById('edit_role').value = this.dataset.role;
            
          
                        document.getElementById('editUserModalLabel').textContent = `Edit User #${this.dataset.id}`;
            
      
            editModal.show();
        });
    });

  
    document.getElementById('editUserModal').addEventListener('hidden.bs.modal', function () {
        document.getElementById('editUserForm').reset();
    });
});
</script>

<?php include '../includes/footer.php'; ?>