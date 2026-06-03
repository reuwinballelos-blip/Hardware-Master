<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f0f2f5;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .card {
            background: #fff;
            padding: 40px 50px;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            text-align: center;
        }
        a {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 25px;
            background: #ff4b5c;
            color: #fff;
            text-decoration: none;
            border-radius: 8px;
        }
        a:hover { background: #ff1c3d; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Welcome, <?php echo $_SESSION['user_name']; ?>!</h1>
        <a href="login.php">Logout</a>
    </div>
</body>
</html>
