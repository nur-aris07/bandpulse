export default function confirmModalStore() {
    return {
        isOpen: false,
        title: 'Konfirmasi Aksi',
        message: '',
        confirmText: 'Lanjutkan',
        cancelText: 'Batal',
        variant: 'info',
        _resolver: null,
        _previousFocus: null,

        open({
            title = 'Konfirmasi Aksi',
            message = '',
            confirmText = 'Lanjutkan',
            cancelText = 'Batal',
            variant = 'info',
        } = {}) {
            this._previousFocus = document.activeElement;
            this.title = title;
            this.message = message;
            this.confirmText = confirmText;
            this.cancelText = cancelText;
            this.variant = variant;
            this.isOpen = true;

            requestAnimationFrame(() => {
                const cancelBtn = document.getElementById('confirm-modal-cancel');
                if (cancelBtn) cancelBtn.focus();
            });

            return new Promise((resolve) => {
                this._resolver = resolve;
            });
        },

        confirm() {
            this._close(true);
        },

        cancel() {
            this._close(false);
        },

        async confirmForm(event, options = {}) {
            const form = event.target;
            const accepted = await this.open(options);
            if (accepted && form && typeof form.submit === 'function') {
                form.submit();
            }
        },

        _close(result) {
            this.isOpen = false;
            const resolver = this._resolver;
            this._resolver = null;
            if (resolver) resolver(result);

            const prev = this._previousFocus;
            this._previousFocus = null;
            if (prev && typeof prev.focus === 'function') {
                requestAnimationFrame(() => prev.focus());
            }
        },
    };
}
