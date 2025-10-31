<?php
session_name('admin_session');
session_start();

// Include admin authentication
include 'adminauth.php';
redirectIfNotAuthenticated();

// Set JSON header
header('Content-Type: application/json');

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

// Validate CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
    exit;
}

// Database connection
$host = "localhost";
$username = "root";
$password = "";
$dbname = "food";

$conn = new mysqli($host, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit;
}

// Initialize response
$response = [
    'success' => false,
    'added_count' => 0,
    'errors' => [],
    'message' => ''
];

// Validate input arrays
$names = $_POST['name'] ?? [];
$categories = $_POST['category'] ?? [];
$prices = $_POST['price'] ?? [];
$units = $_POST['unit'] ?? [];
$images = $_FILES['image'] ?? [];

// Check if all arrays have same length
if (count($names) !== count($categories) || 
    count($names) !== count($prices) || 
    count($names) !== count($units) || 
    count($names) !== count($images['name'])) {
    $response['error'] = 'Mismatched input array lengths';
    echo json_encode($response);
    exit;
}

// Create upload directory if it doesn't exist
$target_dir = "uploads/";
if (!is_dir($target_dir)) {
    if (!mkdir($target_dir, 0755, true)) {
        $response['errors'][] = 'Failed to create upload directory';
        echo json_encode($response);
        exit;
    }
}

// Process each menu item
for ($i = 0; $i < count($names); $i++) {
    $name = trim($conn->real_escape_string($names[$i]));
    $category = trim($conn->real_escape_string($categories[$i]));
    $price = floatval($prices[$i]);
    $unit = trim($conn->real_escape_string($units[$i]));
    $image_name = basename($images['name'][$i]);
    $image_tmp = $images['tmp_name'][$i];
    $img_url = '';

    // Validate inputs
    if (empty($name) || strlen($name) > 50) {
        $response['errors'][] = "Item " . ($i+1) . ": Invalid name";
        continue;
    }

    if (empty($category) || strlen($category) > 50) {
        $response['errors'][] = "Item " . ($i+1) . ": Invalid category";
        continue;
    }

    if ($price <= 0 || $price > 10000) {
        $response['errors'][] = "Item " . ($i+1) . ": Invalid price";
        continue;
    }

    if (empty($unit) || strlen($unit) > 20) {
        $response['errors'][] = "Item " . ($i+1) . ": Invalid unit";
        continue;
    }

    // Check if menu item already exists
    $check_sql = "SELECT id FROM menu_items WHERE name = ?";
    $stmt = $conn->prepare($check_sql);
    if (!$stmt) {
        $response['errors'][] = "Item " . ($i+1) . ": Database error";
        continue;
    }
    
    $stmt->bind_param("s", $name);
    $stmt->execute();
    $check_result = $stmt->get_result();
    $stmt->close();

    if ($check_result->num_rows > 0) {
        $response['errors'][] = "Item " . ($i+1) . ": '$name' already exists";
        continue;
    }

    // Process image upload
    if (!empty($image_name) && $images['error'][$i] === UPLOAD_ERR_OK) {
        // Validate image
        $image_info = getimagesize($image_tmp);
        if ($image_info === false) {
            $response['errors'][] = "Item " . ($i+1) . ": Invalid image file";
            continue;
        }

        // Check file size (max 2MB)
        if ($images['size'][$i] > 2000000) {
            $response['errors'][] = "Item " . ($i+1) . ": Image too large (max 2MB)";
            continue;
        }

        // Generate unique filename
        $file_ext = strtolower(pathinfo($image_name, PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($file_ext, $allowed_ext)) {
            $response['errors'][] = "Item " . ($i+1) . ": Invalid image format";
            continue;
        }

        $new_filename = uniqid('menu_', true) . '.' . $file_ext;
        $img_url = $target_dir . $new_filename;

        // Move uploaded file
        if (!move_uploaded_file($image_tmp, $img_url)) {
            $response['errors'][] = "Item " . ($i+1) . ": Failed to upload image";
            continue;
        }
    } else {
        $response['errors'][] = "Item " . ($i+1) . ": Image required";
        continue;
    }

    // Insert into database
    $insert_sql = "INSERT INTO menu_items (name, category, price, img_url, unit, day_of_week, Quantity) 
                   VALUES (?, ?, ?, ?, ?, 'All', 0)";
    $stmt = $conn->prepare($insert_sql);
    if (!$stmt) {
        $response['errors'][] = "Item " . ($i+1) . ": Database error";
        @unlink($img_url); // Clean up uploaded file
        continue;
    }

    $stmt->bind_param("ssdss", $name, $category, $price, $img_url, $unit);
    if ($stmt->execute()) {
        $response['added_count']++;
    } else {
        $response['errors'][] = "Item " . ($i+1) . ": Failed to save to database";
        @unlink($img_url); // Clean up uploaded file
    }
    $stmt->close();
}

// Set success message if any items were added
if ($response['added_count'] > 0) {
    $response['success'] = true;
    $response['message'] = "Successfully added {$response['added_count']} menu item(s)";
    
    if (!empty($response['errors'])) {
        $response['message'] .= ". Some items failed to add.";
    }
} else {
    $response['error'] = "Failed to add any menu items";
}

$conn->close();
echo json_encode($response);
?>