<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");
require_once("../includes/clinical_helpers.php");
ensureClinicalTables($conn);

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$role = $_SESSION['role'] ?? '';
$notice = '';
$error = '';

$stmt = $conn->prepare("
    SELECT
        treatments.*,
        patients.patient_code,
        patients.first_name,
        patients.last_name
    FROM treatments
    INNER JOIN patients
        ON treatments.patient_id = patients.patient_id
    WHERE treatment_id = ?
    LIMIT 1
");
$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    die("Treatment record not found.");
}

$patientId = (int) $row['patient_id'];

/* Handle actions: generate schedule, update schedule status, upload medical document */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['generate_schedule'])) {
        $created = generateSixMonthSchedule($conn, $patientId, $id, $row['visit_date'], true);
        $notice = "Generated $created monthly milestones for the 6-month treatment schedule.";
    } elseif (isset($_POST['update_schedule_status'])) {
        $schedId = (int) ($_POST['schedule_id'] ?? 0);
        $newPhase = $_POST['schedule_phase'] ?? 'Intensive';
        $newRegimen = trim($_POST['schedule_regimen'] ?? '');
        $newDate = trim($_POST['schedule_date'] ?? '');
        $newNotes = trim($_POST['schedule_notes'] ?? '');
        $newStatus = $_POST['schedule_status'] ?? 'Pending';

        if (
            in_array($newPhase, ['Intensive', 'Continuation'], true) &&
            in_array($newStatus, ['Pending', 'Completed', 'Missed'], true) &&
            $newRegimen !== '' &&
            $newDate !== ''
        ) {
            $upd = $conn->prepare("
                UPDATE treatment_schedule
                SET phase = ?, regimen = ?, scheduled_date = ?, notes = ?, status = ?
                WHERE id = ? AND patient_id = ?
            ");
            $upd->bind_param("sssssii", $newPhase, $newRegimen, $newDate, $newNotes, $newStatus, $schedId, $patientId);
            $upd->execute();
            $upd->close();
            $notice = "Schedule milestone updated.";
        } else {
            $error = "Please provide a valid phase, regimen, date, and status.";
        }
    } elseif (isset($_POST['upload_document']) && isset($_FILES['doc_file'])) {
        $docType = trim($_POST['doc_type'] ?? 'Medical Certificate');
        $docTitle = trim($_POST['doc_title'] ?? '');
        $docNotes = trim($_POST['doc_notes'] ?? '');
        $file = $_FILES['doc_file'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = "Please select a valid file to upload.";
        } else {
            $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt, true)) {
                $error = "Only JPG, PNG, WEBP, or PDF files are allowed.";
            } else {
                $uploadDir = dirname(__DIR__) . '/uploads/documents';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $filename = 'doc_' . $patientId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $destPath = $uploadDir . '/' . $filename;
                $relPath = 'uploads/documents/' . $filename;

                if (move_uploaded_file($file['tmp_name'], $destPath)) {
                    $titleFinal = $docTitle !== '' ? $docTitle : $file['name'];
                    $mime = $file['type'] ?: 'application/octet-stream';
                    $uploadedBy = $role ?: 'Staff Nurse';

                    $ins = $conn->prepare("
                        INSERT INTO patient_documents
                            (patient_id, treatment_id, doc_type, title, file_path, mime_type, uploaded_by, notes)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $ins->bind_param("iissssss", $patientId, $id, $docType, $titleFinal, $relPath, $mime, $uploadedBy, $docNotes);
                    $ins->execute();
                    $ins->close();
                    $notice = "Document uploaded and attached to patient record.";
                } else {
                    $error = "Failed to save uploaded file.";
                }
            }
        }
    }
}

/* Fetch medicines checklist for this visit */
$medsStmt = $conn->prepare("SELECT * FROM treatment_medications WHERE treatment_id = ? ORDER BY id ASC");
$medsStmt->bind_param("i", $id);
$medsStmt->execute();
$medsList = $medsStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$medsStmt->close();

/* Fetch 6-month schedule for this patient */
$schedStmt = $conn->prepare("SELECT * FROM treatment_schedule WHERE patient_id = ? ORDER BY month_number ASC");
$schedStmt->bind_param("i", $patientId);
$schedStmt->execute();
$scheduleList = $schedStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$schedStmt->close();

