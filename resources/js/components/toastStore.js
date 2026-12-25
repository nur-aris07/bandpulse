const HISTORY_KEY = 'bandpulse_toast_history';
const MAX_HISTORY = 20;
const MAX_VISIBLE = 4;

export default function toastStore() {
    return {
        items: [],
        history: [],
        historyOpen: false,
        _counter: 0,
        _timers: {},

        init() {
            try {
                const raw = sessionStorage.getItem(HISTORY_KEY);
                if (raw) {
                    const parsed = JSON.parse(raw);
                    if (Array.isArray(parsed)) {
                        this.history = parsed.slice(0, MAX_HISTORY);
                    }
                }
            } catch {
                this.history = [];
            }

            window.addEventListener('bandpulse:toast', (event) => {
                if (event.detail) {
                    this.push(event.detail);
                }
            });
        },

        hydrate(initialToasts = []) {
            for (const toast of initialToasts) {
                this.push(toast);
            }
        },

        push({ type = 'info', title = '', message = '' }) {
            if (!message && !title) return;

            const id = ++this._counter;
            const entry = {
                id,
                type,
                title,
                message,
                time: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }),
                paused: false,
            };

            this.items.push(entry);
            if (this.items.length > MAX_VISIBLE) {
                const dropped = this.items.shift();
                if (dropped) clearTimeout(this._timers[dropped.id]);
            }

            this.history.unshift({ type, title, message, time: entry.time });
            if (this.history.length > MAX_HISTORY) {
                this.history = this.history.slice(0, MAX_HISTORY);
            }
            this._persistHistory();

            if (type === 'success' || type === 'info') {
                this._scheduleDismiss(id, 6000);
            }
        },

        dismiss(id) {
            clearTimeout(this._timers[id]);
            delete this._timers[id];
            this.items = this.items.filter((item) => item.id !== id);
        },

        pause(id) {
            clearTimeout(this._timers[id]);
            delete this._timers[id];
        },

        resume(item) {
            if (item.type === 'success' || item.type === 'info') {
                this._scheduleDismiss(item.id, 3000);
            }
        },

        clearHistory() {
            this.history = [];
            this._persistHistory();
        },

        _scheduleDismiss(id, delay) {
            clearTimeout(this._timers[id]);
            this._timers[id] = setTimeout(() => this.dismiss(id), delay);
        },

        _persistHistory() {
            try {
                sessionStorage.setItem(HISTORY_KEY, JSON.stringify(this.history));
            } catch {
                // ignore quota/private mode errors
            }
        },
    };
}
