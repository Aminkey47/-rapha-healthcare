<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/role-guard.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/csrf.php';
require_once dirname(__DIR__, 2) . '/config/app.php';

require_role('patient');

$patient_user = current_user();
$page_title = $page_title ?? 'Overview';

if (!$patient_user) {
    redirect(APP_URL . '/auth/login.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($page_title) ?> | Rapha Healthcare</title>

    <link rel="stylesheet"
          href="<?= e(APP_URL) ?>/patient/assets/css/patient-dashboard.css">
</head>

<body>

<div class="dashboard-wrapper" id="dashboardWrapper">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <div class="dashboard-main">

        <header class="topbar">

            <button
                type="button"
                class="menu-toggle"
                id="sidebarToggle"
                aria-label="Toggle navigation"
                aria-expanded="true"
                aria-controls="patientSidebar"
                title="Toggle sidebar"
            >
                <span></span>
                <span></span>
                <span></span>
            </button>

            <div class="topbar-heading">
                <span class="topbar-label">PATIENT PORTAL</span>
                <h1><?= e($page_title) ?></h1>
            </div>

            <div class="topbar-user">
                <div class="user-avatar">
                    <?= e(strtoupper(substr($patient_user['name'], 0, 1))) ?>
                </div>

                <div class="topbar-user-details">
                    <strong><?= e($patient_user['name']) ?></strong>
                    <span>Patient</span>
                </div>
            </div>

        </header>

        <main class="dashboard-content">