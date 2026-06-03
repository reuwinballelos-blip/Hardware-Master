<?php
session_start();
include "db.php";

// Admin Reply Logic
if(isset($_POST['admin_reply'])){
    $sale_id = (int)$_POST['sale_id'];
    $msg = $conn->real_escape_string($_POST['message']);
    $conn->query("INSERT INTO messages (sale_id, sender, message) VALUES ($sale_id, 'admin', '$msg')");
    header("Location: admin_messages.php?view_sale=$sale_id");
    exit;
}

// Get list of sales with messages
$recent_messages = $conn->query("SELECT DISTINCT sale_id FROM messages ORDER BY id DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin - Customer Messages</title>
    <style>
        body { font-family: sans-serif; display: flex; gap: 20px; padding: 20px; }
        .sidebar { width: 30%; border-right: 1px solid #ccc; padding-right: 10px; }
        .chat-area { width: 70%; }
        .chat-bubble { padding: 10px; margin: 10px 0; border-radius: 5px; }
        .user-bubble { background: #dcf8c6; }
        .admin-bubble { background: #e3f2fd; }
        textarea { width: 100%; height: 80px; margin-top: 10px; }
    </style>
</head>
<body>

<div class="sidebar">
    <h3>Order Inquiries</h3>
    <?php while($m = $recent_messages->fetch_assoc()): ?>
        <p><a href="?view_sale=<?php echo $m['sale_id']; ?>">Order #<?php echo $m['sale_id']; ?></a></p>
    <?php endwhile; ?>
</div>

<div class="chat-area">
    <?php if(isset($_GET['view_sale'])): 
        $sid = (int)$_GET['view_sale'];
        $chats = $conn->query("SELECT * FROM messages WHERE sale_id = $sid ORDER BY created_at ASC");
    ?>
        <h3>Conversation: Order #<?php echo $sid; ?></h3>
        <div style="border: 1px solid #ccc; padding: 10px; height: 300px; overflow-y: auto;">
            <?php while($c = $chats->fetch_assoc()): ?>
                <div class="chat-bubble <?php echo ($c['sender'] == 'user') ? 'user-bubble' : 'admin-bubble'; ?>">
                    <strong><?php echo ucfirst($c['sender']); ?>:</strong> <?php echo $c['message']; ?>
                </div>
            <?php endwhile; ?>
        </div>

        <form method="POST">
            <input type="hidden" name="sale_id" value="<?php echo $sid; ?>">
            <textarea name="message" placeholder="Type reply..." required></textarea>
            <button type="submit" name="admin_reply">Reply to Customer</button>
        </form>
    <?php else: ?>
        <p>Select an order from the left to view messages.</p>
    <?php endif; ?>
</div>

</body>
</html>