<?php

$current_page = basename($_SERVER['PHP_SELF']);

$patient_navigation = [
    [
        'label' => 'Overview',
        'url' => 'index.php',
        'icon' => '⌂'
    ],
    [
        'label' => 'Book Appointment',
        'url' => 'book-appointment.php',
        'icon' => '+'
    ],
    [
        'label' => 'My Appointments',
        'url' => 'appointments.php',
        'icon' => '▦'
    ],
    [
        'label' => 'Payment History',
        'url' => '../payment/history.php',
        'active_page' => 'history.php',
        'icon' => '▤'
    ],
    [
        'label' => 'Medical Records',
        'url' => 'medical-records.php',
        'icon' => '▤'
    ],
    [
        'label' => 'Prescriptions',
        'url' => 'prescriptions.php',
        'icon' => '✚'
    ],
    [
        'label' => 'My Profile',
        'url' => 'profile.php',
        'icon' => '◎'
    ]
];
?>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside class="patient-sidebar" id="patientSidebar">

    <div class="sidebar-brand">
        <div class="brand-symbol">R</div>

        <div class="brand-text">
            <strong>Rapha</strong>
            <span>HEALTHCARE</span>
        </div>

        <button type="button"
                class="sidebar-close"
                id="sidebarClose"
                aria-label="Close navigation">
            &times;
        </button>
    </div>

    <div class="sidebar-section-label">MY HEALTH</div>

    <nav class="sidebar-navigation">
        <?php foreach ($patient_navigation as $item): ?>

            <?php
            $active_page = $item['active_page'] ?? $item['url'];
            $is_active = $current_page === basename($active_page);
            ?>

            <a
                href="<?= e(APP_URL) ?>/patient/<?= e($item['url']) ?>"
                class="sidebar-link <?= $is_active ? 'active' : '' ?>"
                title="<?= e($item['label']) ?>"
                <?= $is_active ? 'aria-current="page"' : '' ?>
            >
                <span class="sidebar-icon"><?= e($item['icon']) ?></span>
                <span class="sidebar-link-label"><?= e($item['label']) ?></span>
            </a>

        <?php endforeach; ?>
    </nav>

    <div class="sidebar-bottom">

        <a href="<?= e(APP_URL) ?>/index.php"
           class="sidebar-website-link"
           title="Visit Rapha Healthcare website">
            <span class="sidebar-icon">↗</span>
            <span class="sidebar-link-label">Visit Main Website</span>
        </a>

        <div class="sidebar-help">
            <strong>Need assistance?</strong>
            <span>Contact the hospital administrator for help.</span>
        </div>

        <form method="POST" action="<?= e(APP_URL) ?>/auth/logout.php">
            <?= csrf_field() ?>

            <button type="submit" class="sidebar-logout">
                <span class="sidebar-icon">↪</span>
                <span class="sidebar-logout-label">Sign out</span>
            </button>
        </form>

        <div class="sidebar-version">
            Rapha Healthcare · Patient Portal
        </div>

    </div>
</aside>
