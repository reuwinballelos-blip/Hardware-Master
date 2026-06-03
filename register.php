<?php
include 'dbcon.php';
$message = '';

if (isset($_POST['register'])) {
    $name  = $conn->real_escape_string($_POST['name']);
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Password validation
    if ($password !== $confirm_password) {
        $message = "Passwords do not match!";
    } elseif (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
        $message = "Password must contain at least one special character!";
    } else {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $check = $conn->query("SELECT * FROM logs3 WHERE email='$email'");
        if ($check->num_rows > 0) {
            $message = "Email already registered!";
        } else {
            $sql = "INSERT INTO logs3 (name, email, password) VALUES ('$name', '$email', '$hashed_password')";
            if ($conn->query($sql) === TRUE) {
                $message = "Registration successful! <a href='login.php'>Login here</a>";
            } else {
                $message = "Error: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(#63a5db,#518cbd,#3479b3);
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .container {
            background: #fff;
            border-radius: 15px;
            width: 400px;
            padding: 40px 30px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.3);
            text-align: center;
        }
        .container h2 {
            margin-bottom: 25px;
            color: #333;
            font-weight: 700;
        }
        .message { color: green; margin-bottom: 15px; }
        input[type=text], input[type=email] {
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
            background: #2575fc;
            color: #fff;
            font-size: 18px;
            font-weight: 500;
            cursor: pointer;
            transition: 0.3s;
        }
        input[type=submit]:hover { background: #6a11cb; }
        p { margin-top: 15px; font-size: 14px; }
        a { color: #2575fc; text-decoration: none; font-weight: 500; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
<div class="container">
    <h2>Create Account</h2>

    <?php if ($message != ''): ?>
        <div class="message"><?= $message ?></div>
    <?php endif; ?>

    <form name="registerForm" method="POST" action="" onsubmit="return validateForm()">
        <input type="text" name="name" placeholder="Full Name" required>
        <input type="email" name="email" placeholder="Email" required>

        <div class="input-group">
            <input type="password" id="password" name="password" placeholder="Password" required>
            <button type="button" class="toggle-password" onclick="togglePassword('password')">&#128065;</button>
        </div>

        <div class="input-group">
            <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm Password" required>
            <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">&#128065;</button>
        </div>

        <input type="submit" name="register" value="Register">
    </form>

    <p>Already have an account? <a href="login.php">Login</a></p>
</div>

<script>
function togglePassword(id) {
    const field = document.getElementById(id);
    field.type = (field.type === 'password') ? 'text' : 'password';
}

function validateForm() {
    const password = document.forms["registerForm"]["password"].value;
    const confirm_password = document.forms["registerForm"]["confirm_password"].value;
    const specialChar = /[!@#$%^&*(),.?":{}|<>]/;

    if (password !== confirm_password) {
        alert("Passwords do not match!");
        return false;
    } else if (!specialChar.test(password)) {
        alert("Password must contain at least one special character!");
        return false;
    }
    return true;
}
</script>
</body>
</html>
