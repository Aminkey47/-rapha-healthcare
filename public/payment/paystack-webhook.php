<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/payment-functions.php';
require_once dirname(__DIR__, 2) . '/includes/payment-gateways/paystack.php';

function paystack_webhook_response(int $status): never
{
    http_response_code($status);
    exit;
}

/**
 * Verify the newer Paystack-Signature header.
 */
function paystack_verify_new_signature(
    string $rawBody,
    string $header,
    string $secret
): bool {
    $timestamp = null;
    $signatures = [];

    foreach (explode(',', $header) as $part) {
        $pieces = explode('=', trim($part), 2);

        if (count($pieces) !== 2) {
            continue;
        }

        [$key, $value] = $pieces;

        if ($key === 't') {
            if (!ctype_digit($value) || $timestamp !== null) {
                return false;
            }

            $timestamp = (int) $value;
        }

        if ($key === 'v1') {
            $signatureParts = explode(':', $value, 2);

            if (
                count($signatureParts) === 2
                && preg_match('/^[a-f0-9]{128}$/', $signatureParts[1])
            ) {
                $signatures[] = $signatureParts[1];
            }
        }
    }

    if (
        $timestamp === null
        || empty($signatures)
        || abs(time() - $timestamp) > 300
    ) {
        return false;
    }

    $expected = hash_hmac(
        'sha512',
        $timestamp . '.' . $rawBody,
        $secret
    );

    foreach ($signatures as $signature) {
        if (hash_equals($expected, $signature)) {
            return true;
        }
    }

    return false;
}

/**
 * Verify the legacy X-Paystack-Signature header.
 */
function paystack_verify_legacy_signature(
    string $rawBody,
    string $signature,
    string $secret
): bool {
    if (!preg_match('/^[a-f0-9]{128}$/', $signature)) {
        return false;
    }

    $expected = hash_hmac('sha512', $rawBody, $secret);

    return hash_equals($expected, $signature);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    paystack_webhook_response(405);
}

$rawBody = file_get_contents('php://input');

if ($rawBody === false || $rawBody === '') {
    paystack_webhook_response(400);
}

$config = payment_config()['paystack'];

$webhookSecret = $config['webhook_secret'];
$apiSecret = $config['secret_key'];

$newSignature = $_SERVER['HTTP_PAYSTACK_SIGNATURE'] ?? '';
$legacySignature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';

$signatureValid = false;

if ($webhookSecret !== '' && $newSignature !== '') {
    $signatureValid = paystack_verify_new_signature(
        $rawBody,
        $newSignature,
        $webhookSecret
    );
} elseif ($apiSecret !== '' && $legacySignature !== '') {
    $signatureValid = paystack_verify_legacy_signature(
        $rawBody,
        $legacySignature,
        $apiSecret
    );
}

if (!$signatureValid) {
    error_log('Paystack webhook rejected: invalid signature.');
    paystack_webhook_response(401);
}

$event = json_decode($rawBody, true);

if (!is_array($event)) {
    paystack_webhook_response(400);
}

if (($event['event'] ?? '') !== 'charge.success') {
    paystack_webhook_response(200);
}

$data = $event['data'] ?? [];

$reference = $data['reference'] ?? '';

if (!is_string($reference) || $reference === '') {
    paystack_webhook_response(400);
}

try {
    $payment = payment_find_by_reference($reference);

    if (
        !$payment
        || $payment['method'] !== 'paystack'
    ) {
        paystack_webhook_response(200);
    }

    if ($payment['status'] === 'success') {
        paystack_webhook_response(200);
    }

    if ($payment['status'] !== 'pending') {
        paystack_webhook_response(200);
    }

    /*
     * Verify the transaction directly with Paystack.
     * Never trust the webhook payload alone.
     */
    $verification = paystack_request(
        'transaction/verify/' . rawurlencode($reference)
    );

    $transaction = $verification['data'] ?? [];

    $expectedAmount = payment_amount_to_minor_units(
        $payment['amount']
    );

    $validTransaction =
        ($transaction['status'] ?? '') === 'success'
        && ($transaction['reference'] ?? '') === $reference
        && (int) ($transaction['amount'] ?? 0) === $expectedAmount
        && ($transaction['currency'] ?? '') === 'KES';

    if (!$validTransaction) {
        error_log(
            'Paystack webhook transaction verification mismatch: '
            . $reference
        );

        paystack_webhook_response(200);
    }

    if (!payment_mark_success($reference)) {
        error_log(
            'Paystack webhook could not update payment: ' . $reference
        );
    }

    paystack_webhook_response(200);

} catch (Throwable $exception) {
    error_log(
        'Paystack webhook processing error: '
        . $exception->getMessage()
    );

    paystack_webhook_response(500);
}
