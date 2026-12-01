<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once dirname(__DIR__) . '/config/app.php';

function require_role(string $role): void
{
    require_login();

    if (!has_role($role)) {
        http_response_code(403);
        require PUBLIC_PATH . '/errors/403.php';
        exit;
    }
}

function redirect_to_dashboard(): void
{
    require_login();

    $role = $_SESSION['user_role'] ?? '';

    $dashboards = [
        'admin' => APP_URL . '/admin/index.php',
        'doctor' => APP_URL . '/doctor/index.php',
        'patient' => APP_URL . '/patient/index.php'
    ];

    if (isset($dashboards[$role])) {
        header('Location: ' . $dashboards[$role]);
        exit;
    }

    http_response_code(403);
    exit('Access denied.');
}