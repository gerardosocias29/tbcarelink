<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

/* Staff Nurse only */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== "Staff Nurse") {
    header("Location: login.php");
    exit();
}

include("includes/connection.php");

date_default_timezone_set("Asia/Manila");


/* =========================================================
   AUTOMATICALLY COMPLETE TREATMENTS
   If treatment_end has been reached, change Ongoing
   patients to Completed.
========================================================= */

mysqli_query($conn, "
    UPDATE patients
    SET treatment_status = 'Completed'
    WHERE treatment_end IS NOT NULL
      AND treatment_end != '0000-00-00'
      AND treatment_end <= CURDATE()
      AND treatment_status = 'Ongoing'
");


/* =========================================================
   DASHBOARD STATISTICS
========================================================= */

/* Total Active Patients */

$totalPatients = mysqli_num_rows(
    mysqli_query($conn, "
        SELECT *
        FROM patients
        WHERE status = 'Active'
    ")
);


/* Ongoing */

$ongoing = mysqli_num_rows(
    mysqli_query($conn, "
        SELECT *
        FROM patients
        WHERE treatment_status = 'Ongoing'
        AND status = 'Active'
    ")
);


/* Completed */

$completed = mysqli_num_rows(
    mysqli_query($conn, "
        SELECT *
        FROM patients
        WHERE treatment_status = 'Completed'
        AND status = 'Active'
    ")
);


/* Lost to Follow-up */

$lost = mysqli_num_rows(
    mysqli_query($conn, "
        SELECT *
        FROM patients
        WHERE treatment_status = 'Lost to Follow-up'
        AND status = 'Active'
    ")
);


/* Transferred */

$transferred = mysqli_num_rows(
    mysqli_query($conn, "
        SELECT *
        FROM patients
        WHERE treatment_status = 'Transferred'
        AND status = 'Active'
    ")
);


/* =========================================================
   FOLLOW-UP DUE
   Includes visits due today or already overdue.
========================================================= */

$followUpDueResult = mysqli_query($conn, "
    SELECT COUNT(*) AS total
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
");

$followUpDueRow = mysqli_fetch_assoc($followUpDueResult);
$followUpDue = (int)($followUpDueRow['total'] ?? 0);


/* =========================================================
   RECENT PATIENTS
========================================================= */

$recentPatients = mysqli_query($conn, "
    SELECT *
    FROM patients
    WHERE status = 'Active'
    ORDER BY patient_id DESC
    LIMIT 5
");


/* =========================================================
   UPCOMING VISITS
========================================================= */

$upcoming = mysqli_query($conn, "
    SELECT
        patients.patient_id,
        patients.patient_code,
        patients.first_name,
        patients.middle_name,
        patients.last_name,
        treatments.next_visit

    FROM treatments

    INNER JOIN patients
        ON treatments.patient_id = patients.patient_id

    WHERE treatments.next_visit IS NOT NULL
      AND treatments.next_visit >= CURDATE()
      AND treatments.treatment_status = 'Ongoing'
      AND patients.status = 'Active'

    ORDER BY treatments.next_visit ASC

    LIMIT 5
");

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>TB CareLink Staff Dashboard</title>

    <link
        rel="icon"
        type="image/png"
        href="images/logo.png"
    >

    <!-- Bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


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
            box-shadow: 0 2px 10px rgba(0,0,0,.1);
            transition: 0.3s;
        }


        .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0,0,0,.15);
        }


        .stat-card {
            min-height: 125px;
        }


        .section-title {
            font-weight: 700;
            margin-top: 30px;
            margin-bottom: 15px;
        }


        .status-number {
            font-size: 30px;
            font-weight: 700;
        }


        .table th {
            vertical-align: middle;
        }


        .table td {
            vertical-align: middle;
        }


        .dashboard-footer {
            text-align: center;
            color: #6c757d;
            font-size: 13px;
            margin-top: 40px;
            margin-bottom: 20px;
        }

    </style>

</head>


<body>


<!-- =========================================================
     REUSABLE SIDEBAR
========================================================= -->

<?php include("includes/sidebar.php"); ?>



<!-- =========================================================
     MAIN CONTENT
========================================================= -->

<div class="main-content">


    <!-- Welcome -->

    <div class="mb-4">

        <h2 class="page-title">

            Welcome,

            <?php
            echo htmlspecialchars(
                $_SESSION['fullname']
            );
            ?>

            <span class="badge bg-info text-dark">
                Staff Nurse
            </span>

        </h2>


        <p class="text-muted mb-0">

            Today:

            <?php
            echo date(
                "F d, Y | h:i A"
            );
            ?>

        </p>

    </div>



    <!-- Welcome Message -->

    <div class="alert alert-success">

        <h4>
            Welcome to TB CareLink
        </h4>

        <p class="mb-0">

            This system helps healthcare personnel manage
            TB patient records, monitor treatment progress,
            track follow-up schedules, and generate reports
            efficiently.

        </p>

    </div>



    <!-- =====================================================
         MAIN STATISTICS
    ====================================================== -->
    <!-- SEND NOTIFICATION -->
<div class="card p-3 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h5 class="mb-1">🔔 Patient Notifications</h5>
            <p class="text-muted mb-0">
                Send important reminders and updates to TB patients.
            </p>
        </div>

        <a href="send_notification.php" class="btn btn-primary mt-2">
            <i class="bi bi-send"></i> Send Notification
        </a>
    </div>
</div>

    <div class="row g-3 mt-2">


        <!-- Total Patients -->

        <div class="col-lg-3 col-md-6">

            <div class="card stat-card bg-primary text-white p-3">

                <h5>
                    👨‍⚕️ Total TB Patients
                </h5>

                <div class="status-number">
                    <?php echo $totalPatients; ?>
                </div>

            </div>

        </div>



        <!-- Ongoing -->

       <!-- Ongoing -->
<div class="col-lg-3 col-md-6">
    <a href="treatment_status.php?status=Ongoing"
       class="text-decoration-none text-dark d-block">

        <div class="card stat-card bg-success text-white p-3">
            <h5>🟢 Ongoing</h5>
            <div class="status-number"><?php echo $ongoing; ?></div>
            <small>Click to view patients</small>
        </div>

    </a>
</div>

<!-- Completed -->
<div class="col-lg-3 col-md-6">
    <a href="treatment_status.php?status=Completed"
       class="text-decoration-none text-dark d-block">

        <div class="card stat-card bg-warning text-dark p-3">
            <h5>✅ Completed</h5>
            <div class="status-number"><?php echo $completed; ?></div>
            <small>Click to view patients</small>
        </div>

    </a>
</div>



        <!-- Follow-up Due -->

     <div class="col-lg-3 col-md-6">

    <a href="follow_up_due.php"
       class="text-decoration-none text-dark d-block">

        <div class="card stat-card bg-info text-dark p-3">

            <h5>📅 Follow-up Due</h5>

            <div class="status-number">
                <?php echo $followUpDue; ?>
            </div>

            <small>Click to view due and overdue patients</small>

        </div>

    </a>

</div>



    <!-- =====================================================
         TREATMENT STATUS CHART
    ====================================================== -->

    <h4 class="section-title">
        📊 TB Treatment Statistics
    </h4>


    <div class="card p-4">

        <div class="row align-items-center">


            <!-- Doughnut Chart -->

            <div class="col-lg-7">

                <div style="height:430px;">

                    <canvas id="tbChart"></canvas>

                </div>

            </div>



            <!-- Summary -->

            <div class="col-lg-5">


                <div class="border rounded p-3 mb-3 bg-light">

                    <h6 class="text-success">
                        🟢 Ongoing Treatment
                    </h6>

                    <h2>
                        <?php echo $ongoing; ?>
                    </h2>

                    <small class="text-muted">
                        Patients currently receiving treatment
                    </small>

                </div>



                <div class="border rounded p-3 mb-3 bg-light">

                    <h6 class="text-warning">
                        🟡 Completed Treatment
                    </h6>

                    <h2>
                        <?php echo $completed; ?>
                    </h2>

                    <small class="text-muted">
                        Patients who completed treatment
                    </small>

                </div>



                <div class="border rounded p-3 mb-3 bg-light">

                    <h6 class="text-danger">
                        🔴 Lost to Follow-up
                    </h6>

                    <h2>
                        <?php echo $lost; ?>
                    </h2>

                    <small class="text-muted">
                        Patients who missed or stopped follow-up
                    </small>

                </div>



                <div class="border rounded p-3 bg-light">

                    <h6 class="text-info">
                        🔵 Transferred
                    </h6>

                    <h2>
                        <?php echo $transferred; ?>
                    </h2>

                    <small class="text-muted">
                        Patients transferred to another facility
                    </small>

                </div>

            </div>

        </div>

    </div>



    <!-- =====================================================
         RECENT PATIENTS
    ====================================================== -->

    <h4 class="section-title">
        👨‍⚕️ Recent Patients
    </h4>


    <div class="card p-4">

        <div class="table-responsive">

            <table
                class="table table-bordered table-striped align-middle"
            >

                <thead class="table-success">

                    <tr>

                        <th>
                            Patient Code
                        </th>

                        <th>
                            Patient Name
                        </th>

                        <th>
                            Treatment Status
                        </th>

                        <th>
                            Action
                        </th>

                    </tr>

                </thead>


                <tbody>


                <?php
                if (
                    $recentPatients &&
                    mysqli_num_rows($recentPatients) > 0
                ) {
                ?>


                    <?php
                    while (
                        $patient =
                        mysqli_fetch_assoc($recentPatients)
                    ) {
                    ?>


                        <tr>


                            <td>

                                <?php
                                echo htmlspecialchars(
                                    $patient['patient_code']
                                );
                                ?>

                            </td>


                            <td>

                                <?php

                                $patientName = trim(
                                    $patient['first_name']
                                    . " "
                                    . ($patient['middle_name'] ?? '')
                                    . " "
                                    . $patient['last_name']
                                );

                                echo htmlspecialchars(
                                    $patientName
                                );

                                ?>

                            </td>


                            <td>

                                <?php

                                $status =
                                    $patient['treatment_status'];

                                if ($status === "Ongoing") {

                                    echo '
                                    <span class="badge bg-success">
                                        Ongoing
                                    </span>
                                    ';

                                } elseif (
                                    $status === "Completed"
                                ) {

                                    echo '
                                    <span class="badge bg-warning text-dark">
                                        Completed
                                    </span>
                                    ';

                                } elseif (
                                    $status === "Lost to Follow-up"
                                ) {

                                    echo '
                                    <span class="badge bg-danger">
                                        Lost to Follow-up
                                    </span>
                                    ';

                                } elseif (
                                    $status === "Transferred"
                                ) {

                                    echo '
                                    <span class="badge bg-info text-dark">
                                        Transferred
                                    </span>
                                    ';

                                } else {

                                    echo htmlspecialchars(
                                        $status
                                    );
                                }

                                ?>

                            </td>


                            <td>

                                <a
                                    href="patients/view.php?id=<?php echo $patient['patient_id']; ?>"
                                    class="btn btn-primary btn-sm"
                                >
                                    View
                                </a>

                            </td>

                        </tr>


                    <?php } ?>


                <?php } else { ?>


                    <tr>

                        <td
                            colspan="4"
                            class="text-center text-muted"
                        >
                            No patients found.
                        </td>

                    </tr>


                <?php } ?>


                </tbody>

            </table>

        </div>

    </div>



    <!-- =====================================================
         UPCOMING VISITS
    ====================================================== -->

    <h4 class="section-title">
        📅 Upcoming Visits
    </h4>


    <div class="card p-4 mb-4">

        <div class="table-responsive">

            <table
                class="table table-bordered table-striped align-middle"
            >

                <thead class="table-success">

                    <tr>

                        <th>
                            Patient Code
                        </th>

                        <th>
                            Patient Name
                        </th>

                        <th>
                            Next Visit
                        </th>

                        <th>
                            Action
                        </th>

                    </tr>

                </thead>


                <tbody>


                <?php
                if (
                    $upcoming &&
                    mysqli_num_rows($upcoming) > 0
                ) {
                ?>


                    <?php
                    while (
                        $visit =
                        mysqli_fetch_assoc($upcoming)
                    ) {
                    ?>


                        <tr>


                            <td>

                                <?php
                                echo htmlspecialchars(
                                    $visit['patient_code']
                                );
                                ?>

                            </td>


                            <td>

                                <?php

                                $visitName = trim(
                                    $visit['first_name']
                                    . " "
                                    . ($visit['middle_name'] ?? '')
                                    . " "
                                    . $visit['last_name']
                                );

                                echo htmlspecialchars(
                                    $visitName
                                );

                                ?>

                            </td>


                            <td>

                                <?php

                                echo date(
                                    "F d, Y",
                                    strtotime(
                                        $visit['next_visit']
                                    )
                                );

                                ?>

                            </td>


                            <td>

                                <a
                                    href="patients/view.php?id=<?php echo $visit['patient_id']; ?>"
                                    class="btn btn-primary btn-sm"
                                >
                                    View Patient
                                </a>

                            </td>

                        </tr>


                    <?php } ?>


                <?php } else { ?>


                    <tr>

                        <td
                            colspan="4"
                            class="text-center text-muted"
                        >
                            No upcoming visits.
                        </td>

                    </tr>


                <?php } ?>


                </tbody>

            </table>

        </div>

    </div>



    <!-- Footer -->

    <div class="dashboard-footer">

        TB CareLink &copy;
        <?php echo date("Y"); ?>

        <br>

        GETAFE TB-DOTS Management System

    </div>


</div>



<!-- =========================================================
     CHART.JS
========================================================= -->

<script>

document.addEventListener(
    "DOMContentLoaded",
    function () {

        const ctx =
            document.getElementById("tbChart");

        if (!ctx) {
            return;
        }


        new Chart(
            ctx,
            {

                type: "doughnut",


                data: {

                    labels: [

                        "Ongoing",

                        "Completed",

                        "Lost to Follow-up",

                        "Transferred"

                    ],


                    datasets: [

                        {

                            data: [

                                <?php echo $ongoing; ?>,

                                <?php echo $completed; ?>,

                                <?php echo $lost; ?>,

                                <?php echo $transferred; ?>

                            ],


                            backgroundColor: [

                                "#198754",

                                "#ffc107",

                                "#dc3545",

                                "#0dcaf0"

                            ],


                            borderColor:
                                "#ffffff",


                            borderWidth:
                                3,


                            hoverOffset:
                                15

                        }

                    ]

                },


                options: {

                    responsive: true,

                    maintainAspectRatio: false,

                    cutout: "65%",


                    plugins: {

                        legend: {

                            position: "bottom",

                            labels: {

                                font: {
                                    size: 14
                                },

                                padding: 20

                            }

                        },


                        title: {

                            display: true,

                            text:
                                "Treatment Status Distribution",

                            font: {
                                size: 18
                            }

                        }

                    }

                }

            }
        );

    }
);

</script>


</body>

</html>