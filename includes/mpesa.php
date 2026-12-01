<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/env.php';

function mpesa_get_access_token(): string
{
    $consumerKey = env_value('MPESA_CONSUMER_KEY', '');
    $consumerSecret = env_value('MPESA_CONSUMER_SECRET', '');
    $environment = env_value('MPESA_ENV', 'sandbox');

    if ($consumerKey === '' || $consumerSecret === '') {
        throw new RuntimeException('M-Pesa API credentials are missing.');
    }

    $baseUrl = $environment === 'production'
        ? 'https://api.safaricom.co.ke'
        : 'https://sandbox.safaricom.co.ke';

    $url = $baseUrl . '/oauth/v1/generate?grant_type=client_credentials';

    $curl = curl_init($url);

    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD => $consumerKey . ':' . $consumerSecret,
        CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

    if ($response === false) {
        $error = curl_error($curl);
        curl_close($curl);

        throw new RuntimeException('M-Pesa connection failed: ' . $error);
    }

    curl_close($curl);

    $result = json_decode($response, true);

    if ($httpCode !== 200 || empty($result['access_token'])) {
        throw new RuntimeException('Unable to obtain M-Pesa access token.');
    }

    return $result['access_token'];
}

function mpesa_normalise_phone(string $phone): string
{
    $phone = preg_replace('/[\s\-()]/', '', trim($phone));

    if (str_starts_with($phone, '+254')) {
        $phone = substr($phone, 1);
    } elseif (str_starts_with($phone, '0')) {
        $phone = '254' . substr($phone, 1);
    }

    if (!preg_match('/^254[17]\d{8}$/', $phone)) {
        throw new InvalidArgumentException('Invalid Kenyan M-Pesa phone number.');
    }

    return $phone;
}

function mpesa_initiate_stk_push(
    string $phone,
    int $amount,
    string $accountReference,
    string $transactionDescription
): array {
    if ($amount < 1) {
        throw new InvalidArgumentException('M-Pesa amount must be at least KSh 1.');
    }

    $shortcode = env_value('MPESA_SHORTCODE', '');
    $passkey = env_value('MPESA_PASSKEY', '');
    $callbackUrl = env_value('MPESA_CALLBACK_URL', '');

    if ($shortcode === '' || $passkey === '' || $callbackUrl === '') {
        throw new RuntimeException('M-Pesa configuration is incomplete.');
    }

    if (!filter_var($callbackUrl, FILTER_VALIDATE_URL)) {
        throw new RuntimeException('Invalid M-Pesa callback URL.');
    }

    $phone = mpesa_normalise_phone($phone);
    $accessToken = mpesa_get_access_token();

    $timestamp = (new DateTimeImmutable(
        'now',
        new DateTimeZone('Africa/Nairobi')
    ))->format('YmdHis');

    $password = base64_encode($shortcode . $passkey . $timestamp);

    $environment = env_value('MPESA_ENV', 'sandbox');

    $baseUrl = $environment === 'production'
        ? 'https://api.safaricom.co.ke'
        : 'https://sandbox.safaricom.co.ke';

    $payload = [
        'BusinessShortCode' => $shortcode,
        'Password' => $password,
        'Timestamp' => $timestamp,
        'TransactionType' => 'CustomerPayBillOnline',
        'Amount' => $amount,
        'PartyA' => $phone,
        'PartyB' => $shortcode,
        'PhoneNumber' => $phone,
        'CallBackURL' => $callbackUrl,
        'AccountReference' => substr($accountReference, 0, 12),
        'TransactionDesc' => substr($transactionDescription, 0, 50)
    ];

    $curl = curl_init($baseUrl . '/mpesa/stkpush/v1/processrequest');

    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json'
        ],
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

    if ($response === false) {
        $error = curl_error($curl);
        curl_close($curl);

        throw new RuntimeException('M-Pesa STK request failed: ' . $error);
    }

    curl_close($curl);

    $result = json_decode($response, true);

    if (!is_array($result)) {
        throw new RuntimeException('Invalid response received from M-Pesa.');
    }

    if ($httpCode !== 200 || !isset($result['CheckoutRequestID'])) {
        throw new RuntimeException(
            $result['errorMessage'] ?? 'M-Pesa STK Push could not be initiated.'
        );
    }

    return $result;
}