<?php

declare(strict_types=1);

function is_required(mixed $value): bool
{
    return is_string($value) && trim($value) !== '';
}

function is_valid_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function is_valid_phone(string $phone): bool
{
    return preg_match('/^(?:\+254|254|0)[17]\d{8}$/', $phone) === 1;
}

function is_valid_password(string $password): bool
{
    return strlen($password) >= 8;
}

function is_valid_date(string $date): bool
{
    $parsedDate = DateTime::createFromFormat('Y-m-d', $date);

    return $parsedDate !== false &&
        $parsedDate->format('Y-m-d') === $date;
}

function is_valid_amount(mixed $amount): bool
{
    return is_numeric($amount) &&
        is_finite((float) $amount) &&
        (float) $amount > 0;
}