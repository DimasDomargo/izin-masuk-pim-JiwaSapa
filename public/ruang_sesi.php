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
<main id="main-content" class="view-anim ruang-main"
      :class="wideMode && 'is-wide'"
      @fullscreenchange.window="syncFsState()"
      x-data="{
        loading: true, sdkLoading: false, err: '', sdkErr: '', info: null,
        wideMode: true, isFullscreen: false,
        syncFsState() {
            this.isFullscreen = !!document.fullscreenElement || document.documentElement.classList.contains('ruang-fs');
            if (!document.fullscreenElement && document.documentElement.classList.contains('ruang-fs')) {
                document.documentElement.classList.remove('ruang-fs');
                this.isFullscreen = false;
            }
        },
        async init() {
            const res = await JiwaApi.get('session/zego_token.php?booking_id=<?= $bookingId ?>');
            this.loading = false;
            if (!res.success) { this.err = res.message; return; }
            this.info = res.data;
            this.$nextTick(() => this.mountZego());
        },
        async toggleFullscreen() {
            const rootEl = document.documentElement;
            try {
                if (!this.isFullscreen) {
                    rootEl.classList.add('ruang-fs');
                    this.isFullscreen = true;
                    // Fullscreen <html> (bukan wadah div saja) agar dialog konfirmasi hang-up ZegoCloud tetap muncul di layar!
                    if (rootEl.requestFullscreen) {
                        await rootEl.requestFullscreen().catch(() => {});
                    }
                } else {
                    rootEl.classList.remove('ruang-fs');
                    this.isFullscreen = false;
                    if (document.fullscreenElement) {
                        await document.exitFullscreen().catch(() => {});
                    }
                }
            } catch (_) {
                this.isFullscreen = rootEl.classList.contains('ruang-fs');
            }
        },
        loadScript(src) {
            return new Promise((resolve, reject) => {
                const s = document.createElement('script');
                s.src = src;
                s.async = true;
                s.onload = () => resolve();
                s.onerror = () => reject(new Error('Gagal memuat ' + src));
                document.head.appendChild(s);
            });
        },
        async ensureZegoSdk() {
            if (window.ZegoUIKitPrebuilt) return true;
            this.sdkLoading = true;
            try {
                await this.loadScript('https://unpkg.com/@zegocloud/zego-uikit-prebuilt/zego-uikit-prebuilt.js');
                if (window.ZegoUIKitPrebuilt) return true;
            } catch (_) {
                try {
                    await this.loadScript('https://cdn.jsdelivr.net/npm/@zegocloud/zego-uikit-prebuilt/zego-uikit-prebuilt.js');
                    if (window.ZegoUIKitPrebuilt) return true;
                } catch (_) {}
            } finally {
                this.sdkLoading = false;
            }
            return false;
        },
        async mountZego() {
            const d = this.info;
            const container = document.getElementById('zego-root');
            if (!container) return;

            if (!d.token || !d.app_id) {
                this.sdkErr = 'Token ZegoCloud tidak tersedia dari server. Periksa ZEGOCLOUD_APP_ID dan ZEGOCLOUD_SERVER_SECRET (32 karakter) di file .env.';
                return;
            }

            const sdkReady = await this.ensureZegoSdk();
            if (!sdkReady || !window.ZegoUIKitPrebuilt) {
                this.sdkErr = 'SDK ZegoCloud gagal dimuat dari CDN (unpkg/jsDelivr). Periksa koneksi internet atau ad-blocker browser Anda.';
                return;
            }

            try {
                container.textContent = '';
                const kitToken = ZegoUIKitPrebuilt.generateKitTokenForProduction(
                    Number(d.app_id),
                    String(d.token),
                    String(d.room_id),
                    String(d.user_id),
                    String(d.user_name)
                );
                const zp = ZegoUIKitPrebuilt.create(kitToken);
                zp.joinRoom({
                    container,
                    scenario: { mode: ZegoUIKitPrebuilt.OneONoneCall },
                    maxUsers: 2,
                    showLayoutButton: true,
                    showPreJoinView: false,
                    showTextChat: true,
                    showUserList: true,
                    showScreenSharingButton: false,
                    turnOnMicrophoneWhenJoining: !!d.can_publish,
                    turnOnCameraWhenJoining: !!d.can_camera,
                    showMyMicrophoneToggleButton: !!d.can_publish,
                    showMyCameraToggleButton: !!d.can_camera,
                    showAudioVideoSettingsButton: !!d.can_publish
                });
            } catch (e) {
                console.error('[JiwaSapa Zego]', e);
                this.sdkErr = 'Gagal masuk ruang ZegoCloud: ' + (e?.message || 'Kesalahan tidak diketahui.');
            }
        }
      }">
    <div class="ruang-toolbar">
        <div style="display:flex;align-items:center;gap:.55rem;flex-wrap:wrap">
            <strong x-text="info ? (info.booking?.kode_booking + ' · ' + (MODES_META[info.mode_layanan]?.label || 'Konseling')) : 'Ruang Konseling'"></strong>
            <span class="tag" style="margin:0">Ruang privat · Tidak direkam</span>
            <span x-show="info" class="small" x-text="(info?.booking?.waktu_mulai || '') + ' s/d ' + (info?.booking?.waktu_selesai || '') + ' WIB'"></span>
        </div>
        <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap">
            <button type="button" x-show="info && !sdkErr" class="btn ghost sm" @click="wideMode = !wideMode"
                    x-text="wideMode ? 'Ukuran Standar' : 'Mode Lebar'"></button>
            <button type="button" x-show="info && !sdkErr" class="btn sm" @click="toggleFullscreen()"
                    x-text="isFullscreen ? 'Keluar Layar Penuh' : 'Layar Penuh (Fullscreen)'"></button>
            <a href="<?= $appUrl ?>/public/jadwal.php" class="btn ghost sm">Keluar ruang</a>
        </div>
    </div>

    <div x-show="loading" class="skel-card" style="min-height:72dvh;display:grid;place-items:center">
        <span class="small">Memverifikasi hak akses &amp; rentang jam sesi...</span>
    </div>
    <div x-show="err" x-cloak class="alert">
        <strong>Akses Ditolak (403):</strong> <span x-text="err"></span>
    </div>

    <div x-show="info" x-cloak>
        <div x-show="sdkErr" x-cloak class="alert">
            <strong>Kendala Ruang Sesi:</strong> <span x-text="sdkErr"></span>
        </div>

        <div x-show="sdkLoading" x-cloak class="skel-card" style="min-height:72dvh;display:grid;place-items:center">
            <span class="small">Memuat ruang konseling ZegoCloud...</span>
        </div>

        <div id="zego-stage-wrap" class="zego-stage-wrap" :class="wideMode && 'wide'" x-show="!sdkLoading && !sdkErr">
            <div id="zego-root" class="zego-root-frame"></div>
        </div>
        <button type="button" class="ruang-fs-exit" @click="toggleFullscreen()">✕ Keluar Layar Penuh</button>
        <p x-show="!sdkLoading && !sdkErr" class="small ruang-tip" style="margin:.45rem 0 0;text-align:right">
            Tip: Klik <strong>Layar Penuh (Fullscreen)</strong> di atas atau tarik sudut kanan-bawah ruang video untuk memperbesar tinggi layar.
        </p>
    </div>
</main>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
