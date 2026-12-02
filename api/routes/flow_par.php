<?php
if (!defined('API_ROUTER_ENTRY')) { http_response_code(404); exit; }

require_once __DIR__ . '/../controllers/FlowParController.php';
require_once __DIR__ . '/../controllers/config/database.php';

$controller = new FlowParController($pdo);

// Ambil method
$method = $_SERVER['REQUEST_METHOD'];

// POST body
$input = json_decode(file_get_contents("php://input"), true);

// Basis nominal hanya boleh memakai kolom yang memang tersedia.
// Default sengaja SALDO BANK agar endpoint aman saat dipanggil tanpa filter.
if (is_array($input) && in_array($input['type'] ?? '', ['Flow Par', 'Flow Par Dashboard', 'Flow Par Dashboard Detail', 'KL Baru'], true)) {
    $modeHitung = strtolower(trim((string)($input['hitung_berdasarkan'] ?? 'saldo_bank')));
    $input['hitung_berdasarkan'] = $modeHitung === 'baki_debet' ? 'baki_debet' : 'saldo_bank';
}

if (is_array($input) && isset($input['export_action'])) {
    $exportAction = strtolower(trim((string)$input['export_action']));
    $exportPermissions = [
        'rekap' => ['permission' => 'can_export', 'type' => 'Flow Par'],
        'detail' => ['permission' => 'can_export_detail', 'type' => 'KL Baru'],
    ];
    if (!isset($exportPermissions[$exportAction])) {
        sendResponse(400, 'Jenis ekspor Flow PAR tidak valid.');
        exit;
    }
    if (($input['type'] ?? '') !== $exportPermissions[$exportAction]['type']) {
        sendResponse(400, 'Jenis data tidak sesuai dengan aksi ekspor Flow PAR.');
        exit;
    }

    require_once __DIR__ . '/../helpers/rbac.php';
    try {
        $rbacUser = rbacFindUserByEmployeeId($pdo, (string)($user['employee_id'] ?? ''));
        $access = $rbacUser ? rbacEffectivePermissions($pdo, $rbacUser) : null;
    } catch (Throwable $e) {
        sendResponse(503, 'Izin ekspor belum dapat diverifikasi. Silakan coba lagi.');
        exit;
    }
    $permission = $exportPermissions[$exportAction]['permission'];
    if (empty($access['permissions']['page:report_flowpar'][$permission])) {
        sendResponse(403, 'Anda tidak memiliki izin untuk mengekspor ' . ($exportAction === 'detail' ? 'detail' : 'rekap') . ' Flow PAR.');
        exit;
    }
}

switch ($method) {
    case 'POST':
        if (!isset($input['type'])) {
            sendResponse(400, "Parameter 'type' diperlukan ('Flow Par', 'KL Baru', atau 'Last Created Nominatif')");
            exit;
        }

        if ($input['type'] === 'Flow Par') {
            $controller->getFlowPar($input);

        } elseif ($input['type'] === 'Flow Par Dashboard') {
            $controller->getFlowParDashboard($input);

        } elseif ($input['type'] === 'Flow Par Dashboard Detail') {
            $controller->getFlowParDashboardDetail($input);

        } elseif ($input['type'] === 'KL Baru') {
            if (!isset($input['kode_kantor'])) {
                sendResponse(400, "Parameter 'kode_kantor' wajib untuk type 'KL Baru'");
                exit;
            }
            $controller->getDebiturFlowPar($input);

        } elseif ($input['type'] === 'Last Created Nominatif') {
            $controller->getLastCreatedDate();
        } elseif ($input['type'] === '50 Besar') {
            $controller->getTop50FlowPar($input);
        } elseif ($input['type'] === 'Update KL Baru') {
            $controller->updateKomitmenKlBaru($input, is_array($user ?? null) ? $user : []);
        } elseif ($input['type'] === 'detail debitur') {
            $controller->getDetailDebitur($input);
        } elseif ($input['type'] === 'cari debitur') {
            $includeHiddenDetails = !array_key_exists('include_hidden_details', $input)
                || filter_var($input['include_hidden_details'], FILTER_VALIDATE_BOOLEAN);
            if ($includeHiddenDetails) {
                sendResponse(403, 'Ekspor Search Debitur sementara dinonaktifkan.');
                exit;
            }
            require_once __DIR__ . '/../helpers/rbac.php';
            $canViewSavings = false;
            try {
                $rbacUser = rbacFindUserByEmployeeId($pdo, (string)($user['employee_id'] ?? ''));
                $effective = $rbacUser ? rbacEffectivePermissions($pdo, $rbacUser) : null;
                $searchAccess = $effective['permissions']['page:search_debitur'] ?? [];
                $canViewSavings = !empty($searchAccess['can_view']) && !empty($searchAccess['can_view_savings']);
            } catch (Throwable $e) {
                error_log('Search Debitur savings permission lookup failed.');
            }
            $controller->searchDebiturKredit($input, $canViewSavings);
        } else {
            sendResponse(400, "Type tidak dikenali. Gunakan 'Flow Par', 'KL Baru', atau 'Last Created Nominatif'");
        }
        break;

    default:
        sendResponse(405, "Metode tidak diizinkan");
        break;
}

