
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");

// Get all patients
$result = mysqli_query($conn, "
    SELECT *
    FROM patients
    ORDER BY last_name ASC, first_name ASC
");

// Count total patients
$countResult = mysqli_query($conn, "SELECT COUNT(*) AS total FROM patients");
$countRow = mysqli_fetch_assoc($countResult);
$totalPatients = $countRow['total'];

// Current date
$reportDate = date("F d, Y");
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Patient Report | TB CareLink</title>

    <link rel="icon" type="image/png" href="../images/logo.png">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background: #f4f6f8;
            font-family: Arial, Helvetica, sans-serif;
            color: #212529;
        }

        .report-container {
            max-width: 1200px;
            margin: 35px auto;
        }

        .report-card {
            background: #ffffff;
            border: none;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        /* Clinic Header */

        .clinic-header {
            padding: 25px 30px;
            border-bottom: 3px solid #198754;
            background: #ffffff;
        }

        .clinic-logo {
            width: 75px;
            height: 75px;
            object-fit: contain;
            margin-right: 18px;
        }

        .clinic-name {
            font-size: 25px;
            font-weight: 700;
            margin: 0;
            color: #198754;
        }

        .clinic-subtitle {
            font-size: 14px;
            color: #555;
            margin-top: 4px;
        }

        /* Report Header */

        .report-header {
            padding: 25px 30px;
            background: #f8f9fa;
        }

        .report-title {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .report-description {
            color: #6c757d;
            margin-bottom: 0;
        }

        /* Summary */

        .summary-box {
            background: #e9f7ef;
            border-left: 5px solid #198754;
            padding: 15px 20px;
            border-radius: 8px;
            margin: 20px 30px;
        }

        .summary-number {
            font-size: 24px;
            font-weight: bold;
            color: #198754;
        }

        .summary-label {
            color: #555;
            font-size: 14px;
        }

        /* Table */

        .table-container {
            padding: 0 30px 30px;
        }

        .patient-table {
            width: 100%;
            border-collapse: collapse;
        }

        .patient-table thead th {
            background: #198754;
            color: white;
            font-size: 13px;
            padding: 13px 10px;
            border: 1px solid #157347;
            vertical-align: middle;
        }

        .patient-table tbody td {
            padding: 11px 10px;
            font-size: 13px;
            border: 1px solid #dee2e6;
            vertical-align: middle;
        }

        .patient-table tbody tr:nth-child(even) {
            background: #f8f9fa;
        }

        .patient-table tbody tr:hover {
            background: #eef8f2;
        }

        /* Status Badges */

        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .status-ongoing {
            background: #d1e7dd;
            color: #0f5132;
        }

        .status-completed {
            background: #fff3cd;
            color: #664d03;
        }

        .status-lost {
            background: #f8d7da;
            color: #842029;
        }

        .status-transferred {
            background: #cfe2ff;
            color: #084298;
        }

        .status-default {
            background: #e2e3e5;
            color: #41464b;
        }

        /* Footer */

        .report-footer {
            border-top: 1px solid #dee2e6;
            padding: 20px 30px;
            color: #6c757d;
            font-size: 12px;
            background: #fafafa;
        }

        .confidential {
            font-weight: bold;
            color: #555;
        }

        /* Buttons */

        .action-buttons {
            margin: 0 30px 25px;
        }

        /* Print Settings */

        @media print {

            body {
                background: white;
                margin: 0;
            }

            .report-container {
                max-width: 100%;
                margin: 0;
            }

            .report-card {
                box-shadow: none;
                border-radius: 0;
            }

            .action-buttons {
                display: none !important;
            }

            .report-header {
                background: white !important;
            }

            .summary-box {
                margin-left: 0;
                margin-right: 0;
            }

            .table-container {
                padding-left: 0;
                padding-right: 0;
            }

            .clinic-header {
                padding-left: 0;
                padding-right: 0;
            }

            .report-footer {
                padding-left: 0;
                padding-right: 0;
            }

            .patient-table {
                font-size: 11px;
            }

            .patient-table thead th {
                background: #198754 !important;
                color: white !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .status-badge {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            @page {
                size: landscape;
                margin: 15mm;
            }

        }

    </style>

</head>

<body>

<div class="container-fluid report-container">

    <div class="report-card">

        <!-- ============================= -->
        <!-- CLINIC HEADER -->
        <!-- ============================= -->

        <div class="clinic-header">

            <div class="d-flex align-items-center">

                <img
                    src="../images/logo.png"
                    class="clinic-logo"
                    alt="TB CareLink Logo"
                >

                <div>

                    <h1 class="clinic-name">
                        TB CareLink
                    </h1>

                    <div class="clinic-subtitle">
                        GETAFE TB-DOTS MANAGEMENT SYSTEM
                    </div>

                    <div class="clinic-subtitle">
                        Municipality of Getafe, Bohol
                    </div>

                </div>

            </div>

        </div>


        <!-- ============================= -->
        <!-- REPORT HEADER -->
        <!-- ============================= -->

        <div class="report-header">

            <h2 class="report-title">
                Patient Records Report
            </h2>

            <p class="report-description">
                Official list of registered tuberculosis patients
                under the TB-DOTS program.
            </p>

            <div class="mt-2">

                <small class="text-muted">
                    Report Date:
                    <strong><?php echo $reportDate; ?></strong>
                </small>

            </div>

        </div>


        <!-- ============================= -->
        <!-- SUMMARY -->
        <!-- ============================= -->

        <div class="summary-box">

            <div class="row">

                <div class="col-md-6">

                    <div class="summary-number">
                        <?php echo $totalPatients; ?>
                    </div>

                    <div class="summary-label">
                        Total Registered TB Patients
                    </div>

                </div>

                <div class="col-md-6 text-md-end mt-3 mt-md-0">

                    <div class="summary-label">
                        Report generated by
                    </div>

                    <strong>
                        TB CareLink Management System
                    </strong>

                </div>

            </div>

        </div>


        <!-- ============================= -->
        <!-- ACTION BUTTONS -->
        <!-- ============================= -->

        <div class="action-buttons">

            <button
                onclick="window.print()"
                class="btn btn-success"
            >
                🖨 Print Report
            </button>

            <a
                href="index.php"
                class="btn btn-secondary"
            >
                ← Back to Reports
            </a>

        </div>


        <!-- ============================= -->
        <!-- PATIENT TABLE -->
        <!-- ============================= -->

        <div class="table-container">

            <div class="table-responsive">

                <table class="patient-table">

                    <thead>

                    <tr>

                        <th style="width: 12%;">
                            Patient Code
                        </th>

                        <th style="width: 25%;">
                            Patient Name
                        </th>

                        <th style="width: 10%;">
                            Sex
                        </th>

                        <th style="width: 15%;">
                            Barangay
                        </th>

                        <th style="width: 18%;">
                            TB Classification
                        </th>

                        <th style="width: 20%;">
                            Treatment Status
                        </th>

                    </tr>

                    </thead>

                    <tbody>

                    <?php

                    if (mysqli_num_rows($result) > 0) {

                        while ($row = mysqli_fetch_assoc($result)) {

                            $status = $row['treatment_status'];

                            // Determine badge style
                            if ($status == "Ongoing") {

                                $statusClass = "status-ongoing";

                            } elseif ($status == "Completed") {

                                $statusClass = "status-completed";

                            } elseif ($status == "Lost to Follow-up") {

                                $statusClass = "status-lost";

                            } elseif ($status == "Transferred") {

                                $statusClass = "status-transferred";

                            } else {

                                $statusClass = "status-default";

                            }

                    ?>

                    <tr>

                        <td>
                            <strong>
                                <?php
                                echo htmlspecialchars($row['patient_code']);
                                ?>
                            </strong>
                        </td>

                        <td>

                            <?php
                            echo htmlspecialchars(
                                $row['last_name'] . ", " .
                                $row['first_name'] . " " .
                                $row['middle_name']
                            );
                            ?>

                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars($row['sex']);
                            ?>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars($row['barangay']);
                            ?>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars($row['tb_classification']);
                            ?>
                        </td>

                        <td>

                            <span class="status-badge <?php echo $statusClass; ?>">

                                <?php
                                echo htmlspecialchars($status);
                                ?>

                            </span>

                        </td>

                    </tr>

                    <?php

                        }

                    } else {

                    ?>

                    <tr>

                        <td colspan="6" class="text-center py-4">

                            No patient records found.

                        </td>

                    </tr>

                    <?php

                    }

                    ?>

                    </tbody>

                </table>

            </div>

        </div>


        <!-- ============================= -->
        <!-- FOOTER -->
        <!-- ============================= -->

        <div class="report-footer">

            <div class="row">

                <div class="col-md-8">

                    <span class="confidential">
                        CONFIDENTIAL MEDICAL RECORD
                    </span>

                    <br>

                    This report contains confidential patient
                    information and should only be accessed by
                    authorized personnel.

                </div>

                <div class="col-md-4 text-md-end mt-3 mt-md-0">

                    <strong>
                        TB CareLink
                    </strong>

                    <br>

                    GETAFE TB-DOTS MANAGEMENT SYSTEM

                    <br>

                    Generated:
                    <?php echo date("F d, Y h:i A"); ?>

                </div>

            </div>

        </div>

    </div>

</div>

</body>

</html>
```
