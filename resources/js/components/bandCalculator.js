export default function bandCalculator({
    skill = 'listening',
    initialCorrect = 0,
    initialWrong = 0,
    initialUnanswered = 40,
    initialOverrideEnabled = false,
    initialOverrideBand = '',
    initialOverrideReason = '',
    conversionTable = [],
}) {
    return {
        skill,
        correct: Number(initialCorrect),
        wrong: Number(initialWrong),
        unanswered: Number(initialUnanswered),
        overrideEnabled: Boolean(initialOverrideEnabled),
        overrideBand: initialOverrideBand === null ? '' : String(initialOverrideBand),
        overrideReason: initialOverrideReason ?? '',
        conversionTable,

        rebalanceFromCorrect() {
            this.correct = Math.max(0, Math.min(40, Number(this.correct) || 0));
            const remaining = Math.max(0, 40 - this.correct);
            if (this.wrong > remaining) {
                this.wrong = remaining;
            }
            this.unanswered = Math.max(0, 40 - this.correct - this.wrong);
        },

        rebalanceFromWrong() {
            this.wrong = Math.max(0, Math.min(40 - this.correct, Number(this.wrong) || 0));
            this.unanswered = Math.max(0, 40 - this.correct - this.wrong);
        },

        get totalCount() {
            return Number(this.correct) + Number(this.wrong) + Number(this.unanswered);
        },

        get estimatedBand() {
            const c = Math.max(0, Math.min(40, Number(this.correct) || 0));
            for (const row of this.conversionTable) {
                if (c >= row.min && c <= row.max) {
                    return Number(row.band).toFixed(1);
                }
            }
            return '0.0';
        },

        get canSubmit() {
            if (this.totalCount !== 40) return false;
            if (this.overrideEnabled && this.overrideBand !== '' && this.overrideReason.trim() === '') {
                return false;
            }
            return true;
        },
    };
}
