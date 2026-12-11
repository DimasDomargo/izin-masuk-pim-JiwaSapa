/**
 * ============================================================================
 * JIWASAPA — MODUL LOGIKA FRONTEND & INTERAKSI UI/UX (app.js)
 * Mencakup:
 * 1. State Kalender Real 4 Minggu (Asia/Jakarta - WIB)
 * 2. Kriptografi AES-256-CBC (Web Crypto API) untuk Jurnal & Toples Mood
 * 3. Autentikasi Inline (Masuk, Daftar Pasien, Lupa Password)
 * 4. Direktori Psikolog, Matriks Pemesanan 4 Minggu, Midtrans Sandbox & E-Ticket
 * 5. Portal Pasien (Jadwal Saya, Reschedule, Pembatalan 0% Refund, ZegoCloud)
 * 6. Refleksi Diri Interaktif (GAD-7, PHQ-9, PSS-10) 100% Client-Side
 * 7. Portal Psikolog (Matriks Rowspan, Evaluasi Gmail, Profil & Pendapatan)
 * 8. Portal Admin (Kesehatan Sistem, Undangan, Audit Refund 100%, Anonimisasi)
 * ============================================================================
 */

const $ = s => document.querySelector(s);
const rp = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

const BASE_DATE = (window.JIWASAPA_CONFIG && window.JIWASAPA_CONFIG.baseDateIso) || '2026-11-23';
const HARI = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
const HARI_FULL = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const HOURS = Array.from({ length: 14 }, (_, i) => i + 7); // 07:00 - 20:00 WIB

function parseISO(str) {
  const [y, m, d] = str.split('-').map(Number);
  return new Date(y, m - 1, d);
}
function toISO(dt) {
  return `${dt.getFullYear()}-${String(dt.getMonth() + 1).padStart(2, '0')}-${String(dt.getDate()).padStart(2, '0')}`;
}
function addDays(str, n) {
  const d = parseISO(str);
  d.setDate(d.getDate() + n);
  return toISO(d);
}
function fmtShort(str) {
  const d = parseISO(str);
  return `${HARI[d.getDay()]}, ${d.getDate()} ${BULAN[d.getMonth()]}`;
}
function fmtLong(str) {
  const d = parseISO(str);
  return `${HARI_FULL[d.getDay()]}, ${d.getDate()} ${BULAN[d.getMonth()]} ${d.getFullYear()}`;
}
function fmtHour(h) {
  return `${String(h).padStart(2, '0')}:00`;
}

// Kalender Real 4 Minggu (28 Hari: H+0 s.d. H+27)
const DAYS_28 = Array.from({ length: 28 }, (_, i) => {
  const iso = addDays(BASE_DATE, i);
  const d = parseISO(iso);
  return {
    idx: i,
    week: Math.floor(i / 7),
    dow: i % 7,
    iso,
    dayNum: d.getDate(),
    month: BULAN[d.getMonth()],
    dayShort: HARI[d.getDay()]
  };
});

const MODES = {
  chat: { label: 'Chat', desc: 'Percakapan teks langsung di ruang sementara, tanpa kamera dan tanpa mikrofon.' },
  audio: { label: 'Audio', desc: 'Obrolan suara dua arah yang tenang, ditemani ruang teks sementara.' },
  video: { label: 'Video', desc: 'Tatap muka daring lewat kamera & suara, tanpa perekaman layar.' },
  tatap_muka: { label: 'Tatap muka', desc: 'Bertemu langsung di lokasi praktik, dilengkapi chat koordinasi H-24 jam.' }
};

const DB = {
  role: 'guest',
  user: null,
  route: 'beranda',
  theme: 'light',
  offlineSmtp: false,
  simMode: true,
  psiWeekTab: 0,

  users: [
    { id: 1, nama: 'Rania Putri', email: 'pasien@gmail.com', pass: '123', role: 'pasien', active: 1 },
    { id: 2, nama: 'Dimas Prakoso', email: 'dimas.prakoso@gmail.com', pass: 'password123', role: 'pasien', active: 1 },
    { id: 101, nama: 'Andika Pratama', email: 'psikolog@gmail.com', pass: '123', role: 'psikolog', active: 1 },
    { id: 102, nama: 'Raras Wulandari', email: 'raras.wulandari@gmail.com', pass: 'password123', role: 'psikolog', active: 1 },
    { id: 103, nama: 'Bima Santoso', email: 'bima.santoso@gmail.com', pass: 'password123', role: 'psikolog', active: 1 },
    { id: 901, nama: 'Admin JiwaSapa', email: 'admin@gmail.com', pass: '123', role: 'admin', active: 1 }
  ],

  psikolog: [
    {
      id: 101,
      nama: 'Andika Pratama',
      email: 'psikolog@gmail.com',
      fokus: 'Kecemasan, stres kerja & kelelahan emosional',
      cerita: 'Mendampingi kamu mengurai rasa cemas, tekanan pekerjaan, dan menemukan ritme keseharian yang lebih tenang.',
      warna: '#1f7a83',
      aktif: { chat: true, audio: true, video: true, tatap_muka: true },
      tarif: { chat: 85000, audio: 110000, video: 140000, tatap_muka: 210000 },
      izin3Jam: true,
      alamat: 'Klinik JiwaSapa Menteng, Jl. Cikini Raya No. 45, Ruang 2B'
    },
    {
      id: 102,
      nama: 'Raras Wulandari',
      email: 'raras.wulandari@gmail.com',
      fokus: 'Relasi interpersonal, keluarga & kepercayaan diri',
      cerita: 'Ruang ngobrol yang hangat untuk memahami dinamika hubungan, komunikasi asertif, dan penerimaan diri.',
      warna: '#d97757',
      aktif: { chat: true, audio: true, video: true, tatap_muka: false },
      tarif: { chat: 75000, audio: 100000, video: 130000, tatap_muka: 190000 },
      izin3Jam: false,
      alamat: ''
    },
    {
      id: 103,
      nama: 'Bima Santoso',
      email: 'bima.santoso@gmail.com',
      fokus: 'Suasana hati, motivasi & transisi fase hidup',
      cerita: 'Membantu menata ulang langkah saat suasana hati terasa berat, kehilangan arah, atau menghadapi perubahan besar.',
      warna: '#3c7a6e',
      aktif: { chat: true, audio: false, video: true, tatap_muka: true },
      tarif: { chat: 80000, audio: 105000, video: 135000, tatap_muka: 200000 },
      izin3Jam: true,
      alamat: 'Ruang Konseling Senopati, Jl. Suryo No. 18, Lantai 2'
    }
  ],

  slots: [],

  bookings: [
    {
      id: 501,
      kode: 'JS-2411-01',
      pasienId: 1,
      psikologId: 101,
      mode: 'video',
      tanggal: addDays(BASE_DATE, 1),
      jamInt: 10,
      durasi: 2,
      total: 280000,
      status: 'paid',
      rescheduled: false,
      cancelledAt: null,
      evaluasiTerkirim: false
    },
    {
      id: 502,
      kode: 'JS-2611-02',
      pasienId: 1,
      psikologId: 101,
      mode: 'tatap_muka',
      tanggal: addDays(BASE_DATE, 3),
      jamInt: 14,
      durasi: 1,
      total: 210000,
      status: 'paid',
      rescheduled: true,
      cancelledAt: null,
      evaluasiTerkirim: false
    },
    {
      id: 503,
      kode: 'JS-2311-03',
      pasienId: 1,
      psikologId: 102,
      mode: 'audio',
      tanggal: BASE_DATE,
      jamInt: 9,
      durasi: 1,
      total: 100000,
      status: 'completed',
      rescheduled: false,
      cancelledAt: null,
      evaluasiTerkirim: false
    },
    {
      id: 504,
      kode: 'JS-2311-04',
      pasienId: 2,
      psikologId: 101,
      mode: 'chat',
      tanggal: BASE_DATE,
      jamInt: 13,
      durasi: 2,
      total: 170000,
      status: 'completed',
      rescheduled: false,
      cancelledAt: null,
      evaluasiTerkirim: false
    }
  ],

  pembayaran: [
    { id: 1, bookingId: 501, invoice: 'INV/JS/0501', metode: 'QRIS (Midtrans Sandbox)', jumlah: 280000, status: 'paid', refund: 0 },
    { id: 2, bookingId: 502, invoice: 'INV/JS/0502', metode: 'BCA Virtual Account', jumlah: 210000, status: 'paid', refund: 0 },
    { id: 3, bookingId: 503, invoice: 'INV/JS/0503', metode: 'GoPay Sandbox', jumlah: 100000, status: 'paid', refund: 0 },
    { id: 4, bookingId: 504, invoice: 'INV/JS/0504', metode: 'BNI Virtual Account', jumlah: 170000, status: 'paid', refund: 0 }
  ],

  jurnal: [],
  jurnalPlain: {},

  ulasan: [
    { id: 1, bookingId: 503, pasienNama: 'Rania Putri', psikologId: 102, rating: 5, komentar: 'Obrolannya tenang banget dan tidak terburu-buru. Rasanya lega setelah bercerita.' },
    { id: 2, bookingId: 504, pasienNama: 'Dimas Prakoso', psikologId: 101, rating: 5, komentar: 'Langkah-langkah praktis yang didiskusikan mudah diterapkan pas lagi penuh pikiran di kantor.' }
  ],

  tiket: [
    {
      id: 1,
      kode: 'TKT-01',
      userId: 1,
      userNama: 'Rania Putri',
      jenis: 'Pertanyaan Umum',
      subjek: 'Cetak E-Ticket ke PDF',
      pesan: 'Halo Admin, apakah E-Ticket bisa langsung disimpan jadi PDF dari browser?',
      balasan: 'Halo Rania, bisa banget. Buka E-Ticket di menu Jadwal Saya lalu tekan tombol Cetak / Simpan PDF.',
      status: 'answered'
    },
    {
      id: 2,
      kode: 'TKT-02',
      userId: 2,
      userNama: 'Dimas Prakoso',
      jenis: 'Permintaan Hapus Akun (Anonimisasi)',
      subjek: 'Permohonan Penghapusan Data Pribadi',
      pesan: 'Saya ingin mengajukan penghapusan data pribadi akun karena semua sesi saya sudah selesai.',
      balasan: null,
      status: 'open'
    }
  ],

  notifikasi: [
    { id: 1, userId: 1, judul: 'E-Ticket Terbit (JS-2411-01)', pesan: 'Sesi Video bersama Andika Pratama siap. Salinan invoice juga dikirim ke Gmail.', route: 'jadwal', read: false },
    { id: 2, userId: 101, judul: 'Pesanan Baru (JS-2411-01)', pesan: 'Rania Putri menjadwalkan sesi Video (2 jam).', route: 'psi_matriks', read: false }
  ],

  undangan: [
    { id: 1, email: 'psikolog@gmail.com', token: 'INV-JS-9941A', status: 'used', exp: '20 Nov 2026' },
    { id: 2, email: 'laras.wijaya@gmail.com', token: 'INV-JS-7728B', status: 'pending', exp: '30 Des 2026' }
  ],

  artikel: [
    {
      id: 1,
      judul: 'Mengenali tanda burnout sebelum tubuh kehabisan tenaga',
      kategori: 'Jeda & Istirahat',
      warna: '#1f7a83',
      ringkas: 'Kelelahan yang tidak hilang meski sudah tidur panjang bisa jadi sinyal lembut bahwa pikiranmu butuh ruang bernapas.',
      isi: 'Burnout sering datang pelan-pelan: mulai dari sulit fokus pada hal sederhana, mudah tersinggung, hingga merasa berjarak dari aktivitas yang biasanya disukai. Memberi izin pada diri sendiri untuk mengambil jeda 10 menit tanpa layar dan bercerita dengan orang yang tepat adalah langkah awal yang baik.'
    },
    {
      id: 2,
      judul: 'Latihan grounding 5-4-3-2-1 saat pikiran mulai berpacu',
      kategori: 'Menenangkan Diri',
      warna: '#d97757',
      ringkas: 'Teknik sederhana memakai panca indera untuk menarik perhatianmu kembali ke momen saat ini secara perlahan.',
      isi: 'Saat rasa khawatir datang tiba-tiba, coba amati 5 benda di sekitarmu, sentuh 4 tekstur yang berbeda, dengarkan 3 suara lembut, kenali 2 aroma, dan tarik 1 napas panjang. Cara ini membantu tubuh merasa lebih aman.'
    },
    {
      id: 3,
      judul: 'Kenapa tidur teratur membantu suasana hati lebih stabil',
      kategori: 'Ritme Harian',
      warna: '#3c7a6e',
      ringkas: 'Jam tidur yang konsisten memberi kesempatan bagi otak untuk merapikan emosi yang menumpuk sepanjang hari.',
      isi: 'Tidur bukan sekadar istirahat fisik. Pada fase tidur nyenyak, otak memproses ulang pengalaman emosional harian sehingga keesokan paginya kita lebih siap merespons situasi tanpa mudah kewalahan.'
    }
  ]
};

/**
 * ============================================================================
 * KRIPTOGRAFI AES-256-CBC (WEB CRYPTO API) UNTUK JURNAL & TOPLES MOOD
 * ============================================================================
 */
async function getAesKey(userId) {
  const enc = new TextEncoder();
  const mat = enc.encode(`JIWASAPA_MASTER_KEY::USER_${userId}`);
  const digest = await crypto.subtle.digest('SHA-256', mat);
  return crypto.subtle.importKey('raw', digest, { name: 'AES-CBC' }, false, ['encrypt', 'decrypt']);
}
const toHex = b => Array.from(b).map(x => x.toString(16).padStart(2, '0')).join('');

async function encryptJurnal(userId, judul, isi) {
  const key = await getAesKey(userId);
  const iv = crypto.getRandomValues(new Uint8Array(16));
  const enc = new TextEncoder();
  const c1 = await crypto.subtle.encrypt({ name: 'AES-CBC', iv }, key, enc.encode(judul));
  const c2 = await crypto.subtle.encrypt({ name: 'AES-CBC', iv }, key, enc.encode(isi));
  return { iv: toHex(iv), judulEnc: toHex(new Uint8Array(c1)), isiEnc: toHex(new Uint8Array(c2)) };
}

