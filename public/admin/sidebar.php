<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/csrf.php';

$currentPage = basename($_SERVER['PHP_SELF']);

$adminNavigation = [
    [
        'label' => 'Dashboard',
        'icon' => 'layout-dashboard',
        'url' => 'index.php',
    ],
    [
        'label' => 'Patients',
        'icon' => 'users',
        'url' => 'manage-patients.php',
    ],
    [
        'label' => 'Doctors',
        'icon' => 'stethoscope',
        'url' => 'manage-doctors.php',
    ],
    [
        'label' => 'Services',
        'icon' => 'briefcase-medical',
        'url' => 'manage-services.php',
    ],
    [
        'label' => 'Appointments',
        'icon' => 'calendar-days',
        'url' => 'appointments.php',
    ],
    [
        'label' => 'Payments',
        'icon' => 'wallet',
        'url' => 'payments.php',
    ],
    [
        'label' => 'Statistics',
        'icon' => 'chart-no-axes-combined',
        'url' => 'statistics.php',
    ],
];

$adminName = $_SESSION['user_name'] ?? 'Administrator';
?>

<style>
    :root {
        --admin-sidebar-expanded: 260px;
        --admin-sidebar-collapsed: 76px;
        --admin-sidebar-bg: #101b35;
        --admin-sidebar-hover: #1e2d4d;
        --admin-sidebar-active: #2563eb;
    }

    .admin-sidebar,
    .admin-sidebar * {
        box-sizing: border-box;
    }

    .admin-sidebar {
        position: fixed;
        inset: 0 auto 0 0;
        z-index: 1000;
        width: var(--admin-sidebar-expanded);
        height: 100vh;
        display: flex;
        flex-direction: column;
        background: var(--admin-sidebar-bg);
        color: #fff;
        transition: width 0.25s ease, transform 0.25s ease;
        overflow: hidden;
    }

    .admin-sidebar.collapsed {
        width: var(--admin-sidebar-collapsed);
    }

    .admin-sidebar-brand {
        min-height: 82px;
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 18px 20px;
        border-bottom: 1px solid #263552;
        white-space: nowrap;
    }

    .admin-brand-icon {
        width: 40px;
        height: 40px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
        background: #2563eb;
        font-size: 21px;
    }

    .admin-brand-text {
        font-size: 17px;
        font-weight: 700;
        letter-spacing: -0.4px;
    }

    .admin-brand-subtitle {
        display: block;
        margin-top: 3px;
        color: #94a3b8;
        font-size: 10px;
        letter-spacing: 1.4px;
    }

    .admin-sidebar.collapsed .admin-brand-text,
    .admin-sidebar.collapsed .admin-sidebar-label,
    .admin-sidebar.collapsed .admin-nav-section,
    .admin-sidebar.collapsed .admin-user-details,
    .admin-sidebar.collapsed .admin-logout-label,
    .admin-sidebar.collapsed .admin-website-label {
        display: none;
    }

    .admin-sidebar.collapsed .admin-sidebar-brand {
        padding: 18px;
        justify-content: center;
    }

    .admin-sidebar-toggle {
        position: absolute;
        top: 27px;
        right: 12px;
        width: 28px;
        height: 28px;
        border: 0;
        border-radius: 7px;
        background: #263552;
        color: #fff;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 17px;
        transition: background 0.2s;
    }

    .admin-sidebar-toggle:hover {
        background: #2563eb;
    }

    .admin-sidebar.collapsed .admin-sidebar-toggle {
        display: none;
    }

    .admin-sidebar-nav {
        flex: 1;
        padding: 25px 12px;
        overflow-y: auto;
    }

    .admin-nav-section {
        padding: 0 12px;
        margin-bottom: 14px;
        color: #64748b;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 1.5px;
        white-space: nowrap;
    }

    .admin-nav-link {
        position: relative;
        display: flex;
        align-items: center;
        gap: 15px;
        min-height: 47px;
        padding: 0 13px;
        margin-bottom: 6px;
        border-radius: 9px;
        color: #aab8ce;
        text-decoration: none;
        white-space: nowrap;
        transition: background 0.2s, color 0.2s;
    }

    .admin-nav-link:hover {
        background: var(--admin-sidebar-hover);
        color: #fff;
    }

    .admin-nav-link.active {
        background: var(--admin-sidebar-active);
        color: #fff;
        font-weight: 600;
    }

    .admin-nav-icon {
        width: 22px;
        min-width: 22px;
        height: 22px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 19px;
    }

    .admin-nav-text {
        font-size: 13px;
    }

    .admin-sidebar.collapsed .admin-nav-link {
        justify-content: center;
        padding: 0;
    }

    .admin-sidebar.collapsed .admin-nav-link:hover::after {
        content: attr(data-tooltip);
        position: absolute;
        left: 65px;
        top: 50%;
        transform: translateY(-50%);
        z-index: 1100;
        padding: 9px 12px;
        border-radius: 7px;
        background: #263552;
        color: #fff;
        font-size: 12px;
        box-shadow: 0 4px 12px rgba(0,0,0,.2);
    }

    .admin-sidebar-bottom {
        padding: 15px 12px 20px;
        border-top: 1px solid #263552;
    }

    .admin-user {
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 10px;
        margin-bottom: 12px;
        border-radius: 9px;
        background: #1b2944;
        overflow: hidden;
    }

    .admin-user-avatar {
        width: 37px;
        height: 37px;
        min-width: 37px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: #2563eb;
        color: #fff;
        font-size: 15px;
        font-weight: 700;
    }

    .admin-user-details {
        min-width: 0;
    }

    .admin-user-name {
        overflow: hidden;
        text-overflow: ellipsis;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .admin-user-role {
        margin-top: 3px;
        color: #94a3b8;
        font-size: 10px;
    }

    .admin-sidebar.collapsed .admin-user {
        justify-content: center;
        padding: 8px 0;
        background: transparent;
    }

    /* Back to public website */
    .admin-website {
        display: flex;
        align-items: center;
        gap: 15px;
        min-height: 44px;
        padding: 0 13px;
        margin-bottom: 5px;
        border-radius: 9px;
        color: #67e8f9;
        text-decoration: none;
        font-size: 13px;
        white-space: nowrap;
        transition: background 0.2s, color 0.2s;
    }

    .admin-website:hover {
        background: rgba(6, 182, 212, 0.12);
        color: #fff;
    }

    .admin-website-label,
    .admin-logout-label {
        font-size: 13px;
    }

    .admin-sidebar.collapsed .admin-website,
    .admin-sidebar.collapsed .admin-logout {
        justify-content: center;
        padding: 0;
    }

    /* Logout form */
    .admin-logout-form {
        width: 100%;
        margin: 0;
    }

    .admin-logout {
        width: 100%;
        display: flex;
        align-items: center;
        gap: 15px;
        min-height: 44px;
        padding: 0 13px;
        border: 0;
        border-radius: 9px;
        background: transparent;
        color: #fca5a5;
        text-align: left;
        font-family: inherit;
        font-size: 13px;
        white-space: nowrap;
        cursor: pointer;
        transition: background 0.2s, color 0.2s;
    }

    .admin-logout:hover {
        background: rgba(239, 68, 68, 0.12);
        color: #fff;
    }

    .admin-sidebar-expand {
        position: fixed;
        top: 18px;
        left: 88px;
        z-index: 999;
        display: none;
        width: 38px;
        height: 38px;
        border: 0;
        border-radius: 9px;
        background: #101b35;
        color: #fff;
        cursor: pointer;
        box-shadow: 0 3px 10px rgba(0,0,0,.15);
    }

    .admin-sidebar-expand.visible {
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .admin-mobile-toggle,
    .admin-sidebar-overlay {
        display: none;
    }

    @media (max-width: 768px) {
        .admin-sidebar {
            width: 260px;
            transform: translateX(-100%);
        }

        .admin-sidebar.mobile-open {
            transform: translateX(0);
        }

        .admin-sidebar.collapsed {
            width: 260px;
        }

        .admin-sidebar.collapsed .admin-brand-text,
        .admin-sidebar.collapsed .admin-sidebar-label,
        .admin-sidebar.collapsed .admin-nav-section,
        .admin-sidebar.collapsed .admin-user-details,
        .admin-sidebar.collapsed .admin-logout-label,
        .admin-sidebar.collapsed .admin-website-label {
            display: block;
        }

        .admin-sidebar.collapsed .admin-nav-link {
            justify-content: flex-start;
            padding: 0 13px;
        }

        .admin-sidebar.collapsed .admin-sidebar-brand {
            justify-content: flex-start;
            padding: 18px 20px;
        }

        .admin-sidebar-toggle,
        .admin-sidebar-expand {
            display: none !important;
        }

        .admin-mobile-toggle {
            position: fixed;
            top: 16px;
            left: 16px;
            z-index: 998;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            border: 0;
            border-radius: 9px;
            background: #101b35;
            color: #fff;
            font-size: 20px;
            cursor: pointer;
        }

        .admin-sidebar-overlay.visible {
            position: fixed;
            inset: 0;
            z-index: 999;
            display: block;
            background: rgba(15, 23, 42, .55);
        }
    }

    body.admin-dashboard > main {
        margin-left: var(--admin-content-offset, 260px);
        min-width: 0;
        transition: margin-left 0.25s ease;
    }

    @media (max-width: 768px) {
        body.admin-dashboard > main {
            margin-left: 0;
        }
    }
</style>

<aside class="admin-sidebar" id="adminSidebar">

    <div class="admin-sidebar-brand">
        <div class="admin-brand-icon">✚</div>

        <div class="admin-brand-text">
            RAPHA HEALTHCARE
            <span class="admin-brand-subtitle">ADMINISTRATION</span>
        </div>

        <button
            type="button"
            class="admin-sidebar-toggle"
            id="adminCollapseButton"
            aria-label="Collapse sidebar"
            title="Collapse sidebar"
        >
            ‹
        </button>
    </div>

    <nav class="admin-sidebar-nav">
        <div class="admin-nav-section">MAIN MENU</div>

        <?php foreach ($adminNavigation as $item): ?>
            <?php $isActive = $currentPage === $item['url']; ?>

            <a
                href="<?= e($item['url']) ?>"
                class="admin-nav-link <?= $isActive ? 'active' : '' ?>"
                data-tooltip="<?= e($item['label']) ?>"
                title="<?= e($item['label']) ?>"
                <?= $isActive ? 'aria-current="page"' : '' ?>
            >
                <span class="admin-nav-icon">
                    <?php
                    $icons = [
                        'layout-dashboard' => '▦',
                        'users' => '♧',
                        'stethoscope' => '⚕',
                        'briefcase-medical' => '✚',
                        'calendar-days' => '▦',
                        'wallet' => '▤',
                        'chart-no-axes-combined' => '▥',
                    ];

                    echo $icons[$item['icon']] ?? '•';
                    ?>
                </span>

                <span class="admin-nav-text admin-sidebar-label">
                    <?= e($item['label']) ?>
                </span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="admin-sidebar-bottom">

        <div class="admin-user">
            <div class="admin-user-avatar">
                <?= e(strtoupper(substr($adminName, 0, 1))) ?>
            </div>

            <div class="admin-user-details">
                <div class="admin-user-name">
                    <?= e($adminName) ?>
                </div>
                <div class="admin-user-role">Administrator</div>
            </div>
        </div>

        <!-- Return to the public homepage -->
        <a
            href="../index.php"
            class="admin-website"
            title="Back to Website"
            data-tooltip="Back to Website"
        >
            <span class="admin-nav-icon">⌂</span>
            <span class="admin-website-label">Back to Website</span>
        </a>

        <!-- Log out using POST and CSRF protection -->
        <form
            method="POST"
            action="<?= e(APP_URL) ?>/auth/logout.php"
            class="admin-logout-form"
        >
            <?= csrf_field() ?>

            <button
                type="submit"
                class="admin-logout"
                title="Log out"
                data-tooltip="Log out"
            >
                <span class="admin-nav-icon">↪</span>
                <span class="admin-logout-label">Log out</span>
            </button>
        </form>

    </div>
</aside>

<button
    type="button"
    class="admin-sidebar-expand"
    id="adminExpandButton"
    aria-label="Expand sidebar"
    title="Expand sidebar"
>
    ›
</button>

<button
    type="button"
    class="admin-mobile-toggle"
    id="adminMobileButton"
    aria-label="Open navigation"
>
    ☰
</button>

<div class="admin-sidebar-overlay" id="adminSidebarOverlay"></div>

<script>
(function () {
    const sidebar = document.getElementById('adminSidebar');
    const collapseButton = document.getElementById('adminCollapseButton');
    const expandButton = document.getElementById('adminExpandButton');
    const mobileButton = document.getElementById('adminMobileButton');
    const overlay = document.getElementById('adminSidebarOverlay');

    if (!sidebar) return;

    const root = document.documentElement;
    const savedState = localStorage.getItem('raphaAdminSidebarCollapsed');

    function updateContentOffset() {
        if (window.innerWidth <= 768) {
            root.style.setProperty('--admin-content-offset', '0px');
            return;
        }

        const collapsed = sidebar.classList.contains('collapsed');

        root.style.setProperty(
            '--admin-content-offset',
            collapsed ? '76px' : '260px'
        );
    }

    function collapseSidebar() {
        sidebar.classList.add('collapsed');
        expandButton.classList.add('visible');
        localStorage.setItem('raphaAdminSidebarCollapsed', 'true');
        updateContentOffset();
    }

    function expandSidebar() {
        sidebar.classList.remove('collapsed');
        expandButton.classList.remove('visible');
        localStorage.setItem('raphaAdminSidebarCollapsed', 'false');
        updateContentOffset();
    }

    if (savedState === 'true' && window.innerWidth > 768) {
        sidebar.classList.add('collapsed');
        expandButton.classList.add('visible');
    }

    updateContentOffset();

    collapseButton.addEventListener('click', collapseSidebar);
    expandButton.addEventListener('click', expandSidebar);

    mobileButton.addEventListener('click', function () {
        sidebar.classList.add('mobile-open');
        overlay.classList.add('visible');
    });

    function closeMobileSidebar() {
        sidebar.classList.remove('mobile-open');
        overlay.classList.remove('visible');
    }

    overlay.addEventListener('click', closeMobileSidebar);

    window.addEventListener('resize', function () {
        if (window.innerWidth > 768) {
            closeMobileSidebar();
        }

        updateContentOffset();
    });
})();
</script>
