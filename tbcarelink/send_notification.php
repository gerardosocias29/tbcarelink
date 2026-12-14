```php
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== "Staff Nurse") {
    header("Location: login.php");
    exit();
}

require_once("includes/connection.php");
require_once("includes/fcm.php");

date_default_timezone_set("Asia/Manila");

if (empty($_SESSION['notification_csrf'])) {
    $_SESSION['notification_csrf'] = bin2hex(random_bytes(32));
}

$success = "";
$error = "";
$selectedPatient = "";
$title = "";
$message = "";

/* PROCESS NOTIFICATION */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $selectedPatient = $_POST['patient_id'] ?? "";
    $title = trim($_POST['title'] ?? "");
    $message = trim($_POST['message'] ?? "");
    $csrf = $_POST['csrf_token'] ?? "";

    if (!hash_equals($_SESSION['notification_csrf'], $csrf)) {
        $error = "Invalid request. Please refresh the page.";

    } elseif (
        $selectedPatient !== "ALL" &&
        (!ctype_digit((string)$selectedPatient) || (int)$selectedPatient < 1)
    ) {
        $error = "Please select a valid TB patient.";

    } elseif ($title === "" || $message === "") {
        $error = "Please complete the notification title and message.";

    } elseif (mb_strlen($title) > 255) {
        $error = "The notification title must not exceed 255 characters.";

    } elseif (mb_strlen($message) > 3000) {
        $error = "The message must not exceed 3,000 characters.";

    } else {

        if ($selectedPatient === "ALL") {

            /* SEND TO ALL ACTIVE TB PATIENTS */

            $insert = $conn->prepare("
                INSERT INTO notifications
                    (patient_id, title, message, status)
                SELECT patient_id, ?, ?, 'Unread'
                FROM patients
                WHERE status = 'Active'
            ");

            $insert->bind_param("ss", $title, $message);

            if ($insert->execute()) {

                $count = $insert->affected_rows;

                if ($count > 0) {
                    $fcmResult = fcmSendToAllActivePatients($conn, $title, $message, [
                        'type' => 'clinic_notification',
                    ]);
                    $success = "Notification successfully sent to $count active TB patient(s)"
                        . ($fcmResult['sent'] > 0 ? " ({$fcmResult['sent']} push notification(s) delivered)." : ".");
                } else {
                    $error = "There are no active TB patients to receive this notification.";
                }

            } else {
                $error = "Unable to send notifications. Please try again.";
            }

            $insert->close();

        } else {

            /* SEND TO ONE SELECTED PATIENT */

            $patientId = (int)$selectedPatient;

            $check = $conn->prepare("
                SELECT patient_id
                FROM patients
                WHERE patient_id = ?
                  AND status = 'Active'
                LIMIT 1
            ");

            $check->bind_param("i", $patientId);
            $check->execute();

            $patientResult = $check->get_result();

            if ($patientResult->num_rows === 0) {

                $error = "The selected patient does not exist or is inactive.";

            } else {

                $insert = $conn->prepare("
                    INSERT INTO notifications
                        (patient_id, title, message, status)
                    VALUES (?, ?, ?, 'Unread')
                ");

                $insert->bind_param(
                    "iss",
                    $patientId,
                    $title,
                    $message
                );

                if ($insert->execute()) {
                    $fcmResult = fcmSendToPatient($conn, $patientId, $title, $message, [
                        'type' => 'clinic_notification',
                        'patient_id' => (string) $patientId,
                    ]);
                    $success = "Notification successfully sent to the selected patient's account"
                        . ($fcmResult['sent'] > 0 ? " ({$fcmResult['sent']} push notification(s) delivered)." : ".");
                } else {
                    $error = "Unable to send notification. Please try again.";
                }

                $insert->close();
            }

            $check->close();
        }

        if ($success !== "") {

            $selectedPatient = "";
            $title = "";
            $message = "";

            $_SESSION['notification_csrf'] = bin2hex(random_bytes(32));
        }
    }
}

/* GET ACTIVE PATIENTS */
$patients = $conn->query("
    SELECT patient_id, patient_code,
           first_name, middle_name, last_name
    FROM patients
    WHERE status = 'Active'
    ORDER BY first_name ASC, last_name ASC
");

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Send Notification | TB CareLink</title>

    <!-- TB CareLink Logo -->
    <link rel="icon" type="image/png" href="images/logo.png">

    <!-- Bootstrap CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet"
    >

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            background: #f5f7fb;
            font-family: Arial, sans-serif;
            color: #263445;
        }

        .main-content {
            margin-left: 260px;
            padding: 35px;
            min-height: 100vh;
        }

        /* BRAND HEADER */

        .brand-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 30px;
        }

        .brand-logo {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: #e7f3ef;
            color: #16845c;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 25px;
            overflow: hidden;
        }

        .brand-name {
            font-size: 21px;
            font-weight: 700;
            margin: 0;
            color: #183b32;
        }

        .brand-subtitle {
            font-size: 12px;
            color: #7b8794;
            margin: 2px 0 0;
        }

        /* PAGE HEADING */

        .page-heading {
            margin-bottom: 25px;
        }

        .page-heading h2 {
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 7px;
        }

        .page-heading p {
            color: #778391;
            margin: 0;
        }

        /* NOTIFICATION CARD */

        .notification-card {
            background: #fff;
            border: 1px solid #e8edf2;
            border-radius: 15px;
            max-width: 850px;
            box-shadow: 0 5px 20px rgba(30, 50, 70, .05);
            overflow: hidden;
        }

        .card-heading {
            padding: 23px 27px;
            border-bottom: 1px solid #edf0f3;
        }

        .card-heading h5 {
            font-size: 17px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .card-heading p {
            color: #84909c;
            font-size: 13px;
            margin: 0;
        }

        .card-body {
            padding: 27px;
        }

        /* FORM */

        .form-label {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .form-control,
        .form-select {
            border: 1px solid #dce3ea;
            border-radius: 9px;
            padding: 11px 13px;
            font-size: 14px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #26956e;
            box-shadow: 0 0 0 3px rgba(38, 149, 110, .12);
        }

        textarea {
            resize: vertical;
        }

        .form-note {
            font-size: 12px;
            color: #87929e;
            margin-top: 6px;
        }

        /* BUTTONS */

        .btn-send {
            background: #16845c;
            border: none;
            color: white;
            border-radius: 8px;
            padding: 11px 20px;
            font-weight: 600;
        }

        .btn-send:hover {
            background: #116d4b;
            color: white;
        }

        .btn-cancel {
            border-radius: 8px;
            padding: 11px 20px;
            font-weight: 600;
        }

        .alert {
            border-radius: 9px;
            font-size: 14px;
        }

        /* RESPONSIVE */

        @media (max-width: 768px) {

            .main-content {
                margin-left: 0;
                padding: 20px 15px;
            }

            .card-body,
            .card-heading {
                padding: 20px;
            }

        }

    </style>

</head>

<body>

<?php include("includes/sidebar.php"); ?>

<div class="main-content">

    <!-- TB CARELINK BRAND -->

    <div class="brand-header">

        <div class="brand-logo">
            <i class="bi bi-heart-pulse-fill"></i>
        </div>

        <div>
            <h4 class="brand-name">TB CareLink</h4>
            <p class="brand-subtitle">
                GETAFE TB-DOTS MANAGEMENT SYSTEM
            </p>
        </div>

    </div>


    <!-- PAGE HEADING -->

    <div class="page-heading">

        <h2>Send Patient Notification</h2>

        <p>
            Send important reminders and treatment updates to TB patients.
        </p>

    </div>


    <!-- NOTIFICATION FORM -->

    <div class="card notification-card">

        <div class="card-heading">

            <h5>
                <i class="bi bi-bell-fill text-success me-2"></i>
                Notification Details
            </h5>

            <p>
                Complete the information below to send a notification.
            </p>

        </div>


        <div class="card-body">

            <!-- SUCCESS MESSAGE -->

            <?php if ($success !== ""): ?>

                <div class="alert alert-success">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?= htmlspecialchars($success) ?>
                </div>

            <?php endif; ?>


            <!-- ERROR MESSAGE -->

            <?php if ($error !== ""): ?>

                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-circle-fill me-2"></i>
                    <?= htmlspecialchars($error) ?>
                </div>

            <?php endif; ?>


            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['notification_csrf']) ?>"
                >


                <!-- SELECT PATIENT -->

                <div class="mb-4">

                    <label class="form-label">
                        Select TB Patient
                    </label>

                    <!-- SEARCH PATIENT -->

                    <input
                        type="text"
                        id="patientSearch"
                        class="form-control mb-2"
                        placeholder="Search patient by name or patient code..."
                    >

                    <!-- PATIENT DROPDOWN -->

                    <select
                        name="patient_id"
                        id="patientSelect"
                        class="form-select"
                        required
                    >

                        <option value="">
                            -- Choose a patient --
                        </option>

                        <option value="ALL">
                            ALL ACTIVE TB PATIENTS
                        </option>

                        <?php if ($patients): ?>

                            <?php while ($patient = $patients->fetch_assoc()): ?>

                                <?php

                                $patientName = trim(
                                    $patient['first_name'] . " " .
                                    ($patient['middle_name'] ?? '') . " " .
                                    $patient['last_name']
                                );

                                ?>

                                <option
                                    value="<?= (int)$patient['patient_id'] ?>"
                                    <?= ((string)$selectedPatient === (string)$patient['patient_id']) ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars(
                                        $patient['patient_code'] . " - " . $patientName
                                    ) ?>
                                </option>

                            <?php endwhile; ?>

                        <?php endif; ?>

                    </select>

                    <div class="form-note">
                        Choose one patient or select ALL ACTIVE TB PATIENTS
                        to send the same notification to everyone.
                    </div>

                </div>


                <!-- NOTIFICATION TITLE -->

                <div class="mb-4">

                    <label class="form-label">
                        Notification Title
                    </label>

                    <input
                        type="text"
                        name="title"
                        class="form-control"
                        maxlength="255"
                        placeholder="Example: Follow-up Appointment Reminder"
                        value="<?= htmlspecialchars($title) ?>"
                        required
                    >

                </div>


                <!-- NOTIFICATION MESSAGE -->

                <div class="mb-4">

                    <label class="form-label">
                        Notification Message
                    </label>

                    <textarea
                        name="message"
                        class="form-control"
                        rows="5"
                        maxlength="3000"
                        placeholder="Write the reminder or important update here..."
                        required
                    ><?= htmlspecialchars($message) ?></textarea>

                    <div class="form-note">
                        Maximum of 3,000 characters.
                    </div>

                </div>


                <hr class="my-4">


                <!-- ACTION BUTTONS -->

                <div class="d-flex gap-2 flex-wrap">

                    <button type="submit" class="btn btn-send">

                        <i class="bi bi-send-fill me-2"></i>
                        Send Notification

                    </button>

                    <a
                        href="staff_dashboard.php"
                        class="btn btn-light btn-cancel border"
                    >
                        Cancel
                    </a>

                </div>

            </form>

        </div>

    </div>


    <!-- FOOTER -->

    <p class="text-muted mt-4" style="font-size:12px;">
        TB CareLink | Getafe TB-DOTS Management System
    </p>

</div>


<!-- PATIENT SEARCH SCRIPT -->

<script>

const patientSearch = document.getElementById("patientSearch");
const patientSelect = document.getElementById("patientSelect");

patientSearch.addEventListener("input", function () {

    const searchValue = this.value.toLowerCase();

    Array.from(patientSelect.options).forEach(function(option, index) {

        if (index === 0 || option.value === "ALL") {
            option.hidden = false;
            return;
        }

        option.hidden = !option.text.toLowerCase().includes(searchValue);

    });

    if (
        patientSelect.selectedOptions.length &&
        patientSelect.selectedOptions[0].hidden
    ) {
        patientSelect.value = "";
    }

});

</script>

</body>
</html>
```