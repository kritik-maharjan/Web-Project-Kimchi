<?php
session_name('admin_session');
session_start();
include 'adminauth.php';
include('dbCon.php');
redirectIfNotAuthenticated();

// Set header for JSON response
header('Content-Type: application/json');

$response = [
    'success' => false,
    'message' => '',
    'error' => '',
    'debug' => [] // Optional debugging information
];

// Validate CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $response['error'] = 'Invalid CSRF token';
    echo json_encode($response);
    exit;
}

try {
    // Check if request is valid
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        
        // Validate ID
        if ($id <= 0) {
            throw new Exception("Invalid menu item ID");
        }

        // First get the image path and verify the item exists
        $image_path = null;
        $item_exists = false;
        
        $check_sql = $conn->prepare("SELECT img_url FROM menu_items WHERE id = ?");
        $check_sql->bind_param("i", $id);
        $check_sql->execute();
        $check_sql->bind_result($image_path);
        
        if ($check_sql->fetch()) {
            $item_exists = true;
        }
        $check_sql->close();

        if (!$item_exists) {
            throw new Exception("Menu item not found");
        }

        // Delete the menu item
        $delete_sql = $conn->prepare("DELETE FROM menu_items WHERE id = ?");
        $delete_sql->bind_param("i", $id);

        if ($delete_sql->execute()) {
            // If deletion was successful, delete the associated image file if it exists
            if ($image_path && file_exists($image_path) && is_file($image_path)) {
                if (!unlink($image_path)) {
                    // Log the error but don't fail the operation
                    error_log("Failed to delete image file: " . $image_path);
                    $response['debug']['file_deletion'] = "Failed to delete image file";
                }
            }
            
            $response['success'] = true;
            $response['message'] = "Menu item deleted successfully";
            
            // Also delete from any related tables (like order_items if needed)
            // $conn->query("DELETE FROM order_items WHERE menu_item_id = $id");
            
        } else {
            throw new Exception("Error deleting menu item: " . $conn->error);
        }
        
        $delete_sql->close();
        
    } else {
        throw new Exception("Invalid request method or missing ID");
    }
} catch (Exception $e) {
    $response['error'] = $e->getMessage();
    // $response['debug']['trace'] = $e->getTrace(); // Uncomment for debugging
    
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}

echo json_encode($response);
exit;
?>