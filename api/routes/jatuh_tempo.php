<?php
if (!defined('API_ROUTER_ENTRY')) { http_response_code(404); exit; }

require_once __DIR__ . '/../controllers/JatuhTempoController.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/rbac.php';

$rbacUser = rbacRequireUser($pdo);
try {
    $jtPermissions = rbacEffectivePermissions($pdo, $rbacUser)['permissions']['page:jatuh_tempo'] ?? [];
} catch (Throwable $error) {
    error_log('[Jatuh Tempo] permission lookup failed: ' . $error->getMessage());
    sendResponse(503, 'Hak akses Jatuh Tempo belum dapat diverifikasi. Coba lagi.');
}

if (empty($jtPermissions['can_view'])) {
    sendResponse(403, 'Anda tidak memiliki akses ke menu Jatuh Tempo Kredit.');
}

$controller = new JatuhTempoController($pdo);
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST ?: [];
}

switch ($method) {
    case 'POST':
        $type = strtolower(trim((string) ($input['type'] ?? '')));
        $exportAction = strtolower(trim((string) ($input['export_action'] ?? '')));

        if (!in_array($type, ['rekap prospek jatuh tempo', 'detail prospek jatuh tempo'], true)) {
            sendResponse(400, 'Tipe request Jatuh Tempo tidak dikenali.');
        }
        if ($exportAction !== '' && !in_array($exportAction, ['rekap', 'detail'], true)) {
            sendResponse(400, 'Jenis ekspor Jatuh Tempo tidak valid.');
        }
        if ($exportAction === 'rekap' && ($type !== 'rekap prospek jatuh tempo' || empty($jtPermissions['can_export']))) {
            sendResponse(403, 'Anda tidak memiliki izin untuk mengekspor rekap Jatuh Tempo.');
        }
        if ($exportAction === 'detail' && ($type !== 'detail prospek jatuh tempo' || empty($jtPermissions['can_export_detail']))) {
            sendResponse(403, 'Anda tidak memiliki izin untuk mengekspor detail Jatuh Tempo.');
        }
        if ($type === 'detail prospek jatuh tempo' && $exportAction === ''
            && (int) ($input['limit'] ?? 20) > 500
            && empty($jtPermissions['can_export_detail'])) {
            sendResponse(403, 'Unduh detail Jatuh Tempo tidak diizinkan.');
        }

        if ($type === 'rekap prospek jatuh tempo') {
            $controller->getRekapProspek($input);
        } elseif ($type === 'detail prospek jatuh tempo') {
            $controller->getDetailProspek($input);
        }
        break;

    default:
        sendResponse(405, 'Metode tidak diizinkan (Gunakan POST).');
        break;
}
