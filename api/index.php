<?php

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', '86400');
    session_start();
}

require_once __DIR__ . '/helpers/response.php';
require_once __DIR__ . '/helpers/cors.php';
applyApiCors();

$method = $_SERVER['REQUEST_METHOD'];
$request = $_GET['request'] ?? '';
$segments = explode('/', trim($request, '/'));

$endpoint = $segments[0] ?? ''; // ex: 'catalog'
if ($endpoint !== '' && $endpoint !== 'auth') {
    // Semua API selain endpoint autentikasi wajib melewati verifikasi SSO.
    require_once __DIR__ . '/helpers/sso_guard.php';
    $user = requireAppAuth();
    if (empty($_SERVER['MONBIS_TV_SESSION_ACTIVE'])) {
        require_once __DIR__ . '/helpers/password_policy.php';
        try {
            passwordPolicyEnsureSession();
            $employeeId = (string)($user['employee_id'] ?? '');
            passwordPolicyAdoptUpstreamRequirement($employeeId, !empty($user['must_change_password']));
            if (passwordPolicyIsRequired($employeeId)) {
                sendResponse(403, 'Ganti password wajib diselesaikan sebelum menggunakan menu Monbis.');
            }
        } catch (Throwable $passwordPolicyError) {
            error_log('Password change session validation failed.');
            sendResponse(503, 'Validasi keamanan akun sedang tidak tersedia. Silakan coba lagi.');
        }
    }
}

// Dashboard memuat beberapa endpoint bersamaan. Lepas kunci sesi setelah
// autentikasi selesai agar request tersebut tidak antre sampai query selesai.
if (in_array($endpoint, ['date', 'kode', 'dashboard', 'lapkeu', 'cs_call'], true)
    && session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

if (!defined('API_ROUTER_ENTRY')) define('API_ROUTER_ENTRY', true);

switch ($endpoint) {
    case '':
        sendResponse(200, "API is running");
        break;
    case 'users':
        require __DIR__ . '/routes/user.php';
        break;
    case 'catalog':
        $_GET['segments'] = $segments; // Pass segments ke route
        require __DIR__ . '/routes/catalog.php';
        break;
    case 'asset':
        $_GET['segments'] = $segments; // Pass segments ke route
        require __DIR__ . '/routes/asset.php';
        break;
    case 'auth':
        require __DIR__ . '/routes/auth.php';
        break;
    case 'hapus_buku':
        require __DIR__ . '/routes/hapus_buku.php';
        break;
    case 'date':
        require __DIR__ . '/routes/date.php';
        break;
    case 'flow_par':
        require __DIR__ . '/routes/flow_par.php';
        break;
    case 'cs_call':
        require __DIR__ . '/routes/cs_call.php';
        break;
    case 'npl':
        require __DIR__ . '/routes/npl.php';
        break;
    case 'kredit':
        require __DIR__ . '/routes/kredit.php';
        break;
    case 'kode':
        require __DIR__ . '/routes/kode.php';
        break;
    case 'anggota':
        require __DIR__ . '/routes/anggota.php';
        break;
    case 'bucket':
        require __DIR__ . '/routes/bucket.php';
        break;
    case 'ckpn':
        require __DIR__ . '/routes/ckpn.php';
        break;
    case 'kolek':
        require __DIR__ . '/routes/kolek.php';
        break;
    case 'kunjungan':
        require __DIR__ . '/routes/kunjungan.php';
        break;
    case 'jt':
        require __DIR__ . '/routes/jatuh_tempo.php';
        break;
    case 'bucket_fe':
        require __DIR__ . '/routes/bucket_fe.php';
        break;
    case 'rr':
        require __DIR__ . '/routes/rr.php';
        break;
    case 'proyeksi_rr':
        require __DIR__ . '/routes/proyeksi_rr.php';
        break;
    case 'komitmen':
        require __DIR__ . '/routes/komitmen.php';
        break;
    case 'pipelane':
        require __DIR__ . '/routes/pipelane.php';
        break;
    case 'dashboard':
        require __DIR__ . '/routes/dashboard.php';
        break;
    case 'monev':
        require __DIR__ . '/routes/monev.php';
        break;
    case 'lapkeu':
        require __DIR__ . '/routes/lapkeu.php';
        break;
    case 'transaksi':
        require __DIR__ . '/routes/transaksi.php';
        break;
    case 'prospek':
        require __DIR__ . '/routes/prospek.php';
        break;
    case 'prospek_sync':
        require __DIR__ . '/routes/prospek_sync.php';
        break;
    case 'dev_tracking':
        require __DIR__ . '/routes/dev_tracking.php';
        break;
    case 'rbb':
        require __DIR__ . '/routes/rbb.php';
        break;
    case 'kinerja_report':
        require __DIR__ . '/routes/kinerja_report.php';
        break;
    case 'rbb_v2':
        // RBB V2 tetap memakai autentikasi SSO seperti API laporan lain.
        require __DIR__ . '/routes/rbb.php';
        break;
    case 'pipelane_monitoring_kredit':
        require __DIR__ . '/routes/pipelane_monitoring_kredit.php';
        break;
    case 'kpi':
        require __DIR__ . '/routes/kpi.php';
        break;
    case 'paparan_settings':
        require __DIR__ . '/routes/paparan_settings.php';
        break;
    case 'event_theme':
        require __DIR__ . '/routes/event_theme.php';
        break;
    case 'chatbot':
        require __DIR__ . '/routes/chatbot.php';
        break;
    case 'maping_ao_remedial':
        require __DIR__ . '/routes/maping_ao_remedial.php';
        break;
    case 'rbac':
        require __DIR__ . '/routes/rbac.php';
        break;
    case 'audit_log':
        require __DIR__ . '/routes/audit_log.php';
        break;

    default:
        sendResponse(404, "Endpoint tidak ditemukan");
        break;
}
