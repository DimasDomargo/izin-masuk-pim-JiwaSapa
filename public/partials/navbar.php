<?php $currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php'); ?>
<div class="rolebar noprint">
    <div class="rolebar-inner">
        <div>
            <span>Zona Waktu: <strong>Asia/Jakarta (WIB)</strong> &bull; <span id="tgl-wib"><?= htmlspecialchars($tglWibLabel ?? date('d M Y'), ENT_QUOTES, 'UTF-8') ?></span></span>
        </div>
        <div class="role-pills">
            <button type="button" class="rpill" onclick="toggleTheme()">Mode Teduh</button>
        </div>
    </div>
</div>

<header class="noprint" @hashchange.window="here = location.pathname.split('/').pop() + location.hash"
        x-data="{
            here: location.pathname.split('/').pop() + location.hash,
            mobileOpen: false, notifOpen: false, notifs: [], unreadCount: 0,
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
        <a href="<?= $appUrl ?>/public/index.php" class="logo">
            <svg width="38" height="38" viewBox="0 0 40 40" role="img" aria-label="Logo JiwaSapa">
                <defs><clipPath id="lc"><circle cx="25" cy="16" r="13"/></clipPath></defs>
                <circle cx="15" cy="24" r="13" fill="#b8e4e6"/>
                <circle cx="25" cy="16" r="13" fill="#1f7a83"/>
                <circle cx="15" cy="24" r="13" fill="#ffffff" fill-opacity="0.92" clip-path="url(#lc)"/>
                <path d="M16.5 20.5q3.5 3.8 7 0" fill="none" stroke="#d97757" stroke-width="2" stroke-linecap="round"/>
            </svg>
            <span>Jiwa<b>Sapa</b></span>
        </a>

        <nav class="desktop-nav">
            <template x-for="m in jiwaMenu($store.auth.user?.role)" :key="m[0]"><a :href="window.APP_URL + '/public/' + m[0]" :class="here === m[0] && 'on'" x-text="m[1]"></a></template>
        </nav>

        <div class="header-right">
            <template x-if="!$store.auth.user">
                <button type="button" class="btn ghost sm" @click="$store.auth.openModal('login')">Masuk / Daftar</button>
            </template>
            <template x-if="$store.auth.user">
                <div style="display:flex;align-items:center;gap:.45rem">
                    <div style="position:relative">
                        <button type="button" class="icon-btn" @click="notifOpen = !notifOpen; if (notifOpen) loadNotifs();" aria-label="Notifikasi">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            <span x-show="unreadCount > 0" x-text="unreadCount > 9 ? '9+' : unreadCount" class="badge-dot"></span>
                        </button>
                        <template x-teleport="body"><div class="ov" :class="notifOpen && 'on'" x-show="notifOpen" x-cloak @click.self="notifOpen = false" @keydown.escape.window="notifOpen = false"><div class="modal">
                            <button type="button" class="x" @click="notifOpen = false">&times;</button>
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
                    <a href="<?= $appUrl ?>/public/profil.php" class="btn ghost sm" x-text="'Halo, ' + ($store.auth.user.nama || '').split(' ')[0]"></a>
                    <button type="button" class="rpill" @click="$store.auth.logout()">Keluar</button>
                </div>
            </template>
            <button type="button" class="icon-btn mobile-menu-btn" @click="mobileOpen = !mobileOpen" aria-label="Menu">
                <i data-lucide="menu" style="width:18px;height:18px"></i>
            </button>
        </div>
    </div>

    <div x-show="mobileOpen" x-cloak class="mobile-nav">
        <template x-for="m in jiwaMenu($store.auth.user?.role)" :key="m[0]"><a :href="window.APP_URL + '/public/' + m[0]" :class="here === m[0] && 'on'" x-text="m[1]"></a></template>
    </div>
</header>