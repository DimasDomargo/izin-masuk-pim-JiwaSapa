<?php
declare(strict_types=1);

/**
 * Generator PDF 1.4 Native (1 Halaman A4 Vektor) untuk E-Ticket & Invoice JiwaSapa.
 * Tanpa pustaka eksternal, langsung menghasilkan dokumen PDF resmi siap unduh.
 */
function pdfCleanText(string $text): string
{
    $map = [
        '—' => '-',
        '–' => '-',
        '•' => '-',
        '·' => '|',
        '→' => '->',
        '“' => '"',
        '”' => '"',
        '‘' => "'",
        '’' => "'",
    ];
    $text = strtr($text, $map);
    $text = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $text) ?? $text;
    if (function_exists('iconv')) {
        $conv = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($conv !== false) {
            $text = $conv;
        }
    } else {
        $text = preg_replace('/[^\x20-\x7E]/', '?', $text) ?? $text;
    }
    return strtr($text, [
        '\\' => '\\\\',
        '('  => '\\(',
        ')'  => '\\)',
    ]);
}

function pdfWrapLines(string $text, int $maxChars = 76): array
{
    $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    if ($text === '') {
        return ['-'];
    }
    return explode("\n", wordwrap($text, $maxChars, "\n", true));
}

function buildEticketPdfBinary(array $b): string
{
    $pageW = 595.28;
    $pageH = 841.89;
    $yTop  = static fn(float $top): float => round($pageH - $top, 2);
    $rgb   = static fn(int $r, int $g, int $bl): string => sprintf('%.3f %.3f %.3f', $r / 255, $g / 255, $bl / 255);

    $ops = [];
    $fillRect = static function (float $x, float $top, float $w, float $h, array $c) use (&$ops, $yTop, $rgb): void {
        $y = $yTop($top + $h);
        $ops[] = sprintf('%s rg %.2f %.2f %.2f %.2f re f', $rgb($c[0], $c[1], $c[2]), $x, $y, $w, $h);
    };
    $strokeRect = static function (float $x, float $top, float $w, float $h, array $c, float $lw = 1.0, string $dash = '[] 0') use (&$ops, $yTop, $rgb): void {
        $y = $yTop($top + $h);
        $ops[] = sprintf('q %.2f w %s d %s RG %.2f %.2f %.2f %.2f re S Q', $lw, $dash, $rgb($c[0], $c[1], $c[2]), $x, $y, $w, $h);
    };
    $line = static function (float $x1, float $top1, float $x2, float $top2, array $c, float $lw = 0.8, string $dash = '[] 0') use (&$ops, $yTop, $rgb): void {
        $ops[] = sprintf('q %.2f w %s d %s RG %.2f %.2f m %.2f %.2f l S Q', $lw, $dash, $rgb($c[0], $c[1], $c[2]), $x1, $yTop($top1), $x2, $yTop($top2));
    };
    $text = static function (float $x, float $top, string $str, string $font = 'F1', float $size = 10.5, array $c = [29, 42, 51]) use (&$ops, $yTop, $rgb): void {
        $ops[] = sprintf('BT /%s %.2f Tf %s rg 1 0 0 1 %.2f %.2f Tm (%s) Tj ET', $font, $size, $rgb($c[0], $c[1], $c[2]), $x, $yTop($top), pdfCleanText($str));
    };

    $statusRaw = (string) ($b['status'] ?? 'pending');
    $isResched = (int) ($b['is_rescheduled'] ?? 0) === 1;
    if (str_starts_with($statusRaw, 'cancelled')) {
        $statusLabel = $statusRaw === 'cancelled_refund' ? 'DIBATALKAN (REFUND 100%)' : 'DIBATALKAN (0% REFUND)';
        $badgeBg     = [253, 236, 235];
        $badgeInk    = [162, 59, 52];
    } elseif ($statusRaw === 'pending') {
        $statusLabel = 'MENUNGGU PEMBAYARAN';
        $badgeBg     = [253, 245, 226];
        $badgeInk    = [138, 92, 20];
    } elseif ($isResched) {
        $statusLabel = 'LUNAS | DIJADWAL ULANG';
        $badgeBg     = [253, 245, 226];
        $badgeInk    = [138, 92, 20];
    } else {
        $statusLabel = $statusRaw === 'completed' ? 'SESI SELESAI | LUNAS' : 'LUNAS & TERKONFIRMASI';
        $badgeBg     = [223, 243, 244];
        $badgeInk    = [21, 92, 99];
    }

    $modeMap = [
        'chat'       => 'Konseling Chat Privat',
        'audio'      => 'Konseling Voice Call + Chat',
        'video'      => 'Konseling Video Call + Chat',
        'tatap_muka' => 'Konseling Tatap Muka',
    ];
    $modeKey   = (string) ($b['mode_layanan'] ?? 'chat');
    $modeLabel = $modeMap[$modeKey] ?? ucfirst($modeKey);
    $kode      = (string) ($b['kode_booking'] ?? '-');
    $orderId   = (string) ($b['midtrans_order_id'] ?? '-');
    $jamMulai  = substr((string) ($b['jam_mulai'] ?? '00:00'), 0, 5);
    $durasi    = (int) ($b['durasi_jam'] ?? 1);
    $jamAkhir  = sprintf('%02d:00', ((int) substr($jamMulai, 0, 2)) + $durasi);
    $jadwalStr = sprintf('%s  |  %s - %s WIB (%d Jam)', (string) ($b['tanggal_sesi'] ?? '-'), $jamMulai, $jamAkhir, $durasi);
    $totalRp   = 'Rp ' . number_format((int) ($b['total_harga'] ?? 0), 0, ',', '.');
    $tarifJam  = 'Rp ' . number_format((int) round(((int) ($b['total_harga'] ?? 0)) / max(1, $durasi)), 0, ',', '.');
    $metode    = (string) ($b['metode_pembayaran'] ?: ($statusRaw === 'pending' ? 'Menunggu Pembayaran' : 'Midtrans Payment'));
    $paidAt    = !empty($b['paid_at']) ? ((string) $b['paid_at'] . ' WIB') : '-';

    // Latar kanvas lembut
    $fillRect(0, 0, $pageW, $pageH, [244, 250, 250]);

    // Kartu utama putih
    $cardX = 42.0;
    $cardY = 42.0;
    $cardW = $pageW - 84.0;
    $cardH = 756.0;
    $fillRect($cardX, $cardY, $cardW, $cardH, [255, 255, 255]);
    $strokeRect($cardX, $cardY, $cardW, $cardH, [205, 228, 230], 1.2);

    // Header Brand Teal JiwaSapa
    $fillRect($cardX, $cardY, $cardW, 92.0, [21, 92, 99]);
    $fillRect($cardX, $cardY + 88.0, $cardW, 4.0, [217, 119, 87]);

    // Kotak Kode Booking di kanan header
    $fillRect($cardX + $cardW - 184, $cardY + 18, 158, 54, [31, 122, 131]);
    $text($cardX + $cardW - 172, $cardY + 35, 'KODE BOOKING', 'F2', 8.0, [206, 239, 241]);
    $text($cardX + $cardW - 172, $cardY + 55, $kode, 'F3', 12.2, [255, 255, 255]);

    $text($cardX + 26, $cardY + 36, 'JiwaSapa', 'F2', 23, [255, 255, 255]);
    $text($cardX + 26, $cardY + 55, 'E-TICKET RESMI & INVOICE PEMBAYARAN', 'F2', 9.5, [196, 234, 236]);
    $text($cardX + 26, $cardY + 71, 'Platform Konseling Non-Fasyankes  |  Zona Waktu WIB (UTC+7)', 'F1', 8.4, [223, 243, 244]);

    // Baris Status & Nomor Invoice
    $curY = $cardY + 114.0;
    $badgeW = max(145.0, strlen($statusLabel) * 6.5 + 24.0);
    $fillRect($cardX + 26, $curY, $badgeW, 24.0, $badgeBg);
    $text($cardX + 38, $curY + 16, $statusLabel, 'F2', 9.2, $badgeInk);

    $text($cardX + $cardW - 235, $curY + 10, 'Order / Invoice ID:', 'F1', 8.8, [91, 107, 119]);
    $text($cardX + $cardW - 235, $curY + 23, $orderId, 'F3', 10.0, [29, 42, 51]);

    $curY += 40.0;
    $line($cardX + 26, $curY, $cardX + $cardW - 26, $curY, [216, 234, 236], 1.0);

    // Bagian 1: Informasi Peserta & Konselor (2 Kolom)
    $curY += 22.0;
    $text($cardX + 26, $curY, 'INFORMASI PASIEN', 'F2', 8.8, [31, 122, 131]);
    $text($cardX + 270, $curY, 'PSIKOLOG KONSELOR', 'F2', 8.8, [31, 122, 131]);

    $curY += 18.0;
    $text($cardX + 26, $curY, (string) ($b['pasien_nama'] ?? '-'), 'F2', 11.5, [29, 42, 51]);
    $text($cardX + 270, $curY, (string) ($b['psikolog_nama'] ?? '-'), 'F2', 11.5, [29, 42, 51]);

    $curY += 15.0;
    $text($cardX + 26, $curY, (string) ($b['pasien_email'] ?? '-'), 'F1', 9.5, [91, 107, 119]);
    $spesLines = pdfWrapLines((string) ($b['spesialisasi'] ?? 'Konseling Psikologi'), 40);
    $text($cardX + 270, $curY, $spesLines[0], 'F1', 9.5, [91, 107, 119]);

    // Bagian 2: Kotak Detail Jadwal & Layanan
    $curY += 26.0;
    $fillRect($cardX + 26, $curY, $cardW - 52, 122.0, [243, 250, 250]);
    $strokeRect($cardX + 26, $curY, $cardW - 52, 122.0, [211, 232, 234], 1.0);

    $text($cardX + 42, $curY + 22, 'DETAIL JADWAL & RUANG SESI', 'F2', 9.2, [21, 92, 99]);
    $line($cardX + 42, $curY + 30, $cardX + $cardW - 42, $curY + 30, [211, 232, 234], 0.8);

    $rowsJadwal = [
        ['Jadwal & Durasi', $jadwalStr],
        ['Metode Layanan', $modeLabel],
        ['Akses Ruang / Lokasi', $modeKey === 'tatap_muka'
            ? ('Lokasi Praktik: ' . ((string) ($b['alamat_praktik'] ?: 'Koordinasi via ruang chat lokasi H-24 jam')))
            : 'Ruang Ephemeral ZegoCloud (dibuka H-10 menit sebelum sesi, tanpa rekaman)'],
    ];
    $ry = $curY + 48.0;
    foreach ($rowsJadwal as [$lbl, $val]) {
        $text($cardX + 42, $ry, $lbl, 'F1', 9.5, [91, 107, 119]);
        $wrapped = pdfWrapLines($val, 52);
        foreach ($wrapped as $idx => $wLine) {
            $text($cardX + 175, $ry + ($idx * 13.0), $wLine, $idx === 0 ? 'F2' : 'F1', 9.6, [29, 42, 51]);
        }
        $ry += 23.0 + (count($wrapped) - 1) * 11.0;
    }

    // Bagian 3: Rincian Pembayaran (Invoice)
    $curY += 146.0;
    $text($cardX + 26, $curY, 'RINCIAN PEMBAYARAN (INVOICE)', 'F2', 9.5, [21, 92, 99]);
    $curY += 10.0;
    $fillRect($cardX + 26, $curY, $cardW - 52, 26.0, [234, 245, 246]);
    $text($cardX + 40, $curY + 17, 'Deskripsi Layanan', 'F2', 9.2, [21, 92, 99]);
    $text($cardX + 295, $curY + 17, 'Tarif / Jam', 'F2', 9.2, [21, 92, 99]);
    $text($cardX + 382, $curY + 17, 'Durasi', 'F2', 9.2, [21, 92, 99]);
    $text($cardX + 432, $curY + 17, 'Subtotal', 'F2', 9.2, [21, 92, 99]);

    $curY += 26.0;
    $text($cardX + 40, $curY + 20, $modeLabel, 'F2', 9.8, [29, 42, 51]);
    $text($cardX + 40, $curY + 34, 'Bersama ' . (string) ($b['psikolog_nama'] ?? '-'), 'F1', 8.8, [91, 107, 119]);
    $text($cardX + 295, $curY + 25, $tarifJam, 'F1', 9.5, [29, 42, 51]);
    $text($cardX + 386, $curY + 25, $durasi . ' Jam', 'F1', 9.5, [29, 42, 51]);
    $text($cardX + 432, $curY + 25, $totalRp, 'F2', 9.8, [29, 42, 51]);
    $line($cardX + 26, $curY + 46, $cardX + $cardW - 26, $curY + 46, [220, 236, 238], 0.8);

    $curY += 58.0;
    $text($cardX + 40, $curY, 'Metode Pembayaran:', 'F1', 9.2, [91, 107, 119]);
    $text($cardX + 150, $curY, strtoupper($metode), 'F2', 9.2, [29, 42, 51]);
    $text($cardX + 40, $curY + 16, 'Waktu Pelunasan:', 'F1', 9.2, [91, 107, 119]);
    $text($cardX + 150, $curY + 16, $paidAt, 'F1', 9.2, [29, 42, 51]);

    // Kotak Total Bayar di Kanan
    $fillRect($cardX + 292, $curY - 12, $cardW - 318, 42.0, [223, 243, 244]);
    $text($cardX + 306, $curY + 5, 'TOTAL PEMBAYARAN', 'F2', 8.5, [21, 92, 99]);
    $text($cardX + 306, $curY + 22, $totalRp, 'F2', 13.5, [21, 92, 99]);

    // Garis Potong E-Ticket (Perforated Stub)
    $stubY = $cardY + $cardH - 132.0;
    $line($cardX + 18, $stubY, $cardX + $cardW - 18, $stubY, [31, 122, 131], 1.1, '[5 4] 0');

    // Catatan Kebijakan & Keamanan di Bagian Bawah Kartu
    $text($cardX + 26, $stubY + 24, 'KETENTUAN & PANDUAN SESI JIWASAPA', 'F2', 9.0, [21, 92, 99]);
    $notes = [
        '1. Simpan dokumen PDF ini sebagai bukti pemesanan dan pelunasan resmi sesi konseling Anda.',
        '2. Reschedule gratis maksimal 1x dapat dilakukan paling lambat 30 menit sebelum jadwal sesi dimulai.',
        '3. Pembatalan mandiri oleh pasien berlaku kebijakan 0% refund; pembatalan oleh psikolog berlaku 100% refund.',
        '4. JiwaSapa adalah platform non-fasyankes (tanpa rekam medis klinis, ruang konseling bersifat ephemeral).',
    ];
    foreach ($notes as $i => $nt) {
        $text($cardX + 26, $stubY + 41 + ($i * 14.0), $nt, 'F1', 8.4, [91, 107, 119]);
    }

    $printedAt = date('Y-m-d H:i') . ' WIB';
    $appBase   = rtrim(env('APP_URL', 'https://jiwasapa.my.id'), '/');
    $line($cardX + 26, $cardY + $cardH - 28, $cardX + $cardW - 26, $cardY + $cardH - 28, [225, 238, 240], 0.7);
    $text($cardX + 26, $cardY + $cardH - 13, 'Diterbitkan otomatis oleh ' . $appBase, 'F1', 8.0, [115, 130, 140]);
    $text($cardX + $cardW - 185, $cardY + $cardH - 13, 'Dicetak: ' . $printedAt, 'F1', 8.0, [115, 130, 140]);

    $stream = implode("\n", $ops);

    $objects = [
        1 => '<< /Type /Catalog /Pages 2 0 R >>',
        2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        3 => sprintf(
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 4 0 R /F2 5 0 R /F3 6 0 R >> >> /Contents 7 0 R >>',
            $pageW,
            $pageH
        ),
        4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        6 => '<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold /Encoding /WinAnsiEncoding >>',
        7 => "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream",
    ];

    $pdf     = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $offsets = [];
    foreach ($objects as $num => $body) {
        $offsets[$num] = strlen($pdf);
        $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
    }

    $xrefPos = strlen($pdf);
    $count   = count($objects) + 1;
    $pdf    .= "xref\n0 {$count}\n";
    $pdf    .= "0000000000 65535 f \n";
    foreach ($offsets as $off) {
        $pdf .= sprintf("%010d 00000 n \n", $off);
    }
    $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

    return $pdf;
}
