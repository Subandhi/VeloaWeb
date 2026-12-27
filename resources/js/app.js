/**
 * Perilaku kecil antarmuka Veloa.
 *
 * Ditulis dengan JavaScript vanilla agar landing, login, dan register tidak
 * memerlukan pustaka tambahan dan tetap berfungsi tanpa JS.
 */
document.addEventListener('DOMContentLoaded', () => {
    // Tombol tampil/sembunyikan kata sandi.
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const input = document.getElementById(button.dataset.passwordToggle);

        if (!input) {
            return;
        }

        const label = button.querySelector('[data-password-label]');

        button.addEventListener('click', () => {
            const revealed = input.type === 'text';

            input.type = revealed ? 'password' : 'text';
            button.setAttribute('aria-pressed', String(! revealed));
            button.setAttribute('aria-label', revealed ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');

            if (label) {
                label.textContent = revealed ? 'Tampilkan' : 'Sembunyikan';
            }
        });
    });

    // Header transparan di atas hero, memutih saat halaman digulir.
    const header = document.querySelector('[data-site-header]');

    if (header && header.dataset.transparent === 'true') {
        const applyState = () => {
            header.dataset.scrolled = String(window.scrollY > 16);
        };

        applyState();
        window.addEventListener('scroll', applyState, { passive: true });
    }

    // Tutup menu mobile setelah sebuah tautan dipilih.
    document.querySelectorAll('[data-mobile-menu] a').forEach((link) => {
        link.addEventListener('click', () => {
            const menu = link.closest('[data-mobile-menu]');

            if (menu && menu.tagName === 'DETAILS') {
                menu.removeAttribute('open');
            }
        });
    });
});

const EARTH_RADIUS_METERS = 6371008.8;
const MAX_PLAUSIBLE_RUNNING_SPEED_MPS = 12.5;

function recordFormatClock(totalDetik) {
    const total = Math.max(0, Math.floor(totalDetik));
    const jam = String(Math.floor(total / 3600)).padStart(2, '0');
    const menit = String(Math.floor((total % 3600) / 60)).padStart(2, '0');
    const detik = String(total % 60).padStart(2, '0');

    return `${jam}:${menit}:${detik}`;
}

function recordFormatDurationWords(totalDetik) {
    const total = Math.max(0, Math.floor(totalDetik));
    const jam = Math.floor(total / 3600);
    const menit = Math.floor((total % 3600) / 60);
    const detik = total % 60;

    if (jam > 0) {
        return `${jam} jam ${menit} menit ${detik} detik`;
    }

    return `${menit} menit ${detik} detik`;
}

function recordFormatDistance(kilometer) {
    return new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number.isFinite(kilometer) ? kilometer : 0);
}

function recordHaversineMeters(titikA, titikB) {
    const toRadians = (derajat) => (derajat * Math.PI) / 180;
    const selisihLat = toRadians(titikB.latitude - titikA.latitude);
    const selisihLon = toRadians(titikB.longitude - titikA.longitude);
    const latA = toRadians(titikA.latitude);
    const latB = toRadians(titikB.latitude);
    const a = Math.sin(selisihLat / 2) ** 2
        + Math.cos(latA) * Math.cos(latB) * Math.sin(selisihLon / 2) ** 2;

    return 2 * EARTH_RADIUS_METERS * Math.asin(Math.min(1, Math.sqrt(a)));
}

