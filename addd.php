<?php
include "db.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $conn->real_escape_string($_POST['name']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $imageName = "";

    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0){
        $originalName = basename($_FILES['image']['name']);
        $imageName = time() . "_" . preg_replace("/[^a-zA-Z0-9\.\-_]/", "", $originalName);
        $target = "uploads/" . $imageName;

        if(!move_uploaded_file($_FILES['image']['tmp_name'], $target)){
            die("Failed to upload image.");
        }
    } else {
        // You can set a default image here if needed, e.g. $imageName = 'default.png';
        die("Image is required.");
    }

    $query = "INSERT INTO products (name, price, stock, image) VALUES ('$name', $price, $stock, '$imageName')";
    if($conn->query($query)){
        header("Location: dashboard.php");
        exit;
    } else {
        echo "Error: " . $conn->error;
    }
} else {
    header("Location: dashboard.php");
    exit;
}
?>