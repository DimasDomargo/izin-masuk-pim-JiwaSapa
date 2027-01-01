<?php
declare(strict_types=1);

require_once __DIR__ . '/env.php';

/**
 * Memeriksa apakah APP_ENCRYPTION_KEY sudah diisi dengan kunci asli (bukan placeholder).
 */
function isEncryptionKeyConfigured(): bool
{
    $key = trim(env('APP_ENCRYPTION_KEY'));
    if (strlen($key) < 16) {
        return false;
    }
    return !preg_match('/^(ganti_|default_dev_key|ubah_|xxxx)/i', $key);
}

function appMasterKeyMaterial(): string
{
    $raw = trim(env('APP_ENCRYPTION_KEY'));
    if ($raw === '') {
        error_log('[JiwaSapa WARN] APP_ENCRYPTION_KEY kosong di .env; segera isi kunci acak minimal 32 karakter.');
        $raw = 'default_dev_key_32_characters_ok';
    }
    return $raw;
}

/**
 * Kunci turunan kompatibel-mundur untuk dekripsi catatan AES-256-CBC generasi pertama.
 */
function deriveUserJournalKey(int $userId): string
{
    return hash('sha256', appMasterKeyMaterial() . ':' . $userId, true);
}

/**
 * Enkripsi jurnal harian memakai AES-256-CBC + HMAC-SHA256 (Encrypt-then-MAC, prefix "v2:").
 * Tetap menggunakan cipher AES-256-CBC sesuai spesifikasi arsitektur, ditambah autentikasi integritas.
 */
function encryptJournal(string $plaintext, int $userId): string
{
    $encKey = deriveUserJournalKey($userId);
    $macKey = hash_hmac('sha256', 'journal-mac:' . $userId, appMasterKeyMaterial(), true);
    $iv     = random_bytes(16);

    $ciphertext = openssl_encrypt($plaintext, 'AES-256-CBC', $encKey, OPENSSL_RAW_DATA, $iv);
    if ($ciphertext === false) {
        throw new RuntimeException('Gagal mengenkripsi catatan.');
    }

    $mac = hash_hmac('sha256', 'v2|' . $userId . '|' . $iv . $ciphertext, $macKey, true);
    return 'v2:' . base64_encode($iv . $mac . $ciphertext);
}

/**
 * Dekripsi jurnal harian: mendukung format terautentikasi "v2:" maupun format lama base64(IV + ciphertext).
 */
function decryptJournal(string $encodedPayload, int $userId): string
{
    if (str_starts_with($encodedPayload, 'v2:')) {
        $raw = base64_decode(substr($encodedPayload, 3), true);
        if ($raw === false || strlen($raw) <= 48) {
            return '';
        }
        $iv         = substr($raw, 0, 16);
        $mac        = substr($raw, 16, 32);
        $ciphertext = substr($raw, 48);

        $macKey   = hash_hmac('sha256', 'journal-mac:' . $userId, appMasterKeyMaterial(), true);
        $expected = hash_hmac('sha256', 'v2|' . $userId . '|' . $iv . $ciphertext, $macKey, true);
        if (!hash_equals($expected, $mac)) {
            return '';
        }

        $encKey    = deriveUserJournalKey($userId);
        $decrypted = openssl_decrypt($ciphertext, 'AES-256-CBC', $encKey, OPENSSL_RAW_DATA, $iv);
        return $decrypted !== false ? $decrypted : '';
    }

    // Kompatibilitas mundur untuk baris data lama / seed 02_data.sql
    $raw = base64_decode($encodedPayload, true);
    if ($raw === false || strlen($raw) <= 16) {
        return '';
    }
    $key        = deriveUserJournalKey($userId);
    $iv         = substr($raw, 0, 16);
    $ciphertext = substr($raw, 16);
    $decrypted  = openssl_decrypt($ciphertext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    return $decrypted !== false ? $decrypted : '';
}

/**
 * Enkripsi rahasia konfigurasi aplikasi di database (mis. midtrans_server_key psikolog).
 */
function encryptAppSecret(?string $plaintext): ?string
{
    $clean = trim((string) $plaintext);
    if ($clean === '') {
        return null;
    }
    if (str_starts_with($clean, 'enc1:')) {
        return $clean;
    }

    $encKey = hash_hmac('sha256', 'app-secret-enc', appMasterKeyMaterial(), true);
    $macKey = hash_hmac('sha256', 'app-secret-mac', appMasterKeyMaterial(), true);
    $iv     = random_bytes(16);

    $cipher = openssl_encrypt($clean, 'AES-256-CBC', $encKey, OPENSSL_RAW_DATA, $iv);
    if ($cipher === false) {
        throw new RuntimeException('Gagal mengenkripsi kunci rahasia.');
    }
    $mac = hash_hmac('sha256', 'enc1|' . $iv . $cipher, $macKey, true);
    return 'enc1:' . base64_encode($iv . $mac . $cipher);
}

/**
 * Dekripsi rahasia konfigurasi dari database; otomatis menerima nilai plaintext lama bila belum terenkripsi.
 */
function decryptAppSecret(?string $stored): ?string
{
    $clean = trim((string) $stored);
    if ($clean === '') {
        return null;
    }
    if (!str_starts_with($clean, 'enc1:')) {
        return $clean;
    }

    $raw = base64_decode(substr($clean, 5), true);
    if ($raw === false || strlen($raw) <= 48) {
        return null;
    }
    $iv     = substr($raw, 0, 16);
    $mac    = substr($raw, 16, 32);
    $cipher = substr($raw, 48);

    $macKey   = hash_hmac('sha256', 'app-secret-mac', appMasterKeyMaterial(), true);
    $expected = hash_hmac('sha256', 'enc1|' . $iv . $cipher, $macKey, true);
    if (!hash_equals($expected, $mac)) {
        return null;
    }

    $encKey = hash_hmac('sha256', 'app-secret-enc', appMasterKeyMaterial(), true);
    $plain  = openssl_decrypt($cipher, 'AES-256-CBC', $encKey, OPENSSL_RAW_DATA, $iv);
    return $plain !== false ? $plain : null;
}
