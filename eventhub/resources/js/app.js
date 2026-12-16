import './patch04';

document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.querySelector('[data-sidebar]');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');
    const toggle = document.querySelector('[data-sidebar-toggle]');

    const closeSidebar = () => {
        sidebar?.classList.remove('is-open');
        backdrop?.classList.remove('is-visible');
    };

    toggle?.addEventListener('click', () => {
        sidebar?.classList.toggle('is-open');
        backdrop?.classList.toggle('is-visible');
    });
    backdrop?.addEventListener('click', closeSidebar);

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm || 'Are you sure?')) {
                event.preventDefault();
            }
        });
    });

    const imageInput = document.querySelector('[data-image-input]');
    const preview = document.querySelector('[data-image-preview]');
    const previewWrap = document.querySelector('[data-image-preview-wrap]');

    imageInput?.addEventListener('change', () => {
        const file = imageInput.files?.[0];
        if (!file || !preview || !previewWrap) return;
        if (!file.type.startsWith('image/')) return;
        preview.src = URL.createObjectURL(file);
        previewWrap.hidden = false;
    });

    // Public website mobile navigation.
    const publicToggle = document.querySelector('[data-public-menu-toggle]');
    const publicNav = document.querySelector('[data-public-nav]');
    publicToggle?.addEventListener('click', () => {
        const isOpen = publicNav?.classList.toggle('is-open') ?? false;
        publicToggle.setAttribute('aria-expanded', String(isOpen));
    });

    // Ticket actions.
    document.querySelector('[data-print-ticket]')?.addEventListener('click', () => window.print());
    document.querySelectorAll('[data-copy-ticket]').forEach((button) => {
        button.addEventListener('click', async () => {
            const code = button.dataset.copyTicket || '';
            if (!code) return;
            try {
                await navigator.clipboard.writeText(code);
                button.textContent = 'Copied ✓';
            } catch {
                const codeElement = document.querySelector('#ticket-code');
                if (codeElement) {
                    const range = document.createRange();
                    range.selectNodeContents(codeElement);
                    const selection = window.getSelection();
                    selection?.removeAllRanges();
                    selection?.addRange(range);
                    button.textContent = 'Select and copy';
                }
            }
        });
    });
});
