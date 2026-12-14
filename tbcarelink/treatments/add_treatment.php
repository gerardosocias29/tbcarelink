<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");
require_once("../includes/clinical_helpers.php");
ensureClinicalTables($conn);
$standardMedicines = getStandardTbMedicines();

$patients = mysqli_query(
    $conn,
    "SELECT patient_code, first_name, last_name
     FROM patients
     ORDER BY last_name ASC"
);

$error_message = "";

if (isset($_POST['save'])) {
    $patient_input = trim($_POST['patient'] ?? '');
    $visit_date = trim($_POST['visit_date'] ?? '');
    $weight_input = trim($_POST['weight'] ?? '');
    $medicines_given = trim($_POST['medicines_given'] ?? '');
    $remarks = trim($_POST['remarks'] ?? '');
    $next_visit_input = trim($_POST['next_visit'] ?? '');
    $treatment_status = trim($_POST['treatment_status'] ?? '');

    // Accept either a patient code, a full name, or a suggested
    // "patient code - full name" entry.
    $patient_code = $patient_input;

    if (preg_match('/^(.+?)\s+-\s+.+$/u', $patient_input, $matches)) {
        $patient_code = trim($matches[1]);
    }

    // Find the patient and retrieve the ID needed by the treatments table.
    $find_patient = mysqli_prepare(
        $conn,
        "SELECT patient_id
         FROM patients
         WHERE patient_code = ?
            OR CONCAT(first_name, ' ', last_name) = ?"
    );

    mysqli_stmt_bind_param(
        $find_patient,
        "ss",
        $patient_code,
        $patient_input
    );

    mysqli_stmt_execute($find_patient);
    $patient_result = mysqli_stmt_get_result($find_patient);

    if (mysqli_num_rows($patient_result) === 0) {
        $error_message = "Patient not found. Type the patient's code or select a suggestion.";
    } elseif (mysqli_num_rows($patient_result) > 1) {
        $error_message = "More than one patient has that name. Please enter the patient code.";
    } else {
        $patient_row = mysqli_fetch_assoc($patient_result);
        $patient_id = (int) $patient_row['patient_id'];

        $weight = ($weight_input !== '') ? (float) $weight_input : null;
        $next_visit = ($next_visit_input !== '') ? $next_visit_input : null;
        $auto_schedule = isset($_POST['auto_schedule']);
        if ($auto_schedule && $next_visit === null && $visit_date !== '') {
            $next_visit = date('Y-m-d', strtotime('+1 month', strtotime($visit_date)));
        }

        $selected_meds = $_POST['med_check'] ?? [];
        $med_dosages = $_POST['med_dosage'] ?? [];
        $med_phases = $_POST['med_phase'] ?? [];

        if ($medicines_given === '' && !empty($selected_meds)) {
            $summaryParts = [];
            foreach ($selected_meds as $idx => $medName) {
                $dos = trim($med_dosages[$idx] ?? '');
                $summaryParts[] = $dos !== '' ? "$medName ($dos)" : $medName;
            }
            $medicines_given = implode('; ', $summaryParts);
        }

        $medicines_given = ($medicines_given !== '') ? $medicines_given : null;
        $remarks = ($remarks !== '') ? $remarks : null;

        $allowed_statuses = [
            "Ongoing",
            "Completed",
            "Lost to Follow-up",
            "Transferred"
        ];

        if (!in_array($treatment_status, $allowed_statuses, true)) {
            $error_message = "Please choose a valid treatment status.";
        } else {
            $insert = mysqli_prepare(
                $conn,
                "INSERT INTO treatments
                    (patient_id, visit_date, weight, medicines_given, remarks, next_visit, treatment_status)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $insert,
                "isdssss",
                $patient_id,
                $visit_date,
                $weight,
                $medicines_given,
                $remarks,
                $next_visit,
                $treatment_status
            );

            if (mysqli_stmt_execute($insert)) {
                $new_treatment_id = (int) mysqli_insert_id($conn);

                if (!empty($selected_meds) && is_array($selected_meds)) {
                    $medIns = $conn->prepare("
                        INSERT INTO treatment_medications
                            (treatment_id, patient_id, medicine_name, dosage, phase)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    if ($medIns) {
                        foreach ($selected_meds as $idx => $medName) {
                            $mName = trim((string) $medName);
                            $mDosage = trim((string) ($med_dosages[$idx] ?? ''));
                            $mPhase = trim((string) ($med_phases[$idx] ?? ''));
                            if ($mName !== '') {
                                $medIns->bind_param("iisss", $new_treatment_id, $patient_id, $mName, $mDosage, $mPhase);
                                $medIns->execute();
                            }
                        }
                        $medIns->close();
                    }
                }

                if ($auto_schedule && $visit_date !== '') {
                    $replaceSchedule = isset($_POST['replace_schedule']);
                    generateSixMonthSchedule($conn, $patient_id, $new_treatment_id, $visit_date, $replaceSchedule);
                }

                echo "<script>
                    alert('Treatment record saved successfully!');
                    window.location = 'view.php?id=' + $new_treatment_id;
                </script>";
                exit();
            } else {
                $error_message = "Could not save the treatment record: " . mysqli_stmt_error($insert);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Treatment</title>

    <link rel="icon" type="image/png" href="../images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-4">
    <div class="card shadow">
        <div class="card-header bg-success text-white">
            <h3>💊 Add Treatment Record</h3>
        </div>

        <div class="card-body">

            <?php if ($error_message !== '') { ?>
                <div class="alert alert-danger">
                    <?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php } ?>

            <form method="POST">
                <div class="mb-3">
                    <label for="patient" class="form-label">Type or select patient</label>

                    <input
                        type="text"
                        id="patient"
                        name="patient"
                        class="form-control"
                        list="patientsList"
                        placeholder="Enter patient code or name"
                        autocomplete="off"
                        required
                    >

                    <datalist id="patientsList">
                        <?php while ($row = mysqli_fetch_assoc($patients)) {
                            $patient_label =
                                $row['patient_code'] . " - " .
                                $row['first_name'] . " " .
                                $row['last_name'];
                        ?>
                            <option value="<?php
                                echo htmlspecialchars($patient_label, ENT_QUOTES, 'UTF-8');
                            ?>">
                        <?php } ?>
                    </datalist>

                    <small class="text-muted">
                        You can type the patient code or choose a patient from the suggestions.
                    </small>
                </div>

                <div class="mb-3">
                    <label for="visit_date" class="form-label">Visit Date</label>
                    <input type="date" id="visit_date" name="visit_date" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label for="weight" class="form-label">Weight (kg)</label>
                    <input type="number" step="0.01" id="weight" name="weight" class="form-control">
                </div>

                <div class="mb-3">
                    <label for="medicines_given" class="form-label fw-semibold">Medicines Given (Summary)</label>
                    <input type="text" id="medicines_given" name="medicines_given" class="form-control mb-2" placeholder="Auto-filled from checklist below or type custom medicines">

                    <div class="card border-success-subtle bg-white">
                        <div class="card-header bg-success-subtle text-success-emphasis fw-semibold py-2 d-flex justify-content-between align-items-center">
                            <span>✅ Medication Checklist with Sample Dosage</span>
                            <button type="button" id="addCustomMedBtn" class="btn btn-sm btn-success">➕ Add Custom Medicine</button>
                        </div>
                        <div class="card-body p-2">
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th style="width:40px;">Select</th>
                                            <th>Medicine</th>
                                            <th>Phase</th>
                                            <th>Dosage (Editable Sample)</th>
                                        </tr>
                                    </thead>
                                    <tbody id="medChecklistBody">
                                        <?php foreach ($standardMedicines as $idx => $med): ?>
                                        <tr>
                                            <td class="text-center">
                                                <input
                                                    class="form-check-input med-check-cb"
                                                    type="checkbox"
                                                    name="med_check[<?= $idx ?>]"
                                                    value="<?= htmlspecialchars($med['name'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-idx="<?= $idx ?>"
                                                >
                                                <input type="hidden" name="med_phase[<?= $idx ?>]" value="<?= htmlspecialchars($med['phase'], ENT_QUOTES, 'UTF-8') ?>">
                                            </td>
                                            <td class="fw-semibold"><?= htmlspecialchars($med['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($med['phase'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                            <td>
                                                <div class="d-flex gap-1">
                                                    <input
                                                        type="text"
                                                        name="med_dosage[<?= $idx ?>]"
                                                        class="form-control form-control-sm med-dosage-input"
                                                        data-idx="<?= $idx ?>"
                                                        value="<?= htmlspecialchars($med['sample_dosage'], ENT_QUOTES, 'UTF-8') ?>"
                                                    >
                                                    <button type="button" class="btn btn-sm btn-outline-danger remove-med-row" title="Remove">✕</button>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="remarks" class="form-label">Remarks</label>
                    <textarea id="remarks" name="remarks" class="form-control"></textarea>
                </div>

                <div class="mb-3">
                    <label for="next_visit" class="form-label">Next Visit</label>
                    <input type="date" id="next_visit" name="next_visit" class="form-control">
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" id="auto_schedule" name="auto_schedule" value="1" checked>
                        <label class="form-check-label fw-semibold text-success" for="auto_schedule">
                            📅 Automatically generate 6-month TB-DOTS treatment schedule (Months 1–2 Intensive, Months 3–6 Continuation)
                        </label>
                    </div>
                    <div class="form-check mt-1">
                        <input class="form-check-input" type="checkbox" id="replace_schedule" name="replace_schedule" value="1">
                        <label class="form-check-label text-muted small" for="replace_schedule">
                            Regenerate schedule if patient already has one
                        </label>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="treatment_status" class="form-label">Treatment Status</label>
                    <select id="treatment_status" name="treatment_status" class="form-control" required>
                        <option value="Ongoing">Ongoing</option>
                        <option value="Completed">Completed</option>
                        <option value="Lost to Follow-up">Lost to Follow-up</option>
                        <option value="Transferred">Transferred</option>
                    </select>
                </div>

                <button type="submit" name="save" class="btn btn-success">
                    💾 Save Treatment
                </button>

                <a href="index.php" class="btn btn-secondary">Back</a>
            </form>

        </div>
    </div>
</div>

<script>
(function () {
    const summaryInput = document.getElementById('medicines_given');
    const tbody = document.getElementById('medChecklistBody');
    const addBtn = document.getElementById('addCustomMedBtn');
    let nextIdx = <?= count($standardMedicines) ?>;

    function syncSummary() {
        const items = [];
        document.querySelectorAll('.med-check-cb').forEach(cb => {
            if (cb.checked && cb.value.trim() !== '') {
                const idx = cb.getAttribute('data-idx');
                const dosEl = document.querySelector('.med-dosage-input[data-idx="' + idx + '"]');
                const dos = dosEl ? dosEl.value.trim() : '';
                items.push(dos ? cb.value.trim() + ' (' + dos + ')' : cb.value.trim());
            }
        });
        summaryInput.value = items.join('; ');
    }

    tbody.addEventListener('change', function (e) {
        if (e.target.classList.contains('med-check-cb')) {
            syncSummary();
        }
    });

    tbody.addEventListener('input', function (e) {
        if (e.target.classList.contains('med-dosage-input')) {
            syncSummary();
        } else if (e.target.classList.contains('custom-med-name')) {
            const idx = e.target.getAttribute('data-idx');
            const cb = document.querySelector('.med-check-cb[data-idx="' + idx + '"]');
            if (cb) {
                cb.value = e.target.value.trim();
            }
            syncSummary();
        }
    });

    tbody.addEventListener('click', function (e) {
        if (e.target.classList.contains('remove-med-row')) {
            const tr = e.target.closest('tr');
            if (tr) {
                tr.remove();
                syncSummary();
            }
        }
    });

    addBtn.addEventListener('click', function () {
        const idx = nextIdx++;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="text-center">
                <input class="form-check-input med-check-cb" type="checkbox" name="med_check[${idx}]" value="" data-idx="${idx}" checked>
            </td>
            <td>
                <input type="text" class="form-control form-control-sm custom-med-name" data-idx="${idx}" placeholder="Enter medicine name" required>
            </td>
            <td>
                <select name="med_phase[${idx}]" class="form-select form-select-sm">
                    <option value="Intensive (Months 1-2)">Intensive (Months 1-2)</option>
                    <option value="Continuation (Months 3-6)">Continuation (Months 3-6)</option>
                    <option value="Supportive">Supportive</option>
                    <option value="Custom">Custom</option>
                </select>
            </td>
            <td>
                <div class="d-flex gap-1">
                    <input type="text" name="med_dosage[${idx}]" class="form-control form-control-sm med-dosage-input" data-idx="${idx}" placeholder="e.g., 500 mg once daily">
                    <button type="button" class="btn btn-sm btn-outline-danger remove-med-row" title="Remove">✕</button>
                </div>
            </td>
        `;
        tbody.appendChild(tr);
        tr.querySelector('.custom-med-name').focus();
    });
})();
</script>

</body>
</html>