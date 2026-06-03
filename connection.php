<?php
session_start();
require 'connect.php';

if ($_SESSION['role'] !== 'admin') {
    die("Access denied!");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $app_id = $_POST['app_id'];
    $amount = $_POST['amount'];
    $released_by = $_SESSION['user_id'];
    $release_date = date('Y-m-d');

    // Insert into disbursements
    $stmt = $pdo->prepare("INSERT INTO disbursements (app_id, amount, released_by, release_date) VALUES (?, ?, ?, ?)");
    $stmt->execute([$app_id, $amount, $released_by, $release_date]);

    // Update application status
    $stmt2 = $pdo->prepare("UPDATE applications SET status='Disbursed' WHERE app_id=?");
    $stmt2->execute([$app_id]);

    echo "Scholarship disbursed successfully!";
}
?>

<form method="POST">
    Application ID: <input type="number" name="app_id" required><br>
    Amount: <input type="number" step="0.01" name="amount" required><br>
    <button type="submit">Disburse</button>
</form>
