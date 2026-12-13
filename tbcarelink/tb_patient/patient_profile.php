<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

/* Only TB Patient can access */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== "TB Patient") {
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");

$user_id = (int) $_SESSION['user_id'];


/* =========================================
   GET LOGGED-IN USER
========================================= */

$stmt = mysqli_prepare($conn, "
    SELECT id, fullname, username, patient_id
    FROM users
    WHERE id = ?
    LIMIT 1
");

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$getUser = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($getUser);

if (!$user) {
    die("User account not found.");
}


/* =========================================
   CHECK PATIENT LINK
========================================= */

if (empty($user['patient_id'])) {

    die("
        This TB Patient account is not linked to a patient record.
        Please ask the administrator to link this account.
    ");
}

$patient_id = (int) $user['patient_id'];


/* =========================================
   GET PATIENT INFORMATION
========================================= */

$stmtPatient = mysqli_prepare($conn, "
    SELECT *
    FROM patients
    WHERE patient_id = ?
    LIMIT 1
");

mysqli_stmt_bind_param(
    $stmtPatient,
    "i",
    $patient_id
);

mysqli_stmt_execute($stmtPatient);

$result = mysqli_stmt_get_result($stmtPatient);
$patient = mysqli_fetch_assoc($result);

if (!$patient) {

    die("
        Patient record not found.
        The patient account may be linked to an old patient ID.
        Current linked patient ID: " . $patient_id
    );
}


/* =========================================
   UPDATE PROFILE
========================================= */

if (isset($_POST['update'])) {

    $first_name = trim($_POST['first_name']);
    $middle_name = trim($_POST['middle_name']);
    $last_name = trim($_POST['last_name']);

    $sex = $_POST['sex'];

    $birthdate = !empty($_POST['birthdate'])
        ? $_POST['birthdate']
        : null;

    $address = trim($_POST['address']);
    $barangay = $_POST['barangay'];
    $contact_number = trim($_POST['contact_number']);


    /* =========================================
       CALCULATE AGE FROM BIRTHDATE
    ========================================= */

    $age = null;

    if (!empty($birthdate)) {

        $birth = new DateTime($birthdate);
        $today = new DateTime();

        $age = $birth
            ->diff($today)
            ->y;
    }


    /* =========================================
       UPDATE PATIENT
    ========================================= */

    $update = mysqli_prepare($conn, "
        UPDATE patients
        SET
            first_name = ?,
            middle_name = ?,
            last_name = ?,
            sex = ?,
            birthdate = ?,
            age = ?,
            address = ?,
            barangay = ?,
            contact_number = ?
        WHERE patient_id = ?
    ");

    mysqli_stmt_bind_param(
        $update,
        "sssssisssi",
        $first_name,
        $middle_name,
        $last_name,
        $sex,
        $birthdate,
        $age,
        $address,
        $barangay,
        $contact_number,
        $patient_id
    );


    if (mysqli_stmt_execute($update)) {

        /* Create fullname */

        $fullname = trim(
            $first_name . " " .
            $middle_name . " " .
            $last_name
        );


        /* Update fullname in users */

        $updateUser = mysqli_prepare($conn, "
            UPDATE users
            SET fullname = ?
            WHERE id = ?
        ");

        mysqli_stmt_bind_param(
            $updateUser,
            "si",
            $fullname,
            $user_id
        );

        mysqli_stmt_execute($updateUser);


        /* Update session */

        $_SESSION['fullname'] = $fullname;


        echo "
        <script>
            alert('Profile updated successfully.');
            window.location='patient_profile.php';
        </script>
        ";

        exit();

    } else {

        $error =
            "Unable to update profile: " .
            mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Edit Profile | TB CareLink</title>

    <!-- TB CareLink favicon -->
    <link
        rel="icon"
        type="image/png"
        href="../images/logo.png"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background: #f4f6f9;
        }

        .profile-content {
            margin-left: 240px;
            padding: 30px;
        }

        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,.10);
        }

        .card-header {
            border-radius: 12px 12px 0 0 !important;
            padding: 18px 22px;
        }

        .card-header h3 {
            margin: 0;
            font-size: 22px;
        }

        label {
            font-weight: 600;
            margin-bottom: 6px;
        }

        .form-control,
        .form-select {
            min-height: 44px;
        }

        .patient-code {
            background: #e9ecef;
        }

        @media (max-width: 768px) {

            .profile-content {
                margin-left: 0;
                padding: 15px;
            }

        }

    </style>

</head>

<body>

<?php include("includes/sidebar.php"); ?>


<div class="profile-content">

    <div class="container-fluid">

        <div class="card">

            <div class="card-header bg-success text-white">

                <h3>👤 Edit My Profile</h3>

            </div>


            <div class="card-body p-4">

                <?php if (isset($error)) { ?>

                    <div class="alert alert-danger">

                        <?php echo htmlspecialchars($error); ?>

                    </div>

                <?php } ?>


                <form method="POST">

                    <div class="row">


                        <!-- PATIENT CODE -->

                        <div class="col-md-4 mb-3">

                            <label>Patient Code</label>

                            <input
                                type="text"
                                class="form-control patient-code"
                                value="<?php
                                    echo htmlspecialchars(
                                        $patient['patient_code']
                                    );
                                ?>"
                                readonly
                            >

                        </div>


                        <!-- FIRST NAME -->

                        <div class="col-md-4 mb-3">

                            <label>First Name</label>

                            <input
                                type="text"
                                name="first_name"
                                class="form-control"
                                value="<?php
                                    echo htmlspecialchars(
                                        $patient['first_name']
                                    );
                                ?>"
                                required
                            >

                        </div>


                        <!-- MIDDLE NAME -->

                        <div class="col-md-4 mb-3">

                            <label>Middle Name</label>

                            <input
                                type="text"
                                name="middle_name"
                                class="form-control"
                                value="<?php
                                    echo htmlspecialchars(
                                        $patient['middle_name'] ?? ''
                                    );
                                ?>"
                            >

                        </div>


                        <!-- LAST NAME -->

                        <div class="col-md-4 mb-3">

                            <label>Last Name</label>

                            <input
                                type="text"
                                name="last_name"
                                class="form-control"
                                value="<?php
                                    echo htmlspecialchars(
                                        $patient['last_name']
                                    );
                                ?>"
                                required
                            >

                        </div>


                        <!-- SEX -->

                        <div class="col-md-4 mb-3">

                            <label>Sex</label>

                            <select
                                name="sex"
                                class="form-select"
                                required
                            >

                                <option
                                    value="Male"
                                    <?php
                                    if ($patient['sex'] == "Male")
                                        echo "selected";
                                    ?>
                                >
                                    Male
                                </option>

                                <option
                                    value="Female"
                                    <?php
                                    if ($patient['sex'] == "Female")
                                        echo "selected";
                                    ?>
                                >
                                    Female
                                </option>

                            </select>

                        </div>


                        <!-- BIRTHDATE -->

                        <div class="col-md-4 mb-3">

                            <label>Birthdate</label>

                            <input
                                type="date"
                                name="birthdate"
                                id="birthdate"
                                class="form-control"
                                value="<?php
                                    echo htmlspecialchars(
                                        $patient['birthdate'] ?? ''
                                    );
                                ?>"
                            >

                        </div>


                        <!-- AGE -->

                        <div class="col-md-3 mb-3">

                            <label>Age</label>

                            <input
                                type="number"
                                name="age"
                                id="age"
                                class="form-control"
                                value="<?php
                                    echo htmlspecialchars(
                                        $patient['age'] ?? ''
                                    );
                                ?>"
                                readonly
                            >

                        </div>


                        <!-- ADDRESS -->

                        <div class="col-md-9 mb-3">

                            <label>Address</label>

                            <input
                                type="text"
                                name="address"
                                class="form-control"
                                value="<?php
                                    echo htmlspecialchars(
                                        $patient['address'] ?? ''
                                    );
                                ?>"
                            >

                        </div>


                        <!-- BARANGAY -->

                        <div class="col-md-6 mb-3">

                            <label>Barangay</label>

                            <select
                                name="barangay"
                                class="form-select"
                            >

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
                                        ($patient['barangay'] == $barangay)
                                        ? "selected"
                                        : "";

                                    echo '<option value="' .
                                        htmlspecialchars($barangay) .
                                        '" ' . $selected . '>' .
                                        htmlspecialchars($barangay) .
                                        '</option>';
                                }

                                ?>

                            </select>

                        </div>


                        <!-- CONTACT NUMBER -->

                        <div class="col-md-6 mb-3">

                            <label>Contact Number</label>

                            <input
                                type="text"
                                name="contact_number"
                                class="form-control"
                                value="<?php
                                    echo htmlspecialchars(
                                        $patient['contact_number'] ?? ''
                                    );
                                ?>"
                            >

                        </div>


                        <div class="col-12">

                            <hr>

                            <button
                                type="submit"
                                name="update"
                                class="btn btn-success"
                            >
                                💾 Update Profile
                            </button>

                            <a
                                href="patient_profile.php"
                                class="btn btn-secondary"
                            >
                                Cancel
                            </a>

                        </div>

                    </div>

                </form>

            </div>

        </div>

    </div>

</div>


<script>

/* =========================================
   AUTOMATICALLY CALCULATE AGE
========================================= */

document
.getElementById("birthdate")
.addEventListener("change", function () {

    if (!this.value) {
        document.getElementById("age").value = "";
        return;
    }

    const birthDate = new Date(this.value);
    const today = new Date();

    let age =
        today.getFullYear() -
        birthDate.getFullYear();

    const month =
        today.getMonth() -
        birthDate.getMonth();

    if (
        month < 0 ||
        (
            month === 0 &&
            today.getDate() < birthDate.getDate()
        )
    ) {
        age--;
    }

    document.getElementById("age").value = age;

});

</script>


</body>
</html>