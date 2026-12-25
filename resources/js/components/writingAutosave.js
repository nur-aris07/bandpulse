export default function writingAutosave({
    taskType = 'task_1',
    initialText = '',
    minWords = 150,
    autosaveUrl = '',
    csrfToken = '',
    storageKey = '',
}) {
    return {
        text: initialText,
        minWords: Number(minWords),
        saveState: 'Tersimpan',
        hasLocalBackup: false,
        _debounce: null,

        init() {
            if (storageKey) {
                const cached = localStorage.getItem(storageKey);
                if (cached !== null && cached !== this.text) {
                    this.hasLocalBackup = true;
                }
            }
        },

        get wordCount() {
            const trimmed = this.text.trim();
            if (trimmed === '') return 0;
            return trimmed.split(/\s+/).filter(Boolean).length;
        },

        get meetsMinimum() {
            return this.wordCount >= this.minWords;
        },

        onInput() {
            this.saveState = 'Menyimpan...';
            if (storageKey) {
                localStorage.setItem(storageKey, this.text);
            }
            clearTimeout(this._debounce);
            this._debounce = setTimeout(() => this.save(), 900);
        },

        restoreLocalBackup() {
            if (!storageKey) return;
            const cached = localStorage.getItem(storageKey);
            if (cached !== null) {
                this.text = cached;
                this.hasLocalBackup = false;
                this.save();
            }
        },

        async save() {
            if (!autosaveUrl) return;
            try {
                const res = await fetch(autosaveUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        task_type: taskType,
                        raw_answer: this.text,
                    }),
                });
                if (res.ok) {
                    this.saveState = 'Tersimpan';
                    if (storageKey) {
                        localStorage.removeItem(storageKey);
                    }
                    this.hasLocalBackup = false;
                } else {
                    this.saveState = 'Unsaved — Retrying';
                }
            } catch {
                this.saveState = 'Cadangan Lokal — Offline';
            }
        },
    };
}
