<?php
session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: ../login.php");
    exit();
}

if(!isset($_SESSION['role']) || $_SESSION['role'] !== "Staff Nurse"){
    die("Access Denied. Only Staff Nurse can archive patients.");
}

include("../includes/connection.php");

if(isset($_GET['id'])){

    $id = intval($_GET['id']);

    $sql = "
    UPDATE patients
    SET status='Archived'
    WHERE patient_id='$id'
    ";

    mysqli_query($conn, $sql);
}

header("Location:index.php");
exit();
?>