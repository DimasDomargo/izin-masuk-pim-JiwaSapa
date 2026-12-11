<?php
declare(strict_types=1);
$pageTitle = 'JiwaSapa — Bantuan, Kebijakan & Tiket';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="view-anim"
      x-data="{
        jenis: 'Pertanyaan Umum', subjek: '', pesan: '', tickets: [],
        async loadTickets() {
            if (!$store.auth.user) return;
            const res = await JiwaApi.get('tiket/index.php');
            if (res.success) this.tickets = res.data.items || [];
        },
        async sendTicket() {
            $store.auth.requireAuth(async () => {
                if (!this.subjek.trim() || !this.pesan.trim()) { showToast('Lengkapi subjek dan pesan tiket.'); return; }
                const prefix = this.jenis === 'Anonimisasi' ? '[Anonimisasi] ' : '';
                const res = await JiwaApi.post('tiket/index.php', { subjek: prefix + this.subjek.trim(), pesan: this.pesan.trim() });
                if (res.success) {
                    this.subjek = ''; this.pesan = '';
                    showToast(res.message);
                    await this.loadTickets();
                } else Swal.fire('Gagal', res.message, 'error');
            });
        }
      }"
      x-init="$watch('$store.auth.user', u => { if (u) loadTickets(); })">
    <h2>Bantuan &amp; ketentuan layanan</h2>

    <div class="alert">
        <strong>Bantuan darurat nasional:</strong> Jika kamu atau orang terdekat dalam bahaya atau krisis mendesak, segera hubungi Kemenkes <strong>119 ext. 8</strong>, darurat nasional <strong>112</strong>, atau SAPA <strong>129</strong>.
    </div>

    <div class="grid-2" style="margin-top:1.4rem;align-items:start">
        <div>
            <h3>Pertanyaan umum &amp; kebijakan</h3>
            <details open><summary>Bagaimana jika pasien membatalkan sesi?</summary><p class="note" style="margin-top:.5rem">Pembatalan oleh pasien bersifat hangus (<strong>0% refund</strong>). Gunakan <strong>Reschedule</strong> gratis maksimal 30 menit sebelum jadwal sesi.</p></details>
            <details><summary>Bagaimana jika psikolog yang membatalkan?</summary><p class="note" style="margin-top:.5rem">Dana dikembalikan <strong>100% refund</strong> dan tercatat otomatis di laporan audit Admin.</p></details>
            <details><summary>Apakah percakapan atau evaluasi disimpan di database?</summary><p class="note" style="margin-top:.5rem">Tidak. Ruang ZegoCloud bersifat sementara, dan evaluasi dikirim langsung ke Gmail pasien. JiwaSapa adalah platform non-fasyankes.</p></details>
            <details><summary>Bagaimana cara menghapus akun saya?</summary><p class="note" style="margin-top:.5rem">Kirim tiket bantuan kategori <em>Permintaan Hapus Akun (Anonimisasi)</em>. Admin akan menganonimkan data pribadi setelah tidak ada sesi aktif.</p></details>
        </div>

        <div class="card">
            <h3>Kirim tiket bantuan</h3>
            <p class="note">Balasan Admin akan masuk langsung ke ikon lonceng notifikasi.</p>
            <label class="lbl">Kategori</label>
            <select x-model="jenis">
                <option value="Pertanyaan Umum">Pertanyaan umum &amp; kendala teknis</option>
                <option value="Anonimisasi">Permintaan hapus akun (Anonimisasi)</option>
            </select>
            <label class="lbl">Subjek</label>
            <input type="text" x-model="subjek" placeholder="Ringkasan kendalamu">
            <label class="lbl">Pesan detail</label>
            <textarea x-model="pesan" rows="4" placeholder="Jelaskan kendalamu..."></textarea>
            <button type="button" class="btn" @click="sendTicket()">Kirim tiket</button>

            <div x-show="tickets.length > 0" x-cloak style="margin-top:1.2rem;padding-top:1rem;border-top:1px solid var(--line)">
                <h4 style="margin-bottom:.6rem">Riwayat tiketmu</h4>
                <template x-for="t in tickets" :key="t.id">
                    <div style="padding:.7rem;border-radius:12px;background:var(--bg);margin-bottom:.5rem">
                        <div style="display:flex;justify-content:space-between;gap:.5rem">
                            <strong class="small" x-text="t.subjek"></strong>
                            <span class="tag" :class="t.status === 'answered' ? '' : 'amber'" x-text="t.status === 'answered' ? 'Dibalas' : 'Menunggu'"></span>
                        </div>
                        <p class="small" style="margin:.25rem 0 0" x-text="t.pesan"></p>
                        <p x-show="t.balasan_admin" class="small" style="margin:.35rem 0 0;color:var(--pri2);font-weight:600" x-text="'Admin: ' + t.balasan_admin"></p>
                    </div>
                </template>
            </div>
        </div>
    </div>
</main>
<?php require_once __DIR__ . '/partials/footer.php'; ?>