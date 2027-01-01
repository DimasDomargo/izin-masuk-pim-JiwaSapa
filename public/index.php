<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/timezone.php';
$homeRole = (string) ($_SESSION['user']['role'] ?? '');
if ($homeRole === 'psikolog') {
    header('Location: jadwal.php');
    exit;
}
if ($homeRole === 'admin') {
    header('Location: admin.php');
    exit;
}
$pageTitle = 'JiwaSapa — Ruang Cerita & Refleksi Diri';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main id="main-content" class="view-anim">
    <div class="hero">
        <div>
            <h1>Ruang aman untuk mulai bercerita.</h1>
            <p class="note" style="font-size:1.05rem;max-width:54ch">
                Ngobrol dengan psikolog lewat chat, suara, video, atau tatap muka sesuai jadwal yang kamu pilih. Belum siap bercerita? Coba refleksi singkat gratis tanpa perlu daftar.
            </p>
            <div style="display:flex;gap:.65rem;flex-wrap:wrap;margin-top:1.2rem">
                <a href="<?= $appUrl ?>/public/refleksi.php" class="btn">Coba refleksi diri</a>
                <a href="<?= $appUrl ?>/public/katalog.php" class="btn ghost">Lihat psikolog</a>
            </div>
        </div>
        <div class="hero-stage" role="button" tabindex="0" aria-label="Animasi napas tenang"
             :class="boxMode && 'is-box-breathing'"
             :aria-pressed="boxMode ? 'true' : 'false'"
             x-data="{
                mx: 0, my: 0, raf: 0, boxMode: false,
                move(e) {
                    if (this.raf) return;
                    const rect = e.currentTarget.getBoundingClientRect();
                    const nx = ((e.clientX - rect.left) / rect.width - 0.5) * 2;
                    const ny = ((e.clientY - rect.top) / rect.height - 0.5) * 2;
                    this.raf = requestAnimationFrame(() => {
                        this.mx = Math.max(-1, Math.min(1, nx)).toFixed(3);
                        this.my = Math.max(-1, Math.min(1, ny)).toFixed(3);
                        this.raf = 0;
                    });
                },
                leave() { this.mx = 0; this.my = 0; },
                toggle() { this.boxMode = !this.boxMode; }
             }"
             @pointermove="move($event)"
             @pointerleave="leave()"
             @click="toggle()"
             @keydown.enter.prevent="toggle()"
             @keydown.space.prevent="toggle()"
             :style="`--mx:${mx};--my:${my}`">
            <div class="hero-layer-outer">
                <div class="hero-orbit-ring outer">
                    <i class="orbit-dot od-top"></i>
                    <i class="orbit-dot od-bottom"></i>
                    <i class="orbit-dot od-right"></i>
                </div>
            </div>
            <div class="hero-layer-mid">
                <div class="hero-orbit-ring inner">
                    <i class="orbit-dot od-left"></i>
                    <i class="orbit-dot od-inner-right"></i>
                </div>
                <div class="hero-ripple r1"></div>
                <div class="hero-ripple r2"></div>
                <div class="hero-disc"></div>
            </div>

            <div class="hero-heart-wrap">
                <div class="hero-heart-breath">
                    <svg class="hero-heart-svg" viewBox="0 0 64 64" aria-hidden="true">
                        <defs>
                            <clipPath id="js-hero-static-clip">
                                <rect x="15" y="2.5" width="34" height="54" rx="17" transform="rotate(-42 32 39.5)"/>
                            </clipPath>
                        </defs>
                        <rect x="15" y="2.5" width="34" height="54" rx="17" transform="rotate(-42 32 39.5)" fill="#1f7a83"/>
                        <rect x="15" y="2.5" width="34" height="54" rx="17" transform="rotate(42 32 39.5)" fill="#b2e2e5"/>
                        <g clip-path="url(#js-hero-static-clip)">
                            <rect x="15" y="2.5" width="34" height="54" rx="17" transform="rotate(42 32 39.5)" fill="#125861"/>
                        </g>
                        <path d="M25.5 35Q32 41 38.5 35" fill="none" stroke="#d97757" stroke-width="4.4" stroke-linecap="round"/>
                    </svg>
                </div>
            </div>
        </div>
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
        <h2>Cara kerjanya sederhana</h2>
        <div class="grid">
            <div class="card"><b class="no">1</b><h3>Kenali perasaanmu</h3><p class="note">Coba tes refleksi singkat kapan saja tanpa perlu akun.</p></div>
            <div class="card"><b class="no">2</b><h3>Masuk dengan Gmail</h3><p class="note">Cukup akun Gmail aktif, tanpa berkas rumit.</p></div>
            <div class="card"><b class="no">3</b><h3>Pilih psikolog &amp; jam</h3><p class="note">Sesuaikan topik cerita dan waktu luangmu.</p></div>
            <div class="card"><b class="no">4</b><h3>Mulai ngobrol</h3><p class="note">Lewat chat, suara, video, atau bertemu langsung.</p></div>
        </div>
    </div>

    <div class="sec">
        <h2>Pilih cara ngobrol yang paling nyaman</h2>
        <p class="note">Bisa 1, 2, atau hingga 3 jam sesuai kebutuhanmu. Biaya sesi langsung terlihat jelas sejak awal.</p>
        <div class="grid">
            <div class="card hv"><h3>Chat</h3><p class="note" style="margin:0">Ngobrol lewat teks dua arah dengan tenang, tanpa perlu menyalakan kamera atau mikrofon.</p></div>
            <div class="card hv"><h3>Suara</h3><p class="note" style="margin:0">Bercerita lewat panggilan suara yang hangat, tetap ditemani kolom chat di sampingnya.</p></div>
            <div class="card hv"><h3>Video</h3><p class="note" style="margin:0">Tatap muka online lewat kamera &amp; suara secara privat tanpa ada perekaman.</p></div>
            <div class="card hv"><h3>Tatap muka</h3><p class="note" style="margin:0">Bertemu langsung di ruang praktik psikolog, lengkap dengan chat koordinasi lokasi H-1 hari.</p></div>
        </div>
    </div>

    <div class="sec">
        <h2>Kenali kondisimu hari ini</h2>
        <div class="grid">
            <a class="pick" style="--c:var(--pri)" href="<?= $appUrl ?>/public/refleksi.php?tes=gad"><b>GAD-7</b>Cek tingkat cemas</a>
            <a class="pick" style="--c:var(--accent)" href="<?= $appUrl ?>/public/refleksi.php?tes=phq"><b>PHQ-9</b>Cek suasana hati</a>
            <a class="pick" style="--c:var(--amber-ink)" href="<?= $appUrl ?>/public/refleksi.php?tes=pss"><b>PSS-10</b>Cek beban stres</a>
        </div>
    </div>

    <div class="sec">
        <h2>Ruang yang aman buat kamu</h2>
        <div class="grid">
            <div class="card"><h3>Nggak perlu berkas medis</h3><p class="note" style="margin:0">Cukup atur jadwal dan cerita sesuai kenyamananmu. Tidak ada catatan medis yang disimpan di sini.</p></div>
            <div class="card"><h3>Obrolan nggak direkam</h3><p class="note" style="margin:0">Percakapan chat, suara, maupun video langsung hilang begitu sesi selesai.</p></div>
            <div class="card"><h3>Jurnal hanya untukmu</h3><p class="note" style="margin:0">Catatan harianmu terkunci khusus di akunmu sendiri—bahkan psikolog dan admin tidak bisa membukanya.</p></div>
        </div>
    </div>

</main>
<?php require_once __DIR__ . '/partials/footer.php'; ?>