function initData() {
  DB.psikolog.forEach(p => {
    DAYS_28.forEach(d => {
      HOURS.forEach(h => {
        let status = 'available';
        if (d.dow === 6 && h >= 16) status = 'blocked';
        if (p.id === 101 && d.idx === 1 && h === 13) status = 'blocked';
        DB.slots.push({ psikologId: p.id, tanggal: d.iso, hour: h, status, bookingId: null });
      });
    });
  });

  DB.bookings.forEach(b => {
    for (let i = 0; i < b.durasi; i++) {
      const s = findSlot(b.psikologId, b.tanggal, b.jamInt + i);
      if (s) { s.status = 'booked'; s.bookingId = b.id; }
    }
  });

  (async () => {
    const yesterday = addDays(BASE_DATE, -1);
    const enc1 = await encryptJurnal(1, 'Suasana hati: Baik', 'Setelah ngobrol pagi tadi, kepala rasanya tidak sepenuh kemarin. Mau coba tidur lebih awal malam ini.');
    DB.jurnal.push({
      id: 1,
      pasienId: 1,
      mood: 4,
      pemicu: ['😴 Tidur', '💼 Kerja'],
      hariIso: yesterday,
      waktu: `${fmtShort(yesterday)} • 20:15 WIB`,
      ...enc1
    });
    DB.jurnalPlain[1] = {
      judul: 'Suasana hati: Baik',
      isi: 'Setelah ngobrol pagi tadi, kepala rasanya tidak sepenuh kemarin. Mau coba tidur lebih awal malam ini.'
    };
  })();
}

const findSlot = (psiId, tgl, h) => DB.slots.find(s => s.psikologId === psiId && s.tanggal === tgl && s.hour === h);
const findPsi = id => DB.psikolog.find(p => p.id === Number(id));
const findUser = id => DB.users.find(u => u.id === Number(id));

function toast(msg) {
  const t = $('#toast');
  t.textContent = msg;
  t.classList.add('on');
  clearTimeout(toast.t);
  toast.t = setTimeout(() => t.classList.remove('on'), 3200);
}

function openModal(html, wide = false) {
  $('#modal-box').className = wide ? 'modal wide' : 'modal';
  $('#mb').innerHTML = html;
  $('#ov').classList.add('on');
}
function closeModal() { $('#ov').classList.remove('on'); }
$('#cx').onclick = closeModal;
$('#ov').onclick = e => { if (e.target.id === 'ov') closeModal(); };
addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

function toggleTheme() {
  DB.theme = DB.theme === 'light' ? 'dark' : 'light';
  document.documentElement.setAttribute('data-theme', DB.theme);
  toast(DB.theme === 'dark' ? 'Mode gelap teduh aktif' : 'Mode terang teduh aktif');
}

/**
 * ============================================================================
 * NAVIGASI & PERAN PENGGUNA
 * ============================================================================
 */
function logout() {
  DB.user = null;
  DB.role = 'guest';
  authCallback = null;
  go('beranda');
  toast('Kamu sudah keluar akun.');
}

function go(route) {
  DB.route = route;
  scrollTo({ top: 0, behavior: 'smooth' });
  render();
}

function getNavMenu() {
  if (DB.role === 'pasien') {
    return [
      ['beranda', 'Beranda'],
      ['psikolog', 'Psikolog'],
      ['jadwal', 'Jadwal saya'],
      ['jurnal', 'Jurnal mood'],
      ['refleksi', 'Refleksi diri'],
      ['artikel', 'Artikel'],
      ['bantuan', 'Bantuan']
    ];
  }
  if (DB.role === 'psikolog') {
    return [
      ['psi_matriks', 'Matriks 4 minggu'],
      ['psi_riwayat', 'Sesi & evaluasi Gmail'],
      ['psi_profil', 'Profil & tarif'],
      ['psi_pendapatan', 'Pendapatan'],
      ['bantuan', 'Tiket bantuan']
    ];
  }
  if (DB.role === 'admin') {
    return [
      ['adm_sistem', 'Kesehatan sistem'],
      ['adm_undangan', 'Undangan psikolog'],
      ['adm_keuangan', 'Audit & refund'],
      ['adm_tiket', 'Tiket & anonimisasi']
    ];
  }
  return [
    ['beranda', 'Beranda'],
    ['psikolog', 'Psikolog'],
    ['jurnal', 'Jurnal mood'],
    ['refleksi', 'Refleksi diri'],
    ['artikel', 'Artikel'],
    ['bantuan', 'Bantuan']
  ];
}

function renderHeader() {
  const menu = getNavMenu();
  $('#nav').innerHTML = menu.map(([id, label]) =>
    `<button type="button" class="${DB.route === id ? 'on' : ''}" onclick="go('${id}')">${label}</button>`
  ).join('');

  if (!DB.user) {
    $('#hright').innerHTML = `<button type="button" class="btn ghost sm" onclick="openAuthModal()">Masuk / Daftar</button>`;
  } else {
    const myNotif = DB.notifikasi.filter(n => n.userId === DB.user.id);
    const unread = myNotif.filter(n => !n.read).length;
    $('#hright').innerHTML = `
      <button type="button" class="icon-btn" onclick="openNotifModal()" aria-label="Notifikasi">
        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
        ${unread ? `<span class="badge-dot">${unread}</span>` : ''}
      </button>
      <button type="button" class="btn ghost sm" onclick="go('akun')">Halo, ${DB.user.nama.split(' ')[0]}</button>
    `;
  }
}

function openNotifModal() {
  const list = DB.notifikasi.filter(n => n.userId === DB.user.id);
  list.forEach(n => { n.read = true; });
  renderHeader();
  openModal(`
    <h3>Notifikasi lonceng</h3>
    <p class="note">Pembaruan jadwal, E-Ticket, evaluasi Gmail, dan balasan tiket bantuan.</p>
    ${list.length ? list.map(n => `
      <div class="card" style="margin-bottom:.65rem;padding:1rem">
        <strong style="display:block;margin-bottom:.2rem">${n.judul}</strong>
        <p class="note" style="margin:0 0 .5rem">${n.pesan}</p>
        ${n.route ? `<button type="button" class="btn ghost sm" onclick="closeModal();go('${n.route}')">Buka halaman &rarr;</button>` : ''}
      </div>
    `).join('') : '<p class="note">Belum ada pemberitahuan baru.</p>'}
  `);
}

/**
 * ============================================================================
 * MODAL AUTENTIKASI INLINE
 * ============================================================================
 */
let authCallback = null;

function requireAuth(cb) {
  if (DB.role === 'pasien' && DB.user) { cb(); return; }
  authCallback = cb;
  openAuthModal(false);
}

function openAuthModal(isReg = false) {
  openModal(`
    <h3>${isReg ? 'Buat akun baru' : 'Masuk dulu ya'}</h3>
    <p class="note">Terbuka lintas usia. Cukup pakai alamat Gmail aktif tanpa perlu dokumen klinis.</p>
    <div class="chips">
      <button type="button" class="chip ${!isReg ? 'on' : ''}" onclick="openAuthModal(false)">Masuk</button>
      <button type="button" class="chip ${isReg ? 'on' : ''}" onclick="openAuthModal(true)">Daftar pasien</button>
    </div>

    ${isReg ? `
      <label class="lbl">Nama lengkap</label>
      <input type="text" id="au-nama" placeholder="Tulis nama panggilan atau nama lengkap" />
    ` : ''}

    <label class="lbl">Alamat Gmail aktif</label>
    <input type="email" id="au-email" placeholder="nama@gmail.com"  />

    <label class="lbl">Password</label>
    <input type="password" id="au-pass" placeholder="${isReg ? 'Minimal 8 karakter' : 'Password'}"  />

    ${isReg ? `
      <label class="note" style="display:flex;gap:.5rem;align-items:flex-start;margin-bottom:.9rem;cursor:pointer">
        <input type="checkbox" id="au-ok" style="margin-top:.25rem" />
        <span>Saya menyetujui <strong>Kebijakan Privasi &amp; Ketentuan Layanan</strong> JiwaSapa serta memahami bahwa platform ini tidak menyimpan rekam medis.</span>
      </label>
    ` : `
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.9rem;flex-wrap:wrap;gap:.4rem">
        <button type="button" class="small" style="color:var(--pri2);font-weight:600" onclick="openForgotModal()">Lupa password?</button>
      </div>
    `}

    <p id="au-err" class="small" style="color:var(--warnink);font-weight:600"></p>
    <button type="button" class="btn" style="width:100%" onclick="submitAuth(${isReg})">${isReg ? 'Daftar & lanjutkan' : 'Masuk sekarang'}</button>
  `);
}

function submitAuth(isReg) {
  const email = $('#au-email').value.trim().toLowerCase();
  const pass = $('#au-pass').value;
  const err = $('#au-err');

  if (!/^[^@\s]+@gmail\.com$/i.test(email)) {
    err.textContent = 'Gunakan alamat Gmail yang aktif ya.';
    return;
  }
  if (isReg && pass.length < 8) {
    err.textContent = 'Password minimal 8 karakter.';
    return;
  }

  if (isReg) {
    const nama = $('#au-nama').value.trim();
    if (!nama || !$('#au-ok').checked) {
      err.textContent = 'Lengkapi nama dan centang persetujuan kebijakan privasi dulu.';
      return;
    }
    if (DB.users.some(u => u.email === email)) {
      err.textContent = 'Gmail ini sudah terdaftar. Silakan masuk.';
      return;
    }
    const baru = { id: DB.users.length + 10, nama, email, pass, role: 'pasien', active: 1 };
    DB.users.push(baru);
    DB.user = baru;
    DB.role = 'pasien';
    closeModal();
    toast(`Selamat datang, ${nama}!`);
  } else {
    const u = DB.users.find(x => x.email === email && x.pass === pass && x.active === 1);
    if (!u) {
      err.textContent = 'Gmail atau password belum cocok, atau akun sedang nonaktif.';
      return;
    }
    DB.user = u;
    DB.role = u.role;
    closeModal();
    toast(`Halo lagi, ${u.nama}!`);
  }

  if (authCallback) {
    const fn = authCallback;
    authCallback = null;
    render();
    fn();
  } else {
    if (DB.role === 'psikolog') DB.route = 'psi_matriks';
    if (DB.role === 'admin') DB.route = 'adm_sistem';
    render();
  }
}

function openForgotModal() {
  openModal(`
    <h3>Atur ulang password</h3>
    <p class="note">Masukkan alamat Gmail terdaftar. Kami akan mengirimkan kata sandi sementara acak ke kotak masuk Gmail Anda.</p>
    <label class="lbl">Alamat Gmail terdaftar</label>
    <input type="email" id="fp-email" value="pasien@gmail.com" />
    <button type="button" class="btn" onclick="submitForgot()">Kirim password sementara</button>
  `);
}

function submitForgot() {
  const email = $('#fp-email').value.trim().toLowerCase();
  const u = DB.users.find(x => x.email === email && x.active === 1);
  if (!u) {
    toast('Gmail tersebut belum terdaftar.');
    return;
  }
  const temp = 'JS' + Math.floor(100000 + Math.random() * 900000);
  u.pass = temp;
  closeModal();
  toast(`Password sementara (${temp}) terkirim ke ${email}`);
}

/**
 * ============================================================================
 * BERANDA
 * ============================================================================
 */
function renderBeranda() {
  return `
    <div class="hero">
      <div>
        <h1>Ruang aman untuk mulai bercerita.</h1>
        <p class="note" style="font-size:1.05rem;max-width:54ch">
          Pesan sesi dengan psikolog lewat chat, suara, video, atau tatap muka pada kalender real 4 minggu. Belum yakin perlu bicara? Coba dulu refleksi diri gratis—tanpa login dan tanpa menyimpan jawabanmu.
        </p>
        <div style="display:flex;gap:.65rem;flex-wrap:wrap;margin-top:1.2rem">
          <button type="button" class="btn" onclick="go('refleksi')">Coba refleksi diri</button>
          <button type="button" class="btn ghost" onclick="go('psikolog')">Lihat psikolog</button>
        </div>
      </div>
      <div class="blobs" aria-hidden="true">
        <i class="blob"></i>
        <i class="blob"></i>
        <i class="blob"></i>
      </div>
    </div>

    <div class="sec">
      <h2>Lagi merasakan apa?</h2>
      <div class="topik-grid">
        <button type="button" class="topik" onclick="go('psikolog')"><i>😣</i>Stres</button>
        <button type="button" class="topik" onclick="go('psikolog')"><i>😟</i>Cemas</button>
        <button type="button" class="topik" onclick="go('psikolog')"><i>😔</i>Depresi</button>
        <button type="button" class="topik" onclick="go('psikolog')"><i>🤝</i>Hubungan</button>
        <button type="button" class="topik" onclick="go('psikolog')"><i>🌧️</i>Trauma</button>
        <button type="button" class="topik" onclick="go('psikolog')"><i>💼</i>Karier</button>
      </div>
    </div>

    <div class="sec">
      <h2>Cara mulai, 4 langkah</h2>
      <div class="grid">
        <div class="card"><b class="no">1</b><h3>Refleksi diri</h3><p class="note">Isi tes singkat, tanpa login.</p></div>
        <div class="card"><b class="no">2</b><h3>Masuk akun</h3><p class="note">Daftar dengan Gmail.</p></div>
        <div class="card"><b class="no">3</b><h3>Pilih psikolog</h3><p class="note">Sesuaikan topik dan jadwal.</p></div>
        <div class="card"><b class="no">4</b><h3>Mulai sesi</h3><p class="note">Chat, audio, video, atau tatap muka.</p></div>
      </div>
    </div>

    <div class="sec">
      <h2>Empat cara untuk ngobrol</h2>
      <p class="note">Pilih durasi 1, 2, atau 3 jam sesuai kenyamananmu. Tarif dikunci transparan sejak awal.</p>
      <div class="grid">
        ${Object.values(MODES).map(m => `
          <div class="card hv">
            <h3>${m.label}</h3>
            <p class="note" style="margin:0">${m.desc}</p>
          </div>
        `).join('')}
      </div>
    </div>

    <div class="sec">
      <h2>Cek kondisimu</h2>
      <div class="grid">
        <button type="button" class="pick" style="--c:var(--pri)" onclick="go('refleksi')"><b>GAD-7</b>Kecemasan</button>
        <button type="button" class="pick" style="--c:var(--accent)" onclick="go('refleksi')"><b>PHQ-9</b>Depresi</button>
        <button type="button" class="pick" style="--c:var(--amber-ink)" onclick="go('refleksi')"><b>PSS-10</b>Stres</button>
      </div>
    </div>

    <div class="sec">
      <h2>Privasi yang dijaga tanpa ribet</h2>
      <div class="grid">
        <div class="card">
          <h3>Tanpa rekam medis</h3>
          <p class="note" style="margin:0">JiwaSapa mengatur jadwal dan pendampingan awal. Catatan klinis tidak disimpan di server.</p>
        </div>
        <div class="card">
          <h3>Sesi sementara</h3>
          <p class="note" style="margin:0">Obrolan teks, suara, dan video tidak direkam dan langsung lenyap setelah sesi berakhir.</p>
        </div>
        <div class="card">
          <h3>Jurnal mood pribadi</h3>
          <p class="note" style="margin:0">Catatan suasana hatimu dienkripsi khusus untukmu. Psikolog maupun admin tidak bisa membacanya.</p>
        </div>
      </div>
    </div>
  `;
}

