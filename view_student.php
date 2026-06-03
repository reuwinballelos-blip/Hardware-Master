<?php
require('connection.php');

if (isset($_GET['delete'])) { 
    $id = $_GET['delete'];
    mysqli_query($conn, "DELETE FROM students WHERE id=$id");
    header("Location: view_student.php");
    exit;
}


 $search = "";
 $whereClause = "";

if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
 $search = trim($_GET['search']);
 $whereClause = "WHERE name LIKE '%$search%' OR email LIKE '%$search%' OR course LIKE '%$search%' OR gender LIKE '%
 $search%'";

}
 
  $limit = 5; // records per page
  $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $start_from = ($page - 1) * $limit;

     $total_query = mysqli_query($conn, "SELECT COUNT(id) AS total FROM students $whereClause");
     $total_row = mysqli_fetch_assoc($total_query);
     $total_records = $total_row['total'];
     $total_pages = ceil($total_records / $limit);

$sql = "SELECT * FROM students $whereClause ORDER BY id DESC LIMIT $start_from, $limit";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Records</title>
    <style>
	    body {
           font-family: Arial, sans-serif;
        }
        table {
           border-collapse: collapse;
           width: 90%;
           margin: 20px auto;
        }
        th, td {
            border: 1px solid #999;
            padding: 8px 12px;
            text-align: left;
        }
        th {
            background: #f4f4f4;
        }
        h2 {
            text-align: center;
        }
        .actions {
            width: 90%;
            margin: 10px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn {
            text-decoration: none;
            padding: 6px 10px;
            border-radius: 4px;
            color: white;
            font-size: 14px;
        }
        .btn-update {
            background-color: #4CAF50;
        }
        .btn-delete {
            background-color: #f44336;
        }
        .btn-print {
            background-color: #2196F3;
        }
        .search-box {
            display: flex;
            gap: 5px;
        }
         .search-box input[type=text] {
            padding: 6px;
            width: 200px;
        }
        .search-box button {
            padding: 6px 10px;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 4px;
        }
        .pagination {
            text-align: center;
            margin: 20px;
        }
       .pagination a {
            color: #333;
            padding: 6px 12px;
            text-decoration: none;
            border: 1px solid #ddd;
            margin: 0 3px;
        }
        .pagination a.active {
            background-color: #4CAF50;
            color: white;
        }
        .pagination a:hover {
            background-color: #ddd;
        }

         /* ---------- PRINT ---------- */
        @media print {
           .actions, .pagination {
            display: none;
        }
           th:nth-child(7), td:nth-child(7) {
        display: none; /* Hide "Action" column when printing */
    }
 }
    </style>
</head>
<body>
    <h2>Student Records</h2>
	
	<div class="actions">
        <a href="studentinfo.php" class="btn btn-update">+ Add New Student</a>

        <form class="search-box" method="GET" action="">
          <input type="text" name="search" placeholder="Search student..." value="<?php echo htmlspecialchars($search
          ); ?>">
          <button type="submit">Search</button>
          <?php if(!empty($search)) { ?>
                <a href="view_student.php" style="padding:6px
                10px;background:#f44336;color:white;border-radius:4px;text-decoration:none;">Clear</a>
           <?php } ?>
        </form>

 <button onclick="window.print()" class="btn btn-print"> Print Record</button>
 </div>

    <table>
        <tr>
            <th>ID</th>
            <th>Name</th>	  		  
            <th>Email</th>
            <th>Gender</th>
            <th>Course</th>	
            <th>Hobbies</th>	  
            <th>Action</th>	  	
        </tr>

        <?php
        if (mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
                echo "<tr>";
                echo "<td>".$row['id']."</td>";
                echo "<td>".$row['name']."</td>";
                echo "<td>".$row['email']."</td>";
                echo "<td>".$row['gender']."</td>";
                echo "<td>".$row['course']."</td>";
                echo "<td>".$row['hobbies']."</td>";
                echo "<td>
                    <a class='btn btn-update' href='update.php?id=".$row['id']."'>Update</a>
                    <a class='btn btn-delete' href='view_student.php?delete=".$row['id']."' 
                    onclick=\"return confirm('Are you sure you want to delete this record?');\">Delete</a>
                </td>";
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='7' style='text-align:center;'>No Records Found</td></tr>";
        }
        ?>
    </table>
	
	<div class="pagination">
         <?php
        if ($total_pages > 1) {
           for ($i = 1; $i <= $total_pages; $i++) {
                $link = "?page=$i";
                if (!empty($search)) {
                    $link .= "&search=" . urlencode($search);
                }
                if ($i == $page) {
                     echo "<a class='active' href='$link'>$i</a>";
                } else {
                    echo "<a href='$link'>$i</a>";
                }
            }
        }
        ?>
    </div>
 </body>
</html>
