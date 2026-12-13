


<?php
session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: ../login.php");
    exit();
}


include("../includes/connection.php");
$patient_id = 1; // Temporary while rebuilding the system

$query = mysqli_query($conn,
"SELECT COUNT(*) AS total
FROM notifications
WHERE patient_id='$patient_id'
AND status='Unread'");

$row = mysqli_fetch_assoc($query);

$total_notifications = $row['total'];


$fullname = $_SESSION['fullname'];
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">


<title>TB Patient Dashboard</title>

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
    text-decoration:none;
    padding:15px;
}

.sidebar a:hover{
    background:#157347;
}

.logo{
    width:80px;
    height:80px;
    border-radius:50%;
    object-fit:cover;
    background:white;
    padding:3px;
}

.card{
    border:none;
    border-radius:12px;
    box-shadow:0 2px 10px rgba(0,0,0,.1);
}

@media(max-width:768px){

.sidebar{
    min-height:auto;
}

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

<a href="change_password.php">🔒 Change Password</a>

<a href="../logout.php">🚪 Logout</a>

</div>

<!-- Main Content -->

<div class="col-md-9 col-lg-10 p-4">

<h2>Welcome, <?php echo $fullname; ?></h2>

<p class="text-muted">
You are logged in as a Registered TB Patient.
</p>

<div class="alert alert-success">

<h4>Welcome to TB CareLink</h4>

<p class="mb-0">
You can securely monitor your treatment progress, medication schedule, follow-up appointments, and notifications through this patient portal.
</p>

</div>

<div class="row g-3">
<div class="col-12">

    <div class="card p-5 border-start border-danger border-5 shadow"
         style="min-height:320px;">

       <h2 class="fw-bold text-danger">
    🔔 Notifications

    <?php if($total_notifications > 0){ ?>
        <span class="badge bg-danger">
            <?php echo $total_notifications; ?>
        </span>
    <?php } ?>
</h2>

        <p class="lead mt-3">
            Stay updated with your medication reminders,
            follow-up schedules, and important announcements
            from the TB-DOTS Clinic.
        </p>

        <a href="patient_notifications.php"
           class="btn btn-danger btn-lg mt-4">
            View Notifications
        </a>

    </div>

</div>

    <!-- Follow-up Schedule -->

    <div class="col-md-6">

        <div class="card p-4">

            <h5>📅 Follow-up Schedule</h5>

            <p>
                Check your upcoming clinic visits and scheduled appointments.
            </p>

            <a href="patient_followups.php"
               class="btn btn-primary">
                View Schedule
            </a>

        </div>

    </div>

    <!-- Medications -->

    <div class="col-md-6">

        <div class="card p-4">

            <h5>💉 Medications</h5>

            <p>
                View your prescribed medicines and treatment information.
            </p>

            <a href="patient_medications.php"
               class="btn btn-warning">
                View Medications
            </a>

        </div>

    </div>

</div>


</div>

</div>

</div>

</div>

</div>

</div>

</body>
</html>