<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/timezone.php';
if (($_SESSION['user']['role'] ?? '') !== 'admin') {
    header('Location: index.php');
    exit;
}
$pageTitle = 'Portal Admin — JiwaSapa';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="view-anim" @hashchange.window="tab = location.hash.slice(1) || 'sistem'"
      x-data="{
        tab: location.hash.slice(1) || 'sistem',
        health: [],
        metrics: { total_users: 0, total_psikolog: 0, total_paid: 0, total_refund100: 0, simulation_mode: true },
        transaksi: [],
        users: [],
        tickets: [],
        psiForm: { nama: '', email: '', password: '' },
        replyDraft: {},

        async init() { const h = await JiwaApi.get('admin/status.php'); if (h.success) this.health = h.data.checks; await this.loadAll(); },
        async loadAll() {
            const [r1, r2] = await Promise.all([JiwaApi.get('admin/transaksi.php'), JiwaApi.get('tiket/index.php')]);
            if (r1.success) {
                this.metrics = r1.data.metrics;
                this.transaksi = r1.data.transaksi || [];
                this.users = r1.data.users || [];
            }
            if (r2.success) this.tickets = r2.data.items || [];
        },
        async toggleSimMode() {
            const next = !this.metrics.simulation_mode;
            const res = await JiwaApi.post('admin/toggle_simulasi.php', { simulation_mode: next });
            if (res.success) { this.metrics.simulation_mode = res.data.simulation_mode; showToast(res.message); }
            else Swal.fire('Gagal', res.message, 'error');
        },
        async createPsikolog() {
            const res = await JiwaApi.post('admin/create_psikolog.php', this.psiForm);
            if (res.success) {
                this.psiForm = { nama: '', email: '', password: '' };
                showToast(res.message);
                await this.loadAll();
            } else Swal.fire('Gagal', res.message, 'error');
        },
        async resetPass(u) {
            const { value: pw } = await Swal.fire({
                title: 'Reset Password Manual',
                text: `Masukkan kata sandi baru (min. 8 karakter) untuk ${u.nama} (${u.email}):`,
                input: 'text',
                inputPlaceholder: 'Minimal 8 karakter',
                showCancelButton: true
            });
            if (!pw) return;
            const res = await JiwaApi.post('admin/reset_password.php', { user_id: u.id, password_baru: pw });
            if (res.success) showToast(res.message);
            else Swal.fire('Gagal', res.message, 'error');
        },
        async anonimkan(u) {
            const cf = await jiwaConfirm({
                title: 'Anonimkan Akun Pasien?',
                text: `Identitas, jurnal, notifikasi, dan tiket milik ${u.nama} akan dihapus/dianonimkan permanen.`,
                confirmText: 'Ya, anonimkan',
                danger: true
            });
            if (!cf.isConfirmed) return;
            const res = await JiwaApi.post('admin/anonimisasi.php', { user_id: u.id });
            if (res.success) { showToast(res.message); await this.loadAll(); }
            else Swal.fire('Gagal', res.message, 'error');
        },
        async closeTicket(tk) {
            const cf = await jiwaConfirm({
                title: 'Tutup tiket ini?',
                text: 'Tiket ditandai selesai. Pengguna tetap dapat melihat riwayat tiketnya.',
                confirmText: 'Ya, tutup'
            });
            if (!cf.isConfirmed) return;
            const res = await JiwaApi.post('tiket/index.php', { tiket_id: tk.id, aksi: 'tutup' });
            if (res.success) { showToast(res.message); await this.loadAll(); }
            else Swal.fire('Gagal', res.message, 'error');
        },
        async replyTicket(tk) {
            const txt = (this.replyDraft[tk.id] || '').trim();
            if (!txt) { showToast('Tulis isi balasan dulu.'); return; }
            const res = await JiwaApi.post('tiket/index.php', { tiket_id: tk.id, balasan_admin: txt });
            if (res.success) { this.replyDraft[tk.id] = ''; showToast(res.message); await this.loadAll(); }
            else Swal.fire('Gagal', res.message, 'error');
        }
      }">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;margin-bottom:1.2rem">
        <div>
            <h2 style="margin-bottom:.2rem">Portal Administrator JiwaSapa</h2>
            <p class="note" style="margin:0">Manajemen akun psikolog, audit refund 100%, tiket bantuan, anonimisasi, dan sakelar <code>.env</code>.</p>
        </div>
        <button type="button" class="btn sm" :class="metrics.simulation_mode ? 'warm' : ''" @click="toggleSimMode()"
                x-text="metrics.simulation_mode ? 'Simulasi Lokal: ON (Klik ubah ke Online)' : 'Midtrans Sandbox: ONLINE (Klik ubah ke Lokal)'"></button>
    </div>

    <div class="grid" style="margin-bottom:1.4rem">
        <div class="card"><span class="small">Total Pengguna</span><h3 style="margin:.2rem 0 0" x-text="metrics.total_users"></h3></div>
        <div class="card"><span class="small">Psikolog Aktif</span><h3 style="margin:.2rem 0 0" x-text="metrics.total_psikolog"></h3></div>
        <div class="card"><span class="small">Volume Transaksi Lunas</span><h3 style="margin:.2rem 0 0;color:var(--pri)" x-text="rp(metrics.total_paid)"></h3></div>
        <div class="card"><span class="small">Audit Refund 100%</span><h3 style="margin:.2rem 0 0;color:var(--warnink)" x-text="metrics.total_refund100 + ' kasus'"></h3></div>
    </div>


    <div x-show="tab === 'sistem'">
        <h2>Kesehatan sistem &amp; pengaturan</h2>
        <div class="grid">
            <template x-for="c in health" :key="c.nama">
                <div class="card"><span class="tag" :class="!c.ok && 'warn'" x-text="c.ok ? 'OK' : 'Perlu dicek'"></span><h3 x-text="c.nama"></h3><p class="note" style="margin:0" x-text="c.info"></p></div>
            </template>
        </div>
    </div>

    <!-- TAB 1 -->
    <div x-show="tab === 'psikolog'" class="grid-2" style="align-items:start">
        <div class="card">
            <h3>Buat Akun Psikolog Baru</h3>
            <p class="note">Akun psikolog dibuat langsung oleh Admin (tanpa token undangan).</p>
            <form @submit.prevent="createPsikolog()">
                <label class="lbl">Nama lengkap</label>
                <input type="text" x-model="psiForm.nama" required placeholder="Nama psikolog">
                <label class="lbl">Alamat Gmail (@gmail.com)</label>
                <input type="email" x-model="psiForm.email" required placeholder="psikolog@gmail.com">
                <label class="lbl">Kata sandi awal (min. 8 karakter)</label>
                <input type="password" x-model="psiForm.password" required minlength="8">
                <button type="submit" class="btn">Buat Akun Psikolog</button>
            </form>
        </div>

        <div class="card">
            <h3>Daftar Akun &amp; Reset / Anonimisasi</h3>
            <div style="max-height:420px;overflow-y:auto">
                <template x-for="u in users" :key="u.id">
                    <div style="padding:.65rem 0;border-bottom:1px solid var(--line);display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap">
                        <div>
                            <strong class="small" x-text="u.nama"></strong>
                            <span class="tag mut" x-text="u.role"></span>
                            <span x-show="u.is_active == 0" class="tag warn">Nonaktif</span><br>
                            <span class="small" x-text="u.email"></span>
                        </div>
                        <div style="display:flex;gap:.35rem">
                            <button type="button" x-show="u.is_active == 1" @click="resetPass(u)" class="btn ghost sm">Reset PW</button>
                            <button type="button" x-show="u.role === 'pasien' && u.is_active == 1" @click="anonimkan(u)" class="btn warn sm">Anonimkan</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- TAB 2 -->
    <div x-show="tab === 'transaksi'" x-cloak class="card">
        <h3>Laporan Transaksi &amp; Audit Refund 100%</h3>
        <div class="matrix-wrap">
            <table class="matrix">
                <thead><tr><th>Kode</th><th>Pasien / Psikolog</th><th>Jadwal</th><th>Total</th><th>Status Bayar</th></tr></thead>
                <tbody>
                    <template x-for="t in transaksi" :key="t.id">
                        <tr>
                            <td class="small"><strong x-text="t.kode_booking"></strong><br><span x-text="t.midtrans_order_id"></span></td>
                            <td class="small" x-text="t.pasien_nama + ' → ' + t.psikolog_nama"></td>
                            <td class="small" x-text="t.tanggal_sesi + ' ' + t.jam_mulai.slice(0,5) + ' (' + t.durasi_jam + 'j)'"></td>
                            <td class="small"><strong x-text="rp(t.total_harga)"></strong></td>
                            <td>
                                <span class="tag" :class="t.payment_status === 'refunded_100' ? 'warn' : (t.payment_status === 'forfeited' ? 'amber' : '')"
                                      x-text="t.payment_status"></span>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB 3 -->
    <div x-show="tab === 'tiket'" x-cloak class="grid">
        <template x-for="tk in tickets" :key="tk.id">
            <div class="card">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.4rem">
                    <strong x-text="tk.subjek"></strong>
                    <span class="tag" :class="tk.status === 'answered' ? '' : 'amber'" x-text="tk.status"></span>
                </div>
                <p class="small" x-text="'Dari: ' + tk.user_nama + ' (' + tk.user_email + ')'"></p>
                <p class="note" x-text="tk.pesan"></p>
                <p x-show="tk.balasan_admin" class="small" style="color:var(--pri2);font-weight:600" x-text="'Balasan: ' + tk.balasan_admin"></p>
                <div style="display:flex;gap:.45rem;margin-top:.6rem">
                    <input type="text" x-model="replyDraft[tk.id]" placeholder="Tulis balasan admin..." style="margin:0">
                    <button type="button" class="btn sm" @click="replyTicket(tk)">Balas</button>
                </div>
                <button type="button" x-show="tk.status !== 'closed'" class="btn ghost sm" style="margin-top:.5rem" @click="closeTicket(tk)">Tutup tiket</button>
            </div>
        </template>
    </div>
</main>
<?php require_once __DIR__ . '/partials/footer.php'; ?>