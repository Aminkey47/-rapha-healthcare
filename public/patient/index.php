<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$page_title = 'Overview';

require_once __DIR__ . '/header.php';

$patient_id = current_user_id();

$statistics = [
    'total' => 0,
    'upcoming' => 0,
    'completed' => 0,
    'records' => 0
];

$upcoming_appointment = null;
$recent_appointments = [];
$recent_records = [];
$dashboard_error = false;

try {

    /*
    |--------------------------------------------------------------------------
    | Appointment statistics
    |--------------------------------------------------------------------------
    */

    $statement = db()->prepare(
        "SELECT
            COUNT(*) AS total,
            SUM(
                CASE
                    WHEN status IN ('pending', 'approved')
                    AND appointment_date >= CURDATE()
                    THEN 1 ELSE 0
                END
            ) AS upcoming,
            SUM(
                CASE
                    WHEN status = 'completed'
                    THEN 1 ELSE 0
                END
            ) AS completed
         FROM appointments
         WHERE patient_id = :patient_id"
    );

    $statement->execute(['patient_id' => $patient_id]);

    $result = $statement->fetch(PDO::FETCH_ASSOC);

    if ($result) {
        $statistics['total'] = (int) $result['total'];
        $statistics['upcoming'] = (int) $result['upcoming'];
        $statistics['completed'] = (int) $result['completed'];
    }

    /*
    |--------------------------------------------------------------------------
    | Medical record count
    |--------------------------------------------------------------------------
    */

    $statement = db()->prepare(
        'SELECT COUNT(*)
         FROM medical_records
         WHERE patient_id = :patient_id'
    );

    $statement->execute(['patient_id' => $patient_id]);

    $statistics['records'] = (int) $statement->fetchColumn();

    /*
    |--------------------------------------------------------------------------
    | Next upcoming appointment
    |--------------------------------------------------------------------------
    */

    $statement = db()->prepare(
        "SELECT
            a.id,
            a.appointment_date,
            a.appointment_time,
            a.status,
            a.payment_status,
            a.amount_due,
            s.name AS service_name,
            u.full_name AS doctor_name
         FROM appointments a
         INNER JOIN medical_services s
            ON a.service_id = s.id
         LEFT JOIN users u
            ON a.doctor_id = u.id
         WHERE a.patient_id = :patient_id
           AND a.status IN ('pending', 'approved')
           AND a.appointment_date >= CURDATE()
         ORDER BY a.appointment_date ASC, a.appointment_time ASC
         LIMIT 1"
    );

    $statement->execute(['patient_id' => $patient_id]);

    $upcoming_appointment = $statement->fetch(PDO::FETCH_ASSOC) ?: null;

    /*
    |--------------------------------------------------------------------------
    | Recent appointments
    |--------------------------------------------------------------------------
    */

    $statement = db()->prepare(
        "SELECT
            a.id,
            a.appointment_date,
            a.appointment_time,
            a.status,
            a.payment_status,
            s.name AS service_name,
            u.full_name AS doctor_name
         FROM appointments a
         INNER JOIN medical_services s
            ON a.service_id = s.id
         LEFT JOIN users u
            ON a.doctor_id = u.id
         WHERE a.patient_id = :patient_id
         ORDER BY a.created_at DESC
         LIMIT 5"
    );

    $statement->execute(['patient_id' => $patient_id]);

    $recent_appointments = $statement->fetchAll(PDO::FETCH_ASSOC);

    /*
    |--------------------------------------------------------------------------
    | Recent medical records
    |--------------------------------------------------------------------------
    */

    $statement = db()->prepare(
        "SELECT
            mr.id,
            mr.diagnosis,
            mr.recorded_at,
            s.name AS service_name,
            u.full_name AS doctor_name
         FROM medical_records mr
         INNER JOIN appointments a
            ON mr.appointment_id = a.id
         INNER JOIN medical_services s
            ON a.service_id = s.id
         INNER JOIN users u
            ON mr.doctor_id = u.id
         WHERE mr.patient_id = :patient_id
         ORDER BY mr.recorded_at DESC
         LIMIT 4"
    );

    $statement->execute(['patient_id' => $patient_id]);

    $recent_records = $statement->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $exception) {

    error_log('Patient dashboard error: ' . $exception->getMessage());

    $dashboard_error = true;
}

