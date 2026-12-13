<?php
session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");

$id = $_GET['id'];

$patients = mysqli_query($conn,"SELECT * FROM patients ORDER BY last_name ASC");

$result = mysqli_query($conn,"SELECT * FROM treatments WHERE treatment_id='$id'");
$row = mysqli_fetch_assoc($result);

if(isset($_POST['update'])){

    $patient_id=$_POST['patient_id'];
    $visit_date=$_POST['visit_date'];
    $weight=$_POST['weight'];
    $medicines_given=$_POST['medicines_given'];
    $remarks=$_POST['remarks'];
    $next_visit=$_POST['next_visit'];
    $treatment_status=$_POST['treatment_status'];

    $query="UPDATE treatments SET

    patient_id='$patient_id',
    visit_date='$visit_date',
    weight='$weight',
    medicines_given='$medicines_given',
    remarks='$remarks',
    next_visit='$next_visit',
    treatment_status='$treatment_status'

    WHERE treatment_id='$id'";

    if(mysqli_query($conn,$query)){

        echo "<script>
        alert('Treatment Updated Successfully!');
        window.location='index.php';
        </script>";

    }else{

        echo mysqli_error($conn);

    }

}
?>

<!DOCTYPE html>
<html>

<head>

<title>Edit Treatment</title>

<link rel="icon" type="image/png" href="../images/logo.png">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body class="bg-light">

<div class="container mt-4">

<div class="card shadow">

<div class="card-header bg-warning">

<h3>Edit Treatment</h3>

</div>

<div class="card-body">

<form method="POST">

<label>Patient</label>

<select name="patient_id" class="form-control mb-3">

<?php while($p=mysqli_fetch_assoc($patients)){ ?>

<option value="<?php echo $p['patient_id']; ?>"
<?php if($row['patient_id']==$p['patient_id']) echo "selected"; ?>>

<?php echo $p['patient_code']." - ".$p['first_name']." ".$p['last_name']; ?>

</option>

<?php } ?>

</select>

<label>Visit Date</label>
<input type="date" name="visit_date" class="form-control mb-3"
value="<?php echo $row['visit_date']; ?>">

<label>Weight</label>
<input type="number" step="0.01" name="weight"
class="form-control mb-3"
value="<?php echo $row['weight']; ?>">

<label>Medicines Given</label>
<input type="text" name="medicines_given"
class="form-control mb-3"
value="<?php echo $row['medicines_given']; ?>">

<label>Remarks</label>
<textarea name="remarks" class="form-control mb-3"><?php echo $row['remarks']; ?></textarea>

<label>Next Visit</label>
<input type="date" name="next_visit"
class="form-control mb-3"
value="<?php echo $row['next_visit']; ?>">

<label>Status</label>

<select name="treatment_status" class="form-control mb-3">

<option value="Ongoing" <?php if($row['treatment_status']=="Ongoing") echo "selected"; ?>>Ongoing</option>

<option value="Completed" <?php if($row['treatment_status']=="Completed") echo "selected"; ?>>Completed</option>

<option value="Lost to Follow-up" <?php if($row['treatment_status']=="Lost to Follow-up") echo "selected"; ?>>Lost to Follow-up</option>

<option value="Transferred" <?php if($row['treatment_status']=="Transferred") echo "selected"; ?>>Transferred</option>

</select>

<button type="submit" name="update" class="btn btn-warning">
Update Treatment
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