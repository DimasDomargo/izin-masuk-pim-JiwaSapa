<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/timezone.php';
require_once __DIR__ . '/../../config/ssr.php';

$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/jiwasapa/public/index.php'));
$basePath  = (string) preg_replace('#/public$#', '', $scriptDir);
$appUrl    = ($basePath === '' || $basePath === '/') ? '' : rtrim($basePath, '/');
$pageTitle = $pageTitle ?? 'JiwaSapa — Konsultasi Psikologi & Refleksi Diri';

$hariId  = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$bulanId = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$nowTs   = time();
$tglWibLabel = sprintf('%s, %d %s %s', $hariId[(int) date('w', $nowTs)], (int) date('j', $nowTs), $bulanId[(int) date('n', $nowTs)], date('Y', $nowTs));

$sessUser = null;
$initUnread = 0;
$upcomingSess = null;
if (!empty($_SESSION['user']['id'])) {
    $sessUser = [
        'id'    => (int) $_SESSION['user']['id'],
        'nama'  => (string) ($_SESSION['user']['nama'] ?? ''),
        'email' => (string) ($_SESSION['user']['email'] ?? ''),
        'role'  => (string) ($_SESSION['user']['role'] ?? 'pasien'),
    ];
    $initUnread   = ssrUnreadNotifCount((int) $sessUser['id']);
    $upcomingSess = ssrUpcomingBannerSession((int) $sessUser['id'], (string) $sessUser['role']);
}

$jiwaConfig = [
    'baseDateIso'        => date('Y-m-d', $nowTs),
    'serverTimeWib'      => date('H:i', $nowTs),
    'serverDateLbl'      => $tglWibLabel,
    'serverNowTs'        => $nowTs,
    'apiBase'            => $appUrl . '/api',
    'csrfToken'          => csrfToken(),
    'initialUser'        => $sessUser,
    'initialUnreadCount' => $initUnread,
    'upcomingSession'    => $upcomingSess,
];
$assetVer = static function (string $relPath): string {
    $full = __DIR__ . '/../../' . ltrim($relPath, '/');
    return (string) (@filemtime($full) ?: '4.1');
};
$isEmbed = isset($_GET['embed']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="description" content="JiwaSapa — Platform pemesanan jadwal dan ruang konseling psikologi non-fasyankes (chat, audio, video, tatap muka) dengan refleksi diri dan jurnal mood terenkripsi.">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:description" content="Pesan sesi psikolog lewat chat, suara, video, atau tatap muka pada kalender real 28 hari. Ruang aman, ephemeral, dan tanpa rekam medis.">
    <meta property="og:url" content="<?= htmlspecialchars(rtrim(env('APP_URL', 'https://jiwasapa.my.id'), '/') . ($_SERVER['REQUEST_URI'] ?? '/public/index.php'), ENT_QUOTES, 'UTF-8') ?>">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= $appUrl ?>/assets/img/brand/logo.svg?v=<?= $assetVer('assets/img/brand/logo.svg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="modulepreload" href="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/module.esm.js">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@500;700;800&family=Figtree:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="<?= $appUrl ?>/assets/css/tokens.css?v=<?= $assetVer('assets/css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= $appUrl ?>/assets/css/app.css?v=<?= $assetVer('assets/css/app.css') ?>">
    <link rel="stylesheet" href="<?= $appUrl ?>/assets/css/print.css?v=<?= $assetVer('assets/css/print.css') ?>" media="print">
<?php if (!$isEmbed): ?>
    <link rel="expect" href="#main-content" blocking="render">
<?php endif; ?>
    <script blocking="render">
        (function () {
            try {
                var t = localStorage.getItem('jiwasapa_theme');
                if (t === 'dark' || t === 'light') document.documentElement.setAttribute('data-theme', t);
            } catch (_) {}
        })();
        window.APP_URL = <?= json_encode($appUrl) ?>;
        window.JIWASAPA_CONFIG = <?= json_encode($jiwaConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    </script>
    <script defer src="<?= $appUrl ?>/assets/js/core/api.js?v=<?= $assetVer('assets/js/core/api.js') ?>"></script>
    <script defer src="<?= $appUrl ?>/assets/js/core/auth.js?v=<?= $assetVer('assets/js/core/auth.js') ?>"></script>
    <script defer src="<?= $appUrl ?>/assets/js/core/ui.js?v=<?= $assetVer('assets/js/core/ui.js') ?>"></script>
    <script type="module" blocking="render">
        import Alpine from 'https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/module.esm.js';
        window.Alpine = Alpine;
        Alpine.start();
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/sweetalert2@11.17.2/dist/sweetalert2.all.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/lucide@0.475.0/dist/umd/lucide.min.js"></script>
<?php if (!$isEmbed): ?>
    <script type="speculationrules">
        {
            "prefetch": [{
                "where": {
                    "and": [
                        { "href_matches": "<?= $appUrl ?>/public/*" },
                        { "not": { "href_matches": "*embed=*" } }
                    ]
                },
                "eagerness": "moderate"
            }]
        }
    </script>
<?php else: ?>
    <style>.rolebar, header, footer, a[href$="jadwal.php"] { display: none !important; } main { padding-top: .5rem !important; min-height: 0 !important; min-block-size: 0 !important; }</style>
<?php endif; ?>
</head>
<body x-data>
