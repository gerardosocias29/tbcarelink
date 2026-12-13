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

$query = mysqli_query($conn, "
    SELECT
        patient_id,
        patient_code,
        first_name,
        middle_name,
        last_name,
        sex,
        birthdate,
        age,
        address,
        barangay,
        contact_number,
        tb_classification,
        diagnosis_date,
        treatment_start,
        treatment_end,
        treatment_status
    FROM patients
    WHERE patient_id = $patient_id
    LIMIT 1
");

if (!$query || mysqli_num_rows($query) == 0) {
    echo json_encode([
        "success" => false,
        "message" => "Patient record not found."
    ]);
    exit();
}

$patient = mysqli_fetch_assoc($query);

echo json_encode([
    "success" => true,
    "patient" => $patient
]);
?>