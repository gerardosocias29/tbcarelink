<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== "Administrator") {
    header("Location: ../dashboard.php");
    exit();
}

require_once "../includes/connection.php";
require_once "../includes/fcm.php";

$notice = "";
$error = "";
$details = [];

$title = trim($_POST['title'] ?? 'TB CareLink Test Notification');
$message = trim($_POST['message'] ?? 'Hello! This is a test FCM push notification from TB CareLink.');
$targetPatientId = $_POST['patient_id'] ?? 'ALL';

/* Fetch all connected FCM devices */
$devicesQuery = $conn->query("
    SELECT
        t.id AS token_id,
        t.patient_id,
        t.fcm_token,
        t.updated_at,
        p.patient_code,
        p.first_name,
        p.last_name,
        u.username
    FROM patient_fcm_tokens t
    INNER JOIN patients p ON p.patient_id = t.patient_id
    LEFT JOIN users u ON u.patient_id = t.patient_id
    ORDER BY t.updated_at DESC
");

$devices = $devicesQuery ? $devicesQuery->fetch_all(MYSQLI_ASSOC) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['send_test']) || isset($_POST['send_series']))) {
    $isSeries = isset($_POST['send_series']);

    if (!$isSeries && ($title === '' || $message === '')) {
        $error = "Please enter both a title and a message.";
    } elseif (empty($devices)) {
        $error = "No users/patients currently have a connected FCM token.";
    } else {
        $messagesToSend = $isSeries
            ? [
                [
                    'title' => '💊 Morning Medication Reminder',
                    'body' => 'Time to take your prescribed TB medication (HRZE 3-4 tablets, Pyridoxine 25 mg). Please check off your Daily Checklist.',
                    'type' => 'medication_reminder',
                ],
                [
                    'title' => '📅 Follow-up Clinic Reminder',
                    'body' => 'Reminder: Please attend your scheduled TB-DOTS follow-up visit and bring any lab or sputum results.',
                    'type' => 'followup_reminder',
                ],
                [
                    'title' => '🏥 TB-DOTS Clinic Update',
                    'body' => 'Your treatment record and 6-month schedule have been updated. Open TB CareLink to view your latest visit details.',
                    'type' => 'clinic_notification',
                ],
            ]
            : [
                [
                    'title' => $title,
                    'body' => $message,
                    'type' => 'admin_test',
                ],
            ];

        $sentCount = 0;
        $failCount = 0;
        $insertedPatients = [];

        foreach ($messagesToSend as $item) {
            foreach ($devices as $dev) {
                $pid = (int) $dev['patient_id'];
                if ($targetPatientId !== 'ALL' && $pid !== (int) $targetPatientId) {
                    continue;
                }

                // Save real notification record once per patient per message
                $insKey = $pid . '|' . $item['title'];
                if (!isset($insertedPatients[$insKey])) {
                    $insertedPatients[$insKey] = true;
                    $ins = $conn->prepare("
                        INSERT INTO notifications (patient_id, title, message, status, created_at)
                        VALUES (?, ?, ?, 'Unread', NOW())
                    ");
                    if ($ins) {
                        $ins->bind_param("iss", $pid, $item['title'], $item['body']);
                        $ins->execute();
                        $ins->close();
                    }
                }

                $res = fcmSendToToken($dev['fcm_token'], $item['title'], $item['body'], [
                    'type' => $item['type'],
                    'patient_id' => (string) $pid,
                ]);

                $label = trim($dev['patient_code'] . ' - ' . $dev['first_name'] . ' ' . $dev['last_name']);
                if ($res['ok']) {
                    $sentCount++;
                    $details[] = "✅ [{$item['title']}] $label: Delivered";
                } else {
                    $failCount++;
                    $details[] = "❌ [{$item['title']}] $label: " . $res['error'];
                    if ($res['unregistered']) {
                        $del = $conn->prepare("DELETE FROM patient_fcm_tokens WHERE id = ?");
                        if ($del) {
                            $del->bind_param("i", $dev['token_id']);
                            $del->execute();
                            $del->close();
                        }
                    }
                }
            }
        }

        if ($sentCount > 0) {
            $notice = "Push sent: $sentCount delivered" . ($failCount > 0 ? " ($failCount failed)." : ".");
        } elseif ($failCount > 0) {
            $error = "All $failCount push attempt(s) failed. See details below.";
        } else {
            $error = "No matching connected devices found for the selected target.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Test FCM Push Notifications | TB CareLink</title>
    <link rel="icon" type="image/png" href="../images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; }
        .card { border: none; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,.08); }
    </style>
</head>
<body>

<?php include("../includes/sidebar.php"); ?>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">🔔 Test FCM Push Notifications</h2>
            <p class="text-muted mb-0">Send a test push to users/patients with a connected FCM device token.</p>
        </div>
        <a href="index.php" class="btn btn-secondary">← Back to Users</a>
    </div>

    <?php if ($notice !== ''): ?>
        <div class="alert alert-success"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if (!empty($details)): ?>
        <div class="card p-3 mb-4">
            <h6 class="fw-bold mb-2">Delivery Report</h6>
            <ul class="mb-0 small">
                <?php foreach ($details as $d): ?>
                    <li><?= htmlspecialchars($d, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card p-4 mb-4">
        <h5 class="fw-bold text-success mb-3">Send Test Push</h5>
        <form method="POST">
            <div class="mb-3">
                <label class="form-label fw-semibold">Target Connected User / Patient</label>
                <select name="patient_id" class="form-select">
                    <option value="ALL">All Connected Devices (<?= count($devices) ?>)</option>
                    <?php
                    $seenPatients = [];
                    foreach ($devices as $dev):
                        $pid = (int) $dev['patient_id'];
                        if (isset($seenPatients[$pid])) continue;
                        $seenPatients[$pid] = true;
                        $label = $dev['patient_code'] . ' - ' . $dev['first_name'] . ' ' . $dev['last_name'] . ($dev['username'] ? ' (@' . $dev['username'] . ')' : '');
                    ?>
                        <option value="<?= $pid ?>" <?= ((string)$targetPatientId === (string)$pid) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Notification Title</label>
                <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Message</label>
                <textarea name="message" rows="3" class="form-control" required><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <button type="submit" name="send_test" class="btn btn-success" <?= empty($devices) ? 'disabled' : '' ?>>
                    🚀 Send Test Push Notification
                </button>
                <button type="submit" name="send_series" class="btn btn-outline-success" <?= empty($devices) ? 'disabled' : '' ?>>
                    📲 Send Real Test Series (3 Notifications)
                </button>
            </div>
        </form>
    </div>

    <div class="card p-4">
        <h5 class="fw-bold mb-3">Connected FCM Devices (<?= count($devices) ?>)</h5>
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead class="table-success">
                    <tr>
                        <th>Patient Code</th>
                        <th>Name</th>
                        <th>Username</th>
                        <th>FCM Token (Preview)</th>
                        <th>Last Updated</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($devices)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">No devices have registered an FCM token yet. Log in on the Android app first.</td></tr>
                    <?php else: foreach ($devices as $dev): ?>
                        <tr>
                            <td><?= htmlspecialchars($dev['patient_code'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($dev['first_name'] . ' ' . $dev['last_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($dev['username'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><code><?= htmlspecialchars(substr($dev['fcm_token'], 0, 22) . '...' . substr($dev['fcm_token'], -10), ENT_QUOTES, 'UTF-8') ?></code></td>
                            <td><?= htmlspecialchars($dev['updated_at'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>
