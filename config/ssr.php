<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/response.php';

/**
 * Mencetak payload data awal halaman (SSR Hydration) yang aman dari XSS
 * agar Alpine.js langsung merender konten penuh pada frame pertama tanpa lompatan layout.
 */
function renderSsrPageData(array $data): string
{
    $json = json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
    return '<script blocking="render">window.JIWA_PAGE_DATA = ' . ($json !== false ? $json : '{}') . ';</script>';
}

function ssrUnreadNotifCount(int $userId): int
{
    if ($userId <= 0) {
        return 0;
    }
    try {
        $stmt = getDB()->prepare('SELECT COUNT(*) FROM notifikasi WHERE user_id = ? AND is_read = 0');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * Mengambil 1 sesi terdekat berstatus `paid` yang sedang berlangsung atau akan dimulai <= 60 menit lagi
 * untuk ditampilkan pada Banner Pintar di seluruh halaman (Pasien & Psikolog).
 */
function ssrUpcomingBannerSession(int $userId, string $role): ?array
{
    if ($userId <= 0 || !in_array($role, ['pasien', 'psikolog'], true)) {
        return null;
    }
    try {
        $pdo = getDB();
        $col = $role === 'psikolog' ? 'b.psikolog_id' : 'b.pasien_id';
        $stmt = $pdo->prepare("
            SELECT b.id, b.kode_booking, b.mode_layanan, b.tanggal_sesi, b.jam_mulai,
                   b.durasi_jam, b.waktu_mulai, b.waktu_selesai,
                   up.nama AS pasien_nama, ups.nama AS psikolog_nama
            FROM booking b
            JOIN users up ON up.id = b.pasien_id
            JOIN users ups ON ups.id = b.psikolog_id
            WHERE {$col} = ?
              AND b.status = 'paid'
              AND b.waktu_selesai > NOW()
              AND b.waktu_mulai <= (NOW() + INTERVAL 60 MINUTE)
            ORDER BY b.waktu_mulai ASC
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        $b = $stmt->fetch();
        if (!$b) {
            return null;
        }
        $startTs = (int) strtotime((string) $b['waktu_mulai']);
        $endTs   = (int) strtotime((string) $b['waktu_selesai']);
        $openTs  = ((string) $b['mode_layanan'] === 'tatap_muka') ? ($startTs - 86400) : ($startTs - 600);
        return [
            'id'           => (int) $b['id'],
            'kode_booking' => (string) $b['kode_booking'],
            'mode_layanan' => (string) $b['mode_layanan'],
            'tanggal_sesi' => (string) $b['tanggal_sesi'],
            'jam_mulai'    => substr((string) $b['jam_mulai'], 0, 5),
            'durasi_jam'   => (int) $b['durasi_jam'],
            'waktu_mulai'  => (string) $b['waktu_mulai'],
            'waktu_selesai'=> (string) $b['waktu_selesai'],
            'start_ts'     => $startTs,
            'end_ts'       => $endTs,
            'open_ts'      => $openTs,
            'partner_nama' => $role === 'psikolog' ? (string) $b['pasien_nama'] : (string) $b['psikolog_nama'],
            'role'         => $role,
        ];
    } catch (Throwable $e) {
        return null;
    }
}

function ssrKatalogItems(string $q = '', string $mode = ''): array
{
    try {
        $pdo = getDB();
        $sql = "
            SELECT
                u.id AS psikolog_id,
                u.nama,
                pp.spesialisasi,
                pp.bio,
                pp.tarif_chat,
                pp.tarif_audio,
                pp.tarif_video,
                pp.tarif_tatap_muka,
                pp.izinkan_3_jam,
                pp.alamat_praktik,
                ROUND(AVG(ul.rating), 1) AS rata_rating,
                COUNT(ul.id) AS total_ulasan
            FROM users u
            JOIN profil_psikolog pp ON pp.psikolog_id = u.id
            LEFT JOIN ulasan ul ON ul.psikolog_id = u.id
            WHERE u.role = 'psikolog'
              AND u.is_active = 1
              AND pp.is_profile_complete = 1
        ";
        $params = [];
        if ($q !== '') {
            $synonyms = [
                'hubungan' => ['hubungan', 'relasi', 'keluarga', 'pasangan'],
                'cemas'    => ['cemas', 'kecemasan', 'panik', 'overthinking'],
                'stres'    => ['stres', 'burnout', 'tekanan'],
                'depresi'  => ['depresi', 'sedih', 'emosi'],
                'trauma'   => ['trauma', 'keluarga'],
                'karier'   => ['karier', 'kerja', 'pengembangan diri'],
            ];
            $lowerQ = strtolower($q);
            $terms  = $synonyms[$lowerQ] ?? [$q];
            $orClauses = [];
            foreach ($terms as $term) {
                $orClauses[] = '(u.nama LIKE ? OR pp.spesialisasi LIKE ? OR pp.bio LIKE ?)';
                $like = "%{$term}%";
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
            }
            $sql .= ' AND (' . implode(' OR ', $orClauses) . ') ';
        }
        $tarifColumns = [
            'chat'       => 'pp.tarif_chat',
            'audio'      => 'pp.tarif_audio',
            'video'      => 'pp.tarif_video',
            'tatap_muka' => 'pp.tarif_tatap_muka',
        ];
        if ($mode !== '' && isset($tarifColumns[$mode])) {
            $sql .= " AND {$tarifColumns[$mode]} > 0 ";
        }
        $sql .= "
            GROUP BY u.id, u.nama, pp.spesialisasi, pp.bio,
                     pp.tarif_chat, pp.tarif_audio, pp.tarif_video,
                     pp.tarif_tatap_muka, pp.izinkan_3_jam, pp.alamat_praktik
            ORDER BY rata_rating DESC, total_ulasan DESC, u.nama ASC
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['psikolog_id']      = (int) $row['psikolog_id'];
            $row['tarif_chat']       = (int) $row['tarif_chat'];
            $row['tarif_audio']      = (int) $row['tarif_audio'];
            $row['tarif_video']      = (int) $row['tarif_video'];
            $row['tarif_tatap_muka'] = (int) $row['tarif_tatap_muka'];
            $row['izinkan_3_jam']    = (int) $row['izinkan_3_jam'];
            $row['rata_rating']      = $row['rata_rating'] === null ? null : (float) $row['rata_rating'];
            $row['total_ulasan']     = (int) $row['total_ulasan'];
            $row['photo_url']        = resolvePsikologPhotoUrl($row['psikolog_id']);
        }
        unset($row);
        return $rows;
    } catch (Throwable $e) {
        return [];
    }
}

function ssrPsikologSlots(int $psikologId, ?array $sessionUser = null): ?array
{
    if ($psikologId <= 0) {
        return null;
    }
    try {
        $pdo = getDB();
        syncAgendaAndReminders($pdo);

        $pStmt = $pdo->prepare("
            SELECT u.id AS psikolog_id, u.nama, pp.spesialisasi, pp.bio,
                   pp.tarif_chat, pp.tarif_audio, pp.tarif_video, pp.tarif_tatap_muka,
                   pp.izinkan_3_jam, pp.alamat_praktik, pp.is_profile_complete
            FROM users u
            JOIN profil_psikolog pp ON pp.psikolog_id = u.id
            WHERE u.id = ? AND u.role = 'psikolog' AND u.is_active = 1
            LIMIT 1
        ");
        $pStmt->execute([$psikologId]);
        $psikolog = $pStmt->fetch();
        if (!$psikolog) {
            return null;
        }
        $psikolog['photo_url'] = resolvePsikologPhotoUrl((int) $psikolog['psikolog_id']);

        ensure28DaySlots($pdo, $psikologId);
        $start = date('Y-m-d');
        $end   = date('Y-m-d', strtotime('+27 days'));

        $sStmt = $pdo->prepare("
            SELECT js.id, js.tanggal, DATE_FORMAT(js.jam_mulai, '%H:%i') AS jam, js.status, js.booking_id,
                   b.kode_booking, b.mode_layanan, b.durasi_jam, b.status AS booking_status,
                   up.nama AS pasien_nama
            FROM jadwal_slot js
            LEFT JOIN booking b ON b.id = js.booking_id
            LEFT JOIN users up ON up.id = b.pasien_id
            WHERE js.psikolog_id = ? AND js.tanggal BETWEEN ? AND ?
            ORDER BY js.tanggal ASC, js.jam_mulai ASC
        ");
        $sStmt->execute([$psikologId, $start, $end]);
        $slots = $sStmt->fetchAll();

        $isOwnerPsi = (($sessionUser['role'] ?? '') === 'psikolog' && (int) ($sessionUser['id'] ?? 0) === $psikologId);
        foreach ($slots as &$s) {
            $s['id'] = (int) $s['id'];
            $s['booking_id'] = $s['booking_id'] !== null ? (int) $s['booking_id'] : null;
            if (!$isOwnerPsi) {
                $s['pasien_nama'] = null;
                $s['kode_booking'] = null;
            }
        }
        unset($s);

        $uStmt = $pdo->prepare('SELECT ul.rating, ul.komentar, UPPER(LEFT(u.nama, 1)) AS inisial FROM ulasan ul JOIN users u ON u.id = ul.pasien_id WHERE ul.psikolog_id = ? ORDER BY ul.id DESC LIMIT 5');
        $uStmt->execute([$psikologId]);

        return [
            'start_date' => $start,
            'psikolog'   => $psikolog,
            'slots'      => $slots,
            'ulasan'     => $uStmt->fetchAll(),
        ];
    } catch (Throwable $e) {
        return null;
    }
}

function ssrAgendaItems(int $userId, string $role): array
{
    if ($userId <= 0 || !in_array($role, ['pasien', 'psikolog'], true)) {
        return [];
    }
    try {
        $pdo = getDB();
        syncAgendaAndReminders($pdo);
        $col  = $role === 'psikolog' ? 'b.psikolog_id' : 'b.pasien_id';
        $stmt = $pdo->prepare("
            SELECT b.*, up.nama AS pasien_nama, up.email AS pasien_email,
                   ups.nama AS psikolog_nama, pp.alamat_praktik,
                   p.midtrans_order_id, p.metode_pembayaran, p.status AS payment_status,
                   ul.id AS ulasan_id, ul.rating AS ulasan_rating
            FROM booking b
            JOIN users up ON up.id = b.pasien_id
            JOIN users ups ON ups.id = b.psikolog_id
            LEFT JOIN profil_psikolog pp ON pp.psikolog_id = b.psikolog_id
            LEFT JOIN pembayaran p ON p.booking_id = b.id
            LEFT JOIN ulasan ul ON ul.booking_id = b.id
            WHERE {$col} = ?
            ORDER BY b.waktu_mulai DESC
            LIMIT 100
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function ssrJurnalItems(int $userId): array
{
    if ($userId <= 0) {
        return [];
    }
    try {
        $stmt = getDB()->prepare('SELECT id, tanggal, mood_level, isi_terenkripsi, created_at FROM catatan_harian WHERE pasien_id = ? ORDER BY tanggal DESC, id DESC LIMIT 60');
        $stmt->execute([$userId]);
        $items = [];
        foreach ($stmt->fetchAll() as $r) {
            $plain   = decryptJournal((string) $r['isi_terenkripsi'], $userId);
            $decoded = json_decode($plain, true);
            if (is_array($decoded) && array_key_exists('catatan', $decoded)) {
                $pemicu  = is_array($decoded['pemicu'] ?? null) ? $decoded['pemicu'] : [];
                $catatan = (string) $decoded['catatan'];
            } else {
                $pemicu  = [];
                $catatan = $plain;
            }
            $items[] = [
                'id'             => (int) $r['id'],
                'tanggal'        => $r['tanggal'],
                'mood_level'     => (int) $r['mood_level'],
                'pemicu'         => $pemicu,
                'catatan'        => $catatan,
                'cipher_preview' => substr((string) $r['isi_terenkripsi'], 0, 48) . '...',
                'created_at'     => $r['created_at'],
            ];
        }
        return $items;
    } catch (Throwable $e) {
        return [];
    }
}

function ssrUserProfil(int $userId): ?array
{
    if ($userId <= 0) {
        return null;
    }
    try {
        $stmt = getDB()->prepare("
            SELECT u.id, u.nama, u.email, u.role, u.created_at,
                   pp.spesialisasi, pp.bio, pp.tarif_chat, pp.tarif_audio,
                   pp.tarif_video, pp.tarif_tatap_muka, pp.izinkan_3_jam,
                   pp.alamat_praktik, pp.midtrans_server_key, pp.midtrans_client_key, pp.is_profile_complete
            FROM users u
            LEFT JOIN profil_psikolog pp ON pp.psikolog_id = u.id
            WHERE u.id = ? LIMIT 1
        ");
        $stmt->execute([$userId]);
        $profil = $stmt->fetch();
        if (!$profil) {
            return null;
        }
        $profil['id'] = (int) $profil['id'];
        $profil['midtrans_server_key'] = maskSecret($profil['midtrans_server_key'] ?? null);
        $profil['photo_url']           = ($profil['role'] ?? '') === 'psikolog' ? resolvePsikologPhotoUrl((int) $profil['id']) : '';
        $profil['has_custom_photo']    = ($profil['role'] ?? '') === 'psikolog' ? hasCustomPsikologPhoto((int) $profil['id']) : false;
        return $profil;
    } catch (Throwable $e) {
        return null;
    }
}

function ssrBookingDetail(int $bookingId, array $user): array
{
    if ($bookingId <= 0) {
        return ['booking' => null, 'err' => 'Parameter booking_id wajib diisi.'];
    }
    try {
        $pdo = getDB();
        syncAgendaAndReminders($pdo);
        $stmt = $pdo->prepare("
            SELECT b.*, up.nama AS pasien_nama, up.email AS pasien_email,
                   ups.nama AS psikolog_nama, pp.spesialisasi, pp.alamat_praktik,
                   p.midtrans_order_id, p.metode_pembayaran, p.status AS payment_status, p.paid_at
            FROM booking b
            JOIN users up ON up.id = b.pasien_id
            JOIN users ups ON ups.id = b.psikolog_id
            LEFT JOIN profil_psikolog pp ON pp.psikolog_id = b.psikolog_id
            LEFT JOIN pembayaran p ON p.booking_id = b.id
            WHERE b.id = ? LIMIT 1
        ");
        $stmt->execute([$bookingId]);
        $b = $stmt->fetch();
        if (!$b) {
            return ['booking' => null, 'err' => 'Pesanan tidak ditemukan.'];
        }
        $uid = (int) ($user['id'] ?? 0);
        if (($user['role'] ?? '') !== 'admin' && (int) $b['pasien_id'] !== $uid && (int) $b['psikolog_id'] !== $uid) {
            return ['booking' => null, 'err' => 'Akses ditolak ke E-Ticket pengguna lain.'];
        }
        return ['booking' => $b, 'err' => ''];
    } catch (Throwable $e) {
        return ['booking' => null, 'err' => 'Gagal memuat E-Ticket.'];
    }
}

function ssrAdminDashboard(): array
{
    try {
        $pdo = getDB();
        syncAgendaAndReminders($pdo);
        $tz      = $pdo->query('SELECT @@session.time_zone')->fetchColumn();
        $isSet   = static fn(string $k): bool => env($k) !== '' && !preg_match('/xxxx|ubah_|ganti_|app_password|email_sistem|123456789/', env($k));
        $check   = static fn(string $nama, bool $ok, string $info): array => compact('nama', 'ok', 'info');
        $simMode = strtolower(env('MIDTRANS_SIMULATION_MODE', 'true')) === 'true';
        $mtOk    = $simMode || ($isSet('MIDTRANS_SERVER_KEY') && $isSet('MIDTRANS_CLIENT_KEY'));
        $mtInfo  = $simMode
            ? 'Mode Simulasi Lokal aktif (MIDTRANS_SIMULATION_MODE=true)'
            : 'Midtrans Sandbox Live aktif (Server Key & Client Key terpasang)';

        $checks = [
            $check('Web server & API', true, 'PHP ' . PHP_VERSION),
            $check('Database MySQL (8 Tabel)', $tz === '+07:00', 'Zona waktu sesi ' . $tz . ' (WIB)'),
            $check('Midtrans Payment', $mtOk, $mtInfo),
            $check('Email (SMTP Gmail)', $isSet('SMTP_USERNAME') && $isSet('SMTP_PASSWORD'), 'Kredensial SMTP di .env aktif'),
            $check('Login Google OAuth', $isSet('GOOGLE_CLIENT_ID') && $isSet('GOOGLE_CLIENT_SECRET'), 'GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET'),
            $check('ZegoCloud Ruang Sesi', $isSet('ZEGOCLOUD_APP_ID') && $isSet('ZEGOCLOUD_SERVER_SECRET'), 'App ID dan Server Secret Token04'),
            $check('Kunci Enkripsi Jurnal', isEncryptionKeyConfigured(), 'APP_ENCRYPTION_KEY di .env (AES-256-CBC + HMAC)'),
        ];

        $tx = $pdo->query("
            SELECT b.id, b.kode_booking, b.mode_layanan, b.tanggal_sesi, b.jam_mulai, b.durasi_jam,
                   b.total_harga, b.status AS booking_status, b.created_at,
                   up.nama AS pasien_nama, ups.nama AS psikolog_nama,
                   p.midtrans_order_id, p.metode_pembayaran, p.status AS payment_status, p.paid_at
            FROM booking b
            JOIN users up ON up.id = b.pasien_id
            JOIN users ups ON ups.id = b.psikolog_id
            LEFT JOIN pembayaran p ON p.booking_id = b.id
            ORDER BY b.created_at DESC
            LIMIT 100
        ")->fetchAll();

        $users = $pdo->query("
            SELECT u.id, u.nama, u.email, u.role, u.is_active, u.created_at,
                   pp.spesialisasi, pp.is_profile_complete
            FROM users u
            LEFT JOIN profil_psikolog pp ON pp.psikolog_id = u.id
            ORDER BY u.id ASC
        ")->fetchAll();

        $agg = $pdo->query("
            SELECT
                COUNT(b.id) AS total_tx,
                COALESCE(SUM(CASE WHEN p.status IN ('paid', 'forfeited') THEN b.total_harga ELSE 0 END), 0) AS total_paid,
                COALESCE(SUM(CASE WHEN p.status = 'refunded_100' THEN 1 ELSE 0 END), 0) AS total_refund100
            FROM booking b
            LEFT JOIN pembayaran p ON p.booking_id = b.id
        ")->fetch();

        return [
            'health'    => $checks,
            'transaksi' => $tx,
            'users'     => $users,
            'metrics'   => [
                'total_users'     => count($users),
                'total_psikolog'  => count(array_filter($users, static fn($u): bool => $u['role'] === 'psikolog' && (int) $u['is_active'] === 1)),
                'total_paid'      => (int) ($agg['total_paid'] ?? 0),
                'total_refund100' => (int) ($agg['total_refund100'] ?? 0),
                'simulation_mode' => $simMode,
            ],
        ];
    } catch (Throwable $e) {
        return ['health' => [], 'transaksi' => [], 'users' => [], 'metrics' => ['total_users' => 0, 'total_psikolog' => 0, 'total_paid' => 0, 'total_refund100' => 0, 'simulation_mode' => false]];
    }
}
