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
        treatment_id,
        visit_date,
        weight,
        medicines_given,
        remarks,
        next_visit,
        treatment_status
    FROM treatments
    WHERE patient_id = $patient_id
    ORDER BY visit_date DESC
");

$medications = [];

if ($query) {

    while ($row = mysqli_fetch_assoc($query)) {

        $medications[] = [
            "treatment_id" => $row['treatment_id'],
            "visit_date" => $row['visit_date'],
            "weight" => $row['weight'],
            "medicines_given" => $row['medicines_given'],
            "remarks" => $row['remarks'],
            "next_visit" => $row['next_visit'],
            "treatment_status" => $row['treatment_status']
        ];
    }
}

echo json_encode([
    "success" => true,
    "medications" => $medications
]);
?>