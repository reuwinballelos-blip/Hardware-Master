<?php
session_start();

// Security check
if(!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'user' || !isset($_SESSION['user_id'])){
    header("Location: loginn.php");
    exit;
}

include "db.php";
if(!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
$u_id = $_SESSION['user_id']; 

/* --- 1. REMOVE FROM CART LOGIC --- */
if(isset($_POST['remove_from_cart'])){
    $id = (int)$_POST['product_id'];
    if(isset($_SESSION['cart'][$id])) unset($_SESSION['cart'][$id]);
    header("Location: user_dashboard.php"); exit;
}

/* --- 2. ADD TO CART LOGIC --- */
if(isset($_POST['add_to_cart'])){
    $id = (int)$_POST['product_id'];
    $check_stock = $conn->query("SELECT stock FROM products WHERE id=$id")->fetch_assoc();
    if($check_stock && $check_stock['stock'] > ($_SESSION['cart'][$id] ?? 0)){
        $_SESSION['cart'][$id] = ($_SESSION['cart'][$id] ?? 0) + 1;
    }
    header("Location: user_dashboard.php"); exit;
}

/* --- 3. QUICK BUY NOW LOGIC --- */
if(isset($_POST['quick_order'])){
    $pid = (int)$_POST['product_id'];
    $product = $conn->query("SELECT price, stock FROM products WHERE id=$pid")->fetch_assoc();
    
    if($product && $product['stock'] > 0){
        $price = $product['price'];
        $conn->query("INSERT INTO sales (user_id, total) VALUES ('$u_id', '$price')");
        $sale_id = $conn->insert_id;
        $conn->query("INSERT INTO sale_items (sale_id, product_id, quantity, price) VALUES ($sale_id, $pid, 1, $price)");
        $conn->query("UPDATE products SET stock = stock - 1 WHERE id = $pid");
        header("Location: user_reciept.php?sale_id=$sale_id"); 
        exit;
    }
}

/* --- 4. CART CHECKOUT LOGIC --- */
if(isset($_POST['place_order']) && !empty($_SESSION['cart'])){
    $total = 0;
    foreach($_SESSION['cart'] as $pid => $qty){
        $p = $conn->query("SELECT price FROM products WHERE id=$pid")->fetch_assoc();
        $total += $p['price'] * $qty;
    }
    $conn->query("INSERT INTO sales (user_id, total) VALUES ('$u_id', '$total')");
    $sale_id = $conn->insert_id;
    foreach($_SESSION['cart'] as $pid => $qty){
        $price_res = $conn->query("SELECT price FROM products WHERE id=$pid")->fetch_assoc();
        $price = $price_res['price'];
        $conn->query("INSERT INTO sale_items (sale_id, product_id, quantity, price) VALUES ($sale_id, $pid, $qty, $price)");
        $conn->query("UPDATE products SET stock = stock - $qty WHERE id = $pid");
    }
    $_SESSION['cart'] = [];
    header("Location: user_reciept.php?sale_id=$sale_id"); exit;
}

// Category Filter & Search Logic
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';

$search_query = $conn->real_escape_string($search);
$category_query = $conn->real_escape_string($category);

$sql = "SELECT * FROM products WHERE name LIKE '%$search_query%' AND stock > 0";
if(!empty($category)) {
    $sql .= " AND type = '$category_query'";
}
$sql .= " ORDER BY id DESC";

$products = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hardware Master | Shop</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        :root { 
            --primary: #0f172a; 
            --accent: #f59e0b; 
            --danger: #ef4444; 
            --success: #10b981; 
            --bg: #f8fafc; 
            --card: #ffffff;
        }
        
        body { 
            margin: 0; 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background: var(--bg); 
            color: #1e293b; 
            line-height: 1.6;
        }

        /* Modern Navbar */
        header { 
            background: var(--primary); 
            padding: 15px 5%; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            position: sticky; 
            top: 0; 
            z-index: 1000; 
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        header h1 { 
            color: white; 
            margin: 0; 
            font-size: 22px; 
            font-weight: 800; 
            letter-spacing: -1px;
        }
        header h1 span { color: var(--accent); }
        
        .search-bar {
            display: flex;
            background: rgba(255,255,255,0.1);
            padding: 5px;
            border-radius: 12px;
            width: 40%;
            transition: 0.3s;
        }
        .search-bar:focus-within { background: rgba(255,255,255,0.2); }
        .search-bar input {
            background: none; border: none; padding: 10px 15px; color: white; width: 100%; outline: none; font-family: inherit;
        }
        .search-bar button {
            background: var(--accent); color: var(--primary); border: none; padding: 0 20px; border-radius: 8px; font-weight: 700; cursor: pointer;
        }

        .main-content { 
            display: grid; 
            grid-template-columns: 1fr 350px; 
            gap: 40px; 
            padding: 40px 5%; 
            max-width: 1600px; 
            margin: auto; 
        }

        /* Category Filter Style */
        .category-container {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            overflow-x: auto;
            padding-bottom: 10px;
        }
        .category-btn {
            background: white;
            color: var(--primary);
            border: 1px solid #e2e8f0;
            padding: 10px 20px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 13px;
            text-decoration: none;
            white-space: nowrap;
            transition: 0.3s;
        }
        .category-btn:hover, .category-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        /* Product Cards */
        .product-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); 
            gap: 25px; 
        }
        .card { 
            background: var(--card); 
            border-radius: 20px; 
            overflow: hidden; 
            border: 1px solid #e2e8f0; 
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
        }
        .card:hover { transform: translateY(-8px); box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); }
        
        .card img { width: 100%; height: 200px; object-fit: cover; }
        
        .card-body { padding: 20px; }
        .product-name { font-size: 18px; font-weight: 700; margin: 0 0 4px 0; color: var(--primary); }
        
        .star-rating { color: #fbbf24; font-size: 14px; margin-bottom: 12px; display: flex; align-items: center; gap: 5px; }
        .review-count { color: #94a3b8; font-size: 12px; font-weight: 400; }
        
        .price-tag { font-size: 22px; font-weight: 800; color: var(--primary); margin-bottom: 15px; }
        
        .btn-group { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .btn-add { 
            background: #f1f5f9; color: var(--primary); border: none; padding: 12px; 
            border-radius: 10px; cursor: pointer; font-weight: 700; transition: 0.3s;
        }
        .btn-add:hover { background: #e2e8f0; }
        .btn-quick { 
            background: var(--primary); color: white; border: none; padding: 12px; 
            border-radius: 10px; cursor: pointer; font-weight: 700; transition: 0.3s;
        }
        .btn-quick:hover { background: #334155; }

        /* Custom Scrollbar for Reviews */
        .rev-list { 
            margin-top: 15px; background: #f8fafc; padding: 10px; border-radius: 12px; 
            max-height: 100px; overflow-y: auto; font-size: 12px; border: 1px inset #f1f5f9;
        }
        .rev-item { padding: 5px 0; border-bottom: 1px solid #e2e8f0; color: #64748b; }
        .rev-item:last-child { border: none; }

        /* Sidebar Cart */
        .cart-panel { 
            background: white; padding: 25px; border-radius: 24px; 
            position: sticky; top: 100px; height: fit-content;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.05);
            border: 1px solid #e2e8f0;
        }
        .cart-title { font-weight: 800; font-size: 20px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        
        .cart-item { display: flex; justify-content: space-between; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid #f1f5f9; }
        .cart-item-info b { font-size: 14px; display: block; }
        .cart-item-info small { color: #64748b; }

        /* History Section */
        .history-section { margin-top: 40px; }
        .history-drawer { 
            background: white; border-radius: 18px; overflow: hidden; border: 1px solid #e2e8f0; 
        }
        .history-drawer summary { 
            padding: 20px 30px; cursor: pointer; font-weight: 800; list-style: none;
            display: flex; justify-content: space-between; align-items: center; background: #fff;
        }
        .history-drawer summary::-webkit-details-marker { display: none; }

        /* Responsive Table */
        .order-table { width: 100%; border-collapse: collapse; }
        .order-table th { text-align: left; padding: 15px; color: #94a3b8; font-size: 12px; text-transform: uppercase; border-bottom: 1px solid #f1f5f9; }
        .order-table td { padding: 15px; border-bottom: 1px solid #f1f5f9; font-size: 14px; }

        @media (max-width: 900px) {
            .main-content { grid-template-columns: 1fr; }
            .search-bar { width: 60%; }
        }
    </style>
</head>
<body>

<header>
    <h1>HARDWARE<span>MASTER</span></h1>
    <form method="GET" class="search-bar">
        <input type="text" name="search" placeholder="Search tools, parts, etc..." value="<?= htmlspecialchars($search) ?>">
        <?php if(!empty($category)): ?>
            <input type="hidden" name="category" value="<?= htmlspecialchars($category) ?>">
        <?php endif; ?>
        <button type="submit">SEARCH</button>
    </form>
    <a href="logout.php" style="color: white; text-decoration:none; font-weight:700; font-size:14px; opacity:0.8;">LOGOUT</a>
</header>

<div class="main-content">
    <div class="left-side">
        
        <div class="category-container">
            <a href="user_dashboard.php?search=<?= urlencode($search) ?>" class="category-btn <?= empty($category) ? 'active' : '' ?>">All Products</a>
            <a href="user_dashboard.php?category=Tools&search=<?= urlencode($search) ?>" class="category-btn <?= $category === 'Tools' ? 'active' : '' ?>">Tools</a>
            <a href="user_dashboard.php?category=Fasteners and Hardware&search=<?= urlencode($search) ?>" class="category-btn <?= $category === 'Fasteners and Hardware' ? 'active' : '' ?>">Fasteners and Hardware</a>
            <a href="user_dashboard.php?category=Electrical Supplies&search=<?= urlencode($search) ?>" class="category-btn <?= $category === 'Electrical Supplies' ? 'active' : '' ?>">Electrical Supplies</a>
            <a href="user_dashboard.php?category=Plumbing and Bathroom Fixtures&search=<?= urlencode($search) ?>" class="category-btn <?= $category === 'Plumbing and Bathroom Fixtures' ? 'active' : '' ?>">Plumbing & Fixtures</a>
            <a href="user_dashboard.php?category=Paints and Chemicals&search=<?= urlencode($search) ?>" class="category-btn <?= $category === 'Paints and Chemicals' ? 'active' : '' ?>">Paints & Chemicals</a>
            <a href="user_dashboard.php?category=Construction Materials&search=<?= urlencode($search) ?>" class="category-btn <?= $category === 'Construction Materials' ? 'active' : '' ?>">Construction Materials</a>
        </div>

        <div class="product-grid">
            <?php if($products->num_rows > 0): ?>
                <?php while($row = $products->fetch_assoc()): 
                    $pid = $row['id'];
                    $rating_info = $conn->query("SELECT AVG(rating) as avg_r, COUNT(*) as cnt FROM reviews WHERE product_id = $pid")->fetch_assoc();
                    $avg = round($rating_info['avg_r'] ?? 0);
                ?>
                    <div class="card">
                        <img src="uploads/<?= $row['image'] ?: 'default.png' ?>" alt="product">
                        <div class="card-body">
                            <div class="product-name"><?= htmlspecialchars($row['name']) ?></div>
                            
                            <div style="font-size: 11px; color: var(--accent); font-weight: 800; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px;">
                                <?= !empty($row['type']) ? htmlspecialchars($row['type']) : 'General Hardware' ?>
                            </div>
                            
                            <div class="star-rating">
                                <span><?= str_repeat('★', $avg) ?><?= str_repeat('☆', 5 - $avg) ?></span>
                                <span class="review-count">(<?= $rating_info['cnt'] ?>)</span>
                            </div>
                            
                            <div class="price-tag">₱<?= number_format($row['price'], 2) ?></div>
                            <div style="font-size:12px; color:#94a3b8; margin-bottom:15px;">Stock: <b><?= $row['stock'] ?></b> units available</div>
                            
                            <form method="POST">
                                <input type="hidden" name="product_id" value="<?= $pid ?>">
                                <div class="btn-group">
                                    <button type="submit" name="add_to_cart" class="btn-add">Cart</button>
                                    <button type="submit" name="quick_order" class="btn-quick">Buy Now</button>
                                </div>
                            </form>

                            <div class="rev-list">
                                <?php 
                                $revs = $conn->query("SELECT r.*, u.username FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.product_id = $pid ORDER BY r.id DESC LIMIT 2");
                                if($revs->num_rows > 0):
                                    while($rv = $revs->fetch_assoc()): ?>
                                        <div class="rev-item">
                                            <b><?= htmlspecialchars($rv['username']) ?>:</b> "<?= htmlspecialchars($rv['comment']) ?>"
                                        </div>
                                <?php endwhile; else: ?>
                                    <p style="color:#cbd5e1; font-style:italic; margin:0; text-align:center;">No feedback</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 40px; background: white; border-radius: 20px; border: 1px solid #e2e8f0;">
                    <p style="color: #94a3b8; margin: 0;">No products found in this category.</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="history-section">
            <details class="history-drawer">
                <summary>
                    <span>📋 Order History</span>
                    <span style="font-size:12px; color:var(--accent);">Click to expand ▼</span>
                </summary>
                <div style="padding:0 30px 30px 30px;">
                    <table class="order-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Date</th>
                                <th>Total</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $my_orders = $conn->query("SELECT * FROM sales WHERE user_id = '$u_id' ORDER BY id DESC");
                            while($mo = $my_orders->fetch_assoc()): ?>
                                <tr>
                                    <td style="font-weight:700;">#<?= $mo['id'] ?></td>
                                    <td style="color:#64748b;"><?= date("M d, Y", strtotime($mo['created_at'])) ?></td>
                                    <td style="font-weight:700; color:var(--success);">₱<?= number_format($mo['total'], 2) ?></td>
                                    <td>
                                        <a href="user_reciept.php?sale_id=<?= $mo['id'] ?>" style="color:var(--primary); font-weight:800; text-decoration:none; font-size:12px;">RECEIPT</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </details>
        </div>
    </div>

    <div class="cart-panel">
        <div class="cart-title">🛒 My Cart</div>
        <?php if(empty($_SESSION['cart'])): ?>
            <div style="text-align:center; padding:30px 0;">
                <p style="color:#94a3b8; font-size:14px;">Your cart is empty.</p>
                <img src="https://cdn-icons-png.flaticon.com/512/11329/11329060.png" width="80" style="opacity:0.2;">
            </div>
        <?php else: 
            $g_total = 0;
            foreach($_SESSION['cart'] as $id => $qty):
                $p_res = $conn->query("SELECT * FROM products WHERE id=$id")->fetch_assoc();
                $sub = $p_res['price'] * $qty; $g_total += $sub; ?>
                <div class="cart-item">
                    <div class="cart-item-info">
                        <b><?= htmlspecialchars($p_res['name']) ?></b>
                        <small>Qty: <?= $qty ?> • ₱<?= number_format($sub, 2) ?></small>
                    </div>
                    <form method="POST">
                        <input type="hidden" name="product_id" value="<?= $id ?>">
                        <button name="remove_from_cart" style="background:none; border:none; color:var(--danger); cursor:pointer; font-size:18px;">&times;</button>
                    </form>
                </div>
            <?php endforeach; ?>
            
            <div style="margin-top:20px; padding-top:20px; border-top: 2px dashed #e2e8f0;">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <span style="color:#64748b; font-weight:600;">Total Amount</span>
                    <b style="font-size:24px; color:var(--primary);">₱<?= number_format($g_total, 2) ?></b>
                </div>
                <form method="POST">
                    <button name="place_order" style="width:100%; background:var(--accent); color:var(--primary); border:none; padding:18px; margin-top:20px; font-weight:800; border-radius:15px; cursor:pointer; font-size:16px; box-shadow: 0 10px 15px -3px rgba(245, 158, 11, 0.3);">
                        CHECKOUT ORDER
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>