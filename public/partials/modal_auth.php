<div class="ov on" x-show="$store.auth.modalOpen" x-cloak
     x-transition:enter="tr-enter"
     x-transition:enter-start="tr-modal-hidden"
     x-transition:enter-end="tr-shown"
     x-transition:leave="tr-leave"
     x-transition:leave-start="tr-shown"
     x-transition:leave-end="tr-modal-hidden"
     @keydown.escape.window="if ($store.auth.modalOpen) $store.auth.closeModal()"
     @click.self="$store.auth.closeModal()"
     x-data="{
        loading: false, errMsg: '',
        loginForm: { email: '', password: '' },
        regForm: { nama: '', email: '', password: '', setuju_kebijakan: false },
        forgotEmail: '',
        handleSuccess(user, message) {
            this.errMsg = '';
            $store.auth.user = user;
            $store.auth.modalOpen = false;
            window.dispatchEvent(new CustomEvent('jiwasapa:auth-changed', { detail: user }));
            showToast(message || ('Halo, ' + user.nama + '!'));
            if ($store.auth.pendingCallback) { $store.auth.runPendingCallback(); return; }
            if (user.role === 'admin' && !window.location.pathname.endsWith('admin.php')) window.location.href = `${window.APP_URL}/public/admin.php`;
            else if (user.role === 'psikolog' && window.location.pathname.endsWith('index.php')) window.location.href = `${window.APP_URL}/public/jadwal.php`;
        },
        async submitLogin() {
            this.errMsg = ''; this.loading = true;
            try {
                const res = await JiwaApi.post('auth/login.php', this.loginForm);
                if (res.success && res.data?.user) this.handleSuccess(res.data.user, res.message);
                else this.errMsg = res.message || 'Email atau kata sandi salah.';
            } finally { this.loading = false; }
        },
        async submitRegister() {
            this.errMsg = '';
            const em = (this.regForm.email || '').trim().toLowerCase();
            if (!em.endsWith('@gmail.com')) { this.errMsg = 'Pendaftaran pasien wajib memakai @gmail.com.'; return; }
            if ((this.regForm.password || '').length < 8) { this.errMsg = 'Kata sandi minimal 8 karakter.'; return; }
            if (!this.regForm.setuju_kebijakan) { this.errMsg = 'Centang persetujuan Kebijakan Privasi.'; return; }
            this.loading = true;
            try {
                const res = await JiwaApi.post('auth/register.php', { ...this.regForm, email: em });
                if (res.success && res.data?.user) this.handleSuccess(res.data.user, res.message);
                else this.errMsg = res.message || 'Pendaftaran gagal.';
            } finally { this.loading = false; }
        },
        async submitForgot() {
            this.errMsg = ''; this.loading = true;
            try {
                const res = await JiwaApi.post('auth/lupa_password.php', { email: this.forgotEmail.trim().toLowerCase() });
                if (res.success) { $store.auth.closeModal(); showToast(res.message); }
                else this.errMsg = res.message;
            } finally { this.loading = false; }
        }
     }">
    <div class="modal" role="dialog" aria-modal="true">
        <button type="button" class="x" aria-label="Tutup" @click="$store.auth.closeModal()">&times;</button>
        <h3 x-text="$store.auth.tab === 'register' ? 'Buat akun baru' : ($store.auth.tab === 'forgot' ? 'Atur ulang password' : 'Masuk dulu ya')"></h3>
        <p class="note" x-text="$store.auth.tab === 'forgot' ? 'Tautan konfirmasi pemulihan kata sandi (berlaku 30 menit) akan dikirim ke Gmail terdaftar.' : 'Terbuka lintas usia. Cukup pakai alamat Gmail aktif tanpa dokumen klinis.'"></p>

        <div class="chips" x-show="$store.auth.tab !== 'forgot'">
            <button type="button" class="chip" :class="$store.auth.tab === 'login' ? 'on' : ''" @click="$store.auth.tab = 'login'; errMsg = ''">Masuk</button>
            <button type="button" class="chip" :class="$store.auth.tab === 'register' ? 'on' : ''" @click="$store.auth.tab = 'register'; errMsg = ''">Daftar pasien</button>
        </div>

        <form x-show="$store.auth.tab === 'login'" @submit.prevent="submitLogin()">
            <label class="lbl">Email akun</label>
            <input type="email" x-model="loginForm.email" required placeholder="nama@gmail.com">
            <label class="lbl">Kata sandi</label>
            <input type="password" x-model="loginForm.password" required placeholder="Kata sandi">
            <div style="display:flex;justify-content:flex-end;margin:-.3rem 0 .85rem">
                <button type="button" class="small" style="color:var(--pri2);font-weight:600" @click="$store.auth.tab = 'forgot'; errMsg = ''">Lupa password?</button>
            </div>
            <p x-show="errMsg" x-text="errMsg" class="small" style="color:var(--warnink);font-weight:600;margin-bottom:.7rem"></p>
            <button type="submit" class="btn" style="width:100%" :disabled="loading" x-text="loading ? 'Memproses...' : 'Masuk sekarang'"></button>
        </form>

        <form x-show="$store.auth.tab === 'register'" x-cloak @submit.prevent="submitRegister()">
            <label class="lbl">Nama lengkap</label>
            <input type="text" x-model="regForm.nama" required maxlength="120" placeholder="Nama lengkap">
            <label class="lbl">Alamat Gmail aktif (@gmail.com)</label>
            <input type="email" x-model="regForm.email" required maxlength="150" placeholder="nama@gmail.com">
            <label class="lbl">Kata sandi (minimal 8 karakter)</label>
            <input type="password" x-model="regForm.password" required minlength="8" maxlength="72" placeholder="Minimal 8 karakter">
            <label class="note" style="display:flex;gap:.5rem;align-items:flex-start;margin-bottom:.9rem;cursor:pointer">
                <input type="checkbox" x-model="regForm.setuju_kebijakan" required style="margin-top:.25rem">
                <span>Saya menyetujui <strong>Kebijakan Privasi &amp; Ketentuan Layanan</strong> non-fasyankes JiwaSapa.</span>
            </label>
            <p x-show="errMsg" x-text="errMsg" class="small" style="color:var(--warnink);font-weight:600;margin-bottom:.7rem"></p>
            <button type="submit" class="btn" style="width:100%" :disabled="loading" x-text="loading ? 'Mendaftarkan...' : 'Daftar & lanjutkan'"></button>
        </form>

        <div x-show="$store.auth.tab !== 'forgot'" style="margin-top:1rem">
            <div class="small" style="display:flex;align-items:center;gap:.6rem;margin-bottom:.7rem">
                <span style="flex:1;height:1px;background:var(--line)"></span>atau<span style="flex:1;height:1px;background:var(--line)"></span>
            </div>
            <a :href="window.APP_URL + '/api/auth/google.php'" class="btn ghost" style="width:100%;display:flex;justify-content:center;align-items:center;gap:.55rem;text-decoration:none">
                <span style="display:inline-flex;width:20px;height:20px;border-radius:99px;background:#fff;color:#4285F4;font-weight:800;align-items:center;justify-content:center;font-size:.8rem">G</span>
                <span x-text="$store.auth.tab === 'register' ? 'Daftar dengan Google' : 'Continue with Google'"></span>
            </a>
            <p class="small" x-show="$store.auth.tab === 'register'" style="margin:.5rem 0 0;text-align:center">Dengan mendaftar, Anda menyetujui Kebijakan Privasi JiwaSapa.</p>
        </div>

        <form x-show="$store.auth.tab === 'forgot'" x-cloak @submit.prevent="submitForgot()">
            <label class="lbl">Email terdaftar</label>
            <input type="email" x-model="forgotEmail" required placeholder="nama@gmail.com">
            <p x-show="errMsg" x-text="errMsg" class="small" style="color:var(--warnink);font-weight:600;margin-bottom:.7rem"></p>
            <div style="display:flex;gap:.5rem;justify-content:space-between">
                <button type="button" class="btn ghost" @click="$store.auth.tab = 'login'; errMsg = ''">Kembali</button>
                <button type="submit" class="btn" :disabled="loading" x-text="loading ? 'Mengirim...' : 'Kirim tautan reset'"></button>
            </div>
        </form>
    </div>
</div>