/*
|--------------------------------------------------------------------------
| Display helpers
|--------------------------------------------------------------------------
*/

function patient_status_class(string $status): string
{
    return match ($status) {
        'approved' => 'status-approved',
        'pending' => 'status-pending',
        'completed' => 'status-completed',
        'rejected' => 'status-rejected',
        'cancelled' => 'status-cancelled',
        default => 'status-pending'
    };
}

function patient_format_date(string $date): string
{
    return date('d M Y', strtotime($date));
}

?>

<!-- Welcome section -->

<div class="welcome-section">

    <div class="welcome-content">

        <span class="welcome-label">YOUR HEALTH, OUR PRIORITY</span>

        <h2>
            Welcome back, <?= e(explode(' ', trim($patient_user['name']))[0]) ?>!
        </h2>

        <p>
            Here's an overview of your healthcare journey.
            Stay informed and take charge of your health.
        </p>

        <a href="<?= e(APP_URL) ?>/patient/book-appointment.php" class="welcome-button">
            Book an Appointment
            <span>→</span>
        </a>

    </div>

    <div class="welcome-decoration">
        <div class="welcome-circle circle-one"></div>
        <div class="welcome-circle circle-two"></div>
        <div class="welcome-icon">+</div>
    </div>

</div>

<?php if ($dashboard_error): ?>

    <div class="dashboard-alert">
        <strong>Unable to load your dashboard.</strong>
        <span>Please refresh the page or try again later.</span>
    </div>

