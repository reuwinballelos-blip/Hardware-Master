<?php
$conn = new mysqli("localhost", "root", "", "hardware_db");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>


<?php
session_start();
include "db.php"; // Make sure this connects properly to your database
?>

<!DOCTYPE html>
<html>
<head>
    <title>Hardware Inventory Dashboard</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
            margin: 0;
            padding: 0;
        }

        header {
            background: linear-gradient(90deg, #007bff, #00c6ff);
            color: white;
            padding: 25px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        h1 {
            margin:0;
            font-size: 28px;
            letter-spacing: 1px;
        }

        .container {
            width:90%;
            margin:auto;
            padding:20px;
        }

        /* Buttons */
        .button {
            padding:8px 15px;
            border-radius:8px;
            text-decoration:none;
            border:none;
            cursor:pointer;
            transition: 0.3s;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .add-btn { background: #28a745; color:white; }
        .add-btn:hover { background: #218838; }

        .edit-btn { background: #ffc107; color:black; }
        .edit-btn:hover { background: #e0a800; }

        .delete-btn { background: #dc3545; color:white; }
        .delete-btn:hover { background: #c82333; }

        .logout-btn { background:#6c757d; color:white; float:right; margin-bottom:15px; }
        .logout-btn:hover { background:#5a6268; }

        /* Cards */
        .card {
            background:white;
            padding:25px;
            border-radius:12px;
            box-shadow:0 4px 10px rgba(0,0,0,0.1);
            margin-bottom:30px;
        }

        .card h3 {
            margin-top:0;
            margin-bottom:15px;
            color:#007bff;
        }

        form input {
            padding:10px;
            margin:8px 0;
            border-radius:6px;
            border:1px solid #ccc;
            width: calc(33% - 12px);
        }

        form button {
            margin-top:8px;
        }

        /* Table */
        table {
            width:100%;
            border-collapse: collapse;
            background:white;
            border-radius:12px;
            overflow:hidden;
            box-shadow:0 4px 10px rgba(0,0,0,0.1);
        }

        th, td {
            padding:14px;
            text-align:center;
        }

        th {
            background:#007bff;
            color:white;
            letter-spacing:1px;
        }

        tr:hover { background:#f1f1f1; }

        /* Stock pills */
        .stock-high {
            background:#d4edda;
            color:#155724;
            padding:5px 10px;
            border-radius:15px;
            display:inline-block;
            min-width:40px;
        }

        .stock-medium {
            background:#fff3cd;
            color:#856404;
            padding:5px 10px;
            border-radius:15px;
            display:inline-block;
            min-width:40px;
        }

        .stock-low {
            background:#f8d7da;
            color:#721c24;
            padding:5px 10px;
            border-radius:15px;
            display:inline-block;
            min-width:40px;
        }

        @media(max-width:768px) {
            form input { width:100%; margin-bottom:10px; }
        }

    </style>
</head>
<body>
    <header>
        <h1>Hardware Inventory Dashboard</h1>
    </header>

    <div class="container">
        <!-- ADD PRODUCT FORM -->
        <div class="card">
            <h3>Add New Product</h3>
            <form action="add.php" method="POST">
                <input name="name" placeholder="Product Name" required>
                <input name="price" type="number" placeholder="Price" required>
                <input name="stock" type="number" placeholder="Stock" required>
                <button type="submit" class="button add-btn">Add Product</button>
            </form>
        </div>

        <!-- PRODUCTS TABLE -->
        <div class="card">
            <table>
                <tr>
                    <th>Product Name</th>
                    <th>Price (₱)</th>
                    <th>Stock</th>
                    <th>Actions</th>
                </tr>
                <?php
                $result = $conn->query("SELECT * FROM products");
                if($result){
                    while ($row = $result->fetch_assoc()) {
                        $id = (int)$row['id']; // Ensure ID is integer
                        
                        // Stock color
                        $stockClass = '';
                        if ($row['stock'] <= 5) { $stockClass = 'stock-low'; }
                        elseif ($row['stock'] <= 10) { $stockClass = 'stock-medium'; }
                        else { $stockClass = 'stock-high'; }

                        echo "<tr>
                                <td>".htmlspecialchars($row['name'])."</td>
                                <td>".htmlspecialchars($row['price'])."</td>
                                <td><span class='$stockClass'>".htmlspecialchars($row['stock'])."</span></td>
                                <td>
                                    <a href='edit.php?id=$id' class='button edit-btn'>Edit</a>
                                    <a href='deletee.php?id=$id' class='button delete-btn' onclick=\"return confirm('Are you sure you want to delete this product?');\">Delete</a>
                                </td>
                              </tr>";
                    }
                } else {
                    echo "<tr><td colspan='4'>No products found.</td></tr>";
                }
                ?>
            </table>
        </div>
    </div>
</body>
</html>



<?php
include "db.php";

$name = $_POST["name"];
$price = $_POST["price"];
$stock = $_POST["stock"];

$conn->query("INSERT INTO products (name, price, stock)
VALUES ('$name', '$price', '$stock')");

header("Location: dashboard.php");
?>



<?php
include "db.php";

$id = $_GET["id"];
$result = $conn->query("SELECT * FROM products WHERE id=$id");
$row = $result->fetch_assoc();

// Determine stock class
$stockClass = '';
if ($row['stock'] <= 5) { $stockClass = 'low'; }
elseif ($row['stock'] <= 10) { $stockClass = 'medium'; }
else { $stockClass = 'high'; }

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST["name"];
    $price = $_POST["price"];
    $stock = $_POST["stock"];

    $conn->query("UPDATE products SET name='$name', price='$price', stock='$stock' WHERE id=$id");
    header("Location: dashboard.php");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Product - Hardware Inventory</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background:#f0f2f5;
            margin:0;
            padding:0;
            display:flex;
            justify-content:center;
            align-items:center;
            height:100vh;
        }

        .edit-card {
            background:white;
            padding:40px;
            border-radius:15px;
            box-shadow:0 8px 20px rgba(0,0,0,0.25);
            width:400px;
            transition: transform 0.3s;
        }

        .edit-card:hover { transform: translateY(-5px); }

        h2 {
            text-align:center;
            margin-bottom:25px;
            color:#007bff;
            font-size:26px;
        }

        input {
            width:100%;
            padding:14px;
            margin:10px 0;
            border-radius:10px;
            border:2px solid #ccc;
            font-size:16px;
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.1);
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        /* Stock color classes */
        input.stock.low { border-color:#dc3545; }       /* red */
        input.stock.medium { border-color:#ffc107; }   /* yellow */
        input.stock.high { border-color:#28a745; }     /* green */

        input:focus {
            outline:none;
            box-shadow:0 0 8px rgba(0,123,255,0.3) inset;
        }

        button {
            width:100%;
            padding:14px;
            border:none;
            border-radius:10px;
            background: linear-gradient(90deg, #ffc107, #ffca2c);
            color:black;
            font-weight:bold;
            font-size:16px;
            cursor:pointer;
            box-shadow:0 4px 10px rgba(0,0,0,0.2);
            transition:0.3s;
            margin-top:10px;
        }

        button:hover { 
            background: linear-gradient(90deg, #e0a800, #d39e00);
            transform: scale(1.02);
        }

        a.back {
            display:block;
            text-align:center;
            margin-top:20px;
            text-decoration:none;
            color:#007bff;
            font-weight:bold;
            font-size:15px;
            transition:0.3s;
        }

        a.back:hover { 
            text-decoration:underline;
            color:#0056b3;
        }

        label { font-weight:bold; }
    </style>
</head>
<body>
    <div class="edit-card">
        <h2>Edit Product</h2>

        <form method="POST">
            <label>Product Name</label>
            <input name="name" value="<?php echo $row['name']; ?>" required>

            <label>Price</label>
            <input name="price" type="number" value="<?php echo $row['price']; ?>" required>

            <label>Stock</label>
            <input name="stock" type="number" value="<?php echo $row['stock']; ?>" 
                   class="stock <?php echo $stockClass; ?>" required>

            <button type="submit">Update Product</button>
        </form>

        <a href="dashboard.php" class="back">← Back to Dashboard</a>
    </div>
</body>
</html>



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



<?php
session_start();
include "db.php";
// Check if user logged in

// Fetch products
$products = $conn->query("SELECT * FROM products");

// Handle sale submission
if(isset($_POST['checkout'])){
    $total = 0;
    $items = $_POST['quantity'];
    $product_ids = $_POST['product_id'];

    // Calculate total
    foreach($items as $index => $qty){
        $product_id = $product_ids[$index];
        $row = $conn->query("SELECT * FROM products WHERE id=$product_id")->fetch_assoc();
        $total += $row['price'] * $qty;
    }

    // Insert sale
    $conn->query("INSERT INTO sales (total) VALUES ($total)");
    $sale_id = $conn->insert_id;

    // Insert sale items and update stock
    foreach($items as $index => $qty){
        if($qty <= 0) continue;
        $product_id = $product_ids[$index];
        $row = $conn->query("SELECT * FROM products WHERE id=$product_id")->fetch_assoc();
        $price = $row['price'];
        $conn->query("INSERT INTO sale_items (sale_id, product_id, quantity, price) VALUES ($sale_id, $product_id, $qty, $price)");
        $new_stock = $row['stock'] - $qty;
        $conn->query("UPDATE products SET stock=$new_stock WHERE id=$product_id");
    }

    // Redirect to receipt page
    header("Location: reciept.php?sale_id=$sale_id");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Point of Sale - Hardware Inventory</title>
    <style>
        body{ font-family:'Segoe UI', sans-serif; background:#f0f2f5; padding:30px; }
        h2{ text-align:center; color:#007bff; }
        table{ width:100%; border-collapse:collapse; margin-top:20px; background:white; border-radius:10px; overflow:hidden; box-shadow:0 5px 15px rgba(0,0,0,0.2);}
        th, td{ padding:15px; text-align:center; border-bottom:1px solid #ddd; }
        th{ background:#007bff; color:white; }
        input{ width:60px; padding:5px; border-radius:5px; border:1px solid #ccc; text-align:center; }
        button{
            padding:10px 20px; border:none; border-radius:10px;
            background:linear-gradient(90deg,#28a745,#218838); color:white; cursor:pointer;
            font-weight:bold; transition:0.3s; margin-top:15px;
        }
        button:hover{ transform:scale(1.05); }
        a.back{ display:block; margin-top:20px; text-align:center; text-decoration:none; color:#007bff; font-weight:bold; }
        a.back:hover{ text-decoration:underline; }
        .total-preview{ text-align:right; font-size:18px; font-weight:bold; margin-top:10px; }
    </style>
</head>
<body>
    <h2>Point of Sale</h2>
    <form method="POST" id="posForm">
        <table>
            <tr>
                <th>Product</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Quantity</th>
            </tr>
            <?php while($row = $products->fetch_assoc()): ?>
            <tr>
                <td><?php echo $row['name']; ?></td>
                <td>₱<?php echo number_format($row['price'],2); ?></td>
                <td><?php echo $row['stock']; ?></td>
                <td>
                    <input type="number" name="quantity[]" min="0" max="<?php echo $row['stock']; ?>" value="0" class="qty" data-price="<?php echo $row['price']; ?>">
                    <input type="hidden" name="product_id[]" value="<?php echo $row['id']; ?>">
                </td>
            </tr>
            <?php endwhile; ?>
        </table>

        <div class="total-preview" id="totalPreview">Total: ₱0.00</div>
        <div style="text-align:center;">
            <button type="submit" name="checkout">Checkout</button>
        </div>
    </form>
    <a href="dashboard.php" class="back">← Back to Dashboard</a>

    <script>
        // Instant total preview
        const qtyInputs = document.querySelectorAll('.qty');
        const totalPreview = document.getElementById('totalPreview');

        function updateTotal(){
            let total = 0;
            qtyInputs.forEach(input => {
                const price = parseFloat(input.dataset.price);
                const qty = parseInt(input.value) || 0;
                total += price * qty;
            });
            totalPreview.innerText = 'Total: ₱' + total.toFixed(2);
        }

        qtyInputs.forEach(input => {
            input.addEventListener('input', updateTotal);
        });
    </script>
</body>
</html>



<?php
session_start();
include "db.php";



if(!isset($_GET['sale_id'])){
    echo "No sale selected!";
    exit;
}

$sale_id = $_GET['sale_id'];

// Get sale info
$sale = $conn->query("SELECT * FROM sales WHERE id=$sale_id")->fetch_assoc();

// Get sale items
$items = $conn->query("SELECT si.*, p.name FROM sale_items si JOIN products p ON si.product_id=p.id WHERE si.sale_id=$sale_id");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Receipt - Sale #<?php echo $sale_id; ?></title>
    <style>
        body{ font-family:'Segoe UI', sans-serif; background:#f0f2f5; padding:30px; }
        .receipt{ max-width:400px; margin:auto; background:white; padding:20px; border-radius:10px; box-shadow:0 5px 15px rgba(0,0,0,0.2);}
        h2, h3{ text-align:center; color:#007bff; }
        table{ width:100%; border-collapse:collapse; margin-top:20px; }
        th, td{ padding:10px; text-align:left; border-bottom:1px solid #ddd; }
        th{ background:#007bff; color:white; }
        .total{ text-align:right; font-weight:bold; }
        button{
            padding:10px 20px; border:none; border-radius:10px;
            background:#007bff; color:white; cursor:pointer;
            font-weight:bold; transition:0.3s; margin-top:15px; display:block; width:100%;
        }
        button:hover{ transform:scale(1.05); }
    </style>
</head>
<body>
    <div class="receipt">
        <h2>Hardware Store</h2>
        <h3>Receipt #<?php echo $sale_id; ?></h3>
        <p>Date: <?php echo $sale['sale_date']; ?></p>

        <table>
            <tr>
                <th>Product</th>
                <th>Qty</th>
                <th>Price</th>
            </tr>
            <?php while($row = $items->fetch_assoc()): ?>
            <tr>
                <td><?php echo $row['name']; ?></td>
                <td><?php echo $row['quantity']; ?></td>
                <td>₱<?php echo number_format($row['price'] * $row['quantity'],2); ?></td>
            </tr>
            <?php endwhile; ?>
            <tr>
                <td colspan="2" class="total">TOTAL</td>
                <td>₱<?php echo number_format($sale['total'],2); ?></td>
            </tr>
        </table>

        <button onclick="window.print()">Print Receipt</button>
        <button onclick="window.location='post.php'">Back to POS</button>
    </div>
</body>
</html>