/**
 * ============================================================================
 * JURNAL MOOD & TOPLES MOOD BERANIMASI (AES-256-CBC)
 * ============================================================================
 */
const MOOD_OPTS = [
  { v: 1, ico: '😔', lbl: 'Berat', c: '#d97757', msg: 'Peluk virtual dulu. Hari berat itu valid, dan kamu sudah hebat bertahan sejauh ini.' },
  { v: 2, ico: '😕', lbl: 'Kurang baik', c: '#e59f5b', msg: 'Nggak apa-apa kalau energi lagi turun. Pelan-pelan saja hari ini.' },
  { v: 3, ico: '😐', lbl: 'Biasa saja', c: '#6f969e', msg: 'Hari yang datar juga bagian dari ritme. Ambil jeda sebentar kalau butuh.' },
  { v: 4, ico: '🙂', lbl: 'Baik', c: '#3a9b8e', msg: 'Senang dengarnya! Semoga ketenangan kecil ini menemani harimu.' },
  { v: 5, ico: '😄', lbl: 'Senang banget', c: '#1f7a83', msg: 'Ikut senang! Nikmati momen hangat ini dan simpan energinya di toplesmu.' }
];

const TRIGGERS = [
  '😴 Tidur', '💼 Kerja', '📚 Belajar', '🏡 Keluarga', '💛 Pasangan',
  '🤝 Teman', '🚶 Gerak badan', '🍲 Makan', '💰 Keuangan', '🌦️ Cuaca'
];

let jurnalDraft = { mood: 4, pemicu: [], catatan: '' };
let jarJustDroppedId = null;
let showCipherMap = {};

function toggleJurnalTrigger(label) {
  const idx = jurnalDraft.pemicu.indexOf(label);
  if (idx >= 0) jurnalDraft.pemicu.splice(idx, 1);
  else jurnalDraft.pemicu.push(label);
  render();
}

function calcStreak(list) {
  if (!list.length) return 0;
  const dates = [...new Set(list.map(x => x.hariIso))].sort().reverse();
  let streak = 1;
  for (let i = 1; i < dates.length; i++) {
    const prev = parseISO(dates[i - 1]);
    const curr = parseISO(dates[i]);
    const diff = Math.round((prev - curr) / 86400000);
    if (diff === 1) streak++;
    else break;
  }
  return streak;
}

function renderJurnal() {
  const uid = DB.user ? DB.user.id : 0;
  const list = DB.jurnal.filter(j => j.pasienId === uid);
  const selMood = MOOD_OPTS.find(m => m.v === jurnalDraft.mood) || MOOD_OPTS[3];
  const streak = calcStreak(list);
  const recent7 = Array.from({ length: 7 }, (_, i) => {
    const iso = addDays(BASE_DATE, i - 6);
    const d = parseISO(iso);
    const found = list.find(x => x.hariIso === iso);
    return { iso, day: HARI[d.getDay()], moodObj: found ? MOOD_OPTS.find(m => m.v === found.mood) : null };
  });
  const jarOrbs = list.slice(0, 15).reverse();

  return `
    <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:.8rem;margin-bottom:1.1rem">
      <div>
        <h2 style="margin-bottom:.25rem">Jurnal mood</h2>
        <p class="note" style="margin:0">Satu ketukan, kurang dari 10 detik. Catatan pasien dienkripsi AES-256-CBC sehingga psikolog maupun admin tidak bisa membacanya.</p>
      </div>
      ${!DB.user ? `<span class="tag amber">Mode pratinjau tamu · Simpan ke akun untuk enkripsi permanen</span>` : `<span class="tag">Terenkripsi AES-256-CBC</span>`}
    </div>

    <div class="grid-2" style="align-items:start">
      <div class="card">
        <h3>Hari ini kamu merasa gimana?</h3>

        <div class="mood-row">
          ${MOOD_OPTS.map(m => `
            <button type="button" class="mood-btn ${jurnalDraft.mood === m.v ? 'on' : ''}" style="--mc:${m.c}" onclick="jurnalDraft.mood=${m.v};render()">
              <span class="m-ico">${m.ico}</span>
              <span class="m-lbl">${m.lbl}</span>
            </button>
          `).join('')}
        </div>

        <div class="warm-reply" style="--mc:${selMood.c}">
          ${selMood.msg}
        </div>

        <label class="lbl">Apa yang paling berpengaruh? <span class="small" style="font-weight:400">(boleh pilih lebih dari satu)</span></label>
        <div class="trig-wrap">
          ${TRIGGERS.map(tr => `
            <button type="button" class="trig-chip ${jurnalDraft.pemicu.includes(tr) ? 'on' : ''}" onclick="toggleJurnalTrigger('${tr}')">${tr}</button>
          `).join('')}
        </div>

        <textarea id="jr-isi" rows="3" placeholder="Mau cerita singkat? (boleh dikosongkan)" oninput="jurnalDraft.catatan=this.value">${jurnalDraft.catatan}</textarea>

        <div style="display:flex;align-items:center;justify-content:space-between;gap:.6rem;flex-wrap:wrap">
          <button type="button" class="btn" onclick="saveJurnal()">Masukkan ke toples mood</button>
          <span class="small">${DB.user ? 'Tersimpan privat di akunmu' : 'Perlu masuk akun saat menyimpan'}</span>
        </div>
      </div>

      <div class="card" style="text-align:center">
        <div style="display:flex;justify-content:space-around;margin-bottom:.4rem">
          <div>
            <div style="font:800 1.6rem 'Bricolage Grotesque',sans-serif;color:var(--pri)">${jarOrbs.length}</div>
            <span class="small">butir di toples</span>
          </div>
          <div>
            <div style="font:800 1.6rem 'Bricolage Grotesque',sans-serif;color:var(--accent)">${streak} hari</div>
            <span class="small">beruntun</span>
          </div>
        </div>

        <div class="jar-stage">
          <div class="jar-lid ${jarJustDroppedId ? 'open' : ''}" id="jar-lid"></div>
          <div class="jar-neck"></div>
          <div class="jar-body" title="Kumpulan suasana hatimu">
            ${jarOrbs.length ? jarOrbs.map((item, idx) => {
              const mo = MOOD_OPTS.find(m => m.v === item.mood) || MOOD_OPTS[3];
              const isNew = item.id === jarJustDroppedId;
              return `
                <div class="jar-orb ${isNew ? 'drop-in' : ''}" style="--oc:${mo.c};--dl:${(idx % 5) * 0.35}s" title="${mo.lbl} · ${item.waktu}">
                  ${mo.ico}
                </div>
              `;
            }).join('') : `<span class="small" style="margin:auto;padding:0 1rem">Toples masih kosong. Pilih mood hari ini lalu masukkan ke dalam toples.</span>`}
          </div>
        </div>

        <div class="week-dots">
          ${recent7.map(d => `
            <div>
              <div class="w-dot" style="${d.moodObj ? `background:color-mix(in srgb, ${d.moodObj.c} 18%, var(--surf));border-color:${d.moodObj.c}` : ''}">
                ${d.moodObj ? d.moodObj.ico : ''}
              </div>
              <span class="small" style="font-size:.72rem">${d.day}</span>
            </div>
          `).join('')}
        </div>

        <p class="small" style="margin:.4rem 0 0">
          ${list.length >= 2 ? 'Setiap perasaan yang kamu akui membantu mengenali ritme dirimu pelan-pelan.' : 'Isi beberapa hari dan kumpulan suasana hatimu akan memenuhi toples ini.'}
        </p>
      </div>
    </div>

    ${list.length ? `
      <div class="sec" style="margin-top:2rem">
        <h3>Jejak catatanmu</h3>
        <div class="grid">
          ${list.map(j => {
            const mo = MOOD_OPTS.find(m => m.v === j.mood) || MOOD_OPTS[3];
            const p = DB.jurnalPlain[j.id] || { judul: `Suasana hati: ${mo.lbl}`, isi: '' };
            const raw = !!showCipherMap[j.id];
            return `
              <div class="card">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;margin-bottom:.45rem">
                  <span class="tag" style="background:color-mix(in srgb, ${mo.c} 16%, var(--surf));color:${mo.c}">${mo.ico} ${mo.lbl}</span>
                  <button type="button" class="small" style="color:var(--pri2);font-weight:600" onclick="showCipherMap[${j.id}]=!showCipherMap[${j.id}];render()">
                    ${raw ? 'Sembunyikan sandi' : 'Lihat enkripsi'}
                  </button>
                </div>
                ${j.pemicu && j.pemicu.length ? `
                  <div style="margin-bottom:.45rem">${j.pemicu.map(t => `<span class="tag mut" style="font-size:.72rem">${t}</span>`).join('')}</div>
                ` : ''}
                ${p.isi ? `<p class="note" style="margin-bottom:.45rem">${p.isi}</p>` : `<p class="small" style="font-style:italic;margin-bottom:.45rem">Tanpa catatan teks tambahan.</p>`}
                <span class="small">${j.waktu}</span>
                ${raw ? `
                  <div class="alert calm" style="font-family:monospace;font-size:.72rem;word-break:break-all;margin-top:.6rem">
                    AES-256-CBC IV: ${j.iv}<br>Cipher: ${j.isiEnc}
                  </div>
                ` : ''}
              </div>
            `;
          }).join('')}
        </div>
      </div>
    ` : ''}
  `;
}

async function saveJurnal() {
  requireAuth(async () => {
    const mo = MOOD_OPTS.find(m => m.v === jurnalDraft.mood) || MOOD_OPTS[3];
    const isi = (jurnalDraft.catatan || '').trim();
    const judul = `Suasana hati: ${mo.lbl}`;
    const enc = await encryptJurnal(DB.user.id, judul, isi || '(Check-in cepat tanpa teks)');
    const id = Date.now();

    DB.jurnal.unshift({
      id,
      pasienId: DB.user.id,
      mood: mo.v,
      pemicu: [...jurnalDraft.pemicu],
      hariIso: BASE_DATE,
      waktu: `${fmtShort(BASE_DATE)} • 20:30 WIB`,
      ...enc
    });
    DB.jurnalPlain[id] = { judul, isi };
    jarJustDroppedId = id;
    jurnalDraft.catatan = '';
    jurnalDraft.pemicu = [];

    render();
    toast(`${mo.ico} Mood "${mo.lbl}" masuk ke toples & terenkripsi aman!`);
    setTimeout(() => {
      jarJustDroppedId = null;
      const lid = $('#jar-lid');
      if (lid) lid.classList.remove('open');
    }, 950);
  });
}

/**
 * ============================================================================
 * DIREKTORI PSIKOLOG & MATRIKS PEMESANAN KALENDER REAL 4 MINGGU
 * ============================================================================
 */
let searchNama = '';
let filterMode = '';
let bookDraft = null;

function renderPsikologList() {
  const list = DB.psikolog.filter(p => {
    const matchNama = p.nama.toLowerCase().includes(searchNama.toLowerCase());
    const matchMode = !filterMode || p.aktif[filterMode];
    return matchNama && matchMode;
  });

  return `
    <h2>Temukan psikolog</h2>
    <p class="note">Pilih teman cerita yang sesuai dengan kebutuhan dan jadwalmu pada kalender 4 minggu ke depan.</p>

    <input type="search" placeholder="Cari nama psikolog..." value="${searchNama}" oninput="searchNama=this.value;render()" />

    <div class="chips">
      ${['', ...Object.keys(MODES)].map(k => `
        <button type="button" class="chip ${filterMode === k ? 'on' : ''}" onclick="filterMode='${k}';render()">
          ${k ? MODES[k].label : 'Semua mode'}
        </button>
      `).join('')}
    </div>

    <div class="grid">
      ${list.length ? list.map(p => {
        const aktifKeys = Object.keys(MODES).filter(k => p.aktif[k]);
        const minTarif = Math.min(...aktifKeys.map(k => p.tarif[k]));
        const revs = DB.ulasan.filter(u => u.psikologId === p.id);
        const avg = revs.length ? (revs.reduce((a, b) => a + b.rating, 0) / revs.length).toFixed(1) : 'Baru';

        return `
          <div class="card hv" style="display:flex;flex-direction:column;justify-content:space-between">
            <div>
              <div style="display:flex;gap:.85rem;align-items:center;margin-bottom:.8rem">
                <div class="ava" style="background:${p.warna}">${p.nama[0]}</div>
                <div>
                  <h3 style="margin:0">${p.nama}</h3>
                  <span class="small">&#9733; ${avg} (${revs.length} ulasan)</span>
                </div>
              </div>
              <p style="font-weight:600;font-size:.9rem;margin-bottom:.35rem">${p.fokus}</p>
              <p class="note" style="font-size:.86rem">${p.cerita}</p>
              <div style="margin-bottom:.6rem">
                ${aktifKeys.map(k => `<span class="tag">${MODES[k].label} · ${rp(p.tarif[k])}/jam</span>`).join('')}
              </div>
              ${p.aktif.tatap_muka && p.alamat ? `<p class="small">Lokasi: ${p.alamat}</p>` : ''}
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:.5rem;margin-top:.8rem;padding-top:.8rem;border-top:1px solid var(--line)">
              <span class="small">Mulai <strong>${rp(minTarif)}</strong>/jam</span>
              <button type="button" class="btn sm" onclick="openBookingModal(${p.id})">Jadwalkan sesi</button>
            </div>
          </div>
        `;
      }).join('') : `<p class="note">Belum ada psikolog yang cocok dengan pencarianmu. Coba ubah kata kunci atau filter mode.</p>`}
    </div>
  `;
}

