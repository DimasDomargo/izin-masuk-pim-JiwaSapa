<?php
declare(strict_types=1);
$pageTitle = 'JiwaSapa — Konsultasi Psikologi & Refleksi Diri';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="view-anim">
    <div class="hero">
        <div>
            <h1>Ruang aman untuk mulai bercerita.</h1>
            <p class="note" style="font-size:1.05rem;max-width:54ch">
                Pesan sesi dengan psikolog lewat chat, suara, video, atau tatap muka pada kalender real 4 minggu. Belum yakin perlu bicara? Coba dulu refleksi diri gratis—tanpa login dan tanpa menyimpan jawabanmu.
            </p>
            <div style="display:flex;gap:.65rem;flex-wrap:wrap;margin-top:1.2rem">
                <a href="<?= $appUrl ?>/public/refleksi.php" class="btn">Coba refleksi diri</a>
                <a href="<?= $appUrl ?>/public/katalog.php" class="btn ghost">Lihat psikolog</a>
            </div>
        </div>
        <div class="blobs" aria-hidden="true"><i class="blob"></i><i class="blob"></i><i class="blob"></i></div>
    </div>

    <div class="sec">
        <h2>Lagi merasakan apa?</h2>
        <div class="topik-grid">
            <a class="topik" href="<?= $appUrl ?>/public/katalog.php?q=Stres"><i>😣</i>Stres</a>
            <a class="topik" href="<?= $appUrl ?>/public/katalog.php?q=Cemas"><i>😟</i>Cemas</a>
            <a class="topik" href="<?= $appUrl ?>/public/katalog.php?q=Depresi"><i>😔</i>Depresi</a>
            <a class="topik" href="<?= $appUrl ?>/public/katalog.php?q=Hubungan"><i>🤝</i>Hubungan</a>
            <a class="topik" href="<?= $appUrl ?>/public/katalog.php?q=Trauma"><i>🌧️</i>Trauma</a>
            <a class="topik" href="<?= $appUrl ?>/public/katalog.php?q=Karier"><i>💼</i>Karier</a>
        </div>
    </div>

    <div class="sec">
        <h2>Cara mulai, 4 langkah</h2>
        <div class="grid">
            <div class="card"><b class="no">1</b><h3>Refleksi diri</h3><p class="note">Isi tes singkat, tanpa login.</p></div>
            <div class="card"><b class="no">2</b><h3>Masuk akun</h3><p class="note">Daftar dengan Gmail aktif.</p></div>
            <div class="card"><b class="no">3</b><h3>Pilih psikolog</h3><p class="note">Sesuaikan topik dan jadwal 28 hari.</p></div>
            <div class="card"><b class="no">4</b><h3>Mulai sesi</h3><p class="note">Chat, audio, video, atau tatap muka.</p></div>
        </div>
    </div>

    <div class="sec">
        <h2>Empat cara untuk ngobrol</h2>
        <p class="note">Pilih durasi 1, 2, atau 3 jam sesuai kenyamananmu. Tarif dikunci transparan sejak awal.</p>
        <div class="grid">
            <div class="card hv"><h3>Chat</h3><p class="note" style="margin:0">Percakapan teks langsung di ruang sementara, tanpa kamera dan mikrofon.</p></div>
            <div class="card hv"><h3>Audio</h3><p class="note" style="margin:0">Obrolan suara dua arah yang tenang, ditemani ruang teks sementara.</p></div>
            <div class="card hv"><h3>Video</h3><p class="note" style="margin:0">Tatap muka daring lewat kamera &amp; suara, tanpa perekaman layar.</p></div>
            <div class="card hv"><h3>Tatap muka</h3><p class="note" style="margin:0">Bertemu langsung di lokasi praktik + chat koordinasi H-24 jam.</p></div>
        </div>
    </div>

    <div class="sec">
        <h2>Cek kondisimu</h2>
        <div class="grid">
            <a class="pick" style="--c:var(--pri)" href="<?= $appUrl ?>/public/refleksi.php?tes=gad"><b>GAD-7</b>Kecemasan</a>
            <a class="pick" style="--c:var(--accent)" href="<?= $appUrl ?>/public/refleksi.php?tes=phq"><b>PHQ-9</b>Depresi</a>
            <a class="pick" style="--c:var(--amber-ink)" href="<?= $appUrl ?>/public/refleksi.php?tes=pss"><b>PSS-10</b>Stres</a>
        </div>
    </div>

    <div class="sec">
        <h2>Privasi yang dijaga tanpa ribet</h2>
        <div class="grid">
            <div class="card"><h3>Tanpa rekam medis</h3><p class="note" style="margin:0">JiwaSapa mengatur jadwal dan pendampingan awal. Catatan klinis tidak disimpan di server.</p></div>
            <div class="card"><h3>Sesi sementara</h3><p class="note" style="margin:0">Obrolan teks, suara, dan video tidak direkam dan langsung lenyap setelah sesi berakhir.</p></div>
            <div class="card"><h3>Jurnal mood pribadi</h3><p class="note" style="margin:0">Catatan suasana hatimu dienkripsi khusus untukmu. Psikolog maupun admin tidak bisa membacanya.</p></div>
        </div>
    </div>

    <div class="sec" id="artikel" x-data="{ items: [], baca: null, loading: true, async init() { try { const r = await JiwaApi.get('artikel/list.php'); if (r.success) this.items = r.data.artikel || []; } finally { this.loading = false; } } }">
        <h2>Bacaan psikoedukasi</h2>
        <p class="note">Artikel kesehatan mental untuk menemani waktu jedamu.</p>
        <p x-show="loading" class="small">Memuat artikel...</p>
        <template x-teleport="body"><div class="ov" :class="baca && 'on'" x-show="baca" x-cloak @click.self="baca = null"><div class="modal">
            <span class="tag" x-text="baca?.kategori"></span><h3 x-text="baca?.judul"></h3><p style="line-height:1.75" x-text="baca?.isi"></p>
            <button type="button" class="btn ghost sm" @click="baca = null">Tutup bacaan</button>
        </div></div></template>
        <div class="grid" x-show="!loading && items.length > 0" x-cloak>
            <template x-for="(art, idx) in items" :key="art.id">
                <div class="card hv" style="display:flex;flex-direction:column;justify-content:space-between">
                    <div>
                        <div :style="'height:8px;border-radius:9px;margin-bottom:1rem;background:' + ['#1f7a83','#d97757','#3c7a6e'][idx % 3]"></div>
                        <span class="tag" x-show="art.kategori" x-text="art.kategori"></span>
                        <h3 x-text="art.judul"></h3>
                        <p class="note" x-text="art.ringkasan"></p>
                    </div>
                    <button type="button" x-show="art.isi" @click="baca = art" class="btn ghost sm" style="align-self:flex-start">Baca lengkap</button>
                    <a x-show="!art.isi && art.sumber_url" :href="art.sumber_url" target="_blank" rel="noopener noreferrer" class="btn ghost sm" style="align-self:flex-start">Baca sumber &rarr;</a>
                </div>
            </template>
        </div>
    </div>
</main>
<?php require_once __DIR__ . '/partials/footer.php'; ?>