<?php

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET");

include("../includes/connection.php");

$patient_id = isset($_GET['patient_id'])
    ? (int) $_GET['patient_id']
    : 0;

if ($patient_id <= 0) {

    echo json_encode([
        "success" => false,
        "message" => "Invalid patient ID."
    ]);

    exit();
}


/* =========================================
   GET PATIENT INFORMATION
========================================= */

$patientQuery = mysqli_query($conn, "
    SELECT
        patient_id,
        patient_code,
        first_name,
        middle_name,
        last_name,
        treatment_status
    FROM patients
    WHERE patient_id = $patient_id
    LIMIT 1
");

if (!$patientQuery || mysqli_num_rows($patientQuery) == 0) {

    echo json_encode([
        "success" => false,
        "message" => "Patient record not found."
    ]);

    exit();
}

$patient = mysqli_fetch_assoc($patientQuery);


/* =========================================
   GET UNREAD NOTIFICATIONS
========================================= */

$notificationQuery = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM notifications
    WHERE patient_id = $patient_id
    AND status = 'Unread'
");

$notification = mysqli_fetch_assoc($notificationQuery);


/* =========================================
   GET NEXT FOLLOW-UP
========================================= */

$followupQuery = mysqli_query($conn, "
    SELECT next_visit
    FROM treatments
    WHERE patient_id = $patient_id
      AND next_visit IS NOT NULL
      AND next_visit >= CURDATE()
    ORDER BY next_visit ASC
    LIMIT 1
");

$next_visit = null;

if ($followupQuery && mysqli_num_rows($followupQuery) > 0) {

    $followup = mysqli_fetch_assoc($followupQuery);

    $next_visit = $followup['next_visit'];
}


/* =========================================
   RETURN DATA
========================================= */

echo json_encode([
    "success" => true,

    "patient" => [
        "patient_id" => $patient['patient_id'],
        "patient_code" => $patient['patient_code'],
        "fullname" => trim(
            $patient['first_name'] . " " .
            $patient['middle_name'] . " " .
            $patient['last_name']
        ),
        "treatment_status" => $patient['treatment_status']
    ],

    "notifications" => [
        "unread" => (int) $notification['total']
    ],

    "followup" => [
        "next_visit" => $next_visit
    ]
]);