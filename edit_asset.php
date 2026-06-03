<?php
include 'db_connect.php';
$id = intval($_GET['id']);

$result = $conn->query("SELECT * FROM it_assets WHERE asset_id=$id");
$row = $result->fetch_assoc();

if (isset($_POST['submit'])) {
    $asset_name = $_POST['asset_name'];
    $category = $_POST['category'];
    $assigned_to = $_POST['assigned_to'];
    $asset_condition = $_POST['asset_condition'];

    $stmt = $conn->prepare("UPDATE it_assets SET asset_name=?, category=?, assigned_to=?, asset_condition=? WHERE asset_id=?");
    $stmt->bind_param("ssssi", $asset_name, $category, $assigned_to, $asset_condition, $id);
    $stmt->execute();
    $stmt->close();

    header("Location: assets.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Asset</title>
</head>
<body>
<h2>Edit Asset</h2>
<form method="post" action="">
    <label>Asset Name:</label><br>
    <input type="text" name="asset_name" value="<?php echo htmlspecialchars($row['asset_name']); ?>" required><br><br>
    <label>Category:</label><br>
    <input type="text" name="category" value="<?php echo htmlspecialchars($row['category']); ?>" required><br><br>
    <label>Assigned To:</label><br>
    <input type="text" name="assigned_to" value="<?php echo htmlspecialchars($row['assigned_to']); ?>" required><br><br>
    <label>Condition:</label><br>
    <select name="asset_condition" required><br>
        <option value="Good" <?php if($row['asset_condition']=="Good") echo "selected"; ?>>Good</option><br>
        <option value="Damaged" <?php if($row['asset_condition']=="Damaged") echo "selected"; ?>>Damaged</option><br>
        <option value="Needs Repair" <?php if($row['asset_condition']=="Needs Repair") echo "selected"; ?>>Needs Repair</option><br>
    </select><br><br>
    <input type="submit" name="submit" value="Update Asset">
</form><br>
<a href="assets.php">Back to List</a>
</body>
</html>