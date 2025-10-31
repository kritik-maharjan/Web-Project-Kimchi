<?php
session_name('admin_session');
session_start();
include 'adminauth.php';
redirectIfNotAuthenticated();

// Set header for JSON response
header('Content-Type: application/json');

$response = [
    'success' => false,
    'message' => '',
    'error' => '',
    'debug' => [] // For debugging purposes
];

// Validate CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $response['error'] = 'Invalid CSRF token';
    echo json_encode($response);
    exit;
}

$host = "localhost";
$username = "root";
$password = "";
$dbname = "food";

try {
    $conn = new mysqli($host, $username, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception("Database connection failed: " . $conn->connect_error);
    }

    // Check if form is submitted with required fields
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'], $_POST['name'], $_POST['category'], $_POST['unit'], $_POST['price'], $_POST['Quantity'])) {
        
        // Sanitize and validate inputs
        $id = (int)$_POST['id'];
        if ($id <= 0) throw new Exception("Invalid menu item ID");
        
        $name = trim($conn->real_escape_string($_POST['name']));
        if (empty($name)) throw new Exception("Item name cannot be empty");
        if (strlen($name) > 50) throw new Exception("Item name too long (max 50 characters)");
        
        $category = trim($conn->real_escape_string($_POST['category']));
        if (empty($category)) throw new Exception("Category cannot be empty");
        
        $unit = trim($conn->real_escape_string($_POST['unit']));
        if (empty($unit)) throw new Exception("Unit cannot be empty");
        
        $price = (float)$_POST['price'];
        if ($price <= 0 || $price > 10000) throw new Exception("Price must be between 0.01 and 10,000");
        
        $Quantity = (int)$_POST['Quantity'];
        if ($Quantity <= 0 || $Quantity > 1000) throw new Exception("Quantity must be between 1 and 1,000");
        
        $day_of_week = !empty($_POST['day_of_week']) ? trim($conn->real_escape_string($_POST['day_of_week'])) : 'All';

        // Handle image upload
        $img_url = null;
        $old_img_url = null;
        
        if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $target_dir = "uploads/";
            
            // Create directory if it doesn't exist
            if (!is_dir($target_dir)) {
                if (!mkdir($target_dir, 0755, true)) {
                    throw new Exception("Failed to create upload directory");
                }
            }

            // Validate image
            $image_info = getimagesize($_FILES['image']['tmp_name']);
            if ($image_info === false) {
                throw new Exception("File is not a valid image");
            }

            // Check file size (max 2MB)
            if ($_FILES['image']['size'] > 2000000) {
                throw new Exception("Image is too large (max 2MB)");
            }

            // Generate secure filename
            $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
            if (!in_array($file_ext, $allowed_ext)) {
                throw new Exception("Only JPG, JPEG, PNG & GIF files are allowed");
            }

            $new_filename = uniqid('menu_', true) . '.' . $file_ext;
            $target_file = $target_dir . $new_filename;

            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $img_url = $target_file;
                
                // Get old image path to delete it after successful update
                $stmt = $conn->prepare("SELECT img_url FROM menu_items WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $stmt->bind_result($old_img_url);
                $stmt->fetch();
                $stmt->close();
            } else {
                throw new Exception("Error uploading image");
            }
        }

        // Prepare and execute update query
        if ($img_url) {
            $update_sql = "UPDATE menu_items SET name=?, category=?, unit=?, Quantity=?, price=?, img_url=?, day_of_week=? WHERE id=?";
            $stmt = $conn->prepare($update_sql);
            $stmt->bind_param("sssidsii", $name, $category, $unit, $Quantity, $price, $img_url, $day_of_week, $id);
        } else {
            $update_sql = "UPDATE menu_items SET name=?, category=?, unit=?, Quantity=?, price=?, day_of_week=? WHERE id=?";
            $stmt = $conn->prepare($update_sql);
            $stmt->bind_param("sssidsi", $name, $category, $unit, $Quantity, $price, $day_of_week, $id);
        }

        if ($stmt->execute()) {
            // Delete old image if update was successful and we have a new image
            if ($img_url && $old_img_url && file_exists($old_img_url)) {
                @unlink($old_img_url);
            }
            
            $response['success'] = true;
            $response['message'] = "Menu item updated successfully";
        } else {
            // Delete the new image if the update failed
            if ($img_url && file_exists($img_url)) {
                @unlink($img_url);
            }
            throw new Exception("Error updating menu item: " . $conn->error);
        }

        $stmt->close();
    } else {
        throw new Exception("Invalid request - missing required fields");
    }
} catch (Exception $e) {
    $response['error'] = $e->getMessage();
    // $response['debug'] = ['post' => $_POST, 'files' => $_FILES]; // Uncomment for debugging
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}

echo json_encode($response);
exit;