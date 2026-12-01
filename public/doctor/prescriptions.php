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

    $record_id = filter_input(INPUT_POST, 'medical_record_id', FILTER_VALIDATE_INT);
    $medication = trim($_POST['medication_name'] ?? '');
    $dosage = trim($_POST['dosage'] ?? '');
    $frequency = trim($_POST['frequency'] ?? '');
    $duration = trim($_POST['duration'] ?? '');
    $instructions = trim($_POST['instructions'] ?? '');

    if (!$record_id || $medication === '' || $dosage === '') {
        $error = 'Select a medical record and provide the medication and dosage.';
    } else {
        $check = $pdo->prepare(
            "SELECT id FROM medical_records
             WHERE id = :record_id AND doctor_id = :doctor_id
             LIMIT 1"
        );
        $check->execute([
            'record_id' => $record_id,
            'doctor_id' => $doctor_id
        ]);

        if (!$check->fetch()) {
            $error = 'The selected medical record is not available.';
        } else {
            $insert = $pdo->prepare(
                "INSERT INTO prescriptions
                 (medical_record_id, medication_name, dosage, frequency, duration, instructions)
                 VALUES
                 (:record_id, :medication, :dosage, :frequency, :duration, :instructions)"
            );
            $insert->execute([
                'record_id' => $record_id,
                'medication' => $medication,
                'dosage' => $dosage,
                'frequency' => $frequency ?: null,
                'duration' => $duration ?: null,
                'instructions' => $instructions ?: null
            ]);

            $message = 'Prescription saved successfully.';
        }
    }
}

$record_stmt = $pdo->prepare(
    "SELECT mr.id, mr.diagnosis, mr.recorded_at, u.full_name AS patient_name
     FROM medical_records mr
     INNER JOIN users u ON u.id = mr.patient_id
     WHERE mr.doctor_id = :doctor_id
     ORDER BY mr.recorded_at DESC"
);
$record_stmt->execute(['doctor_id' => $doctor_id]);
$medical_records = $record_stmt->fetchAll();

$prescription_stmt = $pdo->prepare(
    "SELECT p.*, u.full_name AS patient_name, mr.diagnosis
     FROM prescriptions p
     INNER JOIN medical_records mr ON mr.id = p.medical_record_id
     INNER JOIN users u ON u.id = mr.patient_id
     WHERE mr.doctor_id = :doctor_id
     ORDER BY p.created_at DESC"
);
$prescription_stmt->execute(['doctor_id' => $doctor_id]);
$prescriptions = $prescription_stmt->fetchAll();

$page_title = 'Prescriptions';
require __DIR__ . '/header.php';
?>

<section class="dashboard-panel">
    <div class="panel-heading">
        <div>
            <h2>Create prescription</h2>
            <p>Prescribe medication for a patient with an existing medical record.</p>
        </div>
    </div>

    <?php if ($message): ?>
        <p class="dashboard-alert"><?= e($message) ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="dashboard-alert dashboard-alert-error"><?= e($error) ?></p>
    <?php endif; ?>

    <?php if ($medical_records): ?>
        <form method="POST" class="doctor-form">
            <?= csrf_field() ?>

            <label for="medical_record_id">Patient and medical record</label>
            <select name="medical_record_id" id="medical_record_id" required>
                <option value="">Select medical record</option>
                <?php foreach ($medical_records as $record): ?>
                    <option value="<?= (int) $record['id'] ?>">
                        <?= e($record['patient_name']) ?> —
                        <?= e($record['diagnosis']) ?> —
                        <?= e(date('d M Y', strtotime($record['recorded_at']))) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="medication_name">Medication name</label>
            <input type="text" name="medication_name" id="medication_name" maxlength="150" required>

            <label for="dosage">Dosage</label>
            <input type="text" name="dosage" id="dosage" maxlength="100" required>

            <label for="frequency">Frequency</label>
            <input type="text" name="frequency" id="frequency" maxlength="100"
                   placeholder="e.g. Twice daily">

            <label for="duration">Duration</label>
            <input type="text" name="duration" id="duration" maxlength="100"
                   placeholder="e.g. 7 days">

            <label for="instructions">Instructions</label>
            <textarea name="instructions" id="instructions" rows="3"></textarea>

            <button type="submit">Save prescription</button>
        </form>
    <?php else: ?>
        <p>Create a medical record first before issuing a prescription.</p>
    <?php endif; ?>
</section>

<section class="dashboard-panel">
    <div class="panel-heading">
        <div>
            <h2>Issued prescriptions</h2>
            <p>Prescriptions created by you.</p>
        </div>
    </div>

    <?php if (!$prescriptions): ?>
        <div class="empty-state">
            <h3>No prescriptions yet</h3>
            <p>Your prescriptions will appear here.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="appointments-table">
                <thead>
                    <tr>
                        <th>Patient</th>
                        <th>Medication</th>
                        <th>Dosage</th>
                        <th>Frequency</th>
                        <th>Duration</th>
                        <th>Instructions</th>
                        <th>Date issued</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($prescriptions as $prescription): ?>
                    <tr>
                        <td><?= e($prescription['patient_name']) ?></td>
                        <td><?= e($prescription['medication_name']) ?></td>
                        <td><?= e($prescription['dosage']) ?></td>
                        <td><?= e($prescription['frequency'] ?? '—') ?></td>
                        <td><?= e($prescription['duration'] ?? '—') ?></td>
                        <td><?= nl2br(e($prescription['instructions'] ?? '—')) ?></td>
                        <td><?= e(date('d M Y', strtotime($prescription['created_at']))) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/footer.php'; ?>
