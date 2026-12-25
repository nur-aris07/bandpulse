export default function stageTimer({
    initialSeconds = 0,
    initialActiveSeconds = 0,
    autosaveUrl = '',
    csrfToken = '',
    initialStatus = 'not_started',
}) {
    return {
        remainingSeconds: Number(initialSeconds),
        activeSeconds: Number(initialActiveSeconds),
        running: false,
        overtime: Number(initialSeconds) <= 0,
        status: initialStatus,
        saveState: 'Tersimpan',
        _interval: null,
        _lastTick: null,
        _heartbeatCounter: 0,

        init() {
            this.saveState = 'Siap';
        },

        get formattedTime() {
            const total = Math.max(0, Math.floor(this.remainingSeconds));
            const h = Math.floor(total / 3600);
            const m = Math.floor((total % 3600) / 60);
            const s = total % 60;
            const pad = (n) => String(n).padStart(2, '0');
            return h > 0 ? `${pad(h)}:${pad(m)}:${pad(s)}` : `${pad(m)}:${pad(s)}`;
        },

        start() {
            if (this.running) return;
            this.running = true;
            this.status = 'in_progress';
            this._lastTick = Date.now();
            this._interval = setInterval(() => this.tick(), 250);
            this.syncTimer();
        },

        pause() {
            if (!this.running) return;
            this.running = false;
            this.status = 'paused';
            clearInterval(this._interval);
            this._interval = null;
            this.syncTimer();
        },

        toggle() {
            this.running ? this.pause() : this.start();
        },

        tick() {
            const now = Date.now();
            const deltaSec = (now - this._lastTick) / 1000;
            this._lastTick = now;
            this.activeSeconds += deltaSec;

            if (this.remainingSeconds > 0) {
                this.remainingSeconds = Math.max(0, this.remainingSeconds - deltaSec);
                if (this.remainingSeconds === 0) {
                    this.overtime = true;
                }
            } else {
                this.overtime = true;
            }

            this._heartbeatCounter += deltaSec;
            if (this._heartbeatCounter >= 15) {
                this._heartbeatCounter = 0;
                this.syncTimer();
            }
        },

        async syncTimer() {
            if (!autosaveUrl) return;
            this.saveState = 'Menyimpan...';
            try {
                const res = await fetch(autosaveUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        timer_remaining_seconds: Math.round(this.remainingSeconds),
                        active_seconds: Math.round(this.activeSeconds),
                        timer_status: this.running ? 'in_progress' : 'paused',
                    }),
                });
                this.saveState = res.ok ? 'Tersimpan' : 'Gagal menyimpan';
            } catch {
                this.saveState = 'Offline — Mencoba Ulang';
            }
        },
    };
}
