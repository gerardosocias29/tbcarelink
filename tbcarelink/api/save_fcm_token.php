
<?php
header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "POST required."
    ]);
    exit;
}

require_once "../includes/connection.php";

function respond($status, $success, $message) {
    http_response_code($status);
    echo json_encode([
        "success" => $success,
        "message" => $message
    ]);
    exit;
}

// Read the patient's login token.

$headers = function_exists("getallheaders")
    ? getallheaders()
    : [];

$authorization =
    $_SERVER["HTTP_AUTHORIZATION"] ??
    $_SERVER["REDIRECT_HTTP_AUTHORIZATION"] ??
    "";

if ($authorization === "") {
    foreach ($headers as $name => $value) {
        if (strcasecmp($name, "Authorization") === 0) {
            $authorization = $value;
            break;
        }
    }
}


if (!preg_match(
    '/^Bearer ([a-f0-9]{64})$/i',
    $authorization,
    $matches
)) {
    respond(401, false, "Authentication required.");
}

$tokenHash = hash("sha256", $matches[1]);

// Identify the patient from the authenticated token.
$stmt = $conn->prepare("
    SELECT u.patient_id
    FROM patient_api_tokens t
    INNER JOIN users u ON u.id = t.user_id
    WHERE t.token_hash = ?
      AND t.expires_at > NOW()
      AND u.role = 'TB Patient'
      AND u.patient_id IS NOT NULL
    LIMIT 1
");

$stmt->bind_param("s", $tokenHash);
$stmt->execute();

$patient = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$patient) {
    respond(401, false, "Invalid or expired login token.");
}

// Read the Firebase registration token.
$data = json_decode(
    file_get_contents("php://input"),
    true
);

$fcmToken = trim($data["fcm_token"] ?? "");

if (
    strlen($fcmToken) < 20 ||
    strlen($fcmToken) > 512
) {
    respond(400, false, "Invalid Firebase token.");
}

$patientId = (int) $patient["patient_id"];

// Save or update the device registration.
// If a device changes accounts, assign it to the
// currently authenticated patient.
$save = $conn->prepare("
    INSERT INTO patient_fcm_tokens
        (patient_id, fcm_token)
    VALUES (?, ?)
    ON DUPLICATE KEY UPDATE
        patient_id = VALUES(patient_id),
        updated_at = CURRENT_TIMESTAMP
");

$save->bind_param(
    "is",
    $patientId,
    $fcmToken
);

if (!$save->execute()) {
    error_log("Unable to save FCM token: " . $save->error);
    respond(500, false, "Unable to save device registration.");
}

$save->close();

respond(200, true, "Firebase device registered successfully.");
?>
