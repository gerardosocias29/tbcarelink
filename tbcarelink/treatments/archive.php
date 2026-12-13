<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<script>
        alert('Invalid Treatment ID!');
        window.location='index.php';
    </script>";
    exit();
}

$id = (int) $_GET['id'];

$stmt = mysqli_prepare(
    $conn,
    "UPDATE treatments
     SET archive_status = 'Archived'
     WHERE treatment_id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {

    echo "<script>
        alert('Treatment Archived Successfully!');
        window.location='index.php';
    </script>";

} else {

    echo "<script>
        alert('Unable to archive treatment.');
        window.location='index.php';
    </script>";
}

mysqli_stmt_close($stmt);
mysqli_close($conn);

?>