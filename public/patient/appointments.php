<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$page_title = 'My Appointments';
require_once __DIR__ . '/header.php';

$appointments = [];
$load_error = false;

try {
    $statement = db()->prepare(
        "SELECT
            a.id,
            a.appointment_date,
            a.appointment_time,
            a.reason,
            a.amount_due,
            a.status,
            a.payment_status,
            a.created_at,
            s.name AS service_name,
            u.full_name AS doctor_name
         FROM appointments a
         INNER JOIN medical_services s ON s.id = a.service_id
         LEFT JOIN users u ON u.id = a.doctor_id
         WHERE a.patient_id = :patient_id
         ORDER BY a.appointment_date DESC, a.appointment_time DESC"
    );

    $statement->execute(['patient_id' => current_user_id()]);
    $appointments = $statement->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $exception) {
    error_log('Patient appointments error: ' . $exception->getMessage());
    $load_error = true;
}

function appointment_badge(string $status): string
{
    return match ($status) {
        'approved' => 'status-approved',
        'pending' => 'status-pending',
        'completed' => 'status-completed',
        'rejected', 'cancelled' => 'status-cancelled',
        default => 'status-pending'
    };
}
?>

<div class="page-intro">
    <div>
        <span class="section-eyebrow">YOUR BOOKINGS</span>
        <h2>My Appointments</h2>
        <p>View and keep track of your hospital appointments.</p>
    </div>

    <a href="<?= e(APP_URL) ?>/patient/book-appointment.php"
       class="btn-primary">
        + Book Appointment
    </a>
</div>

<?php if (isset($_GET['booked'])): ?>
    <div class="success-alert">
        Your appointment request has been submitted successfully.
        It is awaiting confirmation.
    </div>
<?php endif; ?>

<?php if ($load_error): ?>

    <div class="dashboard-alert">
        Unable to load your appointments. Please try again later.
    </div>

<?php elseif (empty($appointments)): ?>

    <div class="dashboard-panel">
        <div class="empty-state">
            <div class="empty-state-icon">▦</div>
            <h3>You have no appointments yet</h3>
            <p>Your appointment bookings will appear here once you make a request.</p>
            <a href="<?= e(APP_URL) ?>/patient/book-appointment.php" class="btn-primary">
                Book Your First Appointment
            </a>
        </div>
    </div>

<?php else: ?>

    <div class="appointments-list">

        <?php foreach ($appointments as $appointment): ?>

            <article class="appointment-list-card">

                <div class="appointment-list-main">

                    <div class="appointment-list-icon">▦</div>

                    <div class="appointment-list-details">
                        <span class="appointment-reference">
                            APPOINTMENT #<?= (int) $appointment['id'] ?>
                        </span>

                        <h3><?= e($appointment['service_name']) ?></h3>

                        <p>
                            Doctor:
                            <?= e($appointment['doctor_name'] ?? 'Not assigned yet') ?>
                        </p>

                        <?php if (!empty($appointment['reason'])): ?>
                            <p><?= e($appointment['reason']) ?></p>
                        <?php endif; ?>
                    </div>

                </div>

                <div class="appointment-list-date">
                    <strong>
                        <?= e(date('d M Y', strtotime($appointment['appointment_date']))) ?>
                    </strong>
                    <span>
                        <?= e(date('h:i A', strtotime($appointment['appointment_time']))) ?>
                    </span>
                </div>

                <div class="appointment-list-status">
                    <span class="status-badge <?= e(appointment_badge($appointment['status'])) ?>">
                        <?= e(ucfirst($appointment['status'])) ?>
                    </span>

                    <span class="payment-label <?= $appointment['payment_status'] === 'paid' ? 'payment-paid' : 'payment-unpaid' ?>">
                        <?= e(ucfirst($appointment['payment_status'])) ?>
                    </span>

                    <strong>
                        <?= e(format_currency($appointment['amount_due'])) ?>
                    </strong>

                    <?php if (
                        $appointment['status'] === 'approved' &&
                        $appointment['payment_status'] === 'unpaid'
                    ): ?>
                        <a
                            href="<?= e(APP_URL) ?>/payment/pay.php?appointment_id=<?= (int) $appointment['id'] ?>"
                            class="btn-primary"
                        >
                            Pay Now
                        </a>
                    <?php endif; ?>

                </div>

            </article>

        <?php endforeach; ?>

    </div>

<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
