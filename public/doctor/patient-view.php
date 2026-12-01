<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/role-guard.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

require_role('doctor');

$pdo = db();
$doctorId = current_user_id();

$patientId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$patientId || $patientId < 1) {
    http_response_code(400);
    exit('Invalid patient ID.');
}

/*
|--------------------------------------------------------------------------
| Verify that this patient has an appointment with the logged-in doctor.
|--------------------------------------------------------------------------
*/

$patientStmt = $pdo->prepare("
    SELECT
        u.id,
        u.full_name,
        u.email,
        u.phone,
        pp.date_of_birth,
        pp.gender,
        pp.blood_group,
        pp.address
    FROM users u
    LEFT JOIN patient_profiles pp ON pp.user_id = u.id
    WHERE u.id = :patient_id
      AND EXISTS (
          SELECT 1
          FROM appointments a
          WHERE a.patient_id = u.id
            AND a.doctor_id = :doctor_id
      )
    LIMIT 1
");

$patientStmt->execute([
    'patient_id' => $patientId,
    'doctor_id' => $doctorId
]);

$patient = $patientStmt->fetch(PDO::FETCH_ASSOC);

if (!$patient) {
    http_response_code(404);
    exit('Patient not found or you are not authorised to view this patient.');
}

/*
|--------------------------------------------------------------------------
| Get appointment history.
|--------------------------------------------------------------------------
*/

$appointmentStmt = $pdo->prepare("
    SELECT
        a.id,
        a.appointment_date,
        a.appointment_time,
        a.reason,
        a.amount_due,
        a.status,
        a.payment_status,
        ms.name AS service_name
    FROM appointments a
    LEFT JOIN medical_services ms ON ms.id = a.service_id
    WHERE a.patient_id = :patient_id
      AND a.doctor_id = :doctor_id
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");

$appointmentStmt->execute([
    'patient_id' => $patientId,
    'doctor_id' => $doctorId
]);

$appointments = $appointmentStmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| Load medical records and prescriptions using their actual table columns.
|--------------------------------------------------------------------------
*/

$getPatientRecords = static function (
    PDO $pdo,
    string $table,
    int $patientId
): array {
    $allowedTables = ['medical_records', 'prescriptions'];

    if (!in_array($table, $allowedTables, true)) {
        return [];
    }

    $columns = $pdo->query("SHOW COLUMNS FROM `$table`")
        ->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('patient_id', $columns, true)) {
        return [];
    }

    $stmt = $pdo->prepare(
        "SELECT * FROM `$table` WHERE patient_id = :patient_id ORDER BY id DESC"
    );

    $stmt->execute(['patient_id' => $patientId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
};

$medicalRecords = $getPatientRecords(
    $pdo,
    'medical_records',
    $patientId
);

$prescriptions = $getPatientRecords(
    $pdo,
    'prescriptions',
    $patientId
);

/*
|--------------------------------------------------------------------------
| Display helpers.
|--------------------------------------------------------------------------
*/

$initials = static function (string $name): string {
    $parts = preg_split('/\s+/', trim($name));
    $result = '';

    foreach (array_slice($parts ?: [], 0, 2) as $part) {
        $result .= strtoupper(substr($part, 0, 1));
    }

    return $result ?: 'P';
};

$formatValue = static function ($value): string {
    if ($value === null || $value === '') {
        return 'Not provided';
    }

    if (is_array($value) || is_object($value)) {
        return json_encode($value, JSON_UNESCAPED_UNICODE) ?: 'Not provided';
    }

    return (string) $value;
};

$hiddenColumns = [
    'id',
    'patient_id',
    'doctor_id',
    'appointment_id',
    'medical_record_id'
];

$page_title = 'Patient Profile';

require __DIR__ . '/header.php';
?>

<section class="patients-page">

    <div class="patients-welcome">
        <div>
            <span class="patients-eyebrow">PATIENT MANAGEMENT</span>
            <h2>Patient Profile</h2>
            <p>Review patient information and medical history.</p>
        </div>

        <a href="patients.php" class="patient-view-button">
            ← Back to Patients
        </a>
    </div>

    <!-- Patient information -->

    <div class="patients-directory" style="padding: 28px; margin-bottom: 24px;">

        <div style="display:flex; align-items:center; gap:18px; margin-bottom:25px; flex-wrap:wrap;">

            <div class="patient-avatar" style="width:65px;height:65px;font-size:22px;">
                <?= e($initials($patient['full_name'])) ?>
            </div>

            <div>
                <h2 style="font-size:23px;font-weight:700;color:#172554;">
                    <?= e($patient['full_name']) ?>
                </h2>

                <p style="color:#64748b;">
                    Patient ID: #<?= (int) $patient['id'] ?>
                </p>
            </div>

        </div>

        <div class="patients-summary-grid">

            <div class="patients-summary-card">
                <div>
                    <span class="summary-label">Email address</span>
                    <strong style="font-size:15px;">
                        <?= e($formatValue($patient['email'])) ?>
                    </strong>
                </div>
            </div>

            <div class="patients-summary-card">
                <div>
                    <span class="summary-label">Phone number</span>
                    <strong style="font-size:15px;">
                        <?= e($formatValue($patient['phone'])) ?>
                    </strong>
                </div>
            </div>

            <div class="patients-summary-card">
                <div>
                    <span class="summary-label">Date of birth</span>
                    <strong style="font-size:15px;">
                        <?= e($formatValue($patient['date_of_birth'])) ?>
                    </strong>
                </div>
            </div>

            <div class="patients-summary-card">
                <div>
                    <span class="summary-label">Gender</span>
                    <strong style="font-size:15px;">
                        <?= e($formatValue($patient['gender'])) ?>
                    </strong>
                </div>
            </div>

            <div class="patients-summary-card">
                <div>
                    <span class="summary-label">Blood group</span>
                    <strong style="font-size:15px;">
                        <?= e($formatValue($patient['blood_group'])) ?>
                    </strong>
                </div>
            </div>

            <div class="patients-summary-card">
                <div>
                    <span class="summary-label">Address</span>
                    <strong style="font-size:15px;">
                        <?= e($formatValue($patient['address'])) ?>
                    </strong>
                </div>
            </div>

        </div>

    </div>

    <!-- Appointment history -->

    <div class="patients-directory" style="margin-bottom:24px;">

        <div class="patients-directory-heading">
            <div>
                <h3>Appointment history</h3>
                <p>Appointments assigned to you for this patient.</p>
            </div>
        </div>

        <?php if (!$appointments): ?>

            <div class="patients-empty-state">
                <h3>No appointments found</h3>
            </div>

        <?php else: ?>

            <div style="overflow-x:auto;">

                <table style="width:100%;border-collapse:collapse;">

                    <thead>
                        <tr style="background:#f8fafc;text-align:left;">
                            <th style="padding:15px;">Date</th>
                            <th style="padding:15px;">Time</th>
                            <th style="padding:15px;">Service</th>
                            <th style="padding:15px;">Reason</th>
                            <th style="padding:15px;">Status</th>
                            <th style="padding:15px;">Payment</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($appointments as $appointment): ?>

                            <tr style="border-top:1px solid #e2e8f0;">

                                <td style="padding:15px;">
                                    <?= e(date('d M Y', strtotime($appointment['appointment_date']))) ?>
                                </td>

                                <td style="padding:15px;">
                                    <?= e(date('h:i A', strtotime($appointment['appointment_time']))) ?>
                                </td>

                                <td style="padding:15px;">
                                    <?= e($formatValue($appointment['service_name'])) ?>
                                </td>

                                <td style="padding:15px;">
                                    <?= e($formatValue($appointment['reason'])) ?>
                                </td>

                                <td style="padding:15px;">
                                    <?= e(ucfirst($appointment['status'])) ?>
                                </td>

                                <td style="padding:15px;">
                                    <?= e(ucfirst($appointment['payment_status'])) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </div>

    <!-- Medical records -->

    <div class="patients-directory" style="margin-bottom:24px;">

        <div class="patients-directory-heading">
            <div>
                <h3>Medical records</h3>
                <p>Available medical records for this patient.</p>
            </div>
        </div>

        <?php if (!$medicalRecords): ?>

            <div class="patients-empty-state">
                <h3>No medical records yet</h3>
                <p>Medical records will appear here when available.</p>
            </div>

        <?php else: ?>

            <?php foreach ($medicalRecords as $record): ?>

                <div style="padding:20px;border-top:1px solid #e2e8f0;">

                    <?php foreach ($record as $column => $value): ?>

                        <?php if (in_array($column, $hiddenColumns, true)) continue; ?>

                        <div style="margin-bottom:12px;">
                            <strong style="display:block;color:#475569;text-transform:capitalize;">
                                <?= e(str_replace('_', ' ', $column)) ?>
                            </strong>

                            <p style="color:#172554;white-space:pre-wrap;">
                                <?= e($formatValue($value)) ?>
                            </p>
                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

    <!-- Prescriptions -->

    <div class="patients-directory">

        <div class="patients-directory-heading">
            <div>
                <h3>Prescriptions</h3>
                <p>Prescription history for this patient.</p>
            </div>
        </div>

        <?php if (!$prescriptions): ?>

            <div class="patients-empty-state">
                <h3>No prescriptions yet</h3>
                <p>Prescriptions will appear here when available.</p>
            </div>

        <?php else: ?>

            <?php foreach ($prescriptions as $prescription): ?>

                <div style="padding:20px;border-top:1px solid #e2e8f0;">

                    <?php foreach ($prescription as $column => $value): ?>

                        <?php if (in_array($column, $hiddenColumns, true)) continue; ?>

                        <div style="margin-bottom:12px;">
                            <strong style="display:block;color:#475569;text-transform:capitalize;">
                                <?= e(str_replace('_', ' ', $column)) ?>
                            </strong>

                            <p style="color:#172554;white-space:pre-wrap;">
                                <?= e($formatValue($value)) ?>
                            </p>
                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

</section>

<?php require __DIR__ . '/footer.php'; ?>