function openBookingModal(psiId) {
  const p = findPsi(psiId);
  const firstMode = Object.keys(MODES).find(k => p.aktif[k]);
  bookDraft = { psiId: p.id, mode: firstMode, durasi: 1, week: 0, tanggal: null, startH: null };
  drawBookingModal();
}

function canBookConsecutive(psiId, tanggal, startH, durasi) {
  if (startH + durasi > 21) return false;
  for (let i = 0; i < durasi; i++) {
    const s = findSlot(psiId, tanggal, startH + i);
    if (!s || s.status !== 'available') return false;
  }
  return true;
}

function drawBookingModal() {
  const d = bookDraft;
  const p = findPsi(d.psiId);
  const aktifKeys = Object.keys(MODES).filter(k => p.aktif[k]);
  const durasiList = p.izin3Jam ? [1, 2, 3] : [1, 2];
  if (!durasiList.includes(d.durasi)) d.durasi = 1;
  if (d.tanggal && d.startH !== null && !canBookConsecutive(p.id, d.tanggal, d.startH, d.durasi)) {
    d.tanggal = null;
    d.startH = null;
  }

  const weekDays = DAYS_28.slice(d.week * 7, d.week * 7 + 7);
  const totalHarga = p.tarif[d.mode] * d.durasi;
  const revs = DB.ulasan.filter(u => u.psikologId === p.id);

  openModal(`
    <h3>Jadwalkan sesi bersama ${p.nama}</h3>
    <p class="note" style="margin-bottom:.7rem">${p.fokus}</p>

    <label class="lbl">1. Pilih mode layanan</label>
    <div class="chips">
      ${aktifKeys.map(k => `
        <button type="button" class="chip ${d.mode === k ? 'on' : ''}" onclick="bookDraft.mode='${k}';drawBookingModal()">
          ${MODES[k].label} (${rp(p.tarif[k])}/jam)
        </button>
      `).join('')}
    </div>

    ${d.mode === 'tatap_muka' ? `
      <div class="alert calm" style="padding:.7rem .95rem;font-size:.85rem">
        <strong>Lokasi praktik:</strong> ${p.alamat}<br>
        Setelah lunas, kamu mendapat ruang <strong>Chat Koordinasi</strong> yang aktif H-24 jam hingga sesi selesai.
      </div>
    ` : ''}

    <label class="lbl">2. Pilih durasi sesi</label>
    <div class="chips">
      ${durasiList.map(n => `
        <button type="button" class="chip ${d.durasi === n ? 'on' : ''}" onclick="bookDraft.durasi=${n};drawBookingModal()">
          ${n} jam (${n * 60} menit)
        </button>
      `).join('')}
    </div>

    <label class="lbl">3. Pilih tanggal &amp; jam mulai (Kalender Real 4 Minggu · 07:00–21:00 WIB)</label>
    <div class="chips">
      ${[0, 1, 2, 3].map(w => {
        const s = DAYS_28[w * 7];
        const e = DAYS_28[w * 7 + 6];
        return `<button type="button" class="chip ${d.week === w ? 'on' : ''}" onclick="bookDraft.week=${w};drawBookingModal()">Minggu ${w + 1} (${s.dayNum} ${s.month}–${e.dayNum} ${e.month})</button>`;
      }).join('')}
    </div>

    <div class="matrix-wrap" style="max-height:300px;margin-bottom:.8rem">
      <table class="matrix">
        <thead>
          <tr>
            <th>Jam WIB</th>
            ${weekDays.map(day => `<th>${day.dayShort}<br><span class="small">${day.dayNum} ${day.month}</span></th>`).join('')}
          </tr>
        </thead>
        <tbody>
          ${HOURS.map(h => `
            <tr>
              <td class="hour-col">${fmtHour(h)}</td>
              ${weekDays.map(day => {
                const ok = canBookConsecutive(p.id, day.iso, h, d.durasi);
                const picked = d.tanggal === day.iso && d.startH !== null && h >= d.startH && h < d.startH + d.durasi;
                if (picked) {
                  return `<td><button type="button" class="mslot picked">${h === d.startH ? 'Mulai' : `+${h - d.startH}j`}</button></td>`;
                }
                if (!ok) {
                  return `<td><button type="button" class="mslot off" disabled>Tutup</button></td>`;
                }
                return `<td><button type="button" class="mslot avail" onclick="bookDraft.tanggal='${day.iso}';bookDraft.startH=${h};drawBookingModal()">Tersedia</button></td>`;
              }).join('')}
            </tr>
          `).join('')}
        </tbody>
      </table>
    </div>

    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.8rem;padding-top:.7rem;border-top:1px solid var(--line)">
      <div>
        <div class="small">${d.tanggal ? `${fmtLong(d.tanggal)} • <strong>${fmtHour(d.startH)}–${fmtHour(d.startH + d.durasi)} WIB</strong>` : 'Pilih salah satu slot hijau di atas'}</div>
        <h3 style="margin:0;color:var(--pri)">Total: ${rp(totalHarga)}</h3>
      </div>
      <button type="button" class="btn" ${!d.tanggal ? 'disabled' : ''} onclick="proceedBooking()">Lanjut pembayaran</button>
    </div>

    ${revs.length ? `
      <div style="margin-top:1.2rem;padding-top:.9rem;border-top:1px solid var(--line)">
        <strong class="small" style="display:block;margin-bottom:.4rem">Cerita dari pasien sebelumnya:</strong>
        ${revs.map(r => `<div class="small" style="margin-bottom:.35rem">&#9733; ${r.rating}/5 · <strong>${r.pasienNama}</strong>: "${r.komentar}"</div>`).join('')}
      </div>
    ` : ''}
  `, true);
}

function proceedBooking() {
  requireAuth(() => openMidtransModal());
}

function openMidtransModal() {
  const d = bookDraft;
  const p = findPsi(d.psiId);
  const total = p.tarif[d.mode] * d.durasi;

  openModal(`
    <span class="tag amber">Midtrans Sandbox</span>
    <h3>Selesaikan pembayaran</h3>
    <p class="note">
      Psikolog: <strong>${p.nama}</strong><br>
      Jadwal: ${fmtLong(d.tanggal)}, ${fmtHour(d.startH)}–${fmtHour(d.startH + d.durasi)} WIB<br>
      Mode: ${MODES[d.mode].label} (${d.durasi} jam)
    </p>

    <div class="card" style="background:var(--bg);margin-bottom:1rem">
      <div style="display:flex;justify-content:space-between;align-items:center">
        <span>Total tagihan</span>
        <strong style="font-size:1.25rem;color:var(--pri)">${rp(total)}</strong>
      </div>
      <label class="lbl" style="margin-top:.7rem">Metode pembayaran simulasi</label>
      <select id="pay-method">
        <option value="QRIS (Midtrans Sandbox)">QRIS Instan</option>
        <option value="BCA Virtual Account">BCA Virtual Account</option>
        <option value="GoPay Sandbox">GoPay</option>
      </select>
    </div>

    <div style="display:flex;gap:.6rem;flex-wrap:wrap;justify-content:flex-end">
      <button type="button" class="btn ghost" onclick="cancelPendingDraft()">Batalkan draf</button>
      <button type="button" class="btn" id="btn-pay" onclick="completePayment()">Bayar sekarang</button>
    </div>
  `);
}

function cancelPendingDraft() {
  bookDraft = null;
  closeModal();
  toast('Draf pesanan dihapus otomatis & slot kembali tersedia.');
}

function completePayment() {
  const d = bookDraft;
  const p = findPsi(d.psiId);
  const metode = $('#pay-method').value;
  const total = p.tarif[d.mode] * d.durasi;
  const newId = DB.bookings.length + 501;
  const kode = `JS-${d.tanggal.slice(8, 10)}${d.tanggal.slice(5, 7)}-${String(newId).slice(-2)}`;

  DB.bookings.unshift({
    id: newId,
    kode,
    pasienId: DB.user.id,
    psikologId: p.id,
    mode: d.mode,
    tanggal: d.tanggal,
    jamInt: d.startH,
    durasi: d.durasi,
    total,
    status: 'paid',
    rescheduled: false,
    cancelledAt: null,
    evaluasiTerkirim: false
  });

  for (let i = 0; i < d.durasi; i++) {
    const s = findSlot(p.id, d.tanggal, d.startH + i);
    if (s) { s.status = 'booked'; s.bookingId = newId; }
  }

  const inv = `INV/${d.tanggal.replace(/-/g, '')}/JS/0${newId}`;
  DB.pembayaran.unshift({ id: DB.pembayaran.length + 1, bookingId: newId, invoice: inv, metode, jumlah: total, status: 'paid', refund: 0 });

  DB.notifikasi.unshift({
    id: Date.now(),
    userId: DB.user.id,
    judul: `E-Ticket Terbit (${kode})`,
    pesan: `Pembayaran ${rp(total)} lunas. Salinan invoice ${inv} juga terkirim ke ${DB.user.email}.`,
    route: 'jadwal',
    read: false
  });
  DB.notifikasi.unshift({
    id: Date.now() + 1,
    userId: p.id,
    judul: `Pesanan Baru (${kode})`,
    pesan: `${DB.user.nama} memesan sesi ${MODES[d.mode].label} (${d.durasi} jam) pada ${fmtShort(d.tanggal)} ${fmtHour(d.startH)} WIB.`,
    route: 'psi_matriks',
    read: false
  });

  bookDraft = null;
  DB.route = 'jadwal';
  render();
  toast('Pembayaran berhasil! E-Ticket & invoice sudah terbit.');
  openTicketModal(newId);
}

/**
 * ============================================================================
 * PORTAL PASIEN: JADWAL SAYA, E-TICKET, RESCHEDULE, PEMBATALAN & ZEGOCLOUD
 * ============================================================================
 */
function renderJadwalPasien() {
  if (!DB.user) return `<div class="card"><p>Silakan masuk dulu sebagai Pasien untuk melihat jadwalmu.</p></div>`;
  const mine = DB.bookings.filter(b => b.pasienId === DB.user.id);
  const nearest = mine.find(b => b.status === 'paid');

  return `
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.8rem;margin-bottom:1.2rem">
      <div>
        <h2 style="margin-bottom:.2rem">Jadwal saya</h2>
        <p class="note" style="margin:0">Pantau agenda 4 minggu ke depan, cetak E-Ticket PDF, atau atur ulang jadwal sebelum sesi dimulai.</p>
      </div>
      <button type="button" class="btn sm" onclick="go('psikolog')">+ Pesan sesi baru</button>
    </div>

    ${nearest ? (() => {
      const p = findPsi(nearest.psikologId);
      return `
        <div class="card" style="background:var(--soft);border-color:var(--pri);margin-bottom:1.5rem">
          <span class="tag">Sesi terdekat</span>
          ${nearest.rescheduled ? `<span class="tag amber">Dijadwal ulang</span>` : ''}
          <h3 style="margin-top:.3rem">${MODES[nearest.mode].label} bersama ${p.nama}</h3>
          <p class="note" style="margin-bottom:.8rem">
            ${fmtLong(nearest.tanggal)} • <strong>${fmtHour(nearest.jamInt)}–${fmtHour(nearest.jamInt + nearest.durasi)} WIB</strong> (${nearest.durasi} jam)
            ${nearest.mode === 'tatap_muka' ? `<br>Lokasi praktik: <strong>${p.alamat}</strong>` : ''}
          </p>
          <div style="display:flex;gap:.5rem;flex-wrap:wrap">
            <button type="button" class="btn sm" onclick="openZegoRoom(${nearest.id})">
              ${nearest.mode === 'tatap_muka' ? 'Chat koordinasi lokasi' : 'Masuk ruang sesi'}
            </button>
            <button type="button" class="btn ghost sm" onclick="openTicketModal(${nearest.id})">E-Ticket / PDF</button>
            <button type="button" class="btn ghost sm" onclick="openRescheduleModal(${nearest.id})">Reschedule</button>
            <button type="button" class="btn warm sm" onclick="openCancelPatientModal(${nearest.id})">Batalkan</button>
          </div>
        </div>
      `;
    })() : ''}

    <div class="card" style="margin-bottom:1.5rem">
      <h3>Kalender agenda 4 minggu</h3>
      <div style="display:flex;gap:.6rem;flex-wrap:wrap;margin-bottom:.8rem">
        <span class="tag">Aktif</span>
        <span class="tag amber">Dijadwal ulang</span>
        <span class="tag mut">Selesai</span>
        <span class="tag warn">Dibatalkan</span>
      </div>
      <div style="overflow-x:auto">
        <div class="cal-grid">
          ${DAYS_28.map(day => {
            const items = mine.filter(b => b.tanggal === day.iso);
            return `
              <div class="cal-cell ${day.iso === BASE_DATE ? 'today' : ''}">
                <div class="small" style="font-weight:700">${day.dayShort}, ${day.dayNum} ${day.month}</div>
                ${items.map(b => {
                  const p = findPsi(b.psikologId);
                  let cls = 'active';
                  if (b.status.startsWith('cancelled')) cls = 'cancel';
                  else if (b.status === 'completed') cls = 'done';
                  else if (b.rescheduled) cls = 'resched';
                  return `
                    <button type="button" class="cal-pill ${cls}" onclick="openTicketModal(${b.id})">
                      ${fmtHour(b.jamInt)} · ${p.nama.split(' ')[0]}
                    </button>
                  `;
                }).join('')}
              </div>
            `;
          }).join('')}
        </div>
      </div>
    </div>

    <div class="grid">
      ${mine.map(b => {
        const p = findPsi(b.psikologId);
        const hasRev = DB.ulasan.some(u => u.bookingId === b.id);
        return `
          <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.4rem">
              <span class="small"><strong>${b.kode}</strong></span>
              ${b.status === 'paid'
                ? (b.rescheduled ? '<span class="tag amber">Dijadwal ulang</span>' : '<span class="tag">Aktif</span>')
                : b.status === 'completed'
                ? '<span class="tag mut">Selesai</span>'
                : '<span class="tag warn">Dibatalkan</span>'}
            </div>
            <h3>${p.nama}</h3>
            <p class="note">${MODES[b.mode].label} (${b.durasi} jam) · ${fmtShort(b.tanggal)}, ${fmtHour(b.jamInt)}–${fmtHour(b.jamInt + b.durasi)} WIB</p>
            <div style="display:flex;gap:.45rem;flex-wrap:wrap">
              <button type="button" class="btn ghost sm" onclick="openTicketModal(${b.id})">E-Ticket</button>
              ${b.status === 'paid' ? `
                <button type="button" class="btn sm" onclick="openZegoRoom(${b.id})">${b.mode === 'tatap_muka' ? 'Chat lokasi' : 'Ruang sesi'}</button>
                <button type="button" class="btn ghost sm" onclick="openRescheduleModal(${b.id})">Reschedule</button>
              ` : ''}
              ${b.status === 'completed' && !hasRev ? `
                <button type="button" class="btn warm sm" onclick="openReviewModal(${b.id})">Beri ulasan</button>
              ` : ''}
            </div>
          </div>
        `;
      }).join('')}
    </div>
  `;
}

