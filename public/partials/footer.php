<footer class="noprint">
    <svg class="wave w1" viewBox="0 0 2400 100" preserveAspectRatio="none" aria-hidden="true"><path d="M0 50Q300 0 600 50T1200 50T1800 50T2400 50V100H0Z"/></svg>
    <svg class="wave w2" viewBox="0 0 2400 100" preserveAspectRatio="none" aria-hidden="true"><path d="M0 50Q300 0 600 50T1200 50T1800 50T2400 50V100H0Z"/></svg>
    <div class="fbody">
        <div class="foot">
            <div class="fbrand">
                <h2>JiwaSapa</h2>
                <div class="fpills">
                    <a href="<?= $appUrl ?>/public/katalog.php">💬 Chat psikolog</a>
                    <a href="<?= $appUrl ?>/public/refleksi.php">🌱 Refleksi diri</a>
                    <a href="<?= $appUrl ?>/public/jurnal.php">🫙 Jurnal mood</a>
                    <a href="<?= $appUrl ?>/public/index.php#artikel">📖 Artikel</a>
                </div>
                <div class="fbanner">
                    <p>Capek hari ini?<br>Cerita yuk, pelan-pelan aja.</p>
                    <svg viewBox="0 0 100 100" aria-hidden="true">
                        <circle cx="50" cy="52" r="40" fill="#fff"/>
                        <path d="M33 45q6-8 12 0M57 45q6-8 12 0M36 62q15 17 30 0" fill="none" stroke="#155c63" stroke-width="4" stroke-linecap="round"/>
                        <circle cx="26" cy="59" r="6" fill="#f4a58a"/><circle cx="76" cy="59" r="6" fill="#f4a58a"/>
                    </svg>
                </div>
            </div>
            <div class="fcol">
                <h3>Layanan</h3>
                <a href="<?= $appUrl ?>/public/katalog.php">Psikolog</a>
                <a href="<?= $appUrl ?>/public/refleksi.php">Refleksi diri</a>
                <a href="<?= $appUrl ?>/public/jurnal.php">Jurnal mood</a>
            </div>
            <div class="fcol">
                <h3>Bantuan</h3>
                <a href="<?= $appUrl ?>/public/informasi.php">Pusat bantuan &amp; Kebijakan</a>
                <a href="<?= $appUrl ?>/public/index.php#artikel">Artikel psikoedukasi</a>
                <span class="tag warn" style="margin-top:.6rem">Darurat: 119 ext. 8 / 112</span>
            </div>
        </div>
        <p class="fnote">
            Hasil refleksi diri bukan diagnosis medis. JiwaSapa adalah platform non-fasyankes dan tidak menyimpan rekam medis.<br>
            &copy; <?= date('Y') ?> JiwaSapa &bull; Zona Waktu Asia/Jakarta (WIB)
        </p>
    </div>
</footer>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<?php require_once __DIR__ . '/modal_auth.php'; ?>
</body>
</html>