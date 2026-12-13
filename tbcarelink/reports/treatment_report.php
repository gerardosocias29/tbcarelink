<?php
session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");

$result = mysqli_query($conn,"
SELECT
treatments.*,
patients.patient_code,
patients.first_name,
patients.last_name
FROM treatments
INNER JOIN patients
ON treatments.patient_id = patients.patient_id
ORDER BY visit_date DESC
");
?>

<!DOCTYPE html>
<html>

<head>

<title>Treatment Report</title>

<link rel="icon" type="image/png" href="../images/logo.png">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body class="container mt-4">

<h2>TB CareLink Treatment Report</h2>

<hr>

<button onclick="window.print()" class="btn btn-success mb-3">
🖨 Print Report
</button>

<a href="index.php" class="btn btn-secondary mb-3">
Back
</a>

<table class="table table-bordered table-striped">

<thead class="table-success">

<tr>

<th>Patient</th>

<th>Visit Date</th>

<th>Medicine</th>

<th>Weight</th>

<th>Next Visit</th>

<th>Status</th>

</tr>

</thead>

<tbody>

<?php while($row=mysqli_fetch_assoc($result)){ ?>

<tr>

<td><?php echo $row['patient_code']." - ".$row['first_name']." ".$row['last_name']; ?></td>

<td><?php echo $row['visit_date']; ?></td>

<td><?php echo $row['medicines_given']; ?></td>

<td><?php echo $row['weight']; ?> kg</td>

<td><?php echo $row['next_visit']; ?></td>

<td><?php echo $row['treatment_status']; ?></td>

</tr>

<?php } ?>

</tbody>

</table>

</body>

</html>