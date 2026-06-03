<html>
<head>
    <title>Customer Form</title>
</head>
<body>
    <h2>Customer Information</h2>
	<form method="POST" action="custo.php">
	   
		<label for="Customer Name">Customer Name:</label><br>
		<input type="text" name="name" placeholder="Customer Name:" required><br><br>
		

		<label for="Contact No.">Contact No.:</label><br>
		<input type="text" name="contact" required><br><br>
		
		
		<select name="Customer" required>
		    <option value="">Type of Customer</option>
			<option value="Regular">Regular</option>
			<option value="New">New</option>
	    </Select><br><br>
		
		<label>Mode of Payment</label><br>
		<input type="radio" name="Payment" value="Cash" required> Cash
		<input type="radio" name="Payment" value="Cash on Delivery"> Cash on Delivery
		<input type="radio" name="Payment" value="Debit/Credit"> Debit/Credit<br><br>
		
		<hr width="10000">
		
		<button type="submit">Add Record</button>
	</form>
</body>
</html>