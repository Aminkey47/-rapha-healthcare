<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/session.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/role-guard.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/payment-functions.php';
require_once dirname(__DIR__, 2) . '/includes/payment-gateways/paystack.php';

require_role('patient');

$reference = trim((string) ($_GET['reference'] ?? ''));

if (
    $reference === ''
    || !preg_match('/^[A-Za-z0-9.=\\-]+$/', $reference)
) {
    header('Location: ' . APP_URL . '/payment/failed.php');
    exit;
}

try {
    $payment = payment_find_by_reference($reference);

    if (
        !$payment
        || $payment['method'] !== 'paystack'
        || (int) $payment['patient_id'] !== current_user_id()
    ) {
        throw new RuntimeException('Payment reference not recognised.');
    }

    $response = paystack_request(
        'transaction/verify/' . rawurlencode($reference)
    );

    $transaction = $response['data'] ?? [];

    $expectedAmount = payment_amount_to_minor_units(
        $payment['amount']
    );

    $validTransaction =
        ($transaction['status'] ?? '') === 'success'
        && ($transaction['reference'] ?? '') === $reference
        && (int) ($transaction['amount'] ?? 0) === $expectedAmount
        && ($transaction['currency'] ?? '') === 'KES';

    if (!$validTransaction) {
        if (
            in_array(
                $transaction['status'] ?? '',
                ['failed', 'abandoned'],
                true
            )
        ) {
            payment_mark_failed($reference);
        }

        throw new RuntimeException(
            'Paystack has not confirmed a successful payment. Your appointment remains unpaid.'
        );
    }

    if (!payment_mark_success($reference)) {
        throw new RuntimeException(
            'Payment verification succeeded, but the appointment could not be updated. Please contact the hospital.'
        );
    }

    header(
        'Location: ' . APP_URL
            . '/payment/success.php?reference='
            . rawurlencode($reference),
        true,
        303
    );

    exit;

} catch (Throwable $exception) {
    error_log(
        'PAYSTACK DEBUG: ' . $exception->getMessage()
    );

    header(
        'Location: ' . APP_URL
            . '/payment/failed.php?reason=verification',
        true,
        303
    );

    exit;
}