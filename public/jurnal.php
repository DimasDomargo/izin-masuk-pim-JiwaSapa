<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/timezone.php';
if (($_SESSION['user']['role'] ?? '') !== 'pasien') {
    header('Location: index.php');
    exit;
}
$pageTitle = 'JiwaSapa — Jurnal Mood';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/navbar.php';
echo renderSsrPageData(['items' => ssrJurnalItems((int) ($_SESSION['user']['id'] ?? 0))]);
?>
<main id="main-content" class="view-anim"
      x-data="{
        moodOpts: [
            { v: 1, ico: '😔', lbl: 'Berat', c: '#d97757', msg: 'Peluk virtual dulu. Hari berat itu valid, dan kamu sudah hebat bertahan sejauh ini.' },
            { v: 2, ico: '😕', lbl: 'Kurang baik', c: '#e59f5b', msg: 'Nggak apa-apa kalau energi lagi turun. Pelan-pelan saja hari ini.' },
            { v: 3, ico: '😐', lbl: 'Biasa saja', c: '#6f969e', msg: 'Hari yang datar juga bagian dari ritme. Ambil jeda sebentar kalau butuh.' },
            { v: 4, ico: '🙂', lbl: 'Baik', c: '#3a9b8e', msg: 'Senang dengarnya! Semoga ketenangan kecil ini menemani harimu.' },
            { v: 5, ico: '😄', lbl: 'Senang banget', c: '#1f7a83', msg: 'Ikut senang! Nikmati momen hangat ini dan simpan energinya di toplesmu.' }
        ],
        triggers: ['😴 Tidur','💼 Kerja','📚 Belajar','🏡 Keluarga','💛 Pasangan','🤝 Teman','🚶 Gerak badan','🍲 Makan','💰 Keuangan','🌦️ Cuaca'],
        items: (window.JIWA_PAGE_DATA && window.JIWA_PAGE_DATA.items) || [],
        editId: null,
        mood: 4,
        pemicu: [],
        pakaiLainnya: false,
        pemicuLain: '',
        catatan: '',
        jarOpen: false,
        newId: null,
        dayIso(back) { const d = new Date(window.JIWASAPA_CONFIG.baseDateIso + 'T00:00:00Z'); d.setUTCDate(d.getUTCDate() - back); return d.toISOString().slice(0, 10); },
        get streak() {
            const s = new Set(this.items.map(x => x.tanggal));
            let i = s.has(this.dayIso(0)) ? 0 : 1, n = 0;
            while (s.has(this.dayIso(i++))) n++;
            return n;
        },
        get week() {
            return [6,5,4,3,2,1,0].map(b => { const iso = this.dayIso(b), f = this.items.find(x => x.tanggal === iso);
                return { iso, day: ['Min','Sen','Sel','Rab','Kam','Jum','Sab'][new Date(iso + 'T00:00:00Z').getUTCDay()], m: f ? this.moodByVal(f.mood_level) : null }; });
        },
        chartObj: null,

        get curMood() { return this.moodOpts.find(m => m.v === this.mood) || this.moodOpts[3]; },
        moodByVal(v) { return this.moodOpts.find(m => m.v === Number(v)) || this.moodOpts[2]; },
        toggleTrig(t) {
            const i = this.pemicu.indexOf(t);
            if (i >= 0) this.pemicu.splice(i, 1); else this.pemicu.push(t);
        },
        init() {
            if (window.JIWA_PAGE_DATA) {
                this.$nextTick(() => this.drawChart());
                return;
            }
            this.loadItems();
        },
        async loadItems() {
            const res = await JiwaApi.get('jurnal/index.php');
            if (res.success) {
                this.items = res.data.items || [];
                this.$nextTick(() => this.drawChart());
            }
        },
        drawChart() {
            const ctx = document.getElementById('moodChart');
            if (!ctx) return;
            if (!window.Chart) {
                window.addEventListener('load', () => this.drawChart(), { once: true });
                return;
            }
            const recent = [...this.items].slice(0, 14).reverse();
            if (this.chartObj) this.chartObj.destroy();
            this.chartObj = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: recent.map(x => x.tanggal),
                    datasets: [{
                        label: 'Skala Suasana Hati (1–5)',
                        data: recent.map(x => x.mood_level),
                        borderColor: '#1f7a83',
                        backgroundColor: 'rgba(31,122,131,0.14)',
                        fill: true,
                        tension: 0.35,
                        pointRadius: 5
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false, scales: { y: { min: 1, max: 5, ticks: { stepSize: 1 } } } }
            });
        },
        async saveEntry() {
            const combinedPemicu = [...this.pemicu];
            const extra = this.pemicuLain.trim();
            if (this.pakaiLainnya && extra) {
                combinedPemicu.push('✨ ' + extra);
            }
            const payload = { mood_level: this.mood, pemicu: combinedPemicu, catatan: this.catatan };
            const res = this.editId
                ? await JiwaApi.request('jurnal/index.php', { method: 'PUT', body: { ...payload, id: this.editId } })
                : await JiwaApi.post('jurnal/index.php', payload);
            if (res.success) {
                this.newId = res.data.id || null;
                this.jarOpen = true;
                setTimeout(() => this.jarOpen = false, 1200);
                this.editId = null; this.pemicu = []; this.pakaiLainnya = false; this.pemicuLain = ''; this.catatan = '';
                showToast(res.message);
                await this.loadItems();
            } else Swal.fire('Gagal', res.message, 'error');
        },
        startEdit(it) {
            this.editId = it.id;
            this.mood = it.mood_level;
            const allP = Array.isArray(it.pemicu) ? it.pemicu : [];
            this.pemicu = allP.filter(x => this.triggers.includes(x));
            const customs = allP.filter(x => !this.triggers.includes(x)).map(x => x.replace(/^✨\s*/, ''));
            this.pakaiLainnya = customs.length > 0;
            this.pemicuLain = customs.join(', ');
            this.catatan = it.catatan || '';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        async removeEntry(id) {
            const cf = await jiwaConfirm({ title: 'Hapus catatan ini?', text: 'Catatan yang dihapus tidak dapat dikembalikan.', danger: true });
            if (!cf.isConfirmed) return;
            const res = await JiwaApi.request('jurnal/index.php?id=' + id, { method: 'DELETE' });
            if (res.success) { showToast(res.message); await this.loadItems(); }
        }
      }">
    <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:.8rem;margin-bottom:1.1rem">
        <div>
            <h2 style="margin-bottom:.25rem">Jurnal mood</h2>
            <p class="note" style="margin:0">Hanya kamu yang bisa membaca catatan ini. Tersimpan aman dan terkunci—bahkan psikolog maupun admin tidak bisa membukanya.</p>
        </div>
        <span class="tag">Terkunci &amp; privat</span>
    </div>

    <div class="grid-2" style="align-items:start">
        <div class="card">
            <h3 x-text="editId ? 'Edit catatan hari ini' : 'Hari ini kamu merasa gimana?'"></h3>
            <div class="mood-row">
                <template x-for="m in moodOpts" :key="m.v">
                    <button type="button" class="mood-btn" :class="mood === m.v ? 'on' : ''" :style="'--mc:' + m.c" @click="mood = m.v">
                        <span class="m-ico" x-text="m.ico"></span>
                        <span class="m-lbl" x-text="m.lbl"></span>
                    </button>
                </template>
            </div>
            <div class="warm-reply" :style="'--mc:' + curMood.c" x-text="curMood.msg"></div>
            <label class="lbl">Apa yang lagi memengaruhi perasaanmu?</label>
            <div class="trig-wrap">
                <template x-for="tr in triggers" :key="tr">
                    <button type="button" class="trig-chip" :class="pemicu.includes(tr) ? 'on' : ''" @click="toggleTrig(tr)" x-text="tr"></button>
                </template>
                <button type="button" class="trig-chip" :class="pakaiLainnya ? 'on' : ''"
                        @click="pakaiLainnya = !pakaiLainnya; if (!pakaiLainnya) pemicuLain = ''">✨ Lainnya</button>
            </div>
            <div x-show="pakaiLainnya" x-cloak
                 x-transition:enter="tr-enter" x-transition:enter-start="tr-hidden" x-transition:enter-end="tr-shown"
                 x-transition:leave="tr-leave" x-transition:leave-start="tr-shown" x-transition:leave-end="tr-hidden">
                <input type="text" x-model="pemicuLain" maxlength="60" placeholder="Sebutkan hal lainnya (mis. Rindu rumah, tugas akhir, hobi)..." style="margin-top:0;margin-bottom:.75rem">
            </div>
            <textarea x-model="catatan" rows="3" maxlength="10000" placeholder="Ceritain singkat di sini... (opsional)"></textarea>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                <button type="button" class="btn" @click="saveEntry()" x-text="editId ? 'Simpan perubahan' : 'Simpan catatan'"></button>
                <button type="button" x-show="editId" @click="editId=null; pemicu=[]; pakaiLainnya=false; pemicuLain=''; catatan=''" class="btn ghost">Batal edit</button>
            </div>
        </div>

        <div class="card" style="text-align:center">
            <div style="display:flex;justify-content:space-around;margin-bottom:.4rem">
                <div><div style="font:800 1.6rem 'Bricolage Grotesque',sans-serif;color:var(--pri)" x-text="Math.min(items.length, 15)"></div><span class="small">butir di toples</span></div>
                <div><div style="font:800 1.6rem 'Bricolage Grotesque',sans-serif;color:var(--accent)" x-text="streak + ' hari'"></div><span class="small">beruntun</span></div>
            </div>
            <div class="jar-stage">
                <div class="jar-lid" :class="jarOpen && 'open'"></div>
                <div class="jar-neck"></div>
                <div class="jar-body" title="Kumpulan suasana hatimu">
                    <template x-for="(it, i) in items.slice(0, 15).reverse()" :key="it.id">
                        <div class="jar-orb" :class="it.id === newId && 'drop-in'" :style="'--oc:' + moodByVal(it.mood_level).c + ';--dl:' + (i % 5) * 0.35 + 's'" :title="moodByVal(it.mood_level).lbl + ' · ' + it.tanggal" x-text="moodByVal(it.mood_level).ico"></div>
                    </template>
                    <span class="small" x-show="!items.length" style="margin:auto;padding:0 1rem">Toples masih kosong. Pilih mood hari ini lalu masukkan ke dalam toples.</span>
                </div>
            </div>
            <div class="week-dots">
                <template x-for="d in week" :key="d.iso">
                    <div><div class="w-dot" :style="d.m ? 'border-color:' + d.m.c : ''" x-text="d.m ? d.m.ico : ''"></div><span class="small" x-text="d.day"></span></div>
                </template>
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:1.4rem">
        <h3>Perjalanan suasana hatimu</h3>
        <div style="position:relative;height:220px;width:100%">
            <canvas id="moodChart"></canvas>
        </div>
    </div>

    <h3 style="margin-top:1.6rem">Catatanmu sebelumnya</h3>
    <div class="grid">
        <template x-for="it in items" :key="it.id">
            <div class="card">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.4rem">
                    <strong x-text="moodByVal(it.mood_level).ico + ' ' + moodByVal(it.mood_level).lbl"></strong>
                    <span class="small" x-text="it.tanggal"></span>
                </div>
                <div style="display:flex;gap:.3rem;flex-wrap:wrap;margin-bottom:.5rem">
                    <template x-for="p in (it.pemicu || [])" :key="p"><span class="tag mut" x-text="p"></span></template>
                </div>
                <p class="note" x-text="it.catatan || '(Tanpa catatan teks)'"></p>
                <div style="display:flex;gap:.4rem">
                    <button type="button" class="btn ghost sm" @click="startEdit(it)">Edit</button>
                    <button type="button" class="btn warn sm" @click="removeEntry(it.id)">Hapus</button>
                </div>
            </div>
        </template>
    </div>
</main>
<?php require_once __DIR__ . '/partials/footer.php'; ?>