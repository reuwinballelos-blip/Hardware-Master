<html>
<body>

<?php
  $servername="localhost";
  $username="root";
  $password="";
  $dbname="myDB";

$conn=mysqli_connect($servername,$username,$password,$dbname);

if (!$conn){
  die("Connection failed:" .mysqli_connect_error());
 }
 
$sql= "DELETE FROM studentinfo WHERE id=1";

if (mysqli_query($conn, $sql)) {

   echo "Record deleted successfully";
 }else{
   echo "Error deleting record: " . mysqli_error($conn);
   }
   
 mysqli_close($conn);
 ?>
 
 </html>
 </body