<?php
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$navRoleInit = (string) ($_SESSION['user']['role'] ?? '');
$logoHomeRel = $navRoleInit === 'psikolog' ? 'jadwal.php' : ($navRoleInit === 'admin' ? 'admin.php' : 'index.php');
?>
<header class="noprint" @hashchange.window="here = location.pathname.split('/').pop() + location.hash"
        x-data="{
            here: location.pathname.split('/').pop() + location.hash,
            mobileOpen: false, notifOpen: false, notifs: [],
            unreadCount: Number((window.JIWASAPA_CONFIG && window.JIWASAPA_CONFIG.initialUnreadCount) || 0),
            isNavActive(target) {
                if (this.here === target) return true;
                if (target === 'admin.php' && this.here === 'admin.php#sistem') return true;
                if (target === 'admin.php#akun' && (this.here === 'admin.php#anonimisasi' || this.here === 'admin.php#tiket')) return true;
                if (target === 'jadwal.php' && this.here === 'jadwal.php#matriks') return true;
                return false;
            },
            async loadNotifs() {
                if (!$store.auth.user) return;
                const res = await JiwaApi.get('notifikasi/list.php');
                if (res.success && res.data) {
                    this.notifs = res.data.items || [];
                    this.unreadCount = res.data.unread_count || 0;
                }
            },
            async openNotifItem(item) {
                if (item.is_read === 0) {
                    await JiwaApi.post('notifikasi/read.php', { id: item.id });
                    item.is_read = 1;
                    this.unreadCount = Math.max(0, this.unreadCount - 1);
                }
                if (item.tautan) {
                    this.notifOpen = false; window.jiwaOpen(item.tautan.startsWith('http') ? item.tautan : `${window.APP_URL}/${item.tautan.replace(/^\/+/, '')}`);
                }
            },
            async markAllRead() {
                const res = await JiwaApi.post('notifikasi/read.php', { mark_all: true });
                if (res.success) { this.notifs.forEach(n => n.is_read = 1); this.unreadCount = 0; }
            }
        }"
        x-init="$watch('$store.auth.user', u => { if (u) loadNotifs(); else { notifs = []; unreadCount = 0; notifOpen = false; } })">
    <div class="bar">
        <a href="<?= $appUrl ?>/public/<?= $logoHomeRel ?>"
           :href="window.APP_URL + '/public/' + ($store.auth.user?.role === 'psikolog' ? 'jadwal.php' : ($store.auth.user?.role === 'admin' ? 'admin.php' : 'index.php'))"
           class="logo">
            <svg class="logo-mark" width="40" height="40" viewBox="0 0 64 64" aria-hidden="true">
                <defs>
                    <mask id="js-nav-heart-mask">
                        <rect class="lm-l" x="9" y="17" width="32" height="32" rx="16" fill="#ffffff"/>
                    </mask>
                </defs>
                <rect class="lm-l" x="9" y="17" width="32" height="32" rx="16" fill="#1f7a83"/>
                <rect class="lm-r" x="23" y="13" width="32" height="32" rx="16" fill="#b2e2e5"/>
                <rect class="lm-r" x="23" y="13" width="32" height="32" rx="16" fill="#125861" mask="url(#js-nav-heart-mask)"/>
                <path class="lm-smile" d="M26 35Q32 40.8 38 35" fill="none" stroke="#d97757" stroke-width="4.2" stroke-linecap="round"/>
            </svg>
            <span>Jiwa<b>Sapa</b></span>
        </a>

        <nav class="desktop-nav">
            <template x-for="m in jiwaMenu($store.auth.user?.role)" :key="m[0]"><a :href="window.APP_URL + '/public/' + m[0]" :class="isNavActive(m[0]) && 'on'" x-text="m[1]"></a></template>
        </nav>

        <div class="header-right">
            <button type="button" class="icon-btn theme-btn" onclick="toggleTheme()" aria-label="Ganti mode terang atau gelap teduh" title="Mode Terang / Mode Teduh">
                <svg class="ico-moon" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3a7 7 0 009.79 9.79z"/>
                </svg>
                <svg class="ico-sun" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="4.5"/><path stroke-linecap="round" d="M12 2v2.2M12 19.8V22M4.93 4.93l1.56 1.56M17.51 17.51l1.56 1.56M2 12h2.2M19.8 12H22M4.93 19.07l1.56-1.56M17.51 6.49l1.56-1.56"/>
                </svg>
            </button>
            <template x-if="!$store.auth.user">
                <button type="button" class="btn ghost sm" @click="$store.auth.openModal('login')">Masuk / Daftar</button>
            </template>
            <template x-if="$store.auth.user">
                <div class="auth-controls">
                    <div style="position:relative">
                        <button type="button" class="icon-btn" @click="notifOpen = !notifOpen; if (notifOpen) loadNotifs();" aria-label="Notifikasi">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            <span x-show="unreadCount > 0" x-text="unreadCount > 9 ? '9+' : unreadCount" class="badge-dot"></span>
                        </button>
                        <template x-teleport="body"><div class="ov on" x-show="notifOpen" x-cloak
                             x-transition:enter="tr-enter"
                             x-transition:enter-start="tr-hidden"
                             x-transition:enter-end="tr-shown"
                             x-transition:leave="tr-leave"
                             x-transition:leave-start="tr-shown"
                             x-transition:leave-end="tr-hidden"
                             @click.self="notifOpen = false" @keydown.escape.window="notifOpen = false"><div class="modal">
                            <button type="button" class="x" aria-label="Tutup" @click="notifOpen = false">&times;</button>
                            <h3>Notifikasi lonceng</h3>
                            <div class="notif-head">
                                <span>Notifikasi</span>
                                <button x-show="unreadCount > 0" @click="markAllRead()" type="button" class="small" style="color:var(--pri2);font-weight:700">Tandai semua dibaca</button>
                            </div>
                            <div class="notif-list">
                                <template x-if="notifs.length === 0">
                                    <p class="small" style="text-align:center;padding:1.4rem 1rem;margin:0">Belum ada notifikasi baru.</p>
                                </template>
                                <template x-for="item in notifs" :key="item.id">
                                    <button type="button" @click="openNotifItem(item)" class="notif-item" :class="item.is_read === 0 ? 'unread' : ''">
                                        <div style="display:flex;justify-content:space-between;gap:.5rem;align-items:flex-start">
                                            <strong style="font-size:.83rem" x-text="item.judul"></strong>
                                            <span x-show="item.is_read === 0" style="width:8px;height:8px;border-radius:99px;background:var(--pri);flex:none;margin-top:5px"></span>
                                        </div>
                                        <p class="small" style="margin:.2rem 0 .25rem" x-text="item.pesan"></p>
                                        <span class="small" style="font-size:.72rem;opacity:.8" x-text="item.created_at"></span>
                                    </button>
                                </template>
                            </div>
                        </div></div></div></template>
                    </div>
                    <a href="<?= $appUrl ?>/public/profil.php" class="btn ghost sm desktop-only-inline" x-text="'Halo, ' + ($store.auth.user.nama || '').split(' ')[0]"></a>
                    <button type="button" class="rpill desktop-only-inline" @click="$store.auth.logout()">Keluar</button>
                </div>
            </template>
            <button type="button" class="icon-btn mobile-menu-btn" @click="mobileOpen = !mobileOpen" aria-label="Menu">
                <i data-lucide="menu" style="width:18px;height:18px"></i>
            </button>
        </div>
    </div>

    <div x-show="mobileOpen" x-cloak
         x-transition:enter="tr-enter"
         x-transition:enter-start="tr-hidden"
         x-transition:enter-end="tr-shown"
         x-transition:leave="tr-leave"
         x-transition:leave-start="tr-shown"
         x-transition:leave-end="tr-hidden"
         class="mobile-nav">
        <template x-for="m in jiwaMenu($store.auth.user?.role)" :key="m[0]"><a :href="window.APP_URL + '/public/' + m[0]" :class="isNavActive(m[0]) && 'on'" x-text="m[1]"></a></template>
        <template x-if="$store.auth.user">
            <div class="mobile-auth-footer">
                <a href="<?= $appUrl ?>/public/profil.php" class="btn ghost sm" style="flex:1;justify-content:center" x-text="'Profil (' + ($store.auth.user.nama || '').split(' ')[0] + ')'"></a>
                <button type="button" class="btn warn sm" @click="$store.auth.logout()">Keluar</button>
            </div>
        </template>
    </div>
