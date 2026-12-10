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

const mapCard = document.querySelector('#lokasi');
function openSection(hash) {
    if (hash === '#lokasi' || hash === '#aturcara') {
        document.querySelector(hash).open = true;
    }
}
mapCard.addEventListener('toggle', () => {
    const frame = mapCard.querySelector('iframe');
    if (mapCard.open && !frame.hasAttribute('src')) frame.src = frame.dataset.src;
});
document.querySelectorAll('a[href="#lokasi"], a[href="#aturcara"]').forEach(link => {
    link.addEventListener('click', () => openSection(link.hash));
});
openSection(location.hash);

const number = document.querySelector('#staff-no');
if (number) {
    const nameField = document.querySelector('#staff-name');
    const departmentField = document.querySelector('#staff-department');
    const message = document.querySelector('#staff-message');
    let timer, active;
    function lookup() {
        clearTimeout(timer);
        active?.abort();
        nameField.value = departmentField.value = message.textContent = '';
        if (!number.value || !number.validity.valid) return;
        const controller = new AbortController();
        active = controller;
        timer = setTimeout(async () => {
            message.textContent = 'Menyemak MyStaff…';
            try {
                const response = await fetch(number.dataset.url, {
                    method: 'POST', signal: controller.signal,
                    headers: {'Content-Type':'application/json', Accept:'application/json', 'X-CSRF-TOKEN':number.form.elements._token.value},
                    body: JSON.stringify({staff_no:number.value}),
                });
                const data = await response.json();
                if (controller.signal.aborted) return;
                if (!response.ok) throw new Error(data.errors?.staff_no?.[0] || 'Semakan tidak tersedia. Sila cuba lagi.');
                nameField.value = data.name;
                departmentField.value = data.department;
                message.textContent = '';
            } catch (error) {
                if (!controller.signal.aborted) message.textContent = error.message;
            }
        }, 550);
    }
    number.addEventListener('input', lookup);
    lookup();
}

const quota = document.querySelector('#kuota');
if (quota) {
    let timer, generation = 0;
    async function refresh(version) {
        const status = quota.querySelector('.quota-status');
        try {
            const response = await fetch(quota.dataset.url, {cache:'no-store'});
            if (!response.ok) throw new Error();
            const rows = await response.json();
            if (version !== generation) return;
            const body = quota.querySelector('tbody');
            body.replaceChildren();
            for (const row of rows) {
                const tr = body.insertRow();
                for (const value of [row.name, row.used, row.quota, row.quota - row.used]) tr.insertCell().textContent = value;
            }
            status.textContent = 'Dikemas kini pada ' + new Date().toLocaleTimeString('ms-MY');
        } catch {
            if (version === generation) status.textContent = 'Kuota semasa tidak dapat dimuatkan. Mencuba semula…';
        }
        if (version === generation && quota.open) timer = setTimeout(() => refresh(version), 15000);
    }
    quota.addEventListener('toggle', () => {
        clearTimeout(timer);
        generation++;
        if (quota.open) refresh(generation);
    });
}

const music = new Audio(new URL('majlis.wav', document.querySelector('script[src$="invitation.js"]').src));
music.loop = true;
music.volume = 0.32;
const musicButton = document.querySelector('#music-toggle');
function updateMusic() {
    musicButton.textContent = music.paused ? 'Mainkan muzik' : 'Jeda muzik';
    musicButton.setAttribute('aria-pressed', String(!music.paused));
}
music.addEventListener('play', updateMusic);
music.addEventListener('pause', updateMusic);
musicButton.addEventListener('click', () => music.paused ? music.play().catch(updateMusic) : music.pause());
envelope?.querySelector('.open-invite').addEventListener('click', () => music.play().catch(updateMusic));
