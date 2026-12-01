<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/session.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/role-guard.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/csrf.php';
require_once dirname(__DIR__, 2) . '/includes/payment-functions.php';
require_once dirname(__DIR__, 2) . '/includes/payment-gateways/daraja.php';
require_once dirname(__DIR__, 2) . '/includes/payment-gateways/paystack.php';

require_role('patient');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . APP_URL . '/patient/appointments.php');
    exit;
}

require_valid_csrf_token();

$appointmentId = filter_input(
    INPUT_POST,
    'appointment_id',
    FILTER_VALIDATE_INT
);

$method = $_POST['method'] ?? '';

if (!$appointmentId || $appointmentId < 1) {
    header('Location: ' . APP_URL . '/patient/appointments.php');
    exit;
}

try {
    if ($method === 'mpesa') {
        $phone = trim((string) ($_POST['phone'] ?? ''));

        if ($phone === '') {
            throw new InvalidArgumentException(
                'Enter your M-Pesa phone number.'
            );
        }

        $result = daraja_initiate_stk_push(
            (int) $appointmentId,
            current_user_id(),
            $phone
        );

        $page_title = 'M-Pesa Payment';

        require_once dirname(__DIR__) . '/patient/header.php';
        ?>

        <div class="dashboard-panel" style="max-width: 650px; margin: 40px auto; padding: 30px; text-align: center;">

            <div style="font-size: 45px; margin-bottom: 15px;">📱</div>

            <h2 style="font-size: 24px; font-weight: 800; margin-bottom: 12px;">
                Check Your Phone
            </h2>

            <p style="color: #475569; margin-bottom: 20px;">
                An M-Pesa payment request has been sent to
                <strong><?= e($phone) ?></strong>.
            </p>

            <p style="margin-bottom: 15px;">
                Enter your M-Pesa PIN on your phone to complete the payment.
            </p>

            <div style="background: #eff6ff; padding: 16px; border-radius: 10px; margin-bottom: 20px;">
                <strong>Payment reference</strong>
                <p><?= e($result['reference']) ?></p>
            </div>

            <p style="color: #64748b; font-size: 14px;">
                Your appointment will only be marked as paid after Daraja confirms the transaction.
            </p>

            <a href="<?= e(APP_URL) ?>/patient/appointments.php" class="btn-primary" style="display: inline-block; margin-top: 20px;">
                Return to Appointments
            </a>

        </div>

        <?php
        require_once dirname(__DIR__) . '/patient/footer.php';
        exit;
    }

    if ($method === 'paystack') {
        $result = paystack_initiate_checkout(
            (int) $appointmentId,
            current_user_id()
        );

        header(
            'Location: ' . $result['authorization_url'],
            true,
            303
        );

        exit;
    }

    throw new InvalidArgumentException('Select a valid payment method.');

} catch (Throwable $exception) {
    error_log(
        'Payment initiation error: ' . $exception->getMessage()
    );

    http_response_code(400);

    $page_title = 'Payment Error';

    require_once dirname(__DIR__) . '/patient/header.php';
    ?>

    <div class="dashboard-panel" style="max-width: 650px; margin: 40px auto; padding: 30px;">

        <h2 style="font-size: 23px; font-weight: 800; color: #dc2626; margin-bottom: 15px;">
            Unable to Start Payment
        </h2>

        <p style="margin-bottom: 20px;">
            <?= e($exception->getMessage()) ?>
        </p>

        <a
            href="<?= e(APP_URL) ?>/payment/pay.php?appointment_id=<?= (int) $appointmentId ?>"
            class="btn-primary"
        >
            Try Again
        </a>

    </div>

    <?php
    require_once dirname(__DIR__) . '/patient/footer.php';
    exit;
}
