<?php

declare(strict_types=1);

require_once __DIR__ . '/email.php';

function email_escape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function send_patient_booking_email(array $appointment): bool
{
    $name = email_escape($appointment['patient_name']);
    $service = email_escape($appointment['service_name']);
    $doctor = email_escape($appointment['doctor_name'] ?? 'Any available doctor');
    $date = email_escape($appointment['appointment_date']);
    $time = email_escape($appointment['appointment_time']);
    $amount = email_escape($appointment['amount_due']);

    $html = "
        <div style='font-family:Arial,sans-serif;max-width:600px;margin:auto;color:#0f172a;'>
            <h2 style='color:#1d4ed8;'>Rapha Healthcare</h2>
            <p>Hello {$name},</p>
            <p>We have successfully received your appointment request.</p>

            <h3>Appointment Details</h3>
            <p><strong>Medical service:</strong> {$service}</p>
            <p><strong>Preferred doctor:</strong> {$doctor}</p>
            <p><strong>Date:</strong> {$date}</p>
            <p><strong>Time:</strong> {$time}</p>
            <p><strong>Estimated amount:</strong> {$amount}</p>

            <p>Your appointment is currently <strong>pending approval</strong>.
            We will notify you once the doctor makes a decision.</p>

            <p>Thank you for choosing Rapha Healthcare.</p>
            <p>Rapha Healthcare Team</p>
        </div>
    ";

    return send_email(
        $appointment['patient_email'],
        $appointment['patient_name'],
        'Appointment Request Received - Rapha Healthcare',
        $html
    );
}

function send_doctor_booking_email(array $appointment): bool
{
    $doctor = email_escape($appointment['doctor_name']);
    $patient = email_escape($appointment['patient_name']);
    $service = email_escape($appointment['service_name']);
    $date = email_escape($appointment['appointment_date']);
    $time = email_escape($appointment['appointment_time']);
    $reason = email_escape($appointment['reason'] ?: 'Not provided');

    $html = "
        <div style='font-family:Arial,sans-serif;max-width:600px;margin:auto;color:#0f172a;'>
            <h2 style='color:#1d4ed8;'>Rapha Healthcare</h2>
            <p>Hello Dr. {$doctor},</p>
            <p>A new appointment request has been assigned to you.</p>

            <h3>Patient Details</h3>
            <p><strong>Patient:</strong> {$patient}</p>
            <p><strong>Service:</strong> {$service}</p>
            <p><strong>Date:</strong> {$date}</p>
            <p><strong>Time:</strong> {$time}</p>
            <p><strong>Reason:</strong> {$reason}</p>

            <p>Please log in to your doctor portal to review this request.</p>
            <p>Rapha Healthcare Team</p>
        </div>
    ";

    return send_email(
        $appointment['doctor_email'],
        $appointment['doctor_name'],
        'New Appointment Request - Rapha Healthcare',
        $html
    );
}

function send_patient_approval_email(array $appointment): bool
{
    $name = email_escape($appointment['patient_name']);
    $service = email_escape($appointment['service_name']);
    $doctor = email_escape($appointment['doctor_name']);
    $date = email_escape($appointment['appointment_date']);
    $time = email_escape($appointment['appointment_time']);

    $html = "
        <div style='font-family:Arial,sans-serif;max-width:600px;margin:auto;color:#0f172a;'>
            <h2 style='color:#1d4ed8;'>Rapha Healthcare</h2>
            <p>Hello {$name},</p>
            <p>Good news! Your appointment request has been approved.</p>

            <h3>Confirmed Appointment</h3>
            <p><strong>Medical service:</strong> {$service}</p>
            <p><strong>Doctor:</strong> {$doctor}</p>
            <p><strong>Date:</strong> {$date}</p>
            <p><strong>Time:</strong> {$time}</p>

            <p>We look forward to welcoming you to Rapha Healthcare.</p>
            <p>Rapha Healthcare Team</p>
        </div>
    ";

    return send_email(
        $appointment['patient_email'],
        $appointment['patient_name'],
        'Appointment Approved - Rapha Healthcare',
        $html
    );
}
