<?php
include "db.php";

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Check kung pareho ang password
    if($password !== $confirm_password){
        header("Location: loginn.php?error=Passwords do not match");
        exit;
    }

    // 1. I-HASH ANG PASSWORD (Huwag i-save nang plain text!)
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // 2. I-save sa database
    $stmt = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
    $stmt->bind_param("ss", $username, $hashed_password);

    if($stmt->execute()){
        // Success! Balik sa login page
        header("Location: loginn.php?registered=1");
    } else {
        header("Location: loginn.php?error=Username already exists");
    }
    $stmt->close();
    $conn->close();
}
?>