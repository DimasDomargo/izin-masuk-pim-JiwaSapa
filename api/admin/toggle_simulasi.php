<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/env.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}
$admin = requireRole('admin');

$input = getJsonInput();
$next  = !empty($input['simulation_mode']) ? 'true' : 'false';
if (!updateEnvValue('MIDTRANS_SIMULATION_MODE', $next)) {
    jsonResponse(false, 'Gagal memperbarui berkas .env.', [], 500);
}

logAdminAudit('toggle_midtrans_simulation', (int) $admin['id'], ['simulation_mode' => $next]);

jsonResponse(true, 'MIDTRANS_SIMULATION_MODE diperbarui ke ' . $next, [
    'simulation_mode' => ($next === 'true'),
]);
