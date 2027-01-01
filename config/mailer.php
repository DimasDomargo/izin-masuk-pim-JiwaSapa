<?php
declare(strict_types=1);

require_once __DIR__ . '/env.php';

/**
 * Mengirim email HTML.
 * Urutan: PHPMailer (jika ada di libs/PHPMailer) -> klien SMTP native bawaan (tanpa pustaka tambahan).
 * Selalu mengembalikan ['sent' => bool, 'error' => ?string] dan tidak pernah melempar exception.
 */
function sendJiwaMail(string $toEmail, string $toName, string $subject, string $htmlBody, ?string $replyToEmail = null, ?string $replyToName = null): array
{
    $smtpHost = trim(env('SMTP_HOST', 'smtp.gmail.com'));
    $smtpUser = trim(env('SMTP_USERNAME'));
    $smtpPass = trim(env('SMTP_PASSWORD'));
    $enc      = strtolower(trim(env('SMTP_ENCRYPTION', 'tls')));
    $port     = (int) env('SMTP_PORT', '587');
    $fromName = str_replace(["\r", "\n"], '', env('SMTP_FROM_NAME', 'JiwaSapa Platform'));
    $toEmail  = str_replace(["\r", "\n"], '', trim($toEmail));
    $toName   = str_replace(["\r", "\n"], '', trim($toName));
    $subject  = str_replace(["\r", "\n"], ' ', trim($subject));
    $replyToName  = $replyToName !== null ? str_replace(["\r", "\n"], '', trim($replyToName)) : null;
    $replyToEmail = $replyToEmail !== null ? str_replace(["\r", "\n"], '', trim($replyToEmail)) : null;

    // Nilai contoh dari .env.example dianggap belum dikonfigurasi
    $placeholder = $smtpUser === '' || $smtpPass === ''
        || str_contains($smtpUser, 'email_sistem@') || str_contains($smtpPass, 'app_password');
    if ($placeholder) {
        return ['sent' => false, 'error' => 'SMTP belum dikonfigurasi (SMTP_USERNAME/SMTP_PASSWORD di .env).'];
    }
    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return ['sent' => false, 'error' => 'Alamat tujuan email tidak valid.'];
    }

    $replyTo = ($replyToEmail && filter_var($replyToEmail, FILTER_VALIDATE_EMAIL)) ? $replyToEmail : null;

    $base = __DIR__ . '/../libs/PHPMailer';
    foreach ([$base . '/src', $base] as $dir) {
        if (is_file($dir . '/PHPMailer.php') && is_file($dir . '/SMTP.php') && is_file($dir . '/Exception.php')) {
            return sendViaPhpMailer($dir, $smtpHost, $smtpUser, $smtpPass, $enc, $port, $fromName, $toEmail, $toName, $subject, $htmlBody, $replyTo, $replyToName);
        }
    }

    return smtpSendNative([
        'host' => $smtpHost,
        'port' => $port,
        'enc'  => $enc,
        'user' => $smtpUser,
        'pass' => $smtpPass,
    ], $smtpUser, $fromName, $toEmail, $toName, $subject, $htmlBody, $replyTo, $replyToName);
}

function sendViaPhpMailer(string $dir, string $host, string $user, string $pass, string $enc, int $port, string $fromName, string $toEmail, string $toName, string $subject, string $htmlBody, ?string $replyTo, ?string $replyToName): array
{
    require_once $dir . '/Exception.php';
    require_once $dir . '/PHPMailer.php';
    require_once $dir . '/SMTP.php';
    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = $host;
        $mail->SMTPAuth   = true;
        $mail->Username   = $user;
        $mail->Password   = $pass;
        $mail->SMTPSecure = $enc === 'ssl' ? 'ssl' : 'tls';
        $mail->Port       = $port;
        $mail->Timeout    = 10;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom($user, $fromName);
        $mail->addAddress($toEmail, $toName);
        if ($replyTo) {
            $mail->addReplyTo($replyTo, $replyToName ?? $replyTo);
        }
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '</p>'], "\n", $htmlBody));
        $mail->send();
        return ['sent' => true, 'error' => null];
    } catch (Throwable $e) {
        return ['sent' => false, 'error' => 'Gagal mengirim email SMTP: ' . $e->getMessage()];
    }
}

