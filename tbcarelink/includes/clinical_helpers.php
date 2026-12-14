<?php

/**
 * Shared clinical helpers for TB CareLink:
 * - Auto-creates extended tables if not yet present
 * - Standard TB-DOTS medication catalog with sample dosages
 * - Automatic 6-month treatment schedule generator
 */

function ensureClinicalTables(mysqli $conn): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $queries = [
        "CREATE TABLE IF NOT EXISTS `treatment_medications` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `treatment_id` int(11) NOT NULL,
            `patient_id` int(11) NOT NULL,
            `medicine_name` varchar(150) NOT NULL,
            `dosage` varchar(150) DEFAULT NULL,
            `phase` varchar(60) DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_tm_treatment` (`treatment_id`),
            KEY `idx_tm_patient` (`patient_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

        "CREATE TABLE IF NOT EXISTS `treatment_schedule` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `patient_id` int(11) NOT NULL,
            `treatment_id` int(11) DEFAULT NULL,
            `month_number` tinyint(4) NOT NULL,
            `phase` enum('Intensive','Continuation') NOT NULL DEFAULT 'Intensive',
            `scheduled_date` date NOT NULL,
            `regimen` varchar(100) NOT NULL,
            `status` enum('Pending','Completed','Missed') NOT NULL DEFAULT 'Pending',
            `notes` varchar(255) DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_ts_patient` (`patient_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

        "CREATE TABLE IF NOT EXISTS `daily_medication_logs` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `patient_id` int(11) NOT NULL,
            `log_date` date NOT NULL,
            `medicine_name` varchar(150) NOT NULL,
            `dosage` varchar(150) DEFAULT NULL,
            `taken` tinyint(1) NOT NULL DEFAULT 1,
            `taken_at` datetime DEFAULT NULL,
            `notes` varchar(255) DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_patient_date_med` (`patient_id`, `log_date`, `medicine_name`),
            KEY `idx_dml_patient_date` (`patient_id`, `log_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

        "CREATE TABLE IF NOT EXISTS `patient_documents` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `patient_id` int(11) NOT NULL,
            `treatment_id` int(11) DEFAULT NULL,
            `doc_type` varchar(80) NOT NULL DEFAULT 'Other',
            `title` varchar(200) NOT NULL,
            `file_path` varchar(255) NOT NULL,
            `mime_type` varchar(100) DEFAULT NULL,
            `uploaded_by` varchar(50) NOT NULL DEFAULT 'Patient',
            `notes` text DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_pd_patient` (`patient_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    ];

    foreach ($queries as $sql) {
        @mysqli_query($conn, $sql);
    }
}

function getStandardTbMedicines(): array
{
    return [
        [
            'code' => 'HRZE',
            'name' => 'HRZE (4-FDC: Isoniazid + Rifampicin + Pyrazinamide + Ethambutol)',
            'sample_dosage' => '3-4 tablets once daily (weight-based, Intensive Phase)',
            'phase' => 'Intensive (Months 1-2)',
        ],
        [
            'code' => 'HR',
            'name' => 'HR (2-FDC: Isoniazid + Rifampicin)',
            'sample_dosage' => '3-4 tablets once daily (weight-based, Continuation Phase)',
            'phase' => 'Continuation (Months 3-6)',
        ],
        [
            'code' => 'H',
            'name' => 'Isoniazid (H)',
            'sample_dosage' => '300 mg once daily (before breakfast)',
            'phase' => 'Intensive / Continuation',
        ],
        [
            'code' => 'R',
            'name' => 'Rifampicin (R)',
            'sample_dosage' => '450 mg - 600 mg once daily (empty stomach)',
            'phase' => 'Intensive / Continuation',
        ],
        [
            'code' => 'Z',
            'name' => 'Pyrazinamide (Z)',
            'sample_dosage' => '1200 mg - 1500 mg once daily',
            'phase' => 'Intensive (Months 1-2)',
        ],
        [
            'code' => 'E',
            'name' => 'Ethambutol (E)',
            'sample_dosage' => '800 mg - 1000 mg once daily',
            'phase' => 'Intensive (Months 1-2)',
        ],
        [
            'code' => 'B6',
            'name' => 'Pyridoxine (Vitamin B6)',
            'sample_dosage' => '25 mg once daily (prevents neuropathy)',
            'phase' => 'Supportive',
        ],
    ];
}

function generateSixMonthSchedule(
    mysqli $conn,
    int $patientId,
    ?int $treatmentId,
    string $startDate,
    bool $replaceExisting = false
): int {
    ensureClinicalTables($conn);

    if ($replaceExisting) {
        $del = $conn->prepare("DELETE FROM treatment_schedule WHERE patient_id = ?");
        if ($del) {
            $del->bind_param("i", $patientId);
            $del->execute();
            $del->close();
        }
    } else {
        $chk = $conn->prepare("SELECT COUNT(*) AS cnt FROM treatment_schedule WHERE patient_id = ?");
        if ($chk) {
            $chk->bind_param("i", $patientId);
            $chk->execute();
            $cntRow = $chk->get_result()->fetch_assoc();
            $chk->close();
            if ((int) ($cntRow['cnt'] ?? 0) > 0) {
                return 0;
            }
        }
    }

    $baseTs = strtotime($startDate) ?: time();
    $created = 0;

    for ($m = 1; $m <= 6; $m++) {
        $phase = ($m <= 2) ? 'Intensive' : 'Continuation';
        $regimen = ($m <= 2) ? 'HRZE (4-FDC)' : 'HR (2-FDC)';
        $notes = ($m <= 2)
            ? "Month $m Intensive Phase: Daily HRZE + Sputum/Clinical check"
            : "Month $m Continuation Phase: Daily HR + Monthly follow-up";
        $scheduledDate = date('Y-m-d', strtotime("+$m month", $baseTs));
        $status = 'Pending';

        $ins = $conn->prepare("
            INSERT INTO treatment_schedule
                (patient_id, treatment_id, month_number, phase, scheduled_date, regimen, status, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        if ($ins) {
            $ins->bind_param(
                "iiisssss",
                $patientId,
                $treatmentId,
                $m,
                $phase,
                $scheduledDate,
                $regimen,
                $status,
                $notes
            );
            if ($ins->execute()) {
                $created++;
            }
            $ins->close();
        }
    }

    return $created;
}
