<?php
require_once 'includes/functions.php';
include 'includes/header.php';

$stmt = $pdo->query("SELECT * FROM products WHERE is_deleted = 0");
$products = $stmt->fetchAll();
?>

<style>
:root {

    --primary: #1e40af;
    --primary-light: #3b82f6;
    --secondary: #0f172a;
    --accent: #8b5cf6;
    --gold: #f59e0b;
    --emerald: #10b981;
    --surface: linear-gradient(145deg, #1e293b 0%, #334155 100%);
    --surface-light: linear-gradient(145deg, #f8fafc 0%, #e2e8f0 100%);
    --glass: rgba(255, 255, 255, 0.1);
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
    min-height: 90vh;
    display: flex;
    align-items: center;
    position: relative;
    z-index: 10;
    padding: 2rem 1rem;
    background: 
        linear-gradient(135deg, rgba(15, 23, 42, 0.8) 0%, rgba(30, 41, 59, 0.9) 100%),
        var(--surface);
    backdrop-filter: blur(20px);
    border-bottom: 1px solid var(--glass-border);
}

.hero-content h1 {
    font-size: clamp(3rem, 7vw, 5.5rem);
    font-weight: 900;
    background: linear-gradient(135deg, #ffffff 0%, var(--primary-light) 50%, var(--accent) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    line-height: 1;
    margin-bottom: 1.5rem;
    text-shadow: 0 4px 20px rgba(0,0,0,0.3);
}

.hero-content .lead {
    font-size: 1.4rem;
    color: rgba(255,255,255,0.9);
    font-weight: 400;
    max-width: 600px;
    margin-bottom: 2.5rem;
}

.hero-btn {
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 50%, var(--accent) 100%);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 20px;
    padding: 20px 40px;
    font-weight: 700;
    font-size: 1.15rem;
    box-shadow: 0 12px 40px rgba(30, 64, 175, 0.4), inset 0 1px 0 rgba(255,255,255,0.2);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    color: white;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 1rem;
    position: relative;
    overflow: hidden;
    backdrop-filter: blur(20px);
}

.hero-btn:hover {
    transform: translateY(-4px) scale(1.05);
    box-shadow: 0 20px 50px rgba(30, 64, 175, 0.6), inset 0 1px 0 rgba(255,255,255,0.3);
}

#products { padding: 6rem 1rem; position: relative; z-index: 10; }

.section-title {
    font-size: clamp(3rem, 6vw, 4.5rem);
    font-weight: 900;
    background: linear-gradient(135deg, #ffffff 0%, var(--primary-light) 50%, var(--accent) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    text-align: center;
    margin-bottom: 5rem;
    text-shadow: 0 4px 20px rgba(0,0,0,0.3);
    position: relative;
}

.section-title::after {
    content: '';
    position: absolute;
    bottom: -20px;
    left: 50%;
    transform: translateX(-50%);
    width: 120px;
    height: 6px;
    background: linear-gradient(90deg, var(--primary), var(--accent), var(--gold));
    border-radius: 3px;
    box-shadow: 0 4px 15px rgba(30,64,175,0.4);
}

.product-grid { max-width: 1400px; margin: 0 auto; }

.product-card {
    height: 420px;
    background: var(--glass);
    backdrop-filter: blur(30px);
    border: 1px solid var(--glass-border);
    border-radius: 28px;
    overflow: hidden;
    transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
    position: relative;
    display: flex;
    flex-direction: column;
}

.product-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, transparent, var(--primary-light), var(--accent), var(--gold), transparent);
    opacity: 0;
    transition: all 0.5s ease;
}

.product-card:hover {
    transform: translateY(-20px) scale(1.03);
    box-shadow: 0 40px 100px rgba(0,0,0,0.5);
    border-color: rgba(255,255,255,0.3);
}

.product-card:hover::before { 
    opacity: 1; 
    box-shadow: 0 0 20px rgba(59, 130, 246, 0.6);
}


.product-image-container {
    flex-shrink: 0;
    height: 200px; 
    padding: 1.5rem;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255,255,255,0.05);
    transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
}

.product-card:hover .product-image-container {
    background: rgba(255,255,255,0.1);
}

.product-card .card-img-top {
    width: 100%;
    height: 100%;
    object-fit: contain;
    transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    filter: drop-shadow(0 10px 30px rgba(0,0,0,0.3));
}

.product-card:hover .card-img-top {
    transform: scale(1.1) rotate(2deg);
}

.card-body {
    flex: 1;
    display: flex;
    flex-direction: column;
    padding: 1.75rem 1.75rem 1rem !important; 
    z-index: 2;
}

.card-content {
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding-bottom: 1rem;
}

.product-card .card-title {
    color: rgba(255,255,255,0.95);
    font-size: 1.25rem; 
    font-weight: 300;
    margin-bottom: 1rem;
    line-height: 1.3;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-shadow: 0 2px 10px rgba(0,0,0,0.3);
}

.product-price { 
    background: linear-gradient(135deg, var(--gold), #fbbf24);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    font-size: 1.75rem; 
    font-weight: 700;
    margin-bottom: 0;
    text-shadow: 0 4px 20px rgba(245,158,11,0.4);
}

.card-footer {
    padding-top: 1rem;
    border-top: 1px solid rgba(255,255,255,0.1);
    margin-top: auto;
    padding-bottom: 1rem;
}

.btn-warning-custom {
    background: linear-gradient(135deg, var(--gold) 0%, #fbbf24 50%, #f59e0b 100%);
    border: 1px solid rgba(255,255,255,0.3);
    border-radius: 16px; 
    padding: 12px 24px; 
    font-weight: 700;
    font-size: 0.95rem; 
    box-shadow: 0 8px 25px rgba(245, 158, 11, 0.5), inset 0 1px 0 rgba(255,255,255,0.3);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    color: #1e293b;
    width: 100%;
    position: relative;
    overflow: hidden;
    backdrop-filter: blur(20px);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.btn-warning-custom:hover:not(:disabled) {
    transform: translateY(-3px) scale(1.03);
    box-shadow: 0 16px 40px rgba(245, 158, 11, 0.7), inset 0 1px 0 rgba(255,255,255,0.4);
    color: #1e293b;
}

.btn-warning-custom:disabled {
    background: rgba(71, 85, 105, 0.5);
    color: rgba(255,255,255,0.6);
    cursor: not-allowed;
    transform: none;
    box-shadow: 0 4px 15px rgba(0,0,0,0.3);
}

.no-products {
    text-align: center;
    padding: 6rem 3rem;
    background: var(--glass);
    backdrop-filter: blur(30px);
    border-radius: 28px;
    border: 1px solid var(--glass-border);
    box-shadow: 0 30px 80px rgba(0,0,0,0.4);
    margin: 2rem 0;
}

.empty-state-icon {
    width: 160px;
    height: 160px;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    border-radius: 28px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 3rem;
    box-shadow: 0 20px 60px rgba(30,64,175,0.5);
    position: relative;
    overflow: hidden;
}

.empty-state-icon i {
    font-size: 4rem;
    color: white;
    z-index: 2;
    filter: drop-shadow(0 8px 20px rgba(0,0,0,0.4));
}

@media (max-width: 768px) {
    .hero-section { min-height: 80vh; text-align: center; padding: 3rem 1rem; }
    .hero-content h1 { font-size: 3rem !important; }
    #products { padding: 4rem 1rem; }
    .product-card { height: 380px; } 
    .product-image-container { height: 180px; padding: 1.25rem; }
    .card-body { padding: 1.5rem 1.5rem 1rem !important; }
}

@media (max-width: 576px) {
    .product-card { height: 360px; }
    .product-image-container { height: 160px; padding: 1rem; }
    .card-body { padding: 1.25rem 1.25rem 0.75rem !important; }
    .product-price { font-size: 1.5rem; }
    .btn-warning-custom { padding: 10px 20px; font-size: 0.9rem; }
    .hero-btn { padding: 16px 28px; font-size: 1rem; }
}
</style>


<section class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <div class="hero-content">
                    <h1>Everything <br><span>Your Pet Needs</span></h1>
                    <p class="lead">Premium pet supplies, food, and products from trusted manufacturers.</p>
                    <a href="#products" class="hero-btn">
                        <i class="fas fa-shopping-basket"></i> Shop Now
                    </a>
                </div>
            </div>
            <div class="col-lg-6 text-center">
                <div style="max-width: 500px; margin: 0 auto; position: relative; z-index: 2;">
                    <img src="https://www.webbox.co.uk/wp-content/uploads/2019/04/shutterstock_1095001973.webp" 
                         class="img-fluid rounded-4" 
                         alt="Happy Pets"
                         style="border-radius: 32px; max-height: 500px; object-fit: cover; box-shadow: 0 40px 120px rgba(0,0,0,0.6); transform: rotate(-3deg);">
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container product-grid" id="products">
    <h2 class="section-title">Our Premium Products</h2>

    <div class="row g-5">
        <?php if (count($products) > 0): ?>
            <?php foreach ($products as $product): ?>
                <?php
                $img_value = trim($product['image'] ?? '');
                if (empty($img_value)) {
                    $display_img = 'assets/images/no-image.png';
                } elseif (filter_var($img_value, FILTER_VALIDATE_URL)) {
                    $display_img = $img_value;
                } else {
                    $local_path = 'assets/images/' . $img_value;
                    $display_img = file_exists($local_path) ? $local_path : 'assets/images/no-image.png';
                }
                ?>

                <div class="col-xl-3 col-lg-4 col-md-5">
                    <div class="product-card">
                     
                        <div class="product-image-container">
                            <img src="<?= htmlspecialchars($display_img) ?>" 
                                 class="card-img-top" 
                                 alt="<?= htmlspecialchars($product['name']) ?>"
                                 onerror="this.src='assets/images/no-image.png'">
                        </div>

                        
                        <div class="card-body">
                            <div class="card-content">
                                <h5 class="card-title"><?= htmlspecialchars($product['name']) ?></h5>
                                <p class="product-price">₱<?= number_format($product['price'], 0) ?></p>
                            </div>
                            
                          
                            <div class="card-footer">
                                <form action="add_to_cart.php" method="POST">
                                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                    <button type="submit" name="add_to_cart" 
                                            class="btn btn-warning-custom"
                                            <?= ($product['stock'] <= 0) ? 'disabled' : '' ?>>
                                        <i class="fas fa-cart-plus me-2"></i>
                                        <?= ($product['stock'] > 0) ? 'Add to Cart' : 'Out of Stock' ?>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12 no-products">
                <div class="empty-state-icon">
                                   <i class="fas fa-box-open"></i>
                </div>
                <h3 class="h1 fw-bold mb-4" style="color: rgba(255,255,255,0.95);">No products available yet</h3>
                <p class="fs-4" style="color: rgba(255,255,255,0.8);">Check back soon for amazing pet products!</p>
            </div>
        <?php endif; ?>
    </div>
</section>


<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<?php include 'includes/footer.php'; ?>