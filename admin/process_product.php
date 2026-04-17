<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../includes/functions.php'; 

if (isset($_POST['add_product'])) {
    $name = trim($_POST['name']);
    $cat_id = intval($_POST['category_id']); 
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);

    $image_file = $_FILES['product_image'];
    $image_name = time() . '_' . basename($image_file['name']); 
    $tmp_name = $image_file['tmp_name'];
    $target_folder = "../assets/images/"; 
    $target_path = $target_folder . $image_name;

   
    if (!file_exists($target_folder)) {
        mkdir($target_folder, 0777, true);
    }

    if (move_uploaded_file($tmp_name, $target_path)) {
        try {
           
            $sql = "INSERT INTO products (category_id, name, price, stock, image, status) 
                    VALUES (?, ?, ?, ?, ?, 'active')";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$cat_id, $name, $price, $stock, $image_name]);
            
            $_SESSION['success'] = "Product '{$name}' added successfully!";
            header("Location: products.php");
            exit();

        } catch (PDOException $e) {
            die("Database Error: " . $e->getMessage() . "<br>Query: " . $sql . "<br>Params: " . json_encode([$cat_id, $name, $price, $stock, $image_name]));
        }
    } else {
        die("❌ Image upload failed! Check folder permissions: " . $target_folder);
    }
}
?>
 