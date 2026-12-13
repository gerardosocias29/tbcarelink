```php
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

require_once("../includes/connection.php");

date_default_timezone_set("Asia/Manila");

$fullname = $_SESSION['fullname'];
$user_id = (int)$_SESSION['user_id'];

/* GET PATIENT ID */
$user_query = $conn->prepare("
    SELECT patient_id
    FROM users
    WHERE id = ?
      AND role = 'TB Patient'
    LIMIT 1
");

$user_query->bind_param("i", $user_id);
$user_query->execute();

$user_data = $user_query->get_result()->fetch_assoc();
$user_query->close();

if (!$user_data || empty($user_data['patient_id'])) {
    die("Patient account is not properly linked to a patient record.");
}

$patient_id = (int)$user_data['patient_id'];


/* =====================================================
   AUTOMATIC MEDICATION REMINDERS
   7:00 AM
   12:00 PM
   7:00 PM
   ===================================================== */

$current_time = date("H:i");
$current_date = date("Y-m-d");

$reminder_title = "";
$reminder_message = "";

if ($current_time >= "07:00" && $current_time < "07:05") {

    $reminder_title = "💊 Morning Medication Reminder";

    $reminder_message =
        "It is time to take your TB medication at 7:00 AM. "
        . "Please take your prescribed medicine according to the instructions "
        . "given by the TB-DOTS clinic.";

} elseif ($current_time >= "12:00" && $current_time < "12:05") {

    $reminder_title = "💊 Noon Medication Reminder";

    $reminder_message =
        "It is time to take your TB medication at 12:00 PM. "
        . "Please take your prescribed medicine according to the instructions "
        . "given by the TB-DOTS clinic.";

} elseif ($current_time >= "19:00" && $current_time < "19:05") {

    $reminder_title = "💊 Evening Medication Reminder";

    $reminder_message =
        "It is time to take your TB medication at 7:00 PM. "
        . "Please take your prescribed medicine according to the instructions "
        . "given by the TB-DOTS clinic.";
}


/* INSERT REMINDER ONLY ONCE PER DAY */
if ($reminder_title !== "") {

    $check = $conn->prepare("
        SELECT notification_id
        FROM notifications
        WHERE patient_id = ?
          AND title = ?
          AND DATE(created_at) = ?
        LIMIT 1
    ");

    $check->bind_param(
        "iss",
        $patient_id,
        $reminder_title,
        $current_date
    );

    $check->execute();

    $existing = $check->get_result()->num_rows;
    $check->close();

    if ($existing === 0) {

        $insert = $conn->prepare("
            INSERT INTO notifications
                (patient_id, title, message, status)
            VALUES (?, ?, ?, 'Unread')
        ");

        $insert->bind_param(
            "iss",
            $patient_id,
            $reminder_title,
            $reminder_message
        );

        $insert->execute();
        $insert->close();
    }
}


/* =====================================================
   MARK PATIENT NOTIFICATIONS AS READ
   ===================================================== */

$update = $conn->prepare("
    UPDATE notifications
    SET status = 'Read'
    WHERE patient_id = ?
      AND status = 'Unread'
");

$update->bind_param("i", $patient_id);
$update->execute();
$update->close();


/* =====================================================
   GET PATIENT NOTIFICATIONS
   ===================================================== */

$query = $conn->prepare("
    SELECT *
    FROM notifications
    WHERE patient_id = ?
    ORDER BY created_at DESC
");

$query->bind_param("i", $patient_id);
$query->execute();

$notifications = $query->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Notifications | TB CareLink</title>

<link rel="icon" type="image/png" href="../images/logo.png">

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    rel="stylesheet"
>

<style>

body {
    background: #f4f6f9;
    font-family: Arial, sans-serif;
}

.sidebar {
    min-height: 100vh;
    background: #198754;
}

.sidebar a {
    display: block;
    color: white;
    padding: 15px;
    text-decoration: none;
    transition: .2s;
}

.sidebar a:hover {
    background: #157347;
}

.logo {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: white;
    padding: 3px;
    object-fit: contain;
}

.card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,.08);
}

.notification-title {
    font-weight: 700;
    color: #263445;
}

.notification-message {
    color: #596675;
    line-height: 1.6;
}

.notification-date {
    font-size: 12px;
    color: #89939e;
}

.page-heading {
    font-weight: 700;
    color: #263445;
}

</style>

</head>

<body>

<div class="container-fluid">

<div class="row">

<!-- SIDEBAR -->

<div class="col-md-3 col-lg-2 sidebar text-center text-white">

    <div class="py-4">

        <img
            src="../images/logo.png"
            class="logo"
            alt="TB CareLink Logo"
        >

        <h5 class="mt-3">TB CareLink</h5>

        <small>TB Patient Portal</small>

    </div>

    <a href="patient_dashboard.php">🏠 Dashboard</a>

    <a href="patient_profile.php">👤 My Profile</a>

    <a href="patient_medications.php">💉 Medications</a>

    <a href="patient_followups.php">📅 Follow-up Schedule</a>

    <a href="patient_notifications.php">🔔 Notifications</a>

    <a href="patient_password.php">🔒 Change Password</a>

    <a href="../logout.php">🚪 Logout</a>

</div>


<!-- MAIN CONTENT -->

<div class="col-md-9 col-lg-10 p-4">

    <h2 class="page-heading">🔔 Notifications</h2>

    <p class="text-muted">
        Hello,
        <strong><?= htmlspecialchars($fullname) ?></strong>
    </p>

    <hr>


    <?php if ($notifications->num_rows > 0): ?>

        <?php while ($row = $notifications->fetch_assoc()): ?>

            <div class="card mb-3">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">

                        <h5 class="notification-title mb-2">

                            <?= htmlspecialchars($row['title']) ?>

                        </h5>

                        <span class="badge bg-success">
                            <i class="bi bi-check-circle-fill"></i>
                            Read
                        </span>

                    </div>

                    <p class="notification-message mb-3">

                        <?= nl2br(htmlspecialchars($row['message'])) ?>

                    </p>

                    <small class="notification-date">

                        <i class="bi bi-clock"></i>

                        <?= date(
                            "F d, Y h:i A",
                            strtotime($row['created_at'])
                        ) ?>

                    </small>

                </div>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="alert alert-info">

            No notifications available.

        </div>

    <?php endif; ?>

</div>

</div>

</div>

</body>
</html>

<?php
$query->close();
?>
```