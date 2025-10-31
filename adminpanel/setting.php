<?php
// Connect to DB
$conn = new mysqli("localhost", "root", "", "food ");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST["id"]; // ID of the page to update
    $name = $_POST["name"];
    $address = $_POST["address"];
    $image = $_POST["image"];

    $sql = "UPDATE pages SET name=?, address=?, image=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssi", $name, $address, $image, $id);

    if ($stmt->execute()) {
        echo "Page updated successfully!";
    } else {
        echo "Error updating page.";
    }

    $stmt->close();
}
?>
