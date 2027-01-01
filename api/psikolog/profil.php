<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/response.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method !== 'GET' && $method !== 'POST') {
    jsonResponse(false, 'Metode HTTP tidak diizinkan.', [], 405);
}

$user       = requireRole('psikolog');
$psikologId = (int) $user['id'];
$pdo        = getDB();

try {
    if ($method === 'GET') {
        $stmt = $pdo->prepare("
            SELECT
                psikolog_id,
                spesialisasi,
                bio,
                tarif_chat,
                tarif_audio,
                tarif_video,
                tarif_tatap_muka,
                izinkan_3_jam,
                alamat_praktik,
                midtrans_server_key,
                midtrans_client_key,
                is_profile_complete
            FROM profil_psikolog
            WHERE psikolog_id = ?
            LIMIT 1
        ");
        $stmt->execute([$psikologId]);
        $profil = $stmt->fetch();

        if (!$profil) {
            $pdo->prepare('INSERT IGNORE INTO profil_psikolog (psikolog_id) VALUES (?)')->execute([$psikologId]);
            $stmt->execute([$psikologId]);
            $profil = $stmt->fetch();
        }

        $profil['psikolog_id']         = (int) $profil['psikolog_id'];
        $profil['tarif_chat']          = (int) $profil['tarif_chat'];
        $profil['tarif_audio']         = (int) $profil['tarif_audio'];
        $profil['tarif_video']         = (int) $profil['tarif_video'];
        $profil['tarif_tatap_muka']    = (int) $profil['tarif_tatap_muka'];
        $profil['izinkan_3_jam']       = (int) $profil['izinkan_3_jam'];
        $profil['is_profile_complete'] = (int) $profil['is_profile_complete'];
        $profil['midtrans_server_key'] = maskSecret($profil['midtrans_server_key'] ?? null);

        jsonResponse(true, 'Profil psikolog berhasil dimuat.', ['profil' => $profil]);
    }

    $input             = getJsonInput();
    $spesialisasi      = trim((string) ($input['spesialisasi'] ?? ''));
    $bio               = trim((string) ($input['bio'] ?? ''));
    $tarifChat         = (int) ($input['tarif_chat'] ?? 0);
    $tarifAudio        = (int) ($input['tarif_audio'] ?? 0);
    $tarifVideo        = (int) ($input['tarif_video'] ?? 0);
    $tarifTatapMuka    = (int) ($input['tarif_tatap_muka'] ?? 0);
    $izinkan3Jam       = !empty($input['izinkan_3_jam']) ? 1 : 0;
    $alamatPraktik     = trim((string) ($input['alamat_praktik'] ?? ''));
    $midtransServerKey = array_key_exists('midtrans_server_key', $input)
        ? trim((string) $input['midtrans_server_key'])
        : null;
    // Nilai tersamar (diawali •) berarti tidak diubah; jangan timpa kunci asli dengan bentuk masking
    if ($midtransServerKey !== null && str_starts_with($midtransServerKey, '•')) {
        $midtransServerKey = null;
    }
    $midtransClientKey = array_key_exists('midtrans_client_key', $input)
        ? trim((string) $input['midtrans_client_key'])
        : null;

    if ($tarifChat < 0 || $tarifAudio < 0 || $tarifVideo < 0 || $tarifTatapMuka < 0
        || $tarifChat > 50000000 || $tarifAudio > 50000000 || $tarifVideo > 50000000 || $tarifTatapMuka > 50000000) {
        jsonResponse(false, 'Tarif layanan harus berada di rentang 0 hingga Rp 50.000.000.', [], 400);
    }
    if (mb_strlen($spesialisasi) > 150 || mb_strlen($bio) > 3000 || mb_strlen($alamatPraktik) > 255) {
        jsonResponse(false, 'Panjang teks spesialisasi (maks. 150), bio (maks. 3000), atau alamat (maks. 255) melebihi batas.', [], 400);
    }

    if ($tarifTatapMuka > 0 && $alamatPraktik === '') {
        jsonResponse(false, 'Alamat praktik wajib diisi jika tarif tatap muka aktif.', [], 400);
    }

    $hasTarif          = ($tarifChat > 0 || $tarifAudio > 0 || $tarifVideo > 0 || $tarifTatapMuka > 0);
    $isProfileComplete = ($spesialisasi !== '' && $bio !== '' && $hasTarif) ? 1 : 0;

    $stmt = $pdo->prepare("
        INSERT INTO profil_psikolog (
            psikolog_id, spesialisasi, bio,
            tarif_chat, tarif_audio, tarif_video, tarif_tatap_muka,
            izinkan_3_jam, alamat_praktik,
            midtrans_server_key, midtrans_client_key,
            is_profile_complete
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            spesialisasi        = VALUES(spesialisasi),
            bio                 = VALUES(bio),
            tarif_chat          = VALUES(tarif_chat),
            tarif_audio         = VALUES(tarif_audio),
            tarif_video         = VALUES(tarif_video),
            tarif_tatap_muka    = VALUES(tarif_tatap_muka),
            izinkan_3_jam       = VALUES(izinkan_3_jam),
            alamat_praktik      = VALUES(alamat_praktik),
            midtrans_server_key = COALESCE(VALUES(midtrans_server_key), midtrans_server_key),
            midtrans_client_key = COALESCE(VALUES(midtrans_client_key), midtrans_client_key),
            is_profile_complete = VALUES(is_profile_complete)
    ");
    $stmt->execute([
        $psikologId,
        $spesialisasi,
        $bio,
        $tarifChat,
        $tarifAudio,
        $tarifVideo,
        $tarifTatapMuka,
        $izinkan3Jam,
        $alamatPraktik !== '' ? $alamatPraktik : null,
        ($midtransServerKey === null || $midtransServerKey === '') ? null : encryptAppSecret($midtransServerKey),
        $midtransClientKey === '' ? null : $midtransClientKey,
        $isProfileComplete,
    ]);

    if ($isProfileComplete === 1) {
        ensure28DaySlots($pdo, $psikologId);
    }

    $savedKeys = $pdo->prepare('SELECT midtrans_server_key, midtrans_client_key FROM profil_psikolog WHERE psikolog_id = ? LIMIT 1');
    $savedKeys->execute([$psikologId]);
    $keyRow = $savedKeys->fetch() ?: [];

    jsonResponse(true, 'Profil psikolog berhasil disimpan.', [
        'profil' => [
            'psikolog_id'         => $psikologId,
            'spesialisasi'        => $spesialisasi,
            'bio'                 => $bio,
            'tarif_chat'          => $tarifChat,
            'tarif_audio'         => $tarifAudio,
            'tarif_video'         => $tarifVideo,
            'tarif_tatap_muka'    => $tarifTatapMuka,
            'izinkan_3_jam'       => $izinkan3Jam,
            'alamat_praktik'      => $alamatPraktik !== '' ? $alamatPraktik : null,
            'midtrans_server_key' => maskSecret($keyRow['midtrans_server_key'] ?? null),
            'midtrans_client_key' => $keyRow['midtrans_client_key'] ?? null,
            'is_profile_complete' => $isProfileComplete,
        ],
    ]);
} catch (Throwable $e) {
    logBackendError('psikolog/profil', $e);
    jsonResponse(false, 'Terjadi kesalahan server.', [], 500);
}