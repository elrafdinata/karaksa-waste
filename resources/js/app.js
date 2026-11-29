import Alpine from 'alpinejs';

/**
 * Hitung mundur sesi tidak aktif. Menampilkan peringatan sebelum sesi habis
 * dan menyediakan tombol "Tetap masuk" yang memperpanjang sesi lewat server.
 * Server tetap yang memutuskan sesi habis (EnforceSessionTimeout).
 */
Alpine.data('sessionTimer', (totalSeconds, expiredUrl, keepAliveUrl) => ({
    deadline: Date.now() + totalSeconds * 1000,
    remaining: totalSeconds,
    warnAt: Math.min(60, Math.floor(totalSeconds / 2)),
    busy: false,

    init() {
        setInterval(() => {
            this.remaining = Math.max(0, Math.ceil((this.deadline - Date.now()) / 1000));
            if (this.remaining === 0) {
                window.location.href = expiredUrl;
            }
        }, 1000);
    },

    get warning() {
        return this.remaining > 0 && this.remaining <= this.warnAt;
    },

    get label() {
        const m = Math.floor(this.remaining / 60);
        const s = String(this.remaining % 60).padStart(2, '0');
        return `${m}:${s}`;
    },

    async keepAlive() {
        this.busy = true;
        try {
            const res = await fetch(keepAliveUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
            });
            if (!res.ok) {
                window.location.href = expiredUrl;
                return;
            }
            this.deadline = Date.now() + totalSeconds * 1000;
        } catch (e) {
            // Koneksi gagal: biarkan hitung mundur berjalan.
        } finally {
            this.busy = false;
        }
    },
}));


/* ==========================================================================
 * Fase 12 / U1 - umpan balik antarmuka (toast, progres, tombol memproses).
 * Tidak mengubah logika bisnis; semua keputusan tetap di server.
 * ========================================================================== */

/** Toast: pesan singkat di pojok layar. Pakai window.kwToast('Teks', 'success|error|warning|info'). */
Alpine.store('toasts', {
    items: [],
    seq: 0,
    push(message, type = 'success', ms = 5000) {
        if (!message) return;
        const id = ++this.seq;
        this.items.push({ id, message: String(message), type, leaving: false });
        if (this.items.length > 4) this.items.shift();
        if (ms > 0) setTimeout(() => this.dismiss(id), ms);
    },
    dismiss(id) {
        const t = this.items.find((i) => i.id === id);
        if (!t || t.leaving) return;
        t.leaving = true;
        setTimeout(() => { this.items = this.items.filter((i) => i.id !== id); }, 200);
    },
});

window.kwToast = (message, type, ms) => Alpine.store('toasts').push(message, type, ms);

/** Bilah progres tipis di atas layar. */
const kwProgress = {
    el: null,
    timer: null,
    start() {
        this.el = this.el || document.getElementById('kw-progress');
        if (!this.el) return;
        clearTimeout(this.timer);
        this.el.classList.remove('is-done');
        void this.el.offsetWidth;
        this.el.classList.add('is-active');
        // Pengaman: bila halaman tidak berpindah (unduhan/dibatalkan), sembunyikan lagi.
        this.timer = setTimeout(() => this.done(), 12000);
    },
    done() {
        if (!this.el) return;
        clearTimeout(this.timer);
        this.el.classList.remove('is-active');
        this.el.classList.add('is-done');
    },
};

const BUSY_RESET_MS = 10000;

function markBusy(form, submitter) {
    const buttons = form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]');
    buttons.forEach((b) => {
        if (b.dataset.kwKeep !== undefined) return;
        b.disabled = true;
        b.classList.add('kw-busy');
    });
    // Aman untuk unduhan dan galat jaringan: tombol hidup lagi setelah jeda.
    setTimeout(() => {
        buttons.forEach((b) => { b.disabled = false; b.classList.remove('kw-busy'); });
        kwProgress.done();
    }, BUSY_RESET_MS);
}

document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    if (form.dataset.noLoading !== undefined) return;
    // Konfirmasi yang dibatalkan, atau form yang ditangani skrip sendiri, tidak diproses.
    if (e.defaultPrevented) return;
    const method = (form.getAttribute('method') || 'get').toLowerCase();
    kwProgress.start();
    if (method === 'post') {
        // Ditunda satu ketukan agar nama/nilai tombol yang ditekan ikut terkirim.
        setTimeout(() => markBusy(form, e.submitter), 0);
    }
});

document.addEventListener('click', (e) => {
    const a = e.target.closest ? e.target.closest('a[href]') : null;
    if (!a || e.defaultPrevented) return;
    if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    if (a.target && a.target !== '_self') return;
    if (a.hasAttribute('download') || a.dataset.noProgress !== undefined) return;
    const href = a.getAttribute('href');
    if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) return;
    let url;
    try { url = new URL(a.href, window.location.href); } catch (err) { return; }
    if (url.origin !== window.location.origin) return;
    if (url.pathname === window.location.pathname && url.search === window.location.search) return;
    // Unduhan berkas (pdf/xlsx/csv) tidak memindahkan halaman.
    if (/\.(pdf|xlsx?|csv|zip|docx?)$/i.test(url.pathname) || /\/(unduh|download|export|ekspor)/i.test(url.pathname)) return;
    kwProgress.start();
});

// Kembali lewat tombol "back" browser: pulihkan keadaan bersih.
window.addEventListener('pageshow', (e) => {
    kwProgress.done();
    if (e.persisted) {
        document.querySelectorAll('.kw-busy').forEach((b) => { b.disabled = false; b.classList.remove('kw-busy'); });
    }
});