function recordFormatDateTimeInTimeZone(date, timeZone) {
    try {
        const parts = new Intl.DateTimeFormat('en-GB', {
            timeZone,
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23',
        }).formatToParts(date);
        const nilai = {};

        parts.forEach((part) => {
            nilai[part.type] = part.value;
        });

        return `${nilai.year}-${nilai.month}-${nilai.day}T${nilai.hour}:${nilai.minute}`;
    } catch (error) {
        const pad = (angka) => String(angka).padStart(2, '0');

        return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`
            + `T${pad(date.getHours())}:${pad(date.getMinutes())}`;
    }
}

function initRecordActivity() {
    const root = document.querySelector('[data-record-root]');

    if (!root) {
        return;
    }

    const statusEl = root.querySelector('[data-record-status]');
    const timerEl = root.querySelector('[data-record-timer]');
    const distanceEl = root.querySelector('[data-record-distance]');
    const accuracyEl = root.querySelector('[data-record-accuracy]');
    const startBtn = root.querySelector('[data-record-start]');
    const stopBtn = root.querySelector('[data-record-stop]');
    const resetBtn = root.querySelector('[data-record-reset]');
    const messageEl = root.querySelector('[data-record-message]');
    const noteEl = root.querySelector('[data-record-note]');
    const fallbackEl = root.querySelector('[data-record-fallback]');
    const fallbackTextEl = root.querySelector('[data-record-fallback-text]');
    const form = root.querySelector('[data-record-form]');
    const previewEl = root.querySelector('[data-record-preview]');
    const previewTimeEl = root.querySelector('[data-record-preview-waktu]');
    const previewDurationEl = root.querySelector('[data-record-preview-durasi]');
    const previewSecondsEl = root.querySelector('[data-record-preview-detik]');
    const dateInput = root.querySelector('[data-record-input-tanggal]');
    const durationInput = root.querySelector('[data-record-input-durasi]');
    const jarakInput = root.querySelector('[data-record-input-jarak]');
    const rpeSelect = root.querySelector('[data-record-input-rpe]');
    const saveBtn = root.querySelector('[data-record-save]');
    const timeZone = root.dataset.recordTimezone || 'UTC';

    let state = 'idle';
    let watchId = null;
    let timerId = null;
    let startedAtMs = null;
    let lastPosition = null;
    let distanceMeters = 0;
    let acceptedCount = 0;
    let skippedCount = 0;

    const setStatus = (text) => {
        statusEl.textContent = text;
    };

    const showMessage = (text) => {
        messageEl.textContent = text;
        messageEl.hidden = text === '';
    };

    const showNote = (text) => {
        noteEl.textContent = text;
        noteEl.hidden = text === '';
    };

    const showFallback = (text) => {
        fallbackTextEl.textContent = text;
        fallbackEl.hidden = false;
    };

    const hideFallback = () => {
        fallbackTextEl.textContent = '';
        fallbackEl.hidden = true;
    };

    const updateDistanceDisplay = () => {
        distanceEl.textContent = recordFormatDistance(distanceMeters / 1000);
    };

    const stopWatching = () => {
        if (watchId !== null) {
            try {
                navigator.geolocation.clearWatch(watchId);
            } catch (error) {
                watchId = null;
            }
        }

        watchId = null;

        if (timerId !== null) {
            window.clearInterval(timerId);
            timerId = null;
        }
    };

    const resetData = () => {
        stopWatching();
        state = 'idle';
        startedAtMs = null;
        lastPosition = null;
        distanceMeters = 0;
        acceptedCount = 0;
        skippedCount = 0;
        timerEl.textContent = recordFormatClock(0);
        updateDistanceDisplay();
        accuracyEl.textContent = 'Belum tersedia';
        dateInput.value = '';
        durationInput.value = '';
        jarakInput.value = '';
        rpeSelect.value = '';
        previewTimeEl.textContent = '-';
        previewDurationEl.textContent = '-';
        previewSecondsEl.textContent = '-';
        previewEl.hidden = true;
        saveBtn.disabled = true;
        startBtn.disabled = false;
        stopBtn.disabled = true;
        resetBtn.hidden = true;
        showMessage('');
        showNote('');
        hideFallback();
        setStatus('Belum dimulai');
    };

    const periksaDukunganRecord = () => {
        if (window.isSecureContext === false) {
            return {
                message: 'Record tidak dapat dimulai karena halaman ini tidak menggunakan koneksi aman. Gunakan HTTPS atau localhost, atau pilih pencatatan manual.',
                fallback: 'Record memerlukan koneksi aman (HTTPS atau localhost). Gunakan pencatatan manual untuk mencatat aktivitas.',
            };
        }

        if (
            typeof navigator === 'undefined'
            || !('geolocation' in navigator)
            || !navigator.geolocation
            || typeof navigator.geolocation.watchPosition !== 'function'
            || typeof navigator.geolocation.clearWatch !== 'function'
        ) {
            return {
                message: 'Browser ini tidak menyediakan Geolocation API yang didukung untuk Record. Gunakan pencatatan manual.',
                fallback: 'Record tidak tersedia di browser ini. Gunakan pencatatan manual untuk mencatat aktivitas.',
            };
        }

        return null;
    };

    const gagalMemulai = (masalah) => {
        setStatus('Record tidak dapat digunakan');
        stopBtn.disabled = true;
        resetBtn.hidden = true;
        startBtn.disabled = false;
        showMessage(masalah.message);
        showFallback(masalah.fallback);
    };

    const gagalMerekam = (message) => {
        stopWatching();
        state = 'error';
        startedAtMs = null;
        lastPosition = null;
        distanceMeters = 0;
        acceptedCount = 0;
        skippedCount = 0;
        timerEl.textContent = recordFormatClock(0);
        updateDistanceDisplay();
        dateInput.value = '';
        durationInput.value = '';
        jarakInput.value = '';
        rpeSelect.value = '';
        previewEl.hidden = true;
        saveBtn.disabled = true;
        startBtn.disabled = false;
        stopBtn.disabled = true;
        resetBtn.hidden = true;
        showNote('');
        setStatus('Record tidak dapat digunakan');
        showMessage(message);
        showFallback('Record dihentikan. Gunakan pencatatan manual untuk mencatat aktivitas ini.');
    };

    const perbaruiTimer = () => {
        if (startedAtMs === null) {
            return;
        }

        const detik = Math.max(0, Math.floor((Date.now() - startedAtMs) / 1000));
        timerEl.textContent = recordFormatClock(detik);
    };

    const saatPosisiDiterima = (position) => {
        if (state !== 'recording') {
            return;
        }

        const coords = position && position.coords;

        if (
            !coords
            || typeof coords.latitude !== 'number'
            || typeof coords.longitude !== 'number'
        ) {
            return;
        }

        const latitude = coords.latitude;
        const longitude = coords.longitude;
        const accuracy = typeof coords.accuracy === 'number' ? coords.accuracy : Number.NaN;
        const timestamp = position && Number.isFinite(Number(position.timestamp))
            ? Number(position.timestamp)
            : Date.now();

        if (
            !Number.isFinite(latitude)
            || !Number.isFinite(longitude)
            || latitude < -90
            || latitude > 90
            || longitude < -180
            || longitude > 180
            || (latitude === 0 && longitude === 0)
        ) {
            return;
        }

        accuracyEl.textContent = Number.isFinite(accuracy) && accuracy >= 0
            ? `±${Math.round(accuracy)} m`
            : 'Tidak tersedia';

        const posisiSekarang = { latitude, longitude, timestamp };

        if (lastPosition === null) {
            lastPosition = posisiSekarang;
            acceptedCount = 1;
            setStatus('Merekam... Posisi GPS pertama diterima. Menunggu pergerakan.');

            return;
        }

        if (latitude === lastPosition.latitude && longitude === lastPosition.longitude) {
            return;
        }

        if (timestamp <= lastPosition.timestamp) {
            return;
        }

        const jarakSegmen = recordHaversineMeters(lastPosition, posisiSekarang);
        const selisihDetik = (timestamp - lastPosition.timestamp) / 1000;

        if (jarakSegmen <= 0 || selisihDetik <= 0) {
            return;
        }

        if (jarakSegmen / selisihDetik > MAX_PLAUSIBLE_RUNNING_SPEED_MPS) {
            skippedCount += 1;
            showNote(`${skippedCount} lonjakan posisi tidak wajar diabaikan.`);
            setStatus(`Merekam... ${acceptedCount} posisi valid diterima.`);

            return;
        }

        distanceMeters += jarakSegmen;
        lastPosition = posisiSekarang;
        acceptedCount += 1;
        updateDistanceDisplay();
        setStatus(`Merekam... ${acceptedCount} posisi valid diterima.`);
    };

    const saatPosisiGagal = (error) => {
        if (state !== 'recording') {
            return;
        }

        let message = 'Posisi GPS tidak tersedia. Periksa sinyal atau pengaturan lokasi perangkat, lalu gunakan pencatatan manual bila tetap gagal.';

        if (error && error.code === 1) {
            message = 'Izin lokasi ditolak. Record tidak dapat melanjutkan. Gunakan pencatatan manual untuk mencatat aktivitas.';
        } else if (error && error.code === 3) {
            message = 'Permintaan posisi GPS melewati batas waktu. Record dihentikan; gunakan pencatatan manual untuk mencatat aktivitas.';
        }

        gagalMerekam(message);
    };

    const mulaiMerekam = () => {
        if (state === 'recording') {
            return;
        }

        if (state === 'stopped') {
            const lanjut = window.confirm('Mulai rekaman baru? Hasil Record yang belum disimpan akan dibuang.');

            if (!lanjut) {
                return;
            }
        }

        const masalah = periksaDukunganRecord();

        if (masalah !== null) {
            gagalMemulai(masalah);

            return;
        }

        resetData();
        state = 'recording';
        startedAtMs = Date.now();
        const waktuMulai = recordFormatDateTimeInTimeZone(new Date(startedAtMs), timeZone);
        dateInput.value = waktuMulai;
        previewTimeEl.textContent = waktuMulai.replace('T', ' ');
        startBtn.disabled = true;
        stopBtn.disabled = false;
        resetBtn.hidden = false;
        setStatus('Merekam... Menunggu posisi GPS pertama.');
        timerEl.textContent = recordFormatClock(0);

        try {
            watchId = navigator.geolocation.watchPosition(
                saatPosisiDiterima,
                saatPosisiGagal,
                {
                    enableHighAccuracy: true,
                    maximumAge: 0,
                    timeout: 15000,
                },
            );
        } catch (error) {
            gagalMerekam('Record tidak dapat dimulai pada perangkat atau browser ini. Gunakan pencatatan manual untuk mencatat aktivitas.');
        }

        if (watchId !== null) {
            timerId = window.setInterval(perbaruiTimer, 1000);
        }
    };

    const hentikanMerekam = () => {
        if (state !== 'recording' || startedAtMs === null) {
            return;
        }

        stopWatching();
        const durasiDetik = Math.max(1, Math.floor((Date.now() - startedAtMs) / 1000));
        const jarakKm = Math.round((distanceMeters / 1000) * 100) / 100;
        const jarakValid = Number.isFinite(jarakKm) && jarakKm > 0 && acceptedCount >= 2;

        state = 'stopped';
        startedAtMs = null;
        timerEl.textContent = recordFormatClock(durasiDetik);
        durationInput.value = String(durasiDetik);
        jarakInput.value = jarakKm.toFixed(2);
        previewTimeEl.textContent = dateInput.value === '' ? '-' : dateInput.value.replace('T', ' ');
        previewDurationEl.textContent = recordFormatDurationWords(durasiDetik);
        previewSecondsEl.textContent = String(durasiDetik);
        previewEl.hidden = false;
        saveBtn.disabled = !jarakValid;
        startBtn.disabled = false;
        stopBtn.disabled = true;
        resetBtn.hidden = false;

        if (jarakValid) {
            hideFallback();
            showMessage('');
            setStatus('Record dihentikan. Periksa pratinjau lalu lengkapi RPE sebelum menyimpan.');
        } else {
            setStatus('Record dihentikan, tetapi jarak belum cukup untuk disimpan.');
            showMessage('Jarak hasil Record belum cukup untuk disimpan (minimal 0,01 km dari posisi GPS valid). Batalkan rekaman atau gunakan pencatatan manual.');
            showFallback('Hasil Record belum cukup untuk disimpan. Kamu dapat merekam ulang atau menggunakan pencatatan manual.');
        }
    };

    const batalkanRekaman = () => {
        const konfirmasi = window.confirm('Batalkan rekaman? Hasil Record yang belum disimpan akan dibuang.');

        if (!konfirmasi) {
            return;
        }

        resetData();
        showNote('Rekaman dibatalkan. Tidak ada catatan yang disimpan.');
    };

    const pulihkanHasilRecordSebelumnya = () => {
        const oldJarak = jarakInput.value.trim();
        const oldDurasi = durationInput.value.trim();
        const oldTanggal = dateInput.value.trim();
        const jarak = Number(oldJarak);
        const durasi = Number(oldDurasi);

        if (
            oldJarak === ''
            || oldDurasi === ''
            || oldTanggal === ''
            || !/^\d+(\.\d{1,2})?$/.test(oldJarak)
            || !Number.isFinite(jarak)
            || jarak <= 0
            || !Number.isInteger(durasi)
            || durasi <= 0
        ) {
            resetData();

            return;
        }

        state = 'stopped';
        timerEl.textContent = recordFormatClock(durasi);
        distanceEl.textContent = recordFormatDistance(jarak);
        previewTimeEl.textContent = oldTanggal.replace('T', ' ');
        previewDurationEl.textContent = recordFormatDurationWords(durasi);
        previewSecondsEl.textContent = String(durasi);
        previewEl.hidden = false;
        saveBtn.disabled = false;
        startBtn.disabled = false;
        stopBtn.disabled = true;
        resetBtn.hidden = false;
        setStatus('Pratinjau hasil Record sebelumnya. Periksa kembali lalu simpan.');
    };

    startBtn.addEventListener('click', mulaiMerekam);
    stopBtn.addEventListener('click', hentikanMerekam);
    resetBtn.addEventListener('click', batalkanRekaman);

    dateInput.addEventListener('input', () => {
        if (state === 'stopped' && dateInput.value !== '') {
            previewTimeEl.textContent = dateInput.value.replace('T', ' ');
        }
    });

    form.addEventListener('submit', (event) => {
        if (state !== 'stopped' || saveBtn.disabled) {
            event.preventDefault();
            showMessage('Hasil Record belum siap disimpan. Mulai dan hentikan Record terlebih dahulu.');
        }
    });

    window.addEventListener('pagehide', () => {
        if (watchId !== null) {
            try {
                navigator.geolocation.clearWatch(watchId);
            } catch (error) {
                watchId = null;
            }

            watchId = null;
        }

        if (timerId !== null) {
            window.clearInterval(timerId);
            timerId = null;
        }
    });

    if (dateInput.value.trim() !== '' || durationInput.value.trim() !== '' || jarakInput.value.trim() !== '') {
        pulihkanHasilRecordSebelumnya();
    }
}

document.addEventListener('DOMContentLoaded', () => {
    initRecordActivity();
});
