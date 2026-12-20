<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/timezone.php';

$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/jiwasapa/public/index.php'));
$basePath  = (string) preg_replace('#/public$#', '', $scriptDir);
$appUrl    = ($basePath === '' || $basePath === '/') ? '' : rtrim($basePath, '/');
$pageTitle = $pageTitle ?? 'JiwaSapa — Konsultasi Psikologi & Refleksi Diri';

$hariId  = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$bulanId = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$nowTs   = time();
$tglWibLabel = sprintf('%s, %d %s %s', $hariId[(int) date('w', $nowTs)], (int) date('j', $nowTs), $bulanId[(int) date('n', $nowTs)], date('Y', $nowTs));

$jiwaConfig = [
    'baseDateIso'   => date('Y-m-d', $nowTs),
    'serverTimeWib' => date('H:i', $nowTs),
    'serverDateLbl' => $tglWibLabel,
    'apiBase'       => $appUrl . '/api',
    'csrfToken'     => csrfToken(),
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= $appUrl ?>/assets/img/brand/logo.svg">
    <script>
        (function () {
            try {
                var t = localStorage.getItem('jiwasapa_theme');
                if (t === 'dark' || t === 'light') document.documentElement.setAttribute('data-theme', t);
            } catch (_) {}
        })();
        window.APP_URL = <?= json_encode($appUrl) ?>;
        window.JIWASAPA_CONFIG = <?= json_encode($jiwaConfig, JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@500;700;800&family=Figtree:wght@400;500;600;700&display=swap">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { corePlugins: { preflight: false } };</script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="<?= $appUrl ?>/assets/css/tokens.css?v=3.0">
    <link rel="stylesheet" href="<?= $appUrl ?>/assets/css/app.css?v=3.0">
    <link rel="stylesheet" href="<?= $appUrl ?>/assets/css/print.css?v=3.0">
    <script src="<?= $appUrl ?>/assets/js/core/api.js?v=3.0"></script>
    <script src="<?= $appUrl ?>/assets/js/core/auth.js?v=3.0"></script>
    <script src="<?= $appUrl ?>/assets/js/core/ui.js?v=3.0"></script>
<?php if (isset($_GET['embed'])): ?>
    <style>.rolebar, header, footer, a[href$="jadwal.php"] { display: none !important; } main { padding-top: .5rem !important; }</style>
<?php endif; ?>
</head>
<body x-data x-init="$store.auth.checkSession()">