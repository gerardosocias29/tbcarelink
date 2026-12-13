<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");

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
                echo "<script>
                    alert('Treatment record saved successfully!');
                    window.location = 'index.php';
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
                    <label for="medicines_given" class="form-label">Medicines Given</label>
                    <input type="text" id="medicines_given" name="medicines_given" class="form-control">
                </div>

                <div class="mb-3">
                    <label for="remarks" class="form-label">Remarks</label>
                    <textarea id="remarks" name="remarks" class="form-control"></textarea>
                </div>

                <div class="mb-3">
                    <label for="next_visit" class="form-label">Next Visit</label>
                    <input type="date" id="next_visit" name="next_visit" class="form-control">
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

</body>
</html>