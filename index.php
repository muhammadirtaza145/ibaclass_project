<?php 
require_once "connection.php";
session_start();

if(isset($_SESSION['username'])){
    header("location: dashboard.php");
}
else{
    header("location: login.php");
    exit();
}

?>