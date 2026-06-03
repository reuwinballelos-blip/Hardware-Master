<html>
<head>
    <title>Add Student</title>
</head>
<body>
    <h2>Add Student Record</h2>
	<form method="POST" action="addstudent.php">
	    <!--Text-->
		<label for="name">Name:</label><br>
		<input type="text" name="name" required><br><br>
		
	    <!--Email-->
		<label for="email">Email:</label><br>
		<input type="email" name="email" required><br><br>
		
		<label>Gender:</label><br>
        <input type="radio" name="gender" value="Male" required> Male
        <input type="radio" name="gender" value="Female"> Female
        <input type="radio" name="gender" value="Other"> Other<br><br>
		
		<!--Dropdown-->
		<label for="course">Course:</label><br>
		<select name="course" required>
		    <option value="">-- Select Course --</option>
			<option value="BSIT">BSIT</option>
			<option value="BSBA">BSBA</option>
			<option value="BSED">BSED</option>
			<option value="BEED">BEED</option>
	    </Select><br><br>
		
		<!--Checkboxes-->
		<label>Hobbies:</label><body>
		<input type="checkbox" name="hobbies[]" value="Reading"> Reading
	    <input type="checkbox" name="hobbies[]" value="Sports"> Sports
		<input type="checkbox" name="hobbies[]" value="Music"> Music
		<input type="checkbox" name="hobbies[]" value="Traveling"> Traveling<br><br>
		
		<button type="submit">Add Student</button>
	</form>
</body>
</html>