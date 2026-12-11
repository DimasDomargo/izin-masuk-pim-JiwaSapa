<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

function setAuthSession(array $userRow): array
{
    $normalized = [
        'id'    => (int) $userRow['id'],
        'nama'  => (string) $userRow['nama'],
        'email' => strtolower((string) $userRow['email']),
        'role'  => (string) $userRow['role'],
    ];
    $_SESSION['user_id'] = $normalized['id'];
    $_SESSION['role']    = $normalized['role'];
    $_SESSION['user']    = $normalized;
    return $normalized;
}

function ensureEnvAccounts(?PDO $pdo = null): void
{
    $pdo = $pdo ?? getDB();

    $adminEmail = strtolower(trim(env('ADMIN_EMAIL')));
    $adminPass  = env('ADMIN_PASSWORD');
    $adminNama  = trim(env('ADMIN_NAMA', 'Admin JiwaSapa'));

    if ($adminEmail !== '' && $adminPass !== '') {
        $cek = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ? LIMIT 1');
        $cek->execute([$adminEmail]);
        if (!$cek->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO users (nama, email, password_hash, role, is_active) VALUES (?, ?, ?, 'admin', 1)");
            $stmt->execute([$adminNama, $adminEmail, password_hash($adminPass, PASSWORD_BCRYPT)]);
        }
    }

    $psiEmail = strtolower(trim(env('PSIKOLOG_INIT_EMAIL')));
    $psiPass  = env('PSIKOLOG_INIT_PASSWORD');
    $psiNama  = trim(env('PSIKOLOG_INIT_NAMA'));

    if ($psiEmail !== '' && filter_var($psiEmail, FILTER_VALIDATE_EMAIL) && $psiPass !== '' && $psiNama !== '') {
        $cekPsi = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ? LIMIT 1');
        $cekPsi->execute([$psiEmail]);
        if (!$cekPsi->fetch()) {
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("INSERT INTO users (nama, email, password_hash, role, is_active) VALUES (?, ?, ?, 'psikolog', 1)");
                $stmt->execute([$psiNama, $psiEmail, password_hash($psiPass, PASSWORD_BCRYPT)]);
                $newId = (int) $pdo->lastInsertId();
                $pdo->prepare('INSERT INTO profil_psikolog (psikolog_id) VALUES (?)')->execute([$newId]);
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
            }
        }
    }
}

function getDefaultArticles(): array
{
    return [
        [
            'judul'        => 'Mengenali Tanda Burnout Akademik pada Mahasiswa',
            'ringkasan'    => 'Panduan praktis membedakan kelelahan biasa dengan gejala burnout serta langkah pemulihannya.',
            'sumber_url'   => 'https://ayosehat.kemkes.go.id/',
            'gambar_url'   => null,
            'published_at' => '2026-10-15 08:00:00',
        ],
        [
            'judul'        => 'Teknik Grounding 5-4-3-2-1 untuk Meredakan Panik',
            'ringkasan'    => 'Latihan sensorik sederhana yang dapat dilakukan di mana saja saat serangan cemas mendadak muncul.',
            'sumber_url'   => 'https://ayosehat.kemkes.go.id/',
            'gambar_url'   => null,
            'published_at' => '2026-10-22 09:30:00',
        ],
        [
            'judul'        => 'Pentingnya Menjaga Kualitas Tidur bagi Kesehatan Mental',
            'ringkasan'    => 'Hubungan antara ritme sirkadian, pola tidur teratur, dan kestabilan regulasi emosi harian.',
            'sumber_url'   => 'https://ayosehat.kemkes.go.id/',
            'gambar_url'   => null,
            'published_at' => '2026-11-01 10:00:00',
        ],
        [
            'judul'        => 'Manfaat Menulis Jurnal Harian (Expressive Writing)',
            'ringkasan'    => 'Menuliskan perasaan secara rutin terbukti membantu mengurai stres dan meningkatkan kesadaran diri.',
            'sumber_url'   => 'https://ayosehat.kemkes.go.id/',
            'gambar_url'   => null,
            'published_at' => '2026-11-12 11:15:00',
        ],
        [
            'judul'        => 'Membangun Batasan Sehat (Healthy Boundaries) di Kampus & Kerja',
            'ringkasan'    => 'Cara berkomunikasi secara asertif agar terhindar dari kelelahan emosional dalam relasi sosial.',
            'sumber_url'   => 'https://ayosehat.kemkes.go.id/',
            'gambar_url'   => null,
            'published_at' => '2026-11-20 13:45:00',
        ],
        [
            'judul'        => 'Kapan Waktu yang Tepat Berkonsultasi ke Psikolog?',
            'ringkasan'    => 'Mengenal indikator kapan seseorang membutuhkan pendampingan profesional tanpa menunggu kondisi berat.',
            'sumber_url'   => 'https://ayosehat.kemkes.go.id/',
            'gambar_url'   => null,
            'published_at' => '2026-11-28 14:00:00',
        ],
    ];
}

function ensureDefaultArticles(PDO $pdo): void
{
    $count = (int) $pdo->query('SELECT COUNT(*) FROM artikel_cache')->fetchColumn();
    if ($count > 0) {
        return;
    }

    $stmt = $pdo->prepare('INSERT INTO artikel_cache (judul, ringkasan, sumber_url, gambar_url, published_at) VALUES (?, ?, ?, ?, ?)');
    foreach (getDefaultArticles() as $art) {
        $stmt->execute([
            $art['judul'],
            $art['ringkasan'],
            $art['sumber_url'],
            $art['gambar_url'],
            $art['published_at'],
        ]);
    }
}

