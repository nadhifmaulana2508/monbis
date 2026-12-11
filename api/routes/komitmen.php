<?php
if (!defined('API_ROUTER_ENTRY')) { http_response_code(404); exit; }

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/rbac.php';
require_once __DIR__ . '/../controllers/KomitmenController.php';

try {
    $actor = rbacRequireUser($pdo);
    $access = rbacEffectivePermissions($pdo, $actor);
    $permissions = $access['permissions'] ?? [];
} catch (Throwable $error) {
    error_log('[Komitmen] permission lookup failed: ' . $error->getMessage());
    sendResponse(503, 'Hak akses komitmen tidak dapat diverifikasi. Coba lagi.');
}

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$action = (string)($segments[1] ?? 'metadata');
$input = null;
if ($method === 'POST') {
    $decoded = json_decode((string)file_get_contents('php://input'), true);
    $input = is_array($decoded) ? $decoded : [];
}
$requestContext = $method === 'POST' ? ($input ?? []) : $_GET;
$canViewCalculator = !empty($permissions['page:komitmen_kalkulator']['can_view']);
$canCreateCalculator = !empty($permissions['page:komitmen_kalkulator']['can_create']);
$canCreateSimulation = !empty($permissions['page:simulasi_proyeksi']['can_create']);
$canUpdateSimulation = !empty($permissions['page:simulasi_proyeksi']['can_update']);
$canViewRecap = !empty($permissions['page:komitmen_rekap']['can_view']);
$canViewSimulation = !empty($permissions['page:simulasi_proyeksi']['can_view']);
$canViewSimulationForm = !empty($permissions['page:form_komitmen_proyeksi']['can_view']);
$canViewProjectionRecap = !empty($permissions['page:rekap_proyeksi']['can_view']);
$canViewTargetMenu = !empty($permissions['page:komitmen_target']['can_view']);
$canCreateTargetMenu = !empty($permissions['page:komitmen_target']['can_create']);
$canUpdateTargetMenu = !empty($permissions['page:komitmen_target']['can_update']);
$canDeleteTargetMenu = !empty($permissions['page:komitmen_target']['can_delete']);

$simulationRole = strtolower(trim((string)($requestContext['acting_as'] ?? '')));
$simulationKorwil = strtolower(trim((string)($requestContext['acting_korwil'] ?? '')));
$simulationContext = null;
$simulationContextAllowed = in_array($action, ['simulation-list', 'simulation-detail', 'simulation-save', 'simulation-workflow'], true)
    || (in_array($action, ['metadata', 'position'], true) && $simulationRole !== '');
if ($simulationContextAllowed && $simulationRole !== '') {
    $canUseRequestedMenu = $action === 'simulation-list' ? $canViewSimulation : $canViewSimulationForm;
    if (!$canUseRequestedMenu) sendResponse(403, $action === 'simulation-list'
        ? 'Mode uji daftar hanya tersedia untuk pengguna yang memiliki menu Simulasi Proyeksi.'
        : 'Mode uji form hanya tersedia untuk pengguna yang memiliki menu Form Komitmen Proyeksi.');
    if (!in_array($simulationRole, ['cabang', 'korwil', 'pusat'], true)) sendResponse(422, 'Mode uji harus Cabang, Korwil, atau Pusat.');
    if ($simulationRole === 'korwil' && !in_array($simulationKorwil, ['semarang', 'solo', 'banyumas', 'pekalongan'], true)) {
        sendResponse(422, 'Pilih cakupan Korwil yang valid.');
    }
    $simulationContext = ['role' => $simulationRole, 'korwil' => $simulationKorwil];
}

$authUser = is_array($user ?? null) ? $user : [];
$divisionCycleManager = KomitmenController::isCycleManagementDivision($actor);
$korwilScope = KomitmenController::korwilScopeForActor($actor);
$office = trim((string)($authUser['kode'] ?? ''));
if ($simulationContext !== null) {
    $office = '000';
} else {
    if ($office === '' || $office === '*') $office = trim((string)($authUser['kode_kantor'] ?? ''));
    if ($office === '' || $office === '*') $office = rbacUserOffice($actor);
    if ($office === '' || $office === '*') {
        if ($divisionCycleManager || $korwilScope !== null) $office = '000';
        else sendResponse(403, 'Unit kerja akun tidak dapat ditentukan.');
    }
}
$office = str_pad(strtoupper(trim($office)), 3, '0', STR_PAD_LEFT);
$canManageCycles = $canViewTargetMenu && $canUpdateTargetMenu;
$isHeadOfficeReviewer = ($office === '000' || $divisionCycleManager) && $korwilScope === null;
if ($simulationContext === null && $office !== '000' && !preg_match('/^0(?:0[1-9]|1[0-9]|2[0-8])$/', $office)) {
    sendResponse(403, 'Akses kantor akun tidak dapat ditentukan.');
}