function openTicketModal(bookingId) {
  const b = DB.bookings.find(x => x.id === bookingId);
  const p = findPsi(b.psikologId);
  const u = findUser(b.pasienId);
  const pay = DB.pembayaran.find(x => x.bookingId === b.id);
  const isCancel = b.status.startsWith('cancelled');

  openModal(`
    ${isCancel ? `
      <div class="alert">
        <strong>Sesi ini telah dibatalkan (${b.cancelledAt || fmtShort(BASE_DATE)}).</strong><br>
        ${b.status === 'cancelled_refund'
          ? 'Dibatalkan oleh psikolog — pengembalian dana penuh (100% refund) diproses oleh Admin.'
          : 'Dibatalkan oleh pasien — tanpa pengembalian dana (0% refund).'} Akses ruang ZegoCloud telah ditutup.
      </div>
    ` : ''}

    <div class="tick">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;margin-bottom:.7rem">
        <span class="tag ${isCancel ? 'warn' : b.rescheduled ? 'amber' : ''}">
          ${isCancel ? 'Dibatalkan' : b.rescheduled ? 'Dijadwal ulang' : 'Lunas'}
        </span>
        <span class="small">Invoice: <strong>${pay ? pay.invoice : '-'}</strong></span>
      </div>
      <h3>E-Ticket ${b.kode}</h3>
      <p class="note">
        <strong>Psikolog:</strong> ${p.nama}<br>
        <strong>Pasien:</strong> ${u.nama} (${u.email})<br>
        <strong>Jadwal:</strong> ${fmtLong(b.tanggal)} · ${fmtHour(b.jamInt)}–${fmtHour(b.jamInt + b.durasi)} WIB<br>
        <strong>Layanan:</strong> ${MODES[b.mode].label} (${b.durasi} jam) · Total <strong>${rp(b.total)}</strong>
      </p>
      ${b.mode === 'tatap_muka' ? `
        <p class="small"><strong>Lokasi praktik:</strong> ${p.alamat}. Gunakan tombol Chat Koordinasi (aktif H-24 jam) untuk konfirmasi kedatangan tanpa nomor pribadi.</p>
      ` : `
        <p class="small">Ruang ZegoCloud bersifat sementara tanpa perekaman dan aktif sesuai jadwal sesi.</p>
      `}
    </div>

    <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:1rem" class="noprint">
      <button type="button" class="btn" onclick="print()">Cetak / simpan PDF</button>
      ${!isCancel && b.status === 'paid' ? `<button type="button" class="btn ghost" onclick="openZegoRoom(${b.id})">${b.mode === 'tatap_muka' ? 'Chat koordinasi' : 'Masuk ruang sesi'}</button>` : ''}
      <button type="button" class="btn ghost" onclick="closeModal()">Tutup</button>
    </div>
  `);
}

let reschedDraft = null;

function openRescheduleModal(bookingId) {
  const b = DB.bookings.find(x => x.id === bookingId);
  reschedDraft = { bookingId: b.id, week: 0, tanggal: null, startH: null };
  drawRescheduleModal();
}

function drawRescheduleModal() {
  const b = DB.bookings.find(x => x.id === reschedDraft.bookingId);
  const p = findPsi(b.psikologId);
  const weekDays = DAYS_28.slice(reschedDraft.week * 7, reschedDraft.week * 7 + 7);

  openModal(`
    <h3>Reschedule sesi ${b.kode}</h3>
    <p class="note">Gratis tanpa bayar ulang untuk psikolog (<strong>${p.nama}</strong>), mode (<strong>${MODES[b.mode].label}</strong>), dan durasi (<strong>${b.durasi} jam</strong>) yang sama.</p>

    <div class="chips">
      ${[0, 1, 2, 3].map(w => `<button type="button" class="chip ${reschedDraft.week === w ? 'on' : ''}" onclick="reschedDraft.week=${w};drawRescheduleModal()">Minggu ${w + 1}</button>`).join('')}
    </div>

    <div class="matrix-wrap" style="max-height:280px;margin-bottom:.8rem">
      <table class="matrix">
        <thead>
          <tr>
            <th>Jam WIB</th>
            ${weekDays.map(d => `<th>${d.dayShort}<br><span class="small">${d.dayNum} ${d.month}</span></th>`).join('')}
          </tr>
        </thead>
        <tbody>
          ${HOURS.map(h => `
            <tr>
              <td class="hour-col">${fmtHour(h)}</td>
              ${weekDays.map(d => {
                const ok = canBookConsecutive(p.id, d.iso, h, b.durasi);
                const picked = reschedDraft.tanggal === d.iso && reschedDraft.startH !== null && h >= reschedDraft.startH && h < reschedDraft.startH + b.durasi;
                if (picked) return `<td><button type="button" class="mslot picked">Baru</button></td>`;
                if (!ok) return `<td><button type="button" class="mslot off" disabled>—</button></td>`;
                return `<td><button type="button" class="mslot avail" onclick="reschedDraft.tanggal='${d.iso}';reschedDraft.startH=${h};drawRescheduleModal()">Pilih</button></td>`;
              }).join('')}
            </tr>
          `).join('')}
        </tbody>
      </table>
    </div>

    <div style="display:flex;justify-content:space-between;align-items:center;gap:.6rem;flex-wrap:wrap">
      <span class="small">${reschedDraft.tanggal ? `Jadwal baru: <strong>${fmtShort(reschedDraft.tanggal)}, ${fmtHour(reschedDraft.startH)} WIB</strong>` : 'Pilih slot baru di tabel'}</span>
      <button type="button" class="btn" ${!reschedDraft.tanggal ? 'disabled' : ''} onclick="confirmReschedule()">Simpan jadwal baru</button>
    </div>
  `, true);
}

function confirmReschedule() {
  const b = DB.bookings.find(x => x.id === reschedDraft.bookingId);
  for (let i = 0; i < b.durasi; i++) {
    const oldS = findSlot(b.psikologId, b.tanggal, b.jamInt + i);
    if (oldS) { oldS.status = 'available'; oldS.bookingId = null; }
  }
  for (let i = 0; i < b.durasi; i++) {
    const newS = findSlot(b.psikologId, reschedDraft.tanggal, reschedDraft.startH + i);
    if (newS) { newS.status = 'booked'; newS.bookingId = b.id; }
  }
  b.tanggal = reschedDraft.tanggal;
  b.jamInt = reschedDraft.startH;
  b.rescheduled = true;

  DB.notifikasi.unshift({
    id: Date.now(),
    userId: b.psikologId,
    judul: `Pasien Reschedule (${b.kode})`,
    pesan: `Jadwal dipindahkan ke ${fmtShort(b.tanggal)} pukul ${fmtHour(b.jamInt)} WIB.`,
    route: 'psi_matriks',
    read: false
  });

  closeModal();
  render();
  toast('Jadwal berhasil dipindahkan & pemberitahuan terkirim.');
}

function openCancelPatientModal(bookingId) {
  const b = DB.bookings.find(x => x.id === bookingId);
  openModal(`
    <h3>Batalkan sesi ${b.kode}?</h3>
    <div class="alert">
      <strong>Perhatian: Tidak ada pengembalian dana (0% refund).</strong><br>
      Pembatalan oleh pasien membuat biaya <strong>${rp(b.total)}</strong> hangus. Kalau hanya berhalangan di jam tersebut, kamu bisa memindahkan jadwal secara gratis lewat <strong>Reschedule</strong>.
    </div>
    <div style="display:flex;gap:.6rem;flex-wrap:wrap;justify-content:flex-end">
      <button type="button" class="btn" onclick="openRescheduleModal(${b.id})">Reschedule saja (gratis)</button>
      <button type="button" class="btn danger" onclick="confirmCancelPatient(${b.id})">Tetap batalkan sesi</button>
    </div>
  `);
}

function confirmCancelPatient(bookingId) {
  const b = DB.bookings.find(x => x.id === bookingId);
  for (let i = 0; i < b.durasi; i++) {
    const s = findSlot(b.psikologId, b.tanggal, b.jamInt + i);
    if (s) { s.status = 'available'; s.bookingId = null; }
  }
  b.status = 'cancelled_no_refund';
  b.cancelledAt = `${fmtShort(BASE_DATE)}, 20:28 WIB`;
  const pay = DB.pembayaran.find(x => x.bookingId === b.id);
  if (pay) pay.status = 'forfeited';

  closeModal();
  render();
  toast('Sesi dibatalkan. Akses ruang ZegoCloud dicabut.');
  openTicketModal(b.id);
}

let zegoChat = [];
function openZegoRoom(bookingId) {
  const b = DB.bookings.find(x => x.id === bookingId);
  const p = findPsi(b.psikologId);

  if (b.status.startsWith('cancelled')) {
    openModal(`
      <div class="alert">
        <strong>403 Forbidden — Ruang sesi ditutup</strong><br>
        Sesi ${b.kode} sudah dibatalkan sehingga akses ruang ZegoCloud dicabut otomatis.
      </div>
      <button type="button" class="btn ghost" onclick="closeModal()">Tutup</button>
    `);
    return;
  }

  zegoChat = [{ dari: p.nama, teks: 'Halo, selamat datang di ruang sementara JiwaSapa. Percakapan ini tidak direkam dan tidak disimpan setelah sesi berakhir.' }];
  drawZegoRoom(b, p);
}

function drawZegoRoom(b, p) {
  const textOnly = b.mode === 'chat' || b.mode === 'tatap_muka';
  openModal(`
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;margin-bottom:.7rem">
      <div>
        <span class="tag">${b.mode === 'tatap_muka' ? 'Chat koordinasi lokasi' : MODES[b.mode].label}</span>
        <span class="small">ZegoCloud Ephemeral • Tanpa rekam</span>
      </div>
      <span class="small"><strong>${b.kode}</strong></span>
    </div>

    <div class="zego-box">
      ${!textOnly ? `
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem;margin-bottom:.8rem">
          <div style="background:#1c3139;border-radius:14px;padding:1.1rem;text-align:center">
            <div class="ava" style="background:${p.warna};margin:0 auto .4rem">${p.nama[0]}</div>
            <strong style="font-size:.9rem">${p.nama}</strong>
            <div class="small" style="color:#8ad4da">${b.mode === 'video' ? 'Kamera & suara aktif' : 'Suara aktif (tanpa kamera)'}</div>
          </div>
          <div style="background:#1c3139;border-radius:14px;padding:1.1rem;text-align:center">
            <div class="ava" style="background:#d97757;margin:0 auto .4rem">${DB.user.nama[0]}</div>
            <strong style="font-size:.9rem">${DB.user.nama}</strong>
            <div class="small" style="color:#8ad4da">${b.mode === 'video' ? 'Kamera Anda aktif' : 'Kamera dinonaktifkan'}</div>
          </div>
        </div>
      ` : `
        <p class="small" style="color:#9fb8c0;margin-bottom:.6rem">Kamera dan mikrofon dikunci nonaktif untuk mode ini.</p>
      `}

      <div style="max-height:190px;overflow-y:auto;margin-bottom:.6rem">
        ${zegoChat.map(m => `
          <div class="zego-msg">
            <strong style="color:#7ad3db;font-size:.8rem">${m.dari}</strong>
            <div style="margin-top:.15rem">${m.teks}</div>
          </div>
        `).join('')}
      </div>

      <div style="display:flex;gap:.5rem">
        <input type="text" id="zg-in" placeholder="Tulis pesan sementara..." style="margin:0;background:#1c3139;border-color:#2f4c57;color:#fff" onkeydown="if(event.key==='Enter')sendZego(${b.id})" />
        <button type="button" class="btn sm" onclick="sendZego(${b.id})">Kirim</button>
      </div>
    </div>
  `);
}

function sendZego(bookingId) {
  const inp = $('#zg-in');
  const txt = inp.value.trim();
  if (!txt) return;
  const b = DB.bookings.find(x => x.id === bookingId);
  const p = findPsi(b.psikologId);
  zegoChat.push({ dari: DB.user.nama, teks: txt });
  drawZegoRoom(b, p);
}

