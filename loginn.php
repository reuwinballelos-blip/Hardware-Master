<?php
session_start();
include "db.php";

$errors = [];

// Fixed admin credentials
$admin_username = "admin";
$admin_password = "admin123";

if(isset($_POST['login'])){
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Admin login
    if($username === $admin_username && $password === $admin_password){
        $_SESSION['user_type'] = 'admin';
        $_SESSION['username'] = $admin_username;
        header("Location: dashboard.php");
        exit;
    }

    // User login
    $stmt = $conn->prepare("SELECT * FROM users WHERE username=?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $res = $stmt->get_result();

    if($res->num_rows > 0){
        $user = $res->fetch_assoc();
        // DITO ANG PAGBABAGO: password_verify ang gagamitin
        if(password_verify($password, $user['password'])){
            $_SESSION['user_type'] = 'user';
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_id'] = $user['id'];
            header("Location: user_dashboard.php");
            exit;
        } else {
            $errors[] = "Incorrect password.";
        }
    } else {
        $errors[] = "User not found.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hardware Master | Access Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #1a2a6c;
            --accent: #f39c12;
            --danger: #c0392b;
            --success: #27ae60;
            --dark: #2c3e50;
        }

        body { 
            font-family: 'Roboto', sans-serif; 
            /* Industrial background vibe */
            background: linear-gradient(rgba(26, 42, 108, 0.8), rgba(26, 42, 108, 0.8)), 
                        url('https://images.unsplash.com/photo-1581094794329-c8112a89af12?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80');
            background-size: cover;
            background-position: center;
            display: flex; 
            justify-content: center; 
            align-items: center; 
            height: 100vh; 
            margin: 0;
        }

        .container {
            background: rgba(255, 255, 255, 0.95); 
            padding: 40px; 
            border-radius: 8px; 
            box-shadow: 0 15px 35px rgba(0,0,0,0.4); 
            width: 380px;
            border-top: 6px solid var(--accent);
            position: relative;
        }

        /* Hardware Master Logo Style */
        .brand-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .brand-header h1 {
            margin: 0;
            font-weight: 900;
            letter-spacing: -1px;
            color: var(--primary);
            text-transform: uppercase;
            font-size: 28px;
        }

        .brand-header h1 span {
            color: var(--accent);
        }

        .brand-header p {
            margin: 5px 0;
            font-size: 12px;
            color: #7f8c8d;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-weight: bold;
        }

        h2 { 
            text-align: center; 
            color: var(--dark);
            font-weight: 700;
            margin-bottom: 20px;
            font-size: 20px;
        }

        form { display: flex; flex-direction: column; }

        label {
            font-size: 12px;
            font-weight: bold;
            color: var(--primary);
            margin-bottom: 5px;
            text-transform: uppercase;
        }

        input {
            padding: 12px; 
            margin-bottom: 15px; 
            border-radius: 4px; 
            border: 1px solid #ddd;
            font-size: 14px;
            background: #fdfdfd;
            transition: 0.3s;
        }

        input:focus {
            border-color: var(--accent);
            outline: none;
            box-shadow: 0 0 5px rgba(243, 156, 18, 0.2);
        }

        button {
            padding: 14px; 
            margin-top: 10px; 
            border: none; 
            border-radius: 4px; 
            background: var(--primary); 
            color: white; 
            cursor: pointer;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: 0.3s;
        }

        button:hover {
            background: var(--dark);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .switch { 
            text-align: center; 
            margin-top: 25px; 
            font-size: 14px;
            color: #555;
            border-top: 1px solid #eee;
            padding-top: 15px;
        }

        .switch a {
            color: var(--accent);
            text-decoration: none;
            font-weight: bold;
        }

        .switch a:hover {
            text-decoration: underline;
        }

        /* Message Boxes */
        .error {
            color: white; 
            background: var(--danger); 
            padding: 10px; 
            border-radius: 4px; 
            font-size: 13px; 
            margin-bottom: 15px; 
            text-align: center;
            font-weight: bold;
        }

        .success {
            color: white; 
            background: var(--success); 
            padding: 10px; 
            border-radius: 4px; 
            font-size: 13px; 
            margin-bottom: 15px; 
            text-align: center;
            font-weight: bold;
        }

        /* Small gear icon or detail */
        .container::after {
            content: '⚙';
            position: absolute;
            top: 10px;
            right: 15px;
            font-size: 20px;
            color: #eee;
        }
    </style>
</head>
<body>

<div class="container" id="loginForm">
    <div class="brand-header">
        <h1>HARDWARE<span>MASTER</span></h1>
        <p>Industrial Supply & Tools</p>
    </div>

    <h2>Account Login</h2>

    <?php 
    if(isset($_GET['registered'])) echo "<p class='success'>Registration successful! Please login.</p>";
    if(!empty($errors)) foreach($errors as $err) echo "<p class='error'>$err</p>";
    if(isset($_GET['error'])) echo "<p class='error'>".htmlspecialchars($_GET['error'])."</p>";
    ?>

    <form method="POST">
        <label>Username</label>
        <input type="text" name="username" placeholder="Enter your username" required>
        
        <label>Password</label>
        <input type="password" name="password" placeholder="Enter your password" required>
        
        <button type="submit" name="login">Sign In</button>
    </form>

    <div class="switch">
        <p>New Contractor? <a href="#" onclick="document.getElementById('registerForm').style.display='block';document.getElementById('loginForm').style.display='none';">Create Account</a></p>
    </div>
</div>

<div class="container" id="registerForm" style="display:none;">
    <div class="brand-header">
        <h1>HARDWARE<span>MASTER</span></h1>
        <p>New Member Registration</p>
    </div>

    <h2>Join the Community</h2>

    <form method="POST" action="registerr.php">
        <label>Username</label>
        <input type="text" name="username" placeholder="Choose a username" required>
        
        <label>Create Password</label>
        <input type="password" name="password" placeholder="Create strong password" required>
        
        <label>Confirm Password</label>
        <input type="password" name="confirm_password" placeholder="Repeat your password" required>
        
        <button type="submit">Register Now</button>
    </form>

    <div class="switch">
        <p>Already a member? <a href="#" onclick="document.getElementById('loginForm').style.display='block';document.getElementById('registerForm').style.display='none';">Back to Login</a></p>
    </div>
</div>

</body>
</html>