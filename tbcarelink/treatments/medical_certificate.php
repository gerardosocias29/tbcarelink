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

/* Load treatment list for quick selector */
$allTreatmentsRes = $conn->query("
    SELECT
        t.treatment_id,
        t.visit_date,
        t.treatment_status,
        p.patient_code,
        p.first_name,
        p.last_name
    FROM treatments t
    INNER JOIN patients p ON p.patient_id = t.patient_id
    ORDER BY (t.treatment_status = 'Completed') DESC, t.visit_date DESC, t.treatment_id DESC
");
$allTreatments = $allTreatmentsRes ? $allTreatmentsRes->fetch_all(MYSQLI_ASSOC) : [];

if ($treatmentId <= 0 && !empty($allTreatments)) {
    $treatmentId = (int) $allTreatments[0]['treatment_id'];
}

$row = null;
if ($treatmentId > 0) {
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
}

$fullName = $row ? trim($row['first_name'] . ' ' . ($row['middle_name'] ?? '') . ' ' . $row['last_name']) : '';
$nurseName = $_SESSION['fullname'] ?? 'Attending TB-DOTS Staff Nurse';
$issueDate = date('F d, Y');
$certNo = $row ? ('TBC-MC-' . date('Y') . '-' . str_pad((string) $row['treatment_id'], 4, '0', STR_PAD_LEFT)) : 'TBC-MC-' . date('Y') . '-0000';

$defaultAddress = $row ? trim(($row['address'] ?? '') . ', ' . ($row['barangay'] ?? ''), ', ') : '';
$defaultBody = $row
    ? "This is to certify that {$fullName} (Patient Code: {$row['patient_code']}), "
        . ((int) ($row['age'] ?? 0)) . " years old, " . ($row['sex'] ?? '') . ", "
        . "residing at {$defaultAddress}, has undergone supervised Tuberculosis (TB-DOTS) treatment at this facility"
        . (!empty($row['tb_classification']) ? " for {$row['tb_classification']}" : "")
        . " and has achieved a treatment status of {$row['treatment_status']} as of {$row['visit_date']}."
    : "";
$defaultMedicines = $row ? ($row['medicines_given'] ?: 'Standard TB-DOTS Regimen') : '';
$defaultWeight = ($row && $row['weight'] !== null) ? ($row['weight'] . ' kg') : 'N/A';
$defaultRemarks = $row ? ($row['remarks'] ?: 'Completed prescribed medication regimen.') : '';
$defaultPurpose = "Issued upon the request of the patient for whatever legal, employment, or medical purpose it may serve.";
$defaultSigTitle = "TB-DOTS Staff Nurse / Authorized Personnel";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Certificate<?= $fullName ? ' - ' . htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') : '' ?></title>
    <link rel="icon" type="image/png" href="../images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; }
        .editor-card {
            max-width: 820px;
            margin: 20px auto 0;
            border-radius: 10px;
        }
        .cert-sheet {
            max-width: 820px;
            margin: 22px auto 40px;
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
            width: 280px;
            margin-top: 52px;
            padding-top: 6px;
        }
        [contenteditable="true"]:focus {
            outline: 2px dashed #198754;
            outline-offset: 3px;
            border-radius: 4px;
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

<div class="container no-print">
    <div class="card shadow-sm editor-card">
        <div class="card-header bg-success text-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="mb-0">📜 Editable Medical Certificate</h5>
            <div class="d-flex gap-2">
                <button onclick="window.print()" class="btn btn-light btn-sm fw-semibold" <?= !$row ? 'disabled' : '' ?>>🖨️ Print / Save as PDF</button>
                <a href="index.php" class="btn btn-outline-light btn-sm">Back to Treatments</a>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end mb-3 pb-3 border-bottom">
                <div class="col-md-9">
                    <label class="form-label fw-semibold mb-1">Select Patient &amp; Treatment Record</label>
                    <select name="treatment_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <?php if (empty($allTreatments)): ?>
                            <option value="">No treatment records found</option>
                        <?php else: foreach ($allTreatments as $t): ?>
                            <option value="<?= (int) $t['treatment_id'] ?>" <?= ((int) $t['treatment_id'] === $treatmentId) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($t['patient_code'] . ' - ' . $t['first_name'] . ' ' . $t['last_name'] . ' (' . $t['visit_date'] . ' • ' . $t['treatment_status'] . ')', ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; endif; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-outline-success btn-sm w-100">Load Patient</button>
                </div>
            </form>

            <?php if ($row): ?>
                <div class="row g-2">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Certificate No.</label>
                        <input type="text" id="inCertNo" class="form-control form-control-sm" value="<?= htmlspecialchars($certNo, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Issue Date</label>
                        <input type="text" id="inIssueDate" class="form-control form-control-sm" value="<?= htmlspecialchars($issueDate, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Certificate Title</label>
                        <input type="text" id="inTitle" class="form-control form-control-sm" value="MEDICAL CERTIFICATE">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold mb-1">Certificate Statement</label>
                        <textarea id="inBody" rows="3" class="form-control form-control-sm"><?= htmlspecialchars($defaultBody, ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Medicines Administered</label>
                        <input type="text" id="inMeds" class="form-control form-control-sm" value="<?= htmlspecialchars($defaultMedicines, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Latest Recorded Weight</label>
                        <input type="text" id="inWeight" class="form-control form-control-sm" value="<?= htmlspecialchars($defaultWeight, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold mb-1">Clinical Remarks</label>
                        <input type="text" id="inRemarks" class="form-control form-control-sm" value="<?= htmlspecialchars($defaultRemarks, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold mb-1">Purpose / Footer Note</label>
                        <input type="text" id="inPurpose" class="form-control form-control-sm" value="<?= htmlspecialchars($defaultPurpose, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Signatory Name</label>
                        <input type="text" id="inSigName" class="form-control form-control-sm" value="<?= htmlspecialchars($nurseName, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Signatory Title</label>
                        <input type="text" id="inSigTitle" class="form-control form-control-sm" value="<?= htmlspecialchars($defaultSigTitle, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>
                <small class="text-muted d-block mt-2">Tip: Edits update the certificate below live. You can also click directly on any text in the certificate to edit before printing.</small>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($row): ?>
<div class="cert-sheet">
    <div class="cert-header d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-3">
            <img src="../images/logo.png" alt="TB CareLink" style="width:68px;height:68px;object-fit:contain;">
            <div>
                <h5 class="mb-0 fw-bold text-success" contenteditable="true">GETAFE TB-DOTS CLINIC</h5>
                <small class="text-muted" contenteditable="true">TB CareLink Patient Monitoring &amp; Care System</small>
            </div>
        </div>
        <div class="text-end">
            <div class="small text-muted">Certificate No.</div>
            <div class="fw-bold" id="outCertNo" contenteditable="true"><?= htmlspecialchars($certNo, ENT_QUOTES, 'UTF-8') ?></div>
            <div class="small text-muted" id="outIssueDate" contenteditable="true"><?= htmlspecialchars($issueDate, ENT_QUOTES, 'UTF-8') ?></div>
        </div>
    </div>

    <h2 class="text-center cert-title mb-4" id="outTitle" contenteditable="true">MEDICAL CERTIFICATE</h2>

    <p class="fs-5" style="line-height: 1.8;" contenteditable="true">
        TO WHOM IT MAY CONCERN:
    </p>

    <p class="fs-5" id="outBody" style="line-height: 1.9; text-align: justify;" contenteditable="true">
        <?= htmlspecialchars($defaultBody, ENT_QUOTES, 'UTF-8') ?>
    </p>

    <div class="bg-light border rounded p-3 my-4">
        <div class="row g-2 small">
            <div class="col-md-6"><strong>Medicines Administered:</strong> <span id="outMeds" contenteditable="true"><?= htmlspecialchars($defaultMedicines, ENT_QUOTES, 'UTF-8') ?></span></div>
            <div class="col-md-6"><strong>Latest Recorded Weight:</strong> <span id="outWeight" contenteditable="true"><?= htmlspecialchars($defaultWeight, ENT_QUOTES, 'UTF-8') ?></span></div>
            <div class="col-12"><strong>Clinical Remarks:</strong> <span id="outRemarks" contenteditable="true"><?= htmlspecialchars($defaultRemarks, ENT_QUOTES, 'UTF-8') ?></span></div>
        </div>
    </div>

    <p class="fs-6 text-muted" id="outPurpose" contenteditable="true">
        <?= htmlspecialchars($defaultPurpose, ENT_QUOTES, 'UTF-8') ?>
    </p>

    <div class="d-flex justify-content-end">
        <div class="sig-line text-center">
            <div class="fw-bold" id="outSigName" contenteditable="true"><?= htmlspecialchars($nurseName, ENT_QUOTES, 'UTF-8') ?></div>
            <small class="text-muted" id="outSigTitle" contenteditable="true"><?= htmlspecialchars($defaultSigTitle, ENT_QUOTES, 'UTF-8') ?></small>
        </div>
    </div>
</div>

<script>
(function () {
    const bindings = [
        ['inCertNo', 'outCertNo'],
        ['inIssueDate', 'outIssueDate'],
        ['inTitle', 'outTitle'],
        ['inBody', 'outBody'],
        ['inMeds', 'outMeds'],
        ['inWeight', 'outWeight'],
        ['inRemarks', 'outRemarks'],
        ['inPurpose', 'outPurpose'],
        ['inSigName', 'outSigName'],
        ['inSigTitle', 'outSigTitle']
    ];
    bindings.forEach(([inId, outId]) => {
        const inp = document.getElementById(inId);
        const out = document.getElementById(outId);
        if (inp && out) {
            inp.addEventListener('input', () => {
                out.textContent = inp.value;
            });
        }
    });
})();
</script>
<?php endif; ?>

</body>
</html>
