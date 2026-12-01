<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$page_title = 'Prescriptions';
require_once __DIR__ . '/header.php';

$prescriptions = [];
$load_error = false;

try {
    $statement = db()->prepare(
        "SELECT
            p.id,
            p.medication_name,
            p.dosage,
            p.frequency,
            p.duration,
            p.instructions,
            p.created_at,
            mr.diagnosis,
            u.full_name AS doctor_name
         FROM prescriptions p
         INNER JOIN medical_records mr
            ON mr.id = p.medical_record_id
         INNER JOIN appointments a
            ON a.id = mr.appointment_id
         INNER JOIN users u
            ON u.id = mr.doctor_id
         WHERE mr.patient_id = :patient_id
         ORDER BY p.created_at DESC"
    );

    $statement->execute(['patient_id' => current_user_id()]);
    $prescriptions = $statement->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $exception) {
    error_log('Patient prescriptions error: ' . $exception->getMessage());
    $load_error = true;
}
?>

<div class="page-intro">
    <div>
        <span class="section-eyebrow">YOUR MEDICATION</span>
        <h2>Prescriptions</h2>
        <p>View medications and instructions prescribed by your doctor.</p>
    </div>
</div>

<?php if ($load_error): ?>

    <div class="dashboard-alert">
        Unable to load your prescriptions. Please try again later.
    </div>

<?php elseif (empty($prescriptions)): ?>

    <div class="dashboard-panel">
        <div class="empty-state">
            <div class="empty-state-icon">✚</div>
            <h3>No prescriptions available</h3>
            <p>
                Prescriptions issued by your doctor will appear here
                after they are recorded.
            </p>
        </div>
    </div>

<?php else: ?>

    <div class="prescriptions-grid">

        <?php foreach ($prescriptions as $prescription): ?>

            <article class="prescription-card">

                <div class="prescription-card-header">
                    <div class="prescription-icon">✚</div>

                    <span class="prescription-date">
                        <?= e(date('d M Y', strtotime($prescription['created_at']))) ?>
                    </span>
                </div>

                <h3><?= e($prescription['medication_name']) ?></h3>

                <p class="prescription-diagnosis">
                    Related diagnosis: <?= e($prescription['diagnosis']) ?>
                </p>

                <div class="prescription-details">

                    <div>
                        <span>Dosage</span>
                        <strong><?= e($prescription['dosage']) ?></strong>
                    </div>

                    <?php if ($prescription['frequency']): ?>
                        <div>
                            <span>Frequency</span>
                            <strong><?= e($prescription['frequency']) ?></strong>
                        </div>
                    <?php endif; ?>

                    <?php if ($prescription['duration']): ?>
                        <div>
                            <span>Duration</span>
                            <strong><?= e($prescription['duration']) ?></strong>
                        </div>
                    <?php endif; ?>

                </div>

                <?php if ($prescription['instructions']): ?>
                    <div class="prescription-instructions">
                        <strong>Doctor's Instructions</strong>
                        <p><?= nl2br(e($prescription['instructions'])) ?></p>
                    </div>
                <?php endif; ?>

                <div class="prescription-doctor">
                    Prescribed by Dr. <?= e($prescription['doctor_name']) ?>
                </div>

            </article>

        <?php endforeach; ?>

    </div>

<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
