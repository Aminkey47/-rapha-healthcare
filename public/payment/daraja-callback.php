<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/payment-functions.php';

header('Content-Type: application/json');

function daraja_callback_response(int $status, array $data): never
{
    http_response_code($status);

    echo json_encode($data);

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    daraja_callback_response(405, [
        'ResultCode' => 1,
        'ResultDesc' => 'Method not allowed.'
    ]);
}

$rawBody = file_get_contents('php://input');
$callback = json_decode($rawBody ?: '', true);

$stkCallback = $callback['Body']['stkCallback'] ?? null;

if (!is_array($stkCallback)) {
    daraja_callback_response(400, [
        'ResultCode' => 1,
        'ResultDesc' => 'Invalid callback data.'
    ]);
}

$checkoutRequestId = $stkCallback['CheckoutRequestID'] ?? '';
$resultCode = (int) ($stkCallback['ResultCode'] ?? -1);

if ($checkoutRequestId === '') {
    daraja_callback_response(400, [
        'ResultCode' => 1,
        'ResultDesc' => 'Missing checkout request ID.'
    ]);
}

try {
    $payment = payment_find_by_checkout_request_id(
        $checkoutRequestId
    );

    if (!$payment || $payment['method'] !== 'mpesa') {
        error_log('Daraja callback: unknown checkout request.');
        daraja_callback_response(200, [
            'ResultCode' => 0,
            'ResultDesc' => 'Callback received.'
        ]);
    }

    if ($payment['status'] === 'success') {
        daraja_callback_response(200, [
            'ResultCode' => 0,
            'ResultDesc' => 'Payment already processed.'
        ]);
    }

    if ($payment['status'] !== 'pending') {
        daraja_callback_response(200, [
            'ResultCode' => 0,
            'ResultDesc' => 'Payment is no longer pending.'
        ]);
    }

    if ($resultCode !== 0) {
        payment_mark_failed(
            $payment['reference'],
            $resultCode === 1032 ? 'cancelled' : 'failed'
        );

        daraja_callback_response(200, [
            'ResultCode' => 0,
            'ResultDesc' => 'Payment failure recorded.'
        ]);
    }

    $metadataItems = $stkCallback['CallbackMetadata']['Item'] ?? [];

    $metadata = [];

    foreach ($metadataItems as $item) {
        if (isset($item['Name'])) {
            $metadata[$item['Name']] = $item['Value'] ?? null;
        }
    }

    $amount = $metadata['Amount'] ?? null;
    $receipt = $metadata['MpesaReceiptNumber'] ?? null;
    $phone = isset($metadata['PhoneNumber'])
        ? (string) $metadata['PhoneNumber']
        : null;

    $expectedAmount = (int) ceil((float) $payment['amount']);

    if (
        $amount === null
        || (int) $amount !== $expectedAmount
        || empty($receipt)
        || $phone === null
        || $phone !== $payment['phone']
    ) {
        error_log(
            'Daraja callback verification mismatch for payment '
            . $payment['reference']
        );

        daraja_callback_response(200, [
            'ResultCode' => 0,
            'ResultDesc' => 'Callback received for manual verification.'
        ]);
    }

    $success = payment_mark_success(
        $payment['reference'],
        [
            'mpesa_receipt_number' => (string) $receipt
        ]
    );

    if (!$success) {
        error_log(
            'Daraja callback could not update payment '
            . $payment['reference']
        );
    }

    daraja_callback_response(200, [
        'ResultCode' => 0,
        'ResultDesc' => 'Callback processed.'
    ]);

} catch (Throwable $exception) {
    error_log(
        'Daraja callback error: ' . $exception->getMessage()
    );

    daraja_callback_response(200, [
        'ResultCode' => 0,
        'ResultDesc' => 'Callback received.'
    ]);
}
