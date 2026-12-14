
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");

if (($_SESSION['role'] ?? '') !== 'Administrator') {
    http_response_code(403);
    exit("Access denied. Administrators only.");
}

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT *
    FROM patients
    WHERE status = 'Archived'
";

if ($search !== '') {
    $safeSearch = mysqli_real_escape_string($conn, $search);

    $sql .= "
        AND (
            patient_code LIKE '%$safeSearch%'
            OR first_name LIKE '%$safeSearch%'
            OR middle_name LIKE '%$safeSearch%'
            OR last_name LIKE '%$safeSearch%'
            OR barangay LIKE '%$safeSearch%'
        )
    ";
}

$sql .= "
    ORDER BY CAST(
        SUBSTRING(patient_code, 3) AS UNSIGNED
    ) ASC
";

$patients = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>Archived Patients </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>
        body {
            background: #f4f6f9;
        }

        .page-title {
            font-weight: 700;
        }

        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,.1);
        }
    </style>
</head>
<link rel="icon" type="image/png" href="<?= htmlspecialchars(appUrl('/images/logo.png'), ENT_QUOTES, 'UTF-8') ?>">

<body>

<?php include("../includes/sidebar.php"); ?>

<div class="main-content">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h2 class="page-title">
                📦 Archived Patients
            </h2>

            <p class="text-muted mb-0">
                Patients archived by the Staff Nurse are stored here.
                Only the Administrator can restore them.
            </p>
        </div>

        <a href="index.php" class="btn btn-outline-success">
            ← Active Patients
        </a>

    </div>

    <div class="card p-4">

        <form method="GET" class="row g-2 mb-4">

            <div class="col-md-10">
                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="Search archived patients..."
                    value="<?php echo htmlspecialchars($search); ?>"
                >
            </div>

            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-success">
                    🔍 Search
                </button>
            </div>

        </form>

        <div class="table-responsive">

            <table class="table table-bordered table-striped align-middle">

                <thead class="table-success">
                    <tr>
                        <th>Patient Code</th>
                        <th>Name</th>
                        <th>Sex</th>
                        <th>Barangay</th>
                        <th>Archive Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (mysqli_num_rows($patients) > 0) { ?>

                    <?php while ($row = mysqli_fetch_assoc($patients)) { ?>

                        <tr>

                            <td>
                                <?php echo htmlspecialchars($row['patient_code']); ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    trim(
                                        $row['first_name'] . " " .
                                        $row['middle_name'] . " " .
                                        $row['last_name']
                                    )
                                );
                                ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['sex']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['barangay']); ?>
                            </td>

                            <td>
                                <span class="badge bg-secondary">
                                    Archived
                                </span>
                            </td>

                            <td>
                                <form
                                    action="restore.php"
                                    method="POST"
                                    onsubmit="return confirm('Restore this patient to the active list?');"
                                >
                                    <input
                                        type="hidden"
                                        name="patient_id"
                                        value="<?php echo (int)$row['patient_id']; ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="btn btn-success btn-sm"
                                    >
                                        ↩ Restore
                                    </button>
                                </form>
                            </td>

                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="6" class="text-center text-muted">
                            No archived patients found.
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
