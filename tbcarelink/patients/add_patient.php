<?php
session_start();
date_default_timezone_set("Asia/Manila");

require_once __DIR__ . "/../includes/connection.php";

mysqli_set_charset($conn, "utf8mb4");

/*
|--------------------------------------------------------------------------
| LOGIN AND ROLE CHECK
|--------------------------------------------------------------------------
*/
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];

$role_stmt = mysqli_prepare(
    $conn,
    "SELECT role FROM users WHERE id = ? LIMIT 1"
);

if (!$role_stmt) {
    die("Unable to verify user access.");
}

mysqli_stmt_bind_param($role_stmt, "i", $user_id);
mysqli_stmt_execute($role_stmt);
$role_result = mysqli_stmt_get_result($role_stmt);
$current_user = mysqli_fetch_assoc($role_result);
mysqli_stmt_close($role_stmt);

if (!$current_user || $current_user["role"] !== "Staff Nurse") {
    echo "<script>
        alert('Access denied. Only Staff Nurses can add TB patients.');
        window.location.href = '../dashboard.php';
    </script>";
    exit();
}

/*
|--------------------------------------------------------------------------
| HELPER FUNCTIONS
|--------------------------------------------------------------------------
*/
function e($value): string
{
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

/**
 * Adds six calendar months while keeping the day within the target month.
 * Example: August 31 + 6 months becomes February 28/29, not March.
 */
function calculateSixMonthEndDate(string $startDate): ?string
{
    $date = DateTimeImmutable::createFromFormat("!Y-m-d", $startDate);

    if (!$date || $date->format("Y-m-d") !== $startDate) {
        return null;
    }

    $year = (int)$date->format("Y");
    $month = (int)$date->format("n");
    $day = (int)$date->format("j");

    $monthIndex = ($month - 1) + 6;
    $targetYear = $year + intdiv($monthIndex, 12);
    $targetMonth = ($monthIndex % 12) + 1;

    if (!checkdate($targetMonth, 1, $targetYear)) {
        return null;
    }

    $lastDay = (int)cal_days_in_month(CAL_GREGORIAN, $targetMonth, $targetYear);
    $targetDay = min($day, $lastDay);

    return sprintf("%04d-%02d-%02d", $targetYear, $targetMonth, $targetDay);
}

function getNextPatientCode(mysqli $conn): string
{
    $sql = "
        SELECT patient_code
        FROM patients
        WHERE patient_code REGEXP '^TB[0-9]+$'
        ORDER BY CAST(SUBSTRING(patient_code, 3) AS UNSIGNED) DESC
        LIMIT 1
    ";

    $result = mysqli_query($conn, $sql);

    if (!$result) {
        throw new RuntimeException("Unable to generate patient code.");
    }

    $row = mysqli_fetch_assoc($result);
    $nextNumber = $row ? ((int)substr($row["patient_code"], 2) + 1) : 1;

    return "TB" . str_pad((string)$nextNumber, 3, "0", STR_PAD_LEFT);
}

/*
|--------------------------------------------------------------------------
| FORM DEFAULTS AND PATIENT CODE
|--------------------------------------------------------------------------
*/
$errors = [];
$success = false;
$next_patient_code = "";

try {
    $next_patient_code = getNextPatientCode($conn);
} catch (Throwable $e) {
    $errors[] = $e->getMessage();
}

$values = [
    "first_name" => "",
    "middle_name" => "",
    "last_name" => "",
    "sex" => "",
    "birthdate" => "",
    "age" => "",
    "address" => "",
    "barangay" => "",
    "contact_number" => "",
    "tb_classification" => "",
    "diagnosis_date" => "",
    "treatment_start" => "",
    "treatment_status" => "Ongoing"
];

/*
|--------------------------------------------------------------------------
| SAVE PATIENT
|--------------------------------------------------------------------------
*/
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save"])) {
    foreach ($values as $key => $default) {
        $values[$key] = trim((string)($_POST[$key] ?? $default));
    }

    $patient_password = (string)($_POST["patient_password"] ?? "");

    // Validate required fields.
    if (
        $values["first_name"] === "" ||
        $values["last_name"] === "" ||
        $values["sex"] === "" ||
        $values["barangay"] === "" ||
        $patient_password === ""
    ) {
        $errors[] = "Please complete all required fields.";
    }

    if (strlen($patient_password) < 6) {
        $errors[] = "Patient password must contain at least 6 characters.";
    }

    if (!in_array($values["sex"], ["Male", "Female"], true)) {
        $errors[] = "Please select a valid sex.";
    }

    $allowedStatuses = ["Ongoing", "Completed", "Lost to Follow-up", "Transferred"];
    if (!in_array($values["treatment_status"], $allowedStatuses, true)) {
        $errors[] = "Please select a valid treatment status.";
    }

    // Validate dates and calculate the treatment end date on the server.
    $treatment_end = null;

    if ($values["treatment_start"] !== "") {
        $treatment_end = calculateSixMonthEndDate($values["treatment_start"]);

        if ($treatment_end === null) {
            $errors[] = "Please enter a valid treatment start date.";
        }
    }

    if ($values["birthdate"] !== "") {
        $birthdate_check = DateTimeImmutable::createFromFormat("!Y-m-d", $values["birthdate"]);
        if (!$birthdate_check || $birthdate_check->format("Y-m-d") !== $values["birthdate"]) {
            $errors[] = "Please enter a valid birthdate.";
        } elseif ($values["birthdate"] > date("Y-m-d")) {
            $errors[] = "Birthdate cannot be in the future.";
        }
    }

    if ($values["diagnosis_date"] !== "") {
        $diagnosis_check = DateTimeImmutable::createFromFormat("!Y-m-d", $values["diagnosis_date"]);
        if (!$diagnosis_check || $diagnosis_check->format("Y-m-d") !== $values["diagnosis_date"]) {
            $errors[] = "Please enter a valid diagnosis date.";
        }
    }

    // Calculate age from birthdate on the server.
    $age_db = null;
    if ($values["birthdate"] !== "") {
        $birth = new DateTimeImmutable($values["birthdate"]);
        $today = new DateTimeImmutable("today");
        $age_db = (int)$birth->diff($today)->y;
    }

    if (empty($errors)) {
        mysqli_begin_transaction($conn);

        try {
            // Generate code again immediately before saving.
            $patient_code = getNextPatientCode($conn);

            // Check for duplicate patient code / username.
            $check = mysqli_prepare(
                $conn,
                "SELECT patient_id FROM patients WHERE patient_code = ? LIMIT 1"
            );
            if (!$check) {
                throw new RuntimeException("Unable to check patient code.");
            }
            mysqli_stmt_bind_param($check, "s", $patient_code);
            mysqli_stmt_execute($check);
            $patient_exists = mysqli_num_rows(mysqli_stmt_get_result($check)) > 0;
            mysqli_stmt_close($check);

            $check_user = mysqli_prepare(
                $conn,
                "SELECT id FROM users WHERE username = ? LIMIT 1"
            );
            if (!$check_user) {
                throw new RuntimeException("Unable to check patient username.");
            }
            mysqli_stmt_bind_param($check_user, "s", $patient_code);
            mysqli_stmt_execute($check_user);
            $username_exists = mysqli_num_rows(mysqli_stmt_get_result($check_user)) > 0;
            mysqli_stmt_close($check_user);

            if ($patient_exists || $username_exists) {
                throw new RuntimeException("The generated patient code already exists. Please try again.");
            }

            $birthdate_db = $values["birthdate"] !== "" ? $values["birthdate"] : null;
            $diagnosis_date_db = $values["diagnosis_date"] !== "" ? $values["diagnosis_date"] : null;
            $treatment_start_db = $values["treatment_start"] !== "" ? $values["treatment_start"] : null;
            $treatment_end_db = $treatment_end;
            $middle_name_db = $values["middle_name"] !== "" ? $values["middle_name"] : null;
            $age_value = $age_db;

            $patient_sql = "
                INSERT INTO patients (
                    patient_code,
                    first_name,
                    middle_name,
                    last_name,
                    sex,
                    birthdate,
                    age,
                    address,
                    barangay,
                    contact_number,
                    tb_classification,
                    diagnosis_date,
                    treatment_start,
                    treatment_end,
                    treatment_status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ";

            $patient_stmt = mysqli_prepare($conn, $patient_sql);
            if (!$patient_stmt) {
                throw new RuntimeException("Unable to prepare patient record.");
            }

            mysqli_stmt_bind_param(
                $patient_stmt,
                "ssssssissssssss",
                $patient_code,
                $values["first_name"],
                $middle_name_db,
                $values["last_name"],
                $values["sex"],
                $birthdate_db,
                $age_value,
                $values["address"],
                $values["barangay"],
                $values["contact_number"],
                $values["tb_classification"],
                $diagnosis_date_db,
                $treatment_start_db,
                $treatment_end_db,
                $values["treatment_status"]
            );

            if (!mysqli_stmt_execute($patient_stmt)) {
                throw new RuntimeException("Unable to save patient record: " . mysqli_stmt_error($patient_stmt));
            }

            $patient_id = mysqli_insert_id($conn);
            mysqli_stmt_close($patient_stmt);

            // Create the TB Patient login account.
            $fullname = trim(
                $values["first_name"] . " " .
                ($middle_name_db ? $middle_name_db . " " : "") .
                $values["last_name"]
            );

            $hashed_password = password_hash($patient_password, PASSWORD_DEFAULT);

            $user_sql = "
                INSERT INTO users (fullname, username, password, role, patient_id)
                VALUES (?, ?, ?, 'TB Patient', ?)
            ";

            $user_stmt = mysqli_prepare($conn, $user_sql);
            if (!$user_stmt) {
                throw new RuntimeException("Unable to prepare patient login account.");
            }

            mysqli_stmt_bind_param(
                $user_stmt,
                "sssi",
                $fullname,
                $patient_code,
                $hashed_password,
                $patient_id
            );

            if (!mysqli_stmt_execute($user_stmt)) {
                throw new RuntimeException("Unable to create patient login account: " . mysqli_stmt_error($user_stmt));
            }

            mysqli_stmt_close($user_stmt);
            mysqli_commit($conn);

            $_SESSION["patient_added_message"] =
                "Patient added successfully. Patient username: " . $patient_code;

            header("Location: index.php");
            exit();

        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $errors[] = $e->getMessage();
        }
    }
}

// Display a calculated end date after a failed form submission as well.
$display_treatment_end = "";
if ($values["treatment_start"] !== "") {
    $display_treatment_end = calculateSixMonthEndDate($values["treatment_start"]) ?? "";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add TB Patient | TB CareLink</title>

    <link rel="icon" type="image/png" href="../images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">

    <style>
        body {
            background: #f5f7f6;
        }

        .page-card {
            border: 0;
            border-radius: 12px;
            overflow: hidden;
        }

        .page-header {
            background: #198754;
            color: #fff;
            padding: 20px 24px;
        }

        .section-title {
            color: #198754;
            font-weight: 600;
            border-bottom: 1px solid #e8ece9;
            padding-bottom: 10px;
            margin: 24px 0 18px;
        }

        .login-information {
            background: #f1f8f4;
            border: 1px solid #cfe7d9;
            border-radius: 10px;
            padding: 18px;
        }

        .form-label {
            font-weight: 500;
        }

        .select2-container .select2-selection--single {
            height: 38px;
            border: 1px solid #dee2e6;
            border-radius: 6px;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }
    </style>
</head>
<body>

<?php include("../includes/header.php"); ?>

<div class="container py-4 py-md-5">
    <div class="card page-card shadow-sm">
        <div class="page-header">
            <h3 class="mb-1">Add TB Patient</h3>
            <small>Staff Nurse Access</small>
        </div>

        <div class="card-body p-4">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <strong>Please check the following:</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" id="addPatientForm" autocomplete="off">
                <div class="login-information mb-4">
                    <h5 class="text-success mb-2">Patient Login Information</h5>
                    <p class="text-muted small">
                        The patient will use these credentials to access the TB CareLink mobile application.
                    </p>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Patient Code / Username</label>
                            <input
                                type="text"
                                class="form-control"
                                value="<?= e($next_patient_code) ?>"
                                readonly
                            >
                            <small class="text-muted">Generated automatically when the patient is saved.</small>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="patient_password" class="form-label">
                                Patient Password <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <input
                                    type="password"
                                    name="patient_password"
                                    id="patient_password"
                                    class="form-control"
                                    minlength="6"
                                    required
                                >
                                <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                    Show
                                </button>
                            </div>
                            <small class="text-muted">Minimum of 6 characters.</small>
                        </div>
                    </div>
                </div>

                <h5 class="section-title">Patient Information</h5>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">First Name <span class="text-danger">*</span></label>
                        <input type="text" name="first_name" class="form-control" value="<?= e($values["first_name"]) ?>" required>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Middle Name</label>
                        <input type="text" name="middle_name" class="form-control" value="<?= e($values["middle_name"]) ?>">
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Last Name <span class="text-danger">*</span></label>
                        <input type="text" name="last_name" class="form-control" value="<?= e($values["last_name"]) ?>" required>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Sex <span class="text-danger">*</span></label>
                        <select name="sex" class="form-select" required>
                            <option value="">-- Select Sex --</option>
                            <option value="Male" <?= $values["sex"] === "Male" ? "selected" : "" ?>>Male</option>
                            <option value="Female" <?= $values["sex"] === "Female" ? "selected" : "" ?>>Female</option>
                        </select>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Birthdate</label>
                        <input type="date" name="birthdate" id="birthdate" class="form-control" value="<?= e($values["birthdate"]) ?>" max="<?= date("Y-m-d") ?>">
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Age</label>
                        <input type="number" id="age" class="form-control" value="<?= e($age_db ?? $values["age"]) ?>" readonly>
                        <small class="text-muted">Calculated from birthdate.</small>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Address</label>
                        <input type="text" name="address" class="form-control" value="<?= e($values["address"]) ?>">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Barangay <span class="text-danger">*</span></label>
                        <select name="barangay" id="barangay" class="form-select" required>
                            <option value="">-- Select Barangay --</option>
                            <?php
                            $barangays = [
                                "Alumar", "Banacon", "Buyog", "Cabasakan",
                                "Campao Occidental", "Campao Oriental", "Cangmundo",
                                "Carlos P. Garcia", "Corte Baud", "Handumon", "Jagoliao",
                                "Jandayan Norte", "Jandayan Sur", "Mahanay", "Nasingin",
                                "Pandanon", "Poblacion", "Saguise", "Salog", "San Jose",
                                "Santo Niño", "Taytay", "Tugas", "Tulang"
                            ];
                            foreach ($barangays as $barangay):
                            ?>
                                <option value="<?= e($barangay) ?>" <?= $values["barangay"] === $barangay ? "selected" : "" ?>>
                                    <?= e($barangay) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Contact Number</label>
                        <input type="text" name="contact_number" class="form-control" value="<?= e($values["contact_number"]) ?>" placeholder="Example: 09123456789">
                    </div>
                </div>

                <h5 class="section-title">TB Treatment Information</h5>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">TB Classification</label>
                        <input type="text" name="tb_classification" class="form-control" value="<?= e($values["tb_classification"]) ?>">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Diagnosis Date</label>
                        <input type="date" name="diagnosis_date" class="form-control" value="<?= e($values["diagnosis_date"]) ?>">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Treatment Start Date</label>
                        <input
                            type="date"
                            name="treatment_start"
                            id="treatment_start"
                            class="form-control"
                            value="<?= e($values["treatment_start"]) ?>"
                        >
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Estimated Treatment End Date</label>
                        <input
                            type="date"
                            name="treatment_end_display"
                            id="treatment_end"
                            class="form-control"
                            value="<?= e($display_treatment_end) ?>"
                            readonly
                        >
                        <small class="text-muted">
                            Automatically estimated as six calendar months from the treatment start date.
                        </small>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Treatment Status</label>
                        <select name="treatment_status" class="form-select">
                            <?php foreach (["Ongoing", "Completed", "Lost to Follow-up", "Transferred"] as $status): ?>
                                <option value="<?= e($status) ?>" <?= $values["treatment_status"] === $status ? "selected" : "" ?>>
                                    <?= e($status) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">
                            The Staff Nurse must verify the treatment outcome before marking treatment as completed.
                        </small>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button type="submit" name="save" class="btn btn-success px-4">
                        Save Patient
                    </button>
                    <a href="index.php" class="btn btn-secondary px-4">Back</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function () {
    $("#barangay").select2({
        placeholder: "-- Select Barangay --",
        width: "100%"
    });
});

// Show or hide patient password.
document.getElementById("togglePassword").addEventListener("click", function () {
    const password = document.getElementById("patient_password");
    const isHidden = password.type === "password";

    password.type = isHidden ? "text" : "password";
    this.textContent = isHidden ? "Hide" : "Show";
});

// Calculate age for display.
function calculateAge() {
    const birthdateValue = document.getElementById("birthdate").value;
    const ageField = document.getElementById("age");

    if (!birthdateValue) {
        ageField.value = "";
        return;
    }

    const birthdate = new Date(birthdateValue + "T00:00:00");
    const today = new Date();

    let age = today.getFullYear() - birthdate.getFullYear();
    const monthDifference = today.getMonth() - birthdate.getMonth();

    if (
        monthDifference < 0 ||
        (monthDifference === 0 && today.getDate() < birthdate.getDate())
    ) {
        age--;
    }

    ageField.value = age >= 0 ? age : "";
}

document.getElementById("birthdate").addEventListener("change", calculateAge);

// Calculate estimated end date: six calendar months after treatment start.
function calculateTreatmentEnd() {
    const startValue = document.getElementById("treatment_start").value;
    const endField = document.getElementById("treatment_end");

    if (!startValue) {
        endField.value = "";
        return;
    }

    const [year, month, day] = startValue.split("-").map(Number);

    const monthIndex = (month - 1) + 6;
    const targetYear = year + Math.floor(monthIndex / 12);
    const targetMonthIndex = monthIndex % 12;
    const lastDayOfTargetMonth = new Date(
        targetYear,
        targetMonthIndex + 1,
        0
    ).getDate();

    const targetDay = Math.min(day, lastDayOfTargetMonth);

    endField.value =
        targetYear + "-" +
        String(targetMonthIndex + 1).padStart(2, "0") + "-" +
        String(targetDay).padStart(2, "0");
}

document.getElementById("treatment_start").addEventListener("change", calculateTreatmentEnd);
</script>

</body>
</html>
