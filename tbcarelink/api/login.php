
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
        "message" => "POST method required."
    ]);
    exit;
}

require_once "../includes/connection.php";

$data = json_decode(file_get_contents("php://input"), true);
if (!is_array($data)) {
    $data = [];
}

$username = trim($_POST["username"] ?? ($data["username"] ?? ""));
$password = $_POST["password"] ?? ($data["password"] ?? "");

if ($username === "" || $password === "") {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Username and password are required."
    ]);
    exit;
}

// Fetch the account without putting the password in SQL.
$stmt = $conn->prepare("
    SELECT id, fullname, username, role, patient_id, password
    FROM users
    WHERE username = ?
    LIMIT 1
");

$stmt->bind_param("s", $username);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Supports existing legacy passwords and hashed passwords.
// Legacy password migration should be completed separately.
$validPassword = false;

if ($user) {
    $storedPassword = $user["password"];

    $passwordInfo = password_get_info($storedPassword);

    if ($passwordInfo["algo"] !== null) {
        $validPassword = password_verify(
            $password,
            $storedPassword
        );
    } else {
        $validPassword = hash_equals(
            (string) $storedPassword,
            (string) $password
        );
    }
}

if (!$user || !$validPassword) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Invalid username or password."
    ]);
    exit;
}

if ($user["role"] !== "TB Patient") {
    http_response_code(403);
    echo json_encode([
        "success" => false,
        "message" => "This app is for TB Patients only."
    ]);
    exit;
}

if (empty($user["patient_id"])) {
    http_response_code(403);
    echo json_encode([
        "success" => false,
        "message" => "Patient account is not linked."
    ]);
    exit;
}

// Generate a cryptographically secure API token.
$apiToken = bin2hex(random_bytes(32));

// Store only the token hash in MySQL.
$tokenHash = hash("sha256", $apiToken);

// Token expires after 7 days.
$expiresAt = date(
    "Y-m-d H:i:s",
    time() + (7 * 24 * 60 * 60)
);

$tokenStmt = $conn->prepare("
    INSERT INTO patient_api_tokens
        (user_id, token_hash, expires_at)
    VALUES (?, ?, ?)
");

$tokenStmt->bind_param(
    "iss",
    $user["id"],
    $tokenHash,
    $expiresAt
);

if (!$tokenStmt->execute()) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to create login session."
    ]);
    exit;
}

$tokenStmt->close();

echo json_encode([
    "success" => true,
    "message" => "Login successful.",
    "token" => $apiToken,
    "user" => [
        "id" => $user["id"],
        "fullname" => $user["fullname"],
        "username" => $user["username"],
        "patient_id" => $user["patient_id"]
    ]
]);
?>
