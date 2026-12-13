
<style>

.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    width: 240px;
    height: 100vh;
    background: #198754;
    color: white;
    z-index: 1000;
    overflow-y: auto;
}

.sidebar-header {
    text-align: center;
    padding: 25px 15px 15px;
}

/* TB CARELINK LOGO */
.sidebar-header .logo {
    width: 100px;
    height: 100px;
    display: block;
    margin: 0 auto;
    border-radius: 50%;
    border: 4px solid white;
    background: white;
    padding: 4px;
    object-fit: contain;
    box-shadow: 0 2px 10px rgba(0,0,0,0.20);
}

.sidebar-header h2 {
    font-size: 22px;
    font-weight: 600;
    margin-top: 12px;
    margin-bottom: 3px;
}

.sidebar-header p {
    font-size: 13px;
    margin-bottom: 15px;
}

.menu a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 15px 25px;
    font-size: 16px;
    text-align: left;
}

.menu a:hover {
    background: #157347;
}

.main-content {
    margin-left: 240px;
    padding: 30px;
}

</style>


<div class="sidebar">

    <!-- LOGO AREA -->
    <div class="sidebar-header">

        <img
            src="/tbcarelink/images/logo.png"
            class="logo"
            alt="TB CareLink Logo"
        >

        <h2>TB CareLink</h2>

        <p>GETAFE TB-DOTS</p>

    </div>


    <!-- MENU -->
    <div class="menu">

        <!-- DASHBOARD -->
        <?php if (
            isset($_SESSION['role']) &&
            $_SESSION['role'] === "Staff Nurse"
        ) { ?>

            <a href="/tbcarelink/staff_dashboard.php">
                🏠 Dashboard
            </a>

        <?php } else { ?>

            <a href="/tbcarelink/dashboard.php">
                🏠 Dashboard
            </a>

        <?php } ?>


        <!-- ACTIVE PATIENTS -->
        <a href="/tbcarelink/patients/index.php">
            👨‍⚕️ TB Patients
        </a>


        <!-- ARCHIVED PATIENTS: ADMINISTRATOR ONLY -->
        <?php if (
            isset($_SESSION['role']) &&
            $_SESSION['role'] === "Administrator"
        ) { ?>

            <a href="/tbcarelink/patients/archived.php">
                📦 Archived Patients
            </a>

        <?php } ?>

        <?php if (($_SESSION['role'] ?? '') === 'Administrator'): ?>
    <a href="/tbcarelink/predictive_analytics.php">📊 Follow-up Analytics</a>
<?php endif; ?>


        <!-- TREATMENTS -->
        <a href="/tbcarelink/treatments/index.php">
            💊 Treatments
        </a>


        <!-- REPORTS -->
        <a href="/tbcarelink/reports/index.php">
            📄 Reports
        </a>


        <!-- USERS: ADMINISTRATOR ONLY -->
        <?php if (
            isset($_SESSION['role']) &&
            $_SESSION['role'] === "Administrator"
        ) { ?>

            <a href="/tbcarelink/users/index.php">
                👤 Users
            </a>

        <?php } ?>


        <!-- LOGOUT -->
        <a href="/tbcarelink/logout.php">
            🚪 Logout
        </a>

    </div>

</div>
