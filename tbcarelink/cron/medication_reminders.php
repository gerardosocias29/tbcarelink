<?php

include("../includes/connection.php");
require_once("../includes/clinical_helpers.php");
require_once("../includes/fcm.php");
ensureClinicalTables($conn);

// Philippines time
date_default_timezone_set("Asia/Manila");

// Current date and time
$currentDate = date("Y-m-d");
$currentTime = date("H:i");

// Medication reminder schedule
$reminders = [
    "07:00" => "Morning Medication",
    "12:00" => "Noon Medication",
    "19:00" => "Evening Medication"
];

$force = in_array('--force', $argv ?? [], true);
$filterPatient = null;
foreach ($argv ?? [] as $arg) {
    if (strpos($arg, '--patient=') === 0) {
        $filterPatient = trim(substr($arg, 10));
    }
}

// Only continue if it is one of the scheduled times (unless --force is passed)
if (!$force && !isset($reminders[$currentTime])) {
    exit("No medication reminder scheduled at this time.\n");
}

if (isset($reminders[$currentTime])) {
    $medicationTime = $reminders[$currentTime];
} else {
    $hour = (int) date("H");
    if ($hour < 11) {
        $medicationTime = "Morning Medication";
    } elseif ($hour < 16) {
        $medicationTime = "Noon Medication";
    } else {
        $medicationTime = "Evening Medication";
    }
}

$title = "💊 Medication Reminder";

$message = "It is time to take your prescribed TB medication. "
         . "Please take your medicine according to the instructions "
         . "given by the TB-DOTS clinic.";


// Get active patients who are still undergoing treatment
$whereExtra = "";
if ($filterPatient !== null && $filterPatient !== '') {
    $esc = mysqli_real_escape_string($conn, $filterPatient);
    $whereExtra = ctype_digit($filterPatient)
        ? " AND patient_id = " . (int) $filterPatient
        : " AND patient_code = '$esc'";
}

$patientsQuery = mysqli_query($conn, "
    SELECT patient_id
    FROM patients
    WHERE status = 'Active'
    AND treatment_status = 'Ongoing'
    $whereExtra
");

if (!$patientsQuery) {
    die("Patient query failed: " . mysqli_error($conn));
}

$count = 0;

while ($patient = mysqli_fetch_assoc($patientsQuery)) {

    $patientId = (int) $patient['patient_id'];

    // Fetch patient's latest prescribed medication checklist
    $medSummary = [];
    $latestStmt = $conn->prepare("
        SELECT treatment_id
        FROM treatments
        WHERE patient_id = ?
        ORDER BY visit_date DESC, treatment_id DESC
        LIMIT 1
    ");
    if ($latestStmt) {
        $latestStmt->bind_param("i", $patientId);
        $latestStmt->execute();
        $latestRow = $latestStmt->get_result()->fetch_assoc();
        $latestStmt->close();

        if ($latestRow) {
            $tid = (int) $latestRow['treatment_id'];
            $mStmt = $conn->prepare("
                SELECT m.medicine_name, m.dosage,
                       COALESCE(d.taken, 0) AS already_taken
                FROM treatment_medications m
                LEFT JOIN daily_medication_logs d
                    ON d.patient_id = ?
                   AND d.log_date = ?
                   AND d.medicine_name = m.medicine_name
                WHERE m.treatment_id = ?
                ORDER BY m.id ASC
            ");
            if ($mStmt) {
                $mStmt->bind_param("isi", $patientId, $currentDate, $tid);
                $mStmt->execute();
                $mRes = $mStmt->get_result();
                $totalMeds = 0;
                while ($m = $mRes->fetch_assoc()) {
                    $totalMeds++;
                    if ((int) $m['already_taken'] === 0) {
                        $medSummary[] = !empty($m['dosage'])
                            ? $m['medicine_name'] . ' (' . $m['dosage'] . ')'
                            : $m['medicine_name'];
                    }
                }
                $mStmt->close();

                // Skip if patient already checked off all medicines today
                if ($totalMeds > 0 && empty($medSummary)) {
                    continue;
                }
            }
        }
    }

    if (!empty($medSummary)) {
        $message = "It is time for your $medicationTime. Please take: "
                 . implode('; ', $medSummary) . ".";
    } else {
        $message = "It is time for your $medicationTime. "
                 . "Please take your prescribed TB medication according "
                 . "to the instructions given by the TB-DOTS clinic.";
    }

    $chkStmt = $conn->prepare("
        SELECT notification_id
        FROM notifications
        WHERE patient_id = ?
          AND title = ?
          AND DATE(created_at) = ?
          AND message LIKE ?
        LIMIT 1
    ");
    $likeTime = '%' . $medicationTime . '%';
    $alreadySent = false;
    if ($chkStmt) {
        $chkStmt->bind_param("isss", $patientId, $title, $currentDate, $likeTime);
        $chkStmt->execute();
        $alreadySent = $chkStmt->get_result()->num_rows > 0;
        $chkStmt->close();
    }

    if (!$alreadySent) {
        $insStmt = $conn->prepare("
            INSERT INTO notifications (patient_id, title, message, status, created_at)
            VALUES (?, ?, ?, 'Unread', NOW())
        ");
        if ($insStmt) {
            $insStmt->bind_param("iss", $patientId, $title, $message);
            if ($insStmt->execute()) {
                $count++;
                fcmSendToPatient($conn, $patientId, $title, $message, [
                    'type' => 'medication_reminder',
                    'patient_id' => (string) $patientId,
                ]);
            }
            $insStmt->close();
        }
    }
}

echo "$count medication reminder(s) created.";

?>