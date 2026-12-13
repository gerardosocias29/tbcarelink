<?php
session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");

$id = $_GET['id'];

$result = mysqli_query($conn,"SELECT * FROM patients WHERE patient_id='$id'");
$row = mysqli_fetch_assoc($result);

$treatments = mysqli_query($conn,"
SELECT *
FROM treatments
WHERE patient_id='$id'
ORDER BY visit_date DESC
");
?>

<!DOCTYPE html>
<html>

<head>

<title>View Patient</title>

<link rel="icon" type="image/png" href="../images/logo.png">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body class="bg-light">

<?php include("../includes/header.php"); ?>

<div class="container mt-5">

<h2>TB CareLink - Patient Information</h2>

<hr>

<div class="card shadow">

<div class="card-header bg-success text-white">

Patient Details

</div>

<div class="card-body">

<table class="table table-bordered">

<tr>
<th width="30%">Patient Code</th>
<td><?php echo $row['patient_code']; ?></td>
</tr>

<tr>
<th>First Name</th>
<td><?php echo $row['first_name']; ?></td>
</tr>

<tr>
<th>Middle Name</th>
<td><?php echo $row['middle_name']; ?></td>
</tr>

<tr>
<th>Last Name</th>
<td><?php echo $row['last_name']; ?></td>
</tr>

<tr>
<th>Sex</th>
<td><?php echo $row['sex']; ?></td>
</tr>

<tr>
<th>Birthdate</th>
<td><?php echo $row['birthdate']; ?></td>
</tr>

<tr>
<th>Age</th>
<td><?php echo $row['age']; ?></td>
</tr>

<tr>
<th>Address</th>
<td><?php echo $row['address']; ?></td>
</tr>

<tr>
<th>Barangay</th>
<td><?php echo $row['barangay']; ?></td>
</tr>

<tr>
<th>Contact Number</th>
<td><?php echo $row['contact_number']; ?></td>
</tr>

<tr>
<th>TB Classification</th>
<td><?php echo $row['tb_classification']; ?></td>
</tr>

<tr>
<th>Diagnosis Date</th>
<td><?php echo $row['diagnosis_date']; ?></td>
</tr>

<tr>
<th>Treatment Start</th>
<td><?php echo $row['treatment_start']; ?></td>
</tr>

<tr>
<th>Treatment End</th>
<td><?php echo $row['treatment_end']; ?></td>
</tr>

<tr>
<th>Treatment Status</th>
<td><?php echo $row['treatment_status']; ?></td>
</tr>

</table>

<hr>

<h4>💊 Treatment History</h4>

<table class="table table-bordered table-striped">

<thead class="table-success">

<tr>

<th>Visit Date</th>

<th>Weight (kg)</th>

<th>Medicines Given</th>

<th>Next Visit</th>

<th>Status</th>

</tr>

</thead>

<tbody>

<?php

if(mysqli_num_rows($treatments)>0){

while($t=mysqli_fetch_assoc($treatments)){

?>

<tr>

<td><?php echo $t['visit_date']; ?></td>

<td><?php echo $t['weight']; ?></td>

<td><?php echo $t['medicines_given']; ?></td>

<td><?php echo $t['next_visit']; ?></td>

<td><?php echo $t['treatment_status']; ?></td>

</tr>

<?php

}

}else{

?>

<tr>

<td colspan="5" class="text-center text-danger">

No treatment records found.

</td>

</tr>

<?php } ?>

</tbody>

</table>

<a href="index.php" class="btn btn-secondary">
← Back
</a>

</div>

</div>

</div>

</body>

</html>