function ensureDefaultPsikolog(PDO $pdo): void
{
    $count = (int) $pdo->query("
        SELECT COUNT(*)
        FROM users u
        JOIN profil_psikolog pp ON pp.psikolog_id = u.id
        WHERE u.role = 'psikolog' AND u.is_active = 1 AND pp.is_profile_complete = 1
    ")->fetchColumn();

    if ($count > 0) {
        return;
    }

    $defaults = [
        [
            'nama'         => 'Dr. Rina Kusuma, M.Psi.',
            'email'        => 'rina.psikolog@gmail.com',
            'spesialisasi' => 'Kecemasan & Stres Akademik',
            'bio'          => 'Psikolog klinis dewasa berpengalaman 7 tahun menangani kecemasan, overthinking, dan burnout mahasiswa maupun pekerja.',
            'chat'         => 90000, 'audio' => 120000, 'video' => 150000, 'tatap_muka' => 220000,
            'izinkan_3'    => 0,
            'alamat'       => 'Jl. Kaliurang Km 10, Ngaglik, Sleman',
        ],
        [
            'nama'         => 'Dr. Bagas Pratama, M.Psi.',
            'email'        => 'bagas.psikolog@gmail.com',
            'spesialisasi' => 'Depresi & Trauma Keluarga',
            'bio'          => 'Fokus pada pemulihan depresi, trauma emosional, regulasi emosi, dan konseling hubungan keluarga.',
            'chat'         => 110000, 'audio' => 150000, 'video' => 200000, 'tatap_muka' => 275000,
            'izinkan_3'    => 1,
            'alamat'       => 'Jl. Gejayan No. 18, Depok, Sleman',
        ],
        [
            'nama'         => 'Dr. Citra Maharani, M.Psi.',
            'email'        => 'citra.psikolog@gmail.com',
            'spesialisasi' => 'Pengembangan Diri & Karier',
            'bio'          => 'Membantu perencanaan karier, kepercayaan diri, stres kerja, dan manajemen tekanan profesional.',
            'chat'         => 100000, 'audio' => 135000, 'video' => 175000, 'tatap_muka' => 250000,
            'izinkan_3'    => 1,
            'alamat'       => 'Jl. Magelang Km 5, Mlati, Sleman',
        ],
        [
            'nama'         => 'Dr. Dimas Nugroho, M.Psi.',
            'email'        => 'dimas.psikolog@gmail.com',
            'spesialisasi' => 'Konseling Remaja, Hubungan & Relasi',
            'bio'          => 'Pendekatan Cognitive Behavioral Therapy (CBT) khusus konseling daring untuk persoalan hubungan interpersonal dan pasangan.',
            'chat'         => 80000, 'audio' => 100000, 'video' => 125000, 'tatap_muka' => 0,
            'izinkan_3'    => 0,
            'alamat'       => null,
        ],
        [
            'nama'         => 'Dr. Maya Putri, M.Psi.',
            'email'        => 'maya.psikolog@gmail.com',
            'spesialisasi' => 'Mindfulness, Cemas & Manajemen Emosi',
            'bio'          => 'Pendampingan pengelolaan stres harian, gangguan tidur, overthinking, dan kesejahteraan mental berkelanjutan.',
            'chat'         => 85000, 'audio' => 110000, 'video' => 140000, 'tatap_muka' => 200000,
            'izinkan_3'    => 0,
            'alamat'       => 'Jl. Parangtritis No. 45, Sewon, Bantul',
        ],
    ];

    $defaultHash = password_hash('psikolog123', PASSWORD_BCRYPT);
    $cekUser     = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ? LIMIT 1');
    $insUser     = $pdo->prepare("INSERT INTO users (nama, email, password_hash, role, is_active) VALUES (?, ?, ?, 'psikolog', 1)");
    $insProfil   = $pdo->prepare("
        INSERT INTO profil_psikolog
            (psikolog_id, spesialisasi, bio, tarif_chat, tarif_audio, tarif_video, tarif_tatap_muka, izinkan_3_jam, alamat_praktik, is_profile_complete)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ON DUPLICATE KEY UPDATE
            spesialisasi = VALUES(spesialisasi),
            bio = VALUES(bio),
            tarif_chat = VALUES(tarif_chat),
            tarif_audio = VALUES(tarif_audio),
            tarif_video = VALUES(tarif_video),
            tarif_tatap_muka = VALUES(tarif_tatap_muka),
            izinkan_3_jam = VALUES(izinkan_3_jam),
            alamat_praktik = VALUES(alamat_praktik),
            is_profile_complete = 1
    ");

    foreach ($defaults as $d) {
        try {
            $pdo->beginTransaction();
            $cekUser->execute([$d['email']]);
            $existing = $cekUser->fetch();
            if ($existing) {
                $psiId = (int) $existing['id'];
            } else {
                $insUser->execute([$d['nama'], $d['email'], $defaultHash]);
                $psiId = (int) $pdo->lastInsertId();
            }
            $insProfil->execute([
                $psiId, $d['spesialisasi'], $d['bio'],
                $d['chat'], $d['audio'], $d['video'], $d['tatap_muka'],
                $d['izinkan_3'], $d['alamat'],
            ]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }
    }
}