if (in_array($method, ['GET', 'POST'], true) && in_array($action, ['metadata', 'position'], true) && !$canViewCalculator && !$canViewSimulationForm) {
    sendResponse(403, 'Anda tidak memiliki akses ke Komitmen Kredit atau Simulasi Proyeksi.');
}
if ($method === 'POST' && $action === 'save' && (!$canViewCalculator || !$canCreateCalculator)) {
    sendResponse(403, 'Anda tidak memiliki hak untuk menyimpan komitmen.');
}
if ($method === 'POST' && $action === 'simulation-save'
    && (!$canViewSimulationForm || ($simulationContext !== null ? $simulationRole !== 'cabang' : !$canCreateSimulation))) {
    sendResponse(403, 'Anda tidak memiliki hak untuk menyimpan simulasi proyeksi.');
}
if ($method === 'POST' && $action === 'simulation-workflow'
    && (!$canViewSimulationForm || ($simulationContext !== null
        ? !in_array($simulationRole, ['korwil', 'pusat'], true)
        : !$canUpdateSimulation))) {
    sendResponse(403, 'Tahap reviu hanya tersedia untuk Korwil atau Kantor Pusat yang memiliki hak ubah di RBAC.');
}
if ($method === 'POST' && in_array($action, ['cycle-open', 'cycle-close', 'cycle-branch-open', 'cycle-branch-open-all', 'cycle-branch-close'], true) && (!$canViewTargetMenu || !$canUpdateTargetMenu)) {
    sendResponse(403, 'Aksi siklus hanya tersedia untuk pengelola Target RR & NPL di RBAC.');
}
if ($method === 'POST' && $action === 'cycle-delete' && (!$canViewTargetMenu || !$canUpdateTargetMenu || !$canDeleteTargetMenu)) {
    sendResponse(403, 'Anda tidak memiliki hak untuk menghapus siklus komitmen.');
}
if (in_array($method, ['GET', 'POST'], true) && $action === 'list' && !$canViewRecap) {
    sendResponse(403, 'Anda tidak memiliki akses ke Rekap Komitmen.');
}
if ($method === 'GET' && $action === 'projection-recap' && !$canViewProjectionRecap) {
    sendResponse(403, 'Anda tidak memiliki akses ke Rekap Proyeksi.');
}
if ($method === 'GET' && $action === 'simulation-list' && !$canViewSimulation) {
    sendResponse(403, 'Anda tidak memiliki akses ke Simulasi Proyeksi.');
}
if ($method === 'GET' && $action === 'target-list' && !$canViewTargetMenu) {
    sendResponse(403, 'Anda tidak memiliki akses ke Target RR & NPL.');
}
if ($method === 'POST' && $action === 'target-save' && (!$canViewTargetMenu || (!$canCreateTargetMenu && !$canUpdateTargetMenu))) {
    sendResponse(403, 'Anda tidak memiliki hak untuk menyimpan target periode.');
}
if ($method === 'POST' && $action === 'target-delete' && (!$canViewTargetMenu || !$canDeleteTargetMenu)) {
    sendResponse(403, 'Anda tidak memiliki hak untuk menghapus target periode.');
}
if ($method === 'POST' && $action === 'target-history-delete' && (!$canViewTargetMenu || !$canDeleteTargetMenu)) {
    sendResponse(403, 'Anda tidak memiliki hak untuk menghapus riwayat target periode.');
}
if (in_array($method, ['GET', 'POST'], true) && $action === 'detail' && !$canViewRecap && !$canViewCalculator && !$canViewSimulation) {
    sendResponse(403, 'Anda tidak memiliki akses untuk melihat detail komitmen atau simulasi.');
}
if (in_array($method, ['GET', 'POST'], true) && $action === 'simulation-detail' && !$canViewSimulationForm) {
    sendResponse(403, 'Anda tidak memiliki akses ke detail Simulasi Proyeksi.');
}

