<?php
include 'db_connect.php';

// Delete functionality
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $conn->query("DELETE FROM it_assets WHERE id=$delete_id");
    header("Location: index1.php");
    exit;
}

// Fetch all assets
$result = $conn->query("SELECT * FROM it_assets");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>IT Assets</title>
    <style>
        body { font-family: Arial; margin: 20px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #333; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        tr:nth-child(even){ background-color: #f9f9f9; }
        a { text-decoration: none; margin: 0 5px; }
        .btn { padding: 4px 8px; border: 1px solid #333; border-radius: 3px; }
        .edit { background-color: #ffeb3b; }
        .delete { background-color: #f44336; color: white; }
        .add { background-color: #4CAF50; color: white; padding: 6px 10px; margin-bottom: 10px; display: inline-block; }
    </style>
</head>
<body>

<h2>IT Assets</h2>
<a href="add_asset.php" class="add">Add New Asset</a>

<table>
    <tr>
        <th>ID</th>
        <th>Asset Name</th>
        <th>Category</th>
        <th>Assigned To</th>
        <th>Condition</th>
        <th>Actions</th>
    </tr>

    <?php
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            echo "<tr>
                    <td>".$row['id']."</td>
                    <td>".$row['asset_name']."</td>
                    <td>".$row['category']."</td>
                    <td>".$row['assigned_to']."</td>
                    <td>".$row['asset_condition']."</td>
                    <td>
                        <a class='btn edit' href='edit_asset.php?id=".$row['id']."'>Edit</a>
                        <a class='btn delete' href='index.php?delete_id=".$row['id']."' onclick=\"return confirm('Are you sure?')\">Delete</a>
                    </td>
                  </tr>";
        }
    } else {
        echo "<tr><td colspan='6'>No records found</td></tr>";
    }
    ?>
</table>

</body>
</html>

<?php
$conn->close();
?>