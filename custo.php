<?php
require ('connect.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") 
    $name = $_POST['name'];
	$contact = $_POST['contact'];
	$typeofcustomer = $_POST['Customer'];
	$modeofpayment = $_POST['Payment'];
	
	
	$sql = "INSERT INTO cust_information (name, contact, typeofcustomer, modeofpayment)
	   VALUES ('$name', '$contact', '$typeofcustomer', '$modeofpayment')";
	   
	if (mysqli_query($conn, $sql)) {
		echo "<p style='color: green;'>New record added successfully!</p>";
	} else {
		echo "<p style='color: red;'>Error: " . mysqli_error($conn) . "</p>";
	}

?> 