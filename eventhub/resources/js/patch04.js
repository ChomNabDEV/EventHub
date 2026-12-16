// EventHub Patch 04: persisted theme, attendee check-in and QR scanning.
document.addEventListener('DOMContentLoaded', () => {
    const root = document.documentElement;
    const themeButtons = document.querySelectorAll('[data-theme-toggle]');

    const syncThemeButtons = () => {
        const isDark = root.dataset.theme === 'dark';
        themeButtons.forEach((button) => {
            button.setAttribute('aria-pressed', String(isDark));
            button.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
            const icon = button.querySelector('[data-theme-icon]');
            const label = button.querySelector('[data-theme-label]');
            if (icon) icon.textContent = isDark ? '☀' : '☾';
            if (label) label.textContent = isDark ? 'Light mode' : (button.classList.contains('public-theme-toggle') ? 'Dark' : 'Dark mode');
        });
    };

    syncThemeButtons();
    themeButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const nextTheme = root.dataset.theme === 'dark' ? 'light' : 'dark';
            root.dataset.theme = nextTheme;
            try { localStorage.setItem('eventhub-theme', nextTheme); } catch (_) { /* Theme still works for this page. */ }
            syncThemeButtons();
        });
    });

    // Keep manual check-in forms and the camera scanner scoped to the selected event.
    const scannerEvent = document.querySelector('[data-scanner-event]');
    const manualEventInputs = document.querySelectorAll('[data-manual-event]');
    const syncEventScope = () => {
        manualEventInputs.forEach((input) => { input.value = scannerEvent?.value || ''; });
    };
    scannerEvent?.addEventListener('change', syncEventScope);

    const resultBox = document.querySelector('[data-scanner-result]');
    const checkinForms = document.querySelectorAll('[data-manual-checkin]');
    const checkinEndpoint = checkinForms[0]?.action || document.querySelector('[data-manual-checkin]')?.getAttribute('action');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let scanner = null;
    let scanBusy = false;

    const showResult = (message, state = 'idle', attendee = '', eventName = '') => {
        if (!resultBox) return;
        resultBox.dataset.state = state;
        resultBox.replaceChildren();
        const messageNode = document.createElement('strong');
        messageNode.textContent = message;
        resultBox.append(messageNode);
        if (attendee) {
            const detail = document.createElement('span');
            detail.textContent = ` · ${attendee}${eventName ? ` — ${eventName}` : ''}`;
            resultBox.append(detail);
        }
    };

    const normalizeTicketCode = (rawValue) => {
        const value = String(rawValue || '').trim().toUpperCase();
        const match = value.match(/EH-[A-Z0-9]{14}/);
        return match ? match[0] : '';
    };

    const verifyTicket = async (ticketCode, eventId = '') => {
        if (!checkinEndpoint) throw new Error('Check-in endpoint is not available on this page.');
        const response = await fetch(checkinEndpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ ticket_code: ticketCode, event_id: eventId || null }),
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok && !data.code) {
            const validationMessage = data.errors ? Object.values(data.errors).flat()[0] : null;
            throw new Error(validationMessage || data.message || 'Unable to verify this ticket.');
        }
        return data;
    };

    checkinForms.forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const formData = new FormData(form);
            const ticketCode = normalizeTicketCode(formData.get('ticket_code'));
            const eventId = formData.get('event_id') || scannerEvent?.value || '';

            if (!ticketCode) {
                showResult('Enter a valid EventHub ticket code (EH- followed by 14 letters or numbers).', 'invalid');
                return;
            }

            showResult('Verifying ticket…');
            try {
                const data = await verifyTicket(ticketCode, eventId);
                showResult(data.message || 'Ticket verified.', data.code || 'idle', data.attendee || '', data.event || '');
                if (data.ok) {
                    window.setTimeout(() => window.location.reload(), 1100);
                }
            } catch (error) {
                showResult(error.message || 'Unable to verify this ticket.', 'invalid');
            }
        });
    });

    const startButton = document.querySelector('[data-start-scanner]');
    const stopButton = document.querySelector('[data-stop-scanner]');
    const placeholder = document.querySelector('[data-scanner-placeholder]');
    const scannerHost = document.getElementById('qr-reader');

    const setScannerButtons = (running) => {
        if (startButton) startButton.disabled = running;
        if (stopButton) stopButton.disabled = !running;
        if (placeholder) placeholder.hidden = running;
    };

    const stopScanner = async () => {
        if (!scanner) {
            setScannerButtons(false);
            return;
        }
        try {
            if (scanner.isScanning) await scanner.stop();
            await scanner.clear();
        } catch (_) { /* The camera may already have stopped. */ }
        scanner = null;
        setScannerButtons(false);
    };

    const loadScannerLibrary = () => new Promise((resolve, reject) => {
        if (window.Html5Qrcode) return resolve();
        const existing = document.querySelector('script[data-eventhub-qr-scanner]');
        if (existing) {
            if (existing.dataset.loaded === 'true' && window.Html5Qrcode) return resolve();
            existing.addEventListener('load', resolve, { once: true });
            existing.addEventListener('error', reject, { once: true });
            return;
        }
        const script = document.createElement('script');
        script.src = 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js';
        script.async = true;
        script.dataset.eventhubQrScanner = 'true';
        script.onload = () => { script.dataset.loaded = 'true'; resolve(); };
        script.onerror = () => { script.remove(); reject(new Error('QR scanner library could not be downloaded.')); };
        document.head.append(script);
    });

    startButton?.addEventListener('click', async () => {
        try {
            showResult('Loading camera scanner…');
            await loadScannerLibrary();
            if (!window.Html5Qrcode || !scannerHost) throw new Error('QR scanner library could not be loaded. Check your internet connection.');
            scanner = new window.Html5Qrcode('qr-reader');
            await scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 220, height: 220 }, aspectRatio: 1 },
                async (decodedText) => {
                    if (scanBusy) return;
                    scanBusy = true;
                    const ticketCode = normalizeTicketCode(decodedText);
                    if (!ticketCode) {
                        showResult('The QR code is not an EventHub ticket. Try another code.', 'invalid');
                        scanBusy = false;
                        return;
                    }
                    showResult('Ticket found. Verifying…');
                    try {
                        const data = await verifyTicket(ticketCode, scannerEvent?.value || '');
                        showResult(data.message || 'Ticket verified.', data.code || 'idle', data.attendee || '', data.event || '');
                        await stopScanner();
                        scanBusy = false;
                        if (data.ok && data.code === 'checked_in') {
                            window.setTimeout(() => window.location.reload(), 1600);
                        }
                    } catch (error) {
                        showResult(error.message || 'Unable to verify this ticket.', 'invalid');
                        scanBusy = false;
                    }
                },
                () => { /* No QR in this frame; continue scanning. */ },
            );
            setScannerButtons(true);
            showResult('Camera is active. Point it at the attendee ticket QR code.');
        } catch (error) {
            await stopScanner();
            showResult(error.message || 'Could not start the camera. Check browser permission and use localhost or HTTPS.', 'invalid');
        }
    });

    stopButton?.addEventListener('click', async () => {
        await stopScanner();
        showResult('Camera scanner stopped.');
        scanBusy = false;
    });
});
