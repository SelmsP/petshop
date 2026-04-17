<?php
require_once 'includes/functions.php';


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';


if (isset($_GET['code'])) {
    $googleUser = handleGoogleCallback($_GET['code']);

    if ($googleUser) {
        $user = getOrCreateUserFromGoogle($googleUser);

        if ($user) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'] ?? 'user';
            $_SESSION['name'] = $user['name'];
            $_SESSION['avatar'] = $user['avatar'] ?? '';

     
            unset($_SESSION['cart']);

            if (function_exists('loadCartFromDB')) {
                loadCartFromDB($user['id']);
            }

            if (($user['role'] ?? '') === 'admin') {
                header("Location: admin/dashboard.php");
            } else {
                header("Location: index.php");
            }
            exit();

        } else {
            $error = "Failed to login with Google.";
        }
    } else {
        $error = "Google authentication failed.";
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "Please fill in all fields!";
    } else {

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        
        if ($user && password_verify($password, $user['password'])) {

            session_regenerate_id(true);

            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['name'] = $user['name'];

            
            unset($_SESSION['cart']);

            if (function_exists('loadCartFromDB')) {
                loadCartFromDB($user['id']);
            }

        
            if ($user['role'] === 'admin') {
                header("Location: admin/dashboard.php");
            } else {
                header("Location: index.php");
            }
            exit();

        } else {
            $error = "Invalid email or password!";
        }
    }
}
?>

<?php include 'includes/header.php'; ?>

<style>
:root {
    --primary: #1e40af;
    --primary-light: #3b82f6;
    --secondary: #0f172a;
    --accent: #8b5cf6;
    --gold: #f59e0b;
    --surface: linear-gradient(145deg, #1e293b 0%, #334155 100%);
    --glass: rgba(255, 255, 255, 0.12);
    --glass-border: rgba(255, 255, 255, 0.2);
}

* { 
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; 
    box-sizing: border-box; 
}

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
    padding: 0;
    margin: 0;
}

body::before {
    content: '';
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-image: 
        url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Ccircle cx='30' cy='30' r='2'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    pointer-events: none;
    z-index: 1;
}

.hero-section {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    z-index: 10;
    padding: 2rem 1.5rem;
}

.auth-container {
    width: 100%;
    max-width: 480px;
    padding: 0;
}

.auth-card {
    background: var(--glass);
    backdrop-filter: blur(30px);
    border: 1px solid var(--glass-border);
    border-radius: 28px;
    box-shadow: 0 30px 80px rgba(0,0,0,0.4);
    display: flex;
    flex-direction: column;
    transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    overflow: visible !important;
}

.auth-card:hover {
    box-shadow: 0 40px 100px rgba(0,0,0,0.5);
    border-color: rgba(255,255,255,0.3);
}

.auth-header {
    padding: 3.5rem 3rem 2.5rem;
    text-align: center;
    background: rgba(255,255,255,0.05);
    border-radius: 28px 28px 0 0;
    border-bottom: 1px solid rgba(255,255,255,0.1);
}

.hero-icon {
    width: 90px;
    height: 90px;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    border-radius: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1.75rem;
    box-shadow: 0 20px 60px rgba(30,64,175,0.5);
}

.hero-icon i {
    font-size: 2.5rem;
    color: white;
}

.auth-title {
    font-size: 2.5rem;
    font-weight: 900;
    background: linear-gradient(135deg, #ffffff 0%, var(--primary-light) 50%, var(--accent) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin: 0 0 1rem 0;
    line-height: 1.15;
    word-break: keep-all;
    white-space: normal;
}

.auth-subtitle {
    color: rgba(255,255,255,0.85);
    font-size: 1.1rem;
    margin: 0;
    line-height: 1.6;
    font-weight: 400;
}

.auth-body {
    padding: 3rem;
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 1.75rem;
}

.error-alert {
    background: rgba(239,68,68,0.2);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(239,68,68,0.4);
    border-radius: 20px;
    color: #fecaca;
    padding: 1.5rem 1.75rem;
    margin: 0;
    text-align: left;
    font-weight: 500;
    line-height: 1.6;
    font-size: 0.95rem;
}

.error-alert i {
    margin-right: 0.75rem;
}

.google-btn {
    background: rgba(255,255,255,0.15);
    backdrop-filter: blur(20px);
    border: 1px solid var(--glass-border);
    border-radius: 20px;
    padding: 1.25rem 1.5rem;
    font-weight: 600;
    font-size: 1rem;
    color: white;
    text-decoration: none;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.875rem;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    line-height: 1.4;
}

.google-btn:hover {
    background: rgba(255,255,255,0.25);
    border-color: rgba(255,255,255,0.3);
    transform: translateY(-2px);
    color: white;
    text-decoration: none;
}

.google-icon {
    width: 20px;
    height: 20px;
}

.or-divider {
    position: relative;
    text-align: center;
    margin: 2.25rem 0;
    color: rgba(255,255,255,0.6);
    font-size: 0.95rem;
}

.or-divider::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 0;
    right: 0;
    height: 1px;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
}

