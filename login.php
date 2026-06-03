<?php
session_start();
include 'dbcon.php';
$message = '';

if (isset($_POST['login'])) {
    $email    = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];

    $result = $conn->query("SELECT * FROM logs3 WHERE email='$email'");

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            header("Location: index.php");
            exit();
        } else {
            $message = "Incorrect password!";
        }
    } else {
        $message = "Email not registered!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(#f790fc, #ff758c, #9602b5);
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .container {
            background: #c79fc9
            border-radius: 15px;
            width: 400px;
            padding: 40px 30px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
            text-align: center;
        }

        .container h2 {
            margin-bottom: 25px;
            color: #333;
            font-weight: 700;
        }

        .message {
            color: green;
            margin-bottom: 15px;
        }

        input[type=email] {
            width: 100%;
            padding: 14px;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-size: 16px;
            margin-bottom: 20px;
        }

        .input-group {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            border: 1px solid #ccc;
            border-radius: 8px;
            overflow: hidden;
            background: #fff;
        }

        .input-group input {
            flex: 1 1 auto;
            border: none;
            padding: 14px;
            font-size: 16px;
            outline: none;
        }

        .input-group button.toggle-password {
            flex: 0 0 auto;
            background: transparent;
            border: none;
            cursor: pointer;
            font-size: 18px;
            padding: 0 12px;
            color: #666;
        }

        input[type=submit] {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 8px;
            background: #ff7eb3;
            color: #fff;
            font-size: 18px;
            font-weight: 500;
            cursor: pointer;
            transition: 0.3s;
        }

        input[type=submit]:hover {
            background: #ff758c;
        }

        p {
            margin-top: 15px;
            font-size: 14px;
        }

        a {
            color: #ff7eb3;
            text-decoration: none;
            font-weight: 500;
        }

        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Login</h2>

    <?php if ($message != ''): ?>
        <div class="message"><?= $message ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="email" name="email" placeholder="Email" required>

        <div class="input-group">
            <input type="password" id="password" name="password" placeholder="Password" required>
            <button type="button" class="toggle-password" onclick="togglePassword('password')">&#128065;</button>
        </div>

        <input type="submit" name="login" value="Login">
    </form>

    <p>Don't have an account? <a href="register.php">Register</a></p>
</div>

<script>
    function togglePassword(id) {
        const field = document.getElementById(id);
        field.type = (field.type === 'password') ? 'text' : 'password';
    }
</script>

</body>
</html>

