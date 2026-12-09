const invitation = document.getElementById('kad');
const envelope = document.getElementById('envelope');
if (envelope && !location.hash && typeof envelope.showModal === 'function') {
    envelope.addEventListener('close', () => invitation.focus({ preventScroll: true }));
    envelope.showModal();
}

const countdown = document.getElementById('countdown');
const start = Date.parse(countdown.dataset.start);
const units = countdown.querySelectorAll('[data-unit]');

function updateCountdown() {
    const seconds = Math.floor((start - Date.now()) / 1000);
    if (!Number.isFinite(seconds) || seconds < 0) {
        countdown.hidden = true;
        return;
    }

    const parts = [
        Math.floor(seconds / 86400),
        Math.floor(seconds / 3600) % 24,
        Math.floor(seconds / 60) % 60,
        seconds % 60,
    ];
    units.forEach((unit, index) => {
        unit.textContent = String(parts[index]).padStart(2, '0');
    });
    countdown.hidden = false;
    window.setTimeout(updateCountdown, 1000);
}

updateCountdown();
