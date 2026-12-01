<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/env.php';
require_once dirname(__DIR__) . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function send_email(
    string $toEmail,
    string $toName,
    string $subject,
    string $htmlBody,
    string $plainText = ''
): bool {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();

        $mail->Host = env_value('MAIL_HOST', 'smtp.gmail.com');
        $mail->SMTPAuth = true;
        $mail->Username = env_value('MAIL_USERNAME', '');
        $mail->Password = env_value('MAIL_PASSWORD', '');
        $mail->Port = (int) env_value('MAIL_PORT', 587);

        $encryption = strtolower((string) env_value('MAIL_ENCRYPTION', 'tls'));

        if ($encryption === 'tls') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } elseif ($encryption === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        }

        $fromAddress = env_value('MAIL_FROM_ADDRESS', '');
        $fromName = env_value('MAIL_FROM_NAME', 'Rapha Healthcare');

        if (empty($fromAddress)) {
            $fromAddress = env_value('MAIL_USERNAME', '');
        }

        if (empty($fromAddress) || empty($mail->Username) || empty($mail->Password)) {
            error_log('Email configuration is incomplete.');
            return false;
        }

        $mail->setFrom($fromAddress, $fromName);
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $htmlBody;
        $mail->AltBody = $plainText !== ''
            ? $plainText
            : strip_tags($htmlBody);

        $mail->send();

        return true;

    } catch (Exception $exception) {
        error_log('Email sending failed: ' . $mail->ErrorInfo);
        return false;
    }
}