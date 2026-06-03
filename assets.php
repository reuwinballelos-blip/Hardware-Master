<?php
include 'db_connect.php';

if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $conn->query("DELETE FROM it_assets WHERE asset_id=$delete_id");
    header("Location: assets.php");
    exit;
}


$result = $conn->query("SELECT * FROM it_assets");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>IT Assets</title>
    <style>
        body { font-family: Arial; margin: 20px; }
        table { border-collapse: collapse; width: 100%; margin-top: 15px; }
        th, td { border: 1px solid black; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        tr:nth-child(even){ background-color: #f9f9f9; }
        a { text-decoration: none; padding: 4px 8px; border-radius: 3px; margin-right: 5px; }
        .add { background-color: #4CAF50; color: white; }
        .edit { background-color: #ffeb3b; }
        .delete { background-color: #f44336; color: white; }
    </style>
</head>
<body>

<h2>List of IT Assets</h2>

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
        while ($row = $result->fetch_assoc()) {
            echo "<tr>
                    <td>".$row['asset_id']."</td>
                    <td>".$row['asset_name']."</td>
                    <td>".$row['category']."</td>
                    <td>".$row['assigned_to']."</td>
                    <td>".$row['asset_condition']."</td>
                    <td>
                        <a class='edit' href='edit_asset.php?id=".$row['asset_id']."'>Edit</a>
                        <a class='delete' href='assets.php?delete_id=".$row['asset_id']."' onclick=\"return confirm('Are you sure?')\">Delete</a>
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