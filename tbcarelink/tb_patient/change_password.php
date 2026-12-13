<?php
session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");

$user_id = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'];
$message = "";

if(isset($_POST['change_password'])){

    $current_password = mysqli_real_escape_string($conn,$_POST['current_password']);
    $new_password = mysqli_real_escape_string($conn,$_POST['new_password']);
    $confirm_password = mysqli_real_escape_string($conn,$_POST['confirm_password']);

    $query = mysqli_query($conn, "SELECT password FROM users WHERE id='$user_id'");
    $user = mysqli_fetch_assoc($query);

    // If your passwords are stored as plain text
    if($current_password != $user['password']){

        $message = "<div class='alert alert-danger'>
        Current password is incorrect.
        </div>";

    }elseif($new_password != $confirm_password){

        $message = "<div class='alert alert-warning'>
        New Password and Confirm Password do not match.
        </div>";

    }else{

        mysqli_query($conn,
        "UPDATE users
        SET password='$new_password'
WHERE id='$user_id'");

        $message = "<div class='alert alert-success'>
        Password changed successfully.
        </div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Change Password</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>

body{
    background:#f4f6f9;
}

.sidebar{
    min-height:100vh;
    background:#198754;
}

.sidebar a{
    color:#fff;
    display:block;
    padding:15px;
    text-decoration:none;
}

.sidebar a:hover{
    background:#157347;
}

.logo{
    width:80px;
    height:80px;
    border-radius:50%;
    object-fit:cover;
    background:#fff;
    padding:3px;
}

.card{
    border:none;
    border-radius:15px;
    box-shadow:0 3px 12px rgba(0,0,0,.15);
}

</style>

</head>

<body>

<div class="container-fluid">

<div class="row">

<!-- Sidebar -->

<div class="col-md-3 col-lg-2 sidebar text-center text-white">

<div class="py-4">

<img src="../images/logo.png" class="logo">

<h5 class="mt-3">TB CareLink</h5>

<small>TB Patient Portal</small>

</div>

<a href="patient_dashboard.php">🏠 Dashboard</a>
<a href="patient_profile.php">👤 My Profile</a>
<a href="patient_medications.php">💉 Medications</a>
<a href="patient_followups.php">📅 Follow-up Schedule</a>
<a href="patient_notifications.php">🔔 Notifications</a>
<a href="change_password.php" class="bg-success">🔒 Change Password</a>
<a href="../logout.php">🚪 Logout</a>

</div>

<!-- Content -->

<div class="col-md-9 col-lg-10 p-4">

<h2>🔒 Change Password</h2>

<p class="text-muted">
Welcome, <strong><?php echo $fullname; ?></strong>
</p>

<div class="card p-4 mt-3">

<?php echo $message; ?>

<form method="POST">

<div class="mb-3">
<label class="form-label">
Current Password
</label>

<input
type="password"
name="current_password"
class="form-control"
required>

</div>

<div class="mb-3">
<label class="form-label">
New Password
</label>

<input
type="password"
name="new_password"
class="form-control"
required>

</div>

<div class="mb-4">
<label class="form-label">
Confirm New Password
</label>

<input
type="password"
name="confirm_password"
class="form-control"
required>

</div>

<button
type="submit"
name="change_password"
class="btn btn-success">

💾 Update Password

</button>

<a
href="patient_dashboard.php"
class="btn btn-secondary">

Cancel

</a>

</form>

</div>

</div>

</div>

</div>

</body>

</html>