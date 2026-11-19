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

window.Alpine = Alpine;
Alpine.start();
