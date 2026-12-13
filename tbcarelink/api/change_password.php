<?php

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");

include("../includes/connection.php");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit();
}

$data = json_decode(file_get_contents("php://input"), true);

$patient_id = isset($data['patient_id'])
    ? (int)$data['patient_id']
    : 0;

$current_password = $data['current_password'] ?? '';
$new_password = $data['new_password'] ?? '';
$confirm_password = $data['confirm_password'] ?? '';

if (
    $patient_id <= 0 ||
    $current_password === '' ||
    $new_password === '' ||
    $confirm_password === ''
) {
    echo json_encode([
        "success" => false,
        "message" => "Please complete all fields."
    ]);
    exit();
}

if ($new_password !== $confirm_password) {
    echo json_encode([
        "success" => false,
        "message" => "New passwords do not match."
    ]);
    exit();
}

if (strlen($new_password) < 8) {
    echo json_encode([
        "success" => false,
        "message" => "New password must contain at least 8 characters."
    ]);
    exit();
}

/* Find account connected to patient */

$stmt = mysqli_prepare($conn, "
    SELECT id, password
    FROM users
    WHERE patient_id = ?
    LIMIT 1
");

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $patient_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (!$result || mysqli_num_rows($result) === 0) {

    echo json_encode([
        "success" => false,
        "message" => "Patient account not found."
    ]);

    exit();
}

$user = mysqli_fetch_assoc($result);


/* Check current password */

if (!password_verify(
    $current_password,
    $user['password']
)) {

    echo json_encode([
        "success" => false,
        "message" => "Current password is incorrect."
    ]);

    exit();
}


/* Create secure password hash */

$newHash = password_hash(
    $new_password,
    PASSWORD_DEFAULT
);


/* Update account */

$update = mysqli_prepare($conn, "
    UPDATE users
    SET password = ?
    WHERE id = ?
");

mysqli_stmt_bind_param(
    $update,
    "si",
    $newHash,
    $user['id']
);

if (mysqli_stmt_execute($update)) {

    echo json_encode([
        "success" => true,
        "message" => "Password changed successfully."
    ]);

} else {

    echo json_encode([
        "success" => false,
        "message" => "Unable to change password."
    ]);
}

?>