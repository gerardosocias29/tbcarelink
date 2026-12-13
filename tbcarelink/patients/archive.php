
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");

if (($_SESSION['role'] ?? '') !== 'Staff Nurse') {
    http_response_code(403);
    exit("Access denied. Only Staff Nurses can archive patients.");
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Invalid request method.");
}

$patient_id = filter_input(
    INPUT_POST,
    'patient_id',
    FILTER_VALIDATE_INT
);

if (!$patient_id) {
    exit("Invalid patient ID.");
}

$stmt = mysqli_prepare(
    $conn,
    "UPDATE patients
     SET status = 'Archived'
     WHERE patient_id = ?
     AND status = 'Active'"
);

mysqli_stmt_bind_param($stmt, "i", $patient_id);

if (mysqli_stmt_execute($stmt)) {
    header("Location: index.php?message=archived");
    exit();
}

echo "Error archiving patient.";
?>
