<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (($_SESSION['role'] ?? '') !== "Staff Nurse") {
    header("Location: login.php");
    exit();
}

include("includes/connection.php");

$allowedStatuses = ["Ongoing", "Completed"];
$status = trim($_GET['status'] ?? '');

if (!in_array($status, $allowedStatuses, true)) {
    header("Location: staff_dashboard.php");
    exit();
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT patient_id, patient_code, first_name, middle_name, last_name,
            sex, barangay, treatment_status
     FROM patients
     WHERE status = 'Active' AND treatment_status = ?
     ORDER BY patient_id DESC"
);

mysqli_stmt_bind_param($stmt, "s", $status);
mysqli_stmt_execute($stmt);
$patients = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?php echo htmlspecialchars($status); ?> Patients | TB CareLink</title>

    <link rel="icon" type="image/png" href="images/logo.png">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>
        body {
            background: #f4f6f9;
            font-family: Arial, sans-serif;
        }

        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .1);
        }
    </style>
</head>

<body>

<?php include("includes/sidebar.php"); ?>

<div class="main-content">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>
                <?php echo $status === "Ongoing" ? "🟢" : "✅"; ?>
                <?php echo htmlspecialchars($status); ?> Patients
            </h2>
            <p class="text-muted mb-0">
                Patients with active records and this treatment status.
            </p>
        </div>

        <a href="staff_dashboard.php" class="btn btn-secondary">
            Back to Dashboard
        </a>
    </div>

    <div class="card p-4">
        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead class="table-success">
                    <tr>
                        <th>Patient Code</th>
                        <th>Patient Name</th>
                        <th>Sex</th>
                        <th>Barangay</th>
                        <th>Treatment Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (mysqli_num_rows($patients) > 0) { ?>

                    <?php while ($row = mysqli_fetch_assoc($patients)) {
                        $name = trim(
                            $row['first_name'] . " " .
                            ($row['middle_name'] ?? '') . " " .
                            $row['last_name']
                        );
                    ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars($row['patient_code']); ?>
                            </td>
                            <td><?php echo htmlspecialchars($name); ?></td>
                            <td><?php echo htmlspecialchars($row['sex']); ?></td>
                            <td><?php echo htmlspecialchars($row['barangay']); ?></td>
                            <td>
                                <span class="badge <?php echo $status === 'Ongoing' ? 'bg-success' : 'bg-warning text-dark'; ?>">
                                    <?php echo htmlspecialchars($status); ?>
                                </span>
                            </td>
                            <td>
                                <a
                                    href="patients/view.php?id=<?php echo (int)$row['patient_id']; ?>"
                                    class="btn btn-primary btn-sm"
                                >
                                    View Patient
                                </a>
                            </td>
                        </tr>
                    <?php } ?>

                <?php } else { ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted">
                            No active patients found with this status.
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

</body>
</html>