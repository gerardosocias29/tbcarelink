<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit();
}

require_once "../includes/connection.php";
require_once "../includes/clinical_helpers.php";
ensureClinicalTables($conn);

$patientId = isset($_GET["patient_id"]) ? (int) $_GET["patient_id"] : 0;
if ($patientId <= 0) {
    echo json_encode(["success" => false, "message" => "Invalid patient ID."]);
    exit();
}

$tStmt = $conn->prepare("
    SELECT treatment_id, visit_date, weight, medicines_given, remarks, next_visit, treatment_status
    FROM treatments
    WHERE patient_id = ?
    ORDER BY visit_date DESC, treatment_id DESC
");
$tStmt->bind_param("i", $patientId);
$tStmt->execute();
$visits = $tStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$tStmt->close();

foreach ($visits as &$visit) {
    $tid = (int) $visit["treatment_id"];
    $mStmt = $conn->prepare("
        SELECT medicine_name, dosage, phase
        FROM treatment_medications
        WHERE treatment_id = ?
        ORDER BY id ASC
    ");
    $mStmt->bind_param("i", $tid);
    $mStmt->execute();
    $visit["medications"] = $mStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $mStmt->close();
}
unset($visit);

$sStmt = $conn->prepare("
    SELECT id, month_number, phase, scheduled_date, regimen, status, notes
    FROM treatment_schedule
    WHERE patient_id = ?
    ORDER BY month_number ASC
");
$sStmt->bind_param("i", $patientId);
$sStmt->execute();
$schedule = $sStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$sStmt->close();

echo json_encode([
    "success" => true,
    "visits" => $visits,
    "schedule" => $schedule,
]);
