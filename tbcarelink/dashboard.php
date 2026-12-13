<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include("includes/connection.php");

date_default_timezone_set("Asia/Manila");

// Dashboard Statistics
$totalPatients = mysqli_num_rows(
    mysqli_query($conn, "SELECT * FROM patients")
);

$ongoing = mysqli_num_rows(
    mysqli_query($conn, "SELECT * FROM patients WHERE treatment_status='Ongoing'")
);

$completed = mysqli_num_rows(
    mysqli_query($conn, "SELECT * FROM patients WHERE treatment_status='Completed'")
);

$lost = mysqli_num_rows(
    mysqli_query($conn, "SELECT * FROM patients WHERE treatment_status='Lost to Follow-up'")
);

// Monthly TB Patient Cases
$monthlyCases = array_fill(1, 12, 0);

$monthlyQuery = mysqli_query($conn, "
    SELECT MONTH(diagnosis_date) AS month_number, COUNT(*) AS total
    FROM patients
    WHERE diagnosis_date IS NOT NULL
      AND diagnosis_date != '0000-00-00'
    GROUP BY MONTH(diagnosis_date)
    ORDER BY MONTH(diagnosis_date)
");

while ($monthRow = mysqli_fetch_assoc($monthlyQuery)) {
    $monthlyCases[(int)$monthRow['month_number']] = (int)$monthRow['total'];
}

// Recent Patients
$recentPatients = mysqli_query(
    $conn,
    "SELECT * FROM patients ORDER BY patient_id DESC LIMIT 5"
);

// Upcoming Visits
$upcoming = mysqli_query($conn, "
    SELECT
        patients.patient_code,
        patients.first_name,
        patients.last_name,
        treatments.next_visit
    FROM treatments
    INNER JOIN patients
        ON treatments.patient_id = patients.patient_id
    WHERE treatments.next_visit >= CURDATE()
    ORDER BY treatments.next_visit ASC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>TB CareLink Dashboard</title>

    <link rel="icon" type="image/png" href="images/logo1.png">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        body {
            background: #f4f6f9;
        }

        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .1);
            transition: 0.3s;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }

        .dashboard-title {
            font-weight: 700;
        }

        .section-title {
            margin-top: 25px;
            margin-bottom: 15px;
            font-weight: 700;
        }

        .quick-actions {
            margin-bottom: 25px;
        }
    </style>
</head>

<body>

<?php include("includes/sidebar.php"); ?>

<div class="main-content">

    <h2 class="dashboard-title">
        Welcome, <?php echo htmlspecialchars($_SESSION['fullname']); ?>
    </h2>

    <p class="text-muted">
        Today: <?php echo date("F d, Y | h:i A"); ?>
    </p>

    <div class="alert alert-success mt-3">
        <h4>Welcome to TB CareLink</h4>

        <p class="mb-0">
            This system helps healthcare personnel manage TB patient records,
            monitor treatment progress, and generate reports efficiently.
        </p>
    </div>

    <!-- Statistics -->
    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="card bg-primary text-white shadow-lg p-3 h-100">
                <h5>👨‍⚕️ Total TB Patients</h5>
                <h2><?php echo $totalPatients; ?></h2>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card bg-success text-white shadow-lg p-3 h-100">
                <h5>🟢 Ongoing</h5>
                <h2><?php echo $ongoing; ?></h2>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card bg-warning text-white shadow-lg p-3 h-100">
                <h5>✅ Completed</h5>
                <h2><?php echo $completed; ?></h2>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card bg-danger text-white shadow-lg p-3 h-100">
                <h5>🔴 Lost to Follow-up</h5>
                <h2><?php echo $lost; ?></h2>
            </div>
        </div>

    </div>

    <!-- Treatment Status Dashboard -->
    <div class="card shadow-sm border-0 mb-4">

        <div class="card-header bg-white">
            <h4 class="fw-bold mb-0">
                📊 TB Treatment Statistics
            </h4>

            <small class="text-muted">
                Overview of current TB patient treatment status
            </small>
        </div>

        <div class="card-body">

            <div class="row align-items-center">

                <div class="col-md-7">
                    <div style="height:500px;">
                        <canvas id="tbChart"></canvas>
                    </div>
                </div>

                <div class="col-md-5">

                    <div class="border rounded p-3 mb-3 bg-light">
                        <h6 class="text-success">
                            🟢 Ongoing Treatment
                        </h6>

                        <h3 class="fw-bold">
                            <?php echo $ongoing; ?>
                        </h3>

                        <small class="text-muted">
                            Patients currently receiving treatment
                        </small>
                    </div>

                    <div class="border rounded p-3 mb-3 bg-light">
                        <h6 class="text-warning">
                            🟡 Completed Treatment
                        </h6>

                        <h3 class="fw-bold">
                            <?php echo $completed; ?>
                        </h3>

                        <small class="text-muted">
                            Patients who completed treatment
                        </small>
                    </div>

                    <div class="border rounded p-3 mb-3 bg-light">
                        <h6 class="text-danger">
                            🔴 Lost to Follow-up
                        </h6>

                        <h3 class="fw-bold">
                            <?php echo $lost; ?>
                        </h3>

                        <small class="text-muted">
                            Patients who missed follow-up
                        </small>
                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- Monthly TB Patient Graph -->
    <div class="card shadow-sm border-0 mb-4">

        <div class="card-header bg-white">
            <h4 class="fw-bold mb-0">
                📈 Monthly TB Patient Cases
            </h4>

            <small class="text-muted">
                Number of TB patients registered each month
            </small>
        </div>

        <div class="card-body">
            <div style="height:400px;">
                <canvas id="monthlyTBChart"></canvas>
            </div>
        </div>

    </div>

    <!-- Recent Patients -->
    <h4 class="section-title">Recent Patients</h4>

    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle">

            <thead class="table-success">
                <tr>
                    <th>Patient Code</th>
                    <th>Name</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

            <?php if (mysqli_num_rows($recentPatients) > 0) { ?>

                <?php while ($row = mysqli_fetch_assoc($recentPatients)) { ?>

                    <tr>
                        <td>
                            <?php echo htmlspecialchars($row['patient_code']); ?>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars(
                                $row['first_name'] . " " . $row['last_name']
                            );
                            ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row['treatment_status']); ?>
                        </td>

                        <td>
                            <a
                                href="patients/view.php?id=<?php echo $row['patient_id']; ?>"
                                class="btn btn-primary btn-sm"
                            >
                                View
                            </a>
                        </td>
                    </tr>

                <?php } ?>

            <?php } else { ?>

                <tr>
                    <td colspan="4" class="text-center text-muted">
                        No patients found.
                    </td>
                </tr>

            <?php } ?>

            </tbody>

        </table>
    </div>

    <!-- Quick Actions -->
    <h4 class="section-title">Quick Actions</h4>

    <div class="quick-actions">
        <a href="patients/index.php" class="btn btn-primary">
            Patient List
        </a>

        <a href="reports/index.php" class="btn btn-warning">
            Reports
        </a>
    </div>

    <!-- Upcoming Visits -->
    <h4 class="section-title">📅 Upcoming Visits</h4>

    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle">

            <thead class="table-success">
                <tr>
                    <th>Patient Code</th>
                    <th>Patient Name</th>
                    <th>Next Visit</th>
                </tr>
            </thead>

            <tbody>

            <?php if (mysqli_num_rows($upcoming) > 0) { ?>

                <?php while ($u = mysqli_fetch_assoc($upcoming)) { ?>

                    <tr>
                        <td>
                            <?php echo htmlspecialchars($u['patient_code']); ?>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars(
                                $u['first_name'] . " " . $u['last_name']
                            );
                            ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($u['next_visit']); ?>
                        </td>
                    </tr>

                <?php } ?>

            <?php } else { ?>

                <tr>
                    <td colspan="3" class="text-center">
                        No upcoming visits.
                    </td>
                </tr>

            <?php } ?>

            </tbody>

        </table>
    </div>

