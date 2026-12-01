<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/env.php';

function paystack_api_request(
    string $endpoint,
    string $method = 'GET',
    ?array $payload = null
): array {
    $secretKey = env_value('PAYSTACK_SECRET_KEY', '');

    if ($secretKey === '') {
        throw new RuntimeException('Paystack secret key is missing.');
    }

    $curl = curl_init('https://api.paystack.co' . $endpoint);

    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $secretKey,
            'Content-Type: application/json',
            'Accept: application/json'
        ],
        CURLOPT_TIMEOUT => 30
    ];

    if ($payload !== null) {
        $options[CURLOPT_POSTFIELDS] = json_encode($payload);
    }

    curl_setopt_array($curl, $options);

    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

    if ($response === false) {
        $error = curl_error($curl);
        curl_close($curl);

        throw new RuntimeException('Paystack connection failed: ' . $error);
    }

    curl_close($curl);

    $result = json_decode($response, true);

    if (!is_array($result)) {
        throw new RuntimeException('Invalid response received from Paystack.');
    }

    if ($httpCode < 200 || $httpCode >= 300 || !($result['status'] ?? false)) {
        throw new RuntimeException(
            $result['message'] ?? 'Paystack request failed.'
        );
    }

    return $result;
}

function paystack_initialize_transaction(
    string $email,
    float $amount,
    string $reference,
    string $callbackUrl,
    array $metadata = []
): array {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Invalid customer email address.');
    }

    if (!is_finite($amount) || $amount <= 0) {
        throw new InvalidArgumentException('Payment amount must be positive.');
    }

    if ($reference === '') {
        throw new InvalidArgumentException('Payment reference is required.');
    }

    if (!filter_var($callbackUrl, FILTER_VALIDATE_URL)) {
        throw new InvalidArgumentException('Invalid Paystack callback URL.');
    }

    $amountInSubunits = (int) round($amount * 100);

    return paystack_api_request(
        '/transaction/initialize',
        'POST',
        [
            'email' => $email,
            'amount' => $amountInSubunits,
            'currency' => 'KES',
            'reference' => $reference,
            'callback_url' => $callbackUrl,
            'metadata' => $metadata
        ]
    );
}

function paystack_verify_transaction(string $reference): array
{
    if ($reference === '') {
        throw new InvalidArgumentException('Payment reference is required.');
    }

    return paystack_api_request(
        '/transaction/verify/' . rawurlencode($reference)
    );
}