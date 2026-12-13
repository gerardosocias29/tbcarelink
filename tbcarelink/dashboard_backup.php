<?php
session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

include("includes/connection.php");

// Dashboard Statistics
$totalPatients = mysqli_num_rows(mysqli_query($conn,"SELECT * FROM patients"));

$ongoing = mysqli_num_rows(mysqli_query($conn,
"SELECT * FROM patients WHERE treatment_status='Ongoing'"));

$completed = mysqli_num_rows(mysqli_query($conn,
"SELECT * FROM patients WHERE treatment_status='Completed'"));

$lost = mysqli_num_rows(mysqli_query($conn,
"SELECT * FROM patients WHERE treatment_status='Lost to Follow-up'"));

$recentPatients = mysqli_query($conn,
"SELECT * FROM patients ORDER BY patient_id DESC LIMIT 5");
?>

<!DOCTYPE html>
<html>

<head>

<title>TB CareLink Dashboard</title>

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
    color:white;
    display:block;
    padding:15px;
    text-decoration:none;
}

.sidebar a:hover{
    background:#157347;
}

.logo{
    width:90px;
    height:90px;
    border-radius:50%;
    object-fit:cover;
    border:4px solid white;
    padding:3px;
    background:white;
}

.card{
    border:none;
    border-radius:12px;
    box-shadow:0 2px 10px rgba(0,0,0,.1);
}

</style>

</head>

<body>

<div class="container-fluid">

<div class="row">

<!-- Sidebar -->

<div class="col-md-2 sidebar text-center text-white">

<div class="py-4">

<img src="images/logo1.png" class="logo">

<h4 class="mt-3">TB CareLink</h4>

<small>GETAFE TB-DOTS</small>

</div>

<a href="dashboard.php">🏠 Dashboard</a>

<a href="patients/index.php">👨‍⚕️ TB Patients</a>

<a href="treatments/index.php">💊 Treatments</a>

<a href="reports/index.php">📄 Reports</a>

<a href="users/index.php">👤 Users</a>

<a href="logout.php">🚪 Logout</a>

</div>

<!-- Content -->

<div class="col-md-10 p-4">

<h2>Welcome, <?php echo $_SESSION['fullname']; ?></h2>

<p class="text-muted">
TB CareLink: GETAFE TB-DOTS Management System
</p>

<hr>

<!-- Statistics -->

<div class="row">

<div class="col-md-3">

<div class="card bg-primary text-white p-3">

<h5>Total TB Patients</h5>

<h2><?php echo $totalPatients; ?></h2>

</div>

</div>

<div class="col-md-3">

<div class="card bg-success text-white p-3">

<h5>Ongoing</h5>

<h2><?php echo $ongoing; ?></h2>

</div>

</div>

<div class="col-md-3">

<div class="card bg-warning text-white p-3">

<h5>Completed</h5>

<h2><?php echo $completed; ?></h2>

</div>

</div>

<div class="col-md-3">

<div class="card bg-danger text-white p-3">

<h5>Lost to Follow-up</h5>

<h2><?php echo $lost; ?></h2>

</div>

</div>

</div>

<!-- Recent Patients -->

<hr>

<h4>Recent Patients</h4>

<table class="table table-bordered table-striped">

<thead class="table-success">

<tr>

<th>Patient Code</th>

<th>Name</th>

<th>Status</th>

<th>Action</th>

</tr>

</thead>

<tbody>

<?php while($row=mysqli_fetch_assoc($recentPatients)){ ?>

<tr>

<td><?php echo $row['patient_code']; ?></td>

<td><?php echo $row['first_name']." ".$row['last_name']; ?></td>

<td><?php echo $row['treatment_status']; ?></td>

<td>

<a href="patients/view.php?id=<?php echo $row['patient_id']; ?>" class="btn btn-primary btn-sm">

View

</a>

</td>

</tr>

<?php } ?>

</tbody>

</table>

<!-- Quick Actions -->

<hr>

<h4>Quick Actions</h4>

<a href="patients/add_patient.php" class="btn btn-success">
+ Add Patient
</a>

<a href="patients/index.php" class="btn btn-primary">
Patient List
</a>

<a href="reports/index.php" class="btn btn-warning">
Reports
</a>

</div>

</div>

</div>

</body>

</html>