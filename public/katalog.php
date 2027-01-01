<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/timezone.php';
$katRole = (string) ($_SESSION['user']['role'] ?? '');
if ($katRole === 'psikolog') {
    header('Location: jadwal.php');
    exit;
}
if ($katRole === 'admin') {
    header('Location: admin.php');
    exit;
}
$pageTitle = 'JiwaSapa — Pilih Psikolog';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/navbar.php';
$initQ = trim((string) ($_GET['q'] ?? ''));
echo renderSsrPageData(['items' => ssrKatalogItems($initQ)]);
?>
<main id="main-content" class="view-anim"
      x-data="{
        q: <?= htmlspecialchars((string) json_encode($initQ), ENT_QUOTES, 'UTF-8') ?>,
        mode: '',
        items: (window.JIWA_PAGE_DATA && window.JIWA_PAGE_DATA.items) || [],
        loading: !window.JIWA_PAGE_DATA,
        async fetchList() {
            this.loading = true;
            try {
                const params = new URLSearchParams();
                if (this.q.trim()) params.set('q', this.q.trim());
                if (this.mode) params.set('mode', this.mode);
                const res = await JiwaApi.get('psikolog/katalog.php' + (params.toString() ? '?' + params.toString() : ''));
                if (res.success) this.items = res.data.psikolog || [];
            } finally { this.loading = false; }
        },
        minTarif(p) {
            const arr = [p.tarif_chat, p.tarif_audio, p.tarif_video, p.tarif_tatap_muka].filter(v => v > 0);
            return arr.length ? Math.min(...arr) : 0;
        },
        avatarColor(id) { return ['#1f7a83', '#d97757', '#3c7a6e', '#6f969e'][id % 4]; },
        init() { if (!window.JIWA_PAGE_DATA) this.fetchList(); }
      }">
    <h2>Pilih psikolog yang cocok</h2>
    <p class="note">Menampilkan psikolog aktif dengan profil lengkap. Cari berdasarkan nama, topik spesialisasi, atau mode layanan.</p>

    <div style="display:flex;gap:.7rem;flex-wrap:wrap;margin-bottom:.9rem">
        <input type="text" x-model="q" @input.debounce.300ms="fetchList()" placeholder="Cari nama atau spesialisasi (mis. Cemas, Stres, Karier)..." style="max-width:420px;margin:0">
    </div>

    <div class="chips">
        <button type="button" class="chip" :class="mode === '' ? 'on' : ''" @click="mode = ''; fetchList()">Semua mode</button>
        <button type="button" class="chip" :class="mode === 'chat' ? 'on' : ''" @click="mode = 'chat'; fetchList()">Chat</button>
        <button type="button" class="chip" :class="mode === 'audio' ? 'on' : ''" @click="mode = 'audio'; fetchList()">Audio</button>
        <button type="button" class="chip" :class="mode === 'video' ? 'on' : ''" @click="mode = 'video'; fetchList()">Video</button>
        <button type="button" class="chip" :class="mode === 'tatap_muka' ? 'on' : ''" @click="mode = 'tatap_muka'; fetchList()">Tatap muka</button>
    </div>

    <div class="katalog-grid" x-show="loading" x-cloak aria-hidden="true">
        <div class="skel-card"></div>
        <div class="skel-card"></div>
        <div class="skel-card"></div>
    </div>
    <div x-show="!loading && items.length === 0" x-cloak class="card">
        <p class="note" style="margin:0">Belum ada psikolog yang cocok dengan filter pencarianmu.</p>
    </div>

    <div class="katalog-grid" x-show="!loading && items.length > 0" x-cloak>
        <template x-for="p in items" :key="p.psikolog_id">
            <div class="card hv" style="display:flex;flex-direction:column;justify-content:space-between">
                <div>
                    <div style="display:flex;gap:.85rem;align-items:center">
                        <div class="ava" :style="psiPhotoUrl(p.psikolog_id, p.photo_url) ? '' : ('background:' + avatarColor(p.psikolog_id))">
                            <template x-if="psiPhotoUrl(p.psikolog_id, p.photo_url)">
                                <img :src="psiPhotoUrl(p.psikolog_id, p.photo_url)" :alt="'Foto ' + p.nama" loading="lazy" width="58" height="58">
                            </template>
                            <span x-show="!psiPhotoUrl(p.psikolog_id, p.photo_url)" x-text="p.nama.charAt(0).toUpperCase()"></span>
                        </div>
                        <div>
                            <h3 style="margin:0" x-text="p.nama"></h3>
                            <p class="small" style="margin:.15rem 0 0" x-text="p.spesialisasi"></p>
                            <p class="small" style="margin:.2rem 0 0" x-text="p.total_ulasan > 0 ? ('★ ' + p.rata_rating + ' (' + p.total_ulasan + ' ulasan)') : 'Belum ada ulasan'"></p>
                        </div>
                    </div>
                    <p class="note" style="margin-top:.85rem" x-text="p.bio"></p>
                    <div style="display:flex;gap:.35rem;flex-wrap:wrap;margin-bottom:.85rem">
                        <span x-show="p.tarif_chat > 0" class="tag" x-text="'Chat · ' + rp(p.tarif_chat) + '/jam'"></span>
                        <span x-show="p.tarif_audio > 0" class="tag" x-text="'Audio · ' + rp(p.tarif_audio) + '/jam'"></span>
                        <span x-show="p.tarif_video > 0" class="tag" x-text="'Video · ' + rp(p.tarif_video) + '/jam'"></span>
                        <span x-show="p.tarif_tatap_muka > 0" class="tag" x-text="'Tatap muka · ' + rp(p.tarif_tatap_muka) + '/jam'"></span>
                        <span x-show="p.izinkan_3_jam === 1" class="tag amber">Hingga 3 jam</span>
                    </div>
                    <p class="small" x-show="p.tarif_tatap_muka > 0 && p.alamat_praktik" x-text="'Lokasi: ' + p.alamat_praktik"></p>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;border-top:1px solid var(--line);padding-top:.8rem;margin-top:.4rem">
                    <div>
                        <span class="small">Mulai dari</span><br>
                        <strong x-text="rp(minTarif(p)) + ' / jam'"></strong>
                    </div>
                    <a :href="`${window.APP_URL}/public/jadwal.php?psikolog_id=${p.psikolog_id}`" class="btn sm">Lihat jadwal 28 hari</a>
                </div>
            </div>
        </template>
    </div>
</main>
<?php require_once __DIR__ . '/partials/footer.php'; ?>