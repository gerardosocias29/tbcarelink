<?php
session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");

$id = $_GET['id'];

$result = mysqli_query($conn,"SELECT * FROM users WHERE id='$id'");
$row = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html>

<head>

<title>View User</title>

<link rel="icon" type="image/png" href="../images/logo.png">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body class="bg-light">

<?php include("../includes/header.php"); ?>

<div class="container mt-5">

<div class="card">

<div class="card-header bg-success text-white">

<h3>User Information</h3>

</div>

<div class="card-body">

<table class="table table-bordered">

<tr>
<th width="30%">ID</th>
<td><?php echo $row['id']; ?></td>
</tr>

<tr>
<th>Full Name</th>
<td><?php echo $row['fullname']; ?></td>
</tr>

<tr>
<th>Username</th>
<td><?php echo $row['username']; ?></td>
</tr>

<tr>
<th>Role</th>
<td><?php echo $row['role']; ?></td>
</tr>

</table>

<a href="index.php" class="btn btn-secondary">
Back
</a>

</div>

</div>

</div>

</body>

</html>