<?php else: ?>

    <!-- Statistics -->

    <section class="statistics-grid">

        <article class="stat-card">

            <div class="stat-top">
                <div class="stat-icon icon-blue">▦</div>
                <span class="stat-caption">ALL BOOKINGS</span>
            </div>

            <h3><?= $statistics['total'] ?></h3>

            <p>Total appointments</p>

        </article>

        <article class="stat-card">

            <div class="stat-top">
                <div class="stat-icon icon-purple">◷</div>
                <span class="stat-caption">UPCOMING</span>
            </div>

            <h3><?= $statistics['upcoming'] ?></h3>

            <p>Upcoming appointments</p>

        </article>

        <article class="stat-card">

            <div class="stat-top">
                <div class="stat-icon icon-green">✓</div>
                <span class="stat-caption">COMPLETED</span>
            </div>

            <h3><?= $statistics['completed'] ?></h3>

            <p>Completed appointments</p>

        </article>

        <article class="stat-card">

            <div class="stat-top">
                <div class="stat-icon icon-orange">▤</div>
                <span class="stat-caption">HEALTH HISTORY</span>
            </div>

            <h3><?= $statistics['records'] ?></h3>

            <p>Medical records</p>

        </article>

    </section>

    <!-- Upcoming appointment -->

    <section class="dashboard-section">

        <div class="section-heading">
            <div>
                <span class="section-eyebrow">YOUR NEXT VISIT</span>
                <h2>Upcoming Appointment</h2>
            </div>

            <a href="<?= e(APP_URL) ?>/patient/appointments.php">
                View All →
            </a>
        </div>

        <?php if ($upcoming_appointment): ?>

            <article class="upcoming-card">

                <div class="appointment-date-block">

                    <span>
                        <?= e(date('M', strtotime($upcoming_appointment['appointment_date']))) ?>
                    </span>

                    <strong>
                        <?= e(date('d', strtotime($upcoming_appointment['appointment_date']))) ?>
                    </strong>

                    <small>
                        <?= e(date('Y', strtotime($upcoming_appointment['appointment_date']))) ?>
                    </small>

                </div>

                <div class="upcoming-details">

                    <span class="appointment-type">
                        <?= e($upcoming_appointment['service_name']) ?>
                    </span>

                    <h3>
                        <?= e($upcoming_appointment['doctor_name'] ?? 'Doctor not yet assigned') ?>
                    </h3>

                    <div class="appointment-meta">

                        <span>
                            ◷
                            <?= e(date('h:i A', strtotime($upcoming_appointment['appointment_time']))) ?>
                        </span>

                        <span>
                            #<?= (int) $upcoming_appointment['id'] ?>
                        </span>

                    </div>

                </div>

                <div class="upcoming-status">

                    <span class="status-badge <?= e(patient_status_class($upcoming_appointment['status'])) ?>">
                        <?= e(ucfirst($upcoming_appointment['status'])) ?>
                    </span>

                    <small>
                        <?= e(ucfirst($upcoming_appointment['payment_status'])) ?>
                    </small>

                </div>

            </article>

        <?php else: ?>

            <div class="empty-state">

                <div class="empty-state-icon">▦</div>

                <h3>No upcoming appointments</h3>

                <p>
                    You don't have any upcoming appointments.
                    When you book one, it will appear here.
                </p>

                <a href="<?= e(APP_URL) ?>/patient/book-appointment.php" class="btn-primary">
                    Book an Appointment
                </a>

            </div>

        <?php endif; ?>

    </section>

    <!-- Recent appointments -->

    <section class="dashboard-section">

        <div class="section-heading">

            <div>
                <span class="section-eyebrow">YOUR ACTIVITY</span>
                <h2>Recent Appointments</h2>
            </div>

            <a href="<?= e(APP_URL) ?>/patient/appointments.php">
                View All →
            </a>

        </div>

        <div class="dashboard-panel">

            <?php if (!empty($recent_appointments)): ?>

                <div class="table-responsive">

                    <table class="appointments-table">

                        <thead>
                            <tr>
                                <th>Service</th>
                                <th>Doctor</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Payment</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($recent_appointments as $appointment): ?>

                                <tr>

                                    <td>
                                        <strong>
                                            <?= e($appointment['service_name']) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= e($appointment['doctor_name'] ?? 'Not assigned') ?>
                                    </td>

                                    <td>
                                        <?= e(patient_format_date($appointment['appointment_date'])) ?>
                                    </td>

                                    <td>
                                        <span class="status-badge <?= e(patient_status_class($appointment['status'])) ?>">
                                            <?= e(ucfirst($appointment['status'])) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="payment-label <?= $appointment['payment_status'] === 'paid' ? 'payment-paid' : 'payment-unpaid' ?>">
                                            <?= e(ucfirst($appointment['payment_status'])) ?>
                                        </span>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="empty-state compact-empty">

                    <div class="empty-state-icon">▦</div>

                    <h3>No appointments yet</h3>

                    <p>Your appointment history will appear here.</p>

                    <a href="<?= e(APP_URL) ?>/patient/book-appointment.php" class="btn-primary">
                        Book an Appointment
                    </a>

                </div>

            <?php endif; ?>

        </div>

    </section>

    <!-- Recent medical records -->

    <section class="dashboard-section">

        <div class="section-heading">

            <div>
                <span class="section-eyebrow">YOUR HEALTH HISTORY</span>
                <h2>Recent Medical Records</h2>
            </div>

            <a href="<?= e(APP_URL) ?>/patient/medical-records.php">
                View All →
            </a>

        </div>

        <div class="records-grid">

            <?php if (!empty($recent_records)): ?>

                <?php foreach ($recent_records as $record): ?>

                    <article class="record-card">

                        <div class="record-card-top">

                            <div class="record-icon">▤</div>

                            <span>
                                <?= e(patient_format_date($record['recorded_at'])) ?>
                            </span>

                        </div>

                        <h3><?= e($record['diagnosis']) ?></h3>

                        <p><?= e($record['service_name']) ?></p>

                        <div class="record-doctor">
                            Recorded by <?= e($record['doctor_name']) ?>
                        </div>

                    </article>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="dashboard-panel records-empty">

                    <div class="empty-state compact-empty">

                        <div class="empty-state-icon">▤</div>

                        <h3>No medical records yet</h3>

                        <p>
                            Your medical records will appear here
                            when they are added by your doctor.
                        </p>

                    </div>

                </div>

            <?php endif; ?>

        </div>

    </section>

<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
