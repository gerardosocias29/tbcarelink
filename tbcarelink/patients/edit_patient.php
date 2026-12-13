<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

/* Staff Nurse only */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== "Staff Nurse") {
    header("Location: index.php");
    exit();
}

include("../includes/connection.php");

/* Check patient ID */
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = intval($_GET['id']);

/* Get patient */
$sql = "SELECT * FROM patients WHERE patient_id = '$id'";
$result = mysqli_query($conn, $sql);

if (!$result || mysqli_num_rows($result) == 0) {
    header("Location: index.php");
    exit();
}

$row = mysqli_fetch_assoc($result);


/* =========================
   UPDATE PATIENT
========================= */

if (isset($_POST['update'])) {

    $patient_code = mysqli_real_escape_string($conn, $_POST['patient_code']);
    $first_name = mysqli_real_escape_string($conn, $_POST['first_name']);
    $middle_name = mysqli_real_escape_string($conn, $_POST['middle_name']);
    $last_name = mysqli_real_escape_string($conn, $_POST['last_name']);
    $sex = mysqli_real_escape_string($conn, $_POST['sex']);

    $birthdate = $_POST['birthdate'];
    $age = intval($_POST['age']);

    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $barangay = mysqli_real_escape_string($conn, $_POST['barangay']);
    $contact_number = mysqli_real_escape_string($conn, $_POST['contact_number']);

    $tb_classification = mysqli_real_escape_string(
        $conn,
        $_POST['tb_classification']
    );

    $diagnosis_date = $_POST['diagnosis_date'];
    $treatment_start = $_POST['treatment_start'];
    $treatment_end = $_POST['treatment_end'];
    
$treatment_status = mysqli_real_escape_string(
    $conn,
    $_POST['treatment_status']
);

/* Automatically complete treatment when end date is reached */
if (!empty($treatment_end) && date('Y-m-d') >= $treatment_end) {
    $treatment_status = "Completed";
}


    $update = mysqli_query($conn, "
        UPDATE patients SET

        patient_code='$patient_code',
        first_name='$first_name',
        middle_name='$middle_name',
        last_name='$last_name',
        sex='$sex',
        birthdate='$birthdate',
        age='$age',
        address='$address',
        barangay='$barangay',
        contact_number='$contact_number',
        tb_classification='$tb_classification',
        diagnosis_date='$diagnosis_date',
        treatment_start='$treatment_start',
        treatment_end='$treatment_end',
        treatment_status='$treatment_status'

        WHERE patient_id='$id'
    ");


    if ($update) {

        echo "
        <script>
            alert('Patient Updated Successfully!');
            window.location='index.php';
        </script>
        ";

        exit();

    } else {

        $error = "Unable to update patient. Please try again.";
    }
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1">

<title>Edit Patient | TB CareLink</title>

<link rel="icon"
      type="image/png"
      href="../images/logo.png">

<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">

<style>

/* =========================
   PAGE
========================= */

body {
    background: #f4f7f5;
    font-family: 'Segoe UI', sans-serif;
}


/* =========================
   FORM CONTAINER
========================= */

.edit-container {
    max-width: 1050px;
    margin: 0 auto;
}


/* =========================
   MAIN CARD
========================= */

.patient-card {
    background: white;
    border: none;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,.10);
}


/* =========================
   GREEN HEADER
========================= */

.patient-card-header {
    background: #198754;
    color: white;
    padding: 22px 30px;
}

.patient-card-header h3 {
    margin: 0;
    font-weight: 700;
    font-size: 24px;
}

.patient-card-header p {
    margin: 5px 0 0;
    font-size: 14px;
    opacity: .9;
}


/* =========================
   CARD BODY
========================= */

.patient-card-body {
    padding: 30px;
}


/* =========================
   SECTION TITLES
========================= */

.section-title {
    font-size: 18px;
    font-weight: 700;
    color: #198754;

    border-bottom: 2px solid #e9ecef;

    padding-bottom: 10px;
    margin-top: 15px;
    margin-bottom: 22px;
}


/* =========================
   FORM LABELS
========================= */

.form-label {
    font-weight: 600;
    color: #343a40;
    margin-bottom: 7px;
}


/* =========================
   INPUTS
========================= */

.form-control,
.form-select {

    height: 46px;

    border-radius: 8px;

    border: 1px solid #ced4da;

    background: #fff;
}


.form-control:focus,
.form-select:focus {

    border-color: #198754;

    box-shadow:
    0 0 0 .20rem rgba(25,135,84,.15);
}


/* =========================
   BUTTONS
========================= */

.btn {

    border-radius: 8px;

    padding: 10px 22px;

    font-weight: 600;
}


.btn-save {

    background: #198754;

    color: white;

    border: none;
}


.btn-save:hover {

    background: #157347;

    color: white;
}


.btn-cancel {

    background: #6c757d;

    color: white;

    border: none;
}


.btn-cancel:hover {

    background: #5c636a;

    color: white;
}


/* =========================
   PATIENT CODE
========================= */

.patient-code {

    background: #f1f8f4;

    border-color: #a3cfbb;

    font-weight: 600;

    color: #146c43;
}


/* =========================
   RESPONSIVE
========================= */

@media (max-width: 768px) {

    .patient-card-body {
        padding: 20px;
    }

}

</style>

</head>


<body>


<!-- TB CARELINK SIDEBAR -->

<?php include("../includes/sidebar.php"); ?>


<!-- MAIN CONTENT -->

<div class="main-content">

<div class="edit-container">


    <!-- PAGE TITLE -->

    <div class="mb-4">

        <h2 class="fw-bold text-success">

            ✏️ Edit TB Patient

        </h2>

        <p class="text-muted">

            Update the patient's personal information
            and treatment details.

        </p>

    </div>



    <?php if (isset($error)) { ?>

        <div class="alert alert-danger">

            <?php echo htmlspecialchars($error); ?>

        </div>

    <?php } ?>



    <!-- MAIN CARD -->

    <div class="patient-card">


        <!-- GREEN HEADER -->

        <div class="patient-card-header">

            <h3>
                👨‍⚕️ Patient Information
            </h3>

            <p>
                Patient Code:
                <?php echo htmlspecialchars($row['patient_code']); ?>
            </p>

        </div>



        <div class="patient-card-body">


        <form method="POST">


            <!-- =====================
                 PERSONAL INFORMATION
            ====================== -->

            <div class="section-title">

                👤 Personal Information

            </div>


            <div class="row">


                <!-- Patient Code -->

                <div class="col-md-4 mb-3">

                    <label class="form-label">
                        Patient Code
                    </label>

                    <input
                        type="text"
                        name="patient_code"
                        class="form-control patient-code"
                        value="<?php
                        echo htmlspecialchars($row['patient_code']);
                        ?>"
                        required
                    >

                </div>



                <!-- First Name -->

                <div class="col-md-4 mb-3">

                    <label class="form-label">
                        First Name *
                    </label>

                    <input
                        type="text"
                        name="first_name"
                        class="form-control"
                        value="<?php
                        echo htmlspecialchars($row['first_name']);
                        ?>"
                        required
                    >

                </div>



                <!-- Middle Name -->

                <div class="col-md-4 mb-3">

                    <label class="form-label">
                        Middle Name
                    </label>

                    <input
                        type="text"
                        name="middle_name"
                        class="form-control"
                        value="<?php
                        echo htmlspecialchars($row['middle_name']);
                        ?>"
                    >

                </div>



                <!-- Last Name -->

                <div class="col-md-4 mb-3">

                    <label class="form-label">
                        Last Name *
                    </label>

                    <input
                        type="text"
                        name="last_name"
                        class="form-control"
                        value="<?php
                        echo htmlspecialchars($row['last_name']);
                        ?>"
                        required
                    >

                </div>



                <!-- Sex -->

                <div class="col-md-4 mb-3">

                    <label class="form-label">
                        Sex
                    </label>

                    <select
                        name="sex"
                        class="form-select"
                    >

                        <option
                            value="Male"
                            <?php
                            if ($row['sex'] == "Male")
                                echo "selected";
                            ?>
                        >
                            Male
                        </option>


                        <option
                            value="Female"
                            <?php
                            if ($row['sex'] == "Female")
                                echo "selected";
                            ?>
                        >
                            Female
                        </option>

                    </select>

                </div>



                <!-- Birthdate -->

                <div class="col-md-4 mb-3">

                    <label class="form-label">
                        Birthdate
                    </label>

                    <input
                        type="date"
                        name="birthdate"
                        class="form-control"
                        value="<?php
                        echo htmlspecialchars($row['birthdate']);
                        ?>"
                    >

                </div>



                <!-- Age -->

                <div class="col-md-4 mb-3">

                    <label class="form-label">
                        Age
                    </label>

                    <input
                        type="number"
                        name="age"
                        class="form-control"
                        value="<?php
                        echo htmlspecialchars($row['age']);
                        ?>"
                    >

                </div>



                <!-- Contact -->

                <div class="col-md-4 mb-3">

                    <label class="form-label">
                        Contact Number
                    </label>

                    <input
                        type="text"
                        name="contact_number"
                        class="form-control"
                        value="<?php
                        echo htmlspecialchars($row['contact_number']);
                        ?>"
                    >

                </div>


            </div>



            <!-- =====================
                 ADDRESS
            ====================== -->

            <div class="section-title">

                📍 Address Information

            </div>


            <div class="row">


                <div class="col-md-6 mb-3">

    <label class="form-label">
        Barangay *
    </label>

    <select name="barangay" class="form-select" required>

        <option value="">-- Select Barangay --</option>

        <?php
        $barangays = [
            "Alumar",
            "Banacon",
            "Buyog",
            "Cabasakan",
            "Campao Occidental",
            "Campao Oriental",
            "Cangmundo",
            "Carlos P. Garcia",
            "Corte Baud",
            "Handumon",
            "Jagoliao",
            "Jandayan Norte",
            "Jandayan Sur",
            "Mahanay",
            "Nasingin",
            "Pandanon",
            "Poblacion",
            "Saguise",
            "Salog",
            "San Jose",
            "Santo Niño",
            "Taytay",
            "Tugas",
            "Tulang"
        ];

        foreach ($barangays as $barangay) {

            $selected =
                ($row['barangay'] == $barangay)
                ? 'selected'
                : '';

            echo '<option value="' .
                 htmlspecialchars($barangay) .
                 '" ' . $selected . '>' .
                 htmlspecialchars($barangay) .
                 '</option>';
        }
        ?>

    </select>

</div>



                <div class="col-md-6 mb-3">

                    <label class="form-label">
                        Complete Address
                    </label>

                    <input
                        type="text"
                        name="address"
                        class="form-control"
                        value="<?php
                        echo htmlspecialchars($row['address']);
                        ?>"
                    >

                </div>


            </div>



            <!-- =====================
                 TB INFORMATION
            ====================== -->

            <div class="section-title">

                🩺 TB Treatment Information

            </div>


            <div class="row">


                <!-- Classification -->

                <div class="col-md-6 mb-3">

                    <label class="form-label">
                        TB Classification
                    </label>

                    <input
                        type="text"
                        name="tb_classification"
                        class="form-control"
                        value="<?php
                        echo htmlspecialchars(
                            $row['tb_classification']
                        );
                        ?>"
                    >

                </div>



                <!-- Diagnosis -->

                <div class="col-md-6 mb-3">

                    <label class="form-label">
                        Diagnosis Date
                    </label>

                    <input
                        type="date"
                        name="diagnosis_date"
                        class="form-control"
                        value="<?php
                        echo htmlspecialchars(
                            $row['diagnosis_date']
                        );
                        ?>"
                    >

                </div>



                <!-- Treatment Start -->

                <div class="col-md-4 mb-3">

                    <label class="form-label">
                        Treatment Start
                    </label>

                    <input
                        type="date"
                        name="treatment_start"
                        class="form-control"
                        value="<?php
                        echo htmlspecialchars(
                            $row['treatment_start']
                        );
                        ?>"
                    >

                </div>



                <!-- Treatment End -->

                <div class="col-md-4 mb-3">

                    <label class="form-label">
                        Treatment End
                    </label>

                    <input
                        type="date"
                        name="treatment_end"
                        class="form-control"
                        value="<?php
                        echo htmlspecialchars(
                            $row['treatment_end']
                        );
                        ?>"
                    >

                </div>



                <!-- Status -->

                <div class="col-md-4 mb-3">

                    <label class="form-label">
                        Treatment Status
                    </label>

                    <select
                        name="treatment_status"
                        class="form-select"
                    >

                        <option
                            value="Ongoing"
                            <?php
                            if ($row['treatment_status'] == "Ongoing")
                                echo "selected";
                            ?>
                        >
                            Ongoing
                        </option>


                        <option
                            value="Completed"
                            <?php
                            if ($row['treatment_status'] == "Completed")
                                echo "selected";
                            ?>
                        >
                            Completed
                        </option>


                        <option
                            value="Lost to Follow-up"
                            <?php
                            if ($row['treatment_status'] == "Lost to Follow-up")
                                echo "selected";
                            ?>
                        >
                            Lost to Follow-up
                        </option>


                        <option
                            value="Transferred"
                            <?php
                            if ($row['treatment_status'] == "Transferred")
                                echo "selected";
                            ?>
                        >
                            Transferred
                        </option>

                    </select>

                </div>


            </div>



            <!-- =====================
                 BUTTONS
            ====================== -->

            <hr class="mt-4">


            <div class="d-flex justify-content-end gap-2 mt-4">


                <a
                    href="index.php"
                    class="btn btn-cancel"
                >

                    ← Cancel

                </a>


                <button
                    type="submit"
                    name="update"
                    class="btn btn-save"
                >

                    💾 Save Changes

                </button>


            </div>


        </form>


        </div>

    </div>


</div>

</div>


</body>

</html>