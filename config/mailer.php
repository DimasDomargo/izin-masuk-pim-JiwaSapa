<?php
declare(strict_types=1);

require_once __DIR__ . '/env.php';

function sendJiwaMail(string $toEmail, string $toName, string $subject, string $htmlBody, ?string $replyToEmail = null, ?string $replyToName = null): array
{
    $base = __DIR__ . '/../libs/PHPMailer';
    $loaded = false;
    foreach ([$base . '/src', $base] as $dir) {
        if (is_file($dir . '/PHPMailer.php') && is_file($dir . '/SMTP.php') && is_file($dir . '/Exception.php')) {
            require_once $dir . '/Exception.php';
            require_once $dir . '/PHPMailer.php';
            require_once $dir . '/SMTP.php';
            $loaded = true;
            break;
        }
    }

    $smtpUser = trim(env('SMTP_USERNAME'));
    $smtpPass = trim(env('SMTP_PASSWORD'));
    if (!$loaded || $smtpUser === '' || $smtpPass === '' || str_contains($smtpUser, 'email_sistem@')) {
        return ['sent' => false, 'error' => 'SMTP belum dikonfigurasi atau pustaka PHPMailer belum dipasang (mode lokal/offline).'];
    }

    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = env('SMTP_HOST', 'smtp.gmail.com');
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtpUser;
        $mail->Password   = $smtpPass;
        $mail->SMTPSecure = env('SMTP_ENCRYPTION', 'tls') === 'ssl' ? 'ssl' : 'tls';
        $mail->Port       = (int) env('SMTP_PORT', '587');
        $mail->Timeout    = 5;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom($smtpUser, env('SMTP_FROM_NAME', 'JiwaSapa Platform'));
        $mail->addAddress($toEmail, $toName);
        if ($replyToEmail && filter_var($replyToEmail, FILTER_VALIDATE_EMAIL)) {
            $mail->addReplyTo($replyToEmail, $replyToName ?? $replyToEmail);
        }
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '</p>'], "\n", $htmlBody));
        $mail->send();
        return ['sent' => true, 'error' => null];
    } catch (Throwable $e) {
        return ['sent' => false, 'error' => 'Gagal mengirim email SMTP (offline/timeout): ' . $e->getMessage()];
    }
}