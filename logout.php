<?php
session_start();
require_once 'includes/functions.php';
if (isset($_SESSION['user_id']) && function_exists('saveCartToDB') && isset($_SESSION['cart'])) {
    saveCartToDB($_SESSION['user_id']);
}

$_SESSION = array();
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();
header('Location: index.php?logout=1');
exit;
?>