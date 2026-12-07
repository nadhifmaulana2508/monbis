<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/components/bootstrap.php';

$baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/report-dpk/v-2')), '/');
if ($baseUrl === '' || $baseUrl === '.') $baseUrl = '/report-dpk/v-2';
$v2Runtime = v2_runtime_config($baseUrl);
$legacyBase = $v2Runtime['backend_base_url'];
$apiBase = $v2Runtime['api_base_url'];
$rbbRouteBase = $v2Runtime['module'] === 'rbb' ? $baseUrl : $baseUrl . '/rbb';

function v2_route_from_request(string $baseUrl): array
{
    $queryRoute = trim(str_replace('\\', '/', (string)($_GET['v2_route'] ?? '')), '/');
    if ($queryRoute !== '') {
        $routePath = $queryRoute;
    } else {
        $requestPath = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '');
        $basePath = (string)(parse_url($baseUrl, PHP_URL_PATH) ?: $baseUrl);
        $basePath = rtrim(str_replace('\\', '/', $basePath), '/');
        $routePath = $basePath !== '' && strpos($requestPath, $basePath) === 0
            ? substr($requestPath, strlen($basePath))
            : $requestPath;
        $routePath = trim((string)$routePath, '/');
    }
    if ($routePath === '') return ['page' => 'launcher'];

    $segments = array_values(array_filter(explode('/', $routePath), static fn($segment) => $segment !== ''));
    if (isset($segments[0]) && in_array(strtolower($segments[0]), ['v-2', 'rbb', 'gorbb', 'kpi', 'simpeg'], true)) {
        array_shift($segments);
    }
    $route = strtolower((string)($segments[0] ?? 'launcher'));
    $argument = (string)($segments[1] ?? '');

    switch ($route) {
        case 'projection': return ['page' => 'rbb', 'tab' => 'projection'];
        case 'aba': return ['page' => 'rbb', 'tab' => 'aba'];
        case 'detail': return ['page' => 'rbb', 'tab' => 'detail', 'category' => $argument];
        case 'print': return ['page' => 'rbb_print'];
        case 'summary': return ['page' => 'kpi', 'tab' => 'summary'];
        case 'calculate': return ['page' => 'kpi', 'tab' => 'calculate'];
        case 'generate': return ['page' => 'kpi', 'tab' => 'generate'];
        case 'nilai': return ['page' => 'kpi', 'tab' => 'calculate'];
        case 'setting_kpi_jabatan': return ['page' => 'kpi', 'tab' => 'setting'];
        case 'hitung_kpi_ao': return ['page' => 'kpi', 'tab' => 'calculate'];
        case 'generate_kpi_ao': return ['page' => 'kpi', 'tab' => 'generate'];
        case 'rekap_kpi_ao': return ['page' => 'kpi', 'tab' => 'summary'];
        case 'setting': return ['page' => 'kpi', 'tab' => 'setting'];
        case 'report_npl': return ['page' => 'collection'];
        case 'components':
        case 'collection':
        case 'templates':
        case 'settings':
        case 'launcher':
        case 'rbb':
        case 'kpi': return ['page' => $route];
        default: return ['page' => 'launcher'];
    }
}

// Preview hanya boleh dipakai di localhost; produksi tetap wajib login.
$previewRequested = isset($_GET['preview']) && $v2Runtime['allow_preview'];
if ($v2Runtime['page_auth'] && empty($_COOKIE['monbis_session']) && empty($_COOKIE['sso_token']) && !$previewRequested) {
    $loginBase = $v2Runtime['auth_base_url'] !== '' ? $v2Runtime['auth_base_url'] : $legacyBase;
    $requestUri = (string)($_SERVER['REQUEST_URI'] ?? $baseUrl . '/');
    $requestPath = (string)(parse_url($requestUri, PHP_URL_PATH) ?: $baseUrl . '/');
    $requestQuery = (string)(parse_url($requestUri, PHP_URL_QUERY) ?: '');
    $nextPath = $requestPath . ($requestQuery !== '' ? '?' . $requestQuery : '');
    $loginUrl = rtrim($loginBase, '/') . '/login?next=' . rawurlencode($nextPath);
    header('Location: ' . $loginUrl, true, 302);
    exit;
}

