<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: POST, OPTIONS");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit();
}

function respond($data, $status = 200)
{
    http_response_code($status);
    echo json_encode($data);
    exit();
}

try {
    require_once __DIR__ . "/../tbcarelink/includes/connection.php";

    $data = json_decode(file_get_contents("php://input"), true);

    if (!is_array($data)) {
        respond([
            "success" => false,
            "message" => "Invalid request data."
        ], 400);
    }

    $username = trim((string)($data["username"] ?? ""));
    $password = (string)($data["password"] ?? "");

    if ($username === "" || trim($password) === "") {
        respond([
            "success" => false,
            "message" => "Username and password are required."
        ], 400);
    }

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, fullname, username, password, role, patient_id
         FROM users
         WHERE username = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if (!$user) {
        respond([
            "success" => false,
            "message" => "Invalid username or password."
        ], 401);
    }

    $storedPassword = (string)$user["password"];

    // Supports passwords stored as hashes or as plain text in the current database.
    $passwordIsValid =
        password_verify($password, $storedPassword) ||
        hash_equals($storedPassword, $password);

    if (!$passwordIsValid) {
        respond([
            "success" => false,
            "message" => "Invalid username or password."
        ], 401);
    }

    if ($user["role"] !== "TB Patient") {
        respond([
            "success" => false,
            "message" => "This app is for TB Patients only."
        ], 403);
    }

    if (empty($user["patient_id"])) {
        respond([
            "success" => false,
            "message" => "Your account is not linked to a patient record."
        ], 403);
    }

    // Return the token to the app, but store only its SHA-256 hash in the database.
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash("sha256", $token);
    $expiresAt = date("Y-m-d H:i:s", strtotime("+30 days"));
    $userId = (int)$user["id"];

    $tokenStmt = mysqli_prepare(
        $conn,
        "INSERT INTO patient_api_tokens
            (user_id, token_hash, expires_at, created_at)
         VALUES (?, ?, ?, NOW())"
    );

    mysqli_stmt_bind_param(
        $tokenStmt,
        "iss",
        $userId,
        $tokenHash,
        $expiresAt
    );

    mysqli_stmt_execute($tokenStmt);

    respond([
        "success" => true,
        "message" => "Login successful.",
        "token" => $token,
        "user" => [
            "id" => $user["id"],
            "fullname" => $user["fullname"],
            "username" => $user["username"],
            "patient_id" => $user["patient_id"]
        ]
    ]);

} catch (Throwable $e) {
    error_log("TB CareLink login API error: " . $e->getMessage());

    respond([
        "success" => false,
        "message" => "A server error occurred. Check the XAMPP Apache error log."
    ], 500);
}
?>