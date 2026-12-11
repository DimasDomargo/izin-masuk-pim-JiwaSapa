<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/timezone.php';
if (!in_array($_SESSION['user']['role'] ?? '', ['pasien', 'psikolog'], true)) {
    header('Location: index.php');
    exit;
}
$bookingId = (int) ($_GET['booking_id'] ?? 0);
$pageTitle = 'JiwaSapa — Ruang Konseling Ephemeral';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<script src="https://unpkg.com/@zegocloud/zego-uikit-prebuilt/zego-uikit-prebuilt.js"></script>
<main class="view-anim"
      x-data="{
        loading: true, err: '', info: null,
        async init() {
            const res = await JiwaApi.get('session/zego_token.php?booking_id=<?= $bookingId ?>');
            this.loading = false;
            if (!res.success) { this.err = res.message; return; }
            this.info = res.data;
            this.$nextTick(() => this.mountZego());
        },
        mountZego() {
            const d = this.info;
            const container = document.getElementById('zego-root');
            if (!window.ZegoUIKitPrebuilt || !d.token) {
                container.innerHTML = `<div style='padding:2rem;text-align:center'><h3>Ruang Sesi Terverifikasi (${d.room_id})</h3><p class='note'>Mode: <b>${d.mode_layanan}</b> · Kamera: ${d.can_camera ? 'Aktif' : 'Nonaktif'} · Mikrofon: ${d.can_publish ? 'Aktif' : 'Nonaktif (Chat Only)'}.<br>Isi <code>ZEGOCLOUD_APP_ID</code> &amp; <code>ZEGOCLOUD_SERVER_SECRET</code> di <code>.env</code> untuk memuat SDK video/audio live.</p></div>`;
                return;
            }
            const kitToken = ZegoUIKitPrebuilt.generateKitTokenForProduction(d.app_id, d.token, d.room_id, d.user_id, d.user_name);
            const zp = ZegoUIKitPrebuilt.create(kitToken);
            zp.joinRoom({
                container,
                scenario: { mode: ZegoUIKitPrebuilt.OneONoneCall },
                turnOnMicrophoneWhenJoining: d.can_publish,
                turnOnCameraWhenJoining: d.can_camera,
                showMyMicrophoneToggleButton: d.can_publish,
                showMyCameraToggleButton: d.can_camera,
                showTextChat: true,
                showScreenSharingButton: false
            });
        }
      }">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.8rem;margin-bottom:1rem">
        <div>
            <h2 style="margin-bottom:.2rem">Ruang konseling sementara</h2>
            <span class="tag">Ephemeral · Tanpa perekaman · Tanpa simpan transkrip</span>
        </div>
        <a href="<?= $appUrl ?>/public/jadwal.php" class="btn ghost sm">Keluar ruang sesi</a>
    </div>

    <p x-show="loading" class="small">Memverifikasi hak akses &amp; rentang jam sesi...</p>
    <div x-show="err" x-cloak class="alert">
        <strong>Akses Ditolak (403):</strong> <span x-text="err"></span>
    </div>

    <div x-show="info" x-cloak>
        <div class="card" style="padding:.8rem 1rem;margin-bottom:1rem">
            <strong x-text="info?.booking?.kode_booking + ' · ' + (MODES_META[info?.mode_layanan]?.label || '')"></strong>
            <span class="small" style="margin-left:.6rem" x-text="(info?.booking?.waktu_mulai || '') + ' s/d ' + (info?.booking?.waktu_selesai || '') + ' WIB'"></span>
        </div>
        <div id="zego-root" style="width:100%;min-height:540px;border-radius:var(--radius-lg);overflow:hidden;border:1px solid var(--line);background:var(--surf)"></div>
    </div>
</main>
<?php require_once __DIR__ . '/partials/footer.php'; ?>