<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/payment.php';

/**
 * Return the payment configuration.
 */
function payment_config(): array
{
    static $config = null;

    if ($config === null) {
        $config = require dirname(__DIR__) . '/config/payment.php';
    }

    return $config;
}

/**
 * Build a public callback URL.
 */
function payment_callback_url(string $path): string
{
    $baseUrl = rtrim(
        (string) payment_config()['callback_base_url'],
        '/'
    );

    return $baseUrl . '/' . ltrim($path, '/');
}

/**
 * Generate a unique internal payment reference.
 */
function payment_generate_reference(): string
{
    return 'RPH-' . strtoupper(bin2hex(random_bytes(8)));
}

/**
 * Retrieve an appointment that is eligible for payment.
 *
 * Only approved, unpaid appointments belonging to the patient
 * can proceed to payment.
 */
function payment_get_eligible_appointment(
    int $appointmentId,
    int $patientId
): ?array {
    $statement = db()->prepare(
        "SELECT
            a.id,
            a.patient_id,
            a.doctor_id,
            a.service_id,
            a.appointment_date,
            a.appointment_time,
            a.amount_due,
            a.status,
            a.payment_status,
            u.full_name AS patient_name,
            u.email AS patient_email,
            u.phone AS patient_phone,
            s.name AS service_name
         FROM appointments a
         INNER JOIN users u ON u.id = a.patient_id
         INNER JOIN medical_services s ON s.id = a.service_id
         WHERE a.id = :appointment_id
           AND a.patient_id = :patient_id
         LIMIT 1"
    );

    $statement->execute([
        'appointment_id' => $appointmentId,
        'patient_id' => $patientId
    ]);

    $appointment = $statement->fetch(PDO::FETCH_ASSOC);

    if (!$appointment) {
        return null;
    }

    if ($appointment['status'] !== 'approved') {
        return null;
    }

    if ($appointment['payment_status'] !== 'unpaid') {
        return null;
    }

    if ((float) $appointment['amount_due'] <= 0) {
        return null;
    }

    return $appointment;
}

/**
 * Create a pending payment record.
 *
 * The amount is obtained from the database appointment record.
 * It is never accepted from a browser form.
 */
function payment_create_pending(
    int $appointmentId,
    int $patientId,
    string $method,
    ?string $phone = null
): array {
    $allowedMethods = ['mpesa', 'paystack'];

    if (!in_array($method, $allowedMethods, true)) {
        throw new InvalidArgumentException('Invalid payment method.');
    }

    $pdo = db();

    $pdo->beginTransaction();

    try {
        $statement = $pdo->prepare(
            "SELECT
                id,
                patient_id,
                amount_due,
                status,
                payment_status
             FROM appointments
             WHERE id = :appointment_id
               AND patient_id = :patient_id
             FOR UPDATE"
        );

        $statement->execute([
            'appointment_id' => $appointmentId,
            'patient_id' => $patientId
        ]);

        $appointment = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$appointment) {
            throw new RuntimeException('Appointment not found.');
        }

        if ($appointment['status'] !== 'approved') {
            throw new RuntimeException(
                'This appointment has not been approved yet.'
            );
        }

        if ($appointment['payment_status'] !== 'unpaid') {
            throw new RuntimeException(
                'This appointment has already been paid.'
            );
        }

        $amount = (float) $appointment['amount_due'];

        if ($amount <= 0) {
            throw new RuntimeException('Invalid appointment amount.');
        }

        $reference = payment_generate_reference();

        $insert = $pdo->prepare(
            "INSERT INTO payments (
                appointment_id,
                patient_id,
                method,
                amount,
                reference,
                status,
                phone
            ) VALUES (
                :appointment_id,
                :patient_id,
                :method,
                :amount,
                :reference,
                'pending',
                :phone
            )"
        );

        $insert->execute([
            'appointment_id' => $appointmentId,
            'patient_id' => $patientId,
            'method' => $method,
            'amount' => number_format($amount, 2, '.', ''),
            'reference' => $reference,
            'phone' => $phone
        ]);

        $paymentId = (int) $pdo->lastInsertId();

        $pdo->commit();

        return [
            'id' => $paymentId,
            'appointment_id' => $appointmentId,
            'patient_id' => $patientId,
            'method' => $method,
            'amount' => number_format($amount, 2, '.', ''),
            'reference' => $reference,
            'status' => 'pending',
            'phone' => $phone
        ];

    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }
}

/**
 * Find a payment using its internal reference.
 */
function payment_find_by_reference(string $reference): ?array
{
    $statement = db()->prepare(
        "SELECT *
         FROM payments
         WHERE reference = :reference
         LIMIT 1"
    );

    $statement->execute([
        'reference' => $reference
    ]);

    $payment = $statement->fetch(PDO::FETCH_ASSOC);

    return $payment ?: null;
}

