<?php
require ('connection.php');

if (!isset($_GET['id'])) {
    die("No student ID provided.");
}
$id = $_GET['id'];

$sql = "SELECT * FROM students WHERE id=$id LIMIT 1";
$result = mysqli_query($conn, $sql);
if (mysqli_num_rows($result) == 0) {
    die("Student not found.");
}
$student = mysqli_fetch_assoc($result);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $gender = $_POST['gender'];
    $course = $_POST['course'];

    $hobbies = "";
    if (!empty($_POST['hobbies'])) {
        $hobbies = implode(", ", $_POST['hobbies']);
    }
$update = "UPDATE students
           SET name='$name', email='$email', gender='$gender', course='$course', hobbies='$hobbies'
           WHERE id=$id";

if (mysqli_query($conn, $update)){
    header("Location: view_student.php");
    exit;
} else {
    echo "Error updating record: " . mysqli_error($conn);
}
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Update Student</title>
</head>
<body>
<h2>Update Student Record</h2>

<form method="POST" action="">
    <label>Name:</label><br>
    <input type="text" name="name" value="<?php echo $student['name']; ?>" required><br><br>

    <label>Email:</label><br>
    <input type="email" name="email" value="<?php echo $student['email']; ?>" required><br><br>

    <label>Gender:</label><br>
	<input type="radio" name="gender" value="Male" <?php if($student['gender']=="Male") echo "checked"; ?>> Male
<input type="radio" name="gender" value="Female" <?php if($student['gender']=="Female") echo "checked"; ?>> Female
<input type="radio" name="gender" value="Other" <?php if($student['gender']=="Other") echo "checked"; ?>> Other<br><br>

<label>Course:</label><br>
<select name="course" required>
    <option value="">-- Select Course --</option>
    <option value="BSIT" <?php if($student['course']=="BSIT") echo "selected"; ?>>BSIT</option>
    <option value="BSBA" <?php if($student['course']=="BSBA") echo "selected"; ?>>BSBA</option>
    <option value="BSED" <?php if($student['course']=="BSED") echo "selected"; ?>>BSED</option>
    <option value="BEED" <?php if($student['course']=="BEED") echo "selected"; ?>>BEED</option>
</select><br><br>

<label>Hobbies:</label><br>
<?php
$savedHobbies = explode(", ", $student['hobbies']);
?>
<input type="checkbox" name="hobbies[]" value="Reading" <?php if(in_array("Reading", $savedHobbies)) echo "checked"; ?>> Reading
<input type="checkbox" name="hobbies[]" value="Sports" <?php if(in_array("Sports", $savedHobbies)) echo "checked"; ?>> Sports
<input type="checkbox" name="hobbies[]" value="Music" <?php if(in_array("Music", $savedHobbies)) echo "checked"; ?>> Music
<input type="checkbox" name="hobbies[]" value="Traveling" <?php if(in_array("Traveling", $savedHobbies)) echo "checked"; ?>> Traveling
<br><br>
<button type="submit">Update</button>
<a href="view_student.php">Cancel</a>
</form>
</body>
</html>	