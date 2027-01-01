<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Metode HTTP tidak diizinkan.', [], 405);
}

$q    = trim((string) ($_GET['q'] ?? ''));
$mode = trim((string) ($_GET['mode'] ?? ''));

$allowedModes = ['chat', 'audio', 'video', 'tatap_muka'];
if ($mode !== '' && !in_array($mode, $allowedModes, true)) {
    jsonResponse(false, 'Mode layanan tidak valid.', [], 400);
}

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

    if ($mode !== '') {
        $sql .= " AND {$tarifColumns[$mode]} > 0 ";
    }

    $sql .= "
        GROUP BY
            u.id,
            u.nama,
            pp.spesialisasi,
            pp.bio,
            pp.tarif_chat,
            pp.tarif_audio,
            pp.tarif_video,
            pp.tarif_tatap_muka,
            pp.izinkan_3_jam,
            pp.alamat_praktik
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

    jsonResponse(true, 'Daftar psikolog berhasil dimuat.', [
        'psikolog' => $rows,
    ]);
} catch (Throwable $e) {
    logBackendError('psikolog/katalog', $e);
    jsonResponse(false, 'Terjadi kesalahan server.', [], 500);
}