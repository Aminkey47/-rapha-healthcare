
document.addEventListener('DOMContentLoaded', () => {
    const wrapper = document.querySelector('.dashboard-wrapper');
    const sidebar = document.getElementById('doctorSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const toggle = document.getElementById('sidebarToggle');
    const close = document.getElementById('sidebarClose');

    if (!wrapper || !sidebar || !toggle) return;

    const storageKey = 'raphaDoctorSidebarCollapsed';

    function isMobile() {
        return window.innerWidth <= 900;
    }

    function updateToggle() {
        if (isMobile()) {
            toggle.setAttribute(
                'aria-expanded',
                sidebar.classList.contains('open') ? 'true' : 'false'
            );
        } else {
            toggle.setAttribute(
                'aria-expanded',
                wrapper.classList.contains('sidebar-collapsed') ? 'false' : 'true'
            );
        }
    }

    function openMobileSidebar() {
        sidebar.classList.add('open');
        overlay?.classList.add('visible');
        document.body.classList.add('sidebar-open');
        updateToggle();
    }

    function closeMobileSidebar() {
        sidebar.classList.remove('open');
        overlay?.classList.remove('visible');
        document.body.classList.remove('sidebar-open');
        updateToggle();
    }

    if (!isMobile() && localStorage.getItem(storageKey) === 'true') {
        wrapper.classList.add('sidebar-collapsed');
    }

    updateToggle();

    toggle.addEventListener('click', () => {
        if (isMobile()) {
            sidebar.classList.contains('open')
                ? closeMobileSidebar()
                : openMobileSidebar();
        } else {
            wrapper.classList.toggle('sidebar-collapsed');

            localStorage.setItem(
                storageKey,
                wrapper.classList.contains('sidebar-collapsed') ? 'true' : 'false'
            );

            updateToggle();
        }
    });

    close?.addEventListener('click', closeMobileSidebar);
    overlay?.addEventListener('click', closeMobileSidebar);

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            closeMobileSidebar();
        }
    });

    window.addEventListener('resize', () => {
        if (!isMobile()) {
            closeMobileSidebar();
        }

        updateToggle();
    });
});
