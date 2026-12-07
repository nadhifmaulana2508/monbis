<?php
if (!defined('API_ROUTER_ENTRY')) { http_response_code(404); exit; }

// 1. Load Controller & Database
require_once __DIR__ . '/../controllers/BucketFeController.php';
require_once __DIR__ . '/../config/database.php';

// Helper Response (Jika belum ada di global)
if (!function_exists('sendResponse')) {
    function sendResponse($status, $msg, $data = []) {
        header('Content-Type: application/json');
        echo json_encode(['status' => $status, 'message' => $msg, 'data' => $data]);
        exit;
    }
}

// 2. Inisialisasi
$controller = new BucketFeController($pdo);

// 3. Ambil Method & Input Body
$method = $_SERVER['REQUEST_METHOD'];
$input  = json_decode(file_get_contents("php://input"), true);

// 4. Switch Logic
switch ($method) {
    case 'POST':
        // Pastikan ada parameter 'type' agar tidak error
        $type = $input['type'] ?? '';

        $detailTypes = ['detail_migrasi_bucket', 'detail_lunas_migrasi'];
        $exportAction = trim((string)($input['export_action'] ?? ''));
        if ($exportAction !== '') {
            if ($exportAction !== 'detail' || !in_array($type, $detailTypes, true)) {
                sendResponse(400, 'Jenis ekspor detail tidak valid.');
            }

        } elseif (in_array($type, $detailTypes, true) && (int)($input['limit'] ?? 10) > 50) {
            sendResponse(403, 'Ekspor detail Migrasi Soft Collection tidak diizinkan.');
        }

        require_once __DIR__ . '/../helpers/rbac.php';
        try {
            $rbacUser = rbacFindUserByEmployeeId($pdo, (string)($user['employee_id'] ?? ''));
            $access = $rbacUser ? rbacEffectivePermissions($pdo, $rbacUser) : null;
        } catch (Throwable $e) {
            if ($exportAction !== '') {
                sendResponse(503, 'Izin ekspor belum dapat diverifikasi. Silakan coba lagi.');
            }
            $access = null;
        }

        if (empty($access['permissions']['page:migrasi_bucket_sc']['can_view'])) {
            sendResponse(403, 'Anda tidak memiliki akses ke Migrasi Soft Collection.');
        }

        $canViewSavings = !empty($access['permissions']['page:migrasi_bucket_sc']['can_view_savings']);
        if ($exportAction !== '' && empty($access['permissions']['page:migrasi_bucket_sc']['can_export_detail'])) {
            sendResponse(403, 'Anda tidak memiliki izin untuk mengekspor detail Migrasi Soft Collection.');
        }

        if ($type === 'rekap_migrasi_bucket') {
            // Untuk Matriks / Summary di Atas
            $controller->migrasiBucketOsc($input);

        } elseif (in_array($type, $detailTypes, true)) {
            // Untuk Tabel Rincian Nasabah (Drilldown)
            $controller->getMigrasiDetail($input, $user, $canViewSavings);

        } else {
            sendResponse(400, "Tipe request tidak dikenali: " . $type);
        }
        break;

    default:
        sendResponse(405, "Metode tidak diizinkan");
        break;
}

