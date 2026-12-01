<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/session.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/role-guard.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/csrf.php';
require_once dirname(__DIR__, 2) . '/includes/email-notifications.php';

require_role('patient');

$page_title = 'Book Appointment';

$errors = [];
$success = '';

$service_id = '';
$doctor_id = '';
$appointment_date = '';
$appointment_time = '';
$reason = '';

try {
    $services = db()->query(
        "SELECT id, name, description, price
         FROM medical_services
         WHERE is_active = 1
         ORDER BY name ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    $doctors = db()->query(
        "SELECT u.id, u.full_name, dp.specialization
         FROM users u
         INNER JOIN roles r ON r.id = u.role_id
         LEFT JOIN doctor_profiles dp ON dp.user_id = u.id
         WHERE r.name = 'doctor'
           AND u.is_active = 1
         ORDER BY u.full_name ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $exception) {
    error_log('Appointment booking data error: ' . $exception->getMessage());

    $services = [];
    $doctors = [];

    $errors[] = 'Unable to load appointment options. Please try again later.';
}

/*
|--------------------------------------------------------------------------
| PROCESS APPOINTMENT FORM BEFORE DISPLAYING HTML
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    require_valid_csrf_token();

    $service_id = trim($_POST['service_id'] ?? '');
    $doctor_id = trim($_POST['doctor_id'] ?? '');
    $appointment_date = trim($_POST['appointment_date'] ?? '');
    $appointment_time = trim($_POST['appointment_time'] ?? '');
    $reason = trim($_POST['reason'] ?? '');

    if (!ctype_digit($service_id) || (int) $service_id < 1) {
        $errors[] = 'Please select a medical service.';
    }

    if (
        $doctor_id !== '' &&
        (!ctype_digit($doctor_id) || (int) $doctor_id < 1)
    ) {
        $errors[] = 'Please select a valid doctor.';
    }

    $dateObject = DateTime::createFromFormat('Y-m-d', $appointment_date);

    if (!$dateObject || $dateObject->format('Y-m-d') !== $appointment_date) {
        $errors[] = 'Please select a valid appointment date.';
    } elseif ($appointment_date < date('Y-m-d')) {
        $errors[] = 'Appointment date cannot be in the past.';
    }

    if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $appointment_time)) {
        $errors[] = 'Please select a valid appointment time.';
    }

    if (strlen($reason) > 2000) {
        $errors[] = 'Your reason for the appointment is too long.';
    }

    if (empty($errors)) {

        try {

            $serviceStatement = db()->prepare(
                'SELECT id, price
                 FROM medical_services
                 WHERE id = :id AND is_active = 1'
            );

            $serviceStatement->execute([
                'id' => (int) $service_id
            ]);

            $service = $serviceStatement->fetch(PDO::FETCH_ASSOC);

            if (!$service) {
                $errors[] = 'The selected service is unavailable.';
            }

            if ($doctor_id !== '') {

                $doctorStatement = db()->prepare(
                    "SELECT u.id
                     FROM users u
                     INNER JOIN roles r ON r.id = u.role_id
                     WHERE u.id = :doctor_id
                       AND r.name = 'doctor'
                       AND u.is_active = 1"
                );

                $doctorStatement->execute([
                    'doctor_id' => (int) $doctor_id
                ]);

                if (!$doctorStatement->fetch()) {
                    $errors[] = 'The selected doctor is unavailable.';
                }
            }

            if (empty($errors)) {

                $insert = db()->prepare(
                    "INSERT INTO appointments
                    (
                        patient_id,
                        doctor_id,
                        service_id,
                        appointment_date,
                        appointment_time,
                        reason,
                        amount_due,
                        status,
                        payment_status
                    )
                    VALUES
                    (
                        :patient_id,
                        :doctor_id,
                        :service_id,
                        :appointment_date,
                        :appointment_time,
                        :reason,
                        :amount_due,
                        'pending',
                        'unpaid'
                    )"
                );

                $insert->execute([
                    'patient_id' => current_user_id(),
                    'doctor_id' => $doctor_id === '' ? null : (int) $doctor_id,
                    'service_id' => (int) $service_id,
                    'appointment_date' => $appointment_date,
                    'appointment_time' => $appointment_time . ':00',
                    'reason' => $reason !== '' ? $reason : null,
                    'amount_due' => $service['price']
                ]);

                /*
                |--------------------------------------------------------------------------
                | SEND APPOINTMENT EMAIL NOTIFICATIONS
                |--------------------------------------------------------------------------
                */

                $appointmentId = (int) db()->lastInsertId();

                try {

                    $notificationStatement = db()->prepare(
                        "SELECT
                            a.appointment_date,
                            a.appointment_time,
                            a.reason,
                            a.amount_due,
                            p.full_name AS patient_name,
                            p.email AS patient_email,
                            s.name AS service_name,
                            d.full_name AS doctor_name,
                            d.email AS doctor_email
                         FROM appointments a
                         INNER JOIN users p ON p.id = a.patient_id
                         INNER JOIN medical_services s ON s.id = a.service_id
                         LEFT JOIN users d ON d.id = a.doctor_id
                         WHERE a.id = :appointment_id
                           AND a.patient_id = :patient_id"
                    );

                    $notificationStatement->execute([
                        'appointment_id' => $appointmentId,
                        'patient_id' => current_user_id()
                    ]);

                    $appointment = $notificationStatement->fetch(PDO::FETCH_ASSOC);

                    if ($appointment) {

                        $appointment['appointment_date'] = date(
                            'd M Y',
                            strtotime($appointment['appointment_date'])
                        );

                        $appointment['appointment_time'] = date(
                            'h:i A',
                            strtotime($appointment['appointment_time'])
                        );

                        $appointment['amount_due'] = format_currency(
                            $appointment['amount_due']
                        );

                        /*
                         * 1. Send booking confirmation to the patient.
                         */

                        try {
                            if (!send_patient_booking_email($appointment)) {
                                error_log(
                                    'Patient booking email could not be sent. Appointment ID: '
                                    . $appointmentId
                                );
                            }
                        } catch (Throwable $emailException) {
                            error_log(
                                'Patient booking email error: '
                                . $emailException->getMessage()
                            );
                        }

                        /*
                         * 2. Notify the selected doctor.
                         * No doctor email is sent when no doctor was selected.
                         */

                        if (!empty($appointment['doctor_email'])) {

                            try {
                                if (!send_doctor_booking_email($appointment)) {
                                    error_log(
                                        'Doctor booking email could not be sent. Appointment ID: '
                                        . $appointmentId
                                    );
                                }
                            } catch (Throwable $emailException) {
                                error_log(
                                    'Doctor booking email error: '
                                    . $emailException->getMessage()
                                );
                            }
                        }
                    }

                } catch (Throwable $notificationException) {
                    error_log(
                        'Appointment notification processing error: '
                        . $notificationException->getMessage()
                    );
                }

                redirect(APP_URL . '/patient/appointments.php?booked=1');
            }

        } catch (Throwable $exception) {

            error_log('Appointment booking failed: ' . $exception->getMessage());

            $errors[] = 'We could not complete your booking. Please try again.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| DISPLAY PAGE AFTER FORM PROCESSING
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/header.php';

?>

<div class="page-intro">
    <div>
        <span class="section-eyebrow">SCHEDULE YOUR VISIT</span>
        <h2>Book an Appointment</h2>
        <p>Choose a medical service and a convenient date for your visit.</p>
    </div>
</div>

<?php if ($success): ?>
    <div class="dashboard-alert">
        <?= e($success) ?>
    </div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="form-alert">
        <?php foreach ($errors as $error): ?>
            <p><?= e($error) ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="form-panel">

    <div class="form-panel-heading">
        <div class="form-heading-icon">+</div>

        <div>
            <h3>Appointment Details</h3>
            <p>Complete the form below to request an appointment.</p>
        </div>
    </div>

    <?php if (empty($services)): ?>

        <div class="empty-state">
            <div class="empty-state-icon">▦</div>
            <h3>No services currently available</h3>
            <p>Please contact the hospital administrator for assistance.</p>
        </div>

    <?php else: ?>

        <form method="POST" class="patient-form">

            <?= csrf_field() ?>

            <div class="form-grid">

                <div class="form-group form-full">
                    <label for="service_id">Medical Service *</label>

                    <select id="service_id" name="service_id" required>
                        <option value="">Select a service</option>

                        <?php foreach ($services as $service): ?>

                            <option
                                value="<?= (int) $service['id'] ?>"
                                <?= $service_id == $service['id'] ? 'selected' : '' ?>
                            >
                                <?= e($service['name']) ?> —
                                <?= e(format_currency($service['price'])) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group form-full">
                    <label for="doctor_id">Preferred Doctor</label>

                    <select id="doctor_id" name="doctor_id">

                        <option value="">Any available doctor</option>

                        <?php foreach ($doctors as $doctor): ?>

                            <option
                                value="<?= (int) $doctor['id'] ?>"
                                <?= $doctor_id == $doctor['id'] ? 'selected' : '' ?>
                            >
                                <?= e($doctor['full_name']) ?>

                                <?= !empty($doctor['specialization'])
                                    ? ' — ' . e($doctor['specialization'])
                                    : '' ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <small>You may leave this blank if you have no preference.</small>
                </div>

                <div class="form-group">
                    <label for="appointment_date">Preferred Date *</label>

                    <input
                        type="date"
                        id="appointment_date"
                        name="appointment_date"
                        min="<?= e(date('Y-m-d')) ?>"
                        value="<?= e($appointment_date) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="appointment_time">Preferred Time *</label>

                    <input
                        type="time"
                        id="appointment_time"
                        name="appointment_time"
                        value="<?= e($appointment_time) ?>"
                        required
                    >
                </div>

                <div class="form-group form-full">
                    <label for="reason">Reason for Appointment</label>

                    <textarea
                        id="reason"
                        name="reason"
                        rows="5"
                        maxlength="2000"
                        placeholder="Briefly describe why you would like to see a doctor..."
                    ><?= e($reason) ?></textarea>
                </div>

            </div>

            <div class="form-actions">

                <button type="submit" class="btn-primary">
                    Submit Appointment Request
                    <span>→</span>
                </button>

            </div>

        </form>

    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>
