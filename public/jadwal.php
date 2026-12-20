<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/timezone.php';

$psikologIdParam = (int) ($_GET['psikolog_id'] ?? 0);
$userRole        = (string) ($_SESSION['user']['role'] ?? '');
if ($psikologIdParam <= 0 && !in_array($userRole, ['pasien', 'psikolog'], true)) {
    header('Location: katalog.php');
    exit;
}

$pageTitle = 'JiwaSapa — Jadwal & Matriks 28 Hari';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="view-anim" @hashchange.window="psiTab = location.hash.slice(1) || 'matriks'"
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
        get nearest() { return this.agenda.filter(b => b.status === 'paid').slice(-1)[0] || null; },
        get income() { return this.agenda.filter(b => ['paid','completed','cancelled_no_refund'].includes(b.status)); },
        label(b) { return b.status.startsWith('cancelled') ? 'Dibatalkan' : b.status === 'completed' ? 'Selesai' : b.status === 'pending' ? 'Menunggu bayar' : b.is_rescheduled == 1 ? 'Dijadwal ulang' : 'Aktif'; },
        pill(b) { return b.status.startsWith('cancelled') ? 'cancel' : b.status === 'completed' ? 'done' : b.is_rescheduled == 1 ? 'resched' : 'active'; },
        booked(iso, h) { const s = this.slotsMap[`${iso}_${this.fmtH(h)}`]; return s && s.status === 'booked' ? s.booking_id : null; },
        covered(iso, h) { return !!this.booked(iso, h) && this.booked(iso, h - 1) === this.booked(iso, h); },
        span(iso, h) { let n = 1; while (this.booked(iso, h) && this.booked(iso, h + n) === this.booked(iso, h)) n++; return n; },
        loading: true,

        // State Booking / Reschedule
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

        async init() {
            this.buildDays(window.JIWASAPA_CONFIG.baseDateIso);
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
                this.psiInfo = res.data.psikolog;
                this.ulasan = res.data.ulasan || [];
                this.buildDays(res.data.start_date);
                const map = {};
                (res.data.slots || []).forEach(s => { map[`${s.tanggal}_${s.jam}`] = s; });
                this.slotsMap = map;
                for (const m of ['chat','audio','video','tatap_muka']) {
                    if (Number(this.psiInfo['tarif_' + m]) > 0) { this.mode = m; break; }
                }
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
        async submitBooking() {
            $store.auth.requireAuth(async () => {
                if (!this.selTanggal || !this.selJam) { showToast('Pilih slot jam terlebih dahulu.'); return; }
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
                if (tok.data.simulation_mode) {
                    this.payModal = { booking_id: res.data.booking_id, midtrans_order_id: tok.data.midtrans_order_id, total_harga: tok.data.total_harga, metode: 'QRIS (Simulasi Lokal)' };
                } else {
                    this.openMidtransSnap(tok.data.snap_token, tok.data.client_key, res.data.booking_id, tok.data.snap_js_url);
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
                        await this.loadPsikologSlots(this.psikologIdParam);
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
                await this.loadPsikologSlots(this.psikologIdParam);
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
                text: `Pesanan ${b.kode_booking} akan dibatalkan dengan pengembalian dana penuh (100% refund) ke pasien dan slot dikunci.`,
                confirmText: 'Ya, batal & refund 100%',
                danger: true
            });
            if (!cf.isConfirmed) return;
            const res = await JiwaApi.post('booking/cancel_psikolog.php', { booking_id: b.id });
            if (res.success) { showToast(res.message); await this.loadPsikologSlots(0); await this.loadAgenda(); }
            else Swal.fire('Gagal', res.message, 'error');
        },
        async sendEvaluasi() {
            const res = await JiwaApi.post('session/send_evaluasi.php', { booking_id: this.evalBooking.id, ringkasan: this.evalText });
            if (res.success) { this.evalBooking = null; this.evalText = ''; showToast(res.message); await this.loadAgenda(); }
            else Swal.fire('Gagal', res.message, 'error');
        }
      }">

    <p x-show="loading" class="small">Memuat kalender 28 hari...</p>

    <!-- MODE 1: PEMESANAN PSIKOLOG (?psikolog_id=...) -->
    <template x-if="!loading && psikologIdParam > 0 && psiInfo">
        <div>
            <a href="<?= $appUrl ?>/public/katalog.php" class="small" style="font-weight:700;color:var(--pri2)">&larr; Kembali ke katalog psikolog</a>
            <h2 style="margin:.4rem 0 .2rem" x-text="'Pesan sesi — ' + psiInfo.nama"></h2>
            <p class="note" x-text="psiInfo.spesialisasi + (psiInfo.alamat_praktik ? (' · Lokasi: ' + psiInfo.alamat_praktik) : '')"></p>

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

                <label class="lbl">3. Pilih slot pada kalender real 4 minggu (minimal H+30 menit, maks 21:00 WIB)</label>
                <div class="chips">
                    <template x-for="w in [0,1,2,3]" :key="w">
                        <button type="button" class="chip" :class="weekTab === w ? 'on' : ''" @click="weekTab = w"
                                x-text="'Minggu ' + (w+1) + ' (' + days28[w*7].dayNum + ' ' + days28[w*7].month + '–' + days28[w*7+6].dayNum + ' ' + days28[w*7+6].month + ')'"></button>
                    </template>
                </div>

                <div class="matrix-wrap">
                    <table class="matrix">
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
                    <button type="button" class="btn" @click="submitBooking()" :disabled="!selTanggal">Lanjut ke pembayaran</button>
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
                <a href="<?= $appUrl ?>/public/katalog.php" class="btn sm">+ Pesan sesi baru</a>
            </div>

            <template x-if="nearest">
                <div class="card" style="background:var(--soft);border-color:var(--pri);margin-bottom:1.5rem">
                    <span class="tag">Sesi terdekat</span> <span class="tag amber" x-show="nearest.is_rescheduled == 1">Dijadwal ulang</span>
                    <h3 style="margin-top:.3rem" x-text="MODES_META[nearest.mode_layanan].label + ' bersama ' + nearest.psikolog_nama"></h3>
                    <p class="note" x-text="`${nearest.tanggal_sesi} · ${nearest.jam_mulai.slice(0,5)} WIB (${nearest.durasi_jam} jam)` + (nearest.mode_layanan === 'tatap_muka' ? ' · Lokasi: ' + nearest.alamat_praktik : '')"></p>
                    <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                        <a class="btn sm" :href="`${window.APP_URL}/public/ruang_sesi.php?booking_id=${nearest.id}`" x-text="nearest.mode_layanan === 'tatap_muka' ? 'Chat koordinasi lokasi' : 'Masuk ruang sesi'"></a>
                        <a class="btn ghost sm" :href="`${window.APP_URL}/public/eticket.php?booking_id=${nearest.id}`">E-Ticket / PDF</a>
                        <button type="button" class="btn ghost sm" x-show="nearest.is_rescheduled == 0" @click="openReschedule(nearest)">Reschedule</button>
                        <button type="button" class="btn warm sm" @click="cancelPasien(nearest)">Batalkan</button>
                    </div>
                </div>
            </template>
            <div class="card" style="margin-bottom:1.5rem">
                <h3>Kalender agenda 4 minggu</h3>
                <div style="display:flex;gap:.6rem;flex-wrap:wrap;margin-bottom:.8rem"><span class="tag">Aktif</span><span class="tag amber">Dijadwal ulang</span><span class="tag mut">Selesai</span><span class="tag warn">Dibatalkan</span></div>
                <div style="overflow-x:auto">
                    <div class="cal-grid">
                        <template x-for="d in days28" :key="d.iso">
                            <div class="cal-cell" :class="d.iso === window.JIWASAPA_CONFIG.baseDateIso && 'today'">
                                <div class="small" style="font-weight:700" x-text="`${d.dayShort}, ${d.dayNum} ${d.month}`"></div>
                                <template x-for="b in agenda.filter(x => x.tanggal_sesi === d.iso)" :key="b.id">
                                    <a class="cal-pill" :class="pill(b)" style="display:block" :href="`${window.APP_URL}/public/eticket.php?booking_id=${b.id}`" x-text="b.jam_mulai.slice(0,5) + ' · ' + b.psikolog_nama.split(' ')[0]"></a>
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
                            <button type="button" x-show="b.status === 'paid' && b.is_rescheduled == 0" @click="openReschedule(b)" class="btn ghost sm">Reschedule</button>
                            <button type="button" x-show="b.status === 'paid'" @click="cancelPasien(b)" class="btn warn sm">Batalkan</button>
                            <button type="button" x-show="b.status === 'completed' && !b.ulasan_id" @click="reviewBooking = b; reviewRating = 5; reviewKomentar = ''" class="btn warm sm">Beri ulasan</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </template>

    <!-- MODE 3: MATRIKS 4 MINGGU PSIKOLOG -->
    <template x-if="!loading && psikologIdParam === 0 && role === 'psikolog'">
        <div>
            <div x-show="psiTab === 'pendapatan'">
                <h2>Rekap pendapatan</h2>
                <div class="grid" style="margin-bottom:1.2rem">
                    <div class="card"><span class="small">Total terhitung</span><h2 style="margin:.2rem 0 0;color:var(--pri)" x-text="rp(income.reduce((a, b) => a + Number(b.total_harga), 0))"></h2></div>
                    <div class="card"><span class="small">Jumlah sesi</span><h2 style="margin:.2rem 0 0" x-text="income.length + ' sesi'"></h2></div>
                </div>
                <div class="grid">
                    <template x-for="b in income" :key="b.id">
                        <div class="card"><strong x-text="b.kode_booking"></strong> · <span x-text="b.tanggal_sesi"></span><br><span class="note" x-text="`${MODES_META[b.mode_layanan].label} (${b.durasi_jam} jam) — ${rp(b.total_harga)}`"></span></div>
                    </template>
                </div>
            </div>
            <div x-show="psiTab === 'matriks'">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.8rem;margin-bottom:1rem">
                <div>
                    <h2 style="margin-bottom:.2rem">Matriks jadwal 4 minggu</h2>
                    <p class="note" style="margin:0">Klik sel <strong>Tersedia/Tutup</strong> untuk membuka atau menutup jam praktik.</p>
                </div>
                <button type="button" class="btn ghost sm" @click="copyWeek1()">Salin pola Minggu 1 ke 4 minggu</button>
            </div>

            <div class="chips">
                <template x-for="w in [0,1,2,3]" :key="w">
                    <button type="button" class="chip" :class="weekTab === w ? 'on' : ''" @click="weekTab = w"
                            x-text="'Minggu ' + (w+1) + ' (' + days28[w*7].dayNum + ' ' + days28[w*7].month + '–' + days28[w*7+6].dayNum + ' ' + days28[w*7+6].month + ')'"></button>
                </template>
            </div>

            <div class="matrix-wrap">
                <table class="matrix">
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
                                                <span x-text="slotsMap[`${d.iso}_${fmtH(h)}`].mode_layanan.replace('_', ' ')"></span>
                                            </a>
                                        </template>
                                        <template x-if="slotsMap[`${d.iso}_${fmtH(h)}`]?.status !== 'booked'">
                                            <button type="button" class="mslot"
                                                    :class="slotsMap[`${d.iso}_${fmtH(h)}`]?.status === 'available' ? 'avail' : 'off'" style="cursor:pointer"
                                                    @click="togglePsiSlot(d.iso, h)"
                                                    x-text="slotsMap[`${d.iso}_${fmtH(h)}`]?.status === 'available' ? 'Tersedia' : 'Tutup'"></button>
                                        </template>
                                    </td>
                                </template>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            </div>
            <div x-show="psiTab === 'sesi'">
            <h3 style="margin-top:2rem">Daftar sesi &amp; evaluasi Gmail</h3>
            <div class="grid">
                <template x-for="b in agenda" :key="b.id">
                    <div class="card">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.35rem">
                            <strong class="small" x-text="b.kode_booking"></strong>
                            <span class="tag" :class="b.status.startsWith('cancelled') ? 'warn' : (b.status === 'completed' ? 'mut' : '')" x-text="b.status"></span>
                        </div>
                        <h3 x-text="b.pasien_nama"></h3>
                        <p class="note" x-text="`${MODES_META[b.mode_layanan].label} (${b.durasi_jam} jam) · ${b.tanggal_sesi} ${b.jam_mulai.slice(0,5)} WIB`"></p>
                        <div style="display:flex;gap:.4rem;flex-wrap:wrap">
                            <a :href="`${window.APP_URL}/public/eticket.php?booking_id=${b.id}`" class="btn ghost sm">E-Ticket</a>
                            <a x-show="b.status === 'paid'" :href="`${window.APP_URL}/public/ruang_sesi.php?booking_id=${b.id}`" class="btn sm">Masuk ruang</a>
                            <button type="button" x-show="b.status === 'paid'" @click="cancelPsikolog(b)" class="btn warn sm">Batal (100% refund)</button>
                            <button type="button" x-show="b.status === 'completed' && b.evaluasi_terkirim == 0" @click="evalBooking = b; evalText = ''" class="btn warm sm">Kirim evaluasi Gmail</button>
                            <span x-show="b.evaluasi_terkirim == 1" class="tag">Evaluasi terkirim</span>
                        </div>
                    </div>
                </template>
            </div>
        </div>
        </div>
    </template>

    <!-- MODAL PEMBAYARAN SIMULASI LOKAL -->
    <div class="ov" :class="payModal ? 'on' : ''" x-show="payModal" x-cloak>
        <template x-if="payModal"><div class="modal">
            <button type="button" class="x" @click="cancelDraftPay()">&times;</button>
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
    <div class="ov" :class="reschedBooking ? 'on' : ''" x-show="reschedBooking" x-cloak>
        <template x-if="reschedBooking"><div class="modal wide">
            <button type="button" class="x" @click="reschedBooking = null">&times;</button>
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
    <div class="ov" :class="reviewBooking ? 'on' : ''" x-show="reviewBooking" x-cloak>
        <template x-if="reviewBooking"><div class="modal">
            <button type="button" class="x" @click="reviewBooking = null">&times;</button>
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
            <textarea x-model="reviewKomentar" rows="3" placeholder="Ceritakan kesanmu..."></textarea>
            <button type="button" class="btn" @click="submitReview()">Kirim ulasan</button>
        </div></template>
    </div>

    <!-- MODAL EVALUASI GMAIL PSIKOLOG -->
    <div class="ov" :class="evalBooking ? 'on' : ''" x-show="evalBooking" x-cloak>
        <template x-if="evalBooking"><div class="modal">
            <button type="button" class="x" @click="evalBooking = null">&times;</button>
            <h3>Kirim evaluasi ke Gmail pasien</h3>
            <p class="note">Teks ini langsung dikirim ke Gmail pasien dengan <code>Reply-To</code> email Anda dan <strong>tidak disimpan di database JiwaSapa</strong>.</p>
            <textarea x-model="evalText" rows="5" placeholder="Tulis ringkasan refleksi & langkah lanjutan..."></textarea>
            <button type="button" class="btn" @click="sendEvaluasi()">Kirim via Gmail</button>
        </div></template>
    </div>
</main>
<?php require_once __DIR__ . '/partials/footer.php'; ?>