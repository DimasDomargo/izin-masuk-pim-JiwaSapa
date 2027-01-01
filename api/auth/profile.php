<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/response.php';

$authUser = requireAuth();
$pdo      = getDB();
$userId   = (int) $authUser['id'];
$method   = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($method === 'GET') {
        $stmt = $pdo->prepare("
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
            jsonResponse(false, 'Data akun tidak ditemukan.', [], 404);
        }
        $profil['id'] = (int) $profil['id'];
        // Server key rahasia: didekripsi di memori lalu hanya bentuk tersamar yang dikirim ke browser
        $profil['midtrans_server_key'] = maskSecret($profil['midtrans_server_key'] ?? null);
        $profil['photo_url']           = $profil['role'] === 'psikolog' ? resolvePsikologPhotoUrl($userId) : '';
        $profil['has_custom_photo']    = $profil['role'] === 'psikolog' ? hasCustomPsikologPhoto($userId) : false;
        jsonResponse(true, 'Data profil berhasil dimuat.', ['profil' => $profil]);
    }

    if ($method === 'POST') {
        $input = getJsonInput();
        $nama  = trim((string) ($input['nama'] ?? ''));
        if ($nama === '' || mb_strlen($nama) > 120) {
            jsonResponse(false, 'Nama lengkap wajib diisi (maksimal 120 karakter).', [], 400);
        }
        $pdo->prepare('UPDATE users SET nama = ? WHERE id = ?')->execute([$nama, $userId]);
        $_SESSION['user']['nama'] = $nama;
        jsonResponse(true, 'Nama profil berhasil diperbarui.', ['user' => $_SESSION['user']]);
    }
} catch (Throwable $e) {
    logBackendError('auth/profile', $e);
    jsonResponse(false, 'Terjadi kesalahan saat memproses profil.', [], 500);
}

jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
