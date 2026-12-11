document.addEventListener('DOMContentLoaded', () => {
    const publicMenu = document.querySelector('[data-public-menu]');
    const publicMenuToggle = document.querySelector('[data-public-menu-toggle]');

    if (publicMenu && publicMenuToggle) {
        const menuIcon = publicMenuToggle.querySelector('[data-menu-icon]');
        const closeIcon = publicMenuToggle.querySelector('[data-close-icon]');
        const setPublicMenuOpen = (isOpen) => {
            publicMenu.classList.toggle('hidden', !isOpen);
            publicMenuToggle.setAttribute('aria-expanded', String(isOpen));
            publicMenuToggle.setAttribute('aria-label', isOpen ? 'Tutup menu' : 'Buka menu');
            menuIcon?.classList.toggle('hidden', isOpen);
            closeIcon?.classList.toggle('hidden', !isOpen);
        };

        publicMenuToggle.addEventListener('click', () => {
            const isExpanded = publicMenuToggle.getAttribute('aria-expanded') === 'true';
            setPublicMenuOpen(!isExpanded);
        });

        publicMenu.querySelectorAll('a, button').forEach((item) => {
            item.addEventListener('click', () => {
                setPublicMenuOpen(false);
            });
        });
    }

    const patientUserMenu = document.querySelector('[data-patient-user-menu]');

    if (patientUserMenu) {
        const userMenuToggle = patientUserMenu.querySelector('[data-user-menu-toggle]');
        const userMenuPanel = patientUserMenu.querySelector('[data-user-menu-panel]');
        const chevron = userMenuToggle?.querySelector('svg');

        if (userMenuToggle && userMenuPanel && chevron) {
            const setUserMenuOpen = (isOpen) => {
                userMenuToggle.setAttribute('aria-expanded', String(isOpen));
                userMenuPanel.hidden = !isOpen;
                chevron.classList.toggle('rotate-180', isOpen);
            };

            userMenuToggle.addEventListener('click', () => {
                const isOpen = userMenuToggle.getAttribute('aria-expanded') === 'true';
                setUserMenuOpen(!isOpen);
            });

            document.addEventListener('click', (event) => {
                if (!patientUserMenu.contains(event.target)) {
                    setUserMenuOpen(false);
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && userMenuToggle.getAttribute('aria-expanded') === 'true') {
                    setUserMenuOpen(false);
                    userMenuToggle.focus();
                }
            });
        }
    }

    const sidebar = document.querySelector('[data-sidebar]');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');

    const closeSidebar = () => {
        if (sidebar && backdrop) {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
        }
    };

    if (sidebar && backdrop) {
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
    }

    document.querySelectorAll('[data-dialog-open]').forEach((button) => {
        button.addEventListener('click', () => {
            document.getElementById(button.dataset.dialogOpen)?.showModal();
        });
    });

    document.querySelectorAll('[data-dialog-close]').forEach((button) => {
        button.addEventListener('click', () => {
            button.closest('dialog')?.close();
        });
    });

    document.querySelectorAll('[data-toast]').forEach((toast) => {
        window.setTimeout(() => toast.remove(), 4000);
    });

    document.querySelectorAll('[data-slot-preview]').forEach((preview) => {
        const start = preview.querySelector('[data-slot-mulai]');
        const end = preview.querySelector('[data-slot-selesai]');
        const output = preview.querySelector('[data-slot-preview-text]');
        const duration = Number(preview.dataset.durasi);

        if (!start || !end || !output || !duration) {
            return;
        }

        const toMinutes = (value) => {
            const match = /^(\d{2}):(\d{2})$/.exec(value);
            return match ? Number(match[1]) * 60 + Number(match[2]) : null;
        };

        const updateSlotCount = () => {
            const startMinutes = toMinutes(start.value);
            const endMinutes = toMinutes(end.value);

            if (startMinutes === null || endMinutes === null) {
                output.textContent = 'Jumlah slot akan dihitung dari jam praktik.';
                return;
            }

            const difference = endMinutes - startMinutes;

            if (difference <= 0) {
                output.textContent = 'Jam selesai harus setelah jam mulai.';
                return;
            }

            if (difference % duration !== 0) {
                output.textContent = `Rentang jam harus kelipatan ${duration} menit.`;
                return;
            }

            output.textContent = `Jadwal ini memiliki ${difference / duration} slot.`;
        };

        start.addEventListener('input', updateSlotCount);
        end.addEventListener('input', updateSlotCount);
        updateSlotCount();
    });
});
