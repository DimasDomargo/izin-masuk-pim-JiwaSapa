<?php
declare(strict_types=1);
$pageTitle = 'JiwaSapa — Bantuan & Kebijakan';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main id="main-content" class="view-anim">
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
            <details><summary>Bagaimana cara menghapus akun saya?</summary><p class="note" style="margin-top:.5rem">Hubungi email Admin JiwaSapa untuk permintaan hapus akun (anonimisasi). Data pribadi akan dianonimkan setelah tidak ada sesi aktif.</p></details>
        </div>

        <div class="card">
            <h3>Kontak Admin &amp; Privasi</h3>
            <p class="note">Untuk kendala teknis, reset kata sandi manual, atau permintaan penghapusan data (anonimisasi), silakan hubungi administrator JiwaSapa:</p>
            <p class="small" style="margin-bottom:.6rem"><strong>Email Admin:</strong> <a href="mailto:<?= htmlspecialchars(env('ADMIN_EMAIL', 'jiwasapa45@gmail.com'), ENT_QUOTES, 'UTF-8') ?>" style="color:var(--pri2);font-weight:600"><?= htmlspecialchars(env('ADMIN_EMAIL', 'jiwasapa45@gmail.com'), ENT_QUOTES, 'UTF-8') ?></a></p>
            <p class="note" style="margin:0">Platform JiwaSapa bersifat <strong>non-fasyankes</strong>: tidak menyimpan rekam medis, tidak merekam sesi audio/video, dan seluruh catatan jurnal mood dienkripsi di server.</p>
        </div>
    </div>
</main>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
