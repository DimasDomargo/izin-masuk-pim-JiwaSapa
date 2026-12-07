-- ============================================================================
-- 02_data.sql
-- Jalankan setelah 01_skema.sql pada database jiwasapa yang masih kosong.
-- ============================================================================

USE jiwasapa;

-- ----------------------------------------------------------------------------
-- 1. Tabel users (15 baris: 1 admin, 6 psikolog, 8 pasien)
--    - id 6 & 7 (psikolog) sengaja belum memiliki booking (data tanpa pasangan).
--    - id 14 (pasien aktif) & id 15 (pasien nonaktif) belum memiliki booking.
-- ----------------------------------------------------------------------------
INSERT INTO users (id, nama, email, password_hash, role, is_active, created_at) VALUES
(1,  'Admin JiwaSapa',              'admin@jiwasapa.id',            '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin',    1, '2026-10-01 08:00:00'),
(2,  'Dr. Rina Kusuma, M.Psi.',     'rina.psikolog@jiwasapa.id',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'psikolog', 1, '2026-10-02 09:00:00'),
(3,  'Dr. Bagas Pratama, M.Psi.',   'bagas.psikolog@jiwasapa.id',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'psikolog', 1, '2026-10-02 09:15:00'),
(4,  'Dr. Citra Maharani, M.Psi.',  'citra.psikolog@jiwasapa.id',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'psikolog', 1, '2026-10-03 10:00:00'),
(5,  'Dr. Dimas Nugroho, M.Psi.',   'dimas.psikolog@jiwasapa.id',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'psikolog', 1, '2026-10-03 10:30:00'),
(6,  'Dr. Maya Putri, M.Psi.',      'maya.psikolog@jiwasapa.id',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'psikolog', 1, '2026-10-05 11:00:00'),
(7,  'Dr. Hendra Wijaya, M.Psi.',   'hendra.psikolog@jiwasapa.id',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'psikolog', 1, '2026-10-06 11:30:00'),
(8,  'Alya Putri',                  'alya@student.uii.ac.id',       '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pasien',   1, '2026-10-10 08:30:00'),
(9,  'Bima Sakti',                  'bima@student.uii.ac.id',       '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pasien',   1, '2026-10-11 09:20:00'),
(10, 'Clarissa Dewi',               'clarissa@gmail.com',           '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pasien',   1, '2026-10-12 13:10:00'),
(11, 'Dafa Ramadhan',               'dafa@gmail.com',               '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pasien',   1, '2026-10-15 14:00:00'),
(12, 'Eka Wulandari',               'eka@gmail.com',                '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pasien',   1, '2026-10-18 16:45:00'),
(13, 'Nabila Khairunnisa',          'nabila@student.uii.ac.id',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pasien',   1, '2026-10-19 10:10:00'),
(14, 'Farhan Akbar',                'farhan@gmail.com',             '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pasien',   1, '2026-10-20 19:00:00'),
(15, 'Gilang Permana',              'gilang@gmail.com',             '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pasien',   0, '2026-10-21 20:15:00');

-- ----------------------------------------------------------------------------
-- 2. Tabel profil_psikolog (6 baris)
--    - id 5 hanya melayani sesi daring (alamat_praktik = NULL, tarif_tatap_muka = 0).
--    - id 7 baru dibuat admin sehingga bio, alamat, & key Midtrans masih NULL.
-- ----------------------------------------------------------------------------
INSERT INTO profil_psikolog (psikolog_id, spesialisasi, bio, tarif_chat, tarif_audio, tarif_video, tarif_tatap_muka, izinkan_3_jam, alamat_praktik, midtrans_server_key, midtrans_client_key, is_profile_complete) VALUES
(2, 'Kecemasan & Stres Akademik',    'Psikolog klinis dewasa berpengalaman 7 tahun menangani kecemasan dan burnout mahasiswa.', 90000,  120000, 150000, 220000, 0, 'Jl. Kaliurang Km 10, Ngaglik, Sleman',   'SB-Mid-server-rina02',  'SB-Mid-client-rina02',  1),
(3, 'Depresi & Trauma Keluarga',     'Fokus pada pemulihan trauma emosional, regulasi emosi, dan konseling relasi keluarga.',   110000, 150000, 200000, 275000, 1, 'Jl. Gejayan No. 18, Depok, Sleman',      'SB-Mid-server-bagas03', 'SB-Mid-client-bagas03', 1),
(4, 'Pengembangan Diri & Karier',    'Membantu perencanaan karier, kepercayaan diri, dan manajemen tekanan dunia kerja.',      100000, 135000, 175000, 250000, 1, 'Jl. Magelang Km 5, Mlati, Sleman',       'SB-Mid-server-citra04', 'SB-Mid-client-citra04', 1),
(5, 'Konseling Remaja & Relasi',     'Pendekatan Cognitive Behavioral Therapy (CBT) khusus layanan konseling daring.',         80000,  100000, 125000, 0,      0, NULL,                                     'SB-Mid-server-dimas05', 'SB-Mid-client-dimas05', 1),
(6, 'Mindfulness & Manajemen Emosi', 'Pendampingan pengelolaan overthinking, gangguan tidur, dan kesejahteraan mental.',       85000,  110000, 140000, 200000, 0, 'Jl. Parangtritis No. 45, Sewon, Bantul', 'SB-Mid-server-maya06',  'SB-Mid-client-maya06',  1),
(7, 'Psikologi Klinis Umum',         NULL,                                                                                       75000,  95000,  120000, 180000, 0, NULL,                                     NULL,                    NULL,                    0);

-- ----------------------------------------------------------------------------
-- 3. Tabel booking (12 baris transaksi konsultasi)
--    - total_harga = tarif_<mode_layanan> * durasi_jam.
--    - Mencakup seluruh 5 status booking, reschedule, pembatalan refund/hangus,
--      serta kolom rescheduled_at & cancelled_at yang NULL pada sesi normal.
-- ----------------------------------------------------------------------------
INSERT INTO booking (id, kode_booking, pasien_id, psikolog_id, mode_layanan, tanggal_sesi, jam_mulai, durasi_jam, waktu_mulai, waktu_selesai, total_harga, status, is_rescheduled, rescheduled_at, cancelled_at, reminder_h24_sent, reminder_h1_sent, evaluasi_terkirim, created_at) VALUES
(1,  'JWS-20261101-001', 8,  2, 'video',      '2026-11-01', '09:00:00', 1, '2026-11-01 09:00:00', '2026-11-01 10:00:00', 150000, 'completed',           0, NULL,                  NULL,                  1, 1, 1, '2026-10-28 10:00:00'),
(2,  'JWS-20261102-002', 9,  2, 'chat',       '2026-11-02', '10:00:00', 1, '2026-11-02 10:00:00', '2026-11-02 11:00:00', 90000,  'completed',           0, NULL,                  NULL,                  1, 1, 1, '2026-10-29 11:30:00'),
(3,  'JWS-20261104-003', 10, 3, 'tatap_muka', '2026-11-04', '13:00:00', 2, '2026-11-04 13:00:00', '2026-11-04 15:00:00', 550000, 'completed',           1, '2026-11-02 15:00:00', NULL,                  1, 1, 1, '2026-10-30 09:15:00'),
(4,  'JWS-20261106-004', 11, 3, 'audio',      '2026-11-06', '14:00:00', 1, '2026-11-06 14:00:00', '2026-11-06 15:00:00', 150000, 'completed',           0, NULL,                  NULL,                  1, 1, 1, '2026-11-02 14:20:00'),
(5,  'JWS-20261110-005', 8,  4, 'video',      '2026-11-10', '16:00:00', 1, '2026-11-10 16:00:00', '2026-11-10 17:00:00', 175000, 'completed',           0, NULL,                  NULL,                  1, 1, 1, '2026-11-07 08:45:00'),
(6,  'JWS-20261115-006', 12, 5, 'video',      '2026-11-15', '19:00:00', 1, '2026-11-15 19:00:00', '2026-11-15 20:00:00', 125000, 'completed',           0, NULL,                  NULL,                  1, 1, 1, '2026-11-12 13:10:00'),
(7,  'JWS-20261208-007', 13, 4, 'tatap_muka', '2026-12-08', '09:00:00', 3, '2026-12-08 09:00:00', '2026-12-08 12:00:00', 750000, 'paid',                1, '2026-12-06 11:20:00', NULL,                  1, 0, 0, '2026-12-04 12:00:00'),
(8,  'JWS-20261210-008', 10, 2, 'video',      '2026-12-10', '14:00:00', 1, '2026-12-10 14:00:00', '2026-12-10 15:00:00', 150000, 'paid',                0, NULL,                  NULL,                  0, 0, 0, '2026-12-06 16:25:00'),
(9,  'JWS-20261211-009', 9,  5, 'chat',       '2026-12-11', '10:00:00', 1, '2026-12-11 10:00:00', '2026-12-11 11:00:00', 80000,  'pending',             0, NULL,                  NULL,                  0, 0, 0, '2026-12-07 19:00:00'),
(10, 'JWS-20261212-010', 11, 3, 'video',      '2026-12-12', '15:00:00', 1, '2026-12-12 15:00:00', '2026-12-12 16:00:00', 200000, 'pending',             0, NULL,                  NULL,                  0, 0, 0, '2026-12-07 19:40:00'),
(11, 'JWS-20261120-011', 12, 4, 'audio',      '2026-11-20', '11:00:00', 1, '2026-11-20 11:00:00', '2026-11-20 12:00:00', 135000, 'cancelled_refund',    0, NULL,                  '2026-11-18 09:30:00', 0, 0, 0, '2026-11-15 17:10:00'),
(12, 'JWS-20261125-012', 13, 2, 'video',      '2026-11-25', '16:00:00', 1, '2026-11-25 16:00:00', '2026-11-25 17:00:00', 150000, 'cancelled_no_refund', 0, NULL,                  '2026-11-25 14:15:00', 1, 1, 0, '2026-11-22 08:50:00');

-- ----------------------------------------------------------------------------
-- 4. Tabel jadwal_slot (20 baris: 13 booked, 5 available, 2 blocked)
--    - Booking 3 (2 jam) mengunci slot 13:00 & 14:00.
--    - Booking 7 (3 jam) mengunci slot 09:00, 10:00, & 11:00.
--    - Slot available & blocked memiliki booking_id = NULL.
-- ----------------------------------------------------------------------------
INSERT INTO jadwal_slot (id, psikolog_id, tanggal, jam_mulai, status, booking_id) VALUES
(1,  2, '2026-11-01', '09:00:00', 'booked',    1),
(2,  2, '2026-11-02', '10:00:00', 'booked',    2),
(3,  3, '2026-11-04', '13:00:00', 'booked',    3),
(4,  3, '2026-11-04', '14:00:00', 'booked',    3),
(5,  3, '2026-11-06', '14:00:00', 'booked',    4),
(6,  4, '2026-11-10', '16:00:00', 'booked',    5),
(7,  5, '2026-11-15', '19:00:00', 'booked',    6),
(8,  4, '2026-12-08', '09:00:00', 'booked',    7),
(9,  4, '2026-12-08', '10:00:00', 'booked',    7),
(10, 4, '2026-12-08', '11:00:00', 'booked',    7),
(11, 2, '2026-12-10', '14:00:00', 'booked',    8),
(12, 5, '2026-12-11', '10:00:00', 'booked',    9),
(13, 3, '2026-12-12', '15:00:00', 'booked',    10),
(14, 2, '2026-12-14', '09:00:00', 'available', NULL),
(15, 3, '2026-12-14', '13:00:00', 'available', NULL),
(16, 4, '2026-12-15', '10:00:00', 'available', NULL),
(17, 5, '2026-12-15', '16:00:00', 'available', NULL),
(18, 6, '2026-12-15', '09:00:00', 'available', NULL),
(19, 2, '2026-12-16', '13:00:00', 'blocked',   NULL),
(20, 3, '2026-12-16', '15:00:00', 'blocked',   NULL);

-- ----------------------------------------------------------------------------
-- 5. Tabel pembayaran (12 baris, selaras dengan 12 transaksi booking)
--    - Mencakup status paid, pending (metode & paid_at NULL), refunded_100,
--      dan forfeited (dana hangus karena pembatalan mendadak).
-- ----------------------------------------------------------------------------
INSERT INTO pembayaran (id, booking_id, midtrans_order_id, metode_pembayaran, jumlah, status, paid_at) VALUES
(1,  1,  'ORDER-JWS-20261101-001', 'qris',       150000, 'paid',         '2026-10-28 10:05:00'),
(2,  2,  'ORDER-JWS-20261102-002', 'gopay',      90000,  'paid',         '2026-10-29 11:34:00'),
(3,  3,  'ORDER-JWS-20261104-003', 'bca_va',     550000, 'paid',         '2026-10-30 09:20:00'),
(4,  4,  'ORDER-JWS-20261106-004', 'qris',       150000, 'paid',         '2026-11-02 14:25:00'),
(5,  5,  'ORDER-JWS-20261110-005', 'bni_va',     175000, 'paid',         '2026-11-07 08:50:00'),
(6,  6,  'ORDER-JWS-20261115-006', 'shopeepay',  125000, 'paid',         '2026-11-12 13:15:00'),
(7,  7,  'ORDER-JWS-20261208-007', 'mandiri_va', 750000, 'paid',         '2026-12-04 12:06:00'),
(8,  8,  'ORDER-JWS-20261210-008', 'qris',       150000, 'paid',         '2026-12-06 16:30:00'),
(9,  9,  'ORDER-JWS-20261211-009', NULL,         80000,  'pending',      NULL),
(10, 10, 'ORDER-JWS-20261212-010', NULL,         200000, 'pending',      NULL),
(11, 11, 'ORDER-JWS-20261120-011', 'qris',       135000, 'refunded_100', '2026-11-15 17:15:00'),
(12, 12, 'ORDER-JWS-20261125-012', 'gopay',      150000, 'forfeited',    '2026-11-22 08:55:00');

-- ----------------------------------------------------------------------------
-- 6. Tabel catatan_harian (8 baris jurnal harian terenkripsi pasien)
-- ----------------------------------------------------------------------------
INSERT INTO catatan_harian (id, pasien_id, tanggal, mood_level, isi_terenkripsi, created_at) VALUES
(1, 8,  '2026-10-31', 2, 'AES256GCM::v1::9f8a7b6c5d4e3f2a1b0c9d8e7f6a5b4c11223344', '2026-10-31 21:10:00'),
(2, 8,  '2026-11-01', 4, 'AES256GCM::v1::4c5b6a7f8e9d0c1b2a3f4e5d6c7b8a9f55667788', '2026-11-01 20:15:00'),
(3, 9,  '2026-11-02', 3, 'AES256GCM::v1::1a2b3c4d5e6f7a8b9c0d1e2f3a4b5c6d9900aabb', '2026-11-02 21:00:00'),
(4, 10, '2026-11-04', 5, 'AES256GCM::v1::7e6d5c4b3a2f1e0d9c8b7a6f5e4d3c2bccddeeff', '2026-11-04 19:40:00'),
(5, 11, '2026-11-06', 4, 'AES256GCM::v1::3c4d5e6f7a8b9c0d1e2f3a4b5c6d7e8f10203040', '2026-11-06 22:10:00'),
(6, 12, '2026-11-15', 4, 'AES256GCM::v1::8b9c0d1e2f3a4b5c6d7e8f9a0b1c2d3e50607080', '2026-11-15 21:30:00'),
(7, 13, '2026-12-05', 2, 'AES256GCM::v1::2d3e4f5a6b7c8d9e0f1a2b3c4d5e6f7a90a0b0c0', '2026-12-05 18:30:00'),
(8, 8,  '2026-12-07', 5, 'AES256GCM::v1::6f5e4d3c2b1a0f9e8d7c6b5a4f3e2d1cd0e0f011', '2026-12-07 20:05:00');

-- ----------------------------------------------------------------------------
-- 7. Tabel notifikasi (8 baris; 2 baris memiliki tautan = NULL)
-- ----------------------------------------------------------------------------
INSERT INTO notifikasi (id, user_id, judul, pesan, tautan, is_read, created_at) VALUES
(1, 8,  'Pembayaran Berhasil',        'Pembayaran booking JWS-20261101-001 telah dikonfirmasi.',                  '/public/eticket.php?booking_id=1', 1, '2026-10-28 10:05:10'),
(2, 2,  'Booking Baru Masuk',         'Pasien Alya Putri menjadwalkan sesi video pada 1 Nov 2026 pukul 09:00 WIB.', '/public/jadwal.php',               1, '2026-10-28 10:05:15'),
(3, 13, 'Pengingat Sesi H-24',        'Sesi tatap muka Anda bersama Dr. Citra dimulai besok pukul 09:00 WIB.',    '/public/eticket.php?booking_id=7', 1, '2026-12-07 09:00:00'),
(4, 10, 'Pembayaran Sesi Diterima',   'E-Ticket untuk booking JWS-20261210-008 sudah aktif dan siap digunakan.',    '/public/eticket.php?booking_id=8', 0, '2026-12-06 16:30:10'),
(5, 9,  'Menunggu Pembayaran',        'Segera selesaikan pembayaran booking JWS-20261211-009 sebelum kedaluwarsa.', '/public/jadwal.php',               0, '2026-12-07 19:00:05'),
(6, 12, 'Beri Ulasan Sesi Anda',      'Bagikan pengalaman konsultasi Anda bersama Dr. Dimas Nugroho.',            '/public/refleksi.php',             0, '2026-11-15 20:05:00'),
(7, 14, 'Selamat Datang di JiwaSapa', 'Jelajahi katalog psikolog terverifikasi dan mulai sesi pertama Anda.',     NULL,                               0, '2026-10-20 19:00:05'),
(8, 7,  'Lengkapi Profil Psikolog',   'Mohon isi bio, alamat praktik, dan kredensial Midtrans agar tampil di katalog.', NULL,                           0, '2026-10-06 11:35:00');

-- ----------------------------------------------------------------------------
-- 8. Tabel tiket_bantuan (6 baris; 3 tiket berstatus open memiliki balasan_admin = NULL)
-- ----------------------------------------------------------------------------
INSERT INTO tiket_bantuan (id, user_id, subjek, pesan, balasan_admin, status, created_at) VALUES
(1, 8,  'Cara mengunduh e-ticket sesi',     'Halo admin, di mana saya bisa mencetak e-ticket sesi konsultasi?',               'Silakan buka menu Jadwal lalu klik tombol E-Ticket pada transaksi yang berstatus lunas.', 'answered', '2026-11-02 09:00:00'),
(2, 12, 'Konfirmasi pengembalian dana',     'Dana pembatalan booking JWS-20261120-011 sudah masuk ke rekening, terima kasih.', 'Terima kasih kembali atas konfirmasinya. Semoga sehat selalu.',                          'closed',   '2026-11-19 14:00:00'),
(3, 10, 'Perubahan jadwal sesi tatap muka', 'Apakah reschedule dapat dilakukan maksimal H-24 sebelum sesi dimulai?',          'Benar, fitur reschedule tersedia otomatis hingga 24 jam sebelum jadwal sesi.',          'answered', '2026-11-02 10:15:00'),
(4, 9,  'Kendala memilih metode transfer',  'Apakah pembayaran konsultasi bisa menggunakan virtual account bank lain?',     NULL,                                                                                     'open',     '2026-12-07 19:05:00'),
(5, 4,  'Pengaturan slot jadwal berulang',  'Mohon panduan menambahkan slot praktik rutin untuk hari kerja.',               NULL,                                                                                     'open',     '2026-12-07 19:30:00'),
(6, 14, 'Kerahasiaan catatan harian',       'Apakah psikolog dapat membaca catatan harian saya tanpa persetujuan?',         NULL,                                                                                     'open',     '2026-12-07 20:00:00');

-- ----------------------------------------------------------------------------
-- 9. Tabel ulasan (5 baris dari 6 sesi completed)
--    - Booking id 6 (completed) sengaja belum diulas untuk pengujian LEFT JOIN.
--    - Ulasan id 5 memiliki komentar = NULL (hanya memberi rating bintang).
-- ----------------------------------------------------------------------------
INSERT INTO ulasan (id, booking_id, pasien_id, psikolog_id, rating, komentar, created_at) VALUES
(1, 1, 8,  2, 5, 'Sesi sangat menenangkan, Dr. Rina mendengarkan dengan penuh empati dan memberi langkah konkret.', '2026-11-01 11:00:00'),
(2, 2, 9,  2, 5, 'Penjelasan terstruktur dan teknik pernapasan yang diajarkan langsung membantu meredakan panik.',  '2026-11-02 12:15:00'),
(3, 3, 10, 3, 4, 'Sesi tatap muka 2 jam terasa sangat efektif, ruang praktik nyaman dan solutif.',                  '2026-11-04 16:00:00'),
(4, 4, 11, 3, 5, 'Sangat terbantu memetakan akar masalah kelelahan mental yang saya alami beberapa bulan terakhir.', '2026-11-06 16:30:00'),
(5, 5, 8,  4, 4, NULL,                                                                                              '2026-11-10 18:00:00');

-- ----------------------------------------------------------------------------
-- 10. Tabel artikel_cache (6 baris artikel edukasi; 2 baris memiliki gambar_url = NULL)
-- ----------------------------------------------------------------------------
INSERT INTO artikel_cache (id, judul, ringkasan, sumber_url, gambar_url, published_at) VALUES
(1, 'Mengenali Tanda Burnout Akademik pada Mahasiswa',        'Panduan praktis membedakan kelelahan biasa dengan gejala burnout serta langkah pemulihannya.',         'https://kemkes.go.id/artikel/burnout-akademik',   'https://cdn.jiwasapa.id/art1.jpg', '2026-10-15 08:00:00'),
(2, 'Teknik Grounding 5-4-3-2-1 untuk Meredakan Panik',      'Latihan sensorik sederhana yang dapat dilakukan di mana saja saat serangan cemas mendadak muncul.',   'https://kemkes.go.id/artikel/teknik-grounding',   'https://cdn.jiwasapa.id/art2.jpg', '2026-10-22 09:30:00'),
(3, 'Pentingnya Menjaga Kualitas Tidur bagi Kesehatan Mental', 'Hubungan antara ritme sirkadian, pola tidur teratur, dan kestabilan regulasi emosi harian.',          'https://kemkes.go.id/artikel/kualitas-tidur',     NULL,                               '2026-11-01 10:00:00'),
(4, 'Manfaat Menulis Jurnal Harian (Expressive Writing)',     'Menuliskan perasaan secara rutin terbukti membantu mengurai stres dan meningkatkan kesadaran diri.',   'https://kemkes.go.id/artikel/jurnal-harian',      'https://cdn.jiwasapa.id/art4.jpg', '2026-11-12 11:15:00'),
(5, 'Membangun Batasan Sehat (Healthy Boundaries) di Kampus', 'Cara berkomunikasi secara asertif agar terhindar dari kelelahan emosional dalam relasi sosial.',       'https://kemkes.go.id/artikel/healthy-boundaries', 'https://cdn.jiwasapa.id/art5.jpg', '2026-11-20 13:45:00'),
(6, 'Kapan Waktu yang Tepat Berkonsultasi ke Psikolog?',     'Mengenal indikator kapan seseorang membutuhkan pendampingan profesional tanpa menunggu kondisi berat.', 'https://kemkes.go.id/artikel/konsultasi-psikolog', NULL,                               '2026-11-28 14:00:00');