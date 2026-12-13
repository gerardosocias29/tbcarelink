<?php
date_default_timezone_set("Asia/Manila");

if (PHP_SAPI !== "cli") {
    exit("Run this script from Command Prompt or PowerShell.\n");
}

require_once __DIR__ . "/../tbcarelink/includes/connection.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
mysqli_set_charset($conn, "utf8mb4");
mysqli_query($conn, "SET time_zone = '+08:00'");

$slot = strtolower(trim($argv[1] ?? ""));
$currentTime = date("H:i");

$reminders = [
    "morning" => [
        "💊 Morning Medication Reminder",
        "It is time to take your TB medication at 7:00 AM. Please take your prescribed medicine according to the instructions given by the TB-DOTS clinic."
    ],
    "noon" => [
        "💊 Noon Medication Reminder",
        "It is time to take your TB medication at 12:00 PM. Please take your prescribed medicine according to the instructions given by the TB-DOTS clinic."
    ],
    "evening" => [
        "💊 Evening Medication Reminder",
        "It is time to take your TB medication at 7:00 PM. Please take your prescribed medicine according to the instructions given by the TB-DOTS clinic."
    ]
];

/* If no slot is supplied, choose one only during its five-minute time window. */
if ($slot === "") {
    if ($currentTime >= "07:00" && $currentTime < "07:05") {
        $slot = "morning";
    } elseif ($currentTime >= "12:00" && $currentTime < "12:05") {
        $slot = "noon";
    } elseif ($currentTime >= "19:00" && $currentTime < "19:05") {
        $slot = "evening";
    }
}

if (!isset($reminders[$slot])) {
    exit("No reminder for this time. To test, add morning, noon, or evening to the command.\n");
}

[$title, $message] = $reminders[$slot];

$sql = "
    INSERT INTO notifications (patient_id, title, message, status)
    SELECT p.patient_id, ?, ?, 'Unread'
    FROM patients AS p
    WHERE p.status = 'Active'
      AND p.treatment_status = 'Ongoing'
      AND NOT EXISTS (
          SELECT 1
          FROM notifications AS n
          WHERE n.patient_id = p.patient_id
            AND n.title = ?
            AND DATE(n.created_at) = CURRENT_DATE()
      )
";

try {
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "sss", $title, $message, $title);
    mysqli_stmt_execute($stmt);

    echo "Created " . mysqli_stmt_affected_rows($stmt)
       . " " . $slot . " reminders.\n";

    mysqli_stmt_close($stmt);
} catch (Throwable $error) {
    fwrite(STDERR, "Reminder error: " . $error->getMessage() . "\n");
    exit(1);
}