/**
 * Find an M-Pesa payment using its Daraja checkout request ID.
 */
function payment_find_by_checkout_request_id(
    string $checkoutRequestId
): ?array {
    $statement = db()->prepare(
        "SELECT *
         FROM payments
         WHERE checkout_request_id = :checkout_request_id
         LIMIT 1"
    );

    $statement->execute([
        'checkout_request_id' => $checkoutRequestId
    ]);

    $payment = $statement->fetch(PDO::FETCH_ASSOC);

    return $payment ?: null;
}

/**
 * Save gateway request identifiers against a pending payment.
 */
function payment_update_gateway_details(
    string $reference,
    array $details
): bool {
    $allowedColumns = [
        'checkout_request_id',
        'merchant_request_id',
        'phone'
    ];

    $updates = [];
    $parameters = [
        'reference' => $reference
    ];

    foreach ($allowedColumns as $column) {
        if (array_key_exists($column, $details)) {
            $updates[] = "{$column} = :{$column}";
            $parameters[$column] = $details[$column];
        }
    }

    if (empty($updates)) {
        return false;
    }

    $sql = "UPDATE payments
            SET " . implode(', ', $updates) . "
            WHERE reference = :reference
              AND status = 'pending'";

    $statement = db()->prepare($sql);

    return $statement->execute($parameters)
        && $statement->rowCount() >= 0;
}

/**
 * Mark a payment successful and update its appointment.
 *
 * Call this only after the gateway transaction has been verified.
 * The operation is transactional and safe for repeated callbacks.
 */
function payment_mark_success(
    string $reference,
    array $details = []
): bool {
    $pdo = db();

    $pdo->beginTransaction();

    try {
        $statement = $pdo->prepare(
            "SELECT *
             FROM payments
             WHERE reference = :reference
             FOR UPDATE"
        );

        $statement->execute([
            'reference' => $reference
        ]);

        $payment = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$payment) {
            $pdo->rollBack();
            return false;
        }

        if ($payment['status'] === 'success') {
            $pdo->commit();
            return true;
        }

        if ($payment['status'] !== 'pending') {
            $pdo->rollBack();
            return false;
        }

        $appointmentStatement = $pdo->prepare(
            "SELECT payment_status
             FROM appointments
             WHERE id = :appointment_id
             FOR UPDATE"
        );

        $appointmentStatement->execute([
            'appointment_id' => $payment['appointment_id']
        ]);

        $appointment = $appointmentStatement->fetch(PDO::FETCH_ASSOC);

        if (!$appointment || $appointment['payment_status'] === 'paid') {
            $pdo->rollBack();
            return false;
        }

        $mpesaReceipt = $details['mpesa_receipt_number'] ?? null;

        $updatePayment = $pdo->prepare(
            "UPDATE payments
             SET
                status = 'success',
                mpesa_receipt_number = :receipt
             WHERE id = :payment_id
               AND status = 'pending'"
        );

        $updatePayment->execute([
            'receipt' => $mpesaReceipt,
            'payment_id' => $payment['id']
        ]);

        if ($updatePayment->rowCount() !== 1) {
            $pdo->rollBack();
            return false;
        }

        $updateAppointment = $pdo->prepare(
            "UPDATE appointments
             SET payment_status = 'paid'
             WHERE id = :appointment_id
               AND payment_status = 'unpaid'"
        );

        $updateAppointment->execute([
            'appointment_id' => $payment['appointment_id']
        ]);

        if ($updateAppointment->rowCount() !== 1) {
            throw new RuntimeException(
                'Unable to update appointment payment status.'
            );
        }

        $pdo->commit();

        return true;

    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log(
            'Payment success update failed: ' . $exception->getMessage()
        );

        return false;
    }
}

/**
 * Mark a pending payment as failed or cancelled.
 */
function payment_mark_failed(
    string $reference,
    string $status = 'failed'
): bool {
    if (!in_array($status, ['failed', 'cancelled'], true)) {
        throw new InvalidArgumentException('Invalid payment status.');
    }

    $statement = db()->prepare(
        "UPDATE payments
         SET status = :status
         WHERE reference = :reference
           AND status = 'pending'"
    );

    return $statement->execute([
        'status' => $status,
        'reference' => $reference
    ]);
}

/**
 * Convert a KES amount into Paystack's minor currency units.
 *
 * Example: KSh 500.00 becomes 50000.
 */
function payment_amount_to_minor_units(string|float|int $amount): int
{
    $amountInCents = round((float) $amount * 100);

    if ($amountInCents <= 0) {
        throw new InvalidArgumentException('Invalid payment amount.');
    }

    return (int) $amountInCents;
}
