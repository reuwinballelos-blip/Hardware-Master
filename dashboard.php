<?php
session_start();
include "db.php";

// 1. Protection Check
if(!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin'){
    header("Location: loginn.php");
    exit;
}

/* SAFE QUERY FUNCTION */
function q($conn,$sql){
    $res=$conn->query($sql);
    return $res ? $res : false;
}

/* =========================
    CORE LOGIC (ADD, DELETE, REPLY)
========================= */
if(isset($_POST['add_product'])){
    $name = $conn->real_escape_string($_POST['p_name']);
    $price = (float)$_POST['p_price'];
    $stock = (int)$_POST['p_stock'];
    $type = $conn->real_escape_string($_POST['p_type']); 
    $img_name = time() . "_" . $_FILES['p_image']['name'];
    if(move_uploaded_file($_FILES['p_image']['tmp_name'], "uploads/" . $img_name)){
        $conn->query("INSERT INTO products (name, price, stock, image, type) VALUES ('$name', '$price', '$stock', '$img_name', '$type')");
        header("Location: dashboard.php?success=added&tab=inventory"); exit;
    }
}

if(isset($_GET['delete_product'])){
    $id = (int)$_GET['delete_product'];
    $conn->query("DELETE FROM products WHERE id = $id");
    header("Location: dashboard.php?success=deleted&tab=inventory"); exit;
}

if(isset($_POST['admin_reply'])){
    $sale_id = (int)$_POST['sale_id'];
    $msg = $conn->real_escape_string($_POST['admin_msg']);
    if(!empty($msg)){
        $conn->query("INSERT INTO messages (sale_id, sender, message) VALUES ($sale_id, 'admin', '$msg')");
        header("Location: dashboard.php?view_msg=$sale_id&tab=messages"); exit;
    }
}

