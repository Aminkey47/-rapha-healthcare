<?php

declare(strict_types=1);

require_once __DIR__ . '/session.php';

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    return [
        'id' => $_SESSION['user_id'],
        'name' => $_SESSION['user_name'] ?? '',
        'email' => $_SESSION['user_email'] ?? '',
        'role' => $_SESSION['user_role'] ?? ''
    ];
}

function current_user_id(): ?int
{
    return is_logged_in() ? (int) $_SESSION['user_id'] : null;
}

function has_role(string $role): bool
{
    return is_logged_in()
        && ($_SESSION['user_role'] ?? '') === $role;
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: ' . APP_URL . '/auth/login.php');
        exit;
    }
}