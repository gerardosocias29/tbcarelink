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

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    $patientId = isset($_GET["patient_id"]) ? (int) $_GET["patient_id"] : 0;
    if ($patientId <= 0) {
        echo json_encode(["success" => false, "message" => "Invalid patient ID."]);
        exit();
    }

    $stmt = $conn->prepare("
        SELECT id, doc_type, title, file_path, mime_type, uploaded_by, notes, created_at
        FROM patient_documents
        WHERE patient_id = ?
        ORDER BY created_at DESC
    ");
    $stmt->bind_param("i", $patientId);
    $stmt->execute();
    $documents = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Also list any completed treatments eligible for a Medical Certificate
    $certStmt = $conn->prepare("
        SELECT
            t.treatment_id,
            t.visit_date,
            t.weight,
            t.medicines_given,
            t.remarks,
            t.treatment_status,
            p.patient_code,
            p.first_name,
            p.middle_name,
            p.last_name,
            p.age,
            p.sex,
            p.address,
            p.barangay,
            p.tb_classification
        FROM treatments t
        INNER JOIN patients p ON p.patient_id = t.patient_id
        WHERE t.patient_id = ? AND t.treatment_status = 'Completed'
        ORDER BY t.visit_date DESC
    ");
    $certStmt->bind_param("i", $patientId);
    $certStmt->execute();
    $certificates = $certStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $certStmt->close();

    echo json_encode([
        "success" => true,
        "documents" => $documents,
        "certificates" => $certificates,
    ]);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $uploadDir = dirname(__DIR__) . "/uploads/documents";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $allowedExt = ["jpg", "jpeg", "png", "webp", "pdf"];
    $patientId = 0;
    $docType = "Scanned Document";
    $title = "";
    $notes = "";
    $relPath = "";
    $mime = "application/octet-stream";

    if (!empty($_FILES["file"])) {
        $patientId = (int) ($_POST["patient_id"] ?? 0);
        $docType = trim($_POST["doc_type"] ?? "Scanned Document");
        $title = trim($_POST["title"] ?? "");
        $notes = trim($_POST["notes"] ?? "");
        $file = $_FILES["file"];

        if ($patientId <= 0 || $file["error"] !== UPLOAD_ERR_OK) {
            echo json_encode(["success" => false, "message" => "Invalid patient or uploaded file."]);
            exit();
        }

        $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExt, true)) {
            echo json_encode(["success" => false, "message" => "Only JPG, PNG, WEBP, or PDF files are allowed."]);
            exit();
        }

        $filename = "doc_" . $patientId . "_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;
        $destPath = $uploadDir . "/" . $filename;
        if (!move_uploaded_file($file["tmp_name"], $destPath)) {
            echo json_encode(["success" => false, "message" => "Failed to save uploaded document."]);
            exit();
        }

        $relPath = "uploads/documents/" . $filename;
        $mime = $file["type"] ?: $mime;
        if ($title === "") {
            $title = $file["name"];
        }
    } else {
        $data = json_decode(file_get_contents("php://input"), true);
        $patientId = (int) ($data["patient_id"] ?? 0);
        $docType = trim($data["doc_type"] ?? "Scanned Document");
        $title = trim($data["title"] ?? "");
        $notes = trim($data["notes"] ?? "");
        $fileBase64 = (string) ($data["file_base64"] ?? "");
        $fileName = (string) ($data["file_name"] ?? "scan.jpg");
        $mime = trim($data["mime_type"] ?? "image/jpeg");

        if ($patientId <= 0 || $fileBase64 === "") {
            echo json_encode(["success" => false, "message" => "Missing patient_id or document data."]);
            exit();
        }

        if (strpos($fileBase64, ",") !== false) {
            $fileBase64 = explode(",", $fileBase64, 2)[1];
        }

        $decoded = base64_decode($fileBase64, true);
        if ($decoded === false) {
            echo json_encode(["success" => false, "message" => "Invalid base64 document data."]);
            exit();
        }

        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExt, true)) {
            $ext = (strpos($mime, "pdf") !== false) ? "pdf" : "jpg";
        }

        $filename = "doc_" . $patientId . "_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;
        $destPath = $uploadDir . "/" . $filename;
        if (file_put_contents($destPath, $decoded) === false) {
            echo json_encode(["success" => false, "message" => "Unable to write document file."]);
            exit();
        }

        $relPath = "uploads/documents/" . $filename;
        if ($title === "") {
            $title = $fileName;
        }
    }

    $uploadedBy = "Patient";
    $stmt = $conn->prepare("
        INSERT INTO patient_documents
            (patient_id, doc_type, title, file_path, mime_type, uploaded_by, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("issssss", $patientId, $docType, $title, $relPath, $mime, $uploadedBy, $notes);

    if ($stmt->execute()) {
        echo json_encode([
            "success" => true,
            "message" => "Document attached successfully.",
            "file_path" => $relPath,
        ]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to save document metadata."]);
    }
    $stmt->close();
    exit();
}

http_response_code(405);
echo json_encode(["success" => false, "message" => "Method not allowed."]);
