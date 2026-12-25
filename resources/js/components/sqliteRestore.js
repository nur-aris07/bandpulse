export default function sqliteRestore({
    restoreUrl = '',
    statusUrl = '',
    csrfToken = '',
}) {
    return {
        restoring: false,
        state: 'idle',
        message: '',
        error: '',
        _poller: null,

        async startRestore(filename) {
            const modalStore = window.Alpine?.store('confirmModal');
            if (modalStore) {
                const ok = await modalStore.open({
                    title: 'Konfirmasi Restore SQLite',
                    message: `Restore dari ${filename} akan membuat safety snapshot sebelum menimpa database aktif. Lanjutkan?`,
                    confirmText: 'Ya, Restore Sekarang',
                    cancelText: 'Batal',
                    variant: 'danger',
                });
                if (!ok) return;
            }

            this.restoring = true;
            this.state = 'queued';
            this.error = '';
            this.message = `Menjadwalkan pemulihan dari ${filename}...`;

            try {
                const res = await fetch(restoreUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ filename }),
                });

                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    this.restoring = false;
                    this.state = 'failed';
                    this.error = data.message || 'Gagal memulai restore SQLite.';
                    window.Alpine?.store('toasts')?.push({ type: 'error', title: 'Restore Gagal', message: this.error });
                    return;
                }

                this.pollStatus(data.status_url || statusUrl);
            } catch {
                this.restoring = false;
                this.state = 'failed';
                this.error = 'Koneksi ke server lokal terputus saat memulai restore.';
                window.Alpine?.store('toasts')?.push({ type: 'error', title: 'Restore Gagal', message: this.error });
            }
        },

        pollStatus(url) {
            clearInterval(this._poller);
            this._poller = setInterval(async () => {
                try {
                    const res = await fetch(url, {
                        headers: { 'Accept': 'application/json' },
                        cache: 'no-store',
                    });

                    if (res.status === 503) {
                        this.message = 'Database sedang dalam mode pemulihan...';
                        return;
                    }

                    if (!res.ok) return;

                    const data = await res.json();
                    this.state = data.state || 'running';

                    if (data.state === 'running' || data.state === 'queued') {
                        this.message = `Memproses restore (${data.step || data.state})...`;
                        return;
                    }

                    clearInterval(this._poller);
                    this._poller = null;

                    if (data.state === 'completed') {
                        this.message = `Restore selesai dari ${data.restored_from}. Memuat ulang halaman...`;
                        window.Alpine?.store('toasts')?.push({ type: 'success', title: 'Restore Selesai', message: this.message });
                        setTimeout(() => window.location.reload(), 600);
                        return;
                    }

                    if (data.state === 'failed') {
                        this.restoring = false;
                        this.error = data.error || 'Restore gagal dan database dikembalikan ke snapshot awal.';
                        window.Alpine?.store('toasts')?.push({ type: 'error', title: 'Restore Gagal', message: this.error });
                    }
                } catch {
                    this.message = 'Menunggu server selesai menukar file SQLite...';
                }
            }, 1000);
        },
    };
}
