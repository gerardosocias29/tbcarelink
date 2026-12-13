<?php
session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");

$id = $_GET['id'];

$sql = "DELETE FROM users WHERE id='$id'";

if(mysqli_query($conn,$sql)){

    echo "<script>
    alert('User Deleted Successfully!');
    window.location='index.php';
    </script>";

}else{

    echo "Error: ".mysqli_error($conn);

}
?>