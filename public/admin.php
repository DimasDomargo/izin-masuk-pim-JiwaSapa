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
echo renderSsrPageData(ssrAdminDashboard());
?>
<main id="main-content" class="view-anim"
      @hashchange.window="syncTab()"
      x-data="{
        tab: 'sistem',
        qUser: '',
        health: (window.JIWA_PAGE_DATA && window.JIWA_PAGE_DATA.health) || [],
        metrics: (window.JIWA_PAGE_DATA && window.JIWA_PAGE_DATA.metrics) || { total_users: 0, total_psikolog: 0, total_paid: 0, total_refund100: 0, simulation_mode: false },
        transaksi: (window.JIWA_PAGE_DATA && window.JIWA_PAGE_DATA.transaksi) || [],
        users: (window.JIWA_PAGE_DATA && window.JIWA_PAGE_DATA.users) || [],
        psiForm: { nama: '', email: '', password: '' },

        resolveHash(raw) {
            const h = (raw || '').replace(/^#/, '').trim().toLowerCase();
            if (h === 'psikolog') return 'psikolog';
            if (h === 'akun' || h === 'anonimisasi' || h === 'tiket') return 'akun';
            if (h === 'transaksi') return 'transaksi';
            return 'sistem';
        },
        syncTab() {
            const next = this.resolveHash(location.hash);
            this.tab = next;
            if (location.hash === '#tiket' || location.hash === '#anonimisasi') {
                history.replaceState(null, '', location.pathname + '#akun');
            }
        },
        goTab(t) {
            this.tab = t;
            const targetHash = t === 'sistem' ? '' : ('#' + t);
            history.replaceState(null, '', location.pathname + targetHash);
            window.dispatchEvent(new HashChangeEvent('hashchange'));
        },
        get psikologList() {
            return this.users.filter(u => u.role === 'psikolog');
        },
        get pasienAndAdminList() {
            const q = this.qUser.trim().toLowerCase();
            return this.users.filter(u => {
                if (u.role === 'psikolog') return false;
                if (!q) return true;
                return (u.nama || '').toLowerCase().includes(q) || (u.email || '').toLowerCase().includes(q);
            });
        },
        payLabel(st) {
            return {
                paid: 'Lunas',
                pending: 'Menunggu Bayar',
                forfeited: 'Hangus (0% Refund)',
                refunded_100: 'Refund 100% Psikolog'
            }[st] || (st || '-');
        },
        async init() {
            this.syncTab();
            if (window.JIWA_PAGE_DATA) return;
            const [h, r1] = await Promise.all([
                JiwaApi.get('admin/status.php'),
                JiwaApi.get('admin/transaksi.php')
            ]);
            if (h.success) this.health = h.data.checks || [];
            if (r1.success) {
                this.metrics = r1.data.metrics;
                this.transaksi = r1.data.transaksi || [];
                this.users = r1.data.users || [];
            }
        },
        async loadAll() {
            const r1 = await JiwaApi.get('admin/transaksi.php');
            if (r1.success) {
                this.metrics = r1.data.metrics;
                this.transaksi = r1.data.transaksi || [];
                this.users = r1.data.users || [];
            }
        },
        async toggleSimMode() {
            const next = !this.metrics.simulation_mode;
            const res = await JiwaApi.post('admin/toggle_simulasi.php', { simulation_mode: next });
            if (res.success) {
                this.metrics.simulation_mode = res.data.simulation_mode;
                const h = await JiwaApi.get('admin/status.php');
                if (h.success) this.health = h.data.checks || [];
                showToast(res.message);
            } else Swal.fire('Gagal', res.message, 'error');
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
                text: `Identitas, jurnal harian terenkripsi, dan notifikasi milik ${u.nama} akan dihapus/disamarkan permanen. Histori nominal transaksi tetap utuh untuk audit.`,
                confirmText: 'Ya, anonimkan permanen',
                danger: true
            });
            if (!cf.isConfirmed) return;
            const res = await JiwaApi.post('admin/anonimisasi.php', { user_id: u.id });
            if (res.success) { showToast(res.message); await this.loadAll(); }
            else Swal.fire('Gagal', res.message, 'error');
        }
      }">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;margin-bottom:1.1rem">
        <div>
            <h2 style="margin-bottom:.2rem">Portal Administrator JiwaSapa</h2>
            <p class="note" style="margin:0">Pemantauan integrasi sistem, kelola akun psikolog, privasi/anonimisasi pasien, serta audit transaksi &amp; refund 100%.</p>
        </div>
        <button type="button" class="btn sm" :class="metrics.simulation_mode ? 'warm' : ''" @click="toggleSimMode()"
                x-text="metrics.simulation_mode ? 'Simulasi Lokal: ON (Klik ubah ke Sandbox Live)' : 'Midtrans Sandbox: ONLINE (Klik ubah ke Simulasi)'"></button>
    </div>

    <div class="grid" style="margin-bottom:1.3rem">
        <div class="card"><span class="small">Total Pengguna Terdaftar</span><h3 style="margin:.2rem 0 0" x-text="metrics.total_users + ' akun'"></h3></div>
        <div class="card"><span class="small">Psikolog Aktif</span><h3 style="margin:.2rem 0 0" x-text="metrics.total_psikolog + ' konselor'"></h3></div>
        <div class="card"><span class="small">Volume Transaksi Lunas</span><h3 style="margin:.2rem 0 0;color:var(--pri)" x-text="rp(metrics.total_paid)"></h3></div>
        <div class="card"><span class="small">Kasus Audit Refund 100%</span><h3 style="margin:.2rem 0 0;color:var(--warnink)" x-text="metrics.total_refund100 + ' kasus'"></h3></div>
    </div>

    <!-- BAGIAN 1: KESEHATAN SISTEM -->
    <div x-show="tab === 'sistem'">
        <h3 style="margin-bottom:.75rem">Kesehatan integrasi &amp; konfigurasi server</h3>
        <div class="grid">
            <template x-for="c in health" :key="c.nama">
                <div class="card">
                    <span class="tag" :class="!c.ok && 'warn'" x-text="c.ok ? 'Aktif / OK' : 'Perlu dicek'"></span>
                    <h3 style="margin-top:.35rem" x-text="c.nama"></h3>
                    <p class="note" style="margin:0" x-text="c.info"></p>
                </div>
            </template>
        </div>
    </div>

    <!-- BAGIAN 2: KELOLA PSIKOLOG -->
    <div x-show="tab === 'psikolog'" x-cloak class="grid-2" style="align-items:start">
        <div class="card">
            <h3>Buat Akun Psikolog Baru</h3>
            <p class="note">Akun konselor dibuat langsung oleh Administrator. Gunakan alamat email aktif atau Gmail alias (mis. <code>jiwasapa45+nama@gmail.com</code>) agar pengingat SMTP masuk ke kotak surat resmi.</p>
            <form @submit.prevent="createPsikolog()">
                <label class="lbl">Nama lengkap &amp; gelar</label>
                <input type="text" x-model="psiForm.nama" required maxlength="120" placeholder="Mis. Dr. Rina Kusuma, M.Psi.">
                <label class="lbl">Email psikolog</label>
                <input type="email" x-model="psiForm.email" required maxlength="150" placeholder="nama+psikolog@gmail.com">
                <label class="lbl">Kata sandi awal (8–72 karakter)</label>
                <input type="password" x-model="psiForm.password" required minlength="8" maxlength="72" placeholder="Minimal 8 karakter">
                <button type="submit" class="btn">Buat Akun Psikolog</button>
            </form>
        </div>

        <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;margin-bottom:.6rem">
                <h3 style="margin:0">Daftar Akun Psikolog</h3>
                <span class="tag" x-text="psikologList.length + ' psikolog'"></span>
            </div>
            <p class="note" style="margin-bottom:.75rem">Psikolog melengkapi tarif &amp; jadwal praktik mandiri setelah masuk ke akunnya.</p>
            <div style="max-height:440px;overflow-y:auto">
                <template x-if="psikologList.length === 0">
                    <p class="small">Belum ada akun psikolog terdaftar.</p>
                </template>
                <template x-for="u in psikologList" :key="u.id">
                    <div style="padding:.7rem 0;border-bottom:1px solid var(--line);display:flex;justify-content:space-between;align-items:center;gap:.6rem;flex-wrap:wrap">
                        <div>
                            <strong class="small" style="color:var(--ink)" x-text="'#' + u.id + ' · ' + u.nama"></strong>
                            <span class="tag" :class="u.is_profile_complete == 1 ? '' : 'amber'"
                                  x-text="u.is_profile_complete == 1 ? 'Tayang di Katalog' : 'Profil Belum Lengkap'"></span>
                            <span x-show="u.is_active == 0" class="tag warn">Nonaktif</span><br>
                            <span class="small" x-text="u.email + (u.spesialisasi ? ' · ' + u.spesialisasi : '')"></span>
                        </div>
                        <div style="display:flex;gap:.35rem">
                            <button type="button" x-show="u.is_active == 1" @click="resetPass(u)" class="btn ghost sm">Reset Sandi</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- BAGIAN 3: PASIEN & ANONIMISASI PRIVASI -->
    <div x-show="tab === 'akun'" x-cloak>
        <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem;margin-bottom:.8rem">
                <div style="max-width:640px">
                    <h3 style="margin-bottom:.25rem">Manajemen Akun Pasien &amp; Anonimisasi Privasi</h3>
                    <p class="note" style="margin:0">Gunakan fitur <strong>Reset Sandi</strong> untuk pemulihan manual, atau <strong>Anonimkan</strong> atas permintaan penghapusan data pasien (menghapus permanen jurnal terenkripsi &amp; notifikasi serta menyamarkan nama/email tanpa merusak rekap keuangan).</p>
                </div>
                <div style="min-width:250px;flex:1;max-width:340px">
                    <input type="search" x-model="qUser" placeholder="Cari nama atau email pasien..." style="margin:0">
                </div>
            </div>

            <div style="max-height:460px;overflow-y:auto">
                <template x-if="pasienAndAdminList.length === 0">
                    <p class="small" style="padding:.8rem 0;margin:0">Tidak ada akun yang cocok dengan pencarian.</p>
                </template>
                <template x-for="u in pasienAndAdminList" :key="u.id">
                    <div style="padding:.75rem 0;border-bottom:1px solid var(--line);display:flex;justify-content:space-between;align-items:center;gap:.6rem;flex-wrap:wrap">
                        <div>
                            <strong class="small" style="color:var(--ink)" x-text="'#' + u.id + ' · ' + u.nama"></strong>
                            <span class="tag" :class="u.role === 'admin' ? 'warm' : 'mut'" x-text="u.role"></span>
                            <span x-show="u.is_active == 0" class="tag warn">Telah Dianonimkan / Nonaktif</span><br>
                            <span class="small" x-text="u.email"></span>
                        </div>
                        <div style="display:flex;gap:.4rem;flex-wrap:wrap">
                            <button type="button" x-show="u.is_active == 1" @click="resetPass(u)" class="btn ghost sm">Reset Sandi</button>
                            <button type="button" x-show="u.role === 'pasien' && u.is_active == 1" @click="anonimkan(u)" class="btn warn sm">Anonimkan Pasien</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- BAGIAN 4: LAPORAN TRANSAKSI & AUDIT REFUND 100% -->
    <div x-show="tab === 'transaksi'" x-cloak class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;margin-bottom:.75rem">
            <div>
                <h3 style="margin-bottom:.2rem">Laporan Transaksi &amp; Audit Refund 100%</h3>
                <p class="note" style="margin:0">Seluruh pembayaran Midtrans Sandbox, pembatalan pasien (0% refund / forfeited), dan pembatalan psikolog (100% refund).</p>
            </div>
            <span class="tag" x-text="transaksi.length + ' transaksi ditampilkan'"></span>
        </div>
        <div class="matrix-wrap">
            <table class="matrix">
                <thead>
                    <tr>
                        <th>Kode Booking / Order</th>
                        <th>Pasien &rarr; Psikolog</th>
                        <th>Jadwal &amp; Layanan</th>
                        <th>Total</th>
                        <th>Status Pembayaran</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-if="transaksi.length === 0">
                        <tr><td colspan="5" class="small" style="padding:1.4rem;text-align:center">Belum ada data transaksi tercatat.</td></tr>
                    </template>
                    <template x-for="t in transaksi" :key="t.id">
                        <tr>
                            <td class="small">
                                <strong x-text="t.kode_booking"></strong><br>
                                <span x-text="t.midtrans_order_id || '-'"></span>
                            </td>
                            <td class="small" x-text="t.pasien_nama + ' → ' + t.psikolog_nama"></td>
                            <td class="small" x-text="t.tanggal_sesi + ' · ' + (t.jam_mulai || '').slice(0,5) + ' WIB (' + t.durasi_jam + 'j · ' + (MODES_META[t.mode_layanan]?.label || t.mode_layanan) + ')'"></td>
                            <td class="small"><strong x-text="rp(t.total_harga)"></strong></td>
                            <td>
                                <span class="tag"
                                      :class="t.payment_status === 'refunded_100' ? 'warn' : (t.payment_status === 'forfeited' || t.payment_status === 'pending' ? 'amber' : '')"
                                      x-text="payLabel(t.payment_status)"></span>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</main>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