function openReviewModal(bookingId) {
  const b = DB.bookings.find(x => x.id === bookingId);
  const p = findPsi(b.psikologId);
  openModal(`
    <h3>Beri ulasan untuk ${p.nama}</h3>
    <label class="lbl">Penilaian (1–5 bintang)</label>
    <select id="rv-star">
      <option value="5">&#9733;&#9733;&#9733;&#9733;&#9733; (5 — Sangat membantu)</option>
      <option value="4">&#9733;&#9733;&#9733;&#9733; (4 — Membantu)</option>
      <option value="3">&#9733;&#9733;&#9733; (3 — Cukup)</option>
      <option value="2">&#9733;&#9733; (2 — Kurang)</option>
      <option value="1">&#9733; (1 — Tidak sesuai)</option>
    </select>
    <label class="lbl">Cerita singkatmu</label>
    <textarea id="rv-txt" rows="3" placeholder="Bagaimana perasaanmu setelah sesi ini?"></textarea>
    <button type="button" class="btn" onclick="submitReview(${b.id})">Kirim ulasan</button>
  `);
}

function submitReview(bookingId) {
  const b = DB.bookings.find(x => x.id === bookingId);
  const rating = Number($('#rv-star').value);
  const komentar = $('#rv-txt').value.trim() || 'Sesi berjalan nyaman dan menenangkan.';
  DB.ulasan.unshift({ id: DB.ulasan.length + 1, bookingId: b.id, pasienNama: DB.user.nama, psikologId: b.psikologId, rating, komentar });
  closeModal();
  render();
  toast('Terima kasih! Ulasanmu sudah tampil di profil psikolog.');
}

/**
 * ============================================================================
 * REFLEKSI DIRI INTERAKTIF (GAD-7, PHQ-9, PSS-10) — 100% CLIENT-SIDE
 * ============================================================================
 */
const O3 = ['Tidak pernah', 'Beberapa hari', 'Lebih dari separuh waktu', 'Hampir setiap hari'];
const O4 = ['Tidak pernah', 'Hampir tidak pernah', 'Kadang-kadang', 'Cukup sering', 'Sangat sering'];
const QUIZZES = {
  gad: {
    n: 'GAD-7',
    d: 'Tingkat kecemasan',
    c: '#1f7a83',
    per: 'Dalam 2 minggu terakhir, seberapa sering kamu terganggu oleh hal berikut?',
    o: O3,
    max: 21,
    q: [
      'Merasa gugup, cemas, atau tegang',
      'Tidak bisa berhenti atau mengendalikan rasa khawatir',
      'Terlalu mengkhawatirkan banyak hal',
      'Sulit untuk bersantai',
      'Gelisah sampai sulit duduk diam',
      'Mudah kesal atau mudah marah',
      'Merasa takut seolah sesuatu yang buruk akan terjadi'
    ],
    r: [[4, 'Minimal', '#48a999'], [9, 'Ringan', '#8bc378'], [14, 'Sedang', '#e8b949'], [21, 'Berat', '#d97757']]
  },
  phq: {
    n: 'PHQ-9',
    d: 'Suasana hati',
    c: '#d97757',
    per: 'Dalam 2 minggu terakhir, seberapa sering kamu terganggu oleh hal berikut?',
    o: O3,
    max: 27,
    q: [
      'Kurang berminat atau bergairah melakukan sesuatu',
      'Merasa sedih, murung, atau putus asa',
      'Sulit tidur, sering terbangun, atau tidur terlalu banyak',
      'Merasa lelah atau kurang berenergi',
      'Nafsu makan menurun atau berlebihan',
      'Merasa buruk tentang diri sendiri atau merasa gagal',
      'Sulit berkonsentrasi',
      'Bergerak atau bicara sangat lambat, atau justru sangat gelisah',
      'Terpikir lebih baik mati atau ingin melukai diri sendiri'
    ],
    r: [[4, 'Minimal', '#48a999'], [9, 'Ringan', '#8bc378'], [14, 'Sedang', '#e8b949'], [19, 'Cukup berat', '#e39656'], [27, 'Berat', '#d97757']]
  },
  pss: {
    n: 'PSS-10',
    d: 'Stres yang dirasakan',
    c: '#3c7a6e',
    per: 'Dalam sebulan terakhir, seberapa sering kamu merasakan hal berikut?',
    o: O4,
    max: 40,
    rev: [3, 4, 6, 7],
    q: [
      'Kesal karena sesuatu yang terjadi tak terduga',
      'Merasa tidak mampu mengendalikan hal-hal penting dalam hidup',
      'Merasa gugup dan stres',
      'Yakin dengan kemampuanmu menangani masalah pribadi',
      'Merasa segala sesuatu berjalan sesuai harapan',
      'Merasa tidak sanggup menyelesaikan semua yang harus dikerjakan',
      'Mampu mengendalikan rasa kesal dalam hidup',
      'Merasa berada di atas segala sesuatu',
      'Marah karena hal-hal di luar kendalimu',
      'Merasa kesulitan menumpuk begitu tinggi hingga tak teratasi'
    ],
    r: [[13, 'Rendah', '#48a999'], [26, 'Sedang', '#e8b949'], [40, 'Tinggi', '#d97757']]
  }
};

const TIPS = [
  'Kondisimu terlihat baik saat ini. Pertahankan rutinitas tidur, gerak, dan bertemu orang yang kamu percaya.',
  'Ada beberapa tanda yang layak diperhatikan. Coba atur jeda harian, latihan napas, dan catat perasaanmu di jurnal.',
  'Gejalanya cukup terasa dalam keseharian. Berbicara dengan psikolog bisa membantumu menemukan cara yang pas.',
  'Gejalanya terasa berat. Sebaiknya segera berbicara dengan psikolog atau tenaga profesional.'
];

const CHEERS = [
  'Mulai yang bagus',
  'Jawab sejujurnya saja, tidak ada nilai benar atau salah',
  'Pelan-pelan, kamu sudah di jalur',
  'Separuh jalan, terus ya',
  'Sedikit lagi selesai',
  'Satu pertanyaan terakhir'
];

let quizState = null;

function renderRefleksi() {
  if (!quizState) {
    return `
      <h2>Refleksi diri</h2>
      <p class="note">Pilih satu alat. Semua dihitung di browsermu—jawabanmu tidak dikirim atau disimpan ke database. Cukup 2 sampai 3 menit.</p>
      <div class="picker">
        ${Object.entries(QUIZZES).map(([k, t]) => `
          <button type="button" class="pick" style="--c:${t.c}" onclick="startQuiz('${k}')">
            <b>${t.n}</b>
            <h3>${t.d}</h3>
            <p class="note" style="margin:0">${t.q.length} pertanyaan · gratis tanpa login</p>
          </button>
        `).join('')}
      </div>
    `;
  }

  const t = QUIZZES[quizState.k];
  const n = t.q.length;
  const i = quizState.i;

  if (i < n) {
    const run = quizState.a.reduce((a, b) => a + b, 0);
    const hue = 185 - Math.min(1, run / (i || 1) / (t.o.length - 1)) * 155;
    return `
      <div class="stage">
        <div class="orbwrap">
          <div class="orb" style="--h:${hue}"></div>
          <span class="small" style="margin-top:.9rem;display:block">Tarik napas pelan...</span>
        </div>
        <div>
          <div class="pbar"><i style="width:${(i / n) * 100}%"></i></div>
          <p class="small" style="margin:0 0 .2rem">${t.n} · pertanyaan ${i + 1} dari ${n}</p>
          <p class="note" style="margin:0">${t.per}</p>
          <div class="q qin">${t.q[i]}</div>
          ${t.o.map((opt, idx) => `
            <button type="button" class="opt" id="qopt-${idx}" onclick="pickQuizAns(${idx})">
              <kbd>${idx + 1}</kbd>
              <span>${opt}</span>
            </button>
          `).join('')}
          <div style="display:flex;justify-content:space-between;align-items:center;margin-top:.8rem;flex-wrap:wrap;gap:.5rem">
            <button type="button" class="chip" onclick="prevQuizAns()" ${i ? '' : 'disabled style="opacity:.4"'}>Kembali</button>
            <span class="cheer">${CHEERS[Math.min(5, Math.floor((i / n) * 6))]}</span>
          </div>
        </div>
      </div>
    `;
  }

  const sc = quizState.a.reduce((s, v, idx) => s + (t.rev && t.rev.includes(idx) ? 4 - v : v), 0);
  const ci = t.r.findIndex(r => sc <= r[0]);
  const cat = t.r[ci];
  const lv = Math.min(3, Math.round((ci / (t.r.length - 1)) * 3));
  const crisis = quizState.k === 'phq' && quizState.a[8] > 0;

  setTimeout(() => animateQuizResult(sc, t.max), 30);

  return `
    <div class="card qin" style="text-align:center;max-width:680px;margin:auto;padding:2rem 1.5rem">
      <h2>Hasil ${t.n}</h2>
      <div class="ring" id="rg" style="--rc:${cat[2]}">
        <div><span><span id="nm">0</span><small>dari ${t.max}</small></span></div>
      </div>
      <h3 style="margin-top:1.1rem">Tingkat: ${cat[1]}</h3>

      <div class="scale">
        ${t.r.map(r => `<span style="background:${r[2]}"></span>`).join('')}
        <i class="mark" id="mk"></i>
      </div>
      <p class="small" style="display:flex;justify-content:space-between;margin:0 0 1.1rem">
        ${t.r.map(r => `<span>${r[1]}</span>`).join('')}
      </p>

      <p style="margin:0 auto 1rem;max-width:52ch">${TIPS[lv]}</p>

      ${crisis ? `
        <div class="alert" style="text-align:left">
          <strong>Kamu tidak sendirian.</strong> Kamu memilih jawaban pada pertanyaan tentang pikiran menyakiti diri. Hubungi layanan krisis <strong>119 ext. 8</strong> atau <strong>112</strong>, atau datangi orang yang kamu percaya sekarang.
        </div>
      ` : ''}

      <p class="small" style="margin:0 auto 1.3rem">Hasil ini bukan diagnosis medis dan tidak disimpan ke database.</p>
      <div style="display:flex;gap:.6rem;justify-content:center;flex-wrap:wrap">
        <button type="button" class="btn" onclick="go('psikolog')">Lihat psikolog</button>
        <button type="button" class="btn ghost" onclick="quizState=null;render()">Coba alat lain</button>
      </div>
    </div>
  `;
}

function startQuiz(key) {
  quizState = { k: key, i: 0, a: [], lock: false };
  render();
}

function pickQuizAns(val) {
  if (!quizState || quizState.lock) return;
  quizState.lock = true;
  const btn = $(`#qopt-${val}`);
  if (btn) btn.classList.add('sel');
  quizState.a[quizState.i] = val;
  setTimeout(() => {
    quizState.lock = false;
    quizState.i++;
    render();
  }, 360);
}

function prevQuizAns() {
  if (quizState && quizState.i > 0) {
    quizState.i--;
    quizState.a.length = quizState.i;
    render();
  }
}

function animateQuizResult(sc, max) {
  const el = $('#nm');
  const rg = $('#rg');
  const mk = $('#mk');
  if (!el || !rg || !mk) return;
  const tg = (sc / max) * 100;
  requestAnimationFrame(() => { mk.style.left = `calc(${Math.min(tg, 98)}% - 2px)`; });
  let n = 0;
  const iv = setInterval(() => {
    n = Math.min(sc, n + Math.max(1, sc / 25));
    el.textContent = Math.round(n);
    rg.style.setProperty('--p', (n / max) * 100);
    if (n >= sc) clearInterval(iv);
  }, 30);
}

addEventListener('keydown', e => {
  if (DB.route === 'refleksi' && quizState && quizState.i < QUIZZES[quizState.k].q.length && /^[1-5]$/.test(e.key)) {
    if ($('#ov').classList.contains('on')) return;
    const idx = Number(e.key) - 1;
    if (QUIZZES[quizState.k].o[idx] !== undefined) pickQuizAns(idx);
  }
});

/**
 * ============================================================================
 * ARTIKEL & HALAMAN BANTUAN
 * ============================================================================
 */
function renderArtikel() {
  return `
    <h2>Bacaan psikoedukasi</h2>
    <p class="note">Diperbarui otomatis dari sumber tepercaya, dengan kumpulan artikel bawaan yang tetap bisa dibaca saat offline.</p>
    <div class="grid" style="margin-top:1.2rem">
      ${DB.artikel.map(a => `
        <div class="card hv" style="display:flex;flex-direction:column;justify-content:space-between">
          <div>
            <div style="height:8px;border-radius:9px;background:${a.warna};margin-bottom:1rem"></div>
            <span class="tag">${a.kategori}</span>
            <h3>${a.judul}</h3>
            <p class="note">${a.ringkas}</p>
          </div>
          <button type="button" class="btn ghost sm" style="align-self:flex-start" onclick="openArtikelModal(${a.id})">Baca lengkap</button>
        </div>
      `).join('')}
    </div>
  `;
}

function openArtikelModal(id) {
  const a = DB.artikel.find(x => x.id === id);
  openModal(`
    <span class="tag">${a.kategori}</span>
    <h3>${a.judul}</h3>
    <p style="line-height:1.75">${a.isi}</p>
    <button type="button" class="btn ghost sm" onclick="closeModal()">Tutup bacaan</button>
  `);
}

