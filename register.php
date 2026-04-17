<?php
require_once 'includes/functions.php';
require_once 'config/database.php'; 

if (isLoggedIn($pdo)) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

   
    if (empty($name) || empty($email) || empty($password) || empty($phone)) {
        $error = "Please fill in all required fields!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address!";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters!";
    } elseif (strlen($phone) < 10) {
        $error = "Phone number must be at least 10 digits!";
    } else {

        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR phone = ?");
        $stmt->execute([$email, $phone]);
        
        if ($stmt->fetch()) {
            $error = "Email or phone number already registered!";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            
            $stmt = $pdo->prepare("
                INSERT INTO users (name, email, password, phone, address, role, created_at)
                VALUES (?, ?, ?, ?, ?, 'user', NOW())
            ");
            
            if ($stmt->execute([$name, $email, $hashed, $phone, $address])) {
                $success = "✅ Registration successful! You can now <a href='login.php' class='fw-bold'>Sign In</a>.";
                $_POST = []; 
            } else {
                $error = "❌ Registration failed. Please try again.";
            }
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

.success-alert {
    background: rgba(34,197,94,0.2);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(34,197,94,0.4);
    border-radius: 20px;
    color: #bbf7d0;
    padding: 1.5rem 1.75rem;
    margin: 0;
    text-align: left;
    font-weight: 500;
    line-height: 1.6;
    font-size: 0.95rem;
}

.error-alert i, .success-alert i {
    margin-right: 0.75rem;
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

.login-link {
    color: var(--primary-light);
    text-decoration: none;
    font-weight: 700;
    transition: all 0.3s ease;
}

.login-link:hover {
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
}
</style>


<section class="hero-section">
    <div class="auth-container">
        <div class="auth-card">
     
            <div class="auth-header">
                <div class="hero-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <h1 class="auth-title">Create Account</h1>
                <p class="auth-subtitle">Join PawMart today 🐾</p>
            </div>

            
            <div class="auth-body">
                <?php if ($error): ?>
                    <div class="error-alert">
                        <i class="fas fa-exclamation-triangle"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="success-alert">
                        <i class="fas fa-check-circle"></i>
                        <?= $success ?>
                    </div>
                <?php endif; ?>

           
                <form method="POST" style="display: flex; flex-direction: column; gap: 1.5rem;">
                    
                    
                    <div class="form-floating">
                        <input type="text" 
                               class="form-control" 
                               id="nameInput"
                               name="name" 
                               placeholder=" " 
                               value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" 
                               required 
                               autocomplete="name">
                        <i class="fas fa-user input-icon"></i>
                        <label for="nameInput">Full Name</label>
                    </div>

                    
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
                        <input type="tel" 
                               class="form-control" 
                               id="phoneInput"
                               name="phone" 
                               placeholder=" " 
                               value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" 
                               required 
                               autocomplete="tel">
                        <i class="fas fa-phone input-icon"></i>
                        <label for="phoneInput">Phone Number</label>
                    </div>

                
                    

                    <div class="form-floating">
                        <input type="password" 
                               class="form-control" 
                               id="passwordInput"
                               name="password" 
                               placeholder=" " 
                               required 
                               autocomplete="new-password">
                        <i class="fas fa-lock input-icon"></i>
                        <label for="passwordInput">Password</label>
                    </div>

                    
                    <div class="form-floating">
                        <input type="password" 
                               class="form-control" 
                               id="confirmPasswordInput"
                               name="confirm_password" 
                               placeholder=" " 
                               required 
                               autocomplete="new-password">
                        <i class="fas fa-lock input-icon"></i>
                        <label for="confirmPasswordInput">Confirm Password</label>
                    </div>
                    <button type="submit" class="auth-btn">
                        <i class="fas fa-user-plus me-2"></i>Create Account
                    </button>
                </form>
            </div>

            
            <div class="auth-footer">
                <p>
                    Already have an account? 
                    <a href="login.php" class="login-link">Sign In Here</a>
                </p>
            </div>
        </div>
    </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<script>

const passwordInput = document.getElementById('passwordInput');
const confirmPasswordInput = document.getElementById('confirmPasswordInput');

function checkPasswordMatch() {
    const password = passwordInput.value;
    const confirmPassword = confirmPasswordInput.value;
    
    if (confirmPassword && password !== confirmPassword) {
        confirmPasswordInput.style.borderColor = '#ef4444';
                confirmPasswordInput.style.borderColor = '#ef4444';
        confirmPasswordInput.style.boxShadow = '0 0 0 0.2rem rgba(239,68,68,0.25)';
    } else {
        confirmPasswordInput.style.borderColor = 'var(--glass-border)';
        confirmPasswordInput.style.boxShadow = 'none';
    }
}

if (passwordInput && confirmPasswordInput) {
    confirmPasswordInput.addEventListener('input', checkPasswordMatch);
    passwordInput.addEventListener('input', checkPasswordMatch);
}


document.querySelectorAll('.form-control[type="password"]').forEach((input, index) => {
    const wrapper = input.closest('.form-floating');
    const toggle = document.createElement('i');
    toggle.className = 'fas fa-eye toggle-password';
    toggle.style.cssText = `
        position: absolute;
        right: 1.5rem;
        top: 50%;
        transform: translateY(-50%);
        color: rgba(255,255,255,0.6);
        font-size: 1rem;
        z-index: 20;
        cursor: pointer;
        pointer-events: auto;
        transition: all 0.3s ease;
    `;
    
    toggle.addEventListener('mouseenter', () => toggle.style.color = 'var(--primary-light)');
    toggle.addEventListener('mouseleave', () => toggle.style.color = 'rgba(255,255,255,0.6)');
    
    toggle.addEventListener('click', () => {
        const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
        input.setAttribute('type', type);
        
        if (type === 'password') {
            toggle.classList.remove('fa-eye-slash');
            toggle.classList.add('fa-eye');
        } else {
            toggle.classList.remove('fa-eye');
            toggle.classList.add('fa-eye-slash');
        }
    });
    
    wrapper.appendChild(toggle);
    wrapper.style.position = 'relative';
});


<?php if ($error): ?>
document.getElementById('nameInput')?.focus();
<?php endif; ?>
</script>

<?php include 'includes/footer.php'; ?>