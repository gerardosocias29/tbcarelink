<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");

$role = $_SESSION['role'] ?? '';

$search = "";

if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
}

$sql = "
    SELECT *
    FROM patients
    WHERE status='Active'
";

if ($search !== "") {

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

$sql .= " ORDER BY CAST(SUBSTRING(patient_code, 3) AS UNSIGNED) ASC";

$patients = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <link rel="icon" type="image/png" href="<?= htmlspecialchars(appUrl('/images/logo.png'), ENT_QUOTES, 'UTF-8') ?>">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>TB Patients</title>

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

<?php include("../includes/sidebar.php"); ?>

<div class="main-content">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h2 class="page-title">
                👨‍⚕️ TB Patients
            </h2>

            <p class="text-muted mb-0">
                Manage and view registered TB patients.
            </p>
        </div>

        <?php if ($role === "Staff Nurse") { ?>

            <a href="add_patient.php"
               class="btn btn-success">

                ➕ Add Patient

            </a>

        <?php } ?>

    </div>


    <div class="card p-4">

        <form method="GET"
              class="row g-2 mb-4">

            <div class="col-md-10">

                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="Search patient code, name, or barangay..."
                    value="<?php echo htmlspecialchars($search); ?>"
                >

            </div>

            <div class="col-md-2 d-grid">

                <button
                    type="submit"
                    class="btn btn-success">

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

                        <th>Treatment Status</th>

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
                                    $row['first_name'] . " " .
                                    $row['middle_name'] . " " .
                                    $row['last_name']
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

                                <a
                                    href="view.php?id=<?php echo $row['patient_id']; ?>"
                                    class="btn btn-primary btn-sm">

                                    View

                                </a>

                                <?php if ($role === "Staff Nurse") { ?>

                                    <a
                                        href="edit_patient.php?id=<?php echo $row['patient_id']; ?>"
                                        class="btn btn-warning btn-sm">

                                        Edit

                                    </a>

                                    
<form
    action="archive.php"
    method="POST"
    class="d-inline"
    onsubmit="return confirm('Archive this patient?');"
>
    <input
        type="hidden"
        name="patient_id"
        value="<?php echo (int)$row['patient_id']; ?>"
    >

    <button type="submit" class="btn btn-danger btn-sm">
        📦 Archive
    </button>
</form>


                                <?php } ?>

                            </td>

                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>

                        <td colspan="6"
                            class="text-center text-muted">

                            No patients found.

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