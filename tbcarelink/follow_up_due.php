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

date_default_timezone_set("Asia/Manila");

$duePatients = mysqli_query($conn, "
    SELECT
        p.patient_id,
        p.patient_code,
        p.first_name,
        p.middle_name,
        p.last_name,
        t.visit_date,
        t.next_visit,
        DATEDIFF(CURDATE(), t.next_visit) AS days_overdue
    FROM patients p
    INNER JOIN treatments t
        ON t.patient_id = p.patient_id
    WHERE p.status = 'Active'
      AND t.visit_date = (
          SELECT MAX(t2.visit_date)
          FROM treatments t2
          WHERE t2.patient_id = p.patient_id
      )
      AND t.next_visit IS NOT NULL
      AND t.next_visit <= CURDATE()
      AND t.treatment_status = 'Ongoing'
    ORDER BY t.next_visit ASC
");

if (!$duePatients) {
    die("Database Error: " . htmlspecialchars(mysqli_error($conn)));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Follow-up Due | TB CareLink</title>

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

        .page-title {
            font-weight: 700;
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
            <h2 class="page-title">📅 Follow-up Due and Overdue</h2>
            <p class="text-muted mb-0">
                Patients whose scheduled follow-up is today or has passed.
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
                        <th>Last Visit</th>
                        <th>Follow-up Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (mysqli_num_rows($duePatients) > 0) { ?>

                    <?php while ($row = mysqli_fetch_assoc($duePatients)) {
                        $name = trim(
                            $row['first_name'] . " " .
                            ($row['middle_name'] ?? '') . " " .
                            $row['last_name']
                        );

                        $daysOverdue = (int)$row['days_overdue'];
                    ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars($row['patient_code']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($name); ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    date("M d, Y", strtotime($row['visit_date']))
                                );
                                ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    date("M d, Y", strtotime($row['next_visit']))
                                );
                                ?>
                            </td>

                            <td>
                                <?php if ($daysOverdue === 0) { ?>
                                    <span class="badge bg-warning text-dark">
                                        Due Today
                                    </span>
                                <?php } else { ?>
                                    <span class="badge bg-danger">
                                        <?php echo $daysOverdue; ?> day(s) overdue
                                    </span>
                                <?php } ?>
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
                            No patients currently have a due or overdue follow-up.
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