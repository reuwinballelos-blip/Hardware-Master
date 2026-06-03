<?php
include "db.php";

if(isset($_GET['id'])){
    $id = (int)$_GET['id']; // ensure ID is integer

    // Step 1: Delete all sale items related to this product
    $stmt1 = $conn->prepare("DELETE FROM sale_items WHERE product_id = ?");
    $stmt1->bind_param("i", $id);
    $stmt1->execute();
    $stmt1->close();

    // Step 2: Delete the product itself
    $stmt2 = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt2->bind_param("i", $id);
    $stmt2->execute();
    $stmt2->close();

    // Redirect back to dashboard
    header("Location: dashboard.php");
    exit;
} else {
    echo "No product ID specified.";
}

$conn->close();
?>