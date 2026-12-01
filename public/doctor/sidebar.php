<?php

$current_page = basename($_SERVER['PHP_SELF']);

$doctor_navigation = [
    ['label' => 'Overview', 'url' => 'index.php', 'icon' => '⌂'],
    ['label' => 'Appointments', 'url' => 'appointments.php', 'icon' => '▦'],
    ['label' => 'My Patients', 'url' => 'patients.php', 'icon' => '♧'],
    ['label' => 'Medical Records', 'url' => 'medical-records.php', 'icon' => '▤'],
    ['label' => 'Prescriptions', 'url' => 'prescriptions.php', 'icon' => '✚'],
    ['label' => 'My Profile', 'url' => 'profile.php', 'icon' => '◎']
];
?>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside class="doctor-sidebar" id="doctorSidebar">

    <div class="sidebar-brand">

        <div class="brand-symbol">R</div>

        <div class="brand-text">
            <strong>Rapha</strong>
            <span>HEALTHCARE</span>
        </div>

        <button
            type="button"
            class="sidebar-close"
            id="sidebarClose"
            aria-label="Close navigation"
        >
            &times;
        </button>

    </div>

    <div class="sidebar-section-label">
        WORKSPACE
    </div>

    <nav class="sidebar-navigation">

        <?php foreach ($doctor_navigation as $item): ?>

            <a
                href="<?= e(APP_URL) ?>/doctor/<?= e($item['url']) ?>"
                class="sidebar-link <?= $current_page === $item['url'] ? 'active' : '' ?>"
                title="<?= e($item['label']) ?>"
                <?= $current_page === $item['url'] ? 'aria-current="page"' : '' ?>
            >

                <span class="sidebar-icon">
                    <?= e($item['icon']) ?>
                </span>

                <span class="sidebar-link-label">
                    <?= e($item['label']) ?>
                </span>

            </a>

        <?php endforeach; ?>

    </nav>

    <div class="sidebar-bottom">

        <a
            href="<?= e(APP_URL) ?>/index.php"
            class="sidebar-website-link"
            title="Visit Rapha Healthcare website"
        >
            <span class="sidebar-icon">↗</span>
            <span class="sidebar-link-label">Visit Main Website</span>
        </a>

        <div class="sidebar-help">
            <strong>Need assistance?</strong>
            <span>Contact the hospital administrator.</span>
        </div>

        <form
            method="POST"
            action="<?= e(APP_URL) ?>/auth/logout.php"
        >
            <?= csrf_field() ?>

            <button type="submit" class="sidebar-logout">
                <span class="sidebar-icon">↪</span>
                <span class="sidebar-logout-label">Sign out</span>
            </button>

        </form>

        <div class="sidebar-version">
            Rapha Healthcare · Doctor Portal
        </div>

    </div>

</aside>
