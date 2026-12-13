<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$role = $_SESSION['role'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reports | TB CareLink</title>

    <link rel="icon" type="image/png" href="../images/logo.png">

    <!-- Bootstrap 5 -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <style>

        body {
            background: #f4f6f9;
            font-family: Arial, sans-serif;
            min-height: 100vh;
        }

        .page-heading {
            margin-bottom: 30px;
        }

        .page-title {
            font-size: 32px;
            font-weight: 700;
            color: #212529;
            margin-bottom: 5px;
        }

        .page-description {
            color: #6c757d;
            margin-bottom: 0;
        }

        .report-card {
            background: white;
            border: none;
            border-radius: 16px;
            padding: 30px;
            height: 100%;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: 0.25s ease;
        }

        .report-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 22px rgba(0,0,0,0.12);
        }

        .report-icon {
            width: 65px;
            height: 65px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            margin-bottom: 20px;
        }

        .patient-icon {
            background: #e8f5e9;
            color: #198754;
        }

        .treatment-icon {
            background: #fff3cd;
            color: #d39e00;
        }

        .report-title {
            font-size: 21px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .report-description {
            color: #6c757d;
            min-height: 75px;
        }

        .report-btn {
            margin-top: 20px;
            width: 100%;
            padding: 11px;
            font-weight: 600;
            border-radius: 8px;
        }

        .user-role {
            display: inline-block;
            background: #e8f5e9;
            color: #198754;
            padding: 7px 14px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }

        footer {
            text-align: center;
            color: #6c757d;
            font-size: 13px;
            margin-top: 50px;
            padding-bottom: 20px;
        }

        @media (max-width: 768px) {

            .page-title {
                font-size: 27px;
            }

            .report-description {
                min-height: auto;
            }

        }

    </style>

</head>

<body>

<!-- REUSABLE SIDEBAR -->
<?php include("../includes/sidebar.php"); ?>


<!-- MAIN CONTENT -->
<div class="main-content">

    <!-- Page Heading -->
    <div class="page-heading">

        <h1 class="page-title">

            <i class="bi bi-file-earmark-bar-graph text-success"></i>

            Reports

        </h1>

        <p class="page-description">

            Generate and view reports for TB patient records
            and treatment monitoring.

        </p>

        <div class="mt-3">

            <span class="user-role">

                Logged in as:
                <?php echo htmlspecialchars($role); ?>

            </span>

        </div>

    </div>


    <!-- REPORT CARDS -->
    <div class="row g-4">


        <!-- PATIENT REPORT -->
        <div class="col-md-6">

            <div class="report-card">

                <div class="report-icon patient-icon">

                    <i class="bi bi-people-fill"></i>

                </div>


                <h3 class="report-title">

                    Patient Report

                </h3>


                <p class="report-description">

                    View and generate a report containing
                    registered TB patient information,
                    patient codes, demographics,
                    classifications, and treatment status.

                </p>


                <a
                    href="patient_report.php"
                    class="btn btn-success report-btn"
                >

                    <i class="bi bi-file-earmark-text me-2"></i>

                    Generate Patient Report

                </a>

            </div>

        </div>



        <!-- TREATMENT REPORT -->
        <div class="col-md-6">

            <div class="report-card">

                <div class="report-icon treatment-icon">

                    <i class="bi bi-capsule-pill"></i>

                </div>


                <h3 class="report-title">

                    Treatment Report

                </h3>


                <p class="report-description">

                    View and generate treatment monitoring
                    reports including treatment progress,
                    treatment status, treatment dates,
                    and patient outcomes.

                </p>


                <a
                    href="treatment_report.php"
                    class="btn btn-warning report-btn"
                >

                    <i class="bi bi-clipboard2-pulse me-2"></i>

                    Generate Treatment Report

                </a>

            </div>

        </div>

    </div>


    <!-- FOOTER -->
    <footer>

        <div>
            TB CareLink &copy; <?php echo date("Y"); ?>
        </div>

        <div>
            GETAFE TB-DOTS Management System
        </div>

    </footer>

</div>

</body>

</html>