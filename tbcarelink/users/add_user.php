<?php
session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");

if(isset($_POST['save'])){

    $fullname = $_POST['fullname'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $role = $_POST['role'];

    $sql = "INSERT INTO users
    (fullname, username, password, role)
    VALUES
    ('$fullname','$username','$password','$role')";

    if(mysqli_query($conn,$sql)){
        echo "<script>alert('User Added Successfully!');window.location='index.php';</script>";
    }else{
        echo "Error: ".mysqli_error($conn);
    }

}
?>

<!DOCTYPE html>
<html>

<head>

<title>Add User</title>

<link rel="icon" type="image/png" href="../images/logo.png">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body class="bg-light">

<?php include("../includes/header.php"); ?>

<div class="container mt-5">

<div class="card">

<div class="card-header bg-success text-white">

<h3>Add New User</h3>

</div>

<div class="card-body">

<form method="POST">

<div class="mb-3">

<label>Full Name</label>

<input type="text" name="fullname" class="form-control" required>

</div>

<div class="mb-3">

<label>Username</label>

<input type="text" name="username" class="form-control" required>

</div>

<div class="mb-3">

<label>Password</label>

<input type="password" name="password" class="form-control" required>

</div>

<div class="mb-3">

<label>Role</label>

<select name="role" class="form-control">

<option value="Administrator">Administrator</option>

<option value="Staff">Staff Nurse</option>

</select>

</div>

<button type="submit" name="save" class="btn btn-success">
Save User
</button>

<a href="index.php" class="btn btn-secondary">
Back
</a>

</form>

</div>

</div>

</div>

</body>

</html>