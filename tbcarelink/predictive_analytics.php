<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (($_SESSION['role'] ?? '') !== 'Administrator') {
    http_response_code(403);
    exit("Access denied. Administrator access is required.");
}

require_once __DIR__ . '/includes/connection.php';

mysqli_set_charset($conn, "utf8mb4");

$sql = "
    SELECT
        p.patient_id,
        p.patient_code,
        p.first_name,
        p.middle_name,
        p.last_name,
        p.barangay,
        t.visit_date,
        t.next_visit
    FROM patients p
    LEFT JOIN treatments t
        ON t.treatment_id = (
            SELECT t2.treatment_id
            FROM treatments t2
            WHERE t2.patient_id = p.patient_id
              AND t2.archive_status = 'Active'
            ORDER BY t2.visit_date DESC, t2.treatment_id DESC
            LIMIT 1
        )
    WHERE p.status = 'Active'
      AND p.treatment_status = 'Ongoing'
    ORDER BY t.next_visit IS NULL DESC, t.next_visit ASC
";

$result = mysqli_query($conn, $sql);

if (!$result) {
    exit("Could not load analytics: " . htmlspecialchars(mysqli_error($conn)));
}

$patients = [];
$today = new DateTimeImmutable('today');
$nextWeek = $today->modify('+7 days');

$overdueCount = 0;
$unscheduledCount = 0;
$dueTodayCount = 0;
$dueThisWeekCount = 0;

$chartLabels = [];
$chartCounts = [];

for ($i = 0; $i <= 7; $i++) {
    $day = $today->modify("+$i days");
    $key = $day->format('Y-m-d');
    $chartLabels[$key] = $day->format('M j');
    $chartCounts[$key] = 0;
}

while ($row = mysqli_fetch_assoc($result)) {
    $nextVisit = $row['next_visit'];

    if (empty($nextVisit)) {
        $row['followup_label'] = 'Needs scheduling';
        $row['followup_class'] = 'warning';
        $unscheduledCount++;
    } else {
        $visitDate = new DateTimeImmutable($nextVisit);
        $daysUntil = (int)$today->diff($visitDate)->format('%r%a');

        if ($daysUntil < 0) {
            $row['followup_label'] = abs($daysUntil) . ' day(s) overdue';
            $row['followup_class'] = 'danger';
            $overdueCount++;
        } elseif ($daysUntil === 0) {
            $row['followup_label'] = 'Due today';
            $row['followup_class'] = 'primary';
            $dueTodayCount++;
        } elseif ($visitDate <= $nextWeek) {
            $row['followup_label'] = 'Due in ' . $daysUntil . ' day(s)';
            $row['followup_class'] = 'info';
            $dueThisWeekCount++;
        } else {
            $row['followup_label'] = 'Scheduled';
            $row['followup_class'] = 'success';
        }

        $dateKey = $visitDate->format('Y-m-d');
        if (isset($chartCounts[$dateKey])) {
            $chartCounts[$dateKey]++;
        }
    }

    $patients[] = $row;
}

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Follow-up Analytics | TB CareLink</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>
        body {
            background: #f4f6f9;
        }

        .main-content {
            padding: 28px;
        }

        .analytics-card {
            border: 0;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .08);
        }

        .metric-number {
            font-size: 2rem;
            font-weight: 700;
        }
    </style>
</head>

<body>

<?php include __DIR__ . '/includes/sidebar.php'; ?>

<div class="main-content">
    <div class="container-fluid">

        <div class="mb-4">
            <h2>📊 Follow-up Analytics</h2>
            <p class="text-muted mb-0">
                Follow-up overview for active patients with ongoing treatment.
            </p>
        </div>

        <div class="alert alert-secondary">
            These date-based flags help staff review follow-ups. Please verify
            appointment information with the clinic’s records.
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card analytics-card p-3">
                    <div class="text-muted">Overdue</div>
                    <div class="metric-number text-danger">
                        <?php echo $overdueCount; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card analytics-card p-3">
                    <div class="text-muted">Needs scheduling</div>
                    <div class="metric-number text-warning">
                        <?php echo $unscheduledCount; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card analytics-card p-3">
                    <div class="text-muted">Due today</div>
                    <div class="metric-number text-primary">
                        <?php echo $dueTodayCount; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card analytics-card p-3">
                    <div class="text-muted">Due in the next 7 days</div>
                    <div class="metric-number text-info">
                        <?php echo $dueThisWeekCount; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="card analytics-card p-4 mb-4">
            <h5>Scheduled follow-ups by day</h5>
            <canvas id="followupChart" height="90"></canvas>
        </div>

        <div class="card analytics-card p-4">
            <h5 class="mb-3">Ongoing patient follow-ups</h5>

            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-success">
                        <tr>
                            <th>Patient Code</th>
                            <th>Name</th>
                            <th>Barangay</th>
                            <th>Last Visit</th>
                            <th>Next Visit</th>
                            <th>Follow-up</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (count($patients) > 0): ?>
                        <?php foreach ($patients as $patient): ?>
                            <tr>
                                <td><?php echo e($patient['patient_code']); ?></td>
                                <td>
                                    <?php
                                    echo e(trim(
                                        $patient['first_name'] . ' ' .
                                        ($patient['middle_name'] ?? '') . ' ' .
                                        $patient['last_name']
                                    ));
                                    ?>
                                </td>
                                <td><?php echo e($patient['barangay']); ?></td>
                                <td><?php echo e($patient['visit_date'] ?: '—'); ?></td>
                                <td><?php echo e($patient['next_visit'] ?: '—'); ?></td>
                                <td>
                                    <span class="badge text-bg-<?php echo e($patient['followup_class']); ?>">
                                        <?php echo e($patient['followup_label']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">
                                No active patients with ongoing treatment found.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const labels = <?php echo json_encode(array_values($chartLabels)); ?>;
const counts = <?php echo json_encode(array_values($chartCounts)); ?>;

new Chart(document.getElementById("followupChart"), {
    type: "bar",
    data: {
        labels: labels,
        datasets: [{
            label: "Scheduled follow-ups",
            data: counts,
            backgroundColor: "#198754"
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true,
                ticks: { precision: 0 }
            }
        }
    }
});
</script>

</body>
</html>