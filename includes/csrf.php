<?php

declare(strict_types=1);

require_once __DIR__ . '/session.php';

function generate_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    $token = generate_csrf_token();

    return '<input type="hidden" name="csrf_token" value="' .
        htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf_token(): bool
{
    if (
        !isset($_POST['csrf_token']) ||
        !isset($_SESSION['csrf_token']) ||
        !is_string($_POST['csrf_token'])
    ) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}

function require_valid_csrf_token(): void
{
    if (!verify_csrf_token()) {
        http_response_code(403);
        exit('Invalid or expired form submission. Please try again.');
    }
}