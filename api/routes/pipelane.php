<?php
if (!defined('API_ROUTER_ENTRY')) { http_response_code(404); exit; }
// File Location: api/pipelane/index.php

// 1. Load Dependencies (Mundur 2 folder ke root api)
require_once __DIR__ . '/../controllers/PipelaneController.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/rbac.php';

// 2. Init Database
// Cek fungsi getPDO (jika pakai pattern singleton) atau ambil variabel $pdo langsung
$pdo = function_exists('getPDO') ? getPDO() : ($pdo ?? null);

if (!$pdo) {
    sendResponse(500, "Database Connection Failed (PDO Not Initialized)");
}

try {
    $rbacUser = rbacRequireUser($pdo);
    $pipelinePermissions = rbacEffectivePermissions($pdo, $rbacUser)['permissions']['page:recom_pipelane'] ?? [];
} catch (Throwable $error) {
    error_log('[Rekomendasi Pipeline] permission lookup failed: ' . $error->getMessage());
    sendResponse(503, 'Hak akses Rekomendasi Pipeline belum dapat diverifikasi. Coba lagi.');
}

if (empty($pipelinePermissions['can_view'])) {
    sendResponse(403, 'Anda tidak memiliki akses ke menu Rekomendasi Pipeline.');
}

// 3. Init Controller
try {
    $controller = new PipelineController($pdo);
} catch (Exception $e) {
    sendResponse(500, "Controller Initialization Failed: " . $e->getMessage());
}

// 4. Ambil Method & Input Body
$method = $_SERVER['REQUEST_METHOD'];
$raw    = file_get_contents("php://input");
$input  = json_decode($raw, true);

// Fallback: Jika input bukan JSON (misal form-data), ambil dari $_POST
if (!is_array($input)) {
    $input = $_POST ?: [];
}

// 5. Routing Logic
switch ($method) {
    case 'POST':
        // Validasi keberadaan parameter type
        if (empty($input['type'])) {
            sendResponse(400, "Parameter 'type' diperlukan.");
        }

        // Normalisasi type (huruf kecil & hapus spasi)
        $type = strtolower(trim($input['type']));
        $exportAction = strtolower(trim((string)($input['export_action'] ?? '')));

        if ($type === 'rekap_pipeline' && $exportAction !== '' && $exportAction !== 'rekap') {
            sendResponse(400, 'Jenis ekspor Rekomendasi Pipeline tidak valid.');
        }
        if ($type === 'detail_pipeline' && $exportAction !== '' && $exportAction !== 'detail') {
            sendResponse(400, 'Jenis ekspor detail Rekomendasi Pipeline tidak valid.');
        }
        if ($exportAction === 'rekap' && empty($pipelinePermissions['can_export'])) {
            sendResponse(403, 'Anda tidak memiliki izin untuk mengekspor rekap Rekomendasi Pipeline.');
        }
        if ($exportAction === 'detail' && empty($pipelinePermissions['can_export_detail'])) {
            sendResponse(403, 'Anda tidak memiliki izin untuk mengekspor detail Rekomendasi Pipeline.');
        }
        if ($type === 'detail_pipeline' && $exportAction === '' && (int)($input['limit'] ?? 10) > 500
            && empty($pipelinePermissions['can_export_detail'])) {
            sendResponse(403, 'Unduh detail Rekomendasi Pipeline tidak diizinkan.');
        }

        // --- A. REKAP UTAMA (Dashboard) ---
        if ($type === 'rekap_pipeline') {
            $controller->getRekapPipeline($input);

        // --- B. DETAIL NASABAH (Modal) ---
        } elseif ($type === 'detail_pipeline') {
            $controller->getDetailPipeline($input, !empty($pipelinePermissions['can_view_savings']));

        // --- C. ERROR TYPE TIDAK DIKENALI ---
        } else {
            sendResponse(400, "Type tidak dikenali: " . $type);
        }
        break;

    default:
        sendResponse(405, "Metode tidak diizinkan (Gunakan POST)");
        break;
}
?>

