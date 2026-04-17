<?php
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}
$user_id = $_SESSION['user_id'];
$user = getUser($pdo, $user_id);
function generateAvatar($name, $size = 120) {
    $firstLetter = strtoupper(substr(trim($name), 0, 1));
    $bgColors = [
        '#FF6B6B', '#4ECDC4', '#45B7D1', '#96CEB4', '#FECA57',
        '#FF9FF3', '#54A0FF', '#5F27CD', '#00D2D3', '#FF9F43'
    ];
    
    $color = $bgColors[array_rand($bgColors)];
    
    $svg = '<svg width="' . $size . '" height="' . $size . '" xmlns="http://www.w3.org/2000/svg">
        <circle cx="' . ($size/2) . '" cy="' . ($size/2) . '" r="' . ($size/2 - 2) . '" fill="' . $color . '"/>
        <text x="50%" y="55%" font-family="Segoe UI, Roboto, sans-serif" 
              font-size="' . ($size/2.5) . 'px" font-weight="bold" 
              fill="white" text-anchor="middle" dominant-baseline="middle">' . $firstLetter . '</text>
    </svg>';
    
    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}

$avatar_url = !empty($user['profile_image']) ? $user['profile_image'] : generateAvatar($user['name']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $address = trim($_POST['address'] ?? '');
    
    $avatar_path = $user['profile_image'];
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
        $upload_dir = 'assets/images/avatars/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($file_extension, $allowed_extensions)) {
            $new_filename = 'avatar_' . $user_id . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $upload_path)) {
                $avatar_path = $upload_path;
                if (!empty($user['profile_image']) && file_exists($user['profile_image'])) {
                    unlink($user['profile_image']);
                }
            }
        }
    }
    
    if (!empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET name=?, phone=?, address=?, password=?, profile_image=? WHERE id=?");
        $stmt->execute([$name, $phone, $address, $hashed_password, $avatar_path, $user_id]);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET name=?, phone=?, address=?, profile_image=? WHERE id=?");
        $stmt->execute([$name, $phone, $address, $avatar_path, $user_id]);
    }
    
    $_SESSION['name'] = $name;
    $success = 'Profile updated successfully!';
    $user = getUser($pdo, $user_id); 
    $avatar_url = !empty($avatar_path) ? $avatar_path : generateAvatar($name);
}
?>

<?php include 'includes/header.php'; ?>

<style>
:root {
    --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    --success-gradient: linear-gradient(135deg, #3871a5 0%, #43537e 100%);
    --petshop-gold: linear-gradient(135deg, #f6d365 0%, #fda085 100%);
    --bg-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
    --glass-bg: rgba(255, 255, 255, 0.25);
    --glass-border: rgba(255, 255, 255, 0.18);
}

* { 
    font-family: 'Poppins', sans-serif; 
    box-sizing: border-box; 
}

body {
    min-height: 100vh;
    background: var(--bg-gradient);
    background-attachment: fixed;
    position: relative;
    overflow-x: hidden;
    margin: 0;
    padding: 0;
}

.floating-paws {
    position: fixed; top: 0; left: 0; width: 100%; height: 100%;
    pointer-events: none; z-index: 1;
}

.paw {
    position: absolute; font-size: 2rem; color: rgba(255,255,255,0.1);
    animation: float 20s infinite linear;
}

.paw:nth-child(1) { top: 20%; left: -10%; animation-delay: 0s; }
.paw:nth-child(2) { top: 60%; right: -10%; animation-delay: 5s; font-size: 1.5rem; }
.paw:nth-child(3) { top: 80%; left: 10%; animation-delay: 10s; }
.paw:nth-child(4) { bottom: 20%; right: 20%; animation-delay: 15s; font-size: 1.8rem; }

@keyframes float {
    0% { transform: translateY(0px) rotate(0deg); opacity: 0; }
    10% { opacity: 1; }
    90% { opacity: 1; }
    100% { transform: translateY(-100vh) rotate(360deg); opacity: 0; }
}

.main-container {
    position: relative; z-index: 10; min-height: 100vh;
    display: flex; align-items: center; justify-content: center;
    padding: 2rem 1rem;
}

.auth-wrapper { width: 100%; max-width: 600px; }

.auth-card {
    background: var(--glass-bg); backdrop-filter: blur(20px);
    border: 1px solid var(--glass-border); border-radius: 25px;
    box-shadow: 0 25px 45px rgba(0,0,0,0.1); overflow: hidden;
    animation: slideInUp 0.8s;
}

.card-header {
    background: var(--success-gradient) !important;
    border: none !important;
    padding: 2.5rem 2rem !important;
    position: relative;
    overflow: hidden;
}

.card-header::before {
    content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0;
    background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.1'%3E%3Ccircle cx='30' cy='30' r='4'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    animation: sparkle 3s infinite;
}

@keyframes sparkle {
    0%, 100% { opacity: 0.3; }
    50% { opacity: 0.8; }
}

.card-body {
    padding: 3rem 2.5rem !important;
}

.hero-icon {
    background: var(--petshop-gold); width: 90px; height: 90px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem;
    box-shadow: 0 15px 35px rgba(246,211,101,0.4);
}

.hero-icon i { font-size: 2.5rem; color: #2c3e50; }

.auth-card h2 {
    background: var(--petshop-gold); -webkit-background-clip: text; -webkit-text-fill-color: transparent;
    background-clip: text; font-size: 2.2rem; font-weight: 700; margin-bottom: 0.5rem; text-align: center;
}

.auth-card .user-role {
    font-size: 1.1rem; font-weight: 600; margin-bottom: 0.5rem; text-align: center;
    background: rgba(255,255,255,0.2); padding: 0.5rem 1.5rem; border-radius: 25px;
    backdrop-filter: blur(10px); display: inline-block;
}

.form-label { 
    color: #2c3e50 !important; 
    font-weight: 600; 
    margin-bottom: 1rem; 
    font-size: 1.1rem; 
}

.form-control, .input-group-text, textarea.form-control {
    border-radius: 15px; border: 2px solid rgba(255,255,255,0.2);
    background: rgba(255,255,255,0.95); backdrop-filter: blur(10px);
    padding: 15px 20px; font-weight: 500; transition: all 0.3s ease;
    color: #2c3e50 !important; font-size: 1rem;
    min-height: 56px;
}

.form-control::placeholder {
    color: #7f8c8d !important;
}

.form-control:focus, textarea.form-control:focus {
    border-color: #4facfe; box-shadow: 0 0 0 0.2rem rgba(79,172,254,0.25);
    background: rgba(255,255,255,1);
}

.btn-petshop {
    background: var(--petshop-gold); border: none; border-radius: 15px;
    padding: 16px 24px; font-weight: 700; font-size: 1.1rem;
    box-shadow: 0 10px 30px rgba(246,211,101,0.4); transition: all 0.3s ease;
    color: #2c3e50 !important;
}

.btn-petshop:hover { 
    transform: translateY(-2px); 
    box-shadow: 0 15px 40px rgba(246,211,101,0.5); 
    color: #2c3e50 !important;
}

.btn-outline-petshop {
    border: 2px solid rgba(255,255,255,0.4); color: white;
    border-radius: 15px; padding: 14px 24px; font-weight: 600;
    background: transparent; transition: all 0.3s ease;
}

.btn-outline-petshop:hover {
    background: rgba(255,255,255,0.2); border-color: rgba(255,255,255,0.6);
    transform: translateY(-2px); color: white;
}

.toggle-password {
    background: rgba(255,255,255,0.3); border: none; border-radius: 0 15px 15px 0;
    color: #555; padding: 0 15px; cursor: pointer; transition: all 0.3s ease;
}

.toggle-password:hover { 
    background: rgba(255,255,255,0.5); 
    color: #333;
}

.alert { 
    border: none; border-radius: 15px; backdrop-filter: blur(10px); 
    margin-bottom: 1.5rem; padding: 1.2rem 1.5rem; font-size: 0.95rem;
}

.avatar-section {
    position: relative; display: inline-block; margin-bottom: 1.5rem;
}

.profile-avatar {
    width: 110px; height: 110px; border-radius: 50%; border: 4px solid rgba(255,255,255,0.4);
    box-shadow: 0 10px 30px rgba(0,0,0,0.2); object-fit: cover;
}

.avatar-upload-btn {
    position: absolute; bottom: 5px; right: 5px;
    background: rgba(0,0,0,0.7); color: white; border-radius: 50%;
    width: 36px; height: 36px; display: flex; align-items: center; justify-content: center;
    cursor: pointer; font-size: 0.9rem; transition: all 0.3s ease; border: 2px solid white;
}

.avatar-upload-btn:hover {
    background: rgba(0,0,0,0.9); transform: scale(1.1);
}

@keyframes slideInUp {
    from { opacity: 0; transform: translateY(50px); }
    to { opacity: 1; transform: translateY(0); }
}

@media (max-width: 768px) {
    .card-body { padding: 2.5rem 2rem !important; }
    .auth-wrapper { max-width: 95%; }
}
</style>

<!-- Floating Paws Background -->
<div class="floating-paws">
    <i class="fas fa-paw paw"></i><i class="fas fa-paw paw"></i>
    <i class="fas fa-paw paw"></i><i class="fas fa-paw paw"></i>
</div>

<div class="main-container">
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="card-header text-center position-relative">
                
                <div class="hero-icon mb-4">
                    <i class="fas fa-user-cog"></i>
                </div>
                
                <h2 class="fw-bold mb-2">My Profile</h2>
                <div class="user-role"><?= ucfirst($user['role'] ?? 'Customer') ?></div>
                <p class="text-white opacity-90 mb-0">Member since <?= date('M Y', strtotime($user['created_at'])) ?></p>
            </div>
            
            <div class="card-body">
                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <div class="text-center mb-4">
                        <div class="avatar-section">
                            <img src="<?= htmlspecialchars($avatar_url) ?>" 
                                 id="profileAvatar"
                                 class="profile-avatar shadow-lg" 
                                 alt="Profile Avatar">
                            <?php if (empty($user['profile_image'])): ?>
                            <label for="avatarInput" class="avatar-upload-btn" title="Upload Avatar">
                                <i class="fas fa-camera"></i>
                                <input type="file" id="avatarInput" name="avatar" accept="image/*" style="display: none;">
                            </label>
                            <?php endif; ?>
                        </div>
                        <small class="text-white opacity-75">Click camera to upload avatar</small>
                    </div>

                    <div class="row g-4 mb-4">
                        <div class="col-md-6">
                            <label class="form-label">Full Name *</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                <input type="text" class="form-control" name="name" 
                                       value="<?= htmlspecialchars($user['name']) ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" 
                                   value="<?= htmlspecialchars($user['email']) ?>" readonly>
                        </div>
                    </div>

<div class="row g-4 mb-4">

    <div class="col-md-6">
        <label class="form-label">Phone Number</label>
        <div class="input-group">
            <span class="input-group-text"><i class="fas fa-phone"></i></span>
            <input type="tel" class="form-control" name="phone"
                   value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
        </div>
    </div>

    <div class="col-md-6">
        <label class="form-label">Google ID</label>

        <div class="input-group">
            <span class="input-group-text">
                <i class="fab fa-google"></i>
            </span>

            <input type="text" class="form-control"
                   value="<?= !empty($user['google_id']) 
                        ? htmlspecialchars($user['google_id']) 
                        : 'Not connected' ?>"
                   readonly
                   style="<?= empty($user['google_id']) ? 'color:red;font-weight:600;' : '' ?>">
        </div>

        <?php if (empty($user['google_id'])): ?>
  
        <?php else: ?>
            
        <?php endif; ?>

        </div>

        <?php if (empty($user['google_id'])): ?>
           
        <?php else: ?>
         
        <?php endif; ?>
                    <div class="mb-4">
                        <label class="form-label">New Password (leave blank to keep current)</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" class="form-control" name="password" 
                                   placeholder="Enter new password (min 6 chars)">
                            <button class="btn toggle-password" type="button" id="togglePassword">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <small class="text-white opacity-75">Leave empty to keep current password</small>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-between">
                        <a href="index.php" class="btn btn-outline-petshop btn-lg flex-fill me-md-2">
                            <i class="fas fa-arrow-left me-2"></i>Back to Shop
                        </a>
                        <button type="submit" class="btn btn-petshop btn-lg flex-fill">
                            <i class="fas fa-save me-2"></i>Update Profile
                        </button>
                    </div>
               