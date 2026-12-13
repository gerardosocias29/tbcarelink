<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SESSION['role'] != "TB Patient") {
    header("Location: ../login.php");
    exit();
}
?>