<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");

$role = $_SESSION['role'] ?? '';

$result = mysqli_query($conn, "
    SELECT
        treatments.*,
        patients.patient_code,
        patients.first_name,
        patients.last_name
    FROM treatments
    INNER JOIN patients
        ON treatments.patient_id = patients.patient_id
    WHERE treatments.archive_status = 'Active'
    ORDER BY treatments.visit_date DESC
");
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>TB CareLink - Treatment Monitoring</title>

    <link rel="icon" type="image/png" href="../images/logo.png">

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

<body>

<!-- Reusable Sidebar -->
<?php include("../includes/sidebar.php"); ?>


<!-- Main Content -->
<div class="main-content">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2 class="page-title">
                💊 Treatment Monitoring
            </h2>

            <p class="text-muted mb-0">
                View and monitor TB patient treatment records.
            </p>

        </div>


        <!-- Only Staff Nurse can add treatment -->
        <?php if ($role === "Staff Nurse") { ?>

            <a href="add_treatment.php"
               class="btn btn-success">

                ➕ Add Treatment

            </a>

        <?php } ?>

    </div>


    <div class="card p-4">

        <div class="table-responsive">

            <table class="table table-bordered table-hover align-middle">

                <thead class="table-success">

                    <tr>

                        <th>ID</th>

                        <th>Patient Code</th>

                        <th>Patient Name</th>

                        <th>Visit Date</th>

                        <th>Medicine</th>

                        <th>Status</th>

                        <th>Action</th>

                    </tr>

                </thead>

                <tbody>

                <?php if (mysqli_num_rows($result) > 0) { ?>

                    <?php while ($row = mysqli_fetch_assoc($result)) { ?>

                        <tr>

                            <td>
                                <?php echo $row['treatment_id']; ?>
                            </td>


                            <td>
                                <?php echo htmlspecialchars($row['patient_code']); ?>
                            </td>


                            <td>

                                <?php
                                echo htmlspecialchars(
                                    $row['first_name'] . " " .
                                    $row['last_name']
                                );
                                ?>

                            </td>


                            <td>
                                <?php echo htmlspecialchars($row['visit_date']); ?>
                            </td>


                            <td>
                                <?php echo htmlspecialchars($row['medicines_given']); ?>
                            </td>


                            <td>

                                <?php

                                $status = $row['treatment_status'];

                                if ($status === "Ongoing") {

                                    echo '<span class="badge bg-success">Ongoing</span>';

                                } elseif ($status === "Completed") {

                                    echo '<span class="badge bg-warning text-dark">Completed</span>';

                                } elseif ($status === "Lost to Follow-up") {

                                    echo '<span class="badge bg-danger">Lost to Follow-up</span>';

                                } elseif ($status === "Transferred") {

                                    echo '<span class="badge bg-info text-dark">Transferred</span>';

                                } else {

                                    echo htmlspecialchars($status);

                                }

                                ?>

                            </td>


                            <td>

                                <!-- Administrator and Staff Nurse can View -->

                                <a
                                    href="view.php?id=<?php echo $row['treatment_id']; ?>"
                                    class="btn btn-info btn-sm">

                                    View

                                </a>

                                <a
                                    href="medical_certificate.php?treatment_id=<?php echo $row['treatment_id']; ?>"
                                    class="btn btn-outline-success btn-sm">
                                    📜 Certificate
                                </a>


                                <!-- Only Staff Nurse can Edit/Delete -->

                                <?php if ($role === "Staff Nurse") { ?>

                                    <a
                                        href="edit_treatment.php?id=<?php echo $row['treatment_id']; ?>"
                                        class="btn btn-warning btn-sm">

                                        Edit

                                    </a>


                                   <a 
    href="archive.php?id=<?php echo $row['treatment_id']; ?>" 
    class="btn btn-danger btn-sm" 
    onclick="return confirm('Are you sure you want to archive this treatment record?');">

    Archive
</a>

                                <?php } ?>

                            </td>

                        </tr>

                    <?php } ?>


                <?php } else { ?>

                    <tr>

                        <td colspan="7"
                            class="text-center text-muted">

                            No treatment records found.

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