$requestRoute = v2_route_from_request($baseUrl);
$page = strtolower(trim((string)($_GET['page'] ?? $requestRoute['page'] ?? 'launcher')));
if (!isset($_GET['page']) || $page === 'launcher') {
    if (($requestRoute['page'] ?? '') !== '') $page = $requestRoute['page'];
    if (!isset($_GET['tab']) && isset($requestRoute['tab'])) $_GET['tab'] = $requestRoute['tab'];
    if (!isset($_GET['category']) && isset($requestRoute['category'])) $_GET['category'] = $requestRoute['category'];
}
$allowedPages = ['launcher', 'kpi', 'rbb', 'rbb_print', 'components', 'collection', 'templates', 'settings'];
if (!in_array($page, $allowedPages, true)) {
    $page = 'launcher';
}
if ($page === 'launcher' && in_array($v2Runtime['module'], ['rbb', 'kpi'], true)) {
    $page = $v2Runtime['module'];
}

$pageTitles = ['launcher' => 'MONBIS Workspace', 'kpi' => 'KPI Bisnis', 'rbb' => 'Input RBB', 'rbb_print' => 'Cetak RBB', 'components' => 'FE Component Library', 'collection' => 'Report NPL', 'templates' => 'Page Templates', 'settings' => 'Workspace Settings'];
v2_render_start('MONBIS · ' . $pageTitles[$page], $page);
$sidebarPage = $page === 'rbb_print' ? 'rbb' : $page;
v2_render_sidebar($sidebarPage, $baseUrl, $legacyBase, $v2Runtime['module']);
?>
<div class="v2-main" id="v2Main">
  <header class="v2-topbar">
    <div class="v2-topbar-left"><button type="button" class="v2-icon-button v2-mobile-menu" data-v2-sidebar-toggle aria-label="Buka menu" title="Buka menu"><span class="v2-mobile-menu-icon"><?= v2_icon('menu', 20) ?></span><span class="v2-mobile-close-icon"><?= v2_icon('close', 20) ?></span></button><button type="button" class="v2-icon-button v2-desktop-menu" data-v2-sidebar-setting aria-label="Ringkas sidebar" title="Ringkas sidebar"><?= v2_icon('menu', 18) ?></button><button type="button" class="v2-icon-button v2-back-button" onclick="history.back()" aria-label="Kembali"><?= v2_icon('arrow-left', 18) ?></button></div>
    <div class="v2-topbar-actions"><?= in_array($page, ['collection', 'kpi', 'rbb'], true) ? '<button type="button" class="v2-icon-button v2-filter-toggle" data-v2-filter-toggle title="Buka filter" aria-label="Buka filter">' . v2_icon('filter', 18) . '<span data-v2-filter-count hidden>0</span></button>' : '' ?><button type="button" class="v2-icon-button v2-theme-toggle" data-v2-theme-toggle title="Mode gelap" aria-label="Mode tampilan"><span class="v2-theme-light-icon"><?= v2_icon('sun', 18) ?></span><span class="v2-theme-dark-icon"><?= v2_icon('moon', 18) ?></span></button><button type="button" class="v2-icon-button v2-notification" aria-label="Notifikasi"><?= v2_icon('bell', 18) ?><i></i></button><div class="v2-user-chip"><span class="v2-avatar" data-v2-user-initials>MB</span><span class="v2-user-copy"><strong data-v2-user-name>Workspace User</strong><small>MONBIS</small></span><?= v2_icon('chevron', 14) ?></div></div>
  </header>
  <main class="v2-content">
    <?php include __DIR__ . '/pages/' . $page . '.php'; ?>
  </main>
</div>
<div class="v2-sidebar-overlay" data-v2-sidebar-close></div>
<?php v2_render_end(); ?>