/**
 * Klien SMTP minimal (RFC 5321) dengan STARTTLS/SSL dan AUTH LOGIN.
 * Autentikasi hanya dilakukan di atas koneksi terenkripsi (enc = tls atau ssl).
 */
function smtpSendNative(array $cfg, string $fromEmail, string $fromName, string $toEmail, string $toName, string $subject, string $htmlBody, ?string $replyTo, ?string $replyToName): array
{
    $fp = null;
    try {
        $scheme = $cfg['enc'] === 'ssl' ? 'ssl://' : 'tcp://';
        $fp = @stream_socket_client($scheme . $cfg['host'] . ':' . $cfg['port'], $errno, $errstr, 10, STREAM_CLIENT_CONNECT);
        if (!$fp) {
            throw new RuntimeException("Tidak dapat terhubung ke {$cfg['host']}:{$cfg['port']} ({$errstr})");
        }
        stream_set_timeout($fp, 10);

        smtpExpect($fp, [220]);
        $ehloHost = 'localhost';
        smtpCommand($fp, "EHLO {$ehloHost}", [250]);

        if ($cfg['enc'] === 'tls') {
            smtpCommand($fp, 'STARTTLS', [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('Gagal memulai TLS (STARTTLS).');
            }
            smtpCommand($fp, "EHLO {$ehloHost}", [250]);
        }

        $encrypted = in_array($cfg['enc'], ['tls', 'ssl'], true);
        if ($encrypted && $cfg['user'] !== '') {
            smtpCommand($fp, 'AUTH LOGIN', [334]);
            smtpCommand($fp, base64_encode($cfg['user']), [334]);
            smtpCommand($fp, base64_encode($cfg['pass']), [235]);
        }

        smtpCommand($fp, "MAIL FROM:<{$fromEmail}>", [250]);
        smtpCommand($fp, "RCPT TO:<{$toEmail}>", [250, 251]);
        smtpCommand($fp, 'DATA', [354]);

        $encName = static fn(string $s): string => '=?UTF-8?B?' . base64_encode($s) . '?=';
        $headers = [
            'Date: ' . date('r'),
            'From: ' . ($fromName !== '' ? $encName($fromName) . " <{$fromEmail}>" : "<{$fromEmail}>"),
            'To: ' . ($toName !== '' ? $encName($toName) . " <{$toEmail}>" : "<{$toEmail}>"),
        ];
        if ($replyTo) {
            $headers[] = 'Reply-To: ' . ($replyToName ? $encName($replyToName) . " <{$replyTo}>" : "<{$replyTo}>");
        }
        $headers[] = 'Subject: ' . $encName($subject);
        $headers[] = 'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $cfg['host'] . '>';
        $headers[] = 'MIME-Version: 1.0';
        $headers[] = 'Content-Type: text/html; charset=UTF-8';
        $headers[] = 'Content-Transfer-Encoding: base64';

        $body = chunk_split(base64_encode($htmlBody), 76, "\r\n");
        $message = implode("\r\n", $headers) . "\r\n\r\n" . $body;
        // Dot-stuffing sesuai RFC 5321 agar baris berawalan titik tidak memutus DATA
        $message = preg_replace('/^\./m', '..', $message) ?? $message;

        fwrite($fp, $message . "\r\n.\r\n");
        smtpExpect($fp, [250]);
        smtpCommand($fp, 'QUIT', [221]);
        fclose($fp);
        return ['sent' => true, 'error' => null];
    } catch (Throwable $e) {
        if (is_resource($fp)) {
            fclose($fp);
        }
        return ['sent' => false, 'error' => 'Gagal mengirim email SMTP: ' . $e->getMessage()];
    }
}

/** @param resource $fp */
function smtpCommand($fp, string $command, array $expected): void
{
    fwrite($fp, $command . "\r\n");
    smtpExpect($fp, $expected);
}

/** @param resource $fp */
function smtpExpect($fp, array $expected): void
{
    $code = 0;
    $line = '';
    do {
        $line = fgets($fp, 1024);
        if ($line === false) {
            throw new RuntimeException('Koneksi SMTP terputus atau timeout.');
        }
        $code = (int) substr($line, 0, 3);
    } while (strlen($line) >= 4 && $line[3] === '-');

    if (!in_array($code, $expected, true)) {
        throw new RuntimeException('Server SMTP menolak perintah (' . trim($line) . ').');
    }
}