</div>

<script>
document.addEventListener("DOMContentLoaded", function () {

    // Doughnut Chart
    const tbChartElement = document.getElementById("tbChart");

    if (tbChartElement) {

        new Chart(tbChartElement, {

            type: "doughnut",

            data: {
                labels: [
                    "Ongoing",
                    "Completed",
                    "Lost to Follow-up"
                ],

                datasets: [{
                    data: [
                        <?php echo $ongoing; ?>,
                        <?php echo $completed; ?>,
                        <?php echo $lost; ?>
                    ],

                    backgroundColor: [
                        "#198754",
                        "#ffc107",
                        "#dc3545"
                    ],

                    borderColor: "#ffffff",
                    borderWidth: 3,
                    hoverOffset: 12
                }]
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

                            padding: 15
                        }
                    },

                    title: {
                        display: true,
                        text: "Treatment Status Distribution",

                        font: {
                            size: 18
                        }
                    }
                }
            }

        });
    }

    // Monthly TB Patient Line Graph
    const monthlyChartElement =
        document.getElementById("monthlyTBChart");

    if (monthlyChartElement) {

        new Chart(monthlyChartElement, {

            type: "line",

            data: {
                labels: [
                    "January",
                    "February",
                    "March",
                    "April",
                    "May",
                    "June",
                    "July",
                    "August",
                    "September",
                    "October",
                    "November",
                    "December"
                ],

                datasets: [{
                    label: "TB Patients",

                    data: [
                        <?php echo $monthlyCases[1]; ?>,
                        <?php echo $monthlyCases[2]; ?>,
                        <?php echo $monthlyCases[3]; ?>,
                        <?php echo $monthlyCases[4]; ?>,
                        <?php echo $monthlyCases[5]; ?>,
                        <?php echo $monthlyCases[6]; ?>,
                        <?php echo $monthlyCases[7]; ?>,
                        <?php echo $monthlyCases[8]; ?>,
                        <?php echo $monthlyCases[9]; ?>,
                        <?php echo $monthlyCases[10]; ?>,
                        <?php echo $monthlyCases[11]; ?>,
                        <?php echo $monthlyCases[12]; ?>
                    ],

                    borderWidth: 3,
                    tension: 0.4,
                    fill: false,
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        position: "bottom"
                    },

                    title: {
                        display: true,
                        text: "",

                        font: {
                            size: 18
                        }
                    }
                },

                scales: {
                    y: {
                        beginAtZero: true,

                        ticks: {
                            stepSize: 1
                        },

                        title: {
                            display: true,
                            text: "Number of Patients"
                        }
                    },

                    x: {
                        title: {
                            display: true,
                            text: "Month"
                        }
                    }
                }
            }

        });
    }

});
</script>

</body>
</html>