/* Fetch per-visit treatment history for this patient */
$histStmt = $conn->prepare("SELECT * FROM treatments WHERE patient_id = ? ORDER BY visit_date DESC, treatment_id DESC");
$histStmt->bind_param("i", $patientId);
$histStmt->execute();
$historyList = $histStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$histStmt->close();

/* Fetch attached documents / medical certificates */
$docStmt = $conn->prepare("SELECT * FROM patient_documents WHERE patient_id = ? ORDER BY created_at DESC");
$docStmt->bind_param("i", $patientId);
$docStmt->execute();
$docsList = $docStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$docStmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Treatment | TB CareLink</title>
    <link rel="icon" type="image/png" href="../images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container my-4">
    <?php if ($notice !== ''): ?>
        <div class="alert alert-success"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="card shadow mb-4">
        <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0">💊 Treatment Details (Visit #<?= (int) $row['treatment_id'] ?>)</h4>
            <div>
                <?php if ($row['treatment_status'] === 'Completed'): ?>
                    <a href="medical_certificate.php?treatment_id=<?= (int) $row['treatment_id'] ?>" class="btn btn-light btn-sm fw-semibold">
                        📜 Medical Certificate
                    </a>
                <?php endif; ?>
                <a href="index.php" class="btn btn-outline-light btn-sm">Back</a>
            </div>
        </div>
        <div class="card-body">
            <table class="table table-bordered mb-3">
                <tr><th width="30%">Patient Code</th><td><?= htmlspecialchars($row['patient_code'], ENT_QUOTES, 'UTF-8') ?></td></tr>
                <tr><th>Patient Name</th><td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name'], ENT_QUOTES, 'UTF-8') ?></td></tr>
                <tr><th>Visit Date</th><td><?= htmlspecialchars($row['visit_date'], ENT_QUOTES, 'UTF-8') ?></td></tr>
                <tr><th>Weight</th><td><?= $row['weight'] !== null ? htmlspecialchars($row['weight'], ENT_QUOTES, 'UTF-8') . ' kg' : '—' ?></td></tr>
                <tr><th>Medicines Given</th><td><?= htmlspecialchars($row['medicines_given'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td></tr>
                <tr><th>Remarks</th><td><?= htmlspecialchars($row['remarks'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td></tr>
                <tr><th>Next Visit</th><td><?= htmlspecialchars($row['next_visit'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td></tr>
                <tr>
                    <th>Treatment Status</th>
                    <td>
                        <span class="badge <?= $row['treatment_status'] === 'Completed' ? 'bg-success' : 'bg-primary' ?>">
                            <?= htmlspecialchars($row['treatment_status'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </td>
                </tr>
            </table>

            <?php if (!empty($medsList)): ?>
                <h6 class="fw-bold text-success">✅ Prescribed Medicines &amp; Dosages (This Visit)</h6>
                <table class="table table-sm table-striped">
                    <thead><tr><th>Medicine</th><th>Phase</th><th>Dosage</th></tr></thead>
                    <tbody>
                        <?php foreach ($medsList as $m): ?>
                            <tr>
                                <td><?= htmlspecialchars($m['medicine_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($m['phase'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($m['dosage'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- 6-Month Treatment Schedule -->
    <div class="card shadow mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0 text-success fw-bold">📅 6-Month Treatment Schedule</h5>
            <form method="POST" class="m-0">
                <button type="submit" name="generate_schedule" class="btn btn-outline-success btn-sm">
                    🔄 <?= empty($scheduleList) ? 'Generate 6-Month Schedule' : 'Regenerate Schedule' ?>
                </button>
            </form>
        </div>
        <div class="card-body">
            <?php if (empty($scheduleList)): ?>
                <p class="text-muted mb-0">No 6-month schedule generated yet. Click "Generate 6-Month Schedule" above.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Month</th>
                                <th>Phase</th>
                                <th>Regimen</th>
                                <th>Scheduled Date</th>
                                <th>Notes</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($scheduleList as $s): $fid = 'schedForm_' . (int) $s['id']; ?>
                                <tr>
                                    <td class="fw-bold text-nowrap">
                                        Month <?= (int) $s['month_number'] ?>
                                        <form id="<?= $fid ?>" method="POST" class="d-none">
                                            <input type="hidden" name="schedule_id" value="<?= (int) $s['id'] ?>">
                                        </form>
                                    </td>
                                    <td>
                                        <select form="<?= $fid ?>" name="schedule_phase" class="form-select form-select-sm" style="min-width:125px;">
                                            <?php foreach (['Intensive', 'Continuation'] as $pOpt): ?>
                                                <option value="<?= $pOpt ?>" <?= $s['phase'] === $pOpt ? 'selected' : '' ?>><?= $pOpt ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <input form="<?= $fid ?>" type="text" name="schedule_regimen" class="form-control form-control-sm" style="min-width:120px;"
                                               value="<?= htmlspecialchars($s['regimen'], ENT_QUOTES, 'UTF-8') ?>" required>
                                    </td>
                                    <td>
                                        <input form="<?= $fid ?>" type="date" name="schedule_date" class="form-control form-control-sm"
                                               value="<?= htmlspecialchars($s['scheduled_date'], ENT_QUOTES, 'UTF-8') ?>" required>
                                    </td>
                                    <td>
                                        <input form="<?= $fid ?>" type="text" name="schedule_notes" class="form-control form-control-sm" style="min-width:200px;"
                                               value="<?= htmlspecialchars($s['notes'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <select form="<?= $fid ?>" name="schedule_status" class="form-select form-select-sm" style="width:115px;">
                                                <?php foreach (['Pending', 'Completed', 'Missed'] as $opt): ?>
                                                    <option value="<?= $opt ?>" <?= $s['status'] === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button form="<?= $fid ?>" type="submit" name="update_schedule_status" class="btn btn-sm btn-success">Save</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Treatment History Per Visit -->
    <div class="card shadow mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0 text-success fw-bold">📋 Treatment History (Per Visit)</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-hover table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Visit Date</th>
                            <th>Weight</th>
                            <th>Medicines Given</th>
                            <th>Remarks</th>
                            <th>Next Visit</th>
                            <th>Status</th>
                            <th>View</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($historyList as $h): ?>
                            <tr class="<?= (int)$h['treatment_id'] === $id ? 'table-success' : '' ?>">
                                <td><?= htmlspecialchars($h['visit_date'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= $h['weight'] !== null ? htmlspecialchars($h['weight'], ENT_QUOTES, 'UTF-8') . ' kg' : '—' ?></td>
                                <td><?= htmlspecialchars($h['medicines_given'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($h['remarks'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($h['next_visit'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($h['treatment_status'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><a href="view.php?id=<?= (int) $h['treatment_id'] ?>" class="btn btn-sm btn-outline-success">Open</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Medical Certificates & Attached Documents -->
    <div class="card shadow">
        <div class="card-header bg-white">
            <h5 class="mb-0 text-success fw-bold">📎 Medical Certificates &amp; Patient Documents</h5>
        </div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data" class="row g-2 mb-3 border-bottom pb-3">
                <div class="col-md-3">
                    <select name="doc_type" class="form-select form-select-sm">
                        <option value="Medical Certificate">Medical Certificate</option>
                        <option value="Lab Result">Lab Result</option>
                        <option value="Chest X-Ray">Chest X-Ray</option>
                        <option value="Sputum Test">Sputum Test</option>
                        <option value="Prescription">Prescription</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="text" name="doc_title" class="form-control form-control-sm" placeholder="Document title" required>
                </div>
                <div class="col-md-3">
                    <input type="file" name="doc_file" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp,.pdf" required>
                </div>
                <div class="col-md-3">
                    <button type="submit" name="upload_document" class="btn btn-success btn-sm w-100">⬆️ Attach Document</button>
                </div>
            </form>

            <?php if (empty($docsList)): ?>
                <p class="text-muted mb-0">No documents attached yet.</p>
            <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($docsList as $d): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <span class="badge bg-secondary me-2"><?= htmlspecialchars($d['doc_type'], ENT_QUOTES, 'UTF-8') ?></span>
                                <strong><?= htmlspecialchars($d['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <small class="text-muted ms-2">by <?= htmlspecialchars($d['uploaded_by'], ENT_QUOTES, 'UTF-8') ?> • <?= htmlspecialchars($d['created_at'], ENT_QUOTES, 'UTF-8') ?></small>
                            </div>
                            <a href="../<?= htmlspecialchars($d['file_path'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-sm btn-outline-primary">View File</a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>