</header>

<?php if ($currentPage !== 'ruang_sesi.php' && !isset($_GET['embed'])): ?>
<div class="session-banner-wrap noprint"
     x-data="{
        sess: (window.JIWASAPA_CONFIG && window.JIWASAPA_CONFIG.upcomingSession) || null,
        nowSec: Number((window.JIWASAPA_CONFIG && window.JIWASAPA_CONFIG.serverNowTs) || Math.floor(Date.now() / 1000)),
        dismissed: false,
        get isLive() { return this.sess && this.nowSec >= this.sess.start_ts && this.nowSec < this.sess.end_ts; },
        get isOpen() { return this.sess && this.nowSec >= this.sess.open_ts && this.nowSec < this.sess.end_ts; },
        get minsLeft() { return this.sess ? Math.max(1, Math.ceil((this.sess.start_ts - this.nowSec) / 60)) : 0; },
        get storageKey() { return this.sess ? ('jiwa_sb_' + this.sess.id + '_' + (this.isOpen ? 'open' : 'soon')) : ''; },
        get visible() {
            if (!this.sess || !$store.auth.user || this.nowSec >= this.sess.end_ts) return false;
            return !this.dismissed;
        },
        checkDismiss() {
            if (!this.sess) return;
            try { this.dismissed = sessionStorage.getItem(this.storageKey) === '1'; } catch (_) { this.dismissed = false; }
        },
        dismiss() {
            this.dismissed = true;
            try { if (this.storageKey) sessionStorage.setItem(this.storageKey, '1'); } catch (_) {}
        },
        init() {
            this.checkDismiss();
            setInterval(() => {
                const prevOpen = this.isOpen;
                this.nowSec = Math.floor(Date.now() / 1000);
                if (!prevOpen && this.isOpen) this.checkDismiss();
            }, 15000);
        }
     }"
     x-show="visible"
     x-cloak
     x-transition:enter="tr-enter"
     x-transition:enter-start="tr-hidden"
     x-transition:enter-end="tr-shown"
     x-transition:leave="tr-leave"
     x-transition:leave-start="tr-shown"
     x-transition:leave-end="tr-hidden">
    <div class="session-banner" :class="isOpen ? 'is-open' : 'is-soon'">
        <div class="sb-left">
            <span class="sb-dot" :class="isOpen ? 'live' : 'soon'"></span>
            <span class="sb-badge" x-text="isLive ? 'Sesi sedang berlangsung' : (isOpen ? 'Ruang sesi sudah dibuka' : ('Mulai ' + minsLeft + ' menit lagi'))"></span>
            <span class="sb-text">
                <strong x-text="(MODES_META[sess?.mode_layanan]?.label || 'Konseling') + (sess?.role === 'psikolog' ? ' bersama pasien ' : ' bersama ') + (sess?.partner_nama || '')"></strong>
                <span class="sb-meta" x-text="` · ${sess?.jam_mulai || ''} WIB (${sess?.durasi_jam || 1} jam · ${sess?.kode_booking || ''})`"></span>
            </span>
        </div>
        <div class="sb-actions">
            <a x-show="isOpen" :href="`${window.APP_URL}/public/ruang_sesi.php?booking_id=${sess?.id}`" class="btn sm"
               x-text="sess?.mode_layanan === 'tatap_muka' ? 'Buka chat lokasi' : 'Masuk ruang sesi'"></a>
            <a :href="`${window.APP_URL}/public/eticket.php?booking_id=${sess?.id}`" class="btn ghost sm">E-Ticket</a>
            <button type="button" class="sb-close" aria-label="Sembunyikan pengingat" title="Sembunyikan sementara" @click="dismiss()">&times;</button>
        </div>
    </div>
</div>
<?php endif; ?>