$controller = new KomitmenController($pdo, $office, $actor, $canManageCycles);
$simulationController = $simulationContext !== null
    ? new KomitmenController($pdo, '000', $actor, $canManageCycles, $simulationContext)
    : $controller;
$requestController = $simulationContext !== null ? $simulationController : $controller;
if (in_array($method, ['GET', 'POST'], true) && $action === 'metadata') {
    $requestController->getMetadata($method === 'POST' ? ($input ?? []) : $_GET);
}
if (in_array($method, ['GET', 'POST'], true) && $action === 'position') {
    $requestController->getCyclePosition($method === 'POST' ? ($input ?? []) : $_GET);
}
if (in_array($method, ['GET', 'POST'], true) && $action === 'list') {
    $controller->getCycleList($method === 'POST' ? ($input ?? []) : $_GET);
}
if ($method === 'GET' && $action === 'projection-recap') {
    $controller->getCycleList($_GET);
}
if ($method === 'GET' && $action === 'simulation-list') {
    $canTestWorkflow = $simulationContext !== null && in_array($simulationRole, ['korwil', 'pusat'], true);
    $listIsHeadOfficeReviewer = $simulationContext !== null ? $simulationRole === 'pusat' : $isHeadOfficeReviewer;
    $simulationController->getSimulationList($_GET, $canUpdateSimulation || $canTestWorkflow, $listIsHeadOfficeReviewer);
}
if (in_array($method, ['GET', 'POST'], true) && in_array($action, ['detail', 'simulation-detail'], true)) {
    ($action === 'simulation-detail' ? $simulationController : $controller)->getDetail(
        (int)($method === 'POST' ? (($input ?? [])['id'] ?? 0) : ($_GET['id'] ?? 0)),
        $action === 'simulation-detail'
    );
}
if ($method === 'POST' && $action === 'save') {
    $controller->saveCycle($input ?? [], $actor);
}
if ($method === 'POST' && $action === 'simulation-save') {
    $simulationController->saveCycle($input ?? [], $actor);
}
if ($method === 'POST' && $action === 'simulation-workflow') {
    $workflowIsHeadOffice = $simulationContext !== null ? $simulationRole === 'pusat' : $isHeadOfficeReviewer;
    $workflowIsKorwil = $simulationContext !== null
        ? $simulationRole === 'korwil'
        : ($canUpdateSimulation && $korwilScope !== null);
    $simulationController->transitionSimulation($input ?? [], $actor, $workflowIsHeadOffice, $workflowIsKorwil);
}
if ($method === 'POST' && $action === 'cycle-open') {
    $controller->openCycle($input ?? [], $actor);
}
if ($method === 'POST' && $action === 'cycle-close') {
    $controller->closeCycle($input ?? [], $actor);
}
if ($method === 'POST' && $action === 'cycle-delete') {
    $controller->deleteCycle($input ?? []);
}
if ($method === 'POST' && $action === 'cycle-branch-open') {
    $controller->openCycleBranch($input ?? [], $actor);
}
if ($method === 'POST' && $action === 'cycle-branch-open-all') {
    $controller->openCycleBranchesWithoutInput($input ?? [], $actor);
}
if ($method === 'POST' && $action === 'cycle-branch-close') {
    $controller->closeCycleBranch($input ?? [], $actor);
}
if ($method === 'GET' && $action === 'target-list') {
    $controller->getPeriodTargets($_GET);
}
if ($method === 'POST' && $action === 'target-save') {
    $controller->savePeriodTarget($input ?? [], $actor, $canCreateTargetMenu, $canUpdateTargetMenu);
}
if ($method === 'POST' && $action === 'target-delete') {
    $controller->deletePeriodTarget($input ?? [], $actor);
}
if ($method === 'POST' && $action === 'target-history-delete') {
    $controller->deletePeriodTargetHistory($input ?? []);
}

if (!in_array($action, ['metadata', 'position', 'list', 'projection-recap', 'simulation-list', 'detail', 'simulation-detail', 'save', 'simulation-save', 'simulation-workflow', 'cycle-open', 'cycle-close', 'cycle-delete', 'cycle-branch-open', 'cycle-branch-open-all', 'cycle-branch-close', 'target-list', 'target-save', 'target-delete', 'target-history-delete'], true)) {
    sendResponse(404, 'Route komitmen tidak ditemukan.');
}
sendResponse(405, 'Metode request tidak diizinkan.');
