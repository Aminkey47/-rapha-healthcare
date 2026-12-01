document.addEventListener('DOMContentLoaded', function () {
    const wrapper = document.getElementById('dashboardWrapper');
    const sidebar = document.getElementById('patientSidebar');
    const toggle = document.getElementById('sidebarToggle');
    const closeButton = document.getElementById('sidebarClose');
    const overlay = document.getElementById('sidebarOverlay');

    if (!wrapper || !sidebar || !toggle || !closeButton || !overlay) {
        return;
    }

    const storageKey = 'raphaPatientSidebarCollapsed';

    function isMobile() {
        return window.innerWidth <= 900;
    }

    function openMobileSidebar() {
        sidebar.classList.add('is-open');
        overlay.classList.add('is-visible');
        document.body.style.overflow = 'hidden';
        toggle.setAttribute('aria-expanded', 'true');
    }

    function closeMobileSidebar() {
        sidebar.classList.remove('is-open');
        overlay.classList.remove('is-visible');
        document.body.style.overflow = '';
        toggle.setAttribute('aria-expanded', 'false');
    }

    function applyDesktopPreference() {
        if (isMobile()) {
            wrapper.classList.remove('sidebar-collapsed');
            closeMobileSidebar();
            return;
        }

        const collapsed = localStorage.getItem(storageKey) === 'true';

        wrapper.classList.toggle('sidebar-collapsed', collapsed);
        toggle.setAttribute('aria-expanded', String(!collapsed));
    }

    toggle.addEventListener('click', function () {
        if (isMobile()) {
            if (sidebar.classList.contains('is-open')) {
                closeMobileSidebar();
            } else {
                openMobileSidebar();
            }

            return;
        }

        const collapsed = wrapper.classList.toggle('sidebar-collapsed');

        localStorage.setItem(storageKey, String(collapsed));
        toggle.setAttribute('aria-expanded', String(!collapsed));
    });

    closeButton.addEventListener('click', closeMobileSidebar);

    overlay.addEventListener('click', closeMobileSidebar);

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeMobileSidebar();
        }
    });

    window.addEventListener('resize', applyDesktopPreference);

    applyDesktopPreference();
});