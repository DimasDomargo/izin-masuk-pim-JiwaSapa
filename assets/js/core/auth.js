document.addEventListener('alpine:init', () => {
    const initUser = (window.JIWASAPA_CONFIG && window.JIWASAPA_CONFIG.initialUser) || null;

    Alpine.store('auth', {
        user: initUser,
        checked: true,
        modalOpen: false,
        tab: 'login',
        pendingCallback: null,

        async checkSession() {
            try {
                const res = await JiwaApi.get('auth/session.php');
                this.user = (res.success && res.data && res.data.authenticated) ? res.data.user : null;
            } catch (_) {
                this.user = null;
            } finally {
                this.checked = true;
            }
        },
        openModal(tab = 'login', callback = null) {
            this.tab = tab;
            this.pendingCallback = typeof callback === 'function' ? callback : null;
            this.modalOpen = true;
        },
        closeModal() {
            this.modalOpen = false;
            this.pendingCallback = null;
        },
        requireAuth(callback, allowedRoles = null) {
            if (this.user) {
                if (Array.isArray(allowedRoles) && !allowedRoles.includes(this.user.role)) {
                    window.showToast('Fitur ini khusus untuk peran ' + allowedRoles.join(' / ') + '.');
                    return;
                }
                if (typeof callback === 'function') callback();
                return;
            }
            this.openModal('login', callback);
        },
        runPendingCallback() {
            const cb = this.pendingCallback;
            this.pendingCallback = null;
            if (typeof cb === 'function') cb();
        },
        async logout() {
            const roleLabel = this.user?.role === 'admin'
                ? 'Portal Admin'
                : (this.user?.role === 'psikolog' ? 'Portal Psikolog' : 'akun JiwaSapa');
            const cf = await (window.jiwaConfirm
                ? window.jiwaConfirm({
                    title: 'Keluar dari akun?',
                    text: `Sesi Anda di ${roleLabel} akan diakhiri dan Anda perlu masuk kembali untuk mengakses data.`,
                    confirmText: 'Ya, keluar',
                    danger: true
                })
                : Promise.resolve({ isConfirmed: window.confirm('Keluar dari akun JiwaSapa?') }));
            if (!cf.isConfirmed) return;
            await JiwaApi.post('auth/logout.php');
            this.user = null;
            window.location.href = `${window.APP_URL}/public/index.php`;
        }
    });
});
