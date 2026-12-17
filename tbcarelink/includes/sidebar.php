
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

<?php require_once __DIR__ . '/env.php'; ?>
    <!-- LOGO AREA -->
    <div class="sidebar-header">

        <img
            src="<?= htmlspecialchars(appUrl('/images/logo.png'), ENT_QUOTES, 'UTF-8') ?>"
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

            <a href="<?= htmlspecialchars(appUrl('/staff_dashboard.php'), ENT_QUOTES, 'UTF-8') ?>">
                🏠 Dashboard
            </a>

        <?php } else { ?>

            <a href="<?= htmlspecialchars(appUrl('/dashboard.php'), ENT_QUOTES, 'UTF-8') ?>">
                🏠 Dashboard
            </a>

        <?php } ?>


        <!-- ACTIVE PATIENTS -->
        <a href="<?= htmlspecialchars(appUrl('/patients/index.php'), ENT_QUOTES, 'UTF-8') ?>">
            👨‍⚕️ TB Patients
        </a>


        <!-- ARCHIVED PATIENTS: ADMINISTRATOR ONLY -->
        <?php if (
            isset($_SESSION['role']) &&
            $_SESSION['role'] === "Administrator"
        ) { ?>

            <a href="<?= htmlspecialchars(appUrl('/patients/archived.php'), ENT_QUOTES, 'UTF-8') ?>">
                📦 Archived Patients
            </a>

        <?php } ?>

        <?php if (($_SESSION['role'] ?? '') === 'Administrator'): ?>
    <a href="<?= htmlspecialchars(appUrl('/predictive_analytics.php'), ENT_QUOTES, 'UTF-8') ?>">📊 Follow-up Analytics</a>
<?php endif; ?>


        <!-- TREATMENTS -->
        <a href="<?= htmlspecialchars(appUrl('/treatments/index.php'), ENT_QUOTES, 'UTF-8') ?>">
            💊 Treatments
        </a>

        <!-- MEDICAL CERTIFICATE -->
        <a href="<?= htmlspecialchars(appUrl('/treatments/medical_certificate.php'), ENT_QUOTES, 'UTF-8') ?>">
            📜 Medical Certificate
        </a>


        <!-- REPORTS -->
        <a href="<?= htmlspecialchars(appUrl('/reports/index.php'), ENT_QUOTES, 'UTF-8') ?>">
            📄 Reports
        </a>


        <!-- USERS: ADMINISTRATOR ONLY -->
        <?php if (
            isset($_SESSION['role']) &&
            $_SESSION['role'] === "Administrator"
        ) { ?>

            <a href="<?= htmlspecialchars(appUrl('/users/index.php'), ENT_QUOTES, 'UTF-8') ?>">
                👤 Users
            </a>

        <?php } ?>


        <!-- LOGOUT -->
        <a href="<?= htmlspecialchars(appUrl('/logout.php'), ENT_QUOTES, 'UTF-8') ?>">
            🚪 Logout
        </a>

    </div>

</div>