document.addEventListener('DOMContentLoaded', () => {
    // Pesan flash dari server menjadi toast.
    document.querySelectorAll('[data-flash]').forEach((el) => {
        window.kwToast(el.textContent.trim(), el.dataset.flash || 'success');
    });

    // Kotak galat validasi: gulir ke sana dan getarkan sekali.
    const alertBox = document.querySelector('main [role="alert"]');
    if (alertBox) {
        alertBox.scrollIntoView({ block: 'center', behavior: 'smooth' });
        alertBox.classList.add('kw-shake');
    }

    // Tombol pintas "/" memfokuskan kotak pencarian.
    document.addEventListener('keydown', (e) => {
        if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
        const tag = (e.target.tagName || '').toLowerCase();
        if (['input', 'textarea', 'select'].includes(tag) || e.target.isContentEditable) return;
        const box = document.querySelector('header input[type="search"]');
        if (box && box.offsetParent !== null) {
            e.preventDefault();
            box.focus();
            box.select();
        }
    });
});


/** Dialog konfirmasi bertema; menggantikan kotak confirm() bawaan browser. */
Alpine.store('confirm', {
    open: false,
    message: '',
    danger: false,
    resolver: null,
    ask(message, danger = false) {
        return new Promise((resolve) => {
            this.message = message;
            this.danger = danger;
            this.resolver = resolve;
            this.open = true;
        });
    },
    trap(event, root) {
        const f = root.querySelectorAll('button');
        if (!f.length) return;
        const first = f[0];
        const last = f[f.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    },
    answer(value) {
        this.open = false;
        const r = this.resolver;
        this.resolver = null;
        if (r) r(value);
    },
});

window.kwConfirm = (message, danger) => Alpine.store('confirm').ask(message, danger);

const DANGER_WORDS = /(batalkan|hapus|tolak|nonaktif|reversal|kembalikan|buang|cancel|delete|reject|deactivate|reverse|discard)/i;

/**
 * Form yang punya onsubmit="return confirm('...')" diubah menjadi dialog bertema.
 * Teks pesan dibaca dengan menjalankan kode atribut itu sendiri (confirm diganti penangkap).
 * Bila pembacaan gagal, atribut asli dibiarkan sehingga konfirmasi bawaan tetap bekerja.
 */
function upgradeConfirmForms() {
    document.querySelectorAll('form[onsubmit*="confirm("]').forEach((form) => {
        const code = form.getAttribute('onsubmit');
        let message = null;
        try {
            new Function('confirm', code)((m) => { message = String(m); return false; });
        } catch (e) {
            return;
        }
        if (!message) return;

        form.removeAttribute('onsubmit');
        form.addEventListener('submit', (e) => {
            if (form.dataset.kwConfirmed === '1') {
                form.dataset.kwConfirmed = '';
                return;
            }
            e.preventDefault();
            const submitter = e.submitter || null;
            window.kwConfirm(message, DANGER_WORDS.test(message)).then((ok) => {
                if (!ok) return;
                form.dataset.kwConfirmed = '1';
                if (typeof form.requestSubmit === 'function') {
                    submitter ? form.requestSubmit(submitter) : form.requestSubmit();
                } else {
                    form.submit();
                }
            });
        });
    });
}

/** Penghitung karakter untuk kolom teks panjang yang punya batas maxlength. */
function addCharCounters() {
    document.querySelectorAll('main textarea[maxlength]').forEach((el) => {
        const max = parseInt(el.getAttribute('maxlength'), 10);
        if (!max || el.dataset.kwCounter) return;
        el.dataset.kwCounter = '1';
        const note = document.createElement('p');
        note.className = 'kw-counter';
        note.setAttribute('aria-hidden', 'true');
        el.insertAdjacentElement('afterend', note);
        const update = () => {
            const n = el.value.length;
            note.textContent = n + ' / ' + max;
            note.classList.toggle('is-near', n >= max * 0.9);
        };
        el.addEventListener('input', update);
        update();
    });
}

/** Kolom teks panjang tumbuh mengikuti isinya (tanpa mengubah nilai). */
function autoGrowTextareas() {
    document.querySelectorAll('main textarea').forEach((el) => {
        const fit = () => {
            if (el.offsetParent === null) return; // tersembunyi: ukur nanti saat diketik
            el.style.height = 'auto';
            el.style.height = Math.min(el.scrollHeight + 2, 480) + 'px';
        };
        el.addEventListener('input', fit);
        fit();
    });
}

/** Penanda online/offline (PWA): memberi tahu bila koneksi hilang atau kembali. */
let wasOffline = !navigator.onLine;
window.addEventListener('offline', () => {
    wasOffline = true;
    if (window.kwToast) window.kwToast(document.documentElement.lang === 'en' ? 'You are offline. Changes cannot be saved until the connection returns.' : 'Kamu sedang offline. Perubahan belum bisa disimpan sampai koneksi kembali.', 'warning', 8000);
});
window.addEventListener('online', () => {
    if (!wasOffline) return;
    wasOffline = false;
    if (window.kwToast) window.kwToast(document.documentElement.lang === 'en' ? 'Back online.' : 'Kembali online.', 'success', 3500);
});

document.addEventListener('DOMContentLoaded', () => {
    upgradeConfirmForms();
    addCharCounters();
    autoGrowTextareas();
});

window.Alpine = Alpine;
Alpine.start();
