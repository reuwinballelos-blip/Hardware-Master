<?php
include "db.php";

$name = $_POST["name"];
$price = $_POST["price"];
$stock = $_POST["stock"];

$conn->query("INSERT INTO products (name, price, stock)
VALUES ('$name', '$price', '$stock')");

header("Location: dashboard.php");
?>