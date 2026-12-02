<?php
if (!defined('API_ROUTER_ENTRY')) { http_response_code(404); exit; }

require_once __DIR__ . '/../controllers/NplController.php';
require_once __DIR__ . '/../controllers/config/database.php';

$controller = new NplController($pdo);

// Ambil method
$method = $_SERVER['REQUEST_METHOD'];

// POST body
$input = json_decode(file_get_contents("php://input"), true);

switch ($method) {
    case 'POST':
        if (!isset($input['type'])) {
            sendResponse(400, "Parameter 'type' diperlukan ('Flow Par', 'KL Baru', atau 'Last Created Nominatif')");
            exit;
        }

        if (isset($input['export_action'])) {
            $exportAction = strtolower(trim((string)$input['export_action']));
            $exportPermissions = [
                'rekap' => ['permission' => 'can_export', 'type' => 'Potensi NPL'],
                'detail' => ['permission' => 'can_export_detail', 'type' => 'Debitur Potensi NPL'],
                'recovery_rekap' => ['permission' => 'can_export', 'type' => 'Recovery NPL'],
                'recovery_detail' => ['permission' => 'can_export_detail', 'types' => ['lunas', 'backflow', 'angsuran', 'total_recovery']],
            ];
            if (!isset($exportPermissions[$exportAction])) {
                sendResponse(400, 'Jenis ekspor tidak valid.');
                exit;
            }
            $expectedType = $exportPermissions[$exportAction]['type'] ?? null;
            $expectedTypes = $exportPermissions[$exportAction]['types'] ?? [];
            if (($expectedType !== null && $input['type'] !== $expectedType)
                || ($expectedTypes && !in_array($input['type'], $expectedTypes, true))) {
                sendResponse(400, 'Jenis data tidak sesuai dengan aksi ekspor.');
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
            $featureKey = str_starts_with($exportAction, 'recovery_')
                ? 'page:report_recovery_npl'
                : 'page:report_potensi_npl';
            if (empty($access['permissions'][$featureKey][$permission])) {
                $reportLabel = str_starts_with($exportAction, 'recovery_') ? 'Recovery NPL' : 'Potensi NPL';
                sendResponse(403, 'Anda tidak memiliki izin untuk mengekspor ' . ($permission === 'can_export_detail' ? 'detail ' : 'rekap ') . $reportLabel . '.');
                exit;
            }
        }

        if ($input['type'] === 'NPL') {
            $controller->getNpl($input);

        } elseif ($input['type'] === 'KL Baru') {
            if (!isset($input['kode_kantor'])) {
                sendResponse(400, "Parameter 'kode_kantor' wajib untuk type 'KL Baru'");
                exit;
            }
            $controller->getDebiturFlowPar($input);

        } elseif ($input['type'] === 'Recovery NPL') {
            $controller->getRecoveryNpl($input);
        } elseif ($input['type'] === '25 NPL Terbesar') {
            $controller->getTop25NplPerCabang($input);
        } elseif ($input['type'] === 'Potensi NPL') {
            $controller->getPotensiNplRekap($input);
        } elseif ($input['type'] === 'Debitur Potensi NPL') {
            $controller->getDetailPotensiNpl($input);
        } elseif ($input['type'] === 'Potensi NPL Dashboard Detail') {
            $controller->getDetailPotensiNpl($input);
        } elseif ($input['type'] === 'Backet') {
            $controller->getBucket($input = []);
        
        } elseif (in_array($input['type'], ['lunas', 'backflow', 'angsuran', 'total_recovery'])) {
            $controller->getDetailRecoveryNpl($input);

        } else {
            sendResponse(400, "Type tidak dikenali. Gunakan 'Flow Par', 'KL Baru', atau 'Last Created Nominatif'");
        }
        break;

    default:
        sendResponse(405, "Metode tidak diizinkan");
        break;
}