/* =========================
    ANALYTICS DATA
========================= */
$total_sales = q($conn, "SELECT SUM(total) t FROM sales")->fetch_assoc()['t'] ?? 0;
$today_sales = q($conn, "SELECT SUM(total) t FROM sales WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['t'] ?? 0;
$low_stock_count = q($conn, "SELECT COUNT(*) c FROM products WHERE stock <= 5")->fetch_assoc()['c'] ?? 0;

$labels = []; $sold_data = [];
$r1 = q($conn, "SELECT p.name, SUM(si.quantity) total FROM sale_items si JOIN products p ON si.product_id = p.id GROUP BY si.product_id ORDER BY total DESC LIMIT 5");
if($r1){ while($x = $r1->fetch_assoc()){ $labels[] = $x['name']; $sold_data[] = $x['total']; } }

$trend_labels = []; $trend_data = [];
$r2 = q($conn, "SELECT DATE(created_at) d, SUM(total) t FROM sales GROUP BY d ORDER BY d ASC LIMIT 7");
if($r2){ while($x = $r2->fetch_assoc()){ $trend_labels[] = date("M d", strtotime($x['d'])); $trend_data[] = $x['t']; } }

/* MESSAGES LIST & NOTIFICATION LOGIC */
$msg_list = q($conn, "SELECT m.sale_id, MAX(m.created_at) as last_msg, u.username 
                      FROM messages m 
                      JOIN sales s ON m.sale_id = s.id 
                      JOIN users u ON s.user_id = u.id 
                      GROUP BY m.sale_id 
                      ORDER BY last_msg DESC");

// BAGONG DAGDAG: Bilangin kung ilang usapan ang huling nag-chat ay customer (Unread/Unanswered)
$unread_query = q($conn, "SELECT COUNT(*) as unread FROM (
                            SELECT sale_id FROM messages 
                            WHERE id IN (SELECT MAX(id) FROM messages GROUP BY sale_id) 
                            AND sender != 'admin'
                          ) as temp");
$unread_count = $unread_query->fetch_assoc()['unread'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hardware Master | Pro Admin</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        :root { 
            --primary: #0f172a; 
            --accent: #f59e0b; 
            --danger: #ef4444; 
            --success: #10b981; 
            --bg: #f8fafc; 
            --card-bg: #ffffff;
            --sidebar: #1e293b;
        }

        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background: var(--bg); 
            margin: 0; 
            color: #1e293b; 
            display: flex;
            min-height: 100vh;
        }

        /* Layout Structure */
        .sidebar {
            width: 260px;
            background: var(--sidebar);
            color: white;
            padding: 30px 20px;
            position: fixed;
            height: 100vh;
            display: flex;
            flex-direction: column;
            box-sizing: border-box;
        }

        .main-content {
            margin-left: 260px;
            flex: 1;
            padding: 40px;
        }

        header { 
            background: white; 
            padding: 15px 40px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            position: sticky; 
            top: 0; 
            z-index: 1000;
            margin-left: -40px;
            margin-top: -40px;
            margin-bottom: 30px;
            width: calc(100% + 40px);
        }

        .logo-text { font-weight: 800; font-size: 22px; color: var(--primary); letter-spacing: -1px; }
        .logo-text span { color: var(--accent); }

        .container { width: 100%; max-width: 1400px; margin: auto; }
        
        /* Navigation Controls */
        .nav-link {
            color: #94a3b8;
            text-decoration: none;
            padding: 12px 15px;
            border-radius: 8px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: space-between; /* Binago para nakasagad sa kanan ang badge */
            cursor: pointer;
            transition: all 0.3s;
        }
        .nav-link div.link-title {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .nav-link:hover, .nav-link.active {
            color: white;
            background: #334155;
        }
        .nav-link.active {
            border-left: 4px solid var(--accent);
            background: #0f172a;
        }

        /* BAGONG DAGDAG: Notification Badge Style */
        .badge {
            background: var(--danger);
            color: white;
            font-size: 11px;
            font-weight: 800;
            padding: 2px 8px;
            border-radius: 20px;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }

        /* Sections Visibility Control */
        .dashboard-section {
            display: none;
        }
        .dashboard-section.active-tab {
            display: block;
        }
        
        /* Stats Styling */
        .stat-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; width: 100%; }
        .stat-card { 
            background: var(--card-bg); 
            padding: 25px; 
            border-radius: 16px; 
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            transition: transform 0.3s ease;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card h4 { margin: 0; text-transform: uppercase; color: #64748b; font-size: 12px; font-weight: 700; letter-spacing: 1px; }
        .stat-card h2 { margin: 10px 0 0; font-size: 32px; font-weight: 800; color: var(--primary); }
        .stat-card.danger h2 { color: var(--danger); }

        /* Card Styling */
        .card { 
            background: white; 
            padding: 30px; 
            border-radius: 16px; 
            margin-bottom: 30px; 
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.05);
            width: 100%;
            box-sizing: border-box;
        }
        .card h3 { 
            margin-top: 0; 
            color: var(--primary); 
            font-size: 18px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 25px; 
        }

        /* Custom Scrollbar */
        .scroll-container { max-height: 450px; overflow-y: auto; padding-right: 8px; }
        .scroll-container::-webkit-scrollbar { width: 6px; }
        .scroll-container::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }

        /* Form Styling */
        .add-form { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; background: #f1f5f9; padding: 25px; border-radius: 12px; margin-bottom: 20px; }
        .add-form input, .add-form select { padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-family: inherit; background: white; }
        .add-form button { 
            background: var(--primary); 
            color: white; 
            font-weight: 600; 
            cursor: pointer; 
            border: none; 
            border-radius: 8px;
            transition: 0.3s;
        }
        .add-form button:hover { background: #334155; }

        /* Table Styling */
        table { width: 100%; border-collapse: separate; border-spacing: 0; }
        th, td { padding: 16px; text-align: left; border-bottom: 1px solid #f1f5f9; }
        th { background: #f8fafc; font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 700; }
        tr:hover td { background: #fdfdfd; }

        .button { 
            padding: 8px 16px; 
            border: none; 
            border-radius: 6px; 
            color: white; 
            cursor: pointer; 
            text-decoration: none; 
            font-size: 12px; 
            font-weight: 600;
            display: inline-block;
            transition: 0.2s;
        }
        .edit-btn { background: #6366f1; }
        .del-btn { background: var(--danger); }
        .button:hover { opacity: 0.8; transform: scale(1.02); }

        /* Messaging System */
        .msg-container { display: flex; height: 550px; border-radius: 16px; overflow: hidden; border: 1px solid #e2e8f0; background: white; }
        .msg-list { width: 30%; background: #f8fafc; border-right: 1px solid #e2e8f0; overflow-y: auto; }
        .msg-list a { display: block; padding: 20px; color: #475569; text-decoration: none; border-bottom: 1px solid #e2e8f0; transition: 0.2s; }
        .msg-list a:hover { background: #f1f5f9; }
        .msg-list a.active { background: white; border-left: 4px solid var(--accent); color: var(--primary); font-weight: 700; }
        
        .msg-chat { width: 70%; display: flex; flex-direction: column; background: white; }
        .chat-display { flex: 1; overflow-y: auto; padding: 30px; background: #f1f5f9; display: flex; flex-direction: column; }
        .bubble { margin-bottom: 15px; padding: 12px 18px; border-radius: 12px; max-width: 70%; font-size: 14px; box-shadow: 0 2px 4px rgba(0,0,0,0.02); }
        .bubble.admin { background: var(--primary); color: white; align-self: flex-end; border-bottom-right-radius: 2px; }
        .bubble.user { background: white; color: #334155; align-self: flex-start; border-bottom-left-radius: 2px; }
        
        .chat-form { padding: 20px; background: white; display: flex; gap: 10px; border-top: 1px solid #e2e8f0; }
        .chat-form textarea { flex: 1; height: 50px; border: 1px solid #e2e8f0; padding: 12px; border-radius: 8px; resize: none; font-family: inherit; }

        @media (max-width: 1024px) {
            .sidebar { width: 80px; padding: 20px 10px; }
            .sidebar span, .sidebar .badge { display: none; }
            .main-content { margin-left: 80px; }
            .stat-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="logo-text" style="color:white; margin-bottom: 40px; font-size: 24px;">HM<span>.</span></div>
    <div style="display: flex; flex-direction: column; gap: 10px;">
        <div onclick="showSection('main-dashboard', this)" class="nav-link active" id="btn-main-dashboard">
            <div class="link-title"><span>Dashboard</span></div>
        </div>
        <div onclick="showSection('inventory', this)" class="nav-link" id="btn-inventory">
            <div class="link-title"><span>Inventory</span></div>
        </div>
        <div onclick="showSection('activity-logs', this)" class="nav-link" id="btn-activity-logs">
            <div class="link-title"><span>Activity Logs</span></div>
        </div>
        
        <!-- BINAGO: Nilagyan ng dynamic badge dito kapag may bagong message -->
        <div onclick="showSection('messages', this)" class="nav-link" id="btn-messages">
            <div class="link-title"><span>Messages</span></div>
            <?php if($unread_count > 0): ?>
                <span class="badge"><?= $unread_count ?></span>
            <?php endif; ?>
        </div>
        
        <hr style="border: 0; border-top: 1px solid #334155; width: 100%; margin: 20px 0;">
        <a href="logout.php" style="color: #ef4444; text-decoration:none; font-weight: bold; padding: 12px 15px;">Logout</a>
    </div>
</div>

<div class="main-content">
    <header>
        <div class="logo-text">HARDWARE<span>MASTER</span></div>
        
        <!-- BINAGO: Dinagdagan din ng visual Indicator sa Top Header bar -->
        <div style="display: flex; align-items: center; gap: 15px;">
            <?php if($unread_count > 0): ?>
                <div style="background: #fee2e2; color: #ef4444; padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 700; display: flex; align-items: center; gap: 6px; cursor: pointer;" onclick="document.getElementById('btn-messages').click();">
                    🔴 <?= $unread_count ?> Unanswered Chat(s)
                </div>
            <?php endif; ?>
            <div style="font-size: 14px; font-weight: 600;">Welcome, Administrator 👋</div>
        </div>
    </header>

    <div class="container">
        
        <!-- PANGKAT 1: MAIN DASHBOARD TAB -->
        <div id="main-dashboard" class="dashboard-section active-tab">
            <div class="stat-grid">
                <div class="stat-card">
                    <h4>Today's Sales</h4>
                    <h2>₱<?= number_format($today_sales,2) ?></h2>
                </div>
                <div class="stat-card">
                    <h4>Total Revenue</h4>
                    <h2>₱<?= number_format($total_sales,2) ?></h2>
                </div>
                <div class="stat-card danger">
                    <h4>Low Stock Alert</h4>
                    <h2><?= $low_stock_count ?> <span style="font-size: 14px; color: #94a3b8;">Units</span></h2>
                </div>
            </div>

            <div class="card">
                <h3>📊 Top 5 Best Sellers</h3>
                <div style="height:350px; width:100%;"><canvas id="fmChart"></canvas></div>
            </div>

            <div class="card">
                <h3>📈 Sales Trend (7 Days)</h3>
                <div style="height:350px; width:100%;"><canvas id="trendChart"></canvas></div>
            </div>
        </div>

        <!-- PANGKAT 2: INVENTORY MANAGEMENT TAB -->
        <div id="inventory" class="dashboard-section">
            <div class="card">
                <h3>📦 Add New Product</h3>
                <form class="add-form" method="POST" enctype="multipart/form-data">
                    <input type="text" name="p_name" placeholder="Product Name" required>
                    <input type="number" step="0.01" name="p_price" placeholder="Price (₱)" required>
                    <input type="number" name="p_stock" placeholder="Initial Stock" required>
                    
                    <select name="p_type" required>
                        <option value="" disabled selected style="color:#94a3b8;">Select Product Type</option>
                        <option value="Tools">Tools</option>
                        <option value="Fasteners and Hardware">Fasteners and Hardware</option>
                        <option value="Electrical Supplies">Electrical Supplies</option>
                        <option value="Plumbing and Bathroom Fixtures">Plumbing and Bathroom Fixtures</option>
                        <option value="Paints and Chemicals">Paints and Chemicals</option>
                        <option value="Construction Materials">Construction Materials</option>
                    </select>

                    <input type="file" name="p_image" accept="image/*" required>
                    <button type="submit" name="add_product">Save to Inventory</button>
                </form>
            </div>

            <div class="card">
                <h3>📂 Warehouse Inventory</h3>
                <div class="scroll-container" style="max-height: 500px;">
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr><th>Product</th><th>Name & Type</th><th>Price</th><th>Stock Status</th><th>Actions</th></tr>
                            </thead>
                            <tbody>
                                <?php $all_p = $conn->query("SELECT * FROM products ORDER BY id DESC");
                                while($p = $all_p->fetch_assoc()): ?>
                                <tr>
                                    <td><img src="uploads/<?= $p['image'] ?>" width="50" height="50" style="border-radius:10px; object-fit:cover; border:1px solid #e2e8f0;"></td>
                                    <td>
                                        <div style="font-weight:700; color:var(--primary);"><?= htmlspecialchars($p['name']) ?></div>
                                        <div style="font-size: 11px; color: var(--accent); font-weight: 600; margin-top: 2px; text-transform: uppercase;"><?= !empty($p['type']) ? htmlspecialchars($p['type']) : 'General Hardware' ?></div>
                                        <small style="color:#94a3b8;">ID: #<?= $p['id'] ?></small>
                                    </td>
                                    <td style="font-weight: 600;">₱<?= number_format($p['price'], 2) ?></td>
                                    <td>
                                        <span style="padding:6px 12px; border-radius:20px; font-size:11px; font-weight:800; background: <?= $p['stock'] <= 5 ? '#fee2e2; color:#ef4444' : '#dcfce7; color:#10b981' ?>;">
                                            <?= $p['stock'] ?> UNITS <?= $p['stock'] <= 5 ? 'LOW' : 'OK' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="edit.php?id=<?= $p['id'] ?>" class="button edit-btn">Update</a>
                                        <a href="?delete_product=<?= $p['id'] ?>" class="button del-btn" onclick="return confirm('Remove this product?')">Delete</a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- PANGKAT 3: ACTIVITY LOGS -->
        <div id="activity-logs" class="dashboard-section">
            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap:25px;">
                <div class="card">
                    <h3>⭐ Recent Reviews</h3>
                    <div class="scroll-container">
                        <table style="width: 100%;">
                            <?php $revs = $conn->query("SELECT r.*, u.username, p.name as pname FROM reviews r JOIN users u ON r.user_id = u.id JOIN products p ON r.product_id = p.id ORDER BY r.id DESC");
                            while($rv = $revs->fetch_assoc()): ?>
                            <tr>
                                <td style="padding: 20px 0;">
                                    <div style="display:flex; justify-content:space-between;">
                                        <b style="color:var(--primary);"><?= htmlspecialchars($rv['username']) ?></b>
                                        <span style="color:var(--accent);"><?= str_repeat('★', $rv['rating']) ?></span>
                                    </div>
                                    <div style="font-size: 12px; color:#64748b; margin-bottom: 5px;">on <?= $rv['pname'] ?></div>
                                    <div style="color:#475569; font-style: italic; font-size: 13px;">"<?= htmlspecialchars($rv['comment']) ?>"</div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <h3>🛒 Order History</h3>
                    <div class="scroll-container">
                        <table>
                            <thead><tr><th>Order ID</th><th>Items Sold</th><th>Total</th></tr></thead>
                            <tbody>
                                <?php 
                                $orders = $conn->query("SELECT s.*, GROUP_CONCAT(p.name SEPARATOR ', ') as items 
                                                        FROM sales s 
                                                        LEFT JOIN sale_items si ON s.id = si.sale_id 
                                                        LEFT JOIN products p ON si.product_id = p.id 
                                                        GROUP BY s.id 
                                                        ORDER BY s.id DESC");
                                while($o = $orders->fetch_assoc()): ?>
                                <tr>
                                    <td style="font-weight: bold;">#<?= $o['id'] ?></td>
                                    <td><div style="max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-size: 12px; color: #64748b;"><?= $o['items'] ? htmlspecialchars($o['items']) : "Direct Sale" ?></div></td>
                                    <td style="color:var(--success); font-weight:800;">₱<?= number_format($o['total'], 2) ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- PANGKAT 4: SUPPORT MESSAGES TAB -->
        <div id="messages" class="dashboard-section">
            <div class="card" id="message-section">
                <h3>💬 Support Message Center</h3>
                <div class="msg-container">
                    <div class="msg-list">
                        <?php if($msg_list && $msg_list->num_rows > 0): while($m=$msg_list->fetch_assoc()): 
                            // BINAGO: Alamin kung ang huling message sa chat na ito ay galing sa Customer (para lagyan ng dot/indicator)
                            $last_chat_check = $conn->query("SELECT sender FROM messages WHERE sale_id={$m['sale_id']} ORDER BY id DESC LIMIT 1")->fetch_assoc();
                            $is_unanswered = ($last_chat_check && $last_chat_check['sender'] !== 'admin');
                        ?>
                        <a href="?view_msg=<?= $m['sale_id'] ?>&tab=messages" class="<?= (isset($_GET['view_msg']) && $_GET['view_msg'] == $m['sale_id']) ? 'active' : '' ?>">
                            <div style="display:flex; justify-content:space-between; align-items:center;">
                                <div style="font-weight: bold; color: var(--primary); text-transform: capitalize;">👤 <?= htmlspecialchars($m['username']) ?></div>
                                <?php if($is_unanswered): ?>
                                    <span style="height:8px; width:8px; background:var(--danger); border-radius:50%; display:inline-block;"></span>
                                <?php endif; ?>
                            </div>
                            <small style="font-size: 11px; color: #64748b;">Order Ref: #<?= $m['sale_id'] ?></small><br>
                            <small style="font-size: 10px; opacity: 0.6;"><?= date("M d, h:i A", strtotime($m['last_msg'])) ?></small>
                        </a>
                        <?php endwhile; else: echo "<p style='color:#64748b; padding:20px;'>No active messages.</p>"; endif; ?>
                    </div>
                    <div class="msg-chat">
                        <?php if(isset($_GET['view_msg'])): 
                            $sid = (int)$_GET['view_msg'];
                            $user_query = $conn->query("SELECT u.username FROM sales s JOIN users u ON s.user_id = u.id WHERE s.id = $sid")->fetch_assoc();
                            $active_customer = $user_query['username'] ?? 'Customer';
                            
                            $chats = $conn->query("SELECT * FROM messages WHERE sale_id=$sid ORDER BY created_at ASC");
                        ?>
                        <div style="padding: 15px 30px; background: white; border-bottom: 1px solid #e2e8f0; font-weight: 800; color: var(--primary);">
                             Chatting with: <span style="color: var(--accent); text-transform: capitalize;"><?= htmlspecialchars($active_customer) ?></span> (Order #<?= $sid ?>)
                        </div>
                        <div class="chat-display" id="cw">
                            <?php while($c=$chats->fetch_assoc()): ?>
                            <div class="bubble <?= $c['sender']=='admin'?'admin':'user' ?>">
                                <?= htmlspecialchars($c['message']) ?>
                            </div>
                            <?php endwhile; ?>
                        </div>
                        <form class="chat-form" method="POST">
                            <input type="hidden" name="sale_id" value="<?= $sid ?>">
                            <textarea name="admin_msg" placeholder="Write a professional reply to <?= htmlspecialchars($active_customer) ?>..." required></textarea>
                            <button type="submit" name="admin_reply" class="button" style="background:var(--primary); height:50px; padding: 0 25px;">Send</button>
                        </form>
                        <?php else: ?>
                        <div style="margin:auto; text-align:center; color:#cbd5e1;">
                            <div style="font-size:60px;">✉️</div>
                            <p style="font-weight: 600;">Select a user conversation to view chat</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
function showSection(sectionId, element) {
    const sections = document.querySelectorAll('.dashboard-section');
    sections.forEach(sec => sec.classList.remove('active-tab'));
    
    const navLinks = document.querySelectorAll('.nav-link');
    navLinks.forEach(link => link.classList.remove('active'));
    
    document.getElementById(sectionId).classList.add('active-tab');
    element.classList.add('active');
}

window.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const activeTab = urlParams.get('tab');
    const hasMsg = urlParams.get('view_msg');
    
    if (activeTab === 'inventory') {
        showSection('inventory', document.getElementById('btn-inventory'));
    } else if (activeTab === 'activity-logs') {
        showSection('activity-logs', document.getElementById('btn-activity-logs'));
    } else if (activeTab === 'messages' || hasMsg) {
        showSection('messages', document.getElementById('btn-messages'));
    }
});

// Chart 1: Best Sellers
new Chart(document.getElementById('fmChart'), { 
    type:'bar', 
    data:{ 
        labels:<?= json_encode($labels) ?>, 
        datasets:[{ label:'Units Sold', data:<?= json_encode($sold_data) ?>, backgroundColor:'#6366f1', borderRadius:8 }] 
    },
    options: { 
        maintainAspectRatio: false, 
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, grid: { color: '#f1f5f9' } }, x: { grid: { display: false } } }
    }
});

// Chart 2: Sales Trend
new Chart(document.getElementById('trendChart'), { 
    type:'line', 
    data:{ 
        labels:<?= json_encode($trend_labels) ?>, 
        datasets:[{ 
            label:'Revenue (₱)', 
            data:<?= json_encode($trend_data) ?>, 
            borderColor:'#f59e0b', 
            tension: 0.4, 
            fill: true, 
            backgroundColor: 'rgba(245, 158, 11, 0.05)',
            pointRadius: 5,
            pointBackgroundColor: '#f59e0b'
        }] 
    },
    options: { 
        maintainAspectRatio: false,
        scales: { y: { grid: { color: '#f1f5f9' } }, x: { grid: { display: false } } }
    }
});

const cw = document.getElementById('cw'); if(cw) cw.scrollTop = cw.scrollHeight;
</script>

</body>
</html>