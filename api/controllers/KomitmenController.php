<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/ProyeksiRrController.php';

final class KomitmenController
{
    private PDO $pdo;
    private string $office;
    private ?string $branchScope;
    private bool $canManageCycles;
    private ?array $korwilScope;
    private ?string $simulationTestRole = null;
    private ProyeksiRrController $positions;

    public function __construct(PDO $pdo, string $office, array $actor = [], ?bool $canManageCycles = null, ?array $simulationContext = null)
    {
        $this->pdo = $pdo;
        $this->pdo->exec("SET time_zone = '+07:00'");
        $this->office = str_pad(strtoupper(trim($office)), 3, '0', STR_PAD_LEFT);
        $this->canManageCycles = $canManageCycles ?? self::canManageCyclesFor($actor, $this->office);
        $this->branchScope = $this->office === '000' ? null : $this->normalizeBranch($this->office);
        $this->korwilScope = self::korwilScopeForActor($actor);
        if ($simulationContext !== null) {
            $role = strtolower(trim((string)($simulationContext['role'] ?? '')));
            if (!in_array($role, ['cabang', 'korwil', 'pusat'], true)) {
                throw new InvalidArgumentException('Mode simulasi tidak valid.');
            }
            $this->simulationTestRole = $role;
            $this->office = '000';
            $this->branchScope = null;
            $this->korwilScope = $role === 'korwil'
                ? self::simulationKorwilScope((string)($simulationContext['korwil'] ?? ''))
                : null;
            if ($role === 'korwil' && $this->korwilScope === null) {
                throw new InvalidArgumentException('Cakupan Korwil tidak valid.');
            }
        }
        $this->positions = new ProyeksiRrController($pdo, $this->office);
        $this->ensureStorage();
    }

    private static function simulationKorwilScope(string $name): ?array
    {
        foreach ([
            'semarang' => ['001', '007'], 'solo' => ['008', '014'],
            'banyumas' => ['015', '021'], 'pekalongan' => ['022', '028'],
        ] as $key => [$first, $last]) {
            if ($key === strtolower(trim($name))) return ['name' => strtoupper($key), 'first' => $first, 'last' => $last];
        }
        return null;
    }

    public static function korwilScopeForActor(array $actor): ?array
    {
        $identity = mb_strtolower(implode(' ', array_map(
            static fn(string $field): string => trim((string)($actor[$field] ?? '')),
            ['unit_kerja', 'job_position', 'group_jabatan']
        )));
        if (!preg_match('/korwil|koordinator wilayah|koordinator regional/', $identity)) return null;
        foreach ([
            'semarang' => ['001', '007'], 'solo' => ['008', '014'],
            'banyumas' => ['015', '021'], 'pekalongan' => ['022', '028'],
        ] as $name => [$first, $last]) {
            if (str_contains($identity, $name)) return ['name' => strtoupper($name), 'first' => $first, 'last' => $last];
        }
        return null;
    }

    public static function isCycleManagementDivision(array $actor): bool
    {
        $allowed = ['divisi pemasaran', 'divisi penyelesaian kredit', 'divisi operasional'];
        foreach (['unit_kerja', 'job_position'] as $field) {
            $value = mb_strtolower(trim((string)($actor[$field] ?? '')));
            if (in_array($value, $allowed, true)) return true;
        }
        return false;
    }

    public static function canManageCyclesFor(array $actor, string $office): bool
    {
        return str_pad(strtoupper(trim($office)), 3, '0', STR_PAD_LEFT) === '000'
            || self::isCycleManagementDivision($actor);
    }

