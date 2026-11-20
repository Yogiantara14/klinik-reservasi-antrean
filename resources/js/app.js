document.addEventListener('DOMContentLoaded', () => {
    const publicMenu = document.querySelector('[data-public-menu]');
    const publicMenuToggle = document.querySelector('[data-public-menu-toggle]');

    if (publicMenu && publicMenuToggle) {
        publicMenuToggle.addEventListener('click', () => {
            const isExpanded = publicMenuToggle.getAttribute('aria-expanded') === 'true';
            publicMenuToggle.setAttribute('aria-expanded', String(!isExpanded));
            publicMenuToggle.setAttribute('aria-label', isExpanded ? 'Buka menu' : 'Tutup menu');
            publicMenu.classList.toggle('hidden', isExpanded);
        });

        publicMenu.querySelectorAll('a, button').forEach((item) => {
            item.addEventListener('click', () => {
                publicMenu.classList.add('hidden');
                publicMenuToggle.setAttribute('aria-expanded', 'false');
                publicMenuToggle.setAttribute('aria-label', 'Buka menu');
            });
        });
    }

    const sidebar = document.querySelector('[data-sidebar]');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');

    if (!sidebar || !backdrop) {
        return;
    }

    const closeSidebar = () => {
        sidebar.classList.add('-translate-x-full');
        backdrop.classList.add('hidden');
    };

    document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
        });
    });

    backdrop.addEventListener('click', closeSidebar);
    sidebar.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', closeSidebar);
    });
});
