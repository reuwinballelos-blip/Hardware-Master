<?php
session_start();
include "db.php";

if(!isset($_GET['sale_id'])){
    echo "No sale selected!";
    exit;
}

$sale_id = (int)$_GET['sale_id'];

// Get sale info - Gamit ang real column name (check kung 'created_at' o 'sale_date' sa DB mo)
$sale_res = $conn->query("SELECT * FROM sales WHERE id=$sale_id");
if($sale_res->num_rows == 0) {
    die("Sale record not found!");
}
$sale = $sale_res->fetch_assoc();

// Get sale items
$items = $conn->query("SELECT si.*, p.name FROM sale_items si JOIN products p ON si.product_id=p.id WHERE si.sale_id=$sale_id");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice #<?php echo $sale_id; ?> - Hardware Master</title>
    <link href="https://fonts.googleapis.com/css2?family=Courier+Prime:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Courier Prime', monospace; 
            background: #cbd5e0; 
            display: flex; 
            flex-direction: column;
            align-items: center; 
            padding: 40px 0;
            margin: 0;
        }

        /* Receipt Style */
        .receipt { 
            width: 350px; 
            background: #fff; 
            padding: 25px; 
            box-shadow: 0 0 20px rgba(0,0,0,0.15);
            position: relative;
            border: 1px solid #ddd;
        }

        /* Serrated edge effect (Visual only) */
        .receipt::before {
            content: "";
            position: absolute;
            top: -10px; left: 0; right: 0;
            height: 10px;
            background: linear-gradient(-45deg, transparent 5px, #fff 5px), 
                        linear-gradient(45deg, transparent 5px, #fff 5px);
            background-size: 10px 10px;
        }

        .header { text-align: center; border-bottom: 2px dashed #000; padding-bottom: 15px; margin-bottom: 15px; }
        .header h2 { margin: 0; font-size: 20px; text-transform: uppercase; letter-spacing: 1px; }
        .header p { margin: 3px 0; font-size: 12px; color: #555; }

        .info { font-size: 13px; margin-bottom: 15px; }
        .info span { display: block; }

        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { text-align: left; font-size: 12px; border-bottom: 1px solid #000; padding: 5px 0; }
        td { padding: 8px 0; font-size: 13px; vertical-align: top; }
        
        .item-name { font-weight: bold; }
        .price-row { text-align: right; }

        .totals { border-top: 2px dashed #000; margin-top: 15px; padding-top: 10px; }
        .total-row { display: flex; justify-content: space-between; font-weight: 900; font-size: 18px; }

        .footer { text-align: center; margin-top: 30px; font-size: 11px; border-top: 1px solid #eee; padding-top: 10px; }

        /* Buttons (Hidden when printing) */
        .actions { margin-top: 20px; display: flex; gap: 10px; width: 350px; }
        .btn {
            flex: 1; padding: 12px; border: none; border-radius: 5px;
            cursor: pointer; font-weight: bold; text-transform: uppercase;
            transition: 0.3s; font-family: sans-serif;
        }
        .btn-print { background: #1a2a6c; color: white; }
        .btn-back { background: #718096; color: white; text-decoration: none; text-align: center; font-size: 13px; }
        
        @media print {
            .actions { display: none; }
            body { background: white; padding: 0; }
            .receipt { box-shadow: none; border: none; }
        }
    </style>
</head>
<body>

    <div class="receipt">
        <div class="header">
            <h2>HARDWARE MASTER</h2>
            <p>123 Industrial Ave, Build City</p>
            <p>Tel: (046) 123-4567</p>
        </div>

        <div class="info">
            <span><b>INVOICE #:</b> <?php echo str_pad($sale_id, 6, "0", STR_PAD_LEFT); ?></span>
            <span><b>DATE:</b> <?php echo date("M d, Y h:i A", strtotime($sale['created_at'] ?? $sale['sale_date'])); ?></span>
            <span><b>CASHIER:</b> Admin System</span>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ITEM DESCRIPTION</th>
                    <th style="text-align:center;">QTY</th>
                    <th style="text-align:right;">AMOUNT</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                while($row = $items->fetch_assoc()): 
                    $subtotal = $row['price'] * $row['quantity'];
                ?>
                <tr>
                    <td>
                        <span class="item-name"><?php echo htmlspecialchars($row['name']); ?></span><br>
                        <small>@ ₱<?php echo number_format($row['price'], 2); ?></small>
                    </td>
                    <td style="text-align:center;"><?php echo $row['quantity']; ?></td>
                    <td style="text-align:right;">₱<?php echo number_format($subtotal, 2); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <div class="totals">
            <div class="total-row">
                <span>TOTAL:</span>
                <span>₱<?php echo number_format($sale['total'], 2); ?></span>
            </div>
        </div>

        <div class="footer">
            <p>*** THANK YOU FOR YOUR BUSINESS ***</p>
            <p>Please keep this receipt for warranty purposes.</p>
            <p>Software Powered by Hardware Master POS</p>
        </div>
    </div>

    <div class="actions">
        <button class="btn btn-print" onclick="window.print()">Print Receipt</button>
        <a href="dashboard.php" class="btn btn-back">Return to Dashboard</a>
    </div>

</body>
</html>