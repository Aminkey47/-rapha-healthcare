<?php

declare(strict_types=1);

$page_title = 'Dashboard';

require_once __DIR__ . '/header.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

$doctor_id = current_user_id();

$total_appointments = 0;
$total_patients = 0;
$pending_appointments = 0;
$total_records = 0;
$recent_appointments = [];
$dashboard_error = false;

try {
    $pdo = db();

    // Total appointments assigned to this doctor.
    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM appointments
         WHERE doctor_id = :doctor_id"
    );
    $stmt->execute(['doctor_id' => $doctor_id]);
    $total_appointments = (int) $stmt->fetchColumn();

    // Unique patients who have appointments with this doctor.
    $stmt = $pdo->prepare(
        "SELECT COUNT(DISTINCT patient_id)
         FROM appointments
         WHERE doctor_id = :doctor_id"
    );
    $stmt->execute(['doctor_id' => $doctor_id]);
    $total_patients = (int) $stmt->fetchColumn();

    // Appointments awaiting a decision.
    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM appointments
         WHERE doctor_id = :doctor_id
         AND status = 'pending'"
    );
    $stmt->execute(['doctor_id' => $doctor_id]);
    $pending_appointments = (int) $stmt->fetchColumn();

    // Medical records created by this doctor.
    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM medical_records
         WHERE doctor_id = :doctor_id"
    );
    $stmt->execute(['doctor_id' => $doctor_id]);
    $total_records = (int) $stmt->fetchColumn();

    // Latest appointments assigned to this doctor.
    $stmt = $pdo->prepare(
        "SELECT
            a.id,
            a.appointment_date,
            a.appointment_time,
            a.status,
            a.payment_status,
            a.amount_due,
            a.reason,
            patient.full_name AS patient_name,
            service.name AS service_name
         FROM appointments a
         INNER JOIN users patient
            ON patient.id = a.patient_id
         INNER JOIN medical_services service
            ON service.id = a.service_id
         WHERE a.doctor_id = :doctor_id
         ORDER BY
            a.appointment_date DESC,
            a.appointment_time DESC
         LIMIT 8"
    );

    $stmt->execute(['doctor_id' => $doctor_id]);
    $recent_appointments = $stmt->fetchAll();

} catch (Throwable $exception) {
    error_log(
        'Doctor dashboard error: ' . $exception->getMessage()
    );

    $dashboard_error = true;
}

$status_labels = [
    'pending' => 'Pending',
    'approved' => 'Approved',
    'rejected' => 'Rejected',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled'
];
?>

<section class="welcome-section">
    <div>
        <p class="welcome-eyebrow">DOCTOR WORKSPACE</p>

        <h2>
            Welcome back, Dr. <?= e($doctor_user['name']) ?>
        </h2>

        <p class="welcome-description">
            Here's an overview of your appointments and patient activity.
        </p>
    </div>

    <div class="welcome-date">
        <span>Today</span>
        <strong><?= e(date('d M Y')) ?></strong>
    </div>
</section>

<?php if ($dashboard_error): ?>

    <div class="dashboard-alert dashboard-alert-error">
        We couldn't load your dashboard information.
        Please refresh the page or contact the administrator if the
        problem continues.
    </div>

<?php else: ?>

    <section class="stats-grid">

        <article class="stat-card">
            <div class="stat-card-top">
                <span class="stat-icon stat-icon-teal">▦</span>
                <span class="stat-caption">All time</span>
            </div>

            <p class="stat-value">
                <?= number_format($total_appointments) ?>
            </p>

            <h3>Total appointments</h3>
            <p class="stat-description">Appointments assigned to you</p>
        </article>

        <article class="stat-card">
            <div class="stat-card-top">
                <span class="stat-icon stat-icon-blue">♧</span>
                <span class="stat-caption">All time</span>
            </div>

            <p class="stat-value">
                <?= number_format($total_patients) ?>
            </p>

            <h3>My patients</h3>
            <p class="stat-description">Unique patients you've attended</p>
        </article>

        <article class="stat-card">
            <div class="stat-card-top">
                <span class="stat-icon stat-icon-orange">◷</span>
                <span class="stat-caption">Needs attention</span>
            </div>

            <p class="stat-value">
                <?= number_format($pending_appointments) ?>
            </p>

            <h3>Pending appointments</h3>
            <p class="stat-description">Awaiting your decision</p>
        </article>

        <article class="stat-card">
            <div class="stat-card-top">
                <span class="stat-icon stat-icon-purple">▤</span>
                <span class="stat-caption">All time</span>
            </div>

            <p class="stat-value">
                <?= number_format($total_records) ?>
            </p>

            <h3>Medical records</h3>
            <p class="stat-description">Records created by you</p>
        </article>

    </section>

    <section class="dashboard-panel">

        <div class="panel-heading">
            <div>
                <h2>Recent appointments</h2>
                <p>Your latest assigned patient appointments</p>
            </div>

            <a
                href="<?= e(APP_URL) ?>/doctor/appointments.php"
                class="panel-link"
            >
                View all appointments →
            </a>
        </div>

        <?php if (empty($recent_appointments)): ?>

            <div class="empty-state">
                <div class="empty-state-icon">▦</div>
                <h3>No appointments yet</h3>
                <p>
                    Appointments assigned to you will appear here.
                </p>
            </div>

        <?php else: ?>

            <div class="table-responsive">
                <table class="appointments-table">
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Service</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Payment</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($recent_appointments as $appointment): ?>

                            <?php
                            $status = $appointment['status'];
                            $status_label = $status_labels[$status] ?? 'Unknown';
                            ?>

                            <tr>
                                <td>
                                    <div class="patient-cell">
                                        <span class="patient-avatar">
                                            <?= e(
                                                strtoupper(
                                                    substr(
                                                        $appointment['patient_name'],
                                                        0,
                                                        1
                                                    )
                                                )
                                            ) ?>
                                        </span>

                                        <strong>
                                            <?= e($appointment['patient_name']) ?>
                                        </strong>
                                    </div>
                                </td>

                                <td><?= e($appointment['service_name']) ?></td>

                                <td>
                                    <?= e(
                                        date(
                                            'd M Y',
                                            strtotime($appointment['appointment_date'])
                                        )
                                    ) ?>
                                </td>

                                <td>
                                    <?= e(
                                        date(
                                            'h:i A',
                                            strtotime($appointment['appointment_time'])
                                        )
                                    ) ?>
                                </td>

                                <td>
                                    <span class="payment-status payment-<?= e($appointment['payment_status']) ?>">
                                        <?= e(ucfirst($appointment['payment_status'])) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="appointment-status status-<?= e($status) ?>">
                                        <?= e($status_label) ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>

    </section>

<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>
