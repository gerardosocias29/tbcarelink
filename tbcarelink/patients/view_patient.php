<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");

$id = $_GET['id'];

$result = mysqli_query($conn, "SELECT * FROM  WHERE patient_id='$id'");
$row = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html>
<head>
    <title>TB Patient Information</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5">

<div class="card">

<div class="card-header bg-success text-white">

<h3>TB Patient Information</h3>

</div>

<div class="card-body">

<table class="table table-bordered">

<tr>
    <th>TB Patient Code</th>
    <td><?php echo $row['patient_code']; ?></td>
</tr>

<tr>
    <th>Full Name</th>
    <td><?php echo $row['first_name']." ".$row['middle_name']." ".$row['last_name']; ?></td>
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

<a href="index.php" class="btn btn-secondary">
Back
</a>

</div>

</div>

</div>

</body>
</html>