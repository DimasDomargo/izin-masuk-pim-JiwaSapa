// Pengganti kode PHP: tanggal & jam zona Asia/Jakarta (WIB)
(function () {
  const p = {};
  new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit',
    day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23'
  }).formatToParts(new Date()).forEach(x => p[x.type] = x.value);

  window.JIWASAPA_CONFIG = {
    baseDateIso: `${p.year}-${p.month}-${p.day}`,
    serverTimeWib: `${p.hour}:${p.minute}`,
    apiBase: '/api'
  };

  const hari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
  const bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
  const d = new Date(Date.UTC(p.year, p.month - 1, p.day));
  document.getElementById('tgl-wib').textContent =
    `${hari[d.getUTCDay()]}, ${d.getUTCDate()} ${bulan[d.getUTCMonth()]} ${p.year}`;
})();
