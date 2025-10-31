<?php
$host = "localhost";
$username = "root";
$password = "";
$dbname = "food";

$conn = new mysqli($host, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(["success" => false, "messages" => ["Connection failed: " . $conn->connect_error]]);
    exit;
}

$response = [];
$success = true;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $names = $_POST['name'] ?? [];

    foreach ($names as $name) {
        $name = trim($name);
        if (empty($name)) {
            $response[] = "Category name cannot be empty.";
            $success = false;
            continue;
        }

        $check_sql = "SELECT id FROM categories WHERE name = ?";
        $stmt = $conn->prepare($check_sql);
        if ($stmt) {
            $stmt->bind_param("s", $name);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $response[] = "Category '$name' already exists.";
                $stmt->close();
                $success = false;
                continue;
            }
            $stmt->close();
        } else {
            $response[] = "Error checking '$name': " . $conn->error;
            $success = false;
            continue;
        }

        $insert_sql = "INSERT INTO categories (name) VALUES (?)";
        $stmt = $conn->prepare($insert_sql);
        if ($stmt) {
            $stmt->bind_param("s", $name);
            if ($stmt->execute()) {
                $response[] = "Category '$name' added successfully.";
            } else {
                $response[] = "Error adding '$name': " . $stmt->error;
                $success = false;
            }
            $stmt->close();
        } else {
            $response[] = "Error preparing to insert '$name': " . $conn->error;
            $success = false;
        }
    }
}

$conn->close();
echo json_encode(["success" => $success, "messages" => $response]);
?>
