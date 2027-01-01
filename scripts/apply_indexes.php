<?php
declare(strict_types=1);

/**
 * Menerapkan composite index performa secara idempoten pada database jiwasapa yang sudah berjalan
 * tanpa perlu mereset volume data (docker compose down -v).
 * Dapat dipanggil dari CLI (php scripts/apply_indexes.php) maupun otomatis sekali saat boot.
 */
require_once __DIR__ . '/../config/database.php';

function ensurePerformanceIndexes(?PDO $pdo = null): array
{
    $pdo    = $pdo ?? getDB();
    $dbName = env('DB_NAME', 'jiwasapa');

    $indexes = [
        ['users',          'idx_users_role_active',             '(role, is_active)'],
        ['booking',        'idx_booking_pasien_status_mulai',   '(pasien_id, status, waktu_mulai)'],
        ['booking',        'idx_booking_psikolog_status_mulai', '(psikolog_id, status, waktu_mulai)'],
        ['booking',        'idx_booking_status_created',        '(status, created_at)'],
        ['booking',        'idx_booking_status_selesai',        '(status, waktu_selesai)'],
        ['booking',        'idx_booking_reminder',              '(status, reminder_h24_sent, reminder_h1_sent, waktu_mulai)'],
        ['pembayaran',     'idx_pembayaran_status',             '(status)'],
        ['catatan_harian', 'idx_jurnal_pasien_tanggal',         '(pasien_id, tanggal, id)'],
        ['notifikasi',     'idx_notif_user_read_created',       '(user_id, is_read, created_at)'],
        ['ulasan',         'idx_ulasan_psikolog_id',            '(psikolog_id, id)'],
    ];

    $cek = $pdo->prepare('SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ?');
    $dibuat = 0;
    $sudah  = 0;

    foreach ($indexes as [$tbl, $idx, $cols]) {
        $cek->execute([$dbName, $tbl, $idx]);
        if ((int) $cek->fetchColumn() > 0) {
            $sudah++;
            continue;
        }
        $pdo->exec("ALTER TABLE `{$tbl}` ADD INDEX `{$idx}` {$cols}");
        $dibuat++;
    }

    return ['added' => $dibuat, 'existing' => $sudah];
}

if (PHP_SAPI === 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath((string) $_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    $res = ensurePerformanceIndexes();
    echo "[OK] Indeks selesai diperiksa: {$res['added']} ditambahkan, {$res['existing']} sudah ada." . PHP_EOL;
}
