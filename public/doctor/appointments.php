<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/role-guard.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/csrf.php';
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/email-notifications.php';

require_role('doctor');

$doctor_id = current_user_id();
$pdo = db();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();

    $appointment_id = filter_input(
        INPUT_POST,
        'appointment_id',
        FILTER_VALIDATE_INT
    );

    $new_status = $_POST['status'] ?? '';

    if (
        !$appointment_id ||
        !in_array($new_status, ['approved', 'rejected', 'completed'], true)
    ) {
        $error = 'Invalid appointment update.';
    } else {
        try {
            $stmt = $pdo->prepare(
                "UPDATE appointments
                 SET status = :status
                 WHERE id = :id
                   AND doctor_id = :doctor_id
                   AND (
                       (status = 'pending' AND :new_status IN ('approved', 'rejected'))
                       OR (status = 'approved' AND :new_status2 = 'completed')
                   )"
            );

            $stmt->execute([
                'status' => $new_status,
                'id' => $appointment_id,
                'doctor_id' => $doctor_id,
                'new_status' => $new_status,
                'new_status2' => $new_status
            ]);

            if ($stmt->rowCount() > 0) {
                $message = 'Appointment updated successfully.';

                if ($new_status === 'approved') {
                    try {
                        $details = $pdo->prepare(
                            "SELECT
                                a.appointment_date,
                                a.appointment_time,
                                u.full_name AS patient_name,
                                u.email AS patient_email,
                                s.name AS service_name,
                                d.full_name AS doctor_name
                             FROM appointments a
                             INNER JOIN users u ON u.id = a.patient_id
                             INNER JOIN medical_services s ON s.id = a.service_id
                             INNER JOIN users d ON d.id = a.doctor_id
                             WHERE a.id = :appointment_id
                               AND a.doctor_id = :doctor_id
                               AND a.status = 'approved'"
                        );

                        $details->execute([
                            'appointment_id' => $appointment_id,
                            'doctor_id' => $doctor_id
                        ]);

                        $appointment = $details->fetch(PDO::FETCH_ASSOC);

                        if ($appointment && !empty($appointment['patient_email'])) {
                            $appointment['appointment_date'] = date(
                                'd M Y',
                                strtotime($appointment['appointment_date'])
                            );

                            $appointment['appointment_time'] = date(
                                'h:i A',
                                strtotime($appointment['appointment_time'])
                            );

                            $emailSent = send_patient_approval_email($appointment);

                            if (!$emailSent) {
                                error_log(
                                    'Patient approval email failed. Appointment ID: '
                                    . $appointment_id
                                );
                            }
                        }
                    } catch (Throwable $emailException) {
                        error_log(
                            'Patient approval email error: '
                            . $emailException->getMessage()
                        );
                    }
                }
            } else {
                $error = 'Appointment could not be updated. It may already have changed.';
            }

        } catch (Throwable $exception) {
            error_log('Doctor appointment update error: ' . $exception->getMessage());
            $error = 'Unable to update the appointment. Please try again.';
        }
    }
}

$stmt = $pdo->prepare(
    "SELECT
        a.*,
        u.full_name AS patient_name,
        u.email AS patient_email,
        u.phone AS patient_phone,
        s.name AS service_name
     FROM appointments a
     INNER JOIN users u ON u.id = a.patient_id
     INNER JOIN medical_services s ON s.id = a.service_id
     WHERE a.doctor_id = :doctor_id
     ORDER BY a.appointment_date DESC, a.appointment_time DESC"
);

$stmt->execute(['doctor_id' => $doctor_id]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Appointments';

require __DIR__ . '/header.php';
?>

<section class="dashboard-panel">
    <div class="panel-heading">
        <div>
            <h2>My appointments</h2>
            <p>Review and manage appointments assigned to you.</p>
        </div>
    </div>

    <?php if ($message): ?>
        <p class="dashboard-alert"><?= e($message) ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="dashboard-alert dashboard-alert-error"><?= e($error) ?></p>
    <?php endif; ?>

    <?php if (!$appointments): ?>
        <div class="empty-state">
            <h3>No appointments found</h3>
            <p>Appointments assigned to you will appear here.</p>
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
                        <th>Reason</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                <?php foreach ($appointments as $a): ?>
                    <tr>
                        <td>
                            <strong><?= e($a['patient_name']) ?></strong><br>
                            <small><?= e($a['patient_email']) ?></small>
                        </td>

                        <td><?= e($a['service_name']) ?></td>

                        <td>
                            <?= e(date('d M Y', strtotime($a['appointment_date']))) ?>
                        </td>

                        <td>
                            <?= e(date('h:i A', strtotime($a['appointment_time']))) ?>
                        </td>

                        <td><?= e($a['reason'] ?? 'Not provided') ?></td>

                        <td><?= e(ucfirst($a['payment_status'])) ?></td>

                        <td>
                            <span class="appointment-status status-<?= e($a['status']) ?>">
                                <?= e(ucfirst($a['status'])) ?>
                            </span>
                        </td>

                        <td>
                            <?php if ($a['status'] === 'pending' || $a['status'] === 'approved'): ?>
                                <form method="POST" class="appointment-action-form">
                                    <?= csrf_field() ?>

                                    <input
                                        type="hidden"
                                        name="appointment_id"
                                        value="<?= (int) $a['id'] ?>"
                                    >

                                    <?php if ($a['status'] === 'pending'): ?>
                                        <button name="status" value="approved" type="submit">
                                            Approve
                                        </button>

                                        <button name="status" value="rejected" type="submit">
                                            Reject
                                        </button>
                                    <?php else: ?>
                                        <button name="status" value="completed" type="submit">
                                            Complete
                                        </button>
                                    <?php endif; ?>
                                </form>
                            <?php else: ?>
                                <span>—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/footer.php'; ?>