<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/timezone.php';
if (!in_array($_SESSION['user']['role'] ?? '', ['pasien', 'psikolog', 'admin'], true)) {
    header('Location: index.php');
    exit;
}
$bookingId = (int) ($_GET['booking_id'] ?? 0);
$pageTitle = 'JiwaSapa — E-Ticket & Invoice';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/navbar.php';
echo renderSsrPageData(ssrBookingDetail($bookingId, $_SESSION['user'] ?? []));
?>
<main id="main-content" class="view-anim"
      x-data="{
        b: (window.JIWA_PAGE_DATA && window.JIWA_PAGE_DATA.booking) || null,
        err: (window.JIWA_PAGE_DATA && window.JIWA_PAGE_DATA.err) || '',
        loading: !window.JIWA_PAGE_DATA,
        async init() {
            if (window.JIWA_PAGE_DATA) return;
            const res = await JiwaApi.get('booking/detail.php?booking_id=<?= $bookingId ?>');
            if (res.success) this.b = res.data.booking;
            else this.err = res.message;
            this.loading = false;
        }
      }">
    <div x-show="loading" x-cloak class="skel-card" style="max-width:720px;margin:auto;min-height:280px" aria-hidden="true"></div>
    <div x-show="err" x-cloak class="alert" x-text="err"></div>

    <template x-if="b">
        <div style="max-width:720px;margin:auto">
            <div x-show="b.status.startsWith('cancelled')" class="alert">
                <strong x-text="'Sesi ini dibatalkan (' + (b.cancelled_at || '') + ').'"></strong><br>
                <span x-text="b.status === 'cancelled_refund' ? 'Dibatalkan oleh psikolog — pengembalian dana penuh 100% refund tercatat.' : 'Dibatalkan oleh pasien — 0% refund.'"></span>
            </div>

            <div class="tick print-sheet">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;margin-bottom:.8rem">
                    <span class="tag" :class="b.status.startsWith('cancelled') ? 'warn' : (b.is_rescheduled == 1 ? 'amber' : '')"
                          x-text="b.status.startsWith('cancelled') ? 'Dibatalkan' : (b.is_rescheduled == 1 ? 'Dijadwal ulang' : 'Lunas')"></span>
                    <span class="small">Order / Invoice: <strong x-text="b.midtrans_order_id || '-'"></strong></span>
                </div>
                <h2 style="margin-bottom:.6rem" x-text="'E-Ticket ' + b.kode_booking"></h2>
                <p class="note" style="line-height:1.9">
                    <strong>Psikolog:</strong> <span x-text="b.psikolog_nama"></span><br>
                    <strong>Pasien:</strong> <span x-text="b.pasien_nama + ' (' + b.pasien_email + ')'"></span><br>
                    <strong>Jadwal:</strong> <span x-text="b.tanggal_sesi + ' · ' + b.jam_mulai.slice(0,5) + ' WIB (' + b.durasi_jam + ' jam)'"></span><br>
                    <strong>Layanan:</strong> <span x-text="MODES_META[b.mode_layanan].label"></span><br>
                    <strong>Pembayaran:</strong> <span x-text="(b.metode_pembayaran || '-') + ' · Total ' + rp(b.total_harga)"></span>
                </p>
                <p x-show="b.mode_layanan === 'tatap_muka'" class="small">
                    <strong>Lokasi praktik:</strong> <span x-text="b.alamat_praktik || '-'"></span>. Chat Koordinasi Lokasi aktif H-24 jam sebelum sesi.
                </p>
                <p x-show="b.mode_layanan !== 'tatap_muka'" class="small">
                    Ruang konseling dibuka 10 menit sebelum jadwal dimulai dan tidak direkam demi menjaga privasimu.
                </p>
            </div>

            <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:1.1rem" class="noprint">
                <a :href="`${window.APP_URL}/api/booking/eticket_pdf.php?booking_id=${b.id}`" class="btn">Unduh PDF E-Ticket</a>
                <a :href="`${window.APP_URL}/api/booking/eticket_pdf.php?booking_id=${b.id}&preview=1`" target="_blank" rel="noopener" class="btn ghost">Lihat Dokumen PDF</a>
                <a x-show="b.status === 'paid'" target="_top" :href="`${window.APP_URL}/public/ruang_sesi.php?booking_id=${b.id}`" class="btn ghost" x-text="b.mode_layanan === 'tatap_muka' ? 'Buka chat koordinasi' : 'Masuk ruang sesi'"></a>
                <a href="<?= $appUrl ?>/public/jadwal.php" class="btn ghost">Kembali ke jadwal</a>
            </div>
        </div>
    </template>
</main>
<?php require_once __DIR__ . '/partials/footer.php'; ?>