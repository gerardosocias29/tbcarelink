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

if(isset($_POST['update'])){

    $fullname = $_POST['fullname'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $role = $_POST['role'];

    $sql = "UPDATE users SET

    fullname='$fullname',
    username='$username',
    password='$password',
    role='$role'

    WHERE id='$id'";

    if(mysqli_query($conn,$sql)){
        echo "<script>alert('User Updated Successfully!');window.location='index.php';</script>";
    }else{
        echo "Error: ".mysqli_error($conn);
    }

}
?>

<!DOCTYPE html>
<html>

<head>

<title>Edit User</title>

<link rel="icon" type="image/png" href="../images/logo.png">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body class="bg-light">

<?php include("../includes/header.php"); ?>

<div class="container mt-5">

<div class="card">

<div class="card-header bg-warning">

<h3>Edit User</h3>

</div>

<div class="card-body">

<form method="POST">

<div class="mb-3">

<label>Full Name</label>

<input type="text" name="fullname" class="form-control"
value="<?php echo $row['fullname']; ?>" required>

</div>

<div class="mb-3">

<label>Username</label>

<input type="text" name="username" class="form-control"
value="<?php echo $row['username']; ?>" required>

</div>

<div class="mb-3">

<label>Password</label>

<input type="text" name="password" class="form-control"
value="<?php echo $row['password']; ?>" required>

</div>

<div class="mb-3">

<label>Role</label>

<select name="role" class="form-control">

<option value="Administrator"
<?php if($row['role']=="Administrator") echo "selected"; ?>>
Administrator
</option>

<option value="Staff"
<?php if($row['role']=="Staff") echo "selected"; ?>>
Staff
</option>

</select>

</div>

<button type="submit" name="update" class="btn btn-warning">
Update User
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