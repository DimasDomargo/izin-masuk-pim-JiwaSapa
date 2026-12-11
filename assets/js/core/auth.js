document.addEventListener('alpine:init', () => {
    Alpine.store('auth', {
        user: null,
        checked: false,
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
            await JiwaApi.post('auth/logout.php');
            this.user = null;
            window.location.href = `${window.APP_URL}/public/index.php`;
        }
    });
});