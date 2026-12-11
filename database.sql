CREATE DATABASE IF NOT EXISTS jiwasapa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE jiwasapa;

SET time_zone = '+07:00';

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('pasien', 'psikolog', 'admin') NOT NULL DEFAULT 'pasien',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profil_psikolog (
    psikolog_id INT UNSIGNED PRIMARY KEY,
    spesialisasi VARCHAR(150) NULL,
    bio TEXT NULL,
    tarif_chat INT UNSIGNED NOT NULL DEFAULT 0,
    tarif_audio INT UNSIGNED NOT NULL DEFAULT 0,
    tarif_video INT UNSIGNED NOT NULL DEFAULT 0,
    tarif_tatap_muka INT UNSIGNED NOT NULL DEFAULT 0,
    izinkan_3_jam TINYINT(1) NOT NULL DEFAULT 0,
    alamat_praktik VARCHAR(255) NULL,
    midtrans_server_key VARCHAR(255) NULL,
    midtrans_client_key VARCHAR(255) NULL,
    is_profile_complete TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_profil_user FOREIGN KEY (psikolog_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS booking (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_booking VARCHAR(30) NOT NULL UNIQUE,
    pasien_id INT UNSIGNED NOT NULL,
    psikolog_id INT UNSIGNED NOT NULL,
    mode_layanan ENUM('chat', 'audio', 'video', 'tatap_muka') NOT NULL,
    tanggal_sesi DATE NOT NULL,
    jam_mulai TIME NOT NULL,
    durasi_jam TINYINT UNSIGNED NOT NULL DEFAULT 1,
    waktu_mulai DATETIME NOT NULL,
    waktu_selesai DATETIME NOT NULL,
    total_harga INT UNSIGNED NOT NULL,
    status ENUM('pending', 'paid', 'completed', 'cancelled_no_refund', 'cancelled_refund') NOT NULL DEFAULT 'pending',
    is_rescheduled TINYINT(1) NOT NULL DEFAULT 0,
    rescheduled_at DATETIME NULL,
    cancelled_at DATETIME NULL,
    reminder_h24_sent TINYINT(1) NOT NULL DEFAULT 0,
    reminder_h1_sent TINYINT(1) NOT NULL DEFAULT 0,
    evaluasi_terkirim TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_booking_pasien FOREIGN KEY (pasien_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_booking_psikolog FOREIGN KEY (psikolog_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS jadwal_slot (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    psikolog_id INT UNSIGNED NOT NULL,
    tanggal DATE NOT NULL,
    jam_mulai TIME NOT NULL,
    status ENUM('available', 'booked', 'blocked') NOT NULL DEFAULT 'available',
    booking_id INT UNSIGNED NULL,
    UNIQUE KEY uq_psikolog_tanggal_jam (psikolog_id, tanggal, jam_mulai),
    CONSTRAINT fk_slot_psikolog FOREIGN KEY (psikolog_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_slot_booking FOREIGN KEY (booking_id) REFERENCES booking(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pembayaran (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL UNIQUE,
    midtrans_order_id VARCHAR(60) NOT NULL UNIQUE,
    metode_pembayaran VARCHAR(50) NULL,
    jumlah INT UNSIGNED NOT NULL,
    status ENUM('pending', 'paid', 'forfeited', 'refunded_100') NOT NULL DEFAULT 'pending',
    paid_at DATETIME NULL,
    CONSTRAINT fk_pembayaran_booking FOREIGN KEY (booking_id) REFERENCES booking(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS catatan_harian (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pasien_id INT UNSIGNED NOT NULL,
    tanggal DATE NOT NULL,
    mood_level TINYINT UNSIGNED NOT NULL,
    isi_terenkripsi TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_jurnal_pasien FOREIGN KEY (pasien_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifikasi (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    judul VARCHAR(150) NOT NULL,
    pesan TEXT NOT NULL,
    tautan VARCHAR(255) NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tiket_bantuan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    subjek VARCHAR(180) NOT NULL,
    pesan TEXT NOT NULL,
    balasan_admin TEXT NULL,
    status ENUM('open', 'answered', 'closed') NOT NULL DEFAULT 'open',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tiket_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ulasan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL UNIQUE,
    pasien_id INT UNSIGNED NOT NULL,
    psikolog_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    komentar TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ulasan_booking FOREIGN KEY (booking_id) REFERENCES booking(id) ON DELETE CASCADE,
    CONSTRAINT fk_ulasan_pasien FOREIGN KEY (pasien_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_ulasan_psikolog FOREIGN KEY (psikolog_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS artikel_cache (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(255) NOT NULL,
    ringkasan TEXT NOT NULL,
    sumber_url VARCHAR(255) NOT NULL,
    gambar_url VARCHAR(255) NULL,
    published_at DATETIME NOT NULL,
    kategori VARCHAR(60) NULL,
    isi TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DELETE FROM artikel_cache;
INSERT INTO artikel_cache (judul, kategori, ringkasan, isi, sumber_url, published_at) VALUES
('Mengenali tanda burnout sebelum tubuh kehabisan tenaga', 'Jeda & Istirahat', 'Kelelahan yang tidak hilang meski sudah tidur panjang bisa jadi sinyal lembut bahwa pikiranmu butuh ruang bernapas.', 'Burnout sering datang pelan-pelan: mulai dari sulit fokus pada hal sederhana, mudah tersinggung, hingga merasa berjarak dari aktivitas yang biasanya disukai. Memberi izin pada diri sendiri untuk mengambil jeda 10 menit tanpa layar dan bercerita dengan orang yang tepat adalah langkah awal yang baik.', '', NOW()),
('Latihan grounding 5-4-3-2-1 saat pikiran mulai berpacu', 'Menenangkan Diri', 'Teknik sederhana memakai panca indera untuk menarik perhatianmu kembali ke momen saat ini secara perlahan.', 'Saat rasa khawatir datang tiba-tiba, coba amati 5 benda di sekitarmu, sentuh 4 tekstur yang berbeda, dengarkan 3 suara lembut, kenali 2 aroma, dan tarik 1 napas panjang. Cara ini membantu tubuh merasa lebih aman.', '', NOW()),
('Kenapa tidur teratur membantu suasana hati lebih stabil', 'Ritme Harian', 'Jam tidur yang konsisten memberi kesempatan bagi otak untuk merapikan emosi yang menumpuk sepanjang hari.', 'Tidur bukan sekadar istirahat fisik. Pada fase tidur nyenyak, otak memproses ulang pengalaman emosional harian sehingga keesokan paginya kita lebih siap merespons situasi tanpa mudah kewalahan.', '', NOW());