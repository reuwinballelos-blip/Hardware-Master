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