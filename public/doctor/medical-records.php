<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/role-guard.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/csrf.php';
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

require_role('doctor');

$doctor_id = current_user_id();
$pdo = db();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();

    $appointment_id = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT);
    $diagnosis = trim($_POST['diagnosis'] ?? '');
    $symptoms = trim($_POST['symptoms'] ?? '');
    $treatment = trim($_POST['treatment'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if (!$appointment_id || $diagnosis === '') {
        $error = 'Select an appointment and enter a diagnosis.';
    } else {
        $check = $pdo->prepare(
            "SELECT id, patient_id
             FROM appointments
             WHERE id = :appointment_id
               AND doctor_id = :doctor_id
               AND status IN ('approved', 'completed')
             LIMIT 1"
        );
        $check->execute([
            'appointment_id' => $appointment_id,
            'doctor_id' => $doctor_id
        ]);
        $appointment = $check->fetch();

        if (!$appointment) {
            $error = 'The appointment is unavailable or is not assigned to you.';
        } else {
            try {
                $insert = $pdo->prepare(
                    "INSERT INTO medical_records
                     (appointment_id, patient_id, doctor_id, diagnosis, symptoms, treatment, notes)
                     VALUES
                     (:appointment_id, :patient_id, :doctor_id, :diagnosis, :symptoms, :treatment, :notes)"
                );

                $insert->execute([
                    'appointment_id' => $appointment['id'],
                    'patient_id' => $appointment['patient_id'],
                    'doctor_id' => $doctor_id,
                    'diagnosis' => $diagnosis,
                    'symptoms' => $symptoms ?: null,
                    'treatment' => $treatment ?: null,
                    'notes' => $notes ?: null
                ]);

                $message = 'Medical record created successfully.';
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') {
                    $error = 'A medical record already exists for this appointment.';
                } else {
                    error_log('Medical record creation failed: ' . $exception->getMessage());
                    $error = 'Unable to create the medical record.';
                }
            }
        }
    }
}

$available_stmt = $pdo->prepare(
    "SELECT a.id, a.appointment_date, a.appointment_time,
            u.full_name AS patient_name, s.name AS service_name
     FROM appointments a
     INNER JOIN users u ON u.id = a.patient_id
     INNER JOIN medical_services s ON s.id = a.service_id
     LEFT JOIN medical_records mr ON mr.appointment_id = a.id
     WHERE a.doctor_id = :doctor_id
       AND a.status IN ('approved', 'completed')
       AND mr.id IS NULL
     ORDER BY a.appointment_date DESC, a.appointment_time DESC"
);
$available_stmt->execute(['doctor_id' => $doctor_id]);
$available_appointments = $available_stmt->fetchAll();

$records_stmt = $pdo->prepare(
    "SELECT mr.*, u.full_name AS patient_name,
            a.appointment_date, s.name AS service_name
     FROM medical_records mr
     INNER JOIN users u ON u.id = mr.patient_id
     INNER JOIN appointments a ON a.id = mr.appointment_id
     INNER JOIN medical_services s ON s.id = a.service_id
     WHERE mr.doctor_id = :doctor_id
     ORDER BY mr.recorded_at DESC"
);
$records_stmt->execute(['doctor_id' => $doctor_id]);
$records = $records_stmt->fetchAll();

$page_title = 'Medical Records';
require __DIR__ . '/header.php';
?>

<section class="dashboard-panel">
    <div class="panel-heading">
        <div>
            <h2>Create medical record</h2>
            <p>Document a consultation for one of your assigned appointments.</p>
        </div>
    </div>

    <?php if ($message): ?>
        <p class="dashboard-alert"><?= e($message) ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="dashboard-alert dashboard-alert-error"><?= e($error) ?></p>
    <?php endif; ?>

    <?php if ($available_appointments): ?>
        <form method="POST" class="doctor-form">
            <?= csrf_field() ?>

            <label for="appointment_id">Appointment and patient</label>
            <select name="appointment_id" id="appointment_id" required>
                <option value="">Select appointment</option>
                <?php foreach ($available_appointments as $appointment): ?>
                    <option value="<?= (int) $appointment['id'] ?>">
                        <?= e($appointment['patient_name']) ?> —
                        <?= e($appointment['service_name']) ?> —
                        <?= e(date('d M Y', strtotime($appointment['appointment_date']))) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="diagnosis">Diagnosis</label>
            <textarea name="diagnosis" id="diagnosis" rows="3" required></textarea>

            <label for="symptoms">Symptoms</label>
            <textarea name="symptoms" id="symptoms" rows="3"></textarea>

            <label for="treatment">Treatment</label>
            <textarea name="treatment" id="treatment" rows="3"></textarea>

            <label for="notes">Additional notes</label>
            <textarea name="notes" id="notes" rows="3"></textarea>

            <button type="submit">Save medical record</button>
        </form>
    <?php else: ?>
        <p>No eligible appointments are currently available for recording.</p>
    <?php endif; ?>
</section>

<section class="dashboard-panel">
    <div class="panel-heading">
        <div>
            <h2>Medical history records</h2>
            <p>Records created by you.</p>
        </div>
    </div>

    <?php if (!$records): ?>
        <div class="empty-state">
            <h3>No medical records yet</h3>
            <p>Your saved consultation records will appear here.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="appointments-table">
                <thead>
                    <tr>
                        <th>Patient</th>
                        <th>Date</th>
                        <th>Service</th>
                        <th>Diagnosis</th>
                        <th>Treatment</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($records as $record): ?>
                    <tr>
                        <td><?= e($record['patient_name']) ?></td>
                        <td><?= e(date('d M Y', strtotime($record['appointment_date']))) ?></td>
                        <td><?= e($record['service_name']) ?></td>
                        <td><?= nl2br(e($record['diagnosis'])) ?></td>
                        <td><?= nl2br(e($record['treatment'] ?? '—')) ?></td>
                        <td><?= nl2br(e($record['notes'] ?? '—')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/footer.php'; ?>
