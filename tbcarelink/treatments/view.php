<?php
session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");

$id = $_GET['id'];

$result = mysqli_query($conn,"
SELECT
treatments.*,
patients.patient_code,
patients.first_name,
patients.last_name
FROM treatments
INNER JOIN patients
ON treatments.patient_id = patients.patient_id
WHERE treatment_id='$id'
");

$row = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html>

<head>

<title>View Treatment</title>

<link rel="icon" type="image/png" href="../images/logo.png">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body class="bg-light">

<div class="container mt-4">

<div class="card shadow">

<div class="card-header bg-success text-white">

<h3>Treatment Details</h3>

</div>

<div class="card-body">

<table class="table table-bordered">

<tr>
<th width="30%">Patient Code</th>
<td><?php echo $row['patient_code']; ?></td>
</tr>

<tr>
<th>Patient Name</th>
<td><?php echo $row['first_name']." ".$row['last_name']; ?></td>
</tr>

<tr>
<th>Visit Date</th>
<td><?php echo $row['visit_date']; ?></td>
</tr>

<tr>
<th>Weight</th>
<td><?php echo $row['weight']; ?> kg</td>
</tr>

<tr>
<th>Medicines Given</th>
<td><?php echo $row['medicines_given']; ?></td>
</tr>

<tr>
<th>Remarks</th>
<td><?php echo $row['remarks']; ?></td>
</tr>

<tr>
<th>Next Visit</th>
<td><?php echo $row['next_visit']; ?></td>
</tr>

<tr>
<th>Treatment Status</th>
<td><?php echo $row['treatment_status']; ?></td>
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