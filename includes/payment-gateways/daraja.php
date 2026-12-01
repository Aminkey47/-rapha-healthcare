<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/payment-functions.php';

/**
 * Make an HTTP request to Safaricom Daraja.
 */
function daraja_request(
    string $url,
    string $method = 'GET',
    ?array $payload = null,
    ?string $accessToken = null
): array {
    if (!function_exists('curl_init')) {
        throw new RuntimeException('PHP cURL extension is not enabled.');
    }

    $headers = ['Accept: application/json'];

    if ($accessToken !== null) {
        $headers[] = 'Authorization: Bearer ' . $accessToken;
    }

    if ($payload !== null) {
        $headers[] = 'Content-Type: application/json';
    }

    $curl = curl_init($url);

    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 45,
    ]);

    if ($payload !== null) {
        curl_setopt(
            $curl,
            CURLOPT_POSTFIELDS,
            json_encode($payload, JSON_THROW_ON_ERROR)
        );
    }

    $response = curl_exec($curl);
    $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($curl);

    curl_close($curl);

    if ($response === false) {
        throw new RuntimeException(
            'Daraja connection failed: ' . $curlError
        );
    }

    $decoded = json_decode($response, true);

    if (!is_array($decoded)) {
        throw new RuntimeException('Invalid response received from Daraja.');
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        $message = $decoded['errorMessage']
            ?? $decoded['ResponseDescription']
            ?? 'Daraja API request failed.';

        throw new RuntimeException((string) $message);
    }

    return $decoded;
}

/**
 * Generate a Daraja OAuth access token.
 */
function daraja_get_access_token(): string
{
    $config = payment_config()['daraja'];

    if (
        $config['consumer_key'] === ''
        || $config['consumer_secret'] === ''
    ) {
        throw new RuntimeException(
            'Daraja Consumer Key or Consumer Secret is missing.'
        );
    }

    $baseUrl = $config['environment'] === 'production'
        ? 'https://api.safaricom.co.ke'
        : 'https://sandbox.safaricom.co.ke';

    $credentials = base64_encode(
        $config['consumer_key'] . ':' . $config['consumer_secret']
    );

    $curl = curl_init(
        $baseUrl . '/oauth/v1/generate?grant_type=client_credentials'
    );

    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Basic ' . $credentials,
            'Accept: application/json'
        ],
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 30,
    ]);

    $response = curl_exec($curl);
    $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($curl);

    curl_close($curl);

    if ($response === false) {
        throw new RuntimeException(
            'Daraja authentication failed: ' . $curlError
        );
    }

    $decoded = json_decode($response, true);

    if (
        $httpCode < 200
        || $httpCode >= 300
        || empty($decoded['access_token'])
    ) {
        throw new RuntimeException(
            'Unable to authenticate with Daraja.'
        );
    }

    return $decoded['access_token'];
}

/**
 * Normalise a Kenyan mobile number to 254XXXXXXXXX.
 */
function daraja_normalise_phone(string $phone): string
{
    $phone = preg_replace('/[\s\-+]/', '', $phone);

    if (str_starts_with($phone, '0')) {
        $phone = '254' . substr($phone, 1);
    } elseif (str_starts_with($phone, '7') || str_starts_with($phone, '1')) {
        $phone = '254' . $phone;
    }

    if (!preg_match('/^254[17]\d{8}$/', $phone)) {
        throw new InvalidArgumentException(
            'Enter a valid Kenyan Safaricom mobile number.'
        );
    }

    return $phone;
}

/**
 * Initiate an M-Pesa STK Push for an approved appointment.
 */
function daraja_initiate_stk_push(
    int $appointmentId,
    int $patientId,
    string $phone
): array {
    $config = payment_config()['daraja'];

    if (
        empty($config['shortcode'])
        || empty($config['passkey'])
    ) {
        throw new RuntimeException(
            'Daraja shortcode or passkey is missing.'
        );
    }

    $phone = daraja_normalise_phone($phone);

    $appointment = payment_get_eligible_appointment(
        $appointmentId,
        $patientId
    );

    if (!$appointment) {
        throw new RuntimeException(
            'This appointment is not eligible for payment.'
        );
    }

    $amount = (int) ceil((float) $appointment['amount_due']);

    if ($amount < 1) {
        throw new RuntimeException('Invalid M-Pesa payment amount.');
    }

    $payment = payment_create_pending(
        $appointmentId,
        $patientId,
        'mpesa',
        $phone
    );

    try {
        $baseUrl = $config['environment'] === 'production'
            ? 'https://api.safaricom.co.ke'
            : 'https://sandbox.safaricom.co.ke';

        $accessToken = daraja_get_access_token();

        $timestamp = date('YmdHis');

        $password = base64_encode(
            $config['shortcode']
            . $config['passkey']
            . $timestamp
        );

        $payload = [
            'BusinessShortCode' => $config['shortcode'],
            'Password' => $password,
            'Timestamp' => $timestamp,
            'TransactionType' => 'CustomerPayBillOnline',
            'Amount' => $amount,
            'PartyA' => $phone,
            'PartyB' => $config['shortcode'],
            'PhoneNumber' => $phone,
            'CallBackURL' => payment_callback_url(
                'payment/daraja-callback.php'
            ),
            'AccountReference' => $payment['reference'],
            'TransactionDesc' => 'Rapha Healthcare Appointment'
        ];

        $response = daraja_request(
            $baseUrl . '/mpesa/stkpush/v1/processrequest',
            'POST',
            $payload,
            $accessToken
        );

        if (
            empty($response['CheckoutRequestID'])
            || empty($response['MerchantRequestID'])
        ) {
            throw new RuntimeException(
                $response['ResponseDescription']
                    ?? 'Daraja did not return valid checkout details.'
            );
        }

        payment_update_gateway_details(
            $payment['reference'],
            [
                'checkout_request_id' => $response['CheckoutRequestID'],
                'merchant_request_id' => $response['MerchantRequestID'],
                'phone' => $phone
            ]
        );

        return [
            'success' => true,
            'payment_id' => $payment['id'],
            'reference' => $payment['reference'],
            'checkout_request_id' => $response['CheckoutRequestID'],
            'merchant_request_id' => $response['MerchantRequestID'],
            'message' => $response['ResponseDescription']
                ?? 'STK Push sent. Check your phone.'
        ];

    } catch (Throwable $exception) {
        payment_mark_failed($payment['reference']);

        error_log(
            'Daraja STK Push error: ' . $exception->getMessage()
        );

        throw $exception;
    }
}
