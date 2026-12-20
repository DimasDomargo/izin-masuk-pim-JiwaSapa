window.MODES_META = { chat:{label:'Chat'}, audio:{label:'Audio'}, video:{label:'Video'}, tatap_muka:{label:'Tatap muka'} };
window.rp = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
window.showToast = msg => {
  const t = document.getElementById('toast'); if (!t) return;
  t.textContent = msg; t.classList.add('on');
  clearTimeout(window.showToast.t); window.showToast.t = setTimeout(() => t.classList.remove('on'), 3200);
};
window.toggleTheme = () => {
  const r = document.documentElement, next = r.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
  r.setAttribute('data-theme', next);
  try { localStorage.setItem('jiwasapa_theme', next); } catch (_) {}
  window.showToast(next === 'dark' ? 'Mode gelap teduh aktif' : 'Mode terang teduh aktif');
};
window.jiwaConfirm = ({ title, text, html, danger, confirmText, ...rest }) => Swal.fire({
  title, text, html, icon: 'warning', showCancelButton: true, confirmButtonText: confirmText || 'Ya, lanjutkan', cancelButtonText: 'Batal',
  confirmButtonColor: danger ? '#d97757' : '#1f7a83', ...rest
});
document.addEventListener('DOMContentLoaded', () => window.lucide && lucide.createIcons());

// Pesan gagal dari alur Login Google (api/auth/google.php)
document.addEventListener('DOMContentLoaded', () => {
  const code = new URLSearchParams(location.search).get('auth_error');
  if (!code) return;
  const pesan = {
    google_belum_dikonfigurasi: 'Login Google belum dikonfigurasi di server.',
    google_dibatalkan: 'Login Google dibatalkan.',
    google_state_tidak_valid: 'Sesi login Google kedaluwarsa. Silakan coba lagi.',
    google_gagal_token: 'Gagal memverifikasi akun Google. Silakan coba lagi.',
    google_email_belum_terverifikasi: 'Email Google belum terverifikasi.',
    google_gmail_saja: 'Pendaftaran baru hanya untuk alamat @gmail.com.',
    akun_nonaktif: 'Akun dinonaktifkan atau telah dianonimkan.',
    metode_tidak_valid: 'Permintaan login tidak valid.',
  }[code] || 'Login gagal. Silakan coba lagi.';
  setTimeout(() => window.showToast && window.showToast(pesan), 400);
  history.replaceState(null, '', location.pathname + location.hash);
});

window.jiwaMenu = role => {
  const help = ['informasi.php', 'Bantuan'];
  if (role === 'psikolog') return [['jadwal.php', 'Matriks 4 minggu'], ['jadwal.php#sesi', 'Sesi & evaluasi Gmail'], ['profil.php', 'Profil & tarif'], ['jadwal.php#pendapatan', 'Pendapatan'], ['informasi.php', 'Tiket bantuan']];
  if (role === 'admin') return [['admin.php', 'Kesehatan sistem'], ['admin.php#psikolog', 'Undangan psikolog'], ['admin.php#transaksi', 'Audit & refund'], ['admin.php#tiket', 'Tiket & anonimisasi']];
  return [['index.php', 'Beranda'], ['katalog.php', 'Psikolog'], ...(role === 'pasien' ? [['jadwal.php', 'Jadwal saya']] : []), ['jurnal.php', 'Jurnal mood'], ['refleksi.php', 'Refleksi diri'], help];
};
// E-Ticket & ruang sesi dibuka sebagai modal, isinya tetap halaman asli
const EMBED = new URLSearchParams(location.search).has('embed');
window.jiwaOpen = href => {
  const url = new URL(href, location.href);
  if (!/(eticket|ruang_sesi)\.php$/.test(url.pathname)) { location.href = url.href; return; }
  url.searchParams.set('embed', '1');
  if (EMBED) { location.href = url.href; return; }
  const ov = document.createElement('div'); ov.className = 'ov on';
  ov.innerHTML = '<div class="modal wide"><button type="button" class="x" aria-label="Tutup">&times;</button><iframe title="Detail sesi" allow="camera; microphone" style="width:100%;height:72vh;border:0"></iframe></div>';
  ov.querySelector('iframe').src = url.href;
  const esc = e => e.key === 'Escape' && close();
  const close = () => { ov.remove(); document.removeEventListener('keydown', esc); };
  ov.onclick = e => (e.target === ov || e.target.closest('.x')) && close();
  document.addEventListener('keydown', esc);
  document.body.appendChild(ov);
};
document.addEventListener('click', e => {
  const a = e.target.closest('a[href*="eticket.php"], a[href*="ruang_sesi.php"]');
  if (a && !e.ctrlKey && !e.metaKey) { e.preventDefault(); window.jiwaOpen(a.href); }
});