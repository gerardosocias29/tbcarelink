<?php
session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");
require_once("../includes/clinical_helpers.php");
ensureClinicalTables($conn);

$id = (int) ($_GET['id'] ?? 0);

$result = mysqli_query($conn,"SELECT * FROM patients WHERE patient_id='$id'");
$row = mysqli_fetch_assoc($result);

$treatments = mysqli_query($conn,"
SELECT *
FROM treatments
WHERE patient_id='$id'
ORDER BY visit_date DESC
");

$schedules = mysqli_query($conn, "SELECT * FROM treatment_schedule WHERE patient_id='$id' ORDER BY month_number ASC");
$dailyLogs = mysqli_query($conn, "SELECT * FROM daily_medication_logs WHERE patient_id='$id' ORDER BY log_date DESC, id DESC LIMIT 20");
$documents = mysqli_query($conn, "SELECT * FROM patient_documents WHERE patient_id='$id' ORDER BY created_at DESC");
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

<td><?php echo $t['treatment_status']; ?>
<?php if ($t['treatment_status'] === 'Completed'): ?>
    <a href="../treatments/medical_certificate.php?treatment_id=<?= (int)$t['treatment_id'] ?>" class="btn btn-xs btn-outline-success ms-1" style="padding:1px 6px;font-size:12px;">📜 Certificate</a>
<?php endif; ?>
<a href="../treatments/view.php?id=<?= (int)$t['treatment_id'] ?>" class="btn btn-xs btn-outline-secondary ms-1" style="padding:1px 6px;font-size:12px;">View</a>
</td>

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

<h4 class="mt-4">📅 6-Month Treatment Schedule</h4>
<table class="table table-sm table-bordered">
    <thead class="table-light">
        <tr><th>Month</th><th>Phase</th><th>Regimen</th><th>Scheduled Date</th><th>Status</th></tr>
    </thead>
    <tbody>
        <?php if ($schedules && mysqli_num_rows($schedules) > 0): while ($s = mysqli_fetch_assoc($schedules)): ?>
            <tr>
                <td>Month <?= (int)$s['month_number'] ?></td>
                <td><?= htmlspecialchars($s['phase'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($s['regimen'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($s['scheduled_date'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><span class="badge <?= $s['status'] === 'Completed' ? 'bg-success' : ($s['status'] === 'Missed' ? 'bg-danger' : 'bg-secondary') ?>"><?= htmlspecialchars($s['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
            </tr>
        <?php endwhile; else: ?>
            <tr><td colspan="5" class="text-muted text-center">No 6-month schedule generated yet.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<h4 class="mt-4">✅ Patient Daily Medication Checklist (Recent)</h4>
<table class="table table-sm table-bordered">
    <thead class="table-light">
        <tr><th>Date</th><th>Medicine</th><th>Dosage</th><th>Taken</th><th>Notes</th></tr>
    </thead>
    <tbody>
        <?php if ($dailyLogs && mysqli_num_rows($dailyLogs) > 0): while ($dl = mysqli_fetch_assoc($dailyLogs)): ?>
            <tr>
                <td><?= htmlspecialchars($dl['log_date'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($dl['medicine_name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($dl['dosage'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= $dl['taken'] ? '✅ Taken' : '⬜ Not yet' ?></td>
                <td><?= htmlspecialchars($dl['notes'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
        <?php endwhile; else: ?>
            <tr><td colspan="5" class="text-muted text-center">No daily checklist entries logged by patient yet.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<h4 class="mt-4">📎 Attached Documents &amp; Scanned Files</h4>
<table class="table table-sm table-bordered">
    <thead class="table-light">
        <tr><th>Type</th><th>Title</th><th>Uploaded By</th><th>Date</th><th>File</th></tr>
    </thead>
    <tbody>
        <?php if ($documents && mysqli_num_rows($documents) > 0): while ($doc = mysqli_fetch_assoc($documents)): ?>
            <tr>
                <td><?= htmlspecialchars($doc['doc_type'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($doc['title'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($doc['uploaded_by'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($doc['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><a href="../<?= htmlspecialchars($doc['file_path'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-sm btn-outline-primary">View</a></td>
            </tr>
        <?php endwhile; else: ?>
            <tr><td colspan="5" class="text-muted text-center">No attached documents yet.</td></tr>
        <?php endif; ?>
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