<?php
header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

require_once "../includes/connection.php";

function respond($success, $message, $extra = [], $httpCode = 200)
{
    http_response_code($httpCode);

    echo json_encode(array_merge([
        "success" => $success,
        "message" => $message
    ], $extra));

    exit;
}

// Accept only GET and POST.
$method = $_SERVER["REQUEST_METHOD"];

if (!in_array($method, ["GET", "POST"], true)) {
    respond(false, "Method not allowed.", [], 405);
}

// Get the Bearer token from the Authorization header.
$headers = function_exists("getallheaders")
    ? getallheaders()
    : [];

$authorization = $headers["Authorization"]
    ?? $headers["authorization"]
    ?? ($_SERVER["HTTP_AUTHORIZATION"] ?? "");

if (!preg_match('/Bearer\s+([a-f0-9]{64})/i', $authorization, $matches)) {
    respond(false, "Authentication token is missing or invalid.", [], 401);
}

$apiToken = $matches[1];
$tokenHash = hash("sha256", $apiToken);

// Verify the token and identify the logged-in TB patient.
$authStmt = $conn->prepare("
    SELECT
        u.id AS user_id,
        u.patient_id
    FROM patient_api_tokens t
    INNER JOIN users u ON u.id = t.user_id
    WHERE t.token_hash = ?
      AND t.expires_at > NOW()
      AND u.role = 'TB Patient'
      AND u.patient_id IS NOT NULL
    LIMIT 1
");

if (!$authStmt) {
    respond(false, "Authentication error.", [], 500);
}

$authStmt->bind_param("s", $tokenHash);
$authStmt->execute();

$authResult = $authStmt->get_result();
$authenticatedUser = $authResult->fetch_assoc();

$authStmt->close();

if (!$authenticatedUser) {
    respond(false, "Your session has expired. Please log in again.", [], 401);
}

$patientId = (int) $authenticatedUser["patient_id"];

// POST: Mark only the selected notification as Read.
if ($method === "POST") {

    $data = json_decode(file_get_contents("php://input"), true);

    if (!is_array($data)) {
        respond(false, "Invalid request data.", [], 400);
    }

    $notificationId = (int) ($data["notification_id"] ?? 0);

    if ($notificationId <= 0) {
        respond(false, "Invalid notification ID.", [], 400);
    }

    $updateStmt = $conn->prepare("
        UPDATE notifications
        SET status = 'Read'
        WHERE notification_id = ?
          AND patient_id = ?
    ");

    if (!$updateStmt) {
        respond(false, "Unable to update notification.", [], 500);
    }

    $updateStmt->bind_param("ii", $notificationId, $patientId);

    if (!$updateStmt->execute()) {
        $updateStmt->close();
        respond(false, "Unable to mark notification as Read.", [], 500);
    }

    $affectedRows = $updateStmt->affected_rows;
    $updateStmt->close();

    // Confirm that the notification belongs to this patient.
    $checkStmt = $conn->prepare("
        SELECT notification_id, status
        FROM notifications
        WHERE notification_id = ?
          AND patient_id = ?
        LIMIT 1
    ");

    $checkStmt->bind_param("ii", $notificationId, $patientId);
    $checkStmt->execute();

    $checkResult = $checkStmt->get_result();
    $notification = $checkResult->fetch_assoc();

    $checkStmt->close();

    if (!$notification) {
        respond(false, "Notification not found.", [], 404);
    }

    respond(true, "Notification marked as Read.", [
        "notification_id" => $notificationId,
        "status" => $notification["status"]
    ]);
}

// GET: Retrieve notifications belonging to this patient.
$query = $conn->prepare("
    SELECT
        notification_id,
        title,
        message,
        status,
        created_at
    FROM notifications
    WHERE patient_id = ?
    ORDER BY created_at DESC
");

if (!$query) {
    respond(false, "Unable to prepare notification query.", [], 500);
}

$query->bind_param("i", $patientId);
$query->execute();

$result = $query->get_result();

$notifications = [];

while ($row = $result->fetch_assoc()) {
    $notifications[] = $row;
}

$query->close();

respond(true, "Notifications loaded successfully.", [
    "notifications" => $notifications
]);
?>