function renderBantuan() {
  const myTickets = DB.user ? DB.tiket.filter(t => t.userId === DB.user.id) : [];
  return `
    <h2>Bantuan &amp; ketentuan layanan</h2>

    <div class="alert">
      <strong>Bantuan darurat nasional.</strong> Jika kamu atau orang di dekatmu dalam bahaya atau krisis mendesak, segera hubungi layanan krisis Kemenkes <strong>119 ext. 8</strong>, darurat nasional <strong>112</strong>, atau SAPA <strong>129</strong>.
    </div>

    <div class="grid-2" style="margin-top:1.5rem">
      <div>
        <h3>Pertanyaan umum</h3>
        <details open>
          <summary>Bagaimana kalau pasien membatalkan sesi?</summary>
          <p class="note" style="margin-top:.5rem">Pembatalan oleh pasien bersifat hangus (0% refund). Gunakan <strong>Reschedule</strong> agar jadwalmu pindah tanpa biaya tambahan.</p>
        </details>
        <details>
          <summary>Kapan saya bisa reschedule?</summary>
          <p class="note" style="margin-top:.5rem">Kapan saja sebelum jam mulai sesi tiba, gratis untuk psikolog, mode, dan durasi yang sama.</p>
        </details>
        <details>
          <summary>Kalau psikolog yang berhalangan dan membatalkan?</summary>
          <p class="note" style="margin-top:.5rem">Dana dikembalikan 100% dan tercatat otomatis di laporan audit Admin.</p>
        </details>
        <details>
          <summary>Apakah isi sesi dan evaluasi disimpan di database?</summary>
          <p class="note" style="margin-top:.5rem">Tidak. Ruang sesi ZegoCloud bersifat sementara, dan evaluasi pasca-sesi dikirim psikolog langsung ke Gmail kamu.</p>
        </details>
        <details>
          <summary>Bagaimana menghapus akun saya?</summary>
          <p class="note" style="margin-top:.5rem">Kirim tiket bantuan di samping. Data pribadimu akan dianonimkan bila sudah tidak ada sesi aktif.</p>
        </details>
      </div>

      <div class="card">
        <h3>Kirim tiket bantuan</h3>
        <p class="note">Balasan admin akan langsung muncul di ikon lonceng notifikasi.</p>
        <label class="lbl">Kategori</label>
        <select id="tk-jenis">
          <option value="Pertanyaan Umum">Pertanyaan umum &amp; teknis</option>
          <option value="Permintaan Hapus Akun (Anonimisasi)">Permintaan hapus akun (anonimisasi)</option>
        </select>
        <label class="lbl">Subjek</label>
        <input type="text" id="tk-sub" placeholder="Tulis ringkasan pertanyaanmu" />
        <label class="lbl">Pesan</label>
        <textarea id="tk-msg" rows="3" placeholder="Ceritakan kendala atau permintaanmu..."></textarea>
        <button type="button" class="btn" onclick="sendTicket()">Kirim tiket</button>

        ${myTickets.length ? `
          <div style="margin-top:1.3rem;padding-top:1rem;border-top:1px solid var(--line)">
            <strong class="small" style="display:block;margin-bottom:.5rem">Tiketmu sebelumnya:</strong>
            ${myTickets.map(t => `
              <div style="padding:.7rem;border-radius:12px;background:var(--bg);margin-bottom:.5rem">
                <div style="display:flex;justify-content:space-between">
                  <strong class="small">${t.kode} · ${t.subjek}</strong>
                  <span class="tag ${t.status === 'answered' ? '' : 'amber'}">${t.status === 'answered' ? 'Dibalas' : 'Menunggu'}</span>
                </div>
                ${t.balasan ? `<p class="small" style="margin:.35rem 0 0;color:var(--pri2)">Admin: ${t.balasan}</p>` : ''}
              </div>
            `).join('')}
          </div>
        ` : ''}
      </div>
    </div>
  `;
}

function sendTicket() {
  requireAuth(() => {
    const jenis = $('#tk-jenis').value;
    const subjek = $('#tk-sub').value.trim();
    const pesan = $('#tk-msg').value.trim();
    if (!subjek || !pesan) {
      toast('Lengkapi subjek dan pesan tiketmu dulu ya.');
      return;
    }
    DB.tiket.unshift({
      id: DB.tiket.length + 1,
      kode: `TKT-0${DB.tiket.length + 1}`,
      userId: DB.user.id,
      userNama: DB.user.nama,
      jenis,
      subjek,
      pesan,
      balasan: null,
      status: 'open'
    });
    render();
    toast('Tiket terkirim. Balasan admin akan muncul di lonceng.');
  });
}

/**
 * ============================================================================
 * PORTAL PSIKOLOG (MATRIKS 4 MINGGU ROWSPAN, EVALUASI GMAIL, PROFIL)
 * ============================================================================
 */
function renderPsiMatriks() {
  const p = findPsi(DB.user.id);
  const w = DB.psiWeekTab;
  const weekDays = DAYS_28.slice(w * 7, w * 7 + 7);
  const skip = {};

  return `
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.8rem;margin-bottom:1rem">
      <div>
        <h2 style="margin-bottom:.2rem">Matriks jadwal 4 minggu (${p.nama})</h2>
        <p class="note" style="margin:0">Klik sel tersedia untuk menutup jam, atau klik blok pesanan untuk detail sesi.</p>
      </div>
      <button type="button" class="btn ghost sm" onclick="copyWeek1ToAll()">Salin pola Minggu 1 ke 4 minggu</button>
    </div>

    <div class="chips">
      ${[0, 1, 2, 3].map(idx => {
        const s = DAYS_28[idx * 7];
        const e = DAYS_28[idx * 7 + 6];
        return `<button type="button" class="chip ${w === idx ? 'on' : ''}" onclick="DB.psiWeekTab=${idx};render()">Minggu ${idx + 1} (${s.dayNum} ${s.month}–${e.dayNum} ${e.month})</button>`;
      }).join('')}
    </div>

    <div class="matrix-wrap">
      <table class="matrix">
        <thead>
          <tr>
            <th>Jam WIB</th>
            ${weekDays.map(d => `<th>${d.dayShort}<br><span class="small">${d.dayNum} ${d.month}</span></th>`).join('')}
          </tr>
        </thead>
        <tbody>
          ${HOURS.map(h => `
            <tr>
              <td class="hour-col">${fmtHour(h)}–${fmtHour(h + 1)}</td>
              ${weekDays.map(d => {
                const k = `${d.iso}_${h}`;
                if (skip[k]) return '';
                const s = findSlot(p.id, d.iso, h);
                if (s && s.status === 'booked' && s.bookingId) {
                  const bk = DB.bookings.find(x => x.id === s.bookingId);
                  if (bk && bk.jamInt === h) {
                    const pas = findUser(bk.pasienId);
                    for (let i = 1; i < bk.durasi; i++) skip[`${d.iso}_${h + i}`] = true;
                    return `
                      <td rowspan="${bk.durasi}" style="vertical-align:top">
                        <button type="button" class="mslot booked" style="height:100%;min-height:${bk.durasi * 36}px" onclick="openPsiSessionModal(${bk.id})">
                          <strong>${pas.nama.split(' ')[0]}</strong><br>
                          <span>${MODES[bk.mode].label}</span>
                        </button>
                      </td>
                    `;
                  }
                }
                const avail = s && s.status === 'available';
                return `
                  <td>
                    <button type="button" class="mslot ${avail ? 'avail' : 'off'}" style="cursor:pointer" onclick="togglePsiSlot('${d.iso}',${h})">
                      ${avail ? 'Tersedia' : 'Tutup'}
                    </button>
                  </td>
                `;
              }).join('')}
            </tr>
          `).join('')}
        </tbody>
      </table>
    </div>
  `;
}

function togglePsiSlot(tgl, h) {
  const s = findSlot(DB.user.id, tgl, h);
  if (!s || s.status === 'booked') return;
  s.status = s.status === 'available' ? 'blocked' : 'available';
  render();
}

function copyWeek1ToAll() {
  for (let dow = 0; dow < 7; dow++) {
    const srcTgl = DAYS_28[dow].iso;
    HOURS.forEach(h => {
      const src = findSlot(DB.user.id, srcTgl, h);
      if (!src || src.status === 'booked') return;
      for (let w = 1; w <= 3; w++) {
        const dstTgl = DAYS_28[w * 7 + dow].iso;
        const dst = findSlot(DB.user.id, dstTgl, h);
        if (dst && dst.status !== 'booked') dst.status = src.status;
      }
    });
  }
  render();
  toast('Pola Minggu 1 berhasil disalin ke seluruh 4 minggu.');
}

function openPsiSessionModal(bookingId) {
  const b = DB.bookings.find(x => x.id === bookingId);
  const pas = findUser(b.pasienId);
  openModal(`
    <span class="tag">${b.kode}</span>
    <h3>Sesi bersama ${pas.nama}</h3>
    <p class="note">
      Gmail pasien: <strong>${pas.email}</strong><br>
      Jadwal: ${fmtLong(b.tanggal)} · ${fmtHour(b.jamInt)}–${fmtHour(b.jamInt + b.durasi)} WIB (${MODES[b.mode].label})
    </p>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:1rem">
      ${b.status === 'paid' ? `
        <button type="button" class="btn sm" onclick="openZegoRoom(${b.id})">${b.mode === 'tatap_muka' ? 'Chat koordinasi' : 'Masuk ruang sesi'}</button>
        <button type="button" class="btn ghost sm" onclick="completePsiSession(${b.id})">Tandai selesai</button>
        <button type="button" class="btn danger sm" onclick="cancelPsiRefund(${b.id})">Batalkan (Refund 100%)</button>
      ` : ''}
      ${b.status === 'completed' ? (
        b.evaluasiTerkirim
          ? `<span class="tag">Evaluasi sudah terkirim ke Gmail</span>`
          : `<button type="button" class="btn sm" onclick="openEvalGmailModal(${b.id})">Kirim evaluasi via Gmail</button>`
      ) : ''}
    </div>
  `);
}

function completePsiSession(bookingId) {
  const b = DB.bookings.find(x => x.id === bookingId);
  b.status = 'completed';
  render();
  toast('Sesi ditandai selesai. Kini kamu bisa mengirim evaluasi via Gmail.');
  openPsiSessionModal(b.id);
}

function cancelPsiRefund(bookingId) {
  const b = DB.bookings.find(x => x.id === bookingId);
  for (let i = 0; i < b.durasi; i++) {
    const s = findSlot(b.psikologId, b.tanggal, b.jamInt + i);
    if (s) { s.status = 'blocked'; s.bookingId = null; }
  }
  b.status = 'cancelled_refund';
  b.cancelledAt = `${fmtShort(BASE_DATE)}, 20:28 WIB`;
  const pay = DB.pembayaran.find(x => x.bookingId === b.id);
  if (pay) { pay.status = 'refunded_100'; pay.refund = pay.jumlah; }

  DB.notifikasi.unshift({
    id: Date.now(),
    userId: b.pasienId,
    judul: `Sesi dibatalkan psikolog — Refund 100% (${b.kode})`,
    pesan: `Pengembalian dana penuh (${rp(b.total)}) dicatat untukmu.`,
    route: 'jadwal',
    read: false
  });

  closeModal();
  render();
  toast('Sesi dibatalkan & refund 100% dicatat di laporan Admin.');
}

function renderPsiRiwayat() {
  const list = DB.bookings.filter(b => b.psikologId === DB.user.id);
  return `
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.8rem;margin-bottom:1.2rem">
      <div>
        <h2 style="margin-bottom:.2rem">Riwayat sesi &amp; evaluasi Gmail</h2>
        <p class="note" style="margin:0">Isi evaluasi dikirim langsung ke Gmail pasien tanpa disimpan di database.</p>
      </div>
      <label class="chip" style="cursor:pointer">
        <input type="checkbox" ${DB.offlineSmtp ? 'checked' : ''} onchange="DB.offlineSmtp=this.checked;render()" /> Mode offline (Gmail Web)
      </label>
    </div>

    <div class="grid">
      ${list.map(b => {
        const pas = findUser(b.pasienId);
        return `
          <div class="card">
            <div style="display:flex;justify-content:space-between;margin-bottom:.4rem">
              <strong class="small">${b.kode}</strong>
              <span class="tag ${b.status === 'completed' ? 'mut' : b.status === 'paid' ? '' : 'warn'}">${b.status}</span>
            </div>
            <h3>${pas.nama}</h3>
            <p class="note">${pas.email}<br>${fmtShort(b.tanggal)}, ${fmtHour(b.jamInt)} WIB · ${MODES[b.mode].label}</p>
            ${b.status === 'completed' ? (
              b.evaluasiTerkirim
                ? `<span class="tag">&#10003; Evaluasi terkirim</span>`
                : `<button type="button" class="btn sm" onclick="openEvalGmailModal(${b.id})">Kirim evaluasi via Gmail</button>`
            ) : b.status === 'paid' ? `<button type="button" class="btn ghost sm" onclick="openPsiSessionModal(${b.id})">Kelola sesi</button>` : ''}
          </div>
        `;
      }).join('')}
    </div>
  `;
}

function openEvalGmailModal(bookingId) {
  const b = DB.bookings.find(x => x.id === bookingId);
  const pas = findUser(b.pasienId);
  const psi = findPsi(b.psikologId);

  openModal(`
    <h3>Evaluasi pasca-sesi via Gmail</h3>
    <div class="alert calm" style="font-size:.84rem">
      <strong>Kepada:</strong> ${pas.nama} &lt;${pas.email}&gt;<br>
      <strong>Reply-To &amp; CC:</strong> ${psi.email}<br>
      Isi ringkasan ini tidak disimpan ke database JiwaSapa.
    </div>
    <label class="lbl">Ringkasan evaluasi &amp; saran tindak lanjut</label>
    <textarea id="ev-txt" rows="5" placeholder="Tuliskan poin diskusi dan langkah refleksi untuk pasien..."></textarea>
    <button type="button" class="btn" onclick="sendEvalGmail(${b.id})">${DB.offlineSmtp ? 'Buka Gmail Web Compose' : 'Kirim ke Gmail pasien'}</button>
  `);
}

function sendEvalGmail(bookingId) {
  const b = DB.bookings.find(x => x.id === bookingId);
  const pas = findUser(b.pasienId);
  const txt = $('#ev-txt').value.trim();
  if (!txt) {
    toast('Isi ringkasan evaluasi dulu ya.');
    return;
  }
  b.evaluasiTerkirim = true;
  DB.notifikasi.unshift({
    id: Date.now(),
    userId: pas.id,
    judul: `Evaluasi pasca-sesi dikirim ke Gmail (${b.kode})`,
    pesan: `${DB.user.nama} telah mengirimkan evaluasi ke ${pas.email}.`,
    route: 'jadwal',
    read: false
  });
  if (DB.offlineSmtp) {
    window.open(`https://mail.google.com/mail/?view=cm&fs=1&to=${encodeURIComponent(pas.email)}&su=${encodeURIComponent('Evaluasi Pasca-Sesi ' + b.kode)}&body=${encodeURIComponent(txt)}`, '_blank');
  }
  closeModal();
  render();
  toast('Evaluasi terkirim via Gmail tanpa menyimpan catatan klinis di server.');
}

function renderPsiProfil() {
  const p = findPsi(DB.user.id);
  return `
    <h2>Profil praktik &amp; tarif</h2>
    <div class="card" style="max-width:680px">
      <label class="lbl">Fokus pendampingan</label>
      <input type="text" id="pp-fokus" value="${p.fokus}" />
      <label class="lbl">Cerita singkat pendekatanmu</label>
      <textarea id="pp-cerita" rows="3">${p.cerita}</textarea>

      <div class="grid-2">
        <div>
          <label class="lbl"><input type="checkbox" id="pp-c-chat" ${p.aktif.chat ? 'checked' : ''} /> Mode Chat (tarif / jam)</label>
          <input type="number" id="pp-t-chat" value="${p.tarif.chat}" step="5000" />
        </div>
        <div>
          <label class="lbl"><input type="checkbox" id="pp-c-audio" ${p.aktif.audio ? 'checked' : ''} /> Mode Audio (tarif / jam)</label>
          <input type="number" id="pp-t-audio" value="${p.tarif.audio}" step="5000" />
        </div>
        <div>
          <label class="lbl"><input type="checkbox" id="pp-c-video" ${p.aktif.video ? 'checked' : ''} /> Mode Video (tarif / jam)</label>
          <input type="number" id="pp-t-video" value="${p.tarif.video}" step="5000" />
        </div>
        <div>
          <label class="lbl"><input type="checkbox" id="pp-c-tm" ${p.aktif.tatap_muka ? 'checked' : ''} /> Mode Tatap Muka (tarif / jam)</label>
          <input type="number" id="pp-t-tm" value="${p.tarif.tatap_muka}" step="5000" />
        </div>
      </div>

      <label class="lbl" style="margin:.4rem 0 .8rem"><input type="checkbox" id="pp-3j" ${p.izin3Jam ? 'checked' : ''} /> Izinkan pilihan durasi 3 jam</label>

      <label class="lbl">Alamat praktik simulasi (wajib bila Tatap Muka aktif)</label>
      <input type="text" id="pp-alamat" value="${p.alamat}" placeholder="Klinik JiwaSapa..." />

      <button type="button" class="btn" onclick="savePsiProfil()">Simpan perubahan</button>
    </div>
  `;
}

function savePsiProfil() {
  const p = findPsi(DB.user.id);
  const tm = $('#pp-c-tm').checked;
  const alamat = $('#pp-alamat').value.trim();
  if (tm && !alamat) {
    toast('Isi alamat praktik dulu kalau mode Tatap Muka aktif.');
    return;
  }
  p.fokus = $('#pp-fokus').value.trim();
  p.cerita = $('#pp-cerita').value.trim();
  p.aktif.chat = $('#pp-c-chat').checked;
  p.aktif.audio = $('#pp-c-audio').checked;
  p.aktif.video = $('#pp-c-video').checked;
  p.aktif.tatap_muka = tm;
  p.tarif.chat = Number($('#pp-t-chat').value);
  p.tarif.audio = Number($('#pp-t-audio').value);
  p.tarif.video = Number($('#pp-t-video').value);
  p.tarif.tatap_muka = Number($('#pp-t-tm').value);
  p.izin3Jam = $('#pp-3j').checked;
  p.alamat = alamat;
  toast('Profil & tarif praktik berhasil diperbarui.');
}

function renderPsiPendapatan() {
  const list = DB.bookings.filter(b => b.psikologId === DB.user.id && b.status !== 'cancelled_refund');
  const sum = list.reduce((a, b) => a + b.total, 0);
  return `
    <h2>Rekap pendapatan</h2>
    <div class="grid" style="margin-bottom:1.2rem">
      <div class="card"><span class="small">Total terhitung</span><h2 style="margin:.2rem 0 0;color:var(--pri)">${rp(sum)}</h2></div>
      <div class="card"><span class="small">Jumlah sesi</span><h2 style="margin:.2rem 0 0">${list.length} sesi</h2></div>
    </div>
    <div class="grid">
      ${list.map(b => `
        <div class="card">
          <strong>${b.kode}</strong> · ${fmtShort(b.tanggal)}<br>
          <span class="note">${MODES[b.mode].label} (${b.durasi} jam) — <strong>${rp(b.total)}</strong></span>
        </div>
      `).join('')}
    </div>
  `;
}

/**
 * ============================================================================
 * PORTAL ADMIN (KESEHATAN SISTEM, UNDANGAN PSIKOLOG, AUDIT & ANONIMISASI)
 * ============================================================================
 */
function renderAdmSistem() {
  return `
    <h2>Kesehatan sistem &amp; pengaturan</h2>
    <div class="grid">
      <div class="card"><span class="tag">HTTP 200 OK</span><h3>Web Server &amp; API</h3><p class="note" style="margin:0">Endpoint <code>/api/health</code> berjalan normal.</p></div>
      <div class="card"><span class="tag">InnoDB ACID</span><h3>Database MySQL</h3><p class="note" style="margin:0">Zona waktu terkunci di <code>Asia/Jakarta</code>.</p></div>
      <div class="card">
        <span class="tag amber">Midtrans Sandbox</span>
        <h3>Mode simulasi pembayaran</h3>
        <label class="note" style="cursor:pointer"><input type="checkbox" ${DB.simMode ? 'checked' : ''} onchange="DB.simMode=this.checked;toast('Mode simulasi diperbarui')" /> Aktifkan simulasi bayar instan</label>
      </div>
    </div>
  `;
}

function renderAdmUndangan() {
  return `
    <h2>Undangan pendaftaran psikolog</h2>
    <p class="note">Akun psikolog diterbitkan resmi lewat tautan undangan bertoken tanpa kolom SIPP maupun pengelompokan gelar.</p>
    <div class="grid-2">
      <div class="card">
        <h3>Buat tautan undangan</h3>
        <label class="lbl">Gmail calon psikolog</label>
        <input type="email" id="inv-em" placeholder="psikolog.baru@gmail.com" />
        <button type="button" class="btn" onclick="createInvite()">Terbitkan token</button>
      </div>
      <div>
        ${DB.undangan.map(u => `
          <div class="card" style="margin-bottom:.7rem">
            <div style="display:flex;justify-content:space-between">
              <strong>${u.email}</strong>
              <span class="tag ${u.status === 'used' ? 'mut' : 'amber'}">${u.status}</span>
            </div>
            <span class="small">Token: <strong>${u.token}</strong> · Berlaku s.d. ${u.exp}</span>
          </div>
        `).join('')}
      </div>
    </div>
  `;
}

function createInvite() {
  const em = $('#inv-em').value.trim().toLowerCase();
  if (!em) return;
  const tk = 'INV-JS-' + Math.floor(1000 + Math.random() * 9000) + 'C';
  DB.undangan.unshift({ id: DB.undangan.length + 1, email: em, token: tk, status: 'pending', exp: fmtShort(addDays(BASE_DATE, 14)) });
  render();
  toast(`Token undangan ${tk} diterbitkan untuk ${em}.`);
}

function renderAdmKeuangan() {
  return `
    <h2>Audit transaksi &amp; refund 100%</h2>
    <div class="grid">
      ${DB.pembayaran.map(p => `
        <div class="card">
          <div style="display:flex;justify-content:space-between;margin-bottom:.3rem">
            <strong class="small">${p.invoice}</strong>
            <span class="tag ${p.status === 'refunded_100' ? 'warn' : p.status === 'forfeited' ? 'mut' : ''}">${p.status}</span>
          </div>
          <h3 style="margin-bottom:.2rem">${rp(p.jumlah)}</h3>
          <p class="small" style="margin:0">${p.metode}${p.refund ? ` · Refund: <strong>${rp(p.refund)}</strong>` : ''}</p>
        </div>
      `).join('')}
    </div>
  `;
}

function renderAdmTiket() {
  return `
    <h2>Tiket bantuan &amp; anonimisasi akun</h2>
    <div class="grid">
      ${DB.tiket.map(t => {
        const u = findUser(t.userId);
        const isDel = t.jenis.includes('Anonimisasi');
        const hasPaid = DB.bookings.some(b => b.pasienId === t.userId && b.status === 'paid');
        const isAnon = u && u.active === 0;

        return `
          <div class="card">
            <div style="display:flex;justify-content:space-between;margin-bottom:.4rem">
              <strong class="small">${t.kode} · ${t.userNama}</strong>
              <span class="tag ${t.status === 'answered' ? '' : 'amber'}">${t.status}</span>
            </div>
            <h3>${t.subjek}</h3>
            <p class="note">${t.pesan}</p>

            ${isDel ? `
              <div class="alert ${isAnon ? 'calm' : hasPaid ? 'amber' : ''}" style="font-size:.84rem">
                ${isAnon
                  ? `Akun telah dianonimkan menjadi <strong>Pengguna Terhapus</strong>.`
                  : hasPaid
                  ? `Belum bisa dihapus: pasien masih memiliki sesi aktif.`
                  : `Memenuhi syarat (tanpa sesi aktif). <button type="button" class="btn danger sm" style="margin-top:.4rem" onclick="anonymizeUser(${t.userId},${t.id})">Setujui &amp; anonimkan data</button>`}
              </div>
            ` : ''}

            ${t.balasan ? `<p class="small" style="color:var(--pri2)">Balasan: ${t.balasan}</p>` : `
              <div style="display:flex;gap:.4rem">
                <input type="text" id="rep-${t.id}" placeholder="Tulis balasan..." style="margin:0" />
                <button type="button" class="btn sm" onclick="replyTicket(${t.id})">Kirim</button>
              </div>
            `}
          </div>
        `;
      }).join('')}
    </div>
  `;
}

function replyTicket(id) {
  const t = DB.tiket.find(x => x.id === id);
  const val = $(`#rep-${id}`).value.trim();
  if (!val) return;
  t.balasan = val;
  t.status = 'answered';
  DB.notifikasi.unshift({ id: Date.now(), userId: t.userId, judul: `Balasan Tiket (${t.kode})`, pesan: val, route: 'bantuan', read: false });
  render();
  toast('Balasan terkirim ke lonceng notifikasi pengguna.');
}

function anonymizeUser(userId, tiketId) {
  const u = findUser(userId);
  DB.jurnal = DB.jurnal.filter(j => j.pasienId !== userId);
  DB.notifikasi = DB.notifikasi.filter(n => n.userId !== userId);
  u.nama = 'Pengguna Terhapus';
  u.email = `deleted_${u.id}@anon.jiwasapa.local`;
  u.active = 0;
  const t = DB.tiket.find(x => x.id === tiketId);
  if (t) { t.status = 'answered'; t.balasan = 'Permintaan penghapusan data pribadi telah diproses via anonimisasi.'; }
  render();
  toast('Data pribadi dihapus permanen & identitas disamarkan tanpa merusak audit keuangan.');
}

/**
 * ============================================================================
 * HALAMAN AKUN & GANTI PASSWORD
 * ============================================================================
 */
function renderAkun() {
  if (!DB.user) return '';
  return `
    <h2>Akun &amp; keamanan</h2>
    <div class="card" style="max-width:520px">
      <p><strong>${DB.user.nama}</strong><br><span class="note">${DB.user.email} · Peran: ${DB.role}</span></p>
      <label class="lbl">Password lama</label>
      <input type="password" id="pw-old" />
      <label class="lbl">Password baru (minimal 8 karakter)</label>
      <input type="password" id="pw-new" />
      <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:.6rem;margin-top:.5rem">
        <button type="button" class="btn ghost" onclick="logout()">Keluar akun</button>
        <button type="button" class="btn" onclick="changePass()">Simpan password baru</button>
      </div>
    </div>
  `;
}

function changePass() {
  const o = $('#pw-old').value;
  const n = $('#pw-new').value;
  if (o !== DB.user.pass) { toast('Password lama belum cocok.'); return; }
  if (n.length < 8) { toast('Password baru minimal 8 karakter.'); return; }
  DB.user.pass = n;
  $('#pw-old').value = '';
  $('#pw-new').value = '';
  toast('Password berhasil diperbarui. Jurnal mood tetap aman terbaca.');
}

/**
 * ============================================================================
 * RENDER UTAMA
 * ============================================================================
 */
function render() {
  renderHeader();
  const app = $('#app');
  const r = DB.route;
  let html = '';

  if (r === 'beranda') html = renderBeranda();
  else if (r === 'psikolog') html = renderPsikologList();
  else if (r === 'jadwal') html = renderJadwalPasien();
  else if (r === 'jurnal') html = renderJurnal();
  else if (r === 'refleksi') html = renderRefleksi();
  else if (r === 'artikel') html = renderArtikel();
  else if (r === 'bantuan') html = renderBantuan();
  else if (r === 'psi_matriks') html = renderPsiMatriks();
  else if (r === 'psi_riwayat') html = renderPsiRiwayat();
  else if (r === 'psi_profil') html = renderPsiProfil();
  else if (r === 'psi_pendapatan') html = renderPsiPendapatan();
  else if (r === 'adm_sistem') html = renderAdmSistem();
  else if (r === 'adm_undangan') html = renderAdmUndangan();
  else if (r === 'adm_keuangan') html = renderAdmKeuangan();
  else if (r === 'adm_tiket') html = renderAdmTiket();
  else if (r === 'akun') html = renderAkun();
  else html = renderBeranda();

  app.classList.remove('view-anim');
  void app.offsetWidth;
  app.classList.add('view-anim');
  app.innerHTML = html;
}

window.onload = function () {
  initData();
  render();
};