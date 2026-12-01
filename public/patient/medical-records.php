<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$page_title = 'Medical Records';
require_once __DIR__ . '/header.php';

$records = [];
$load_error = false;

try {
    $statement = db()->prepare(
        "SELECT
            mr.id,
            mr.diagnosis,
            mr.symptoms,
            mr.treatment,
            mr.notes,
            mr.recorded_at,
            s.name AS service_name,
            u.full_name AS doctor_name,
            a.appointment_date
         FROM medical_records mr
         INNER JOIN appointments a ON a.id = mr.appointment_id
         INNER JOIN medical_services s ON s.id = a.service_id
         INNER JOIN users u ON u.id = mr.doctor_id
         WHERE mr.patient_id = :patient_id
         ORDER BY mr.recorded_at DESC"
    );

    $statement->execute(['patient_id' => current_user_id()]);
    $records = $statement->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $exception) {
    error_log('Patient medical records error: ' . $exception->getMessage());
    $load_error = true;
}
?>

<div class="page-intro">
    <div>
        <span class="section-eyebrow">YOUR HEALTH HISTORY</span>
        <h2>Medical Records</h2>
        <p>Review the clinical information recorded during your consultations.</p>
    </div>
</div>

<?php if ($load_error): ?>

    <div class="dashboard-alert">
        Unable to load your medical records. Please try again later.
    </div>

<?php elseif (empty($records)): ?>

    <div class="dashboard-panel">
        <div class="empty-state">
            <div class="empty-state-icon">▤</div>
            <h3>No medical records available</h3>
            <p>
                Medical records created by your doctor after consultations
                will appear here.
            </p>
        </div>
    </div>

<?php else: ?>

    <div class="records-page-list">

        <?php foreach ($records as $record): ?>

            <article class="medical-record-panel">

                <div class="medical-record-header">
                    <div>
                        <span class="section-eyebrow">
                            <?= e(date('d M Y', strtotime($record['recorded_at']))) ?>
                        </span>

                        <h3><?= e($record['diagnosis']) ?></h3>

                        <p>
                            <?= e($record['service_name']) ?>
                            · Dr. <?= e($record['doctor_name']) ?>
                        </p>
                    </div>

                    <div class="record-icon">▤</div>
                </div>

                <div class="medical-record-body">

                    <?php if ($record['symptoms']): ?>
                        <div class="record-detail">
                            <h4>Symptoms</h4>
                            <p><?= nl2br(e($record['symptoms'])) ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if ($record['treatment']): ?>
                        <div class="record-detail">
                            <h4>Treatment</h4>
                            <p><?= nl2br(e($record['treatment'])) ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if ($record['notes']): ?>
                        <div class="record-detail">
                            <h4>Clinical Notes</h4>
                            <p><?= nl2br(e($record['notes'])) ?></p>
                        </div>
                    <?php endif; ?>

                </div>

            </article>

        <?php endforeach; ?>

    </div>

<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
