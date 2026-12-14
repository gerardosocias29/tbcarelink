<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit();
}

require_once "../includes/connection.php";
require_once "../includes/clinical_helpers.php";
ensureClinicalTables($conn);
date_default_timezone_set("Asia/Manila");

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    $patientId = isset($_GET["patient_id"]) ? (int) $_GET["patient_id"] : 0;
    $logDate = trim($_GET["date"] ?? date("Y-m-d"));

    if ($patientId <= 0) {
        echo json_encode(["success" => false, "message" => "Invalid patient ID."]);
        exit();
    }

    // Load prescribed medicines from the patient's latest treatment_medications
    $latestStmt = $conn->prepare("
        SELECT treatment_id
        FROM treatments
        WHERE patient_id = ?
        ORDER BY visit_date DESC, treatment_id DESC
        LIMIT 1
    ");
    $latestStmt->bind_param("i", $patientId);
    $latestStmt->execute();
    $latestRow = $latestStmt->get_result()->fetch_assoc();
    $latestStmt->close();

    $prescribed = [];
    if ($latestRow) {
        $tid = (int) $latestRow["treatment_id"];
        $mStmt = $conn->prepare("
            SELECT medicine_name, dosage, phase
            FROM treatment_medications
            WHERE treatment_id = ?
            ORDER BY id ASC
        ");
        $mStmt->bind_param("i", $tid);
        $mStmt->execute();
        $mRes = $mStmt->get_result();
        while ($m = $mRes->fetch_assoc()) {
            $prescribed[] = $m;
        }
        $mStmt->close();
    }

    // Fallback to standard TB-DOTS sample regimen if no structured checklist yet
    if (empty($prescribed)) {
        $std = getStandardTbMedicines();
        $prescribed[] = [
            "medicine_name" => $std[0]["name"],
            "dosage" => $std[0]["sample_dosage"],
            "phase" => $std[0]["phase"],
        ];
        $prescribed[] = [
            "medicine_name" => $std[6]["name"],
            "dosage" => $std[6]["sample_dosage"],
            "phase" => $std[6]["phase"],
        ];
    }

    // Fetch today's logs
    $logStmt = $conn->prepare("
        SELECT medicine_name, taken, taken_at, notes
        FROM daily_medication_logs
        WHERE patient_id = ? AND log_date = ?
    ");
    $logStmt->bind_param("is", $patientId, $logDate);
    $logStmt->execute();
    $logRes = $logStmt->get_result();
    $loggedMap = [];
    while ($l = $logRes->fetch_assoc()) {
        $loggedMap[$l["medicine_name"]] = $l;
    }
    $logStmt->close();

    $checklist = [];
    foreach ($prescribed as $item) {
        $name = $item["medicine_name"];
        $log = $loggedMap[$name] ?? null;
        $checklist[] = [
            "medicine_name" => $name,
            "dosage" => $item["dosage"] ?? "",
            "phase" => $item["phase"] ?? "",
            "taken" => $log ? ((int) $log["taken"] === 1) : false,
            "taken_at" => $log["taken_at"] ?? null,
            "notes" => $log["notes"] ?? "",
        ];
    }

    // Fetch recent 14 days history
    $histStmt = $conn->prepare("
        SELECT log_date, medicine_name, dosage, taken, taken_at, notes
        FROM daily_medication_logs
        WHERE patient_id = ?
        ORDER BY log_date DESC, id DESC
        LIMIT 30
    ");
    $histStmt->bind_param("i", $patientId);
    $histStmt->execute();
    $history = $histStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $histStmt->close();

    echo json_encode([
        "success" => true,
        "date" => $logDate,
        "checklist" => $checklist,
        "history" => $history,
    ]);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $data = json_decode(file_get_contents("php://input"), true);
    $patientId = (int) ($data["patient_id"] ?? 0);
    $logDate = trim($data["log_date"] ?? date("Y-m-d"));
    $medicineName = trim($data["medicine_name"] ?? "");
    $dosage = trim($data["dosage"] ?? "");
    $taken = !empty($data["taken"]) ? 1 : 0;
    $notes = trim($data["notes"] ?? "");

    if ($patientId <= 0 || $medicineName === "") {
        echo json_encode(["success" => false, "message" => "Missing patient_id or medicine_name."]);
        exit();
    }

    $takenAt = $taken ? date("Y-m-d H:i:s") : null;

    $stmt = $conn->prepare("
        INSERT INTO daily_medication_logs
            (patient_id, log_date, medicine_name, dosage, taken, taken_at, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            dosage = VALUES(dosage),
            taken = VALUES(taken),
            taken_at = VALUES(taken_at),
            notes = VALUES(notes)
    ");
    $stmt->bind_param("isssiss", $patientId, $logDate, $medicineName, $dosage, $taken, $takenAt, $notes);

    if ($stmt->execute()) {
        echo json_encode([
            "success" => true,
            "message" => $taken ? "Medication marked as taken." : "Medication unmarked.",
            "taken_at" => $takenAt,
        ]);
    } else {
        echo json_encode(["success" => false, "message" => "Unable to save checklist entry."]);
    }
    $stmt->close();
    exit();
}

http_response_code(405);
echo json_encode(["success" => false, "message" => "Method not allowed."]);
