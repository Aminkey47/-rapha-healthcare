<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/session.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/role-guard.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/payment-functions.php';
require_once dirname(__DIR__, 2) . '/includes/csrf.php';

require_role('patient');

$page_title = 'Make Payment';

$appointmentId = filter_input(INPUT_GET, 'appointment_id', FILTER_VALIDATE_INT);

if (!$appointmentId || $appointmentId < 1) {
    header('Location: ' . APP_URL . '/patient/appointments.php');
    exit;
}

$appointment = payment_get_eligible_appointment(
    (int) $appointmentId,
    current_user_id()
);

if (!$appointment) {
    header('Location: ' . APP_URL . '/patient/appointments.php?payment_error=unavailable');
    exit;
}

require_once dirname(__DIR__) . '/patient/header.php';

?>

<div class="page-intro">
    <div>
        <span class="section-eyebrow">SECURE CHECKOUT</span>
        <h2>Make Payment</h2>
        <p>Choose your preferred payment method to complete your appointment booking.</p>
    </div>
</div>

<div class="dashboard-panel" style="max-width: 720px; margin: 0 auto; padding: 28px;">

    <h3 style="font-size: 20px; font-weight: 700; margin-bottom: 20px;">
        Appointment Summary
    </h3>

    <div style="display: grid; gap: 14px; margin-bottom: 25px;">

        <div style="display: flex; justify-content: space-between; gap: 15px;">
            <span>Appointment</span>
            <strong>#<?= (int) $appointment['id'] ?></strong>
        </div>

        <div style="display: flex; justify-content: space-between; gap: 15px;">
            <span>Service</span>
            <strong><?= e($appointment['service_name']) ?></strong>
        </div>

        <div style="display: flex; justify-content: space-between; gap: 15px;">
            <span>Date</span>
            <strong><?= e(date('d M Y', strtotime($appointment['appointment_date']))) ?></strong>
        </div>

        <div style="display: flex; justify-content: space-between; gap: 15px;">
            <span>Appointment time</span>
            <strong><?= e(date('h:i A', strtotime($appointment['appointment_time']))) ?></strong>
        </div>

        <div style="display: flex; justify-content: space-between; gap: 15px;">
            <span>Payment status</span>
            <strong>Unpaid</strong>
        </div>

    </div>

    <div style="padding: 20px; background: #eff6ff; border-radius: 12px; margin-bottom: 25px;">
        <span style="color: #475569;">Total amount payable</span>
        <div style="font-size: 30px; font-weight: 800; color: #1d4ed8; margin-top: 5px;">
            <?= e(format_currency($appointment['amount_due'])) ?>
        </div>
    </div>

    <form action="<?= e(APP_URL) ?>/payment/processing.php" method="POST">

        <?= csrf_field() ?>

        <input
            type="hidden"
            name="appointment_id"
            value="<?= (int) $appointment['id'] ?>"
        >

        <h3 style="font-size: 18px; font-weight: 700; margin-bottom: 15px;">
            Select Payment Method
        </h3>

        <label style="display: flex; align-items: center; gap: 12px; border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; margin-bottom: 12px; cursor: pointer;">
            <input
                type="radio"
                name="method"
                value="mpesa"
                required
            >
            <span>
                <strong style="display: block;">M-Pesa</strong>
                <small>Pay securely using an M-Pesa STK Push.</small>
            </span>
        </label>

        <label style="display: flex; align-items: center; gap: 12px; border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; margin-bottom: 20px; cursor: pointer;">
            <input
                type="radio"
                name="method"
                value="paystack"
                required
            >
            <span>
                <strong style="display: block;">Paystack</strong>
                <small>Continue to Paystack's secure checkout.</small>
            </span>
        </label>

        <div style="margin-bottom: 20px;">
            <label for="phone" style="display: block; font-weight: 600; margin-bottom: 8px;">
                M-Pesa phone number
            </label>

            <input
                type="tel"
                id="phone"
                name="phone"
                placeholder="07XXXXXXXX or 2547XXXXXXXX"
                autocomplete="tel"
                style="width: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px;"
            >

            <small style="color: #64748b;">
                Required only when M-Pesa is selected.
            </small>
        </div>

        <button type="submit" class="btn-primary" style="width: 100%; border: none; cursor: pointer;">
            Continue to Payment
        </button>

    </form>

    <div style="margin-top: 20px; text-align: center;">
        <a href="<?= e(APP_URL) ?>/patient/appointments.php">
            Cancel and return to appointments
        </a>
    </div>

</div>

<?php require_once dirname(__DIR__) . '/patient/footer.php'; ?>
