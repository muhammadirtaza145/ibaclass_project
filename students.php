<?php  
require_once 'connection.php';
//db connection
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Document</title>
</head>

   <?php 
 /** @var mysqli $conn */
 $query = "SELECT * FROM students";
 $result = mysqli_query($conn, $query);
 ?>
 
 List of Students: <select id="students_list">
 
 <?php
 while($row = mysqli_fetch_assoc($result)){
    ?>
    <option value="<?php echo $row['student_id']; ?>"> <?php echo $row['student_id'] . " - " . $row['name'] ; ?> </option>

    <?php
 } // end of while loop
 ?>
 </select> <br><br>

    <?php 
 $query = "SELECT * FROM courses";
 $result2 = mysqli_query($conn, $query);
 ?>
 List of courses: <select id="courses_list">
 <?php 
 while($row = mysqli_fetch_assoc($result2)){
    ?>
    <option value="<?php echo $row['course_id']; ?>"> <?php echo $row['course_name']; ?> </option>

    <?php
 } // end of while loop
 
 ?>
 </select> <br><br>

 <button id="reg_btn">register students</button>


 <script>

   $(document).ready(function(){

   $(".reg_btn").click(function(){

   });
   });

 </script>



</body>
</html>