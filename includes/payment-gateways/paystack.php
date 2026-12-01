<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/payment-functions.php';

/**
 * Make an authenticated request to Paystack.
 */
function paystack_request(
    string $endpoint,
    string $method = 'GET',
    ?array $payload = null
): array {
    if (!function_exists('curl_init')) {
        throw new RuntimeException('PHP cURL extension is not enabled.');
    }

    $config = payment_config()['paystack'];

    if (empty($config['secret_key'])) {
        throw new RuntimeException(
            'Paystack Secret Key is missing from .env.'
        );
    }

    $curl = curl_init(
        'https://api.paystack.co/' . ltrim($endpoint, '/')
    );

    $headers = [
        'Authorization: Bearer ' . $config['secret_key'],
        'Accept: application/json',
        'Content-Type: application/json'
    ];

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
            'Paystack connection failed: ' . $curlError
        );
    }

    $decoded = json_decode($response, true);

    if (!is_array($decoded)) {
        throw new RuntimeException(
            'Invalid response received from Paystack.'
        );
    }

    if (
        $httpCode < 200
        || $httpCode >= 300
        || empty($decoded['status'])
    ) {
        throw new RuntimeException(
            $decoded['message'] ?? 'Paystack API request failed.'
        );
    }

    return $decoded;
}

/**
 * Initialise a Paystack hosted checkout transaction.
 */
function paystack_initiate_checkout(
    int $appointmentId,
    int $patientId
): array {
    $config = payment_config()['paystack'];

    if (empty($config['secret_key'])) {
        throw new RuntimeException(
            'Paystack Secret Key is not configured.'
        );
    }

    $appointment = payment_get_eligible_appointment(
        $appointmentId,
        $patientId
    );

    if (!$appointment) {
        throw new RuntimeException(
            'This appointment is not eligible for payment.'
        );
    }

    if (empty($appointment['patient_email'])) {
        throw new RuntimeException(
            'A valid patient email address is required for Paystack.'
        );
    }

    $payment = payment_create_pending(
        $appointmentId,
        $patientId,
        'paystack'
    );

    try {
        $amount = payment_amount_to_minor_units(
            $payment['amount']
        );

        $payload = [
            'email' => $appointment['patient_email'],
            'amount' => $amount,
            'currency' => 'KES',
            'reference' => $payment['reference'],

            // Public ngrok URL for the browser return.
            'callback_url' => payment_callback_url(
                'payment/paystack-return.php'
            ),

            'channels' => [
                'card',
                'mobile_money'
            ],

            'metadata' => [
                'payment_id' => $payment['id'],
                'appointment_id' => $appointmentId,
                'patient_id' => $patientId,
                'custom_fields' => [
                    [
                        'display_name' => 'Appointment',
                        'variable_name' => 'appointment_id',
                        'value' => (string) $appointmentId
                    ],
                    [
                        'display_name' => 'Hospital',
                        'variable_name' => 'hospital',
                        'value' => 'Rapha Healthcare'
                    ]
                ]
            ]
        ];

        $response = paystack_request(
            'transaction/initialize',
            'POST',
            $payload
        );

        $data = $response['data'] ?? [];

        if (
            empty($data['authorization_url'])
            || empty($data['reference'])
        ) {
            throw new RuntimeException(
                'Paystack did not return a valid checkout URL.'
            );
        }

        if ($data['reference'] !== $payment['reference']) {
            throw new RuntimeException(
                'Paystack returned an unexpected transaction reference.'
            );
        }

        return [
            'success' => true,
            'payment_id' => $payment['id'],
            'reference' => $payment['reference'],
            'authorization_url' => $data['authorization_url'],
            'access_code' => $data['access_code'] ?? null,
            'message' => 'Paystack checkout initialised successfully.'
        ];

    } catch (Throwable $exception) {
        payment_mark_failed($payment['reference']);

        error_log(
            'Paystack initialization error: ' . $exception->getMessage()
        );

        throw $exception;
    }
}