    private function ensureStorage(): void
    {
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS rr_npl_commitment_cycles (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            period_month DATE NOT NULL,
            cycle_no SMALLINT UNSIGNED NOT NULL,
            cycle_name VARCHAR(100) NOT NULL,
            target_rr DECIMAL(5,2) NULL DEFAULT NULL,
            target_npl DECIMAL(5,2) NULL DEFAULT NULL,
            status ENUM('open','closed') NOT NULL DEFAULT 'open',
            active_month DATE NULL,
            opened_by VARCHAR(50) NOT NULL,
            opened_name VARCHAR(180) NOT NULL DEFAULT '',
            opened_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            closed_by VARCHAR(50) NULL,
            closed_name VARCHAR(180) NULL,
            closed_at DATETIME NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_rr_commitment_cycle_no (period_month, cycle_no),
            UNIQUE KEY uq_rr_commitment_cycle_active_month (active_month),
            KEY idx_rr_commitment_cycle_period (period_month, status, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $cycleColumns = $this->pdo->query('SHOW COLUMNS FROM rr_npl_commitment_cycles')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cycleColumns as $column) {
            if (in_array(($column['Field'] ?? ''), ['target_rr', 'target_npl'], true) && ($column['Null'] ?? '') !== 'YES') {
                $field = $column['Field'];
                $this->pdo->exec("ALTER TABLE rr_npl_commitment_cycles MODIFY {$field} DECIMAL(5,2) NULL DEFAULT NULL");
            }
        }
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS rr_npl_commitments (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            period_month DATE NOT NULL,
            cycle_id BIGINT UNSIGNED NULL,
            branch_code CHAR(3) NOT NULL,
            stage ENUM('awal','h3','siklus') NOT NULL DEFAULT 'siklus',
            scenario_name VARCHAR(120) NOT NULL DEFAULT '',
            nominal_field ENUM('saldo_bank','baki_debet') NOT NULL DEFAULT 'saldo_bank',
            closing_date DATE NOT NULL,
            position_date DATE NOT NULL,
            projection_date DATE NOT NULL,
            inputs_json LONGTEXT NOT NULL,
            closing_json LONGTEXT NOT NULL,
            position_json LONGTEXT NOT NULL,
            projection_json LONGTEXT NOT NULL,
            status ENUM('draft','diajukan','diajukan_pusat','direviu','disetujui','perlu_revisi') NOT NULL DEFAULT 'draft',
            created_by VARCHAR(50) NOT NULL,
            created_name VARCHAR(180) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            submitted_at DATETIME NULL,
            PRIMARY KEY (id),
            KEY idx_rr_commitment_period_branch (period_month, branch_code, id),
            KEY idx_rr_commitment_stage (period_month, stage, branch_code, id),
            KEY idx_rr_commitment_cycle_branch (cycle_id, branch_code, id),
            KEY idx_rr_commitment_actor (created_by, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS rr_npl_commitment_cycle_branch_access (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            cycle_id BIGINT UNSIGNED NOT NULL,
            branch_code CHAR(3) NOT NULL,
            status ENUM('open','closed') NOT NULL DEFAULT 'open',
            opened_by VARCHAR(50) NOT NULL,
            opened_name VARCHAR(180) NOT NULL DEFAULT '',
            opened_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            closed_by VARCHAR(50) NULL,
            closed_name VARCHAR(180) NULL,
            closed_at DATETIME NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_rr_cycle_branch_access (cycle_id, branch_code),
            KEY idx_rr_cycle_branch_access_status (cycle_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS rr_npl_period_targets (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            period_month DATE NOT NULL,
            scope_code CHAR(3) NOT NULL DEFAULT 'ALL',
            target_rr DECIMAL(5,2) NOT NULL,
            target_npl DECIMAL(5,2) NOT NULL,
            buffer_rr DECIMAL(5,2) NOT NULL DEFAULT 0,
            buffer_npl DECIMAL(5,2) NOT NULL DEFAULT 0,
            basis_note VARCHAR(255) NOT NULL DEFAULT '',
            created_by VARCHAR(50) NOT NULL,
            created_name VARCHAR(180) NOT NULL DEFAULT '',
            updated_by VARCHAR(50) NOT NULL,
            updated_name VARCHAR(180) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_rr_npl_period_target_scope (period_month, scope_code),
            KEY idx_rr_npl_period_target_period (period_month, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS rr_npl_period_target_history (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            period_month DATE NOT NULL,
            scope_code CHAR(3) NOT NULL,
            action_type ENUM('created','updated','deleted') NOT NULL,
            target_rr DECIMAL(5,2) NOT NULL,
            target_npl DECIMAL(5,2) NOT NULL,
            buffer_rr DECIMAL(5,2) NOT NULL,
            buffer_npl DECIMAL(5,2) NOT NULL,
            basis_note VARCHAR(255) NOT NULL DEFAULT '',
            changed_by VARCHAR(50) NOT NULL,
            changed_name VARCHAR(180) NOT NULL DEFAULT '',
            changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_rr_npl_target_history_period (period_month, changed_at, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $columns = $this->pdo->query('SHOW COLUMNS FROM rr_npl_commitments')->fetchAll(PDO::FETCH_ASSOC);
        $columnNames = array_column($columns, 'Field');
        if (!in_array('cycle_id', $columnNames, true)) {
            $this->pdo->exec('ALTER TABLE rr_npl_commitments ADD cycle_id BIGINT UNSIGNED NULL AFTER period_month, ADD KEY idx_rr_commitment_cycle_branch (cycle_id, branch_code, id)');
        }
        foreach ($columns as $column) {
            if (($column['Field'] ?? '') === 'stage' && !str_contains(strtolower((string)$column['Type']), 'siklus')) {
                $this->pdo->exec("ALTER TABLE rr_npl_commitments MODIFY stage ENUM('awal','h3','siklus') NOT NULL DEFAULT 'siklus'");
                break;
            }
        }
        foreach ($columns as $column) {
            if (($column['Field'] ?? '') === 'status' && !str_contains(strtolower((string)$column['Type']), 'diajukan_pusat')) {
                $this->pdo->exec("ALTER TABLE rr_npl_commitments MODIFY status ENUM('draft','diajukan','diajukan_pusat','direviu','disetujui','perlu_revisi') NOT NULL DEFAULT 'draft'");
                break;
            }
        }
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS rr_npl_commitment_workflow_history (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            commitment_id BIGINT UNSIGNED NOT NULL,
            from_status VARCHAR(24) NOT NULL DEFAULT '',
            to_status VARCHAR(24) NOT NULL,
            action_note VARCHAR(500) NOT NULL DEFAULT '',
            actor_id VARCHAR(50) NOT NULL,
            actor_name VARCHAR(180) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_rr_commitment_workflow_record (commitment_id, id),
            KEY idx_rr_commitment_workflow_actor (actor_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function getMetadata(array $query): void
    {
        $period = $this->validPeriod((string)($query['period'] ?? date('Y-m')));
        $branch = $this->resolveBranch((string)($query['kode_cabang'] ?? ($this->branchScope ?? '')));
        $nominalField = $this->validNominal((string)($query['nominal_field'] ?? 'saldo_bank'));
        $branchFilter = $this->korwilScope !== null
            ? ' AND kode_kantor BETWEEN :scope_first AND :scope_last'
            : ($this->branchScope !== null ? ' AND kode_kantor = :branch' : '');
        $branchStmt = $this->pdo->prepare("SELECT kode_kantor AS code,
                COALESCE(nama_kantor, CONCAT('CABANG ', kode_kantor)) AS name
            FROM kode_kantor WHERE kode_kantor BETWEEN '001' AND '028'" . $branchFilter .
            " ORDER BY CAST(kode_kantor AS UNSIGNED)");
        $branchParams = $this->korwilScope !== null
            ? [':scope_first' => $this->korwilScope['first'], ':scope_last' => $this->korwilScope['last']]
            : ($this->branchScope !== null ? [':branch' => $this->branchScope] : []);
        $branchStmt->execute($branchParams);
        $branches = $branchStmt->fetchAll(PDO::FETCH_ASSOC);
        if ($this->korwilScope !== null && $branch !== 'ALL'
            && ($branch < $this->korwilScope['first'] || $branch > $this->korwilScope['last'])) {
            $branch = 'ALL';
        }
        if ($branch === 'ALL' && $branches) $branch = str_pad((string)$branches[0]['code'], 3, '0', STR_PAD_LEFT);

        $projectionDate = $period->modify('last day of this month');
        $closingDate = $period->modify('first day of this month')->modify('-1 day');
        $monthStart = $period->format('Y-m-01');
        $latestActual = $this->latestSnapshotDate($monthStart, $projectionDate->format('Y-m-d'), $branch);
        $cyclesStmt = $this->pdo->prepare('SELECT * FROM rr_npl_commitment_cycles WHERE period_month = :period ORDER BY cycle_no DESC LIMIT 1');
        $cyclesStmt->execute([':period' => $period->format('Y-m-d')]);
        $cycles = array_map(fn(array $row): array => $this->resolveCycleTargets(
            $this->formatCycle($row), $period->format('Y-m-d'), 'ALL'
        ), $cyclesStmt->fetchAll(PDO::FETCH_ASSOC));
        $cycle = $cycles[0] ?? null;
        $periodTarget = $this->periodTargetForScope($period->format('Y-m-d'), 'ALL');

        sendResponse(200, 'Filter komitmen berhasil dimuat.', [
            'period' => $period->format('Y-m'),
            'projection_date' => $projectionDate->format('Y-m-d'),
            'closing_date' => $closingDate->format('Y-m-d'),
            'latest_actual_date' => $latestActual,
            'branches' => $branches,
            'cycles' => $cycles,
            'selected_branch' => $branch,
            'nominal_field' => $nominalField,
            'allow_branch_selection' => $this->simulationTestRole !== null || $this->branchScope === null || $this->korwilScope !== null,
            'can_manage_cycles' => $this->canManageCycles,
            'cycle' => $cycle,
            'period_target' => $periodTarget,
        ]);
    }

    public function getPeriodTargets(array $query): void
    {
        $period = $this->validPeriod((string)($query['period'] ?? date('Y-m')));
        $month = $period->format('Y-m-d');
        $targets = $this->pdo->prepare("SELECT t.*, CASE WHEN BINARY t.scope_code = BINARY 'ALL' THEN 'Umum'
                ELSE COALESCE(k.nama_kantor, CONCAT('Kantor ', t.scope_code)) END AS scope_name
            FROM rr_npl_period_targets t LEFT JOIN kode_kantor k ON BINARY k.kode_kantor = BINARY t.scope_code
            WHERE t.period_month = :period ORDER BY CASE WHEN BINARY t.scope_code = BINARY 'ALL' THEN 0 ELSE 1 END, CAST(t.scope_code AS UNSIGNED)");
        $targets->execute([':period' => $month]);
        $rows = array_map([$this, 'formatPeriodTarget'], $targets->fetchAll(PDO::FETCH_ASSOC));
        $history = $this->pdo->prepare("SELECT h.*, CASE WHEN BINARY h.scope_code = BINARY 'ALL' THEN 'Umum'
                ELSE COALESCE(k.nama_kantor, CONCAT('Kantor ', h.scope_code)) END AS scope_name
            FROM rr_npl_period_target_history h LEFT JOIN kode_kantor k ON BINARY k.kode_kantor = BINARY h.scope_code
            WHERE h.period_month = :period
              AND NOT EXISTS (
                  SELECT 1 FROM rr_npl_period_target_history newer
                  WHERE newer.period_month = h.period_month
                    AND BINARY newer.scope_code = BINARY h.scope_code
                    AND (newer.changed_at > h.changed_at OR (newer.changed_at = h.changed_at AND newer.id > h.id))
              )
            ORDER BY h.changed_at DESC, h.id DESC LIMIT 100");
        $history->execute([':period' => $month]);
        $historyRows = array_map([$this, 'formatPeriodTargetHistory'], $history->fetchAll(PDO::FETCH_ASSOC));
        $branches = $this->pdo->query("SELECT kode_kantor AS code,
                COALESCE(nama_kantor, CONCAT('CABANG ', kode_kantor)) AS name
            FROM kode_kantor WHERE kode_kantor BETWEEN '001' AND '028' ORDER BY CAST(kode_kantor AS UNSIGNED)")->fetchAll(PDO::FETCH_ASSOC);
        $cyclesStmt = $this->pdo->prepare('SELECT * FROM rr_npl_commitment_cycles WHERE period_month = :period ORDER BY cycle_no DESC LIMIT 1');
        $cyclesStmt->execute([':period' => $month]);
        $cycles = array_map(fn(array $cycle): array => $this->resolveCycleTargets(
            $this->formatCycle($cycle), $month, 'ALL'
        ), $cyclesStmt->fetchAll(PDO::FETCH_ASSOC));
        foreach ($cycles as &$cycle) {
            if ($cycle['status'] === 'closed') $cycle['branch_access'] = $this->cycleBranchStates((int)$cycle['id']);
        }
        unset($cycle);
        sendResponse(200, 'Target periode berhasil dimuat.', [
            'period' => $period->format('Y-m'), 'targets' => $rows, 'history' => $historyRows,
            'default_target' => $this->periodTargetForScope($month, 'ALL'), 'branches' => $branches,
            'cycles' => $cycles,
        ]);
    }

    public function savePeriodTarget(array $input, array $actor, bool $canCreate, bool $canUpdate): void
    {
        $period = $this->validPeriod((string)($input['period'] ?? ''));
        $month = $period->format('Y-m-d');
        $scope = strtoupper(trim((string)($input['scope_code'] ?? 'ALL')));
        if ($scope !== 'ALL') {
            $scope = $this->normalizeBranch($scope) ?? '';
            $validBranch = preg_match('/^0(?:0[1-9]|1[0-9]|2[0-8])$/', $scope) === 1;
            if (!$validBranch) sendResponse(422, 'Cakupan target harus Semua cabang atau cabang yang valid.');
            $exists = $this->pdo->prepare("SELECT 1 FROM kode_kantor WHERE kode_kantor = :branch AND kode_kantor BETWEEN '001' AND '028' LIMIT 1");
            $exists->execute([':branch' => $scope]);
            if (!$exists->fetchColumn()) sendResponse(422, 'Cabang target tidak ditemukan.');
        }
        $targetRr = $this->validTarget($input['target_rr'] ?? null, 'Target RR');
        $targetNpl = $this->validTarget($input['target_npl'] ?? null, 'Target NPL');
        $bufferRr = $this->validTarget($input['buffer_rr'] ?? 0, 'Buffer RR');
        $bufferNpl = $this->validTarget($input['buffer_npl'] ?? 0, 'Buffer NPL');
        $basisNote = trim((string)($input['basis_note'] ?? ''));
        if (mb_strlen($basisNote) > 255) sendResponse(422, 'Dasar penetapan maksimal 255 karakter.');
        $employeeId = trim((string)($actor['employee_id'] ?? ''));
        if ($employeeId === '') sendResponse(401, 'Identitas pengguna tidak ditemukan. Silakan login kembali.');
        $employeeName = trim((string)($actor['full_name'] ?? $actor['name'] ?? ''));

        $lookup = $this->pdo->prepare('SELECT * FROM rr_npl_period_targets WHERE period_month = :period AND BINARY scope_code = BINARY :scope LIMIT 1');
        $lookup->execute([':period' => $month, ':scope' => $scope]);
        $before = $lookup->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($before && !$canUpdate) sendResponse(403, 'Anda tidak memiliki hak untuk mengubah target periode.');
        if (!$before && !$canCreate) sendResponse(403, 'Anda tidak memiliki hak untuk membuat target periode.');
        $action = $before ? 'updated' : 'created';

        if ($before
            && number_format((float)$before['target_rr'], 2, '.', '') === number_format($targetRr, 2, '.', '')
            && number_format((float)$before['target_npl'], 2, '.', '') === number_format($targetNpl, 2, '.', '')
            && number_format((float)$before['buffer_rr'], 2, '.', '') === number_format($bufferRr, 2, '.', '')
            && number_format((float)$before['buffer_npl'], 2, '.', '') === number_format($bufferNpl, 2, '.', '')
            && (string)$before['basis_note'] === $basisNote) {
            sendResponse(200, 'Target tidak berubah. Riwayat tidak ditambahkan.', [
                'period' => $period->format('Y-m'), 'scope_code' => $scope, 'unchanged' => true,
            ]);
        }

        $save = $this->pdo->prepare("INSERT INTO rr_npl_period_targets
            (period_month, scope_code, target_rr, target_npl, buffer_rr, buffer_npl, basis_note, created_by, created_name, updated_by, updated_name)
            VALUES (:period, :scope, :target_rr, :target_npl, :buffer_rr, :buffer_npl, :basis_note, :created_by, :created_name, :updated_by, :updated_name)
            ON DUPLICATE KEY UPDATE target_rr = VALUES(target_rr), target_npl = VALUES(target_npl),
                buffer_rr = VALUES(buffer_rr), buffer_npl = VALUES(buffer_npl), basis_note = VALUES(basis_note),
                updated_by = VALUES(updated_by), updated_name = VALUES(updated_name), updated_at = CURRENT_TIMESTAMP");
        $this->pdo->beginTransaction();
        try {
            $save->execute([
                ':period' => $month, ':scope' => $scope, ':target_rr' => $targetRr, ':target_npl' => $targetNpl,
                ':buffer_rr' => $bufferRr, ':buffer_npl' => $bufferNpl, ':basis_note' => $basisNote,
                ':created_by' => $before['created_by'] ?? $employeeId, ':created_name' => $before['created_name'] ?? $employeeName,
                ':updated_by' => $employeeId, ':updated_name' => $employeeName,
            ]);
            $this->recordPeriodTargetHistory($month, $scope, $action, [
                'target_rr' => $targetRr, 'target_npl' => $targetNpl,
                'buffer_rr' => $bufferRr, 'buffer_npl' => $bufferNpl, 'basis_note' => $basisNote,
            ], $employeeId, $employeeName);
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $error;
        }
        sendResponse(200, 'Target periode berhasil disimpan.', ['period' => $period->format('Y-m'), 'scope_code' => $scope]);
    }

    public function deletePeriodTarget(array $input, array $actor): void
    {
        $period = $this->validPeriod((string)($input['period'] ?? ''));
        $id = max(0, (int)($input['id'] ?? 0));
        if ($id < 1) sendResponse(422, 'Target periode tidak valid.');
        $employeeId = trim((string)($actor['employee_id'] ?? ''));
        if ($employeeId === '') sendResponse(401, 'Identitas pengguna tidak ditemukan. Silakan login kembali.');
        $employeeName = trim((string)($actor['full_name'] ?? $actor['name'] ?? ''));
        $lookup = $this->pdo->prepare('SELECT * FROM rr_npl_period_targets WHERE id = :id AND period_month = :period LIMIT 1');
        $lookup->execute([':id' => $id, ':period' => $period->format('Y-m-d')]);
        $target = $lookup->fetch(PDO::FETCH_ASSOC);
        if (!$target) sendResponse(404, 'Target periode tidak ditemukan.');
        if ($target['scope_code'] === 'ALL') {
            $cycles = $this->pdo->prepare('SELECT 1 FROM rr_npl_commitment_cycles WHERE period_month = :period LIMIT 1');
            $cycles->execute([':period' => $period->format('Y-m-d')]);
            if ($cycles->fetchColumn()) sendResponse(409, 'Target umum tidak dapat dihapus karena sudah dipakai siklus periode ini. Ubah nilainya bila perlu.');
        }
        $this->pdo->beginTransaction();
        try {
            $this->recordPeriodTargetHistory($period->format('Y-m-d'), (string)$target['scope_code'], 'deleted', $target, $employeeId, $employeeName);
            $delete = $this->pdo->prepare('DELETE FROM rr_npl_period_targets WHERE id = :id AND period_month = :period');
            $delete->execute([':id' => $id, ':period' => $period->format('Y-m-d')]);
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $error;
        }
        sendResponse(200, 'Target periode berhasil dihapus.', ['period' => $period->format('Y-m')]);
    }

    public function deletePeriodTargetHistory(array $input): void
    {
        $period = $this->validPeriod((string)($input['period'] ?? ''));
        $id = max(0, (int)($input['id'] ?? 0));
        if ($id < 1) sendResponse(422, 'Catatan riwayat tidak valid.');

        $lookup = $this->pdo->prepare('SELECT scope_code FROM rr_npl_period_target_history WHERE id = :id AND period_month = :period LIMIT 1');
        $lookup->execute([':id' => $id, ':period' => $period->format('Y-m-d')]);
        $scope = $lookup->fetchColumn();
        if ($scope === false) sendResponse(404, 'Catatan riwayat tidak ditemukan.');

        $delete = $this->pdo->prepare('DELETE FROM rr_npl_period_target_history WHERE period_month = :period AND BINARY scope_code = BINARY :scope');
        $delete->execute([':period' => $period->format('Y-m-d'), ':scope' => (string)$scope]);
        if ($delete->rowCount() < 1) sendResponse(404, 'Catatan riwayat tidak ditemukan.');

        sendResponse(200, 'Riwayat target untuk cakupan berhasil dihapus.', ['period' => $period->format('Y-m')]);
    }

    public function openCycle(array $input, array $actor): void
    {
        $this->requireCycleManager();
        $period = $this->validPeriod((string)($input['period'] ?? ''));
        if (!$this->periodTargetForScope($period->format('Y-m-d'), 'ALL')) {
            sendResponse(422, 'Tetapkan target RR dan NPL periode ini sebelum membuka input komitmen.');
        }
        $employeeId = trim((string)($actor['employee_id'] ?? ''));
        if ($employeeId === '') sendResponse(401, 'Identitas pengguna tidak ditemukan. Silakan login kembali.');
        $employeeName = trim((string)($actor['full_name'] ?? $actor['name'] ?? ''));

        try {
            $active = $this->pdo->prepare('SELECT id FROM rr_npl_commitment_cycles WHERE active_month = :period LIMIT 1');
            $active->execute([':period' => $period->format('Y-m-d')]);
            if ($active->fetchColumn() !== false) sendResponse(409, 'Input komitmen bulan ini sudah terbuka.');
            $reopened = $this->pdo->prepare("SELECT 1 FROM rr_npl_commitment_cycle_branch_access a
                INNER JOIN rr_npl_commitment_cycles c ON c.id = a.cycle_id
                WHERE c.period_month = :period AND a.status = 'open' LIMIT 1");
            $reopened->execute([':period' => $period->format('Y-m-d')]);
            if ($reopened->fetchColumn() !== false) sendResponse(409, 'Tutup akses cabang yang dibuka kembali sebelum membuka input untuk semua cabang.');
            $latest = $this->cycleForPeriod($period->format('Y-m-d'), false);
            if ($latest) {
                $save = $this->pdo->prepare("UPDATE rr_npl_commitment_cycles
                    SET cycle_name = 'Input Komitmen Bulanan', status = 'open', active_month = :active_month,
                        opened_by = :opened_by, opened_name = :opened_name, opened_at = NOW(),
                        closed_by = NULL, closed_name = NULL, closed_at = NULL
                    WHERE id = :id AND status = 'closed'");
                $save->execute([
                    ':active_month' => $period->format('Y-m-d'), ':opened_by' => $employeeId,
                    ':opened_name' => $employeeName, ':id' => $latest['id'],
                ]);
                if ($save->rowCount() < 1) sendResponse(409, 'Input komitmen bulan ini sudah terbuka.');
                $id = (int)$latest['id'];
            } else {
                $insert = $this->pdo->prepare("INSERT INTO rr_npl_commitment_cycles
                    (period_month, cycle_no, cycle_name, target_rr, target_npl, status, active_month, opened_by, opened_name)
                    VALUES (:period, 1, 'Input Komitmen Bulanan', NULL, NULL, 'open', :active_month, :opened_by, :opened_name)");
                $insert->execute([
                    ':period' => $period->format('Y-m-d'), ':active_month' => $period->format('Y-m-d'),
                    ':opened_by' => $employeeId, ':opened_name' => $employeeName,
                ]);
                $id = (int)$this->pdo->lastInsertId();
            }
            $cycle = $this->cycleById($id, $period->format('Y-m-d'));
            sendResponse(200, 'Input komitmen bulanan berhasil dibuka.', ['cycle' => $cycle ? $this->resolveCycleTargets($cycle, $period->format('Y-m-d'), 'ALL') : null]);
        } catch (PDOException $error) {
            error_log('[Komitmen] open cycle failed: ' . $error->getMessage());
            sendResponse(409, 'Input komitmen berubah saat diproses. Muat ulang lalu coba lagi.');
        }
    }

    public function closeCycle(array $input, array $actor): void
    {
        $this->requireCycleManager();
        $id = max(0, (int)($input['cycle_id'] ?? 0));
        if ($id < 1) sendResponse(422, 'Periode input tidak valid.');
        $employeeId = trim((string)($actor['employee_id'] ?? ''));
        if ($employeeId === '') sendResponse(401, 'Identitas pengguna tidak ditemukan. Silakan login kembali.');
        $employeeName = trim((string)($actor['full_name'] ?? $actor['name'] ?? ''));
        $this->pdo->beginTransaction();
        try {
            $lock = $this->pdo->prepare("SELECT period_month FROM rr_npl_commitment_cycles WHERE id = :id AND status = 'open' FOR UPDATE");
            $lock->execute([':id' => $id]);
            if ($lock->fetchColumn() === false) {
                $this->pdo->rollBack();
                sendResponse(409, 'Input komitmen sudah ditutup atau tidak ditemukan.');
            }
            $stmt = $this->pdo->prepare("UPDATE rr_npl_commitment_cycles
                SET status = 'closed', active_month = NULL, closed_by = :closed_by, closed_name = :closed_name, closed_at = NOW()
                WHERE id = :id AND status = 'open'");
            $stmt->execute([':closed_by' => $employeeId, ':closed_name' => $employeeName, ':id' => $id]);
            $access = $this->pdo->prepare("UPDATE rr_npl_commitment_cycle_branch_access
                SET status = 'closed', closed_by = :closed_by, closed_name = :closed_name, closed_at = NOW()
                WHERE cycle_id = :id AND status = 'open'");
            $access->execute([':closed_by' => $employeeId, ':closed_name' => $employeeName, ':id' => $id]);
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            error_log('[Komitmen] close monthly input failed: ' . $error->getMessage());
            sendResponse(500, 'Input komitmen gagal ditutup. Muat ulang lalu coba lagi.');
        }
        sendResponse(200, 'Input komitmen bulanan berhasil ditutup.', ['cycle_id' => $id]);
    }

    public function deleteCycle(array $input): void
    {
        $this->requireCycleManager();
        $id = max(0, (int)($input['cycle_id'] ?? 0));
        if ($id < 1) sendResponse(422, 'Siklus komitmen tidak valid.');

        $this->pdo->beginTransaction();
        try {
            $cycle = $this->pdo->prepare('SELECT status FROM rr_npl_commitment_cycles WHERE id = :id FOR UPDATE');
            $cycle->execute([':id' => $id]);
            $status = $cycle->fetchColumn();
            if ($status === false) {
                $this->pdo->rollBack();
                sendResponse(404, 'Siklus komitmen tidak ditemukan.');
            }
            if ($status !== 'closed') {
                $this->pdo->rollBack();
                sendResponse(409, 'Tutup siklus sebelum menghapusnya.');
            }

            $openAccess = $this->pdo->prepare("SELECT 1 FROM rr_npl_commitment_cycle_branch_access
                WHERE cycle_id = :cycle AND status = 'open' LIMIT 1");
            $openAccess->execute([':cycle' => $id]);
            if ($openAccess->fetchColumn() !== false) {
                $this->pdo->rollBack();
                sendResponse(409, 'Tutup akses semua cabang sebelum menghapus siklus.');
            }

            $deleteCommitments = $this->pdo->prepare('DELETE FROM rr_npl_commitments WHERE cycle_id = :cycle');
            $deleteCommitments->execute([':cycle' => $id]);
            $deletedCommitments = $deleteCommitments->rowCount();
            $deleteAccess = $this->pdo->prepare('DELETE FROM rr_npl_commitment_cycle_branch_access WHERE cycle_id = :cycle');
            $deleteAccess->execute([':cycle' => $id]);
            $deleteCycle = $this->pdo->prepare("DELETE FROM rr_npl_commitment_cycles WHERE id = :id AND status = 'closed'");
            $deleteCycle->execute([':id' => $id]);
            if ($deleteCycle->rowCount() !== 1) throw new RuntimeException('Siklus berubah saat proses penghapusan.');
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            error_log('[Komitmen] cycle delete failed: ' . $error->getMessage());
            sendResponse(500, 'Siklus gagal dihapus. Coba muat ulang lalu ulangi.');
        }

        sendResponse(200, 'Siklus dan data komitmennya berhasil dihapus.', [
            'cycle_id' => $id, 'deleted_commitments' => $deletedCommitments,
        ]);
    }

    public function openCycleBranch(array $input, array $actor): void
    {
        $this->requireCycleManager();
        $cycleId = max(0, (int)($input['cycle_id'] ?? 0));
        if ($cycleId < 1) sendResponse(422, 'Siklus komitmen tidak valid.');
        $branch = $this->normalizeBranch((string)($input['branch_code'] ?? ''));
        $employeeId = trim((string)($actor['employee_id'] ?? ''));
        if ($employeeId === '') sendResponse(401, 'Identitas pengguna tidak ditemukan. Silakan login kembali.');
        $employeeName = trim((string)($actor['full_name'] ?? $actor['name'] ?? ''));

        $this->pdo->beginTransaction();
        try {
            $cycle = $this->pdo->prepare('SELECT status, period_month FROM rr_npl_commitment_cycles WHERE id = :id FOR UPDATE');
            $cycle->execute([':id' => $cycleId]);
            $cycleRow = $cycle->fetch(PDO::FETCH_ASSOC);
            if (!$cycleRow || $cycleRow['status'] !== 'closed') {
                $this->pdo->rollBack();
                sendResponse(409, 'Akses cabang hanya bisa dibuka setelah input bulanan ditutup.');
            }
            $activeCycle = $this->pdo->prepare('SELECT id FROM rr_npl_commitment_cycles WHERE active_month = :period AND id <> :id LIMIT 1');
            $activeCycle->execute([':period' => $cycleRow['period_month'], ':id' => $cycleId]);
            if ($activeCycle->fetchColumn() !== false) {
                $this->pdo->rollBack();
                sendResponse(409, 'Input untuk semua cabang masih terbuka. Tutup input bulanan terlebih dahulu.');
            }
            if ($this->monthHasInput((string)$cycleRow['period_month'], $branch)) {
                $this->pdo->rollBack();
                sendResponse(409, 'Cabang ini sudah mengisi komitmen bulan ini. Akses hanya bisa dibuka untuk cabang yang belum mengisi.');
            }
            $existing = $this->pdo->prepare('SELECT id FROM rr_npl_commitment_cycle_branch_access WHERE cycle_id = :cycle AND branch_code = :branch FOR UPDATE');
            $existing->execute([':cycle' => $cycleId, ':branch' => $branch]);
            $accessId = $existing->fetchColumn();
            if ($accessId !== false) {
                $save = $this->pdo->prepare("UPDATE rr_npl_commitment_cycle_branch_access
                    SET status = 'open', opened_by = :opened_by, opened_name = :opened_name, opened_at = NOW(),
                        closed_by = NULL, closed_name = NULL, closed_at = NULL WHERE id = :id");
                $save->execute([':opened_by' => $employeeId, ':opened_name' => $employeeName, ':id' => (int)$accessId]);
            } else {
                $save = $this->pdo->prepare("INSERT INTO rr_npl_commitment_cycle_branch_access
                    (cycle_id, branch_code, status, opened_by, opened_name) VALUES (:cycle, :branch, 'open', :opened_by, :opened_name)");
                $save->execute([':cycle' => $cycleId, ':branch' => $branch, ':opened_by' => $employeeId, ':opened_name' => $employeeName]);
            }
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $error;
        }
        sendResponse(200, 'Akses input komitmen dibuka untuk cabang.', ['cycle_id' => $cycleId, 'branch_code' => $branch]);
    }

    public function openCycleBranchesWithoutInput(array $input, array $actor): void
    {
        $this->requireCycleManager();
        $cycleId = max(0, (int)($input['cycle_id'] ?? 0));
        if ($cycleId < 1) sendResponse(422, 'Siklus komitmen tidak valid.');
        $employeeId = trim((string)($actor['employee_id'] ?? ''));
        if ($employeeId === '') sendResponse(401, 'Identitas pengguna tidak ditemukan. Silakan login kembali.');
        $employeeName = trim((string)($actor['full_name'] ?? $actor['name'] ?? ''));

        $this->pdo->beginTransaction();
        try {
            $cycle = $this->pdo->prepare('SELECT status, period_month FROM rr_npl_commitment_cycles WHERE id = :id FOR UPDATE');
            $cycle->execute([':id' => $cycleId]);
            $cycleRow = $cycle->fetch(PDO::FETCH_ASSOC);
            if (!$cycleRow || $cycleRow['status'] !== 'closed') {
                $this->pdo->rollBack();
                sendResponse(409, 'Akses cabang hanya bisa dibuka setelah input bulanan ditutup.');
            }

            $activeCycle = $this->pdo->prepare('SELECT id FROM rr_npl_commitment_cycles WHERE active_month = :period AND id <> :id LIMIT 1');
            $activeCycle->execute([':period' => $cycleRow['period_month'], ':id' => $cycleId]);
            if ($activeCycle->fetchColumn() !== false) {
                $this->pdo->rollBack();
                sendResponse(409, 'Input untuk semua cabang masih terbuka. Tutup input bulanan terlebih dahulu.');
            }
            $branches = $this->pdo->prepare("SELECT k.kode_kantor AS code
                FROM kode_kantor k
                LEFT JOIN rr_npl_commitment_cycle_branch_access a
                    ON a.cycle_id = :access_cycle AND BINARY a.branch_code = BINARY k.kode_kantor AND a.status = 'open'
                WHERE k.kode_kantor BETWEEN '001' AND '028'
                  AND a.id IS NULL
                  AND NOT EXISTS (
                      SELECT 1 FROM rr_npl_commitments c
                      WHERE c.period_month = :input_period AND BINARY c.branch_code = BINARY k.kode_kantor AND c.stage = 'siklus'
                  )
                ORDER BY CAST(k.kode_kantor AS UNSIGNED)");
            $branches->execute([':access_cycle' => $cycleId, ':input_period' => $cycleRow['period_month']]);
            $branchCodes = $branches->fetchAll(PDO::FETCH_COLUMN);
            if (!$branchCodes) {
                $this->pdo->rollBack();
                sendResponse(409, 'Tidak ada cabang yang belum input dan belum dibuka kembali.');
            }

            $save = $this->pdo->prepare("INSERT INTO rr_npl_commitment_cycle_branch_access
                (cycle_id, branch_code, status, opened_by, opened_name)
                VALUES (:cycle, :branch, 'open', :opened_by, :opened_name)
                ON DUPLICATE KEY UPDATE status = 'open', opened_by = VALUES(opened_by), opened_name = VALUES(opened_name),
                    opened_at = NOW(), closed_by = NULL, closed_name = NULL, closed_at = NULL");
            foreach ($branchCodes as $branchCode) {
                $save->execute([
                    ':cycle' => $cycleId, ':branch' => str_pad((string)$branchCode, 3, '0', STR_PAD_LEFT),
                    ':opened_by' => $employeeId, ':opened_name' => $employeeName,
                ]);
            }
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $error;
        }

        sendResponse(200, 'Akses input dibuka untuk semua cabang yang belum input.', [
            'cycle_id' => $cycleId, 'opened_count' => count($branchCodes),
        ]);
    }

    public function closeCycleBranch(array $input, array $actor): void
    {
        $this->requireCycleManager();
        $cycleId = max(0, (int)($input['cycle_id'] ?? 0));
        if ($cycleId < 1) sendResponse(422, 'Siklus komitmen tidak valid.');
        $branch = $this->normalizeBranch((string)($input['branch_code'] ?? ''));
        $employeeId = trim((string)($actor['employee_id'] ?? ''));
        if ($employeeId === '') sendResponse(401, 'Identitas pengguna tidak ditemukan. Silakan login kembali.');
        $employeeName = trim((string)($actor['full_name'] ?? $actor['name'] ?? ''));

        $this->pdo->beginTransaction();
        try {
            $cycle = $this->pdo->prepare('SELECT status FROM rr_npl_commitment_cycles WHERE id = :id FOR UPDATE');
            $cycle->execute([':id' => $cycleId]);
            if ($cycle->fetchColumn() !== 'closed') {
                $this->pdo->rollBack();
                sendResponse(409, 'Akses per cabang hanya bisa ditutup saat input bulanan tertutup.');
            }
            $close = $this->pdo->prepare("UPDATE rr_npl_commitment_cycle_branch_access
                SET status = 'closed', closed_by = :closed_by, closed_name = :closed_name, closed_at = NOW()
                WHERE cycle_id = :cycle AND branch_code = :branch AND status = 'open'");
            $close->execute([':closed_by' => $employeeId, ':closed_name' => $employeeName, ':cycle' => $cycleId, ':branch' => $branch]);
            if ($close->rowCount() < 1) {
                $this->pdo->rollBack();
                sendResponse(409, 'Akses input cabang sudah tertutup.');
            }
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $error;
        }
        sendResponse(200, 'Akses input komitmen cabang ditutup.', ['cycle_id' => $cycleId, 'branch_code' => $branch]);
    }

    public function getCyclePosition(array $query): void
    {
        $period = $this->validPeriod((string)($query['period'] ?? ''));
        $branch = $this->resolveBranch((string)($query['kode_cabang'] ?? ''));
        if ($branch === 'ALL') sendResponse(422, 'Pilih satu cabang untuk membuat komitmen.');
        $this->assertBranchInKorwilScope($branch);
        $nominalField = $this->validNominal((string)($query['nominal_field'] ?? 'saldo_bank'));
        $cycle = $this->requestedCycle($period);
        if (!$cycle) sendResponse(422, 'Pusat belum membuka input komitmen untuk periode ini.');
        if (!$this->cycleAllowsBranchInput((int)$cycle['id'], $branch, (string)$cycle['status'])) sendResponse(409, 'Input komitmen untuk cabang ini sedang ditutup.');
        $cycle = $this->resolveCycleTargets($cycle, $period->format('Y-m-d'), $branch);
        $dates = $this->periodDates($period);
        $selectedDate = $this->actualDateInPeriod((string)($query['actual_date'] ?? ''), $period, $branch);
        try {
            $closing = $this->positions->snapshotForCommitment($dates['closing_date'], $nominalField, $branch);
            $positions = $this->positions->branchSnapshotsOnOrBeforeForCommitment($period->format('Y-m-01'), $selectedDate, $nominalField, $branch);
            $position = $positions[$branch] ?? null;
            if (!$position) sendResponse(422, 'Snapshot actual bulan ini belum tersedia untuk cabang tersebut.');
            $actualMovements = $this->positions->commitmentMovementDefaults(
                $dates['closing_date'], (string)$position['snapshot_date'], $nominalField, $branch, $closing, $position
            );
            sendResponse(200, 'Posisi komitmen berhasil dimuat.', [
                'period' => $period->format('Y-m'), 'branch_code' => $branch, 'nominal_field' => $nominalField,
                'closing_date' => $dates['closing_date'], 'selected_actual_date' => $selectedDate,
                'position_date' => $position['snapshot_date'], 'projection_date' => $dates['projection_date'],
                'closing' => $closing, 'position' => $position, 'actual_movements' => $actualMovements,
                'cycle' => $cycle, 'can_input' => true,
            ]);
        } catch (Throwable $error) {
            error_log('[Komitmen] cycle position snapshot load failed: ' . $error->getMessage());
            sendResponse(500, 'Gagal memuat posisi closing dan aktual.');
        }
    }

    public function saveCycle(array $input, array $actor): void
    {
        $period = $this->validPeriod((string)($input['period'] ?? ''));
        $branch = $this->resolveBranch((string)($input['kode_cabang'] ?? ''));
        if ($branch === 'ALL') sendResponse(422, 'Pilih satu cabang untuk menyimpan komitmen.');
        $this->assertBranchInKorwilScope($branch);
        $nominalField = $this->validNominal((string)($input['nominal_field'] ?? 'saldo_bank'));
        $cycle = $this->requestedCycle($period);
        if (!$cycle || !$this->cycleAllowsBranchInput((int)$cycle['id'], $branch, (string)$cycle['status'])) sendResponse(409, 'Input komitmen bulan ini sedang ditutup oleh pusat.');
        $cycle = $this->resolveCycleTargets($cycle, $period->format('Y-m-d'), $branch);
        $status = strtolower(trim((string)($input['status'] ?? 'diajukan')));
        if (!in_array($status, ['draft', 'diajukan'], true)) sendResponse(422, 'Status penyimpanan tidak valid.');
        $scenarioName = trim((string)($input['scenario_name'] ?? ''));
        if ($scenarioName === '') $scenarioName = 'Komitmen Bulanan';
        if (mb_strlen($scenarioName) > 120) sendResponse(422, 'Nama skenario maksimal 120 karakter.');
        $rawInputs = $input['inputs'] ?? [];
        if (!is_array($rawInputs)) sendResponse(422, 'Format asumsi komitmen tidak valid.');
        $rawInputs['target_rr'] = $cycle['target_rr'];
        $rawInputs['target_npl'] = $cycle['target_npl'];
        $rawInputs['buffer_rr'] = $cycle['buffer_rr'] ?? 0;
        $rawInputs['buffer_npl'] = $cycle['buffer_npl'] ?? 0;
        $values = $this->normalizeInputs($rawInputs);
        $dates = $this->periodDates($period);
        $selectedDate = $this->actualDateInPeriod((string)($input['actual_date'] ?? ''), $period, $branch);
        $employeeId = trim((string)($actor['employee_id'] ?? ''));
        if ($employeeId === '') sendResponse(401, 'Identitas pengguna tidak ditemukan. Silakan login kembali.');
        $employeeName = trim((string)($actor['full_name'] ?? $actor['name'] ?? ''));

        try {
            $closing = $this->positions->snapshotForCommitment($dates['closing_date'], $nominalField, $branch);
            $positions = $this->positions->branchSnapshotsOnOrBeforeForCommitment($period->format('Y-m-01'), $selectedDate, $nominalField, $branch);
            $position = $positions[$branch] ?? null;
            if (!$position) sendResponse(422, 'Snapshot actual bulan ini belum tersedia untuk cabang tersebut.');
            $values['actual_date_selected'] = $selectedDate;
            $projection = $this->calculateProjection($closing, $values);
            if ($status === 'diajukan' && $projection['issues']) {
                sendResponse(422, 'Perbaiki asumsi yang membuat saldo proyeksi tidak valid sebelum mengajukan.', ['issues' => $projection['issues']]);
            }
            $this->pdo->beginTransaction();
            $lock = $this->pdo->prepare("SELECT status FROM rr_npl_commitment_cycles WHERE id = :id AND period_month = :period FOR UPDATE");
            $lock->execute([':id' => $cycle['id'], ':period' => $period->format('Y-m-d')]);
            $lockedStatus = $lock->fetchColumn();
            if ($lockedStatus === false || !$this->cycleAllowsBranchInput((int)$cycle['id'], $branch, (string)$lockedStatus)) {
                $this->pdo->rollBack();
                sendResponse(409, 'Akses komitmen ditutup sebelum data tersimpan. Muat ulang halaman.');
            }
            $lookup = $this->pdo->prepare("SELECT id FROM rr_npl_commitments
                WHERE period_month = :period AND BINARY branch_code = BINARY :branch AND stage = 'siklus'
                ORDER BY id DESC LIMIT 1 FOR UPDATE");
            $lookup->execute([':period' => $period->format('Y-m-d'), ':branch' => $branch]);
            $existingId = $lookup->fetchColumn();
            $fromStatus = '';
            if ($existingId !== false) {
                $statusLookup = $this->pdo->prepare('SELECT status FROM rr_npl_commitments WHERE id = :id FOR UPDATE');
                $statusLookup->execute([':id' => (int)$existingId]);
                $fromStatus = (string)$statusLookup->fetchColumn();
                if (!in_array($fromStatus, ['draft', 'perlu_revisi'], true)) {
                    $this->pdo->rollBack();
                    sendResponse(409, 'Komitmen sudah diajukan dan sedang diproses; perubahan dikunci.');
                }
            }
            $params = [
                ':period' => $period->format('Y-m-d'), ':cycle_id' => $cycle['id'], ':branch' => $branch,
                ':scenario' => $scenarioName, ':nominal' => $nominalField, ':closing_date' => $dates['closing_date'],
                ':position_date' => $position['snapshot_date'], ':projection_date' => $dates['projection_date'],
                ':inputs' => $this->encodeJson($values), ':closing' => $this->encodeJson($closing),
                ':position' => $this->encodeJson($position), ':projection' => $this->encodeJson($projection),
                ':status' => $status, ':created_by' => $employeeId, ':created_name' => $employeeName,
                ':submitted_at' => $status === 'diajukan' ? date('Y-m-d H:i:s') : null,
            ];
            if ($existingId !== false) {
                $stmt = $this->pdo->prepare("UPDATE rr_npl_commitments SET cycle_id = :cycle_id, scenario_name = :scenario,
                    nominal_field = :nominal, closing_date = :closing_date, position_date = :position_date, projection_date = :projection_date,
                    inputs_json = :inputs, closing_json = :closing, position_json = :position, projection_json = :projection,
                    status = :status, created_by = :created_by, created_name = :created_name, created_at = NOW(), submitted_at = :submitted_at
                    WHERE id = :id");
                $updateParams = $params;
                unset($updateParams[':period'], $updateParams[':branch']);
                $updateParams[':id'] = (int)$existingId;
                $stmt->execute($updateParams);
                $id = (int)$existingId;
            } else {
                $stmt = $this->pdo->prepare("INSERT INTO rr_npl_commitments
                    (period_month, cycle_id, branch_code, stage, scenario_name, nominal_field, closing_date, position_date, projection_date,
                     inputs_json, closing_json, position_json, projection_json, status, created_by, created_name, submitted_at)
                    VALUES (:period, :cycle_id, :branch, 'siklus', :scenario, :nominal, :closing_date, :position_date, :projection_date,
                     :inputs, :closing, :position, :projection, :status, :created_by, :created_name, :submitted_at)");
                $stmt->execute($params);
                $id = (int)$this->pdo->lastInsertId();
            }
            $history = $this->pdo->prepare("INSERT INTO rr_npl_commitment_workflow_history
                (commitment_id, from_status, to_status, action_note, actor_id, actor_name)
                VALUES (:commitment, :from_status, :to_status, '', :actor_id, :actor_name)");
            $history->execute([
                ':commitment' => $id, ':from_status' => $fromStatus, ':to_status' => $status,
                ':actor_id' => $employeeId, ':actor_name' => $employeeName,
            ]);
            $this->pdo->commit();
            sendResponse(200, 'Komitmen bulanan berhasil disimpan.', ['id' => $id, 'cycle_id' => $cycle['id'], 'status' => $status, 'projection' => $projection]);
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            error_log('[Komitmen] cycle save failed: ' . $error->getMessage());
            sendResponse(500, 'Komitmen gagal disimpan. Coba lagi atau hubungi administrator.');
        }
    }

    public function getCycleList(array $query): void
    {
        $period = $this->validPeriod((string)($query['period'] ?? date('Y-m')));
        $requestedBranch = strtoupper(trim((string)($query['kode_cabang'] ?? 'ALL')));
        $selectedKorwil = null;
        $korwilRanges = [
            'SEMARANG' => ['001', '007'],
            'SOLO' => ['008', '014'],
            'BANYUMAS' => ['015', '021'],
            'PEKALONGAN' => ['022', '028'],
        ];
        if ($this->korwilScope !== null) {
            $selectedKorwil = strtoupper((string)($this->korwilScope['name'] ?? ''));
            if (!isset($korwilRanges[$selectedKorwil])) sendResponse(403, 'Cakupan Korwil akun tidak dapat ditentukan.');
            $branch = 'ALL';
        } elseif ($this->branchScope === null && preg_match('/^KORWIL:(SEMARANG|SOLO|BANYUMAS|PEKALONGAN)$/', $requestedBranch, $match)) {
            $selectedKorwil = $match[1];
            $branch = 'ALL';
        } else {
            $branch = $this->resolveBranch($requestedBranch);
        }
        $nominalField = $this->validNominal((string)($query['nominal_field'] ?? 'saldo_bank'));
        $dates = $this->periodDates($period);
        $month = $period->format('Y-m-d');
        $cyclesStmt = $this->pdo->prepare('SELECT * FROM rr_npl_commitment_cycles WHERE period_month = :period ORDER BY cycle_no DESC LIMIT 1');
        $cyclesStmt->execute([':period' => $month]);
        $cycles = array_map(fn(array $row): array => $this->resolveCycleTargets(
            $this->formatCycle($row), $month, 'ALL'
        ), $cyclesStmt->fetchAll(PDO::FETCH_ASSOC));
        $cycle = $cycles[0] ?? null;
        if ($cycle !== null) $cycle = $this->resolveCycleTargets($cycle, $month, $branch);

        $branchesStmt = $this->pdo->prepare("SELECT kode_kantor AS code,
                COALESCE(nama_kantor, CONCAT('CABANG ', kode_kantor)) AS name
            FROM kode_kantor WHERE kode_kantor BETWEEN '001' AND '028'" .
            ($this->branchScope !== null ? ' AND kode_kantor = :branch' : '') .
            ' ORDER BY CAST(kode_kantor AS UNSIGNED)');
        $branchesStmt->execute($this->branchScope !== null ? [':branch' => $this->branchScope] : []);
        $branches = $branchesStmt->fetchAll(PDO::FETCH_ASSOC);

        $selectedDate = (string)($query['actual_date'] ?? '');
        if ($selectedDate !== '') {
            $selectedDate = $this->actualDateInPeriod($selectedDate, $period, $branch);
        } else {
            $selectedDate = $this->latestSnapshotDate($period->format('Y-m-01'), $dates['projection_date'], $branch)
                ?? min(date('Y-m-d'), $dates['projection_date']);
        }
        try {
            $closing = $this->positions->branchSnapshotsForCommitment($dates['closing_date'], $nominalField, $branch);
            $actual = $this->positions->branchSnapshotsOnOrBeforeForCommitment($period->format('Y-m-01'), $selectedDate, $nominalField, $branch);
        } catch (Throwable $error) {
            error_log('[Komitmen] cycle recap snapshot load failed: ' . $error->getMessage());
            sendResponse(500, 'Gagal memuat posisi closing dan actual untuk rekap.');
        }

        $latest = [];
        $sql = "SELECT * FROM rr_npl_commitments WHERE period_month = :period AND nominal_field = :nominal AND stage = 'siklus'";
        $params = [':period' => $month, ':nominal' => $nominalField];
        if ($branch !== 'ALL') { $sql .= ' AND branch_code = :branch'; $params[':branch'] = $branch; }
        $stmt = $this->pdo->prepare($sql . ' ORDER BY id DESC');
        $stmt->execute($params);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $record) {
            $code = str_pad((string)$record['branch_code'], 3, '0', STR_PAD_LEFT);
            if (!isset($latest[$code])) $latest[$code] = $this->formatRecord($record);
        }

        $rows = [];
        foreach ($branches as $row) {
            $code = str_pad((string)$row['code'], 3, '0', STR_PAD_LEFT);
            if ($branch !== 'ALL' && $code !== $branch) continue;
            $korwilCode = null;
            foreach ($korwilRanges as $name => [$firstBranch, $lastBranch]) {
                if ($code >= $firstBranch && $code <= $lastBranch) { $korwilCode = $name; break; }
            }
            if ($selectedKorwil !== null) {
                [$firstBranch, $lastBranch] = $korwilRanges[$selectedKorwil];
                if ($code < $firstBranch || $code > $lastBranch) continue;
            }
            $rows[] = [
                'branch_code' => $code, 'branch_name' => (string)$row['name'],
                'korwil_code' => $korwilCode,
                'korwil_name' => $korwilCode ? 'Korwil ' . ucfirst(strtolower($korwilCode)) : null,
                'closing' => $closing[$code] ?? null, 'commitment' => $latest[$code] ?? null,
                'actual' => $actual[$code] ?? null, 'actual_date' => $actual[$code]['snapshot_date'] ?? null,
            ];
        }
        sendResponse(200, 'Rekap komitmen berhasil dimuat.', [
            'period' => $period->format('Y-m'), 'closing_date' => $dates['closing_date'],
            'projection_date' => $dates['projection_date'], 'actual_date_selected' => $selectedDate,
            'allow_branch_selection' => $this->branchScope === null, 'can_manage_cycles' => $this->canManageCycles,
            'allow_korwil_selection' => $this->branchScope === null && $this->korwilScope === null,
            'selected_branch' => $branch, 'selected_korwil' => $selectedKorwil,
            'branches' => $branches, 'cycles' => $cycles,
            'selected_cycle' => $cycle, 'rows' => $rows,
            'period_target' => $this->periodTargetForScope($month, 'ALL'),
            'dashboard' => $this->buildDashboardSummary($rows, $cycle, $month),
        ]);
    }

    private function buildDashboardSummary(array $rows, ?array $cycle, string $periodMonth): array
    {
        $summary = [
            'branch_count' => count($rows), 'actual_branch_count' => 0, 'commitment_branch_count' => 0,
            'simulation_count' => 0, 'actual_target_met_count' => 0, 'compared_branch_count' => 0,
            'total_actual_kyd' => null, 'actual_rr' => null, 'projection_rr' => null,
            'actual_npl' => null, 'projection_npl' => null, 'projection_npl_balance' => null,
            'chart' => [], 'attention' => [],
        ];
        $actualKyd = 0.0;
        $comparisonKyd = $comparisonDpd0 = $comparisonNpl = 0.0;
        $projectionKyd = $projectionDpd0 = $projectionNpl = 0.0;
        $hasActualSnapshot = false;
        $attention = [];
        $cycleTargetRr = isset($cycle['target_rr']) ? (float)$cycle['target_rr'] / 100 : null;

        foreach ($rows as $row) {
            $closing = is_array($row['closing'] ?? null) ? $row['closing'] : null;
            $closingKyd = $closing !== null
                ? (float)($closing['l'] ?? 0) + (float)($closing['dp'] ?? 0) + (float)($closing['kl'] ?? 0) + (float)($closing['d'] ?? 0) + (float)($closing['m'] ?? 0)
                : 0.0;
            $closingRr = $closingKyd > 0 ? (float)($closing['dpd0'] ?? 0) / $closingKyd : null;
            $closingNpl = $closingKyd > 0
                ? ((float)($closing['kl'] ?? 0) + (float)($closing['d'] ?? 0) + (float)($closing['m'] ?? 0)) / $closingKyd
                : null;
            $position = is_array($row['actual'] ?? null) ? $row['actual'] : null;
            $hasActual = $position !== null && (int)($position['row_count'] ?? 0) > 0;
            $actualMetrics = null;
            if ($hasActual) {
                $summary['actual_branch_count']++;
                $hasActualSnapshot = true;
                $l = (float)($position['l'] ?? 0);
                $dp = (float)($position['dp'] ?? 0);
                $kl = (float)($position['kl'] ?? 0);
                $d = (float)($position['d'] ?? 0);
                $m = (float)($position['m'] ?? 0);
                $kyd = $l + $dp + $kl + $d + $m;
                $npl = $kl + $d + $m;
                $actualMetrics = [
                    'kyd' => $kyd,
                    'rr' => $kyd > 0 ? (float)($position['dpd0'] ?? 0) / $kyd : null,
                    'npl' => $kyd > 0 ? $npl / $kyd : null,
                    'dpd0' => (float)($position['dpd0'] ?? 0),
                    'npl_balance' => $npl,
                ];
                $actualKyd += $kyd;
            }

            $record = is_array($row['commitment'] ?? null) ? $row['commitment'] : null;
            if ($record !== null) $summary['commitment_branch_count']++;
            $projection = is_array($record['projection'] ?? null) ? $record['projection'] : [];
            $balances = is_array($projection['balances'] ?? null) ? $projection['balances'] : [];
            $ratios = is_array($projection['ratios'] ?? null) ? $projection['ratios'] : [];
            $targets = is_array($projection['targets'] ?? null) ? $projection['targets'] : [];
            $forecastKyd = isset($balances['kyd']) && is_numeric($balances['kyd']) ? (float)$balances['kyd'] : null;
            $forecastDpd0 = isset($balances['dpd0']) && is_numeric($balances['dpd0']) ? (float)$balances['dpd0'] : null;
            $forecastNpl = isset($balances['npl']) && is_numeric($balances['npl']) ? (float)$balances['npl'] : null;
            $forecastRr = isset($ratios['rr']) && is_numeric($ratios['rr']) ? (float)$ratios['rr'] : null;
            $forecastNplRatio = isset($ratios['npl']) && is_numeric($ratios['npl']) ? (float)$ratios['npl'] : null;
            $hasProjection = $forecastKyd !== null && $forecastKyd > 0 && $forecastDpd0 !== null && $forecastNpl !== null;
            $periodTarget = $this->periodTargetForBranch($periodMonth, (string)$row['branch_code']);
            $targetRr = $periodTarget !== null ? (float)$periodTarget['target_rr'] / 100
                : (isset($targets['rr']) && is_numeric($targets['rr']) ? (float)$targets['rr'] / 100 : $cycleTargetRr);
            $targetNpl = $periodTarget !== null ? (float)$periodTarget['target_npl'] / 100
                : (isset($targets['npl']) && is_numeric($targets['npl']) ? (float)$targets['npl'] / 100
                    : (isset($cycle['target_npl']) ? (float)$cycle['target_npl'] / 100 : null));
            $rrMet = $hasProjection && $forecastRr !== null && $targetRr !== null && $forecastRr >= $targetRr;
            $nplMet = $hasProjection && $forecastNplRatio !== null && $targetNpl !== null && $forecastNplRatio <= $targetNpl;
            if ($actualMetrics !== null && $actualMetrics['rr'] !== null && $actualMetrics['npl'] !== null
                && $targetRr !== null && $targetNpl !== null
                && $actualMetrics['rr'] >= $targetRr && $actualMetrics['npl'] <= $targetNpl) {
                $summary['actual_target_met_count']++;
            }
            if ($hasProjection) {
                $summary['simulation_count']++;
                $projectionKyd += $forecastKyd;
                $projectionDpd0 += $forecastDpd0;
                $projectionNpl += $forecastNpl;
                if ($actualMetrics !== null && $actualMetrics['kyd'] > 0) {
                    $summary['compared_branch_count']++;
                    $comparisonKyd += $actualMetrics['kyd'];
                    $comparisonDpd0 += $actualMetrics['dpd0'];
                    $comparisonNpl += $actualMetrics['npl_balance'];
                }
            }

            $summary['chart'][] = [
                'branch_code' => (string)$row['branch_code'], 'branch_name' => (string)$row['branch_name'],
                'closing_rr' => $closingRr, 'closing_npl' => $closingNpl,
                'actual_rr' => $actualMetrics['rr'] ?? null, 'projection_rr' => $hasProjection ? $forecastRr : null,
                'target_rr' => $targetRr, 'rr_met' => $hasProjection ? $rrMet : null,
                'actual_npl' => $actualMetrics['npl'] ?? null, 'projection_npl' => $hasProjection ? $forecastNplRatio : null,
                'target_npl' => $targetNpl,
                'npl_met' => $hasProjection ? $nplMet : null,
            ];

            if ($cycle === null) {
                $status = ['text' => 'Input bulanan belum dibuka', 'kind' => 'empty', 'rank' => 0];
            } elseif (!$hasActual && !$hasProjection) {
                $status = ['text' => 'Belum ada data posisi & simulasi', 'kind' => 'empty', 'rank' => 0];
            } elseif (!$hasActual) {
                $status = ['text' => 'Belum ada data posisi actual', 'kind' => 'empty', 'rank' => 1];
            } elseif (!$hasProjection) {
                $status = ['text' => 'Belum menyusun komitmen bulan ini', 'kind' => 'pending', 'rank' => 2];
            } elseif (!$rrMet || !$nplMet) {
                $status = ['text' => 'Proyeksi belum mencapai kedua target', 'kind' => 'risk', 'rank' => 3];
            } else {
                $status = null;
            }
            if ($status !== null) {
                $attention[] = [
                    'branch_code' => (string)$row['branch_code'], 'branch_name' => (string)$row['branch_name'],
                    'status' => $status['text'], 'kind' => $status['kind'], 'rank' => $status['rank'],
                    'rr_met' => $hasProjection ? $rrMet : null, 'npl_met' => $hasProjection ? $nplMet : null,
                ];
            }
        }

        usort($attention, static fn(array $a, array $b): int => ($a['rank'] <=> $b['rank']) ?: strcmp($a['branch_code'], $b['branch_code']));
        $summary['attention'] = array_map(static function (array $item): array {
            unset($item['rank']);
            return $item;
        }, $attention);
        $summary['total_actual_kyd'] = $hasActualSnapshot ? $actualKyd : null;
        $summary['actual_rr'] = $comparisonKyd > 0 ? $comparisonDpd0 / $comparisonKyd : null;
        $summary['actual_npl'] = $comparisonKyd > 0 ? $comparisonNpl / $comparisonKyd : null;
        $summary['projection_rr'] = $projectionKyd > 0 ? $projectionDpd0 / $projectionKyd : null;
        $summary['projection_npl'] = $projectionKyd > 0 ? $projectionNpl / $projectionKyd : null;
        $summary['projection_npl_balance'] = $summary['simulation_count'] > 0 ? $projectionNpl : null;
        return $summary;
    }

    public function getSimulationList(array $query, bool $canUpdate = false, bool $isHeadOfficeReviewer = false): void
    {
        $period = $this->validPeriod((string)($query['period'] ?? date('Y-m')));
        $requestedBranch = strtoupper(trim((string)($query['kode_cabang'] ?? 'ALL')));
        $branch = $this->korwilScope !== null && $this->branchScope !== null
            ? ($requestedBranch === '' ? 'ALL' : ($requestedBranch === 'ALL' ? 'ALL' : $this->normalizeBranch($requestedBranch)))
            : $this->resolveBranch($requestedBranch);
        if ($this->korwilScope !== null && $branch !== 'ALL'
            && ($branch < $this->korwilScope['first'] || $branch > $this->korwilScope['last'])) {
            sendResponse(403, 'Cabang berada di luar cakupan Korwil Anda.');
        }
        $status = strtolower(trim((string)($query['status'] ?? 'all')));
        if (!in_array($status, ['all', 'draft', 'diajukan', 'diajukan_pusat', 'direviu', 'disetujui', 'perlu_revisi'], true)) sendResponse(422, 'Status simulasi tidak valid.');

        $page = max(1, (int)($query['page'] ?? 1));
        $pageSize = min(100, max(1, (int)($query['page_size'] ?? 25)));
        $month = $period->format('Y-m-d');
        $where = ["c.stage = 'siklus'", 'c.period_month = :period'];
        $params = [':period' => $month];
        if ($branch !== 'ALL') {
            $where[] = 'c.branch_code = :branch';
            $params[':branch'] = $branch;
        } elseif ($this->korwilScope !== null) {
            $where[] = 'c.branch_code BETWEEN :scope_first AND :scope_last';
            $params[':scope_first'] = $this->korwilScope['first'];
            $params[':scope_last'] = $this->korwilScope['last'];
        }
        $whereSql = implode(' AND ', $where);

        $stmt = $this->pdo->prepare("SELECT c.id, c.period_month, c.cycle_id, c.branch_code,
                c.stage, c.scenario_name, c.nominal_field, c.closing_date, c.projection_date,
                c.closing_json, c.projection_json, c.status AS current_status, c.created_name, c.created_at,
                COALESCE(NULLIF(w.to_status, ''), c.status) AS event_status,
                COALESCE(w.created_at, c.created_at) AS activity_at,
                COALESCE(NULLIF(w.actor_name, ''), c.created_name) AS activity_by,
                COALESCE(k.nama_kantor, CONCAT('Cabang ', c.branch_code)) AS branch_name,
                cy.cycle_name
            FROM rr_npl_commitments c
            LEFT JOIN kode_kantor k ON BINARY k.kode_kantor = BINARY c.branch_code
            LEFT JOIN rr_npl_commitment_cycles cy ON cy.id = c.cycle_id
            LEFT JOIN rr_npl_commitment_workflow_history w ON w.commitment_id = c.id
            WHERE {$whereSql}
            ORDER BY c.created_at DESC, c.id DESC, w.id DESC");
        foreach ($params as $key => $value) $stmt->bindValue($key, $value);
        $stmt->execute();

        $rows = [];
        $lastStatusByCommitment = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $record) {
            $closing = json_decode((string)$record['closing_json'], true);
            $projection = json_decode((string)$record['projection_json'], true);
            $closing = is_array($closing) ? $closing : [];
            $projection = is_array($projection) ? $projection : [];
            $balances = is_array($projection['balances'] ?? null) ? $projection['balances'] : [];
            $ratios = is_array($projection['ratios'] ?? null) ? $projection['ratios'] : [];
            $targets = is_array($projection['targets'] ?? null) ? $projection['targets'] : [];
            $actualKyd = (float)($closing['l'] ?? 0) + (float)($closing['dp'] ?? 0)
                + (float)($closing['kl'] ?? 0) + (float)($closing['d'] ?? 0) + (float)($closing['m'] ?? 0);
            $actualNpl = (float)($closing['kl'] ?? 0) + (float)($closing['d'] ?? 0) + (float)($closing['m'] ?? 0);
            $recordId = (int)$record['id'];
            $eventStatus = (string)$record['event_status'];
            if (($lastStatusByCommitment[$recordId] ?? null) === $eventStatus) continue;
            $lastStatusByCommitment[$recordId] = $eventStatus;
            $hasTargets = is_numeric($targets['rr'] ?? null) && is_numeric($targets['npl'] ?? null);
            $targetCount = $hasTargets
                ? (int)!empty($targets['rr_met']) + (int)!empty($targets['npl_met'])
                : null;

            $rows[] = [
                'id' => $recordId,
                'current_status' => (string)$record['current_status'],
                'period_month' => (string)$record['period_month'],
                'cycle_id' => (int)($record['cycle_id'] ?? 0),
                'cycle_name' => (string)($record['cycle_name'] ?? ''),
                'branch_code' => str_pad((string)$record['branch_code'], 3, '0', STR_PAD_LEFT),
                'branch_name' => (string)$record['branch_name'],
                'stage' => (string)$record['stage'],
                'scenario_name' => (string)$record['scenario_name'],
                'nominal_field' => (string)$record['nominal_field'],
                'position_date' => (string)$record['closing_date'],
                'projection_date' => (string)$record['projection_date'],
                'status' => $eventStatus,
                'created_name' => (string)$record['created_name'],
                'created_at' => (string)$record['created_at'],
                'last_action_at' => (string)$record['activity_at'],
                'last_action_by' => (string)$record['activity_by'],
                'projection_kyd' => isset($balances['kyd']) && is_numeric($balances['kyd']) ? (float)$balances['kyd'] : null,
                'actual_rr' => $actualKyd > 0 ? (float)($closing['dpd0'] ?? 0) / $actualKyd : null,
                'projection_rr' => isset($ratios['rr']) && is_numeric($ratios['rr']) ? (float)$ratios['rr'] : null,
                'actual_npl' => $actualKyd > 0 ? $actualNpl / $actualKyd : null,
                'projection_npl' => isset($ratios['npl']) && is_numeric($ratios['npl']) ? (float)$ratios['npl'] : null,
                'target_count' => $targetCount,
                'rr_met' => $hasTargets ? !empty($targets['rr_met']) : null,
                'npl_met' => $hasTargets ? !empty($targets['npl_met']) : null,
            ];
        }

        if ($status !== 'all') {
            $rows = array_values(array_filter($rows, static fn(array $row): bool => $row['status'] === $status));
        }
        $total = count($rows);
        $pages = max(1, (int)ceil($total / $pageSize));
        $page = min($page, $pages);
        $rows = array_slice($rows, ($page - 1) * $pageSize, $pageSize);

        $branchFilter = $this->korwilScope !== null
            ? ' AND kode_kantor BETWEEN :scope_first AND :scope_last'
            : ($this->branchScope !== null ? ' AND kode_kantor = :branch' : '');
        $branchesStmt = $this->pdo->prepare("SELECT kode_kantor AS code, COALESCE(nama_kantor, CONCAT('Cabang ', kode_kantor)) AS name
            FROM kode_kantor WHERE kode_kantor BETWEEN '001' AND '028'" . $branchFilter .
            ' ORDER BY CAST(kode_kantor AS UNSIGNED)');
        $branchParams = $this->korwilScope !== null
            ? [':scope_first' => $this->korwilScope['first'], ':scope_last' => $this->korwilScope['last']]
            : ($this->branchScope !== null ? [':branch' => $this->branchScope] : []);
        $branchesStmt->execute($branchParams);

        sendResponse(200, 'Daftar simulasi berhasil dimuat.', [
            'period' => $period->format('Y-m'),
            'selected_branch' => $branch,
            'allow_branch_selection' => $this->simulationTestRole !== null || $this->branchScope === null || $this->korwilScope !== null,
            'workflow' => [
                'can_forward_to_hq' => $canUpdate && ($this->korwilScope !== null || $isHeadOfficeReviewer),
                'can_review_at_hq' => $canUpdate && $isHeadOfficeReviewer,
            ],
            'branches' => $branchesStmt->fetchAll(PDO::FETCH_ASSOC),
            'rows' => $rows,
            'pagination' => ['page' => $page, 'page_size' => $pageSize, 'total' => $total, 'pages' => $pages],
        ]);
    }

    public function transitionSimulation(array $input, array $actor, bool $isHeadOfficeReviewer, bool $canKorwilReview): void
    {
        $id = max(0, (int)($input['id'] ?? 0));
        $action = strtolower(trim((string)($input['action'] ?? '')));
        $note = trim((string)($input['note'] ?? ''));
        if ($id < 1) sendResponse(422, 'Nomor komitmen tidak valid.');
        if (mb_strlen($note) > 500) sendResponse(422, 'Catatan maksimal 500 karakter.');
        if (in_array($action, ['kembalikan_cabang', 'kembalikan'], true) && $note === '') {
            sendResponse(422, 'Catatan wajib diisi saat mengembalikan komitmen ke cabang.');
        }
        $transitions = [
            'kirim_pusat' => ['diajukan', 'diajukan_pusat', false],
            'kembalikan_cabang' => ['diajukan', 'perlu_revisi', false],
            'mulai_review' => ['diajukan_pusat', 'direviu', true],
            'setujui' => ['direviu', 'disetujui', true],
            'kembalikan' => ['direviu', 'perlu_revisi', true],
        ];
        if (!isset($transitions[$action])) sendResponse(422, 'Tahap alur komitmen tidak dikenal.');
        [$fromStatus, $toStatus, $requiresHeadOffice] = $transitions[$action];
        if (($requiresHeadOffice && !$isHeadOfficeReviewer)
            || (!$requiresHeadOffice && !$canKorwilReview && !$isHeadOfficeReviewer)) {
            sendResponse(403, 'Akun ini tidak berhak melakukan tahap reviu tersebut.');
        }
        $employeeId = trim((string)($actor['employee_id'] ?? ''));
        if ($employeeId === '') sendResponse(401, 'Identitas pengguna tidak ditemukan. Silakan login kembali.');
        $employeeName = trim((string)($actor['full_name'] ?? $actor['name'] ?? ''));
        $this->pdo->beginTransaction();
        try {
            $where = "id = :id AND stage = 'siklus'";
            $params = [':id' => $id];
            if (!$isHeadOfficeReviewer) {
                if ($this->korwilScope === null) {
                    $where .= ' AND branch_code = :branch';
                    $params[':branch'] = $this->branchScope ?? '';
                } else {
                    $where .= ' AND branch_code BETWEEN :scope_first AND :scope_last';
                    $params[':scope_first'] = $this->korwilScope['first'];
                    $params[':scope_last'] = $this->korwilScope['last'];
                }
            }
            $lock = $this->pdo->prepare("SELECT status FROM rr_npl_commitments WHERE {$where} FOR UPDATE");
            $lock->execute($params);
            $current = $lock->fetchColumn();
            if ($current === false) {
                $this->pdo->rollBack();
                sendResponse(404, 'Komitmen tidak ditemukan dalam cakupan akun Anda.');
            }
            if ($current !== $fromStatus) {
                $this->pdo->rollBack();
                sendResponse(409, 'Status komitmen berubah. Muat ulang daftar sebelum melanjutkan.');
            }
            $update = $this->pdo->prepare('UPDATE rr_npl_commitments SET status = :status WHERE id = :id');
            $update->execute([':status' => $toStatus, ':id' => $id]);
            $history = $this->pdo->prepare("INSERT INTO rr_npl_commitment_workflow_history
                (commitment_id, from_status, to_status, action_note, actor_id, actor_name)
                VALUES (:commitment, :from_status, :to_status, :note, :actor_id, :actor_name)");
            $history->execute([
                ':commitment' => $id, ':from_status' => $fromStatus, ':to_status' => $toStatus,
                ':note' => $note, ':actor_id' => $employeeId, ':actor_name' => $employeeName,
            ]);
            $this->pdo->commit();
            sendResponse(200, 'Status komitmen berhasil diperbarui.', ['id' => $id, 'status' => $toStatus]);
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            error_log('[Komitmen] simulation workflow transition failed: ' . $error->getMessage());
            sendResponse(500, 'Tahap reviu komitmen gagal disimpan. Coba lagi.');
        }
    }

    public function getPosition(array $query): void
    {
        $period = $this->validPeriod((string)($query['period'] ?? ''));
        $stage = strtolower(trim((string)($query['stage'] ?? 'awal')));
        if (!in_array($stage, ['awal', 'h3'], true)) sendResponse(422, 'Jenis komitmen harus awal atau H-3.');
        $branch = $this->resolveBranch((string)($query['kode_cabang'] ?? ''));
        if ($branch === 'ALL') sendResponse(422, 'Pilih satu cabang untuk membuat komitmen.');
        $nominalField = $this->validNominal((string)($query['nominal_field'] ?? 'saldo_bank'));
        $dates = $this->periodDates($period);
        $positionDate = $dates['closing_date'];

        if ($stage === 'h3') {
            $this->requireInitialCommitment($period->format('Y-m-d'), $branch, $nominalField);
            $positionDate = $this->latestSnapshotDate($period->format('Y-m-01'), $dates['h3_cutoff'], $branch);
            if ($positionDate === null) sendResponse(422, 'Snapshot actual sampai batas H-3 belum tersedia untuk cabang ini.');
        }

        try {
            $closing = $this->positions->snapshotForCommitment($dates['closing_date'], $nominalField, $branch);
            $position = $stage === 'awal'
                ? $closing
                : $this->positions->snapshotForCommitment($positionDate, $nominalField, $branch);
            sendResponse(200, 'Posisi komitmen berhasil dimuat.', [
                'period' => $period->format('Y-m'),
                'stage' => $stage,
                'branch_code' => $branch,
                'nominal_field' => $nominalField,
                'closing_date' => $dates['closing_date'],
                'position_date' => $positionDate,
                'projection_date' => $dates['projection_date'],
                'h3_cutoff' => $dates['h3_cutoff'],
                'closing' => $closing,
                'position' => $position,
            ]);
        } catch (Throwable $error) {
            error_log('[Komitmen] position snapshot load failed: ' . $error->getMessage());
            sendResponse(500, 'Gagal memuat posisi closing dan aktual.');
        }
    }

    public function save(array $input, array $actor): void
    {
        $period = $this->validPeriod((string)($input['period'] ?? ''));
        $stage = strtolower(trim((string)($input['stage'] ?? 'awal')));
        if (!in_array($stage, ['awal', 'h3'], true)) sendResponse(422, 'Jenis komitmen harus awal atau H-3.');
        $branch = $this->resolveBranch((string)($input['kode_cabang'] ?? ''));
        if ($branch === 'ALL') sendResponse(422, 'Pilih satu cabang untuk menyimpan komitmen.');
        $nominalField = $this->validNominal((string)($input['nominal_field'] ?? 'saldo_bank'));
        if ($stage === 'h3') $this->requireInitialCommitment($period->format('Y-m-d'), $branch, $nominalField);
        $status = strtolower(trim((string)($input['status'] ?? 'draft')));
        if (!in_array($status, ['draft', 'diajukan'], true)) sendResponse(422, 'Status penyimpanan tidak valid.');
        $scenarioName = trim((string)($input['scenario_name'] ?? ''));
        if ($scenarioName === '') $scenarioName = $stage === 'awal' ? 'Komitmen awal bulan' : 'Komitmen H-3';
        if (mb_strlen($scenarioName) > 120) sendResponse(422, 'Nama skenario maksimal 120 karakter.');
        $rawInputs = $input['inputs'] ?? [];
        if (!is_array($rawInputs)) sendResponse(422, 'Format asumsi komitmen tidak valid.');
        $values = $this->normalizeInputs($rawInputs);

        $dates = $this->periodDates($period);
        $positionDate = $dates['closing_date'];
        if ($stage === 'h3') {
            $positionDate = $this->latestSnapshotDate($period->format('Y-m-01'), $dates['h3_cutoff'], $branch);
            if ($positionDate === null) sendResponse(422, 'Snapshot actual sampai batas H-3 belum tersedia untuk cabang ini.');
        }

        try {
            $closing = $this->positions->snapshotForCommitment($dates['closing_date'], $nominalField, $branch);
            $position = $stage === 'awal'
                ? $closing
                : $this->positions->snapshotForCommitment($positionDate, $nominalField, $branch);
            $projection = $this->calculateProjection($stage === 'awal' ? $closing : $position, $values);
            if ($status === 'diajukan' && $projection['issues']) {
                sendResponse(422, 'Perbaiki asumsi yang membuat saldo proyeksi tidak valid sebelum mengajukan.', ['issues' => $projection['issues']]);
            }

            $employeeId = trim((string)($actor['employee_id'] ?? ''));
            if ($employeeId === '') sendResponse(401, 'Identitas pengguna tidak ditemukan. Silakan login kembali.');
            $employeeName = trim((string)($actor['full_name'] ?? $actor['name'] ?? ''));
            $this->pdo->beginTransaction();
            $stmt = $this->pdo->prepare("INSERT INTO rr_npl_commitments
                (period_month, branch_code, stage, scenario_name, nominal_field, closing_date, position_date, projection_date,
                 inputs_json, closing_json, position_json, projection_json, status, created_by, created_name, submitted_at)
                VALUES (:period, :branch, :stage, :scenario, :nominal, :closing_date, :position_date, :projection_date,
                 :inputs, :closing, :position, :projection, :status, :created_by, :created_name, :submitted_at)");
            $stmt->execute([
                ':period' => $period->format('Y-m-d'), ':branch' => $branch, ':stage' => $stage,
                ':scenario' => $scenarioName, ':nominal' => $nominalField,
                ':closing_date' => $dates['closing_date'], ':position_date' => $positionDate,
                ':projection_date' => $dates['projection_date'],
                ':inputs' => $this->encodeJson($values), ':closing' => $this->encodeJson($closing),
                ':position' => $this->encodeJson($position), ':projection' => $this->encodeJson($projection),
                ':status' => $status, ':created_by' => $employeeId, ':created_name' => $employeeName,
                ':submitted_at' => $status === 'diajukan' ? date('Y-m-d H:i:s') : null,
            ]);
            $id = (int)$this->pdo->lastInsertId();
            $this->pdo->commit();
            sendResponse(200, $status === 'draft' ? 'Draf komitmen berhasil disimpan.' : 'Komitmen berhasil diajukan.', [
                'id' => $id,
                'status' => $status,
                'stage' => $stage,
                'projection' => $projection,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            error_log('[Komitmen] save failed: ' . $error->getMessage());
            sendResponse(500, 'Komitmen gagal disimpan. Coba lagi atau hubungi administrator.');
        }
    }

    public function getList(array $query): void
    {
        $period = $this->validPeriod((string)($query['period'] ?? date('Y-m')));
        $branch = $this->resolveBranch((string)($query['kode_cabang'] ?? 'ALL'));
        $nominalField = $this->validNominal((string)($query['nominal_field'] ?? 'saldo_bank'));
        $dates = $this->periodDates($period);
        $branchStmt = $this->pdo->prepare("SELECT kode_kantor AS code,
                COALESCE(nama_kantor, CONCAT('CABANG ', kode_kantor)) AS name
            FROM kode_kantor WHERE kode_kantor BETWEEN '001' AND '028'" .
            ($this->branchScope !== null ? ' AND kode_kantor = :branch' : '') .
            " ORDER BY CAST(kode_kantor AS UNSIGNED)");
        $branchStmt->execute($this->branchScope !== null ? [':branch' => $this->branchScope] : []);
        $branches = $branchStmt->fetchAll(PDO::FETCH_ASSOC);

        $commitmentSql = "SELECT * FROM rr_npl_commitments WHERE period_month = :period AND nominal_field = :nominal";
        $params = [':period' => $period->format('Y-m-d'), ':nominal' => $nominalField];
        if ($branch !== 'ALL') {
            $commitmentSql .= ' AND branch_code = :branch';
            $params[':branch'] = $branch;
        }
        $commitmentSql .= ' ORDER BY id DESC';
        $commitmentStmt = $this->pdo->prepare($commitmentSql);
        $commitmentStmt->execute($params);
        $latest = [];
        foreach ($commitmentStmt->fetchAll(PDO::FETCH_ASSOC) as $record) {
            $code = str_pad((string)$record['branch_code'], 3, '0', STR_PAD_LEFT);
            $stage = (string)$record['stage'];
            if (isset($latest[$code][$stage])) continue;
            $latest[$code][$stage] = $this->formatRecord($record);
        }

        try {
            $closing = $this->positions->branchSnapshotsForCommitment($dates['closing_date'], $nominalField, $branch);
            $actual = $this->positions->branchSnapshotsForCommitment($dates['projection_date'], $nominalField, $branch);
        } catch (Throwable $error) {
            error_log('[Komitmen] recap snapshot load failed: ' . $error->getMessage());
            sendResponse(500, 'Gagal memuat snapshot closing atau EOM untuk rekap.');
        }

        $rows = [];
        foreach ($branches as $row) {
            $code = str_pad((string)$row['code'], 3, '0', STR_PAD_LEFT);
            if ($branch !== 'ALL' && $code !== $branch) continue;
            $rows[] = [
                'branch_code' => $code,
                'branch_name' => (string)$row['name'],
                'closing' => $closing[$code] ?? null,
                'awal' => $latest[$code]['awal'] ?? null,
                'h3' => $latest[$code]['h3'] ?? null,
                'actual_eom' => $actual[$code] ?? null,
            ];
        }

        sendResponse(200, 'Rekap komitmen berhasil dimuat.', [
            'period' => $period->format('Y-m'),
            'closing_date' => $dates['closing_date'],
            'projection_date' => $dates['projection_date'],
            'h3_cutoff' => $dates['h3_cutoff'],
            'nominal_field' => $nominalField,
            'allow_branch_selection' => $this->branchScope === null,
            'selected_branch' => $branch,
            'branches' => $branches,
            'rows' => $rows,
        ]);
    }

    public function getDetail(int $id, bool $simulationOnly = false): void
    {
        if ($id < 1) sendResponse(422, 'Nomor komitmen tidak valid.');
        $where = ['id = :id'];
        $params = [':id' => $id];
        if ($simulationOnly) $where[] = "stage = 'siklus'";
        if ($simulationOnly && $this->korwilScope !== null) {
            $where[] = 'branch_code BETWEEN :scope_first AND :scope_last';
            $params[':scope_first'] = $this->korwilScope['first'];
            $params[':scope_last'] = $this->korwilScope['last'];
        } elseif ($this->branchScope !== null) {
            $where[] = 'branch_code = :branch';
            $params[':branch'] = $this->branchScope;
        }
        $stmt = $this->pdo->prepare('SELECT * FROM rr_npl_commitments WHERE ' . implode(' AND ', $where) . ' LIMIT 1');
        $stmt->execute($params);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$record) sendResponse(404, 'Komitmen tidak ditemukan atau bukan milik cabang Anda.');
        $formatted = $this->formatRecord($record);
        if ($simulationOnly) {
            $history = $this->pdo->prepare("SELECT from_status, to_status, action_note, actor_name, created_at
                FROM rr_npl_commitment_workflow_history WHERE commitment_id = :id ORDER BY id DESC LIMIT 1");
            $history->execute([':id' => $id]);
            $formatted['workflow_latest'] = $history->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        if ((int)($formatted['cycle_id'] ?? 0) > 0) {
            $cycle = $this->cycleById((int)$formatted['cycle_id'], (string)$formatted['period_month']);
            $formatted['cycle'] = $cycle ? $this->resolveCycleTargets($cycle, (string)$formatted['period_month'], (string)$formatted['branch_code']) : null;
        }
        sendResponse(200, 'Detail komitmen berhasil dimuat.', $formatted);
    }

    private function calculateProjection(array $base, array $inputs): array
    {
        $issues = [];
        if (($base['negative_rows'] ?? 0) > 0) $issues[] = 'Snapshot posisi mengandung saldo negatif.';
        $kyd = $base['l'] + $base['dp'] + $base['kl'] + $base['d'] + $base['m'];
        if ($kyd <= 0) $issues[] = 'KYD posisi harus lebih besar dari nol.';
        if ($base['dpd0'] > $base['l']) $issues[] = 'DPD 0 melebihi saldo L pada posisi awal.';

        $dpd0 = $base['dpd0'] + $inputs['new_credit'];
        $dpd1To30 = max(0, $base['l'] - $base['dpd0']);
        $dp = max(0, $base['dp']);
        $runoffDpd0Base = max(0, $dpd0);
        $runoffDpd1Base = max(0, $dpd1To30);
        $runoffDpBase = max(0, $dp);
        $runoffBaseTotal = $runoffDpd0Base + $runoffDpd1Base + $runoffDpBase;
        $runoffApplied = min($inputs['normal_runoff'], $runoffBaseTotal);
        $runoffRemaining = max(0, $inputs['normal_runoff'] - $runoffApplied);
        $runoffFromDpd0 = $runoffBaseTotal > 0 ? $runoffApplied * $runoffDpd0Base / $runoffBaseTotal : 0;
        $runoffFromDpd1 = $runoffBaseTotal > 0 ? $runoffApplied * $runoffDpd1Base / $runoffBaseTotal : 0;
        $runoffFromDp = $runoffApplied - $runoffFromDpd0 - $runoffFromDpd1;
        $dpd0 -= $runoffFromDpd0;
        $dpd1To30 -= $runoffFromDpd1;
        $dp -= $runoffFromDp;

        $payoffDpd0Applied = min($inputs['early_payoff_dpd0'], max(0, $dpd0));
        $payoffDpd0Remaining = max(0, $inputs['early_payoff_dpd0'] - $payoffDpd0Applied);
        $dpd0 -= $payoffDpd0Applied;
        $splitPar = static function (float $requested, float $first, float $second): array {
            $total = max(0, $first) + max(0, $second);
            $applied = min($requested, $total);
            $fromFirst = $total > 0 ? $applied * max(0, $first) / $total : 0;
            return ['first' => $fromFirst, 'second' => $applied - $fromFirst, 'applied' => $applied, 'remaining' => max(0, $requested - $applied)];
        };
        $payoffPar = $splitPar($inputs['early_payoff_par'], $dpd1To30, $dp);
        $dpd1To30 -= $payoffPar['first'];
        $dp -= $payoffPar['second'];

        $migrationDpd0ParApplied = min($inputs['migration_dpd0_par'], max(0, $dpd0));
        $migrationDpd0ParRemaining = max(0, $inputs['migration_dpd0_par'] - $migrationDpd0ParApplied);
        $dpd0 -= $migrationDpd0ParApplied;
        $dpd1To30 += $migrationDpd0ParApplied;
        $migrationDpd0NplApplied = min($inputs['migration_dpd0_npl'], max(0, $dpd0));
        $migrationDpd0NplRemaining = max(0, $inputs['migration_dpd0_npl'] - $migrationDpd0NplApplied);
        $dpd0 -= $migrationDpd0NplApplied;
        $migrationParNpl = $splitPar($inputs['migration_par_npl'], $dpd1To30, $dp);
        $dpd1To30 -= $migrationParNpl['first'];
        $dp -= $migrationParNpl['second'];
        $backToCurrent = $splitPar($inputs['back_to_current_par'], $dpd1To30, $dp);
        $dpd1To30 -= $backToCurrent['first'];
        $dp -= $backToCurrent['second'];
        $dpd0 += $backToCurrent['applied'];
        $nplInflow = $migrationDpd0NplApplied + $migrationParNpl['applied'];

        $nplBuckets = [
            'kl' => max($base['kl'], 0),
            'd' => max($base['d'], 0),
            'm' => max($base['m'], 0),
        ];
        $nplBuckets['kl'] += $nplInflow;
        $allocateNpl = static function (float $requested) use (&$nplBuckets): array {
            $remaining = $requested;
            $allocated = [];
            foreach (['kl', 'd', 'm'] as $bucket) {
                $allocated[$bucket] = min($remaining, $nplBuckets[$bucket]);
                $nplBuckets[$bucket] -= $allocated[$bucket];
                $remaining -= $allocated[$bucket];
            }
            return $allocated + ['applied' => $requested - $remaining, 'remaining' => $remaining];
        };
        $upgrade = $allocateNpl($inputs['npl_upgrade']);
        $backflow = $allocateNpl($inputs['npl_backflow']);
        $deposit = $allocateNpl($inputs['npl_deposit_partial']);
        $payoff = $allocateNpl($inputs['npl_payoff_full']);
        $ayda = $allocateNpl($inputs['npl_ayda']);
        $upgradeApplied = $upgrade['applied'];
        $backflowApplied = $backflow['applied'];
        $cashRecoveryApplied = $deposit['applied'] + $payoff['applied'];
        $nonCashRecoveryApplied = $ayda['applied'];

        $dpd0 += $upgradeApplied;
        $dp += $backflowApplied;
        $kl = $nplBuckets['kl'];
        $d = $nplBuckets['d'];
        $m = $nplBuckets['m'];
        $projectionKyd = $dpd0 + $dpd1To30 + $dp + $kl + $d + $m;
        $npl = $kl + $d + $m;

        if ($inputs['new_credit'] < 0) $issues[] = 'Realisasi kredit baru tidak boleh negatif.';
        if ($runoffRemaining > 0.01) $issues[] = 'Angsuran normal melebihi saldo DPD 0 dan PAR yang tersedia.';
        if ($payoffDpd0Remaining > 0.01) $issues[] = 'Pelunasan dipercepat DPD 0 melebihi saldo yang tersedia.';
        if ($payoffPar['remaining'] > 0.01) $issues[] = 'Pelunasan dipercepat PAR melebihi saldo yang tersedia.';
        if ($migrationDpd0ParRemaining > 0.01) $issues[] = 'Migrasi DPD 0 ke PAR melebihi saldo yang tersedia.';
        if ($migrationDpd0NplRemaining > 0.01) $issues[] = 'Migrasi DPD 0 ke NPL melebihi saldo yang tersedia.';
        if ($migrationParNpl['remaining'] > 0.01) $issues[] = 'Migrasi PAR ke NPL melebihi saldo yang tersedia.';
        if ($backToCurrent['remaining'] > 0.01) $issues[] = 'Back to current PAR melebihi saldo yang tersedia.';
        if ($upgrade['remaining'] > 0.01) $issues[] = 'Upgrade NPL melebihi saldo NPL yang tersedia.';
        if ($backflow['remaining'] > 0.01) $issues[] = 'Perbaikan NPL ke PAR melebihi saldo NPL yang tersedia.';
        if ($deposit['remaining'] > 0.01) $issues[] = 'Setoran pokok NPL melebihi saldo NPL yang tersedia.';
        if ($payoff['remaining'] > 0.01) $issues[] = 'Pelunasan penuh NPL melebihi saldo NPL yang tersedia.';
        if ($ayda['remaining'] > 0.01) $issues[] = 'AYDA / cessie / hapus buku melebihi saldo NPL yang tersedia.';
        if ($projectionKyd <= 0) $issues[] = 'KYD proyeksi harus lebih besar dari nol.';

        $rr = $projectionKyd > 0 ? $dpd0 / $projectionKyd : null;
        $nplRatio = $projectionKyd > 0 ? $npl / $projectionKyd : null;
        $targetRr = $inputs['target_rr'] / 100;
        $targetNpl = $inputs['target_npl'] / 100;
        $strategyRr = min(100, $inputs['target_rr'] + $inputs['buffer_rr']) / 100;
        $strategyNpl = max(0, $inputs['target_npl'] - $inputs['buffer_npl']) / 100;
        return [
            'balances' => [
                'dpd0' => $dpd0, 'dpd1_30' => $dpd1To30, 'l' => $dpd0 + $dpd1To30,
                'dp' => $dp, 'kl' => $kl, 'd' => $d, 'm' => $m,
                'npl' => $npl, 'kyd' => $projectionKyd,
            ],
            'ratios' => ['rr' => $rr, 'npl' => $nplRatio],
            'targets' => [
                'rr' => $inputs['target_rr'], 'npl' => $inputs['target_npl'],
                'buffer_rr' => $inputs['buffer_rr'], 'buffer_npl' => $inputs['buffer_npl'],
                'strategy_rr' => $strategyRr * 100, 'strategy_npl' => $strategyNpl * 100,
                'rr_met' => $rr !== null && $rr >= $targetRr,
                'npl_met' => $nplRatio !== null && $nplRatio <= $targetNpl,
                'dpd0_needed' => $rr === null ? null : max(0, $strategyRr * $projectionKyd - $dpd0),
                'npl_reduction_needed' => $nplRatio === null ? null : max(0, $npl - $strategyNpl * $projectionKyd),
            ],
            'applied' => [
                'new_credit' => $inputs['new_credit'],
                'normal_runoff' => $runoffApplied,
                'early_payoff_dpd0' => $payoffDpd0Applied,
                'early_payoff_par' => $payoffPar['applied'],
                'migration_dpd0_par' => $migrationDpd0ParApplied,
                'migration_dpd0_npl' => $migrationDpd0NplApplied,
                'migration_par_npl' => $migrationParNpl['applied'],
                'back_to_current_par' => $backToCurrent['applied'],
                'npl_inflow' => $nplInflow,
                'recovery_npl' => $cashRecoveryApplied + $nonCashRecoveryApplied,
                'npl_upgrade' => $upgradeApplied,
                'npl_backflow' => $backflowApplied,
                'npl_deposit_partial' => $deposit['applied'],
                'npl_payoff_full' => $payoff['applied'],
                'npl_ayda' => $nonCashRecoveryApplied,
                'flow_par' => $nplInflow,
            ],
            'issues' => array_values(array_unique($issues)),
        ];
    }

    private function normalizeInputs(array $input): array
    {
        $recoveryFields = ['npl_deposit_partial', 'npl_payoff_full', 'npl_ayda'];
        $hasRecoveryBreakdown = false;
        foreach ($recoveryFields as $field) {
            if (array_key_exists($field, $input)) {
                $hasRecoveryBreakdown = true;
                break;
            }
        }
        $legacyRecovery = filter_var($input['recovery_npl'] ?? 0, FILTER_VALIDATE_FLOAT);
        if ($legacyRecovery === false || !is_finite((float)$legacyRecovery) || $legacyRecovery < 0 || $legacyRecovery > 1000000000000000) {
            sendResponse(422, 'Nominal recovery NPL tidak valid.');
        }
        $fields = [
            'new_credit', 'normal_runoff', 'early_payoff_dpd0', 'early_payoff_par',
            'migration_dpd0_par', 'migration_dpd0_npl', 'migration_par_npl', 'back_to_current_par',
            'npl_upgrade', 'npl_backflow', ...$recoveryFields,
        ];
        $legacyFields = [
            'new_credit' => 'growth',
            'migration_dpd0_par' => 'migration',
            'migration_par_npl' => 'flow_par',
            'back_to_current_par' => 'btc',
        ];
        $values = [];
        foreach ($fields as $field) {
            // Older callers only send one recovery total, so preserve it as a partial principal deposit.
            $fallback = $field === 'npl_deposit_partial' && !$hasRecoveryBreakdown ? $legacyRecovery : 0;
            if (!array_key_exists($field, $input) && isset($legacyFields[$field]) && array_key_exists($legacyFields[$field], $input)) {
                $fallback = $input[$legacyFields[$field]];
            }
            $value = filter_var($input[$field] ?? $fallback, FILTER_VALIDATE_FLOAT);
            $minimum = $field === 'new_credit' ? -1000000000000000 : 0;
            if ($value === false || !is_finite((float)$value) || $value < $minimum || $value > 1000000000000000) {
                sendResponse(422, 'Nominal asumsi tidak valid. Realisasi kredit baru boleh negatif untuk draf lama; asumsi pergerakan lainnya harus nol atau positif.');
            }
            $values[$field] = (float)$value;
        }
        $values['recovery_npl'] = $values['npl_deposit_partial'] + $values['npl_payoff_full'] + $values['npl_ayda'];
        foreach (['target_rr' => 74.15, 'target_npl' => 14.90, 'buffer_rr' => 0, 'buffer_npl' => 0] as $field => $default) {
            $value = filter_var($input[$field] ?? $default, FILTER_VALIDATE_FLOAT);
            if ($value === false || !is_finite((float)$value) || $value < 0 || $value > 100) {
                sendResponse(422, 'Target dan buffer RR/NPL harus berada di antara 0% dan 100%.');
            }
            $values[$field] = (float)$value;
        }
        $commitmentNote = trim((string)($input['commitment_note'] ?? ''));
        if (mb_strlen($commitmentNote) > 4000) sendResponse(422, 'Rencana aksi dan komitmen maksimal 4.000 karakter.');
        $values['commitment_note'] = $commitmentNote;
        return $values;
    }

    private function formatRecord(array $record): array
    {
        foreach (['inputs_json' => 'inputs', 'closing_json' => 'closing', 'position_json' => 'position', 'projection_json' => 'projection'] as $column => $key) {
            $decoded = json_decode((string)($record[$column] ?? ''), true);
            $record[$key] = is_array($decoded) ? $decoded : [];
            unset($record[$column]);
        }
        $record['id'] = (int)$record['id'];
        $record['branch_code'] = str_pad((string)$record['branch_code'], 3, '0', STR_PAD_LEFT);
        $record['cycle_id'] = (int)($record['cycle_id'] ?? 0);
        if ($record['cycle_id'] > 0) $record['stage'] = 'siklus';
        return $record;
    }

    private function requireCycleManager(): void
    {
        if (!$this->canManageCycles) sendResponse(403, 'Akun ini tidak berhak mengelola akses input komitmen bulanan.');
    }

    private function cycleAllowsBranchInput(int $cycleId, string $branch, string $cycleStatus): bool
    {
        if ($cycleStatus === 'open') return true;
        if ($cycleStatus !== 'closed') return false;
        $access = $this->pdo->prepare("SELECT 1 FROM rr_npl_commitment_cycle_branch_access
            WHERE cycle_id = :cycle AND branch_code = :branch AND status = 'open' LIMIT 1");
        $access->execute([':cycle' => $cycleId, ':branch' => $branch]);
        return $access->fetchColumn() !== false;
    }

    private function cycleBranchStates(int $cycleId): array
    {
        $stmt = $this->pdo->prepare("SELECT k.kode_kantor AS code,
                COALESCE(k.nama_kantor, CONCAT('CABANG ', k.kode_kantor)) AS name,
                EXISTS(SELECT 1 FROM rr_npl_commitments c
                    WHERE c.period_month = (SELECT period_month FROM rr_npl_commitment_cycles WHERE id = :input_cycle)
                      AND BINARY c.branch_code = BINARY k.kode_kantor AND c.stage = 'siklus') AS has_input,
                COALESCE(a.status, 'closed') AS access_status, a.opened_at, a.opened_name
            FROM kode_kantor k
            LEFT JOIN rr_npl_commitment_cycle_branch_access a ON a.cycle_id = :access_cycle AND BINARY a.branch_code = BINARY k.kode_kantor
            WHERE k.kode_kantor BETWEEN '001' AND '028' ORDER BY CAST(k.kode_kantor AS UNSIGNED)");
        $stmt->execute([':input_cycle' => $cycleId, ':access_cycle' => $cycleId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function monthHasInput(string $period, string $branch): bool
    {
        $stmt = $this->pdo->prepare("SELECT 1 FROM rr_npl_commitments
            WHERE period_month = :period AND BINARY branch_code = BINARY :branch AND stage = 'siklus' LIMIT 1");
        $stmt->execute([':period' => $period, ':branch' => $branch]);
        return $stmt->fetchColumn() !== false;
    }

    private function validTarget($value, string $label): float
    {
        $number = filter_var($value, FILTER_VALIDATE_FLOAT);
        if ($number === false || !is_finite((float)$number) || $number < 0 || $number > 100) {
            sendResponse(422, $label . ' harus berada di antara 0% dan 100%.');
        }
        return (float)$number;
    }

    private function periodTargetForScope(string $period, string $scope): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM rr_npl_period_targets WHERE period_month = :period AND BINARY scope_code = BINARY :scope LIMIT 1');
        $stmt->execute([':period' => $period, ':scope' => strtoupper($scope)]);
        $target = $stmt->fetch(PDO::FETCH_ASSOC);
        return $target ? $this->formatPeriodTarget($target) : null;
    }

    private function periodTargetForBranch(string $period, string $branch): ?array
    {
        if ($branch !== 'ALL') {
            $branchTarget = $this->periodTargetForScope($period, $branch);
            if ($branchTarget !== null) return $branchTarget;
        }
        return $this->periodTargetForScope($period, 'ALL');
    }

    private function resolveCycleTargets(array $cycle, string $period, string $scope): array
    {
        $target = $this->periodTargetForBranch($period, $scope);
        if ($target !== null) {
            $cycle['target_rr'] = $target['target_rr'];
            $cycle['target_npl'] = $target['target_npl'];
            $cycle['buffer_rr'] = $target['buffer_rr'];
            $cycle['buffer_npl'] = $target['buffer_npl'];
            $cycle['target_source'] = 'period';
        } else {
            $cycle['buffer_rr'] = 0.0;
            $cycle['buffer_npl'] = 0.0;
            $cycle['target_source'] = 'cycle';
        }
        return $cycle;
    }

    private function formatPeriodTarget(array $target): array
    {
        $target['id'] = (int)$target['id'];
        foreach (['target_rr', 'target_npl', 'buffer_rr', 'buffer_npl'] as $field) {
            $target[$field] = (float)$target[$field];
        }
        return $target;
    }

    private function formatPeriodTargetHistory(array $item): array
    {
        $item['id'] = (int)$item['id'];
        foreach (['target_rr', 'target_npl', 'buffer_rr', 'buffer_npl'] as $field) {
            $item[$field] = (float)$item[$field];
        }
        return $item;
    }

    private function recordPeriodTargetHistory(string $period, string $scope, string $action, array $target, string $employeeId, string $employeeName): void
    {
        $latest = $this->pdo->prepare('SELECT id FROM rr_npl_period_target_history
            WHERE period_month = :period AND BINARY scope_code = BINARY :scope
            ORDER BY changed_at DESC, id DESC LIMIT 1');
        $latest->execute([':period' => $period, ':scope' => $scope]);
        $historyId = $latest->fetchColumn();
        if ($historyId !== false) {
            $overwrite = $this->pdo->prepare("UPDATE rr_npl_period_target_history
                SET action_type = :action, target_rr = :target_rr, target_npl = :target_npl,
                    buffer_rr = :buffer_rr, buffer_npl = :buffer_npl, basis_note = :basis_note,
                    changed_by = :changed_by, changed_name = :changed_name, changed_at = CURRENT_TIMESTAMP
                WHERE id = :id");
            $overwrite->execute([
                ':action' => $action, ':target_rr' => $target['target_rr'], ':target_npl' => $target['target_npl'],
                ':buffer_rr' => $target['buffer_rr'], ':buffer_npl' => $target['buffer_npl'],
                ':basis_note' => $target['basis_note'] ?? '', ':changed_by' => $employeeId,
                ':changed_name' => $employeeName, ':id' => (int)$historyId,
            ]);
            return;
        }

        $history = $this->pdo->prepare("INSERT INTO rr_npl_period_target_history
            (period_month, scope_code, action_type, target_rr, target_npl, buffer_rr, buffer_npl, basis_note, changed_by, changed_name)
            VALUES (:period, :scope, :action, :target_rr, :target_npl, :buffer_rr, :buffer_npl, :basis_note, :changed_by, :changed_name)");
        $history->execute([
            ':period' => $period, ':scope' => $scope, ':action' => $action,
            ':target_rr' => $target['target_rr'], ':target_npl' => $target['target_npl'],
            ':buffer_rr' => $target['buffer_rr'], ':buffer_npl' => $target['buffer_npl'],
            ':basis_note' => $target['basis_note'] ?? '', ':changed_by' => $employeeId, ':changed_name' => $employeeName,
        ]);
    }

    private function formatCycle(array $cycle): array
    {
        $cycle['id'] = (int)$cycle['id'];
        $cycle['cycle_no'] = (int)$cycle['cycle_no'];
        $cycle['target_rr'] = $cycle['target_rr'] === null ? null : (float)$cycle['target_rr'];
        $cycle['target_npl'] = $cycle['target_npl'] === null ? null : (float)$cycle['target_npl'];
        return $cycle;
    }

    private function cycleById(int $id, string $period): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM rr_npl_commitment_cycles WHERE id = :id AND period_month = :period LIMIT 1');
        $stmt->execute([':id' => $id, ':period' => $period]);
        $cycle = $stmt->fetch(PDO::FETCH_ASSOC);
        return $cycle ? $this->formatCycle($cycle) : null;
    }

    private function cycleForPeriod(string $period, bool $openOnly): ?array
    {
        $sql = 'SELECT * FROM rr_npl_commitment_cycles WHERE period_month = :period';
        if ($openOnly) $sql .= " AND status = 'open'";
        $stmt = $this->pdo->prepare($sql . ' ORDER BY cycle_no DESC LIMIT 1');
        $stmt->execute([':period' => $period]);
        $cycle = $stmt->fetch(PDO::FETCH_ASSOC);
        return $cycle ? $this->formatCycle($cycle) : null;
    }

    private function requestedCycle(DateTimeImmutable $period): ?array
    {
        $month = $period->format('Y-m-d');
        return $this->cycleForPeriod($month, true) ?? $this->cycleForPeriod($month, false);
    }

    private function actualDateInPeriod(string $requested, DateTimeImmutable $period, string $branch): string
    {
        $dates = $this->periodDates($period);
        $start = $period->format('Y-m-01');
        if (trim($requested) === '') {
            return $this->latestSnapshotDate($start, $dates['projection_date'], $branch)
                ?? min(date('Y-m-d'), $dates['projection_date']);
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $requested)) sendResponse(422, 'Tanggal actual tidak valid.');
        $selected = DateTimeImmutable::createFromFormat('!Y-m-d', $requested);
        $errors = DateTimeImmutable::getLastErrors();
        if (!$selected || ($errors && ($errors['warning_count'] || $errors['error_count'])) || $selected->format('Y-m-d') !== $requested) {
            sendResponse(422, 'Tanggal actual tidak valid.');
        }
        if ($selected->format('Y-m') !== $period->format('Y-m')) sendResponse(422, 'Tanggal actual harus berada di bulan yang dipilih.');
        return $requested;
    }

    private function requireInitialCommitment(string $period, string $branch, string $nominalField): void
    {
        $stmt = $this->pdo->prepare("SELECT 1 FROM rr_npl_commitments
            WHERE period_month = :period AND branch_code = :branch AND nominal_field = :nominal AND stage = 'awal' LIMIT 1");
        $stmt->execute([':period' => $period, ':branch' => $branch, ':nominal' => $nominalField]);
        if ($stmt->fetchColumn() === false) sendResponse(422, 'Buat dan simpan komitmen awal untuk cabang dan periode ini terlebih dahulu.');
    }

    private function latestSnapshotDate(string $start, string $cutoff, string $branch): ?string
    {
        $end = (new DateTimeImmutable($cutoff))->modify('+1 day')->format('Y-m-d');
        $sql = "SELECT MAX(DATE(created)) AS snapshot_date FROM nominatif
            WHERE created >= :start_date AND created < :end_date AND kode_cabang BETWEEN '001' AND '028'";
        $params = [':start_date' => $start, ':end_date' => $end];
        if ($branch !== 'ALL') { $sql .= ' AND kode_cabang = :branch'; $params[':branch'] = $branch; }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $date = $stmt->fetchColumn();
        return $date === false || $date === null ? null : (string)$date;
    }

    private function validPeriod(string $value): DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) sendResponse(422, 'Periode komitmen tidak valid.');
        return new DateTimeImmutable($value . '-01');
    }

    private function periodDates(DateTimeImmutable $period): array
    {
        $projection = $period->modify('last day of this month');
        return [
            'closing_date' => $period->modify('first day of this month')->modify('-1 day')->format('Y-m-d'),
            'projection_date' => $projection->format('Y-m-d'),
            'h3_cutoff' => $projection->modify('-3 days')->format('Y-m-d'),
        ];
    }

    private function validNominal(string $value): string
    {
        $value = strtolower(trim($value));
        if (!in_array($value, ['saldo_bank', 'baki_debet'], true)) sendResponse(422, 'Basis nominal harus Saldo Bank atau Baki Debet.');
        return $value;
    }

    private function resolveBranch(string $requested): string
    {
        if ($this->branchScope !== null) return $this->branchScope;
        $requested = strtoupper(trim($requested));
        if ($requested === '' || $requested === 'ALL') return 'ALL';
        return $this->normalizeBranch($requested);
    }

    private function assertBranchInKorwilScope(string $branch): void
    {
        if ($this->korwilScope !== null
            && ($branch < $this->korwilScope['first'] || $branch > $this->korwilScope['last'])) {
            sendResponse(403, 'Cabang berada di luar cakupan Korwil yang dipilih.');
        }
    }

    private function normalizeBranch(string $value): string
    {
        $branch = str_pad(strtoupper(trim($value)), 3, '0', STR_PAD_LEFT);
        if (!preg_match('/^0(?:0[1-9]|1[0-9]|2[0-8])$/', $branch)) sendResponse(422, 'Cabang tidak valid.');
        return $branch;
    }

    private function encodeJson(array $value): string
    {
        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
        if (!is_string($encoded)) sendResponse(500, 'Data komitmen gagal disiapkan untuk disimpan.');
        return $encoded;
    }
}
