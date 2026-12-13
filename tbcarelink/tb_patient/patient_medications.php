<?php
session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");

$patient_id = 2; // Temporary only

$query = mysqli_query($conn,"
SELECT medicines_given,
       visit_date,
       treatment_status,
       remarks
FROM treatments
WHERE patient_id='$patient_id'
ORDER BY visit_date DESC");
?>

<!DOCTYPE html>
<html>
<head>

<title>My Medications</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body class="bg-light">

<div class="container mt-4">

<h2>My Medications</h2>
<hr>

<?php

if(mysqli_num_rows($query)>0){

while($row=mysqli_fetch_assoc($query)){

?>

<div class="card mb-3 shadow-sm">

<div class="card-body">

<h5 class="text-success">
💊 <?php echo $row['medicines_given']; ?>
</h5>

<p>

<strong>Visit Date:</strong>
<?php echo $row['visit_date']; ?>

</p>

<p>

<strong>Status:</strong>
<?php echo $row['treatment_status']; ?>

</p>

<p>

<strong>Remarks:</strong>
<?php echo $row['remarks']; ?>

</p>

</div>

</div>

<?php

}

}else{

?>

<div class="alert alert-warning">

No medication records found.

</div>

<?php

}

?>

<a href="patient_dashboard.php" class="btn btn-success">

Back to Dashboard

</a>

</div>

</body>
</html>