<?php
session_start();
include "db.php";

// Protection Check
if(!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin'){
    header("Location: loginn.php");
    exit;
}

// Check kung may ID
if(!isset($_GET["id"]) || empty($_GET["id"])){
    die("Error: No Product ID provided.");
}

$id = (int)$_GET["id"];

// Handle Update Logic
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $conn->real_escape_string($_POST["name"]);
    $price = (float)$_POST["price"];
    $stock = (int)$_POST["stock"];
    $type = $conn->real_escape_string($_POST["type"]); // Dinagdag para makuha ang bagong Type input

    // Isinama ang 'type' sa SQL UPDATE statement
    $update_sql = "UPDATE products SET name='$name', price='$price', stock='$stock', type='$type' WHERE id=$id";
    
    if ($conn->query($update_sql)) {
        header("Location: dashboard.php?status=updated");
        exit;
    } else {
        die("Update Failed: " . $conn->error);
    }
}

// Kunin ang data para sa form
$result = $conn->query("SELECT * FROM products WHERE id=$id");
if(!$result || $result->num_rows == 0){
    die("Error: Product not found.");
}
$row = $result->fetch_assoc();

// Kukunin ang kasalukuyang type mula sa database
$current_type = $row['type'] ?? '';

// Stock Color
$stockClassClass = ($row['stock'] <= 5) ? 'low' : (($row['stock'] <= 10) ? 'medium' : 'high');
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Product</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #ebedef; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .edit-card { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 8px 20px rgba(0,0,0,0.1); width: 380px; border-top: 5px solid #1a2a6c; }
        h2 { color: #1a2a6c; text-align: center; margin-bottom: 20px; text-transform: uppercase; }
        label { display: block; margin-top: 15px; font-weight: bold; font-size: 13px; color: #555; }
        input, select { width: 100%; padding: 12px; margin-top: 5px; border: 2px solid #ddd; border-radius: 8px; box-sizing: border-box; outline: none; font-family: inherit; }
        input:focus, select:focus { border-color: #1a2a6c; }
        .stock.low { border-color: #dc3545; }
        .stock.medium { border-color: #ffc107; }
        .stock.high { border-color: #28a745; }
        button { width: 100%; padding: 14px; background: #1a2a6c; color: white; border: none; border-radius: 8px; margin-top: 25px; cursor: pointer; font-weight: bold; transition: 0.3s; }
        button:hover { background: #2c3e50; }
        .back { display: block; text-align: center; margin-top: 15px; color: #007bff; text-decoration: none; font-size: 13px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="edit-card">
        <h2>Edit Product</h2>
        <form method="POST">
            <label>Product Name</label>
            <input type="text" name="name" value="<?= htmlspecialchars($row['name']) ?>" required>

            <label>Product Type / Category</label>
            <select name="type" required>
                <option value="" disabled style="color:#94a3b8;">Select Product Type</option>
                <option value="Tools" <?= ($current_type === 'Tools') ? 'selected' : '' ?>>Tools</option>
                <option value="Fasteners and Hardware" <?= ($current_type === 'Fasteners and Hardware') ? 'selected' : '' ?>>Fasteners and Hardware</option>
                <option value="Electrical Supplies" <?= ($current_type === 'Electrical Supplies') ? 'selected' : '' ?>>Electrical Supplies</option>
                <option value="Plumbing and Bathroom Fixtures" <?= ($current_type === 'Plumbing and Bathroom Fixtures') ? 'selected' : '' ?>>Plumbing and Bathroom Fixtures</option>
                <option value="Paints and Chemicals" <?= ($current_type === 'Paints and Chemicals') ? 'selected' : '' ?>>Paints and Chemicals</option>
                <option value="Construction Materials" <?= ($current_type === 'Construction Materials') ? 'selected' : '' ?>>Construction Materials</option>
            </select>

            <label>Price (₱)</label>
            <input type="number" step="0.01" name="price" value="<?= htmlspecialchars($row['price']) ?>" required>

            <label>Stock Level</label>
            <input type="number" name="stock" value="<?= htmlspecialchars($row['stock']) ?>" class="stock <?= $stockClassClass ?>" required>

            <button type="submit">Update Details</button>
        </form>
        <a href="dashboard.php" class="back">← Cancel & Back</a>
    </div>
</body>
</html>