.or-divider span {
    background: var(--glass);
    padding: 0 1.75rem;
}


.form-floating {
    position: relative;
}

.form-control {
    width: 100%;
    background: rgba(255,255,255,0.12);
    border: 1px solid var(--glass-border);
    border-radius: 20px;
    padding: 1.5rem 1.5rem 1.5rem 4.5rem !important;
    font-size: 1rem;
    color: white;
    height: 68px;
    transition: all 0.3s ease;
}

.form-control:focus {
    background: rgba(255,255,255,0.2);
    border-color: var(--primary-light);
    box-shadow: 0 0 0 0.2rem rgba(59,130,246,0.25);
    outline: none;
}


.input-icon {
    position: absolute;
    left: 1.5rem;
    top: 50%;
    transform: translateY(-50%);
    color: rgba(255,255,255,0.6);
    font-size: 1.125rem;
    z-index: 10;
    pointer-events: none;
}

.form-control:focus ~ .input-icon {
    color: var(--primary-light);
}

.form-floating label {
    position: absolute;
    left: 4.5rem;
    top: 50%;
    transform: translateY(-50%);
    color: rgba(255,255,255,0.6);
    font-size: 0.95rem;
    pointer-events: none;
    z-index: 5;
    transition: all 0.3s ease;
    opacity: 1;
}

.form-control:focus ~ label,
.form-control:not(:placeholder-shown) ~ label {
    opacity: 0; 
}


.form-control:placeholder-shown:not(:focus) ~ label {
    opacity: 1;
}


.input-icon {
    position: absolute;
    left: 1.5rem;
    top: 50%;
    transform: translateY(-50%);
    color: rgba(255,255,255,0.6);
    font-size: 1.1rem;
    z-index: 10;
}

.form-floating {
    position: relative;
}

.form-control {
    width: 100%;
    background: rgba(255,255,255,0.12);
    border: 1px solid var(--glass-border);
    border-radius: 20px;
    padding: 1.5rem 1.5rem 1.5rem 4.5rem !important;
    font-size: 1rem;
    color: white;
    height: 68px;
    transition: all 0.3s ease;
}

.form-control:focus {
    background: rgba(255,255,255,0.2);
    border-color: var(--primary-light);
    box-shadow: 0 0 0 0.2rem rgba(59,130,246,0.25);
    outline: none;
}


.input-icon {
    position: absolute;
    left: 1.5rem;
    top: 50%;
    transform: translateY(-50%);
    color: rgba(255,255,255,0.6);
    font-size: 1.125rem;
    z-index: 10;
    pointer-events: none;
}

.form-control:focus ~ .input-icon {
    color: var(--primary-light);
}

.form-floating label {
    position: absolute;
    left: 4.5rem;
    top: 50%;
    transform: translateY(-50%);
    color: rgba(255,255,255,0.6);
    font-size: 0.95rem;
    pointer-events: none;
    z-index: 5;
    transition: color 0.3s ease;
}


.form-control:focus ~ label {
    color: var(--primary-light) !important;
}

.input-icon {
    position: absolute;
    left: 1.5rem; 
    top: 50%;
    transform: translateY(-50%);
    color: rgba(255,255,255,0.6);
    font-size: 1.125rem;
    z-index: 15; 
    pointer-events: none;
    width: 1.25rem;
    height: 1.25rem;
    display: flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
}


.form-control:focus ~ .input-icon {
    color: var(--primary-light) !important;
    transform: translateY(-50%) scale(1.1);
}

