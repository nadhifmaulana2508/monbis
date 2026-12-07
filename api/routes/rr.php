<?php
if (!defined('API_ROUTER_ENTRY')) { http_response_code(404); exit; }

// =============================================================
// ROUTER KHUSUS: REPAYMENT RATE (RR) - FIXED
// =============================================================

// 1. Load Dependencies (Gunakan require_once ke helper pusat)
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/rbac.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/RepaymentRateController.php';

// 2. Init Database (Cara Aman agar $pdo tidak null)
// Cek apakah function getPDO ada (dari config), atau ambil variabel $pdo langsung
$pdo = function_exists('getPDO') ? getPDO() : ($pdo ?? null);

if (!$pdo) {
    sendResponse(500, "Database Connection Failed (PDO is null)");
}

// 3. Init Controller
try {
    $controller = new RepaymentRateController($pdo);
} catch (Exception $e) {
    sendResponse(500, "Controller Init Failed: " . $e->getMessage());
}

// 4. Ambil Method & Input Body
$method = $_SERVER['REQUEST_METHOD'];
$raw    = file_get_contents("php://input");
$input  = json_decode($raw, true);

// Fallback: Jika input bukan JSON (misal form-data), ambil dari $_POST
if (!is_array($input)) {
    $input = $_POST ?: [];
}

// 5. Switch Logic
switch ($method) {
    case 'POST':
        // Validasi Parameter Type
        if (empty($input['type'])) {
            sendResponse(400, "Parameter 'type' diperlukan.");
        }

        // Normalisasi input (kecilkan huruf & hapus spasi)
        $type = strtolower(trim($input['type']));

        $rrPageTypes = ['rekap_rr', 'rekap_rr_area', 'rekap_rr_collection_area', 'detail_rekap_rr'];
        $canViewRrSavings = false;
        $isRrExport = in_array($type, $rrPageTypes, true) || ($type === 'detail_lunas_rr' && ($input['export_action'] ?? '') === 'detail');
        if ($isRrExport) {
            $user = rbacRequireUser($pdo);
            $rrPermissions = rbacEffectivePermissions($pdo, $user)['permissions']['page:rekap_rr'] ?? [];
            if (empty($rrPermissions['can_view'])) {
                sendResponse(403, 'Anda tidak memiliki akses ke menu Repayment Rate.');
            }
            $canViewRrSavings = !empty($rrPermissions['can_view_savings']);
            if (($input['export_action'] ?? '') === 'detail' && empty($rrPermissions['can_export_detail'])) {
                sendResponse(403, 'Anda tidak memiliki izin untuk mengekspor detail Repayment Rate.');
            }
            if (in_array($type, ['detail_rekap_rr', 'detail_lunas_rr'], true)
                && (int)($input['limit'] ?? 10) > 500
                && empty($rrPermissions['can_export_detail'])) {
                sendResponse(403, 'Unduh detail Repayment Rate tidak diizinkan.');
            }
            $controller->setCanViewSavings($canViewRrSavings);
        }

        // --- A. REKAP UTAMA (RR) ---
        if ($type === 'rekap_rr') {
            $controller->getRepaymentRate($input);

        } elseif ($type === 'rekap_rr_area') {
            $controller->getRepaymentRateArea($input);

        } elseif ($type === 'rekap_rr_collection_area') {
            $controller->getRepaymentRateCollectionArea($input);

        // --- B. DETAIL DRILL DOWN ---
        } elseif ($type === 'detail_rr') {
            $controller->getDetailRepaymentRate($input);

        } elseif ($type === 'detail_rekap_rr') {
            $controller->getDetailRekapRr($input);

        // --- C. MONITORING (EARLY WARNING) ---
        } elseif ($type === 'monitoring_rr') {
            $controller->getMonitoringLatePayers($input);

        // --- D. DETAIL PELUNASAN ---
        } elseif ($type === 'detail_lunas_rr') {
            $controller->getDetailLunasRR($input);
        
        // --- D. DETAIL PELUNASAN ---
        } elseif ($type === 'rr') {
            $controller->getRekapRr($input);
        
        } elseif ($type === 'otp_fe') {
            $controller->getRekapOtpBucket($input);

        } elseif ($type === 'detail_otp_fe') {
            $controller->getDetailOtpBucket($input);

        // --- ERROR: TYPE TIDAK DIKENAL ---
        } else {
            sendResponse(400, "Type request tidak dikenali: " . $type);
        }
        break;

    default:
        sendResponse(405, "Metode tidak diizinkan (Gunakan POST)");
        break;
}

