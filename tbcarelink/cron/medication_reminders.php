<?php

include("../includes/connection.php");
require_once("../includes/fcm.php");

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

// Only continue if it is one of the scheduled times
if (!isset($reminders[$currentTime])) {
    exit("No medication reminder scheduled at this time.");
}

$medicationTime = $reminders[$currentTime];

$title = "💊 Medication Reminder";

$message = "It is time to take your prescribed TB medication. "
         . "Please take your medicine according to the instructions "
         . "given by the TB-DOTS clinic.";


// Get active patients who are still undergoing treatment
$patientsQuery = mysqli_query($conn, "
    SELECT patient_id
    FROM patients
    WHERE status = 'Active'
    AND treatment_status = 'Ongoing'
");

if (!$patientsQuery) {
    die("Patient query failed: " . mysqli_error($conn));
}

$count = 0;

while ($patient = mysqli_fetch_assoc($patientsQuery)) {

    $patientId = $patient['patient_id'];

    // Check if today's reminder was already created
    $checkQuery = mysqli_query($conn, "
        SELECT notification_id
        FROM notifications
        WHERE patient_id = '$patientId'
        AND title = '$title'
        AND DATE(created_at) = '$currentDate'
        AND message LIKE '%$medicationTime%'
        LIMIT 1
    ");

    /*
     * If you want the exact medication time to appear
     * in the notification, we include it below.
     */

    $message = "It is time for your $medicationTime. "
             . "Please take your prescribed TB medication according "
             . "to the instructions given by the TB-DOTS clinic.";

    // Check again using today's title + message
    $checkQuery = mysqli_query($conn, "
        SELECT notification_id
        FROM notifications
        WHERE patient_id = '$patientId'
        AND title = '$title'
        AND message = '$message'
        AND DATE(created_at) = '$currentDate'
        LIMIT 1
    ");

    // Create notification if it doesn't exist yet
    if (mysqli_num_rows($checkQuery) == 0) {

        $insertQuery = mysqli_query($conn, "
            INSERT INTO notifications
            (patient_id, title, message, status, created_at)
            VALUES
            (
                '$patientId',
                '$title',
                '$message',
                'Unread',
                NOW()
            )
        ");

        if ($insertQuery) {
            $count++;
            fcmSendToPatient($conn, (int) $patientId, $title, $message, [
                'type' => 'medication_reminder',
                'patient_id' => (string) $patientId,
            ]);
        }
    }
}

echo "$count medication reminder(s) created.";

?>