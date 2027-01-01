<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/response.php';

$psi   = requireRole('psikolog');
$psiId = (int) $psi['id'];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$uploadDir = dirname(__DIR__, 2) . '/assets/uploads/psikolog';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0755, true);
}

$removeOldCustom = static function () use ($uploadDir, $psiId): void {
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $f = $uploadDir . "/psi_{$psiId}.{$ext}";
        if (is_file($f)) {
            @unlink($f);
        }
    }
};

if ($method === 'DELETE') {
    $removeOldCustom();
    jsonResponse(true, 'Foto profil dikembalikan ke tampilan default.', [
        'photo_url'        => resolvePsikologPhotoUrl($psiId),
        'has_custom_photo' => false,
    ]);
}

if ($method !== 'POST') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}

if (!isset($_FILES['foto']) || !is_array($_FILES['foto'])) {
    jsonResponse(false, 'Pilih file gambar terlebih dahulu.', [], 400);
}

$file = $_FILES['foto'];
$err  = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
if ($err !== UPLOAD_ERR_OK) {
    jsonResponse(false, 'Gagal mengunggah gambar. Pastikan ukuran file maksimal 2 MB.', [], 400);
}

$maxBytes = 2 * 1024 * 1024;
if ((int) ($file['size'] ?? 0) <= 0 || (int) $file['size'] > $maxBytes) {
    jsonResponse(false, 'Ukuran gambar maksimal 2 MB.', [], 400);
}

$tmpPath = (string) ($file['tmp_name'] ?? '');
if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
    jsonResponse(false, 'File unggahan tidak valid.', [], 400);
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = (string) $finfo->file($tmpPath);
$allowed = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];
if (!isset($allowed[$mime])) {
    jsonResponse(false, 'Format foto harus JPG, PNG, atau WebP.', [], 400);
}

// Verifikasi tambahan bahwa file benar-benar gambar valid
if (@getimagesize($tmpPath) === false) {
    jsonResponse(false, 'File bukan gambar yang valid.', [], 400);
}

$ext    = $allowed[$mime];
$target = $uploadDir . "/psi_{$psiId}.{$ext}";

$removeOldCustom();
if (!move_uploaded_file($tmpPath, $target)) {
    jsonResponse(false, 'Gagal menyimpan foto profil di server.', [], 500);
}
@chmod($target, 0644);

jsonResponse(true, 'Foto profil berhasil diperbarui.', [
    'photo_url'        => resolvePsikologPhotoUrl($psiId),
    'has_custom_photo' => true,
]);
