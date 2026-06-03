<?php
include 'db_connect.php';

if (isset($_POST['submit'])) {
    $asset_name = $_POST['asset_name'];
    $category = $_POST['category'];
    $assigned_to = $_POST['assigned_to'];
    $asset_condition = $_POST['asset_condition'];

    $stmt = $conn->prepare("INSERT INTO it_assets (asset_name, category, assigned_to, asset_condition) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $asset_name, $category, $assigned_to, $asset_condition);
    $stmt->execute();
    $stmt->close();

    header("Location: assets.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Asset</title>
</head>
<body>
<h2>Add New Asset</h2>
<form method="post" action="">
    <label>Asset Name:</label><br>
    <input type="text" name="asset_name" required><br><br>
    <label>Category:</label><br>
    <input type="text" name="category" required><br><br>
    <label>Assigned To:</label><br>
    <input type="text" name="assigned_to" required><br><br>
    <label>Condition:</label><br>
    <select name="asset_condition" required>
        <option value="Good">Good</option><br>
        <option value="Damaged">Damaged</option><br>
        <option value="Needs Repair">Needs Repair</option><br>
    </select><br><br>
    <input type="submit" name="submit" value="Add Asset">
</form><br>
<a href="assets.php">Back to List</a>
</body>
</html>