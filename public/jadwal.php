<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/timezone.php';

$psikologIdParam = (int) ($_GET['psikolog_id'] ?? 0);
$userRole        = (string) ($_SESSION['user']['role'] ?? '');
if ($userRole === 'admin') {
    header('Location: admin.php');
    exit;
}
if ($psikologIdParam > 0 && $userRole === 'psikolog') {
    header('Location: jadwal.php');
    exit;
}
if ($psikologIdParam <= 0 && !in_array($userRole, ['pasien', 'psikolog'], true)) {
    header('Location: katalog.php');
    exit;
}

$pageTitle = 'JiwaSapa — Jadwal & Matriks 28 Hari';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/navbar.php';

$userIdSess  = (int) ($_SESSION['user']['id'] ?? 0);
$initSlots   = null;
$initAgenda  = [];
$initKatalog = [];
if ($psikologIdParam > 0) {
    $initSlots = ssrPsikologSlots($psikologIdParam, $_SESSION['user'] ?? null);
} elseif ($userRole === 'psikolog') {
    $initSlots  = ssrPsikologSlots($userIdSess, $_SESSION['user'] ?? null);
    $initAgenda = ssrAgendaItems($userIdSess, 'psikolog');
} elseif ($userRole === 'pasien') {
    $initAgenda  = ssrAgendaItems($userIdSess, 'pasien');
    $initKatalog = ssrKatalogItems();
    if (!empty($initKatalog[0]['psikolog_id'])) {
        $initSlots = ssrPsikologSlots((int) $initKatalog[0]['psikolog_id'], $_SESSION['user'] ?? null);
    }
}
echo renderSsrPageData(['slotsData' => $initSlots, 'agenda' => $initAgenda, 'katalog' => $initKatalog]);
?>
<main id="main-content" class="view-anim" @hashchange.window="psiTab = location.hash.slice(1) || 'matriks'"
      x-data="{
        role: <?= htmlspecialchars((string) json_encode($userRole), ENT_QUOTES, 'UTF-8') ?>,
        psikologIdParam: <?= $psikologIdParam ?>,
        weekTab: 0,
        hours: [7,8,9,10,11,12,13,14,15,16,17,18,19,20],
        days28: [],
        psiInfo: null,
        slotsMap: {},
        agenda: [],
        ulasan: [],
        psiTab: location.hash.slice(1) || 'matriks',
        get nearest() {
            const now = Date.now();
            return this.agenda
                .filter(b => b.status === 'paid' && new Date(b.waktu_selesai.replace(' ', 'T') + '+07:00').getTime() > now)
                .sort((a, b) => new Date(a.waktu_mulai.replace(' ', 'T') + '+07:00').getTime() - new Date(b.waktu_mulai.replace(' ', 'T') + '+07:00').getTime())[0] || null;
        },
        get income() { return this.agenda.filter(b => ['paid','completed','cancelled_no_refund'].includes(b.status)); },
        hasStarted(b) {
            return new Date(b.waktu_mulai.replace(' ', 'T') + '+07:00').getTime() <= Date.now();
        },
        isPastSlot(iso, h) {
            return new Date(`${iso}T${this.fmtH(h)}:00+07:00`).getTime() <= Date.now();
        },
        goPsiTab(t) {
            this.psiTab = t;
            const targetHash = t === 'matriks' ? '' : ('#' + t);
            history.replaceState(null, '', location.pathname + targetHash);
            window.dispatchEvent(new HashChangeEvent('hashchange'));
        },
        label(b) {
            if (b.status === 'cancelled_refund') return 'Dibatalkan Psikolog (Refund 100%)';
            if (b.status === 'cancelled_no_refund') return 'Dibatalkan Pasien (0% Refund)';
            if (b.status.startsWith('cancelled')) return 'Dibatalkan';
            if (b.status === 'completed') return 'Selesai';
            if (b.status === 'pending') return 'Menunggu bayar';
            if (b.status === 'paid' && this.hasStarted(b)) return 'Sedang berlangsung';
            return b.is_rescheduled == 1 ? 'Dijadwal ulang' : 'Aktif';
        },
        pill(b) { return b.status.startsWith('cancelled') ? 'cancel' : b.status === 'completed' ? 'done' : b.is_rescheduled == 1 ? 'resched' : 'active'; },
        booked(iso, h) { const s = this.slotsMap[`${iso}_${this.fmtH(h)}`]; return s && s.status === 'booked' ? s.booking_id : null; },
        covered(iso, h) { return !!this.booked(iso, h) && this.booked(iso, h - 1) === this.booked(iso, h); },
        span(iso, h) { let n = 1; while (this.booked(iso, h) && this.booked(iso, h + n) === this.booked(iso, h)) n++; return n; },
        loading: !window.JIWA_PAGE_DATA,

        // State Booking / Reschedule / Quick-Book Kalender
        katalogList: (window.JIWA_PAGE_DATA && window.JIWA_PAGE_DATA.katalog) || [],
        slotsCache: {},
        quickOpen: false,
        quickPsiId: 0,
        quickLoadingSlots: false,
        bookingSubmitting: false,
        mode: 'chat',
        durasi: 1,
        selTanggal: '',
        selJam: '',
        payModal: null, // { booking_id, midtrans_order_id, total_harga, metode }
        reschedBooking: null,
        reviewBooking: null,
        reviewRating: 5,
        reviewKomentar: '',
        evalBooking: null,
        evalText: '',
        sendingEval: false,

        buildDays(startIso) {
            const HARI = ['Min','Sen','Sel','Rab','Kam','Jum','Sab'];
            const BLN  = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
            const out = [];
            const base = new Date(startIso + 'T00:00:00');
            for (let i = 0; i < 28; i++) {
                const d = new Date(base.getTime() + i * 86400000);
                const iso = `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
                out.push({ iso, dayShort: HARI[d.getDay()], dayNum: d.getDate(), month: BLN[d.getMonth()] });
            }
            this.days28 = out;
        },
        get weekDays() { return this.days28.slice(this.weekTab * 7, this.weekTab * 7 + 7); },
        fmtH(h) { return String(h).padStart(2,'0') + ':00'; },
        fmtRange(h, dur) { return `${this.fmtH(h)}–${this.fmtH(h + Number(dur || 1))}`; },

        applySlotsPayload(data) {
            if (!data) return;
            this.psiInfo = data.psikolog;
            this.ulasan = data.ulasan || [];
            this.buildDays(data.start_date);
            const map = {};
            (data.slots || []).forEach(s => { map[`${s.tanggal}_${s.jam}`] = s; });
            this.slotsMap = map;
            if (data.psikolog?.psikolog_id) {
                this.slotsCache[Number(data.psikolog.psikolog_id)] = data;
            }
            for (const m of ['chat','audio','video','tatap_muka']) {
                if (Number(this.psiInfo['tarif_' + m]) > 0) { this.mode = m; break; }
            }
        },
        init() {
            this.buildDays(window.JIWASAPA_CONFIG.baseDateIso);
            const boot = window.JIWA_PAGE_DATA;
            if (boot) {
                if (boot.slotsData) {
                    this.applySlotsPayload(boot.slotsData);
                    this.quickPsiId = Number(boot.slotsData.psikolog?.psikolog_id || 0);
                }
                if (Array.isArray(boot.agenda)) this.agenda = boot.agenda;
                this.loading = false;
                return;
            }
            this.loadInitialFallback();
        },
        async loadInitialFallback() {
            if (this.psikologIdParam > 0) {
                await this.loadPsikologSlots(this.psikologIdParam);
            } else if (this.role === 'psikolog') {
                await this.loadPsikologSlots(0);
                await this.loadAgenda();
            } else {
                await this.loadAgenda();
            }
            this.loading = false;
        },

        async loadPsikologSlots(pid) {
            const q = pid > 0 ? `?psikolog_id=${pid}` : '';
            const res = await JiwaApi.get('psikolog/jadwal.php' + q);
            if (res.success && res.data) {
                this.applySlotsPayload(res.data);
            }
        },
        async loadAgenda() {
            const res = await JiwaApi.get('booking/agenda.php');
            if (res.success) this.agenda = res.data.items || [];
        },
        tarifMode() {
            if (!this.psiInfo) return 0;
            return Number(this.psiInfo['tarif_' + this.mode] || 0);
        },
        inPick(iso, h, dur) {
            return this.selTanggal === iso && this.selJam !== '' && h >= parseInt(this.selJam) && h < parseInt(this.selJam) + dur;
        },
        canPick(iso, h, dur) {
            if (h + dur > 21) return false;
            const slotTs = new Date(`${iso}T${this.fmtH(h)}:00+07:00`).getTime();
            if (slotTs < Date.now() + 30 * 60000) return false;
            for (let i = 0; i < dur; i++) {
                const s = this.slotsMap[`${iso}_${this.fmtH(h + i)}`];
                if (!s || s.status !== 'available') return false;
            }
            return true;
        },
        hasAnySlotOnDay(iso, dur) {
            return this.hours.some(h => this.canPick(iso, h, dur));
        },
        async openQuickBook(iso) {
            this.selTanggal = iso || (this.days28[0]?.iso || window.JIWASAPA_CONFIG.baseDateIso);
            this.selJam = '';
            this.durasi = 1;
            const targetPid = Number(this.quickPsiId || this.katalogList[0]?.psikolog_id || 0);
            if (targetPid > 0 && this.slotsCache[targetPid]) {
                this.applySlotsPayload(this.slotsCache[targetPid]);
                this.quickPsiId = targetPid;
            }
            this.quickOpen = true;
            if (!this.katalogList.length) {
                const kr = await JiwaApi.get('psikolog/katalog.php');
                if (kr.success) this.katalogList = kr.data.psikolog || [];
            }
            const nextPid = Number(this.quickPsiId || this.katalogList[0]?.psikolog_id || 0);
            if (nextPid > 0 && !this.slotsCache[nextPid]) {
                await this.selectQuickPsikolog(nextPid);
            }
        },
        async selectQuickPsikolog(pid) {
            const numId = Number(pid);
            this.quickPsiId = numId;
            this.selJam = '';
            // Gunakan cache memori bila tersedia agar instan 0 ms tanpa loading flash
            if (this.slotsCache[numId]) {
                this.applySlotsPayload(this.slotsCache[numId]);
                if (this.durasi === 3 && Number(this.psiInfo?.izinkan_3_jam) !== 1) {
                    this.durasi = 2;
                }
                this.quickLoadingSlots = false;
                return;
            }
            this.quickLoadingSlots = true;
            try {
                await this.loadPsikologSlots(numId);
                if (this.durasi === 3 && Number(this.psiInfo?.izinkan_3_jam) !== 1) {
                    this.durasi = 2;
                }
            } finally {
                this.quickLoadingSlots = false;
            }
        },
        async submitBooking() {
            $store.auth.requireAuth(async () => {
                if (!this.psiInfo || !this.selTanggal || !this.selJam) { showToast('Pilih psikolog dan slot jam terlebih dahulu.'); return; }
                this.bookingSubmitting = true;
                try {
                    const res = await JiwaApi.post('booking/create.php', {
                        psikolog_id: Number(this.psiInfo.psikolog_id),
                        mode_layanan: this.mode,
                        tanggal_sesi: this.selTanggal,
                        jam_mulai: this.selJam,
                        durasi_jam: Number(this.durasi)
                    });
                    if (!res.success) { Swal.fire('Tidak Dapat Memesan', res.message, 'warning'); return; }
                    const tok = await JiwaApi.post('payment/snap_token.php', { booking_id: res.data.booking_id });
                    if (!tok.success) { Swal.fire('Kendala Pembayaran', tok.message, 'error'); return; }
                    this.quickOpen = false;
                    if (tok.data.simulation_mode) {
                        this.payModal = { booking_id: res.data.booking_id, midtrans_order_id: tok.data.midtrans_order_id, total_harga: tok.data.total_harga, metode: 'QRIS (Simulasi Lokal)' };
                    } else {
                        this.openMidtransSnap(tok.data.snap_token, tok.data.client_key, res.data.booking_id, tok.data.snap_js_url);
                    }
                } finally {
                    this.bookingSubmitting = false;
                }
            }, ['pasien']);
        },
        openMidtransSnap(snapToken, clientKey, bookingId, snapJs) {
            const run = () => {
                window.snap.pay(snapToken, {
                    onSuccess: async () => {
                        await JiwaApi.get(`payment/cek_status.php?booking_id=${bookingId}`);
                        window.location.href = `${window.APP_URL}/public/eticket.php?booking_id=${bookingId}`;
                    },
                    onPending: () => { showToast('Menunggu pembayaran diselesaikan.'); },
                    onClose: async () => {
                        await JiwaApi.post('payment/cancel_draft.php', { booking_id: bookingId });
                        const pid = this.psikologIdParam || this.quickPsiId;
                        if (pid > 0) await this.loadPsikologSlots(pid);
                        if (this.psikologIdParam === 0) await this.loadAgenda();
                        showToast('Pembayaran ditutup, draf dilepas.');
                    }
                });
            };
            if (window.snap) { run(); return; }
            const sc = document.createElement('script');
            sc.src = snapJs || 'https://app.sandbox.midtrans.com/snap/snap.js';
            sc.setAttribute('data-client-key', clientKey);
            sc.onload = run;
            document.head.appendChild(sc);
        },
        async confirmSimPay() {
            const res = await JiwaApi.post('payment/simulate_pay.php', {
                booking_id: this.payModal.booking_id,
                metode_pembayaran: this.payModal.metode
            });
            if (res.success) {
                window.location.href = `${window.APP_URL}/public/eticket.php?booking_id=${this.payModal.booking_id}`;
            } else {
                Swal.fire('Gagal', res.message, 'error');
            }
        },
        async cancelDraftPay() {
            if (this.payModal) {
                await JiwaApi.post('payment/cancel_draft.php', { booking_id: this.payModal.booking_id });
                this.payModal = null;
                const pid = this.psikologIdParam || this.quickPsiId;
                if (pid > 0) await this.loadPsikologSlots(pid);
                if (this.psikologIdParam === 0) await this.loadAgenda();
                showToast('Draf pesanan dibatalkan dan slot dilepas.');
            }
        },
        async cancelPasien(b) {
            const cf = await jiwaConfirm({
                title: 'Batalkan Sesi (0% Refund)?',
                html: `Pembatalan oleh pasien bersifat <b>hangus tanpa pengembalian dana (0% refund)</b>.<br>Pertimbangkan gunakan <b>Reschedule</b> gratis.`,
                confirmText: 'Ya, batalkan (0% refund)',
                danger: true
            });
            if (!cf.isConfirmed) return;
            const res = await JiwaApi.post('booking/cancel_pasien.php', { booking_id: b.id });
            if (res.success) { showToast(res.message); await this.loadAgenda(); }
            else Swal.fire('Gagal', res.message, 'error');
        },
        async openReschedule(b) {
            this.reschedBooking = b;
            this.selTanggal = '';
            this.selJam = '';
            this.weekTab = 0;
            await this.loadPsikologSlots(Number(b.psikolog_id));
        },
        async submitReschedule() {
            if (!this.selTanggal || !this.selJam) { showToast('Pilih slot pengganti terlebih dahulu.'); return; }
            const res = await JiwaApi.post('booking/reschedule.php', {
                booking_id: this.reschedBooking.id,
                tanggal_sesi: this.selTanggal,
                jam_mulai: this.selJam
            });
            if (res.success) {
                this.reschedBooking = null;
                showToast(res.message);
                await this.loadAgenda();
            } else {
                Swal.fire('Gagal Reschedule', res.message, 'error');
            }
        },
        async submitReview() {
            const res = await JiwaApi.post('ulasan/create.php', {
                booking_id: this.reviewBooking.id,
                rating: Number(this.reviewRating),
                komentar: this.reviewKomentar
            });
            if (res.success) {
                this.reviewBooking = null;
                showToast(res.message);
                await this.loadAgenda();
            } else Swal.fire('Gagal', res.message, 'error');
        },

        // Khusus Psikolog
        async togglePsiSlot(iso, h) {
            if (this.isPastSlot(iso, h)) { showToast('Slot jam yang sudah lewat tidak dapat diubah.'); return; }
            const res = await JiwaApi.post('psikolog/jadwal_toggle.php', { tanggal: iso, jam: this.fmtH(h) });
            if (res.success) { showToast(res.message); await this.loadPsikologSlots(0); }
            else showToast(res.message);
        },
        async copyWeek1() {
            const res = await JiwaApi.post('psikolog/jadwal_toggle.php', { action: 'copy_week1' });
            if (res.success) { showToast(res.message); await this.loadPsikologSlots(0); }
        },
        async cancelPsikolog(b) {
            const cf = await jiwaConfirm({
                title: 'Batalkan Sesi & Refund 100%?',
                text: `Pesanan ${b.kode_booking} akan dibatalkan dengan pengembalian dana penuh (100% refund) ke pasien, email pemberitahuan dikirim, dan slot dikunci.`,
                confirmText: 'Ya, batal & refund 100%',
                danger: true
            });
            if (!cf.isConfirmed) return;
            const res = await JiwaApi.post('booking/cancel_psikolog.php', { booking_id: b.id });
            if (res.success) { showToast(res.message); await this.loadPsikologSlots(0); await this.loadAgenda(); }
            else Swal.fire('Gagal', res.message, 'error');
        },
        async sendEvaluasi() {
            if (!this.evalText.trim()) { showToast('Tulis isi evaluasi terlebih dahulu.'); return; }
            this.sendingEval = true;
            try {
                const res = await JiwaApi.post('session/send_evaluasi.php', { booking_id: this.evalBooking.id, ringkasan: this.evalText });
                if (res.success) { this.evalBooking = null; this.evalText = ''; showToast(res.message); await this.loadAgenda(); }
                else Swal.fire('Gagal', res.message, 'error');
            } finally {
                this.sendingEval = false;
            }
        }
      }">

    <div x-show="loading" x-cloak class="skel-card" style="min-height:420px" aria-hidden="true"></div>

    <!-- MODE 1: PEMESANAN PSIKOLOG (?psikolog_id=...) -->
    <template x-if="!loading && psikologIdParam > 0 && psiInfo">
        <div>
            <a href="<?= $appUrl ?>/public/katalog.php" class="small" style="font-weight:700;color:var(--pri2)">&larr; Kembali ke katalog psikolog</a>
            <div class="psi-hero-card">
                <div class="ava xl" :style="psiPhotoUrl(psiInfo.psikolog_id, psiInfo.photo_url) ? '' : ('background:' + psiAvatarColor(psiInfo.psikolog_id))">
                    <template x-if="psiPhotoUrl(psiInfo.psikolog_id, psiInfo.photo_url)">
                        <img :src="psiPhotoUrl(psiInfo.psikolog_id, psiInfo.photo_url)" :alt="'Foto ' + psiInfo.nama" width="112" height="112">
                    </template>
                    <span x-show="!psiPhotoUrl(psiInfo.psikolog_id, psiInfo.photo_url)" x-text="(psiInfo.nama || 'P').charAt(0).toUpperCase()"></span>
                </div>
                <div style="flex:1;min-width:0">
                    <div style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;margin-bottom:.2rem">
                        <h2 style="margin:0;font-size:1.48rem" x-text="psiInfo.nama"></h2>
                        <span class="tag" style="margin:0" x-text="Number(psiInfo.izinkan_3_jam) === 1 ? 'Durasi 1–3 jam' : 'Durasi 1–2 jam'"></span>
                    </div>
                    <p style="margin:0 0 .35rem;font-weight:600;color:var(--pri2);font-size:.9rem" x-text="psiInfo.spesialisasi"></p>
                    <p class="note" style="margin:0;max-width:68ch" x-show="psiInfo.bio" x-text="psiInfo.bio"></p>
                    <p class="small" style="margin:.35rem 0 0" x-show="psiInfo.alamat_praktik" x-text="'Lokasi tatap muka: ' + psiInfo.alamat_praktik"></p>
                </div>
            </div>

            <div class="card" style="margin-bottom:1.2rem">
                <div class="grid-2">
                    <div>
                        <label class="lbl">1. Pilih mode layanan</label>
                        <div class="chips" style="margin-bottom:.6rem">
                            <template x-for="m in ['chat','audio','video','tatap_muka']" :key="m">
                                <button type="button" class="chip" x-show="Number(psiInfo['tarif_'+m]) > 0"
                                        :class="mode === m ? 'on' : ''"
                                        @click="mode = m; selTanggal = ''; selJam = ''"
                                        x-text="MODES_META[m].label + ' (' + rp(psiInfo['tarif_'+m]) + '/jam)'"></button>
                            </template>
                        </div>
                    </div>
                    <div>
                        <label class="lbl">2. Pilih durasi sesi</label>
                        <div class="chips" style="margin-bottom:.6rem">
                            <button type="button" class="chip" :class="durasi === 1 ? 'on' : ''" @click="durasi = 1; selTanggal=''; selJam=''">1 jam</button>
                            <button type="button" class="chip" :class="durasi === 2 ? 'on' : ''" @click="durasi = 2; selTanggal=''; selJam=''">2 jam</button>
                            <button type="button" class="chip" x-show="Number(psiInfo.izinkan_3_jam) === 1" :class="durasi === 3 ? 'on' : ''" @click="durasi = 3; selTanggal=''; selJam=''">3 jam</button>
                        </div>
                    </div>
                </div>

                <label class="lbl">3. Pilih jam sesi pada jadwal 4 minggu ke depan (jam praktik 07:00–21:00 WIB)</label>
                <div class="chips">
                    <template x-for="w in [0,1,2,3]" :key="w">
                        <button type="button" class="chip" :class="weekTab === w ? 'on' : ''" @click="weekTab = w"
                                x-text="'Minggu ' + (w+1) + ' (' + days28[w*7].dayNum + ' ' + days28[w*7].month + '–' + days28[w*7+6].dayNum + ' ' + days28[w*7+6].month + ')'"></button>
                    </template>
                </div>

                <div class="matrix-wrap">
                    <table class="matrix matrix-slim">
                        <thead>
                            <tr>
                                <th>Jam WIB</th>
                                <template x-for="d in weekDays" :key="d.iso">
                                    <th><span x-text="d.dayShort"></span><br><span class="small" x-text="d.dayNum + ' ' + d.month"></span></th>
                                </template>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="h in hours" :key="h">
                                <tr>
                                    <td class="hour-col" x-text="fmtH(h) + '–' + fmtH(h+1)"></td>
                                    <template x-for="d in weekDays" :key="d.iso + '_' + h">
                                        <td>
                                            <button type="button" class="mslot"
                                                    :disabled="!canPick(d.iso, h, durasi)"
                                                    :class="selTanggal === d.iso && selJam === fmtH(h) || inPick(d.iso, h, durasi) ? 'picked' : (canPick(d.iso, h, durasi) ? 'avail' : 'off')"
                                                    @click="selTanggal = d.iso; selJam = fmtH(h)"
                                                    x-text="selTanggal === d.iso && selJam === fmtH(h) ? 'Mulai' : (inPick(d.iso, h, durasi) ? '+' + (h - parseInt(selJam)) + 'j' : (canPick(d.iso, h, durasi) ? 'Tersedia' : 'Tutup'))"></button>
                                        </td>
                                    </template>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;margin-top:1.1rem;padding-top:1rem;border-top:1px solid var(--line)">
                    <div>
                        <p class="small" style="margin:0">Ringkasan pesanan:</p>
                        <strong x-text="selTanggal ? `${selTanggal} · ${selJam} WIB (${durasi} jam ${MODES_META[mode].label})` : 'Belum ada slot dipilih'"></strong>
                        <p style="margin:.2rem 0 0;font-size:1.1rem;font-weight:800;color:var(--pri)" x-text="'Total: ' + rp(tarifMode() * durasi)"></p>
                    </div>
                    <button type="button" class="btn" @click="submitBooking()" :disabled="!selTanggal || bookingSubmitting" x-text="bookingSubmitting ? 'Memproses...' : 'Lanjut ke pembayaran'"></button>
                </div>
                <div x-show="ulasan.length" style="margin-top:1.2rem;padding-top:.9rem;border-top:1px solid var(--line)">
                    <strong class="small" style="display:block;margin-bottom:.4rem">Cerita dari pasien sebelumnya:</strong>
                    <template x-for="(u, i) in ulasan" :key="i"><div class="small" style="margin-bottom:.35rem" x-text="`★ ${u.rating}/5 · ${u.inisial}.: ${u.komentar || ''}`"></div></template>
                </div>
            </div>
        </div>
    </template>

    <!-- MODE 2: AGENDA PASIEN -->
    <template x-if="!loading && psikologIdParam === 0 && role === 'pasien'">
        <div>
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.8rem;margin-bottom:1.1rem">
                <div>
                    <h2 style="margin-bottom:.2rem">Jadwal saya</h2>
                    <p class="note" style="margin:0">Kelola sesi aktif, cetak E-Ticket PDF, reschedule gratis (&ge; 30 menit sebelum sesi), atau beri ulasan.</p>
                </div>
                <div style="display:flex;gap:.45rem;flex-wrap:wrap">
                    <button type="button" class="btn sm" @click="openQuickBook(days28[0]?.iso)">+ Pesan cepat</button>
                    <a href="<?= $appUrl ?>/public/katalog.php" class="btn ghost sm">Katalog psikolog</a>
                </div>
            </div>

            <template x-if="nearest">
                <div class="card" style="background:var(--soft);border-color:var(--pri);margin-bottom:1.5rem">
                    <span class="tag">Sesi terdekat</span> <span class="tag amber" x-show="nearest.is_rescheduled == 1">Dijadwal ulang</span>
                    <h3 style="margin-top:.3rem" x-text="MODES_META[nearest.mode_layanan].label + ' bersama ' + nearest.psikolog_nama"></h3>
                    <p class="note" x-text="`${nearest.tanggal_sesi} · ${nearest.jam_mulai.slice(0,5)} WIB (${nearest.durasi_jam} jam)` + (nearest.mode_layanan === 'tatap_muka' ? ' · Lokasi: ' + nearest.alamat_praktik : '')"></p>
                    <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                        <a class="btn sm" :href="`${window.APP_URL}/public/ruang_sesi.php?booking_id=${nearest.id}`" x-text="nearest.mode_layanan === 'tatap_muka' ? 'Chat koordinasi lokasi' : 'Masuk ruang sesi'"></a>
                        <a class="btn ghost sm" :href="`${window.APP_URL}/public/eticket.php?booking_id=${nearest.id}`">E-Ticket / PDF</a>
                        <button type="button" class="btn ghost sm" x-show="nearest.is_rescheduled == 0 && !hasStarted(nearest)" @click="openReschedule(nearest)">Reschedule</button>
                        <button type="button" class="btn warm sm" x-show="!hasStarted(nearest)" @click="cancelPasien(nearest)">Batalkan</button>
                    </div>
                </div>
            </template>
            <div class="card" style="margin-bottom:1.5rem">
                <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:.5rem;margin-bottom:.35rem">
                    <h3 style="margin:0">Kalender agenda 4 minggu</h3>
                    <span class="small">Klik sel tanggal mana saja untuk <strong>memesan sesi langsung</strong></span>
                </div>
                <div style="display:flex;gap:.6rem;flex-wrap:wrap;margin-bottom:.8rem"><span class="tag">Aktif</span><span class="tag amber">Dijadwal ulang</span><span class="tag mut">Selesai</span><span class="tag warn">Dibatalkan</span></div>
                <div style="overflow-x:auto">
                    <div class="cal-grid">
                        <template x-for="d in days28" :key="d.iso">
                            <div class="cal-cell can-book"
                                 :class="d.iso === window.JIWASAPA_CONFIG.baseDateIso && 'today'"
                                 @click="openQuickBook(d.iso)"
                                 title="Klik untuk memesan sesi pada tanggal ini">
                                <div class="cal-cell-head">
                                    <span class="small" style="font-weight:700" x-text="`${d.dayShort}, ${d.dayNum} ${d.month}`"></span>
                                    <span class="cal-add-hint">+ Pesan</span>
                                </div>
                                <template x-for="b in agenda.filter(x => x.tanggal_sesi === d.iso)" :key="b.id">
                                    <a class="cal-pill" :class="pill(b)" style="display:block" @click.stop :href="`${window.APP_URL}/public/eticket.php?booking_id=${b.id}`" x-text="b.jam_mulai.slice(0,5) + ' · ' + b.psikolog_nama.split(' ')[0]"></a>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <div x-show="agenda.length === 0" class="card"><p class="note" style="margin:0">Belum ada sesi konseling. Mulai dengan memilih psikolog di katalog.</p></div>
            <div class="grid">
                <template x-for="b in agenda" :key="b.id">
                    <div class="card">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.4rem">
                            <strong class="small" x-text="b.kode_booking"></strong>
                            <span class="tag" :class="b.status.startsWith('cancelled') ? 'warn' : (b.status === 'completed' ? 'mut' : (b.is_rescheduled == 1 ? 'amber' : ''))"
                                  x-text="label(b)"></span>
                        </div>
                        <h3 x-text="b.psikolog_nama"></h3>
                        <p class="note" x-text="`${MODES_META[b.mode_layanan].label} (${b.durasi_jam} jam) · ${b.tanggal_sesi} ${b.jam_mulai.slice(0,5)} WIB · ${rp(b.total_harga)}`"></p>
                        <div style="display:flex;gap:.4rem;flex-wrap:wrap">
                            <a :href="`${window.APP_URL}/public/eticket.php?booking_id=${b.id}`" class="btn ghost sm">E-Ticket</a>
                            <a x-show="b.status === 'paid'" :href="`${window.APP_URL}/public/ruang_sesi.php?booking_id=${b.id}`" class="btn sm" x-text="b.mode_layanan === 'tatap_muka' ? 'Chat lokasi' : 'Ruang sesi'"></a>
                            <button type="button" x-show="b.status === 'paid' && b.is_rescheduled == 0 && !hasStarted(b)" @click="openReschedule(b)" class="btn ghost sm">Reschedule</button>
                            <button type="button" x-show="b.status === 'paid' && !hasStarted(b)" @click="cancelPasien(b)" class="btn warn sm">Batalkan</button>
                            <button type="button" x-show="b.status === 'completed' && !b.ulasan_id" @click="reviewBooking = b; reviewRating = 5; reviewKomentar = ''" class="btn warm sm">Beri ulasan</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </template>

    <!-- MODE 3: PORTAL PSIKOLOG (MATRIKS 4 MINGGU, SESI & EVALUASI, PENDAPATAN) -->
    <template x-if="!loading && psikologIdParam === 0 && role === 'psikolog'">
        <div>
            <!-- Header Ringkasan Portal Psikolog -->
            <div class="card" style="margin-bottom:1.1rem;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem">
                <div style="display:flex;align-items:center;gap:.9rem">
                    <div class="ava lg" :style="psiPhotoUrl(psiInfo?.psikolog_id, psiInfo?.photo_url) ? '' : ('background:' + psiAvatarColor(psiInfo?.psikolog_id))">
                        <template x-if="psiInfo && psiPhotoUrl(psiInfo.psikolog_id, psiInfo.photo_url)">
                            <img :src="psiPhotoUrl(psiInfo.psikolog_id, psiInfo.photo_url)" :alt="'Foto ' + (psiInfo.nama || '')" width="68" height="68">
                        </template>
                        <span x-show="!psiInfo || !psiPhotoUrl(psiInfo.psikolog_id, psiInfo.photo_url)" x-text="((psiInfo?.nama || $store.auth.user?.nama || 'P')).charAt(0).toUpperCase()"></span>
                    </div>
                    <div>
                        <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap">
                            <h2 style="margin:0;font-size:1.38rem" x-text="psiInfo?.nama || $store.auth.user?.nama || 'Portal Psikolog'"></h2>
                            <span class="tag" style="margin:0" :class="Number(psiInfo?.is_profile_complete) === 1 ? '' : 'amber'"
                                  x-text="Number(psiInfo?.is_profile_complete) === 1 ? 'Tayang di Katalog' : 'Profil Belum Lengkap'"></span>
                        </div>
                        <p class="note" style="margin:.18rem 0 0" x-text="psiInfo?.spesialisasi || 'Lengkapi spesialisasi dan tarif praktik di menu Profil.'"></p>
                    </div>
                </div>
                <div style="display:flex;gap:.55rem;flex-wrap:wrap;align-items:center">
                    <span class="tag mut" style="margin:0" x-text="'Sesi aktif: ' + agenda.filter(b => b.status === 'paid').length"></span>
                    <span class="tag amber" style="margin:0" x-show="agenda.filter(b => b.status === 'completed' && b.evaluasi_terkirim == 0).length > 0"
                          x-text="'Perlu evaluasi: ' + agenda.filter(b => b.status === 'completed' && b.evaluasi_terkirim == 0).length"></span>
                    <span class="tag" style="margin:0" x-text="rp(income.reduce((a, b) => a + Number(b.total_harga), 0))"></span>
                    <a href="<?= $appUrl ?>/public/profil.php" class="btn ghost sm">Ubah Profil &amp; Foto</a>
                </div>
            </div>

            <div x-show="psiInfo && Number(psiInfo.is_profile_complete) !== 1" class="alert amber" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.8rem">
                <div>
                    <strong>Profil praktik Anda belum tayang di katalog pasien.</strong><br>
                    <span class="small">Lengkapi spesialisasi, bio singkat, dan minimal 1 tarif layanan agar pasien dapat memesan jadwal Anda.</span>
                </div>
                <a href="<?= $appUrl ?>/public/profil.php" class="btn sm">Lengkapi Profil &amp; Tarif</a>
            </div>

            <template x-if="nearest && psiTab !== 'pendapatan'">
                <div class="card" style="background:var(--soft);border-color:var(--pri);margin-bottom:1.35rem">
                    <span class="tag" x-text="hasStarted(nearest) ? 'Sedang berlangsung' : 'Sesi terdekat'"></span>
                    <span class="tag amber" x-show="nearest.is_rescheduled == 1">Dijadwal ulang</span>
                    <h3 style="margin-top:.3rem" x-text="MODES_META[nearest.mode_layanan].label + ' bersama pasien ' + nearest.pasien_nama"></h3>
                    <p class="note" x-text="`${nearest.kode_booking} · ${nearest.tanggal_sesi} · ${nearest.jam_mulai.slice(0,5)} WIB (${nearest.durasi_jam} jam)`"></p>
                    <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                        <a class="btn sm" :href="`${window.APP_URL}/public/ruang_sesi.php?booking_id=${nearest.id}`" x-text="nearest.mode_layanan === 'tatap_muka' ? 'Buka chat koordinasi lokasi' : 'Masuk ruang konseling'"></a>
                        <a class="btn ghost sm" :href="`${window.APP_URL}/public/eticket.php?booking_id=${nearest.id}`">E-Ticket / PDF</a>
                        <button type="button" class="btn warn sm" x-show="!hasStarted(nearest)" @click="cancelPsikolog(nearest)">Batal (100% refund)</button>
                    </div>
                </div>
            </template>

            <!-- SUB-TAB: PENDAPATAN -->
            <div x-show="psiTab === 'pendapatan'">
                <h2 style="margin-bottom:.25rem">Rekap pendapatan praktik</h2>
                <p class="note">Mencakup sesi aktif/selesai serta kompensasi pembatalan mandiri oleh pasien (0% refund). Sesi yang dibatalkan psikolog (100% refund) otomatis dikeluarkan.</p>
                <div class="grid" style="margin-bottom:1.2rem">
                    <div class="card">
                        <span class="small">Total pendapatan terhitung</span>
                        <h2 style="margin:.2rem 0 0;color:var(--pri)" x-text="rp(income.reduce((a, b) => a + Number(b.total_harga), 0))"></h2>
                    </div>
                    <div class="card">
                        <span class="small">Sesi aktif &amp; selesai</span>
                        <h2 style="margin:.2rem 0 0" x-text="income.filter(b => b.status !== 'cancelled_no_refund').length + ' sesi'"></h2>
                    </div>
                    <div class="card">
                        <span class="small">Kompensasi batal pasien (0% refund)</span>
                        <h2 style="margin:.2rem 0 0;color:var(--accent)" x-text="income.filter(b => b.status === 'cancelled_no_refund').length + ' sesi'"></h2>
                    </div>
                </div>

                <div x-show="income.length === 0" class="card">
                    <p class="note" style="margin:0">Belum ada transaksi sesi lunas yang tercatat pada akun Anda.</p>
                </div>
                <div class="grid">
                    <template x-for="b in income" :key="b.id">
                        <div class="card">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:.4rem;margin-bottom:.35rem">
                                <strong class="small" x-text="b.kode_booking"></strong>
                                <span class="tag" :class="b.status === 'cancelled_no_refund' ? 'amber' : (b.status === 'completed' ? 'mut' : '')" x-text="label(b)"></span>
                            </div>
                            <strong x-text="b.pasien_nama"></strong>
                            <p class="note" style="margin:.25rem 0 .65rem" x-text="`${b.tanggal_sesi} · ${b.jam_mulai.slice(0,5)} WIB · ${MODES_META[b.mode_layanan].label} (${b.durasi_jam} jam)`"></p>
                            <div style="display:flex;justify-content:space-between;align-items:center;border-top:1px solid var(--line);padding-top:.55rem">
                                <strong style="color:var(--pri)" x-text="rp(b.total_harga)"></strong>
                                <a :href="`${window.APP_URL}/public/eticket.php?booking_id=${b.id}`" class="btn ghost sm">E-Ticket</a>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- SUB-TAB: MATRIKS 4 MINGGU -->
            <div x-show="psiTab === 'matriks'">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.8rem;margin-bottom:1rem">
                    <div>
                        <h2 style="margin-bottom:.2rem">Matriks jadwal 4 minggu</h2>
                        <p class="note" style="margin:0">Klik sel <strong>Tersedia/Tutup</strong> pada jam mendatang untuk membuka atau menutup jam praktik Anda.</p>
                    </div>
                    <button type="button" class="btn ghost sm" @click="copyWeek1()">Salin pola Minggu 1 ke Minggu 2–4</button>
                </div>

                <div class="chips">
                    <template x-for="w in [0,1,2,3]" :key="w">
                        <button type="button" class="chip" :class="weekTab === w ? 'on' : ''" @click="weekTab = w"
                                x-text="'Minggu ' + (w+1) + ' (' + days28[w*7].dayNum + ' ' + days28[w*7].month + '–' + days28[w*7+6].dayNum + ' ' + days28[w*7+6].month + ')'"></button>
                    </template>
                </div>

                <div class="matrix-wrap">
                    <table class="matrix matrix-slim">
                        <thead>
                            <tr>
                                <th>Jam WIB</th>
                                <template x-for="d in weekDays" :key="d.iso">
                                    <th><span x-text="d.dayShort"></span><br><span class="small" x-text="d.dayNum + ' ' + d.month"></span></th>
                                </template>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="h in hours" :key="h">
                                <tr>
                                    <td class="hour-col" x-text="fmtH(h) + '–' + fmtH(h+1)"></td>
                                    <template x-for="d in weekDays" :key="d.iso + '_' + h">
                                        <td x-show="!covered(d.iso, h)" :rowspan="span(d.iso, h)">
                                            <template x-if="slotsMap[`${d.iso}_${fmtH(h)}`]?.status === 'booked'">
                                                <a :href="`${window.APP_URL}/public/eticket.php?booking_id=${slotsMap[`${d.iso}_${fmtH(h)}`].booking_id}`" class="mslot booked" style="display:block">
                                                    <strong x-text="(slotsMap[`${d.iso}_${fmtH(h)}`].pasien_nama || 'Pasien').split(' ')[0]"></strong><br>
                                                    <span x-text="(MODES_META[slotsMap[`${d.iso}_${fmtH(h)}`].mode_layanan]?.label || slotsMap[`${d.iso}_${fmtH(h)}`].mode_layanan) + (slotsMap[`${d.iso}_${fmtH(h)}`].booking_status === 'completed' ? ' ✓' : '')"></span>
                                                </a>
                                            </template>
                                            <template x-if="slotsMap[`${d.iso}_${fmtH(h)}`]?.status !== 'booked'">
                                                <button type="button" class="mslot"
                                                        :disabled="isPastSlot(d.iso, h)"
                                                        :class="isPastSlot(d.iso, h) ? 'off' : (slotsMap[`${d.iso}_${fmtH(h)}`]?.status === 'available' ? 'avail' : 'off')"
                                                        :style="isPastSlot(d.iso, h) ? '' : 'cursor:pointer'"
                                                        @click="togglePsiSlot(d.iso, h)"
                                                        x-text="isPastSlot(d.iso, h) ? 'Lewat' : (slotsMap[`${d.iso}_${fmtH(h)}`]?.status === 'available' ? 'Tersedia' : 'Tutup')"></button>
                                            </template>
                                        </td>
                                    </template>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- SUB-TAB: DAFTAR SESI & EVALUASI GMAIL -->
            <div x-show="psiTab === 'sesi'">
                <h2 style="margin-bottom:.25rem">Daftar sesi &amp; evaluasi Gmail</h2>
                <p class="note">Masuk ke ruang sesi aktif atau kirim catatan evaluasi pasca-sesi langsung ke Gmail pasien (tanpa disimpan di database JiwaSapa).</p>

                <div x-show="agenda.length === 0" class="card">
                    <p class="note" style="margin:0">Belum ada riwayat atau jadwal sesi konseling yang masuk pada akun Anda.</p>
                </div>

                <div class="grid">
                    <template x-for="b in agenda" :key="b.id">
                        <div class="card">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:.4rem;margin-bottom:.35rem">
                                <strong class="small" x-text="b.kode_booking"></strong>
                                <span class="tag"
                                      :class="b.status.startsWith('cancelled') ? 'warn' : (b.status === 'completed' ? 'mut' : (b.is_rescheduled == 1 ? 'amber' : ''))"
                                      x-text="label(b)"></span>
                            </div>
                            <h3 x-text="b.pasien_nama"></h3>
                            <p class="note" x-text="`${MODES_META[b.mode_layanan].label} (${b.durasi_jam} jam) · ${b.tanggal_sesi} ${b.jam_mulai.slice(0,5)} WIB · ${rp(b.total_harga)}`"></p>
                            <div style="display:flex;gap:.4rem;flex-wrap:wrap">
                                <a :href="`${window.APP_URL}/public/eticket.php?booking_id=${b.id}`" class="btn ghost sm">E-Ticket</a>
                                <a x-show="b.status === 'paid'" :href="`${window.APP_URL}/public/ruang_sesi.php?booking_id=${b.id}`" class="btn sm" x-text="b.mode_layanan === 'tatap_muka' ? 'Chat lokasi' : 'Masuk ruang'"></a>
                                <button type="button" x-show="b.status === 'paid' && !hasStarted(b)" @click="cancelPsikolog(b)" class="btn warn sm">Batal (100% refund)</button>
                                <button type="button" x-show="b.status === 'completed' && b.evaluasi_terkirim == 0" @click="evalBooking = b; evalText = ''" class="btn warm sm">Kirim evaluasi Gmail</button>
                                <span x-show="b.status === 'paid' && hasStarted(b)" class="small">Evaluasi dibuka setelah sesi selesai</span>
                                <span x-show="b.evaluasi_terkirim == 1" class="tag">Evaluasi terkirim ✓</span>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </template>

    <!-- MODAL BOOKING CEPAT DARI KALENDER JADWAL SAYA -->
    <div class="ov on" x-show="quickOpen" x-cloak
         x-transition:enter="tr-enter" x-transition:enter-start="tr-modal-hidden" x-transition:enter-end="tr-shown"
         x-transition:leave="tr-leave" x-transition:leave-start="tr-shown" x-transition:leave-end="tr-modal-hidden"
         @click.self="quickOpen = false"
         @keydown.escape.window="if (quickOpen) quickOpen = false">
        <template x-if="quickOpen"><div class="modal wide">
            <button type="button" class="x" aria-label="Tutup" @click="quickOpen = false">&times;</button>
            <span class="tag">Pesan dari kalender</span>
            <h3 style="margin:.2rem 0 .2rem">Atur jadwal konseling baru</h3>
            <p class="note" style="margin-bottom:.85rem">Jam operasional sesi pukul <strong>07:00 – 21:00 WIB</strong> (pemesanan minimal 30 menit sebelum jam mulai).</p>

            <div class="grid-2" style="gap:.85rem">
                <div>
                    <label class="lbl">1. Pilih psikolog</label>
                    <select :value="quickPsiId" @change="selectQuickPsikolog($event.target.value)" style="margin-bottom:.35rem">
                        <template x-for="kp in katalogList" :key="kp.psikolog_id">
                            <option :value="kp.psikolog_id" :selected="Number(kp.psikolog_id) === Number(quickPsiId)"
                                    x-text="`${kp.nama} — ${kp.spesialisasi}`"></option>
                        </template>
                    </select>
                </div>
                <div>
                    <label class="lbl">2. Tanggal sesi</label>
                    <select x-model="selTanggal" @change="selJam = ''" style="margin-bottom:.35rem">
                        <template x-for="d in days28" :key="'qd_' + d.iso">
                            <option :value="d.iso" x-text="`${d.dayShort}, ${d.dayNum} ${d.month} (${d.iso})`"></option>
                        </template>
                    </select>
                </div>
            </div>

            <template x-if="psiInfo && !quickLoadingSlots">
                <div>
                    <div class="qb-psi-banner">
                        <div style="display:flex;align-items:center;gap:.75rem">
                            <div class="ava sm" :style="psiPhotoUrl(psiInfo.psikolog_id, psiInfo.photo_url) ? '' : ('background:' + psiAvatarColor(psiInfo.psikolog_id))">
                                <template x-if="psiPhotoUrl(psiInfo.psikolog_id, psiInfo.photo_url)">
                                    <img :src="psiPhotoUrl(psiInfo.psikolog_id, psiInfo.photo_url)" :alt="'Foto ' + psiInfo.nama" width="46" height="46">
                                </template>
                                <span x-show="!psiPhotoUrl(psiInfo.psikolog_id, psiInfo.photo_url)" x-text="(psiInfo.nama || 'P').charAt(0).toUpperCase()"></span>
                            </div>
                            <div>
                                <strong style="font-size:.92rem" x-text="psiInfo.nama"></strong>
                                <div class="small" x-text="psiInfo.spesialisasi || ''"></div>
                                <div class="small" x-show="mode === 'tatap_muka' && psiInfo.alamat_praktik" x-text="'Lokasi praktik: ' + psiInfo.alamat_praktik"></div>
                            </div>
                        </div>
                        <span class="tag" style="margin:0" x-text="Number(psiInfo.izinkan_3_jam) === 1 ? 'Bisa 1–3 jam' : 'Maks. 2 jam'"></span>
                    </div>

                    <div class="grid-2" style="gap:.85rem">
                        <div>
                            <label class="lbl">3. Cara ngobrol</label>
                            <div class="chips" style="margin:.35rem 0 .55rem">
                                <template x-for="m in ['chat','audio','video','tatap_muka']" :key="'qm_' + m">
                                    <button type="button" class="chip" x-show="Number(psiInfo['tarif_'+m]) > 0"
                                            :class="mode === m ? 'on' : ''"
                                            @click="mode = m; selJam = ''"
                                            x-text="MODES_META[m].label + ' · ' + rp(psiInfo['tarif_'+m]) + '/jam'"></button>
                                </template>
                            </div>
                        </div>
                        <div>
                            <label class="lbl">4. Durasi sesi</label>
                            <div class="chips" style="margin:.35rem 0 .55rem">
                                <button type="button" class="chip" :class="durasi === 1 ? 'on' : ''" @click="durasi = 1; selJam = ''">1 jam</button>
                                <button type="button" class="chip" :class="durasi === 2 ? 'on' : ''" @click="durasi = 2; selJam = ''">2 jam</button>
                                <button type="button" class="chip" x-show="Number(psiInfo.izinkan_3_jam) === 1" :class="durasi === 3 ? 'on' : ''" @click="durasi = 3; selJam = ''">3 jam</button>
                            </div>
                        </div>
                    </div>

                    <label class="lbl">5. Pilih rentang jam sesi (<span x-text="durasi + ' jam'"></span>, berakhir maks. 21:00 WIB)</label>
                    <div x-show="!hasAnySlotOnDay(selTanggal, durasi)" class="alert amber" style="margin:.45rem 0 .8rem;padding:.75rem 1rem">
                        Slot <span x-text="durasi + ' jam'"></span> pada tanggal ini sudah penuh atau melewati jam sekarang. Silakan ganti tanggal di atas.
                    </div>
                    <div class="qb-slot-grid">
                        <template x-for="h in hours.filter(x => x + durasi <= 21)" :key="'qh_' + h">
                            <button type="button" class="qb-slot"
                                    :disabled="!canPick(selTanggal, h, durasi)"
                                    :class="selJam === fmtH(h) ? 'picked' : (canPick(selTanggal, h, durasi) ? 'avail' : 'off')"
                                    @click="selJam = fmtH(h)">
                                <span class="qb-time" x-text="fmtRange(h, durasi)"></span>
                                <span class="qb-st" x-text="selJam === fmtH(h) ? 'Dipilih ✓' : (canPick(selTanggal, h, durasi) ? 'Tersedia' : 'Tutup')"></span>
                            </button>
                        </template>
                    </div>

                    <div class="qb-summary">
                        <div>
                            <span class="small" x-text="psiInfo.nama + ' · ' + MODES_META[mode].label"></span><br>
                            <strong x-text="selJam ? `${selTanggal} · ${fmtRange(parseInt(selJam), durasi)} WIB (${durasi} jam)` : 'Klik salah satu rentang jam tersedia di atas'"></strong>
                            <div style="font-size:1.12rem;font-weight:800;color:var(--pri);margin-top:.15rem" x-text="'Total bayar: ' + rp(tarifMode() * durasi)"></div>
                        </div>
                        <div style="display:flex;gap:.5rem">
                            <button type="button" class="btn ghost" @click="quickOpen = false">Batal</button>
                            <button type="button" class="btn" :disabled="!selJam || bookingSubmitting" @click="submitBooking()"
                                    x-text="bookingSubmitting ? 'Memproses...' : 'Lanjut bayar'"></button>
                        </div>
                    </div>
                </div>
            </template>

            <div x-show="quickLoadingSlots" class="skel-card" style="min-height:180px;display:grid;place-items:center">
                <span class="small">Memuat jadwal psikolog...</span>
            </div>
        </div></template>
    </div>

    <!-- MODAL PEMBAYARAN SIMULASI LOKAL -->
    <div class="ov on" x-show="payModal" x-cloak
         x-transition:enter="tr-enter" x-transition:enter-start="tr-modal-hidden" x-transition:enter-end="tr-shown"
         x-transition:leave="tr-leave" x-transition:leave-start="tr-shown" x-transition:leave-end="tr-modal-hidden">
        <template x-if="payModal"><div class="modal">
            <button type="button" class="x" aria-label="Tutup" @click="cancelDraftPay()">&times;</button>
            <span class="tag amber">MIDTRANS_SIMULATION_MODE = true</span>
            <h3 style="margin-top:.5rem">Simulasi Pembayaran Lokal</h3>
            <p class="note">Order ID: <strong x-text="payModal.midtrans_order_id"></strong><br>Total dibayar: <strong x-text="rp(payModal.total_harga)"></strong></p>
            <label class="lbl">Metode pembayaran simulasi</label>
            <select x-model="payModal.metode">
                <option value="QRIS (Simulasi Lokal)">QRIS (Simulasi Lokal)</option>
                <option value="BCA Virtual Account (Simulasi)">BCA Virtual Account (Simulasi)</option>
                <option value="GoPay / E-Wallet (Simulasi)">GoPay / E-Wallet (Simulasi)</option>
            </select>
            <div style="display:flex;gap:.5rem;justify-content:flex-end">
                <button type="button" class="btn ghost" @click="cancelDraftPay()">Batal &amp; lepas slot</button>
                <button type="button" class="btn" @click="confirmSimPay()">Konfirmasi bayar lunas</button>
            </div>
        </div></template>
    </div>

    <!-- MODAL RESCHEDULE PASIEN -->
    <div class="ov on" x-show="reschedBooking" x-cloak
         x-transition:enter="tr-enter" x-transition:enter-start="tr-modal-hidden" x-transition:enter-end="tr-shown"
         x-transition:leave="tr-leave" x-transition:leave-start="tr-shown" x-transition:leave-end="tr-modal-hidden">
        <template x-if="reschedBooking"><div class="modal wide">
            <button type="button" class="x" aria-label="Tutup" @click="reschedBooking = null">&times;</button>
            <h3 x-text="'Reschedule ' + reschedBooking.kode_booking"></h3>
            <p class="note" x-text="`Pilih slot baru (${reschedBooking.durasi_jam} jam, gratis 1x, maks 30 menit sebelum jadwal lama).`"></p>
            <div class="chips">
                <template x-for="w in [0,1,2,3]" :key="w">
                    <button type="button" class="chip" :class="weekTab === w ? 'on' : ''" @click="weekTab = w" x-text="'Minggu ' + (w+1)"></button>
                </template>
            </div>
            <div class="matrix-wrap">
                <table class="matrix">
                    <thead><tr><th>Jam</th><template x-for="d in weekDays" :key="d.iso"><th x-text="d.dayShort + ' ' + d.dayNum"></th></template></tr></thead>
                    <tbody>
                        <template x-for="h in hours" :key="h">
                            <tr>
                                <td class="hour-col" x-text="fmtH(h)"></td>
                                <template x-for="d in weekDays" :key="d.iso + '_' + h">
                                    <td>
                                        <button type="button" class="mslot"
                                                :disabled="!canPick(d.iso, h, Number(reschedBooking.durasi_jam))"
                                                :class="selTanggal === d.iso && selJam === fmtH(h) || inPick(d.iso, h, Number(reschedBooking.durasi_jam)) ? 'picked' : (canPick(d.iso, h, Number(reschedBooking.durasi_jam)) ? 'avail' : 'off')"
                                                @click="selTanggal = d.iso; selJam = fmtH(h)"
                                                x-text="selTanggal === d.iso && selJam === fmtH(h) ? 'Pilih' : (canPick(d.iso, h, Number(reschedBooking.durasi_jam)) ? 'Ada' : '—')"></button>
                                    </td>
                                </template>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:.5rem;margin-top:1rem">
                <button type="button" class="btn ghost" @click="reschedBooking = null">Batal</button>
                <button type="button" class="btn" @click="submitReschedule()">Simpan jadwal baru</button>
            </div>
        </div></template>
    </div>

    <!-- MODAL ULASAN BINTANG -->
    <div class="ov on" x-show="reviewBooking" x-cloak
         x-transition:enter="tr-enter" x-transition:enter-start="tr-modal-hidden" x-transition:enter-end="tr-shown"
         x-transition:leave="tr-leave" x-transition:leave-start="tr-shown" x-transition:leave-end="tr-modal-hidden">
        <template x-if="reviewBooking"><div class="modal">
            <button type="button" class="x" aria-label="Tutup" @click="reviewBooking = null">&times;</button>
            <h3>Beri ulasan sesi</h3>
            <p class="note" x-text="'Bagikan pengalamanmu bersama ' + reviewBooking.psikolog_nama"></p>
            <label class="lbl">Rating (1–5 bintang)</label>
            <select x-model="reviewRating">
                <option value="5">★★★★★ (5 — Sangat membantu)</option>
                <option value="4">★★★★☆ (4 — Membantu)</option>
                <option value="3">★★★☆☆ (3 — Cukup)</option>
                <option value="2">★★☆☆☆ (2 — Kurang)</option>
                <option value="1">★☆☆☆☆ (1 — Sangat kurang)</option>
            </select>
            <label class="lbl">Komentar singkat (opsional)</label>
            <textarea x-model="reviewKomentar" rows="3" maxlength="2000" placeholder="Ceritakan kesanmu..."></textarea>
            <button type="button" class="btn" @click="submitReview()">Kirim ulasan</button>
        </div></template>
    </div>

    <!-- MODAL EVALUASI GMAIL PSIKOLOG -->
    <div class="ov on" x-show="evalBooking" x-cloak
         x-transition:enter="tr-enter" x-transition:enter-start="tr-modal-hidden" x-transition:enter-end="tr-shown"
         x-transition:leave="tr-leave" x-transition:leave-start="tr-shown" x-transition:leave-end="tr-modal-hidden">
        <template x-if="evalBooking"><div class="modal">
            <button type="button" class="x" aria-label="Tutup" @click="evalBooking = null">&times;</button>
            <h3>Kirim evaluasi ke Gmail pasien</h3>
            <p class="note">Teks ini langsung dikirim ke Gmail pasien dengan <code>Reply-To</code> email Anda dan <strong>tidak disimpan di database JiwaSapa</strong>.</p>
            <textarea x-model="evalText" rows="5" maxlength="8000" placeholder="Tulis ringkasan refleksi & langkah lanjutan..."></textarea>
            <button type="button" class="btn" :disabled="sendingEval" @click="sendEvaluasi()" x-text="sendingEval ? 'Mengirim ke Gmail...' : 'Kirim via Gmail'"></button>
        </div></template>
    </div>
</main>
<?php require_once __DIR__ . '/partials/footer.php'; ?>