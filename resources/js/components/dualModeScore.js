export default function dualModeScore({
    initialMode = 'components',
    type = 'ielts',
    initialValues = {},
}) {
    return {
        mode: initialMode,
        type,
        c1: initialValues.c1 ?? '',
        c2: initialValues.c2 ?? '',
        c3: initialValues.c3 ?? '',
        c4: initialValues.c4 ?? '',
        overall: initialValues.overall ?? '',

        setMode(newMode) {
            this.mode = newMode;
            if (newMode === 'overall_only') {
                this.c1 = '';
                this.c2 = '';
                this.c3 = '';
                this.c4 = '';
            } else {
                this.recompute();
            }
        },

        recompute() {
            if (this.mode !== 'components') return;
            const vals = [this.c1, this.c2, this.c3, this.c4];
            if (vals.some((v) => v === '' || v === null || Number.isNaN(Number(v)))) {
                this.overall = '';
                return;
            }
            const avg = vals.reduce((acc, v) => acc + Number(v), 0) / 4;
            if (this.type === 'efset') {
                this.overall = Math.max(0, Math.min(100, Math.round(avg * 10) / 10)).toFixed(1);
                return;
            }
            const clamped = Math.max(0, Math.min(9, avg));
            this.overall = (Math.floor((clamped * 2) + 0.5 + 1e-9) / 2).toFixed(1);
        },
    };
}
