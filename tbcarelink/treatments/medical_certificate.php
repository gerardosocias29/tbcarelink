<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");
require_once("../includes/clinical_helpers.php");
ensureClinicalTables($conn);

$treatmentId = isset($_GET['treatment_id']) ? (int) $_GET['treatment_id'] : 0;

$stmt = $conn->prepare("
    SELECT
        t.*,
        p.patient_code,
        p.first_name,
        p.middle_name,
        p.last_name,
        p.sex,
        p.age,
        p.address,
        p.barangay,
        p.tb_classification,
        p.diagnosis_date
    FROM treatments t
    INNER JOIN patients p ON p.patient_id = t.patient_id
    WHERE t.treatment_id = ?
    LIMIT 1
");
$stmt->bind_param("i", $treatmentId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    die("Treatment record not found.");
}

$fullName = trim($row['first_name'] . ' ' . ($row['middle_name'] ?? '') . ' ' . $row['last_name']);
$nurseName = $_SESSION['fullname'] ?? 'Attending TB-DOTS Staff Nurse';
$issueDate = date('F d, Y');
$certNo = 'TBC-MC-' . date('Y') . '-' . str_pad((string) $row['treatment_id'], 4, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Certificate - <?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/png" href="../images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; }
        .cert-sheet {
            max-width: 820px;
            margin: 30px auto;
            background: #fff;
            padding: 48px 54px;
            border: 3px double #198754;
            border-radius: 8px;
            box-shadow: 0 4px 18px rgba(0,0,0,.08);
        }
        .cert-header {
            border-bottom: 2px solid #198754;
            padding-bottom: 16px;
            margin-bottom: 28px;
        }
        .cert-title {
            letter-spacing: 2px;
            font-weight: 800;
            color: #198754;
        }
        .sig-line {
            border-top: 1px solid #212529;
            width: 260px;
            margin-top: 52px;
            padding-top: 6px;
        }
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .cert-sheet {
                margin: 0;
                box-shadow: none;
                border: 2px solid #198754;
                width: 100%;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>

<div class="container text-center mt-3 no-print">
    <button onclick="window.print()" class="btn btn-success me-2">🖨️ Print / Save as PDF</button>
    <a href="view.php?id=<?= (int) $row['treatment_id'] ?>" class="btn btn-secondary">Back to Treatment</a>
</div>

<div class="cert-sheet">
    <div class="cert-header d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-3">
            <img src="../images/logo.png" alt="TB CareLink" style="width:68px;height:68px;object-fit:contain;">
            <div>
                <h5 class="mb-0 fw-bold text-success">GETAFE TB-DOTS CLINIC</h5>
                <small class="text-muted">TB CareLink Patient Monitoring &amp; Care System</small>
            </div>
        </div>
        <div class="text-end">
            <div class="small text-muted">Certificate No.</div>
            <div class="fw-bold"><?= htmlspecialchars($certNo, ENT_QUOTES, 'UTF-8') ?></div>
            <div class="small text-muted"><?= htmlspecialchars($issueDate, ENT_QUOTES, 'UTF-8') ?></div>
        </div>
    </div>

    <h2 class="text-center cert-title mb-4">MEDICAL CERTIFICATE</h2>

    <p class="fs-5" style="line-height: 1.8;">
        TO WHOM IT MAY CONCERN:
    </p>

    <p class="fs-5" style="line-height: 1.9; text-align: justify;">
        This is to certify that <strong><?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?></strong>
        (Patient Code: <strong><?= htmlspecialchars($row['patient_code'], ENT_QUOTES, 'UTF-8') ?></strong>),
        <?= (int) ($row['age'] ?? 0) ?> years old, <?= htmlspecialchars($row['sex'] ?? '', ENT_QUOTES, 'UTF-8') ?>,
        residing at <?= htmlspecialchars(trim(($row['address'] ?? '') . ', ' . ($row['barangay'] ?? ''), ', '), ENT_QUOTES, 'UTF-8') ?>,
        has undergone supervised Tuberculosis (TB-DOTS) treatment at this facility
        <?php if (!empty($row['tb_classification'])): ?>
            for <strong><?= htmlspecialchars($row['tb_classification'], ENT_QUOTES, 'UTF-8') ?></strong>
        <?php endif; ?>
        and has achieved a treatment status of
        <strong class="text-success"><?= htmlspecialchars($row['treatment_status'], ENT_QUOTES, 'UTF-8') ?></strong>
        as of <strong><?= htmlspecialchars($row['visit_date'], ENT_QUOTES, 'UTF-8') ?></strong>.
    </p>

    <div class="bg-light border rounded p-3 my-4">
        <div class="row g-2 small">
            <div class="col-md-6"><strong>Medicines Administered:</strong> <?= htmlspecialchars($row['medicines_given'] ?: 'Standard TB-DOTS Regimen', ENT_QUOTES, 'UTF-8') ?></div>
            <div class="col-md-6"><strong>Latest Recorded Weight:</strong> <?= $row['weight'] !== null ? htmlspecialchars($row['weight'], ENT_QUOTES, 'UTF-8') . ' kg' : 'N/A' ?></div>
            <div class="col-12"><strong>Clinical Remarks:</strong> <?= htmlspecialchars($row['remarks'] ?: 'Completed prescribed medication regimen.', ENT_QUOTES, 'UTF-8') ?></div>
        </div>
    </div>

    <p class="fs-6 text-muted">
        Issued upon the request of the patient for whatever legal, employment, or medical purpose it may serve.
    </p>

    <div class="d-flex justify-content-end">
        <div class="sig-line text-center">
            <div class="fw-bold"><?= htmlspecialchars($nurseName, ENT_QUOTES, 'UTF-8') ?></div>
            <small class="text-muted">TB-DOTS Staff Nurse / Authorized Personnel</small>
        </div>
    </div>
</div>

</body>
</html>
