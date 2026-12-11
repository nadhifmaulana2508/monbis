<?php
if (!defined('API_ROUTER_ENTRY')) { http_response_code(404); exit; }

require_once __DIR__ . '/../controllers/KreditController.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/rbac.php';

$controller = new KreditController($pdo);

// Ambil method
$method = $_SERVER['REQUEST_METHOD'];

// POST body
$input = json_decode(file_get_contents("php://input"), true);

$canViewMobSavings = false;
$canExportMobDetail = false;
if (in_array($input['type'] ?? '', ['mob_vintage', 'detail_mob_debitur'], true)) {
    $user = rbacRequireUser($pdo);
    $mobPermissions = rbacEffectivePermissions($pdo, $user)['permissions']['page:mob'] ?? [];
    if (empty($mobPermissions['can_view'])) {
        sendResponse(403, 'Anda tidak memiliki akses ke menu MOB.');
    }
    $canViewMobSavings = !empty($mobPermissions['can_view_savings']);
    $canExportMobDetail = !empty($mobPermissions['can_export_detail']);
    if (($input['export_action'] ?? '') === 'detail' && empty($mobPermissions['can_export_detail'])) {
        sendResponse(403, 'Anda tidak memiliki izin untuk mengekspor detail MOB.');
    }
    if (($input['type'] ?? '') === 'detail_mob_debitur'
        && (int)($input['limit'] ?? 10) > 500
        && empty($mobPermissions['can_export_detail'])) {
        sendResponse(403, 'Unduh detail MOB tidak diizinkan.');
    }
}

switch ($method) {
    case 'POST':
        if (!isset($input['type'])) {
            sendResponse(400, "Parameter 'type' diperlukan ('Flow Par', 'KL Baru', atau 'Last Created Nominatif')");
            exit;
        }

        if ($input['type'] === 'Realisasi Kredit') {
            $controller->getRealisasiKredit($input);
        } elseif ($input['type'] === 'top realisasi') {
            $controller->getTopRealisasi($input);
        } elseif ($input['type'] === 'detail realisasi ao') {
            $controller->getDetailRealisasiAO($input);
        } elseif ($input['type'] === 'kelolaan ao be') {
            $controller->getKelolaanAoBe($input);
        } elseif ($input['type'] === 'detail kelolaan ao be') {
            $controller->getDetailKelolaanAoBe($input);
        } elseif ($input['type'] === 'mob_vintage') {
            $controller->getRekapMob6Bulan($input, $canViewMobSavings, $canExportMobDetail);
        } elseif ($input['type'] === 'detail_mob_debitur') {
            $controller->getDetailMobDebitur($input, $canViewMobSavings, $canExportMobDetail);
        } elseif ($input['type'] === 'Migrasi Kolek') {
            $controller->getMigrasiKolek($input);
        } elseif ($input['type'] === 'kolektibilitas') {
            $controller->getKolek($input);
        } elseif ($input['type'] === 'rekap_realisasi_growth') {
            $controller->getRealisasiSum($input);
        } elseif ($input['type'] === 'detail_realisasi_growth') {
            $controller->getDetailRealisasiUpdate($input);
        } elseif ($input['type'] === 'list_promo') {
            $controller->getListPromo($input);
        } elseif ($input['type'] === 'rekap_promo') {
            $controller->getRekapPromo($input);
        } elseif ($input['type'] === 'detail_promo') {
            $controller->getDetailPromo($input);
        } elseif ($input['type'] === 'chart_promo') {
            $controller->getChartPromo($input);
        } elseif ($input['type'] === 'usia_kredit') {
            $controller->getRekapUsiaKredit($input);
        } elseif ($input['type'] === 'progress_kredit') {
            $controller->getRekapProgressKredit($input);
        } elseif ($input['type'] === 'detail_progress_kredit') {
            $controller->getDetailProgressKredit($input);
        } elseif ($input['type'] === 'produk_kredit') {
            $controller->getRekapProdukKredit($input);
        } elseif ($input['type'] === 'gambaran_kredit_cabang') {
            $controller->getGambaranKreditCabang($input);
        } elseif ($input['type'] === 'detail_produk_kredit') {
            $controller->getDetailProdukKredit($input);
        } elseif ($input['type'] === 'npl_breakdown') {
            $controller->getNplBreakdown($input);
        } elseif ($input['type'] === 'npl_breakdown_detail') {
            $controller->getNplBreakdownDetail($input);
        
            


        } elseif ($input['type'] === 'Detail Realisasi Kredit') {
            if (!isset($input['kode_kantor'])) {
                sendResponse(400, "Parameter 'kode_kantor' wajib untuk type 'Detail Realisasi Kredit'");
                exit;
            }
            $controller->getDetailRealisasiKredit($input);



        } else {
            sendResponse(400, "Type tidak dikenali. Gunakan 'Flow Par', 'KL Baru', atau 'Last Created Nominatif'");
        }
        break;

    default:
        sendResponse(405, "Metode tidak diizinkan");
        break;
}

