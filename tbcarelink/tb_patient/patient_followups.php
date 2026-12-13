<?php
session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");

$patient_id = 2;

$query = mysqli_query($conn,"
SELECT *
FROM treatments
WHERE patient_id='$patient_id'
ORDER BY next_visit ASC
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Follow-up Schedule</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-4">

<h2>📅 My Follow-up Schedule</h2>

<?php

if(mysqli_num_rows($query)>0){

while($row=mysqli_fetch_assoc($query)){
?>

<div class="card mb-3">

<div class="card-body">

<h5>Next Visit</h5>

<p><strong>Date:</strong> <?php echo $row['next_visit']; ?></p>

<p><strong>Treatment Status:</strong>
<?php echo $row['treatment_status']; ?>
</p>

<p><strong>Remarks:</strong>
<?php echo $row['remarks']; ?>
</p>

</div>

</div>

<?php
}

}else{
?>

<div class="alert alert-warning">
No follow-up schedule available.
</div>

<?php
}
?>

<a href="patient_dashboard.php" class="btn btn-success">
← Back to Dashboard
</a>

</div>

</body>
</html>