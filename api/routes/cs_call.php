<?php
if (!defined('API_ROUTER_ENTRY')) { http_response_code(404); exit; }

require_once __DIR__ . '/../controllers/config/database.php';
require_once __DIR__ . '/../helpers/rbac.php';
require_once __DIR__ . '/../controllers/CsCallController.php';

$employeeId = trim((string)($user['employee_id'] ?? ''));
try {
    $rbacUser = rbacFindUserByEmployeeId($pdo, $employeeId);
    $access = $rbacUser ? rbacEffectivePermissions($pdo, $rbacUser) : null;
} catch (Throwable $error) {
    error_log('CS Call access check failed: ' . $error->getMessage());
    sendResponse(503, 'Izin CS Call belum dapat diverifikasi. Silakan coba lagi.');
}

$permission = $access['permissions']['page:cs_call'] ?? [];
if (empty($permission['can_view'])) sendResponse(403, 'Anda tidak memiliki akses ke CS Call.');
$canViewSavings = !empty($permission['can_view_savings']);

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) $input = [];
$type = trim((string)($input['type'] ?? 'list'));

if ($type === 'save_phone' && empty($permission['can_update'])) {
    sendResponse(403, 'Anda tidak memiliki izin memperbarui nomor telepon.');
}
if ($type === 'save_outcome' && empty($permission['can_create'])) {
    sendResponse(403, 'Anda tidak memiliki izin mencatat hasil call.');
}

$controller = new CsCallController($pdo, $canViewSavings);
$actor = [
    'employee_id' => $employeeId,
    'name' => (string)($rbacUser['full_name'] ?? $user['full_name'] ?? $user['name'] ?? ''),
];

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
    case 'POST':
        $controller->handle($type, $input, $actor);
        break;
    default:
        header('Allow: GET, POST');
        sendResponse(405, 'Metode request tidak diizinkan.');
}
