<?php
session_start();
include "db.php";

if(!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'user'){
    header("Location: loginn.php"); exit;
}

$sid = (int)$_GET['sale_id'];
$u_id = $_SESSION['user_id'];

// --- HANDLERS ---
if(isset($_POST['user_reply'])){
    $msg = $conn->real_escape_string($_POST['message']);
    if(!empty($msg)) $conn->query("INSERT INTO messages (sale_id, sender, message) VALUES ($sid, 'user', '$msg')");
    header("Location: user_reciept.php?sale_id=$sid#chat"); exit;
}

if(isset($_POST['submit_review'])){
    $pid = (int)$_POST['product_id'];
    $rating = (int)$_POST['rating'];
    $comment = $conn->real_escape_string($_POST['comment']);
    $conn->query("INSERT INTO reviews (product_id, user_id, rating, comment) VALUES ($pid, $u_id, $rating, '$comment')");
    header("Location: user_reciept.php?sale_id=$sid"); exit;
}

// --- FETCH DATA ---
$order = $conn->query("SELECT * FROM sales WHERE id = $sid")->fetch_assoc();
$items_res = $conn->query("SELECT si.*, p.name FROM sale_items si JOIN products p ON si.product_id = p.id WHERE si.sale_id = $sid");
$items_list = [];
while($r = $items_res->fetch_assoc()){ $items_list[] = $r; }
$chats = $conn->query("SELECT * FROM messages WHERE sale_id = $sid ORDER BY created_at ASC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Order #<?= $sid ?> Details</title>
    <style>
        :root { --primary: #1a2a6c; --accent: #f39c12; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; margin: 0; padding: 20px; }
        .wrapper { max-width: 1000px; margin: auto; display: flex; gap: 20px; }
        .col-left { flex: 1.4; }
        .col-right { flex: 1; }
        .card { background: white; padding: 25px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        
        h3 { margin-top: 0; color: var(--primary); border-bottom: 2px solid #eee; padding-bottom: 10px; text-transform: uppercase; font-size: 16px; }

        /* RECEIPT TABLE */
        .receipt-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .receipt-table td { padding: 12px 5px; border-bottom: 1px solid #eee; font-size: 14px; }
        .total-box { margin-top: 20px; text-align: right; border-top: 2px solid var(--primary); padding-top: 10px; }

        /* PRINT BUTTON */
        .print-btn { 
            background: #444; color: white; border: none; padding: 12px; 
            cursor: pointer; width: 100%; border-radius: 5px; font-weight: bold; 
            margin-bottom: 15px; text-transform: uppercase; font-size: 12px;
        }
        .print-btn:hover { background: #000; }

        /* STARS */
        .star-rating { direction: rtl; display: inline-block; }
        .star-rating input { display: none; }
        .star-rating label { color: #ccc; font-size: 32px; cursor: pointer; transition: 0.2s; }
        .star-rating label:hover, .star-rating label:hover ~ label, .star-rating input:checked ~ label { color: var(--accent); }

        .rev-item { background: #fdfdfd; border: 1px solid #eee; padding: 15px; border-radius: 6px; margin-bottom: 10px; }
        textarea { width: 100%; border: 1px solid #ddd; padding: 10px; border-radius: 4px; box-sizing: border-box; font-family: inherit; margin-top: 5px; }
        
        .btn-action { background: var(--primary); color: white; border: none; padding: 10px; cursor: pointer; width: 100%; border-radius: 4px; font-weight: bold; margin-top: 5px; }
        .btn-send { background: #27ae60; }

        /* CHAT */
        .chat-box { background: #f9f9f9; height: 350px; overflow-y: auto; padding: 15px; border: 1px solid #eee; border-radius: 4px; display: flex; flex-direction: column; }
        .bubble { padding: 10px 14px; border-radius: 15px; margin: 5px 0; max-width: 80%; font-size: 13px; line-height: 1.4; }
        .user { background: var(--primary); color: white; align-self: flex-end; border-bottom-right-radius: 2px; }
        .admin { background: #e4e6eb; color: #333; align-self: flex-start; border-bottom-left-radius: 2px; }

        /* PRINT LOGIC */
        @media print {
            body { background: white; padding: 0; }
            .col-right, .print-btn, .review-card, .nav-links { display: none !important; }
            .wrapper { display: block; }
            .col-left { width: 100%; }
            .card { box-shadow: none; border: 1px solid #eee; }
        }
    </style>
</head>
<body>

<div class="wrapper">
    <div class="col-left">
        <div class="card">
            <h3>🧾 Order Receipt #<?= $sid ?></h3>
            <button class="print-btn" onclick="window.print()">🖨 Click to Print Receipt</button>
            
            <table class="receipt-table">
                <?php $total = 0; foreach($items_list as $i): $sub = $i['price']*$i['quantity']; $total+=$sub; ?>
                <tr>
                    <td>
                        <strong><?= htmlspecialchars($i['name']) ?></strong><br>
                        <small>₱<?= number_format($i['price'],2) ?> x <?= $i['quantity'] ?></small>
                    </td>
                    <td style="text-align:right;">₱<?= number_format($sub,2) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
            
            <div class="total-box">
                <span style="color:#777; font-size: 14px;">GRAND TOTAL</span><br>
                <strong style="font-size: 24px; color: var(--primary);">₱<?= number_format($total,2) ?></strong>
            </div>
        </div>

        <div class="card review-card">
            <h3>⭐ Product Feedback</h3>
            <?php foreach($items_list as $i): 
                $pid = $i['product_id'];
                $check = $conn->query("SELECT id FROM reviews WHERE product_id=$pid AND user_id=$u_id");
            ?>
            <div class="rev-item">
                <span style="font-size:14px; font-weight:bold;"><?= htmlspecialchars($i['name']) ?></span><br>
                <?php if($check->num_rows == 0): ?>
                    <form method="POST">
                        <input type="hidden" name="product_id" value="<?= $pid ?>">
                        <div class="star-rating">
                            <input type="radio" id="s5-<?= $pid ?>" name="rating" value="5" required><label for="s5-<?= $pid ?>">★</label>
                            <input type="radio" id="s4-<?= $pid ?>" name="rating" value="4"><label for="s4-<?= $pid ?>">★</label>
                            <input type="radio" id="s3-<?= $pid ?>" name="rating" value="3"><label for="s3-<?= $pid ?>">★</label>
                            <input type="radio" id="s2-<?= $pid ?>" name="rating" value="2"><label for="s2-<?= $pid ?>">★</label>
                            <input type="radio" id="s1-<?= $pid ?>" name="rating" value="1"><label for="s1-<?= $pid ?>">★</label>
                        </div>
                        <textarea name="comment" placeholder="How was the product?" required></textarea>
                        <button type="submit" name="submit_review" class="btn-action">Submit Review</button>
                    </form>
                <?php else: ?>
                    <div style="color: #27ae60; font-size: 13px; font-weight: bold; margin-top: 5px;">✅ Feedback Submitted</div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="col-right">
        <div class="card" id="chat">
            <h3>💬 Support Chat</h3>
            <div class="chat-box" id="cb">
                <?php if($chats->num_rows == 0): ?>
                    <small style="color:#aaa; text-align:center; margin-top:20px;">No messages yet.</small>
                <?php endif; ?>
                <?php while($c = $chats->fetch_assoc()): ?>
                    <div class="bubble <?= $c['sender'] ?>"><?= htmlspecialchars($c['message']) ?></div>
                <?php endwhile; ?>
            </div>
            <form method="POST" style="margin-top:10px;">
                <textarea name="message" required placeholder="Type your concern..."></textarea>
                <button name="user_reply" class="btn-action btn-send">Send to Admin</button>
            </form>
        </div>
        
        <div class="nav-links" style="text-align: center;">
            <a href="user_dashboard.php" style="color: #666; text-decoration: none; font-size: 13px;">← Back to My Dashboard</a>
        </div>
    </div>
</div>

<script>
    // Auto scroll chat to bottom
    var objDiv = document.getElementById("cb");
    objDiv.scrollTop = objDiv.scrollHeight;
</script>

</body>
</html>