.auth-btn {
    background: linear-gradient(135deg, var(--gold) 0%, #fbbf24 50%, #f59e0b 100%);
    border: none;
    border-radius: 20px;
    padding: 1.375rem 2rem;
    font-weight: 700;
    font-size: 1.05rem;
    color: #1e293b !important;
    width: 100%;
    position: relative;
    overflow: hidden;
    backdrop-filter: blur(20px);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    height: 65px;
    line-height: 1.3;
    margin-top: 0.5rem;
    box-shadow: 0 12px 40px rgba(245, 158, 11, 0.4);
}

.auth-btn:hover {
    transform: translateY(-3px) scale(1.02);
    box-shadow: 0 20px 50px rgba(245, 158, 11, 0.6);
    color: #1e293b !important;
}

.auth-footer {
    padding: 2.5rem 3rem 3.5rem;
    text-align: center;
    border-top: 1px solid rgba(255,255,255,0.1);
    margin-top: auto;
}

.auth-footer p {
    margin: 0;
    color: rgba(255,255,255,0.85);
    font-size: 1rem;
    line-height: 1.6;
    font-weight: 500;
}

.register-link {
    color: var(--primary-light);
    text-decoration: none;
    font-weight: 700;
    transition: all 0.3s ease;
}

.register-link:hover {
    color: white;
    text-decoration: underline;
}


@media (max-width: 768px) {
    .hero-section { padding: 2.5rem 1rem; }
    .auth-container { max-width: 100%; }
    .auth-header, .auth-body, .auth-footer { 
        padding-left: 2.25rem !important; 
        padding-right: 2.25rem !important; 
    }
    .auth-title { font-size: 2.25rem !important; }
}

@media (max-width: 480px) {
    .auth-header, .auth-body, .auth-footer { 
        padding-left: 1.75rem !important; 
        padding-right: 1.75rem !important; 
    }
    .auth-title { font-size: 2rem !important; }
    

    .form-control {
        padding: 1.25rem 1.25rem 1.25rem 4.25rem;
    }
    .input-icon {
        left: 1.375rem;
        font-size: 1.1rem;
    }
    .form-floating > label {
        left: 4.25rem;
    }
}
</style>


<section class="hero-section">
    <div class="auth-container">
        <div class="auth-card">
   
            <div class="auth-header">
                <div class="hero-icon">
                    <i class="fas fa-paw"></i>
                </div>
                <h1 class="auth-title">Welcome Back</h1>
                <p class="auth-subtitle">Sign in to continue your PawMart shopping 🐾</p>
            </div>

            <div class="auth-body">
                <?php if ($error): ?>
                    <div class="error-alert">
                        <i class="fas fa-exclamation-triangle"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

         
                <a href="https://accounts.google.com/o/oauth2/auth?client_id=1045236357747-9rlk1o19h82vqgs9a4gb9t0abdccm3tv.apps.googleusercontent.com&redirect_uri=http%3A%2F%2Flocalhost%2Fpetshop%2Flogin.php&scope=email%20profile&response_type=code&access_type=offline&prompt=consent" 
                   class="google-btn">
                    <img src="https://developers.google.com/identity/images/g-logo.png" alt="Google" class="google-icon">
                    Continue with Google
                </a>

           
                <div class="or-divider">
                    <span>or</span>
                </div>

                <form method="POST" style="display: flex; flex-direction: column; gap: 1.5rem;">
                 

<div class="form-floating">
    <input type="email" 
           class="form-control" 
           id="emailInput"
           name="email" 
           placeholder=" " 
           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" 
           required 
           autocomplete="email">
    <i class="fas fa-envelope input-icon"></i>
    <label for="emailInput">Email Address</label>
</div>


<div class="form-floating">
    <input type="password" 
           class="form-control" 
           id="passwordInput"
           name="password" 
           placeholder=" " 
           required 
           autocomplete="current-password">
    <i class="fas fa-lock input-icon"></i>
    <label for="passwordInput">Password</label>
</div>
                    <button type="submit" name="login" class="auth-btn">
                                               <i class="fas fa-sign-in-alt me-2"></i>Login
                    </button>
                </form>
            </div>

         
            <div class="auth-footer">
                <p>
                    Don't have an account? 
                    <a href="register.php" class="register-link">Create Account</a>
                </p>
            </div>
        </div>
    </div>
</section>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<?php include 'includes/footer.php'; ?>