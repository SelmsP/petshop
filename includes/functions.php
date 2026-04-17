<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php'; 
require_once __DIR__ . '/../config/google_config.php'; 

function isLoggedIn($pdo = null) {
    if (isset($_SESSION['user_id'])) {
        return true;
    }
    
    if (isset($_COOKIE['remember_token']) && $pdo) {
        global $pdo;
        $stmt = $pdo->prepare("SELECT * FROM remember_tokens rt 
                               JOIN users u ON rt.user_id = u.id 
                               WHERE rt.token = ? AND rt.expires > NOW()");
        $stmt->execute([$_COOKIE['remember_token']]);
        $user = $stmt->fetch();
        
        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['name'] = $user['name'];
            return true;
        }
    }
    return false;
}

define('GOOGLE_CLIENT_ID', 'YOUR_GOOGLE_CLIENT_ID.apps.googleusercontent.com');
define('GOOGLE_CLIENT_SECRET', 'YOUR_GOOGLE_CLIENT_SECRET');
define('GOOGLE_REDIRECT_URI', 'https://' . $_SERVER['HTTP_HOST'] . '/login.php');

function handleGoogleCallback($code = null) {
    error_log("🔥 GOOGLE CALLBACK STARTED - Code: " . ($code ? 'YES' : 'NO'));
    
    try {
        $client = getGoogleClient();
        error_log("✅ Google Client created");
        
        if ($code) {
            error_log("🔄 Exchanging code for token...");
            $accessToken = $client->fetchAccessTokenWithAuthCode($code);
            error_log("Token response: " . print_r($accessToken, true));
            
            if (isset($accessToken['error'])) {
                error_log('❌ Google Token Error: ' . $accessToken['error_description']);
                return false;
            }
            
            $client->setAccessToken($accessToken);
            
            if ($client->getAccessToken()) {
                error_log("✅ Token valid, getting user info...");
                $oauth2 = new Google_Service_Oauth2($client);
                $googleUser = $oauth2->userinfo->get();
                error_log("✅ USER INFO: " . print_r($googleUser, true));
                
                return [
                    'id' => $googleUser->id,
                    'email' => $googleUser->email,
                    'name' => $googleUser->name,
                    'picture' => $googleUser->picture
                ];
            } else {
                error_log("❌ No access token");
                return false;
            }
        }
        error_log("❌ No code provided");
        return false;
    } catch (Exception $e) {
        error_log('💥 Google Auth EXCEPTION: ' . $e->getMessage());
        error_log('Stack trace: ' . $e->getTraceAsString());
        return false;
    }
}

function getOrCreateUserFromGoogle($googleUser) {
    global $pdo;

    $email = $googleUser['email'];
    $name = $googleUser['name'];
    $google_id = $googleUser['id']; 

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        return $user;
    }

    
    $stmt = $pdo->prepare("INSERT INTO users (name, email, google_id, role) VALUES (?, ?, ?, 'user')");
    $stmt->execute([$name, $email, $google_id]); 

    $userId = $pdo->lastInsertId();

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

function getCurrentUser($pdo) {
    if (isset($_SESSION['user_id'])) {
        return getUser($pdo, $_SESSION['user_id']);
    }
    return null;
}

function getUser($pdo, $id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getProducts($pdo, $category_id = null, $search = null, $limit = 12, $offset = 0) {
    global $pdo;
    $query = "SELECT p.*, c.name as category_name FROM products p 
              LEFT JOIN categories c ON p.category_id = c.id 
              WHERE p.status = 'active'";
    $params = [];
    
    if ($category_id) {
        $query .= " AND p.category_id = ?";
        $params[] = $category_id;
    }
    
    if ($search) {
        $query .= " AND (p.name LIKE ? OR p.description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    $query .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getProductCount($pdo, $category_id = null, $search = null) {
    global $pdo;
    $query = "SELECT COUNT(*) FROM products p WHERE p.status = 'active'";
    $params = [];
    
    if ($category_id) {
        $query .= " AND p.category_id = ?";
        $params[] = $category_id;
    }
    
    if ($search) {
        $query .= " AND (p.name LIKE ? OR p.description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}


function addToCart($product_id, $quantity = 1) {
    global $pdo;
    
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    $_SESSION['cart'][$product_id] = ($_SESSION['cart'][$product_id] ?? 0) + $quantity;
    
    if (isset($_SESSION['user_id']) && $pdo) {
        saveCartToDB($_SESSION['user_id']);
    }
    
    return true;
}

function getCartItems($pdo) {
    global $pdo;
    $items = [];
    
    if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
        $ids = array_keys($_SESSION['cart']);
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        
        $stmt = $pdo->prepare("SELECT p.*, c.name as category_name 
                             FROM products p LEFT JOIN categories c ON p.category_id = c.id 
                             WHERE p.id IN ($placeholders) AND p.status = 'active'");
        $stmt->execute($ids);
        
        while ($p = $stmt->fetch()) {
            $p['quantity'] = $_SESSION['cart'][$p['id']] ?? 0;
            if ($p['quantity'] > 0) { 
                $p['subtotal'] = $p['price'] * $p['quantity'];
                $items[] = $p;
            }
        }
    }
    return $items;
}

function getCartTotal($pdo) {
    $total = 0;
    $items = getCartItems($pdo);
    foreach ($items as $item) {
        $total += $item['subtotal'];
    }
    return $total;
}


function removeFromCart($product_id) {
    global $pdo;
  
    if (isset($_SESSION['cart'][$product_id])) {
        unset($_SESSION['cart'][$product_id]);
        
        
        if (empty($_SESSION['cart'])) {
            unset($_SESSION['cart']);
        }
        
       
        if (isset($_SESSION['user_id']) && $pdo) {
            $stmt = $pdo->prepare("DELETE FROM user_carts WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$_SESSION['user_id'], $product_id]);
        }
        
        return true;
    }
    return false;
}

function clearCart() {
    global $pdo;
    

    unset($_SESSION['cart']);
    
 
    if (isset($_SESSION['user_id']) && $pdo) {
        $stmt = $pdo->prepare("DELETE FROM user_carts WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
    }
}

function loadCartFromDB($user_id) {
    global $pdo;
    
    if (!$pdo || !$user_id) {
        $_SESSION['cart'] = [];
        return;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT product_id, quantity FROM user_carts WHERE user_id = ?");
        $stmt->execute([$user_id]);
        
        $cart = [];
        while ($row = $stmt->fetch()) {
            if ($row['quantity'] > 0) { 
                $cart[$row['product_id']] = $row['quantity'];
            }
        }
        $_SESSION['cart'] = $cart;
    } catch (Exception $e) {
        $_SESSION['cart'] = [];
    }
}

function saveCartToDB($user_id) {
    global $pdo;
    
    if (!$pdo || !$user_id) return false;
    
    try {
        
        $stmt = $pdo->prepare("DELETE FROM user_carts WHERE user_id = ?");
        $stmt->execute([$user_id]);
        
        
        if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $pid => $qty) {
                if ($qty > 0) {
                    $stmt = $pdo->prepare("INSERT INTO user_carts (user_id, product_id, quantity) VALUES (?, ?, ?)");
                    $stmt->execute([$user_id, $pid, $qty]);
                }
            }
        }
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function updateCartQuantity($product_id, $quantity) {
    global $pdo;
    
    if ($quantity <= 0) {
        return removeFromCart($product_id); 
    }
    
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id] = $quantity;
        
      
        if (isset($_SESSION['user_id']) && $pdo) {
            saveCartToDB($_SESSION['user_id']);
        }
        return true;
    }
    return false;
}

function createOrder($pdo, $user_id, $items, $total_amount, $shipping_address) {
    global $pdo;
    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, shipping_address, status) VALUES (?, ?, ?, 'pending')");
        $stmt->execute([$user_id, $total_amount, $shipping_address]);
        $order_id = $pdo->lastInsertId();
        
        foreach ($items as $item) {
            $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stmt->execute([$order_id, $item['id'], $item['quantity'], $item['price']]);
        }
        
       
        clearCart();
        
        $pdo->commit();
        return $order_id;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}

function getUserOrders($pdo, $user_id, $limit = 10) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
    $stmt->execute([$user_id, $limit]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function formatPrice($price) {
    return '₱' . number_format($price, 2);
}

function getCategories($pdo) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE status = 'active' ORDER BY name");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function generateSlug($string) {
    $slug = strtolower(trim($string));
    $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    return trim($slug, '-');
}
?>