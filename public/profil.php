<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/timezone.php';
if (empty($_SESSION['user']['id'])) {
    header('Location: index.php');
    exit;
}
$pageTitle = 'JiwaSapa — Pengaturan Profil';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/navbar.php';
echo renderSsrPageData(['profil' => ssrUserProfil((int) ($_SESSION['user']['id'] ?? 0))]);
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<script defer src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<main id="main-content" class="view-anim"
      x-data="{
        p: (window.JIWA_PAGE_DATA && window.JIWA_PAGE_DATA.profil) || null,
        passForm: { password_lama: '', password_baru: '' },
        fotoBusy: false,
        mapObj: null,
        markerObj: null,
        mapQuery: '',
        mapBusy: false,
        mapCoords: '',
        alamatPresets: [
            { label: 'Jl. Kaliurang Km 10', full: 'Jl. Kaliurang Km 10, Ngaglik, Sleman, Yogyakarta', lat: -7.7217, lng: 110.4091 },
            { label: 'Jl. Gejayan No. 18', full: 'Jl. Gejayan No. 18, Depok, Sleman, Yogyakarta', lat: -7.7689, lng: 110.3910 },
            { label: 'Jl. Magelang Km 5', full: 'Jl. Magelang Km 5, Mlati, Sleman, Yogyakarta', lat: -7.7495, lng: 110.3612 },
            { label: 'Jl. Malioboro No. 52', full: 'Jl. Malioboro No. 52, Danurejan, Yogyakarta', lat: -7.7926, lng: 110.3658 },
            { label: 'Jl. Parangtritis No. 45', full: 'Jl. Parangtritis No. 45, Sewon, Bantul, Yogyakarta', lat: -7.8290, lng: 110.3636 }
        ],
        async init() {
            if (!this.p) {
                const res = await JiwaApi.get('auth/profile.php');
                if (res.success) this.p = res.data.profil;
            }
            if (this.p) {
                this.p.izinkan_3_jam = Number(this.p.izinkan_3_jam) === 1;
                if (this.p.role === 'psikolog') {
                    this.$nextTick(() => this.bootMap());
                }
            }
        },
        bootMap(attempt = 0) {
            const el = document.getElementById('practice-map');
            if (!el) return;
            if (!window.L) {
                if (attempt < 40) setTimeout(() => this.bootMap(attempt + 1), 150);
                return;
            }
            if (this.mapObj) return;

            const startPreset = this.alamatPresets.find(a => (this.p.alamat_praktik || '').includes(a.label));
            const lat = startPreset ? startPreset.lat : -7.7956;
            const lng = startPreset ? startPreset.lng : 110.3695;

            const map = L.map(el, { scrollWheelZoom: false }).setView([lat, lng], startPreset ? 15 : 12);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap'
            }).addTo(map);

            const marker = L.marker([lat, lng], { draggable: true }).addTo(map);
            this.mapCoords = `${lat.toFixed(5)}, ${lng.toFixed(5)}`;

            marker.on('dragend', () => {
                const pos = marker.getLatLng();
                this.pickCoords(pos.lat, pos.lng, true);
            });
            map.on('click', (e) => {
                marker.setLatLng(e.latlng);
                this.pickCoords(e.latlng.lat, e.latlng.lng, true);
            });

            this.mapObj = map;
            this.markerObj = marker;
            setTimeout(() => map.invalidateSize(), 200);
        },
        async pickCoords(lat, lng, reverseGeocode = true) {
            this.mapCoords = `${Number(lat).toFixed(5)}, ${Number(lng).toFixed(5)}`;
            if (!reverseGeocode) return;
            this.mapBusy = true;
            try {
                const r = await fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&accept-language=id&lat=${lat}&lon=${lng}`);
                if (r.ok) {
                    const data = await r.json();
                    if (data && data.display_name) {
                        this.p.alamat_praktik = String(data.display_name).slice(0, 255);
                        showToast('Alamat diperbarui dari titik peta.');
                    }
                }
            } catch (_) {
                showToast('Titik peta dipilih. Anda bisa merapikan teks alamat secara manual.');
            } finally {
                this.mapBusy = false;
            }
        },
        applyPreset(ap) {
            this.p.alamat_praktik = ap.full;
            this.mapCoords = `${ap.lat.toFixed(5)}, ${ap.lng.toFixed(5)}`;
            if (this.mapObj && this.markerObj) {
                this.markerObj.setLatLng([ap.lat, ap.lng]);
                this.mapObj.flyTo([ap.lat, ap.lng], 15, { duration: 0.65 });
            }
        },
        async searchMap() {
            const q = this.mapQuery.trim();
            if (!q) return;
            this.mapBusy = true;
            try {
                const r = await fetch(`https://nominatim.openstreetmap.org/search?format=jsonv2&accept-language=id&limit=1&q=${encodeURIComponent(q)}`);
                if (!r.ok) { showToast('Pencarian lokasi sedang sibuk.'); return; }
                const arr = await r.json();
                if (!Array.isArray(arr) || !arr.length) { showToast('Lokasi tidak ditemukan. Coba kata kunci lebih spesifik.'); return; }
                const lat = parseFloat(arr[0].lat);
                const lng = parseFloat(arr[0].lon);
                this.p.alamat_praktik = String(arr[0].display_name || q).slice(0, 255);
                this.mapCoords = `${lat.toFixed(5)}, ${lng.toFixed(5)}`;
                if (this.mapObj && this.markerObj) {
                    this.markerObj.setLatLng([lat, lng]);
                    this.mapObj.flyTo([lat, lng], 15, { duration: 0.7 });
                }
                showToast('Titik lokasi ditemukan.');
            } catch (_) {
                showToast('Gagal mencari lokasi. Periksa koneksi internet.');
            } finally {
                this.mapBusy = false;
            }
        },
        useMyLocation() {
            if (!navigator.geolocation) { showToast('Browser tidak mendukung deteksi lokasi.'); return; }
            this.mapBusy = true;
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    const lat = pos.coords.latitude;
                    const lng = pos.coords.longitude;
                    if (this.mapObj && this.markerObj) {
                        this.markerObj.setLatLng([lat, lng]);
                        this.mapObj.flyTo([lat, lng], 16, { duration: 0.7 });
                    }
                    this.pickCoords(lat, lng, true);
                },
                () => {
                    this.mapBusy = false;
                    showToast('Izin lokasi ditolak oleh browser.');
                },
                { timeout: 8000 }
            );
        },
        async uploadFoto(ev) {
            const file = ev.target?.files?.[0];
            if (!file) return;
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                Swal.fire('Format tidak didukung', 'Gunakan file gambar JPG, PNG, atau WebP.', 'warning');
                ev.target.value = '';
                return;
            }
            if (file.size > 2 * 1024 * 1024) {
                Swal.fire('Ukuran terlalu besar', 'Ukuran foto maksimal 2 MB.', 'warning');
                ev.target.value = '';
                return;
            }
            const fd = new FormData();
            fd.append('foto', file);
            this.fotoBusy = true;
            try {
                const res = await JiwaApi.request('psikolog/foto.php', { method: 'POST', body: fd });
                if (res.success && res.data) {
                    this.p.photo_url = res.data.photo_url || '';
                    this.p.has_custom_photo = !!res.data.has_custom_photo;
                    showToast(res.message);
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal mengunggah foto.', 'error');
                }
            } finally {
                this.fotoBusy = false;
                ev.target.value = '';
            }
        },
        async resetFoto() {
            const cf = await jiwaConfirm({
                title: 'Kembalikan foto default?',
                text: 'Foto kustom Anda akan dihapus dan kembali ke foto bawaan sistem.',
                confirmText: 'Ya, kembalikan'
            });
            if (!cf.isConfirmed) return;
            this.fotoBusy = true;
            try {
                const res = await JiwaApi.request('psikolog/foto.php', { method: 'DELETE' });
                if (res.success && res.data) {
                    this.p.photo_url = res.data.photo_url || '';
                    this.p.has_custom_photo = false;
                    showToast(res.message);
                } else {
                    Swal.fire('Gagal', res.message, 'error');
                }
            } finally {
                this.fotoBusy = false;
            }
        },
        async saveNama() {
            const res = await JiwaApi.post('auth/profile.php', { nama: this.p.nama });
            if (res.success) { $store.auth.user.nama = this.p.nama; showToast(res.message); }
            else Swal.fire('Gagal', res.message, 'error');
        },
        async savePassword() {
            const res = await JiwaApi.post('auth/ganti_password.php', this.passForm);
            if (res.success) { this.passForm = { password_lama: '', password_baru: '' }; showToast(res.message); }
            else Swal.fire('Gagal', res.message, 'error');
        },
        async savePsiProfil() {
            const res = await JiwaApi.post('psikolog/profil.php', {
                spesialisasi: this.p.spesialisasi,
                bio: this.p.bio,
                tarif_chat: Number(this.p.tarif_chat || 0),
                tarif_audio: Number(this.p.tarif_audio || 0),
                tarif_video: Number(this.p.tarif_video || 0),
                tarif_tatap_muka: Number(this.p.tarif_tatap_muka || 0),
                izinkan_3_jam: this.p.izinkan_3_jam ? 1 : 0,
                alamat_praktik: this.p.alamat_praktik || ''
            });
            if (res.success) {
                this.p.is_profile_complete = res.data.profil.is_profile_complete;
                showToast(res.message);
            } else Swal.fire('Gagal', res.message, 'error');
        }
      }">
    <h2>Pengaturan profil &amp; keamanan</h2>

    <template x-if="p">
        <div class="grid-2" style="align-items:start">
            <div class="card">
                <h3>Identitas akun</h3>
                <template x-if="p.role === 'psikolog'">
                    <div style="display:flex;align-items:center;gap:.95rem;flex-wrap:wrap;padding:.85rem;margin-bottom:1rem;border-radius:16px;background:var(--surf2);border:1px solid var(--line)">
                        <div class="ava lg" :style="psiPhotoUrl(p.id, p.photo_url) ? '' : ('background:' + psiAvatarColor(p.id))">
                            <template x-if="psiPhotoUrl(p.id, p.photo_url)">
                                <img :src="psiPhotoUrl(p.id, p.photo_url)" :alt="'Foto ' + p.nama" width="68" height="68">
                            </template>
                            <span x-show="!psiPhotoUrl(p.id, p.photo_url)" x-text="(p.nama || 'P').charAt(0).toUpperCase()"></span>
                        </div>
                        <div style="flex:1;min-width:170px">
                            <strong style="font-size:.9rem;display:block;margin-bottom:.15rem">Foto profil publik</strong>
                            <span class="small" style="display:block;margin-bottom:.5rem">JPG, PNG, atau WebP (maks. 2 MB).</span>
                            <div style="display:flex;gap:.45rem;flex-wrap:wrap">
                                <label class="btn sm" style="cursor:pointer;margin:0" :style="fotoBusy ? 'opacity:.6;pointer-events:none' : ''">
                                    <span x-text="fotoBusy ? 'Mengunggah...' : 'Pilih / Ganti foto'"></span>
                                    <input type="file" accept="image/jpeg,image/png,image/webp" @change="uploadFoto($event)" hidden>
                                </label>
                                <button type="button" x-show="p.has_custom_photo" :disabled="fotoBusy" @click="resetFoto()" class="btn ghost sm">Reset default</button>
                            </div>
                        </div>
                    </div>
                </template>
                <p class="small">Email: <strong x-text="p.email"></strong> &bull; Peran: <strong x-text="p.role.toUpperCase()"></strong></p>
                <label class="lbl">Nama tampilan</label>
                <input type="text" x-model="p.nama" maxlength="120">
                <button type="button" class="btn sm" @click="saveNama()">Simpan nama</button>

                <hr style="border:0;border-top:1px solid var(--line);margin:1.3rem 0">
                <h3>Ganti kata sandi</h3>
                <label class="lbl">Kata sandi lama</label>
                <input type="password" x-model="passForm.password_lama">
                <label class="lbl">Kata sandi baru (8–72 karakter)</label>
                <input type="password" x-model="passForm.password_baru" minlength="8" maxlength="72">
                <button type="button" class="btn ghost sm" @click="savePassword()">Perbarui kata sandi</button>
            </div>

            <div class="card" x-show="p.role === 'psikolog'">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.6rem">
                    <h3 style="margin:0">Profil publik &amp; tarif praktik</h3>
                    <span class="tag" :class="p.is_profile_complete == 1 ? '' : 'amber'"
                          x-text="p.is_profile_complete == 1 ? 'Tayang di Katalog' : 'Belum Lengkap'"></span>
                </div>
                <label class="lbl">Spesialisasi</label>
                <input type="text" x-model="p.spesialisasi" maxlength="150" placeholder="Mis. Kecemasan, Stres Kerja, Relasi">
                <label class="lbl">Bio singkat</label>
                <textarea x-model="p.bio" rows="3" maxlength="3000"></textarea>
                <div class="grid-2">
                    <div><label class="lbl">Tarif Chat / jam (0 = nonaktif)</label><input type="number" min="0" x-model="p.tarif_chat"></div>
                    <div><label class="lbl">Tarif Audio / jam</label><input type="number" min="0" x-model="p.tarif_audio"></div>
                    <div><label class="lbl">Tarif Video / jam</label><input type="number" min="0" x-model="p.tarif_video"></div>
                    <div><label class="lbl">Tarif Tatap Muka / jam</label><input type="number" min="0" x-model="p.tarif_tatap_muka"></div>
                </div>

                <label class="lbl">Alamat praktik <span class="small" style="font-weight:500">(klik peta / geser pin untuk mengisi otomatis)</span></label>
                <input type="text" x-model="p.alamat_praktik" maxlength="255" placeholder="Contoh: Jl. Kaliurang Km 10, Sleman, Yogyakarta" style="margin-bottom:.45rem">

                <div style="display:flex;gap:.45rem;flex-wrap:wrap;margin-bottom:.5rem">
                    <input type="search" x-model="mapQuery" @keydown.enter.prevent="searchMap()" placeholder="Cari jalan / area di peta..." style="flex:1;min-width:170px;margin:0;padding:.5rem .75rem;font-size:.86rem">
                    <button type="button" class="btn ghost sm" :disabled="mapBusy" @click="searchMap()">Cari</button>
                    <button type="button" class="btn ghost sm" :disabled="mapBusy" @click="useMyLocation()">Lokasi saya</button>
                </div>

                <div id="practice-map" style="width:100%;height:260px;border-radius:14px;border:1px solid var(--line);overflow:hidden;z-index:1;margin-bottom:.45rem;background:var(--surf2)"></div>

                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.4rem;margin-bottom:.4rem">
                    <span class="small" x-text="mapBusy ? 'Mencari alamat dari peta...' : (mapCoords ? 'Titik pin: ' + mapCoords : 'Klik peta untuk menentukan titik')"></span>
                </div>

                <div class="chips" style="margin:0 0 .9rem">
                    <template x-for="ap in alamatPresets" :key="ap.label">
                        <button type="button" class="chip" style="font-size:.76rem;padding:.28rem .68rem"
                                :class="(p.alamat_praktik || '').includes(ap.label) ? 'on' : ''"
                                @click="applyPreset(ap)"
                                x-text="ap.label"></button>
                    </template>
                </div>

                <label class="note" style="display:flex;gap:.5rem;align-items:center;margin-bottom:1.1rem;cursor:pointer">
                    <input type="checkbox" x-model="p.izinkan_3_jam">
                    <span>Izinkan pemesanan durasi 3 jam berurutan</span>
                </label>
                <button type="button" class="btn" @click="savePsiProfil()">Simpan profil psikolog</button>
            </div>
        </div>
    </template>
</main>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
