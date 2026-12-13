
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");

if (($_SESSION['role'] ?? '') !== 'Administrator') {
    http_response_code(403);
    exit("Access denied. Only Administrators can restore patients.");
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
     SET status = 'Active'
     WHERE patient_id = ?
     AND status = 'Archived'"
);

mysqli_stmt_bind_param($stmt, "i", $patient_id);

if (mysqli_stmt_execute($stmt)) {
    header("Location: archived.php?message=restored");
    exit();
}

echo "Error restoring patient.";
?>
