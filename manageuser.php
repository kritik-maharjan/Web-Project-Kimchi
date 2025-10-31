<?php
session_start();
include 'adminauth.php';  
redirectIfNotAuthenticated();

$host = "localhost";
$username = "root";
$password = "";
$dbname = "food "; 
$conn = new mysqli($host, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle user deletion
if (isset($_GET['delete_user'])) {
    $user_id = $_GET['delete_user'];
    
    // Ensure we don't delete the admin account
    if ($user_id != $_SESSION['user_id']) {
        $delete_query = "DELETE FROM users WHERE id = ?";
        $delete_stmt = $conn->prepare($delete_query);
        $delete_stmt->bind_param("i", $user_id);
        
        if ($delete_stmt->execute()) {
            $_SESSION['message'] = "User deleted successfully.";
        } else {
            $_SESSION['message'] = "Error deleting user.";
        }
    } else {
        $_SESSION['message'] = "You cannot delete your own account.";
    }
    
    header("Location: manageuser.php");
    exit();
}

// Handle role change
if (isset($_POST['change_role'])) {
    $user_id = $_POST['user_id'];
    $new_role = $_POST['role'];
    
    // Ensure the admin can't change their own role
    if ($user_id != $_SESSION['user_id']) {
        $role_query = "UPDATE users SET role = ? WHERE id = ?";
        $role_stmt = $conn->prepare($role_query);
        $role_stmt->bind_param("si", $new_role, $user_id);
        
        if ($role_stmt->execute()) {
            $_SESSION['message'] = "User role updated successfully.";
        } else {
            $_SESSION['message'] = "Error updating user role.";
        }
    } else {
        $_SESSION['message'] = "You cannot change your own role.";
    }
    
    header("Location: manageuser.php");
    exit();
}

// Get all users
$users_query = "SELECT * FROM users";
$users_result = $conn->query($users_query);
?>
