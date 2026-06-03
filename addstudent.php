<?php
require ('connection.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
	$email = $_POST['email'];
	$gender = $_POST['gender'];
	$course = $_POST['course'];
	
	$hobbies = "";
	if (!empty($_POST['hobbies']))  {
	  $hobbies = implode(", ", $_POST['hobbies']);
	
	}
	$sql = "INSERT INTO students (name, email, gender, course, hobbies)
	   VALUES ('$name', '$email', '$gender', '$course', '$hobbies')";
	   
	if (mysqli_query($conn, $sql)) {
		echo "<p style='color: green;'>New record added successfully!</p>";
	} else {
		echo "<p style='color: red;'>Error: " . mysqli_error($conn) . "</p>";
	}
}
?> 