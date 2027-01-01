-- ============================================================================
-- 03_query.sql
-- Seluruh query telah diuji di atas 01_skema.sql dan 02_data.sql.
-- ============================================================================

USE jiwasapa;

-- ============================================================================
-- Query 1 (Uji Jalur ERD P19 & JOIN 4 Tabel)
-- Pertanyaan bisnis : Siapa saja pasien beserta nama psikolog, mode layanan,
--                     durasi, waktu sesi, total harga, dan status pembayarannya
--                     untuk seluruh transaksi booking yang tercatat?
-- Halaman / fitur   : Halaman Jadwal & E-Ticket (public/jadwal.php,
--                     public/eticket.php, dan api/booking/agenda.php)
-- Jumlah baris      : 12 baris
-- ============================================================================
SELECT b.kode_booking,
       pas.nama AS nama_pasien,
       psi.nama AS nama_psikolog,
       b.mode_layanan,
       b.durasi_jam,
       b.waktu_mulai,
       b.total_harga,
       b.status AS status_booking,
       pb.status AS status_pembayaran
FROM booking b
JOIN users pas ON b.pasien_id = pas.id
JOIN users psi ON b.psikolog_id = psi.id
JOIN pembayaran pb ON b.id = pb.booking_id
ORDER BY b.waktu_mulai DESC;


-- ============================================================================
-- Query 2 (LEFT JOIN dengan IS NULL — Slot Tersedia)
-- Pertanyaan bisnis : Jadwal slot mana saja yang berstatus available, belum
--                     terhubung ke booking mana pun (booking_id IS NULL), dan
--                     dimiliki oleh psikolog berprofil lengkap?
-- Halaman / fitur   : Halaman Pemilihan Jadwal Konsultasi (public/jadwal.php &
--                     api/psikolog/)
-- Jumlah baris      : 5 baris
-- ============================================================================
SELECT js.id AS slot_id,
       u.nama AS nama_psikolog,
       pp.spesialisasi,
       js.tanggal,
       js.jam_mulai
FROM jadwal_slot js
JOIN users u ON js.psikolog_id = u.id
JOIN profil_psikolog pp ON u.id = pp.psikolog_id
LEFT JOIN booking b ON js.booking_id = b.id
WHERE b.id IS NULL
  AND js.status = 'available'
  AND pp.is_profile_complete = 1
ORDER BY js.tanggal ASC, js.jam_mulai ASC;


-- ============================================================================
-- Query 3 (LEFT JOIN dengan IS NULL — Sesi Selesai Belum Diulas)
-- Pertanyaan bisnis : Transaksi booking berstatus completed mana saja yang
--                     belum mendapatkan ulasan dari pasien?
-- Halaman / fitur   : Halaman Refleksi & Pengingat Ulasan Pasien
--                     (public/refleksi.php & api/ulasan/)
-- Jumlah baris      : 1 baris
-- ============================================================================
SELECT b.kode_booking,
       pas.nama AS nama_pasien,
       psi.nama AS nama_psikolog,
       b.tanggal_sesi,
       b.mode_layanan
FROM booking b
JOIN users pas ON b.pasien_id = pas.id
JOIN users psi ON b.psikolog_id = psi.id
LEFT JOIN ulasan ul ON b.id = ul.booking_id
WHERE b.status = 'completed'
  AND ul.id IS NULL;


-- ============================================================================
-- Query 4 (LEFT JOIN dengan IS NULL — Psikolog Tanpa Pasangan Booking)
-- Pertanyaan bisnis : Psikolog aktif mana saja yang belum pernah mendapatkan
--                     sesi booking sama sekali dari pasien?
-- Halaman / fitur   : Panel Monitoring Kinerja Psikolog Admin
--                     (public/admin.php & api/admin/status.php)
-- Jumlah baris      : 2 baris
-- ============================================================================
SELECT u.id AS psikolog_id,
       u.nama AS nama_psikolog,
       pp.spesialisasi,
       pp.is_profile_complete
FROM users u
JOIN profil_psikolog pp ON u.id = pp.psikolog_id
LEFT JOIN booking b ON u.id = b.psikolog_id
WHERE u.role = 'psikolog'
  AND u.is_active = 1
  AND b.id IS NULL
ORDER BY u.id ASC;


-- ============================================================================
-- Query 5 (GROUP BY dengan HAVING — Rekomendasi Psikolog Unggulan)
-- Pertanyaan bisnis : Psikolog mana saja yang memiliki rata-rata rating ulasan
--                     minimal 4.50 dan sudah menerima minimal 2 ulasan pasien?
-- Halaman / fitur   : Bagian Rekomendasi Psikolog Unggulan di Beranda
--                     (public/index.php & api/ulasan/)
-- Jumlah baris      : 2 baris
-- ============================================================================
SELECT u.id AS psikolog_id,
       u.nama AS nama_psikolog,
       pp.spesialisasi,
       COUNT(ul.id) AS total_ulasan,
       ROUND(AVG(ul.rating), 2) AS rata_rating
FROM users u
JOIN profil_psikolog pp ON u.id = pp.psikolog_id
JOIN ulasan ul ON u.id = ul.psikolog_id
GROUP BY u.id, u.nama, pp.spesialisasi
HAVING COUNT(ul.id) >= 2
   AND AVG(ul.rating) >= 4.50
ORDER BY rata_rating DESC;


-- ============================================================================
-- Query 6 (GROUP BY dengan HAVING — Rekap Pendapatan Lunas Psikolog)
-- Pertanyaan bisnis : Psikolog mana saja yang memiliki total pemasukan dari
--                     transaksi pembayaran berstatus paid sebesar Rp 300.000
--                     atau lebih?
-- Halaman / fitur   : Laporan Rekapitulasi Transaksi Admin (public/admin.php)
-- Jumlah baris      : 3 baris
-- ============================================================================
SELECT u.id AS psikolog_id,
       u.nama AS nama_psikolog,
       COUNT(b.id) AS jumlah_sesi_lunas,
       SUM(pb.jumlah) AS total_pendapatan
FROM users u
JOIN booking b ON u.id = b.psikolog_id
JOIN pembayaran pb ON b.id = pb.booking_id
WHERE pb.status = 'paid'
GROUP BY u.id, u.nama
HAVING SUM(pb.jumlah) >= 300000
ORDER BY total_pendapatan DESC;


-- ============================================================================
-- Query 7 (Subquery dengan IN)
-- Pertanyaan bisnis : Siapa saja pasien yang pernah melakukan transaksi booking
--                     dengan pembayaran lunas (paid) pada layanan video atau
--                     tatap muka?
-- Halaman / fitur   : Target Broadcast Notifikasi Edukasi Admin
--                     (public/admin.php & api/notifikasi/list.php)
-- Jumlah baris      : 4 baris
-- ============================================================================
SELECT id AS pasien_id,
       nama,
       email
FROM users
WHERE role = 'pasien'
  AND id IN (
      SELECT b.pasien_id
      FROM booking b
      JOIN pembayaran pb ON b.id = pb.booking_id
      WHERE pb.status = 'paid'
        AND b.mode_layanan IN ('video', 'tatap_muka')
  )
ORDER BY nama ASC;


-- ============================================================================
-- Query 8 (Scalar Subquery dengan Fungsi Agregat AVG)
-- Pertanyaan bisnis : Psikolog mana saja yang profilnya sudah lengkap dan
--                     memasang tarif sesi video di atas rata-rata tarif video
--                     seluruh psikolog aktif berprofil lengkap?
-- Halaman / fitur   : Halaman Katalog Psikolog & Filter Tarif
--                     (public/katalog.php & api/psikolog/)
-- Jumlah baris      : 2 baris
-- ============================================================================
SELECT u.nama AS nama_psikolog,
       pp.spesialisasi,
       pp.tarif_video,
       pp.izinkan_3_jam
FROM users u
JOIN profil_psikolog pp ON u.id = pp.psikolog_id
WHERE pp.is_profile_complete = 1
  AND pp.tarif_video > (
      SELECT AVG(tarif_video)
      FROM profil_psikolog
      WHERE is_profile_complete = 1
  )
ORDER BY pp.tarif_video DESC;