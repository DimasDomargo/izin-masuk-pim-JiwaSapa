<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/timezone.php';
if (empty($_SESSION['user']['id'])) {
    header('Location: index.php');
    exit;
}
$pageTitle = 'JiwaSapa — Pengaturan Profil';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="view-anim"
      x-data="{
        p: null,
        passForm: { password_lama: '', password_baru: '' },
        mt: { server: '', client: '' },
        async init() {
            const res = await JiwaApi.get('auth/profile.php');
            if (res.success) this.p = res.data.profil;
        },
        async saveNama() {
            const res = await JiwaApi.post('auth/profile.php', { nama: this.p.nama });
            if (res.success) { $store.auth.user.nama = this.p.nama; showToast(res.message); }
            else Swal.fire('Gagal', res.message, 'error');
        },
        async savePassword() {
            const res = await JiwaApi.post('auth/ganti_password.php', this.passForm);
            if (res.success) { this.passForm = { password_lama: '', password_baru: '' }; showToast(res.message); }
            else Swal.fire('Gagal', res.message, 'error');
        },
        async savePsiProfil() {
            const res = await JiwaApi.post('psikolog/profil.php', {
                spesialisasi: this.p.spesialisasi,
                bio: this.p.bio,
                tarif_chat: Number(this.p.tarif_chat || 0),
                tarif_audio: Number(this.p.tarif_audio || 0),
                tarif_video: Number(this.p.tarif_video || 0),
                tarif_tatap_muka: Number(this.p.tarif_tatap_muka || 0),
                izinkan_3_jam: this.p.izinkan_3_jam ? 1 : 0,
                alamat_praktik: this.p.alamat_praktik || '',
                ...(this.mt.server ? { midtrans_server_key: this.mt.server } : {}),
                ...(this.mt.client ? { midtrans_client_key: this.mt.client } : {})
            });
            if (res.success) {
                this.p.is_profile_complete = res.data.profil.is_profile_complete;
                this.mt = { server: '', client: '' };
                showToast(res.message);
            } else Swal.fire('Gagal', res.message, 'error');
        }
      }">
    <h2>Pengaturan profil &amp; keamanan</h2>

    <template x-if="p">
        <div class="grid-2" style="align-items:start">
            <div class="card">
                <h3>Identitas akun</h3>
                <p class="small">Email: <strong x-text="p.email"></strong> &bull; Peran: <strong x-text="p.role.toUpperCase()"></strong></p>
                <label class="lbl">Nama tampilan</label>
                <input type="text" x-model="p.nama">
                <button type="button" class="btn sm" @click="saveNama()">Simpan nama</button>

                <hr style="border:0;border-top:1px solid var(--line);margin:1.3rem 0">
                <h3>Ganti kata sandi</h3>
                <label class="lbl">Kata sandi lama</label>
                <input type="password" x-model="passForm.password_lama">
                <label class="lbl">Kata sandi baru (minimal 8 karakter)</label>
                <input type="password" x-model="passForm.password_baru">
                <button type="button" class="btn ghost sm" @click="savePassword()">Perbarui kata sandi</button>
            </div>

            <div class="card" x-show="p.role === 'psikolog'">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.6rem">
                    <h3 style="margin:0">Profil publik &amp; tarif praktik</h3>
                    <span class="tag" :class="p.is_profile_complete == 1 ? '' : 'amber'"
                          x-text="p.is_profile_complete == 1 ? 'Tayang di Katalog' : 'Belum Lengkap'"></span>
                </div>
                <label class="lbl">Spesialisasi</label>
                <input type="text" x-model="p.spesialisasi" placeholder="Mis. Kecemasan, Stres Kerja, Relasi">
                <label class="lbl">Bio singkat</label>
                <textarea x-model="p.bio" rows="3"></textarea>
                <div class="grid-2">
                    <div><label class="lbl">Tarif Chat / jam (0 = nonaktif)</label><input type="number" min="0" x-model="p.tarif_chat"></div>
                    <div><label class="lbl">Tarif Audio / jam</label><input type="number" min="0" x-model="p.tarif_audio"></div>
                    <div><label class="lbl">Tarif Video / jam</label><input type="number" min="0" x-model="p.tarif_video"></div>
                    <div><label class="lbl">Tarif Tatap Muka / jam</label><input type="number" min="0" x-model="p.tarif_tatap_muka"></div>
                </div>
                <label class="lbl">Alamat praktik (wajib jika Tatap Muka > 0)</label>
                <input type="text" x-model="p.alamat_praktik" placeholder="Alamat ruang praktik simulasi">
                <label class="note" style="display:flex;gap:.5rem;align-items:center;margin-bottom:1rem">
                    <input type="checkbox" x-model="p.izinkan_3_jam" :checked="p.izinkan_3_jam == 1">
                    <span>Izinkan pemesanan durasi 3 jam berurutan</span>
                </label>
                <details style="margin-bottom:1rem">
                    <summary class="small" style="cursor:pointer;font-weight:600">Kredensial Midtrans Sandbox (opsional)</summary>
                    <div style="margin-top:.6rem">
                        <label class="lbl">Server Key</label>
                        <input type="password" x-model="mt.server" autocomplete="off"
                               :placeholder="p.midtrans_server_key ? p.midtrans_server_key + ' (tersimpan)' : 'SB-Mid-server-...'">
                        <label class="lbl">Client Key</label>
                        <input type="text" x-model="mt.client" autocomplete="off"
                               :placeholder="p.midtrans_client_key || 'SB-Mid-client-...'">
                        <p class="note" style="margin:.2rem 0 0">Kosongkan jika tidak ingin mengubah. Server key tidak pernah ditampilkan utuh.</p>
                    </div>
                </details>
                <button type="button" class="btn" @click="savePsiProfil()">Simpan profil psikolog</button>
            </div>
        </div>
    </template>
</main>
<?php require_once __DIR__ . '/partials/footer.php'; ?>