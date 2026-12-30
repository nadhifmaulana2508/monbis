<?php

require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/MobHelper.php';
require_once __DIR__ . '/../helpers/filterHelpers.php';
require_once __DIR__ . '/../helpers/LoanInstallmentHelper.php';

class KreditController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getRealisasiKredit($input = []) {
        $closing_date = $input['closing_date'] ?? date('Y-m-d', strtotime('last day of previous month'));
        $harian_date  = $input['harian_date']  ?? date('Y-m-d');
        $kc           = $input['kode_kantor']  ?? null;
        
        if ($kc === '000' || empty($kc)) $kc = null;

        // 1. Setup Grouping & Join Table
        if ($kc) {
            $colKey     = "kode_group1"; 
            $selectName = "COALESCE(k.deskripsi_group1, CONCAT('KAS ', base.unit_key)) as nama_unit";
            $joinTable  = "LEFT JOIN kankas k ON base.unit_key = k.kode_group1";
            $filter     = "AND t.kode_cabang = '" . str_pad((string)$kc, 3, '0', STR_PAD_LEFT) . "'";
        } else {
            $colKey     = "kode_cabang";
            $selectName = "COALESCE(k.nama_kantor, CONCAT('CABANG ', base.unit_key)) as nama_unit";
            $joinTable  = "LEFT JOIN kode_kantor k ON base.unit_key = k.kode_kantor";
            $filter     = "";
        }

        // 2. Query Utama dengan Logic Simpel
        $sql = "
            SELECT 
                base.unit_key as kode_unit,
                $selectName,
                COALESCE(realiz.noa, 0) as noa_realisasi,
                COALESCE(realiz.total_plafond, 0) as total_realisasi,
                -- Formula: Run Off = Realisasi - (Saldo Akhir - Saldo Awal)
                (COALESCE(realiz.total_plafond, 0) - (COALESCE(base.akhir, 0) - COALESCE(base.awal, 0))) as total_run_off,
                (COALESCE(base.akhir, 0) - COALESCE(base.awal, 0)) as growth
            FROM (
                SELECT 
                    unit_key,
                    SUM(awal) as awal,
                    SUM(akhir) as akhir
                FROM (
                    -- Ambil Saldo Awal (Closing)
                    SELECT $colKey as unit_key, SUM(baki_debet) as awal, 0 as akhir 
                    FROM nominatif t WHERE created = :closing $filter GROUP BY 1
                    UNION ALL
                    -- Ambil Saldo Akhir (Harian)
                    SELECT $colKey as unit_key, 0 as awal, SUM(baki_debet) as akhir 
                    FROM nominatif t WHERE created = :harian $filter GROUP BY 1
                ) as tmp
                GROUP BY unit_key
            ) as base
            -- Join Data Realisasi Baru
            LEFT JOIN (
                SELECT $colKey as unit_key, COUNT(no_rekening) as noa, SUM(plafond) as total_plafond
                FROM nominatif t
                WHERE created = :harian_ref 
                AND tgl_realisasi > :closing_ref 
                AND tgl_realisasi <= :harian_ref2
                $filter
                GROUP BY 1
            ) as realiz ON base.unit_key = realiz.unit_key
            $joinTable
            ORDER BY base.unit_key ASC
        ";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':closing', $closing_date);
            $stmt->bindValue(':harian', $harian_date);
            $stmt->bindValue(':harian_ref', $harian_date);
            $stmt->bindValue(':closing_ref', $closing_date);
            $stmt->bindValue(':harian_ref2', $harian_date);

            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // 3. Hitung Grand Total
            $gt = ['noa_realisasi' => 0, 'total_realisasi' => 0, 'total_run_off' => 0, 'growth' => 0];
            foreach ($rows as $row) {
                $gt['noa_realisasi']   += (int)$row['noa_realisasi'];
                $gt['total_realisasi'] += (float)$row['total_realisasi'];
                $gt['total_run_off']   += (float)$row['total_run_off'];
                $gt['growth']          += (float)$row['growth'];
            }

            sendResponse(200, "Sukses", ['data' => $rows, 'grand_total' => $gt]);

        } catch (Exception $e) {
            sendResponse(500, "Error Database: " . $e->getMessage());
        }
    }

    /**
     * DETAIL REALISASI
     */
    public function getDetailRealisasiKredit($input = []) {
        $harian_date = $input['harian_date'] ?? date('Y-m-d');
        $awal_date   = date('Y-m-01', strtotime($harian_date));
        $kc          = $input['kode_kantor'] ?? null;
        $kankas      = $input['kode_kankas'] ?? null; 

        $where = "WHERE t1.created = :harian 
                  AND t1.tgl_realisasi BETWEEN :awal AND :akhir";
        
        $params = [
            ':harian' => $harian_date,
            ':awal'   => $awal_date,
            ':akhir'  => $harian_date
        ];

        if ($kc && $kc !== '000') {
            $where .= " AND t1.kode_cabang = :kc";
            $params[':kc'] = str_pad((string)$kc, 3, '0', STR_PAD_LEFT);
        }

        if ($kankas) {
            $where .= " AND t1.kode_group1 = :kankas";
            $params[':kankas'] = $kankas;
        }

        $sql = "SELECT 
                    t1.no_rekening,
                    t1.nama_nasabah,
                    t1.plafond,
                    t1.baki_debet,
                    t1.tgl_realisasi,
                    t1.tgl_jatuh_tempo,
                    t1.kode_cabang,
                    COALESCE(k.deskripsi_group1, t1.kode_group1) as nama_kankas,
                    COALESCE(ao.nama_ao, t1.kode_group2) as nama_ao,
                    t1.alamat
                FROM nominatif t1
                LEFT JOIN kankas k ON t1.kode_group1 = k.kode_group1
                LEFT JOIN ao_kredit ao ON t1.kode_group2 = ao.kode_group2
                $where
                ORDER BY t1.tgl_realisasi DESC, t1.no_rekening ASC";

        try {
            $stmt = $this->pdo->prepare($sql);
            foreach ($params as $k => $v) $stmt->bindValue($k, $v);
            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            sendResponse(200, "Detail Realisasi", $data);
        } catch (Exception $e) {
            sendResponse(500, "Error: " . $e->getMessage());
        }
    }

    public function getRealisasiSum($input = []) {
        // 1. Setup Input & Parsing Parameter
        $b = is_array($input) ? $input : (json_decode(file_get_contents('php://input'), true) ?: []);
        
        $closing_date = $b['closing_date'] ?? date('Y-m-d', strtotime('last day of previous month'));
        $harian_date  = $b['harian_date']  ?? date('Y-m-d');
        $kode_kantor  = $b['kode_kantor']  ?? null;
        $nominalField = strtolower(trim((string)($b['nominal_field'] ?? 'saldo_bank')));
        $nominalField = $nominalField === 'baki_debet' ? 'baki_debet' : 'saldo_bank';
        $nominalColumn = $nominalField === 'baki_debet' ? 'baki_debet' : 'saldo_bank';

        // 2. Siapkan filter terpisah untuk sumber flow dan snapshot saldo bank.
        // Placeholder harus unik karena satu query memakai dua tabel berbeda.
        $flowFilterData = buildBankFilters($b, 't');
        $flowFilterSql  = str_replace('t.kode_cabang', 't.kode_kantor', $flowFilterData['sql']);
        $flowFilterSql  = str_replace('t.kode_group1', 't.kode_group_1', $flowFilterSql);

        if (!empty($b['pusat_only']) && (string)$kode_kantor === '000') {
            $flowFilterSql .= " AND t.kode_kantor = :kode_kantor_pusat";
            $flowFilterData['params'][':kode_kantor_pusat'] = '000';
        }

        $portfolioFilterData = buildBankFilters($b, 'n');
        if (!empty($b['pusat_only']) && (string)$kode_kantor === '000') {
            $portfolioFilterData['sql'] .= " AND n.kode_cabang = :kode_kantor_pusat";
            $portfolioFilterData['params'][':kode_kantor_pusat'] = '000';
        }
        $renamePlaceholders = static function (string $sql, array $params, string $prefix): array {
            $renamedSql = preg_replace_callback(
                '/:([a-zA-Z_][a-zA-Z0-9_]*)/',
                static fn(array $match): string => ':' . $prefix . $match[1],
                $sql
            );
            $renamedParams = [];
            foreach ($params as $key => $value) {
                $renamedParams[':' . $prefix . ltrim((string)$key, ':')] = $value;
            }
            return [$renamedSql, $renamedParams];
        };

        [$flowFilterSql, $flowParams] = $renamePlaceholders(
            $flowFilterSql,
            $flowFilterData['params'],
            'flow_'
        );
        [$portfolioFilterSql, $portfolioParams] = $renamePlaceholders(
            $portfolioFilterData['sql'],
            $portfolioFilterData['params'],
            'porto_'
        );

        $paramsBind = array_merge($flowParams, $portfolioParams, [
            ':flow_closing_date' => $closing_date,
            ':flow_harian_date' => $harian_date,
            ':porto_closing_date' => $closing_date,
            ':porto_harian_date' => $harian_date,
            ':porto_closing_value' => $closing_date,
            ':porto_harian_value' => $harian_date,
        ]);

        // 3. Tentukan Mode Tampilan (Konsolidasi vs Breakdown Kankas)
        $displayMode = 'KONSOLIDASI';
        if (!empty($kode_kantor) && $kode_kantor !== '000' && $kode_kantor !== 'ALL') {
            $displayMode = 'BREAKDOWN_KANKAS';
        }

        // 4. Bangun Query Utama Secara Dinamis
        if ($displayMode === 'BREAKDOWN_KANKAS') {
            // --- MODE CABANG: Breakdown Data per Kankas ---
            // Snapshot saldo bank menjadi sumber unit utama, sehingga kankas
            // tanpa transaksi pada periode tetap muncul dengan posisi benar.
            $sql = "
                SELECT
                    movement_source.unit_key AS kode_kantor,
                    COALESCE(k.deskripsi_group1, CONCAT('KAS ', movement_source.unit_key)) AS nama_kantor,
                    SUM(movement_source.noa_realisasi) AS noa_realisasi,
                    SUM(movement_source.total_realisasi) AS total_realisasi,
                    SUM(movement_source.noa_restruck) AS noa_restruck,
                    SUM(movement_source.total_restruck) AS total_restruck,
                    SUM(movement_source.noa_pelunasan) AS noa_pelunasan,
                    SUM(movement_source.total_pelunasan) AS total_pelunasan,
                    SUM(movement_source.noa_angsuran_murni) AS noa_angsuran_murni,
                    SUM(movement_source.angsuran_murni) AS angsuran_murni,
                    SUM(movement_source.noa_run_off) AS noa_run_off,
                    SUM(movement_source.total_run_off) AS total_run_off,
                    SUM(movement_source.growth) AS growth,
                    SUM(movement_source.saldo_bank_closing) AS saldo_bank_closing,
                    SUM(movement_source.saldo_bank_actual) AS saldo_bank_actual
                FROM (
                    SELECT
                        COALESCE(NULLIF(TRIM(t.kode_group_1), ''), CONCAT(t.kode_kantor, '000')) AS unit_key,
                        COALESCE(t.noa_realisasi, 0) AS noa_realisasi,
                        COALESCE(t.realisasi, 0) AS total_realisasi,
                        COALESCE(t.noa_restrukturisasi, 0) AS noa_restruck,
                        COALESCE(t.restrukturisasi, 0) AS total_restruck,
                        COALESCE(t.noa_pelunasan, 0) AS noa_pelunasan,
                        COALESCE(t.pelunasan, 0) AS total_pelunasan,
                        COALESCE(t.noa_angsuran, 0) - COALESCE(t.noa_pelunasan, 0) AS noa_angsuran_murni,
                        COALESCE(t.angsuran, 0) - COALESCE(t.pelunasan, 0) AS angsuran_murni,
                        COALESCE(t.noa_angsuran, 0) AS noa_run_off,
                        COALESCE(t.angsuran, 0) AS total_run_off,
                        COALESCE(t.realisasi, 0) + COALESCE(t.restrukturisasi, 0) - COALESCE(t.angsuran, 0) AS growth,
                        0 AS saldo_bank_closing,
                        0 AS saldo_bank_actual
                    FROM summary_kredit_harian_update t
                    WHERE t.created > :flow_closing_date
                      AND t.created <= :flow_harian_date
                      {$flowFilterSql}

                    UNION ALL

                    SELECT
                        COALESCE(NULLIF(TRIM(n.kode_group1), ''), CONCAT(n.kode_cabang, '000')) AS unit_key,
                        0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0,
                        CASE WHEN n.created = :porto_closing_value THEN COALESCE(n.{$nominalColumn}, 0) ELSE 0 END,
                        CASE WHEN n.created = :porto_harian_value THEN COALESCE(n.{$nominalColumn}, 0) ELSE 0 END
                    FROM nominatif n
                    WHERE n.created IN (:porto_closing_date, :porto_harian_date)
                      {$portfolioFilterSql}
                ) AS movement_source
                LEFT JOIN kankas k ON k.kode_group1 = movement_source.unit_key
                GROUP BY movement_source.unit_key, k.deskripsi_group1
                ORDER BY movement_source.unit_key ASC
            ";
        } else {
            // --- MODE KONSOLIDASI: Breakdown Data per Cabang ---
            // Jangan mulai dari tabel flow saja; jika sebuah cabang tidak
            // punya transaksi, saldo bank-nya tetap wajib masuk rekap.
            $sql = "
                SELECT
                    movement_source.unit_key AS kode_kantor,
                    COALESCE(k.nama_kantor, CONCAT('CABANG ', movement_source.unit_key)) AS nama_kantor,
                    SUM(movement_source.noa_realisasi) AS noa_realisasi,
                    SUM(movement_source.total_realisasi) AS total_realisasi,
                    SUM(movement_source.noa_restruck) AS noa_restruck,
                    SUM(movement_source.total_restruck) AS total_restruck,
                    SUM(movement_source.noa_pelunasan) AS noa_pelunasan,
                    SUM(movement_source.total_pelunasan) AS total_pelunasan,
                    SUM(movement_source.noa_angsuran_murni) AS noa_angsuran_murni,
                    SUM(movement_source.angsuran_murni) AS angsuran_murni,
                    SUM(movement_source.noa_run_off) AS noa_run_off,
                    SUM(movement_source.total_run_off) AS total_run_off,
                    SUM(movement_source.growth) AS growth,
                    SUM(movement_source.saldo_bank_closing) AS saldo_bank_closing,
                    SUM(movement_source.saldo_bank_actual) AS saldo_bank_actual
                FROM (
                    SELECT
                        t.kode_kantor AS unit_key,
                        COALESCE(t.noa_realisasi, 0) AS noa_realisasi,
                        COALESCE(t.realisasi, 0) AS total_realisasi,
                        COALESCE(t.noa_restrukturisasi, 0) AS noa_restruck,
                        COALESCE(t.restrukturisasi, 0) AS total_restruck,
                        COALESCE(t.noa_pelunasan, 0) AS noa_pelunasan,
                        COALESCE(t.pelunasan, 0) AS total_pelunasan,
                        COALESCE(t.noa_angsuran, 0) - COALESCE(t.noa_pelunasan, 0) AS noa_angsuran_murni,
                        COALESCE(t.angsuran, 0) - COALESCE(t.pelunasan, 0) AS angsuran_murni,
                        COALESCE(t.noa_angsuran, 0) AS noa_run_off,
                        COALESCE(t.angsuran, 0) AS total_run_off,
                        COALESCE(t.realisasi, 0) + COALESCE(t.restrukturisasi, 0) - COALESCE(t.angsuran, 0) AS growth,
                        0 AS saldo_bank_closing,
                        0 AS saldo_bank_actual
                    FROM summary_kredit_harian_update t
                    WHERE t.created > :flow_closing_date
                      AND t.created <= :flow_harian_date
                      {$flowFilterSql}

                    UNION ALL

                    SELECT
                        n.kode_cabang AS unit_key,
                        0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0,
                        CASE WHEN n.created = :porto_closing_value THEN COALESCE(n.{$nominalColumn}, 0) ELSE 0 END,
                        CASE WHEN n.created = :porto_harian_value THEN COALESCE(n.{$nominalColumn}, 0) ELSE 0 END
                    FROM nominatif n
                    WHERE n.created IN (:porto_closing_date, :porto_harian_date)
                      {$portfolioFilterSql}
                ) AS movement_source
                LEFT JOIN kode_kantor k ON k.kode_kantor = movement_source.unit_key
                GROUP BY movement_source.unit_key, k.nama_kantor
                ORDER BY movement_source.unit_key ASC
            ";
        }

        try {
            $stmt = $this->pdo->prepare($sql);
            
            // Eksekusi Bind Parameter Dinamis
            foreach ($paramsBind as $key => $val) {
                $stmt->bindValue($key, $val);
            }
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Untuk basis saldo bank, posisi dan pergerakan berasal dari
            // perbandingan snapshot nominatif closing dan actual.
            $saldoBankRealisasiByUnit = [];
            $saldoBankSnapshotMovementByUnit = [];
            $saldoBankTopupByUnit = [];
            if ($nominalField === 'saldo_bank') {
                $topupFilterData = buildBankFilters($b, 'topup');
                $topupFilterSql = str_replace('topup.kode_cabang', 'topup.kode_kantor', $topupFilterData['sql']);
                $topupFilterSql = str_replace(
                    'topup.kode_group1 = :kankas',
                    "COALESCE(NULLIF(TRIM(topup.kode_group1), ''), CONCAT(topup.kode_kantor, '000')) = :kankas",
                    $topupFilterSql
                );
                if (!empty($b['pusat_only']) && (string)$kode_kantor === '000') {
                    $topupFilterSql .= ' AND topup.kode_kantor = :topup_pusat';
                    $topupFilterData['params'][':topup_pusat'] = '000';
                }

                $topupUnitSql = $displayMode === 'BREAKDOWN_KANKAS'
                    ? "COALESCE(NULLIF(TRIM(topup.kode_group1), ''), CONCAT(topup.kode_kantor, '000'))"
                    : 'topup.kode_kantor';
                $topupSql = "
                    SELECT {$topupUnitSql} AS unit_key,
                           COUNT(DISTINCT topup.no_rekening) AS noa_topup,
                           COALESCE(SUM(topup.realisasi_pokok), 0) AS total_topup
                    FROM update_realisasi_kredit topup
                    WHERE topup.tanggal_realisasi > :topup_closing
                      AND topup.tanggal_realisasi <= :topup_harian
                      AND LPAD(TRIM(CAST(topup.kode_trans AS CHAR)), 3, '0') = '080'
                      {$topupFilterSql}
                    GROUP BY unit_key
                ";
                $topupStmt = $this->pdo->prepare($topupSql);
                foreach (array_merge($topupFilterData['params'], [
                    ':topup_closing' => $closing_date,
                    ':topup_harian' => $harian_date,
                ]) as $key => $value) {
                    $topupStmt->bindValue($key, $value);
                }
                $topupStmt->execute();
                foreach ($topupStmt->fetchAll(PDO::FETCH_ASSOC) as $topupRow) {
                    $saldoBankTopupByUnit[(string)$topupRow['unit_key']] = [
                        'noa' => (int)$topupRow['noa_topup'],
                        'nominal' => (float)$topupRow['total_topup'],
                    ];
                }

                $realisasiSql = "
                    SELECT n.kode_cabang, n.kode_group1,
                           COUNT(DISTINCT n.no_rekening) AS noa_realisasi,
                           SUM(COALESCE(n.jml_pinjaman, 0)) AS nominal_realisasi
                    FROM nominatif n
                    WHERE n.created = :realisasi_snapshot_date
                      AND STR_TO_DATE(REPLACE(CAST(n.tgl_realisasi AS CHAR), '-', ''), '%Y%m%d')
                          > STR_TO_DATE(:realisasi_closing_date, '%Y-%m-%d')
                      AND STR_TO_DATE(REPLACE(CAST(n.tgl_realisasi AS CHAR), '-', ''), '%Y%m%d')
                          <= STR_TO_DATE(:realisasi_harian_date, '%Y-%m-%d')
                      {$portfolioFilterSql}
                      AND TRIM(COALESCE(n.no_rekening, '')) <> ''
                    GROUP BY n.kode_cabang, n.kode_group1
                ";
                $realisasiStmt = $this->pdo->prepare($realisasiSql);
                foreach (array_merge($portfolioParams, [
                    ':realisasi_snapshot_date' => $harian_date,
                    ':realisasi_closing_date' => $closing_date,
                    ':realisasi_harian_date' => $harian_date,
                ]) as $key => $value) {
                    $realisasiStmt->bindValue($key, $value);
                }
                $realisasiStmt->execute();

                $getUnitKey = static function (array $snapshot) use ($displayMode): string {
                    $branch = (string)($snapshot['kode_cabang'] ?? '');
                    if ($displayMode === 'BREAKDOWN_KANKAS') {
                        $group = trim((string)($snapshot['kode_group1'] ?? ''));
                        return $group !== '' ? $group : $branch . '000';
                    }
                    return $branch;
                };

                foreach ($realisasiStmt->fetchAll(PDO::FETCH_ASSOC) as $realisasiRow) {
                    $unitKey = $getUnitKey($realisasiRow);
                    if (!isset($saldoBankRealisasiByUnit[$unitKey])) {
                        $saldoBankRealisasiByUnit[$unitKey] = ['noa' => 0, 'nominal' => 0.0];
                    }
                    $saldoBankRealisasiByUnit[$unitKey]['noa'] += (int)$realisasiRow['noa_realisasi'];
                    $saldoBankRealisasiByUnit[$unitKey]['nominal'] += (float)$realisasiRow['nominal_realisasi'];
                }

                $closingSnapshotFilter = buildBankFilters($b, 'c');
                $actualSnapshotFilter = buildBankFilters($b, 'a');
                [$closingSnapshotFilterSql, $closingSnapshotParams] = $renamePlaceholders(
                    $closingSnapshotFilter['sql'],
                    $closingSnapshotFilter['params'],
                    'move_close_'
                );
                [$actualSnapshotFilterSql, $actualSnapshotParams] = $renamePlaceholders(
                    $actualSnapshotFilter['sql'],
                    $actualSnapshotFilter['params'],
                    'move_actual_'
                );

                if (!empty($b['pusat_only']) && (string)$kode_kantor === '000') {
                    $closingSnapshotFilterSql .= ' AND c.kode_cabang = :move_close_pusat';
                    $actualSnapshotFilterSql .= ' AND a.kode_cabang = :move_actual_pusat';
                    $closingSnapshotParams[':move_close_pusat'] = '000';
                    $actualSnapshotParams[':move_actual_pusat'] = '000';
                }

                $closingUnitSql = $displayMode === 'BREAKDOWN_KANKAS'
                    ? "COALESCE(NULLIF(TRIM(c.kode_group1), ''), CONCAT(c.kode_cabang, '000'))"
                    : 'c.kode_cabang';
                $actualUnitSql = $displayMode === 'BREAKDOWN_KANKAS'
                    ? "COALESCE(NULLIF(TRIM(a.kode_group1), ''), CONCAT(a.kode_cabang, '000'))"
                    : 'a.kode_cabang';
                $snapshotMovementSql = "
                    SELECT
                        CASE WHEN a.no_rekening IS NULL THEN {$closingUnitSql} ELSE {$actualUnitSql} END AS unit_key,
                        SUM(CASE WHEN a.no_rekening IS NULL THEN 1 ELSE 0 END) AS noa_pelunasan,
                        SUM(CASE WHEN a.no_rekening IS NULL THEN COALESCE(c.saldo_bank, 0) ELSE 0 END) AS pelunasan,
                        SUM(CASE
                            WHEN a.no_rekening IS NOT NULL
                             AND COALESCE(c.saldo_bank, 0) <> COALESCE(a.saldo_bank, 0)
                            THEN 1 ELSE 0
                        END) AS noa_angsuran,
                        SUM(CASE
                            WHEN a.no_rekening IS NOT NULL
                             AND COALESCE(c.saldo_bank, 0) <> COALESCE(a.saldo_bank, 0)
                            THEN COALESCE(c.saldo_bank, 0) - COALESCE(a.saldo_bank, 0)
                            ELSE 0
                        END) AS angsuran
                    FROM nominatif c
                    LEFT JOIN nominatif a
                        ON a.no_rekening = c.no_rekening
                       AND a.created = :move_actual_date
                       {$actualSnapshotFilterSql}
                    WHERE c.created = :move_closing_date
                      {$closingSnapshotFilterSql}
                      AND TRIM(COALESCE(c.no_rekening, '')) <> ''
                    GROUP BY unit_key
                ";
                $snapshotMovementStmt = $this->pdo->prepare($snapshotMovementSql);
                foreach (array_merge(
                    $closingSnapshotParams,
                    $actualSnapshotParams,
                    [':move_closing_date' => $closing_date, ':move_actual_date' => $harian_date]
                ) as $key => $value) {
                    $snapshotMovementStmt->bindValue($key, $value);
                }
                $snapshotMovementStmt->execute();

                foreach ($snapshotMovementStmt->fetchAll(PDO::FETCH_ASSOC) as $movement) {
                    $saldoBankSnapshotMovementByUnit[(string)$movement['unit_key']] = [
                        'noa_pelunasan' => (int)$movement['noa_pelunasan'],
                        'pelunasan' => (float)$movement['pelunasan'],
                        'noa_angsuran' => (int)$movement['noa_angsuran'],
                        'angsuran' => (float)$movement['angsuran'],
                    ];
                }
            }

            // 5. Setup & Kalkulasi Grand Total
            $grandTotal = [
                'kode_kantor'     => '', 
                'nama_kantor'     => 'TOTAL KONSOLIDASI',
                'noa_realisasi'   => 0, 
                'total_realisasi' => 0,
                'noa_restruck'    => 0,
                'total_restruck'  => 0,
                'noa_pelunasan'   => 0,
                'pelunasan'       => 0,
                'noa_angsuran_murni' => 0,
                'angsuran_murni'  => 0,
                'noa_run_off'     => 0,
                'total_run_off'   => 0, 
                'growth'          => 0,
                'saldo_bank_closing' => 0,
                'saldo_bank_actual'  => 0,
                'nominal_closing' => 0,
                'nominal_actual'  => 0,
                'portofolio_closing' => 0,
                'portofolio_harian'  => 0
            ];

            $cleanedRows = [];

            foreach ($rows as $row) {
                $noa_real       = (int) $row['noa_realisasi'];
                $tot_real       = (float) $row['total_realisasi'];
                $noa_res        = (int) $row['noa_restruck'];
                $tot_res        = (float) $row['total_restruck'];
                $runoffRestruck = $tot_res;
                if ($nominalField === 'saldo_bank') {
                    $saldoBankRealisasi = $saldoBankRealisasiByUnit[(string)$row['kode_kantor']] ?? [];
                    $saldoBankMovements = $saldoBankSnapshotMovementByUnit[(string)$row['kode_kantor']] ?? [];
                    $saldoBankTopup = $saldoBankTopupByUnit[(string)$row['kode_kantor']] ?? [];
                    $noa_real = (int)($saldoBankRealisasi['noa'] ?? 0);
                    $tot_real = (float)($saldoBankRealisasi['nominal'] ?? 0);
                    $row['noa_pelunasan'] = (int)($saldoBankMovements['noa_pelunasan'] ?? 0);
                    $row['total_pelunasan'] = (float)($saldoBankMovements['pelunasan'] ?? 0);
                    $row['noa_angsuran_murni'] = (int)($saldoBankMovements['noa_angsuran'] ?? 0);
                    $row['angsuran_murni'] = (float)($saldoBankMovements['angsuran'] ?? 0);
                    $noa_res += (int)($saldoBankTopup['noa'] ?? 0);
                    $tot_res += (float)($saldoBankTopup['nominal'] ?? 0);
                }
                $noa_lunas      = (int) $row['noa_pelunasan'];
                $pelunasan      = (float) $row['total_pelunasan']; 
                $noa_angsuran   = max(0, (int) $row['noa_angsuran_murni']);
                $angsuran_murni = (float) $row['angsuran_murni']; 
                $noa_run_off    = (int) $row['noa_run_off'];
                $tot_run        = (float) $row['total_run_off'];
                $saldoClosing   = (float) $row['saldo_bank_closing'];
                $saldoActual    = (float) $row['saldo_bank_actual'];
                // Saldo Bank mengikuti growth portofolio snapshot seperti menu
                // Migrasi Kolektibilitas: posisi actual dikurangi posisi closing.
                // Baki Debet tetap mempertahankan growth berbasis summary flow.
                $growth         = $nominalField === 'saldo_bank'
                    ? $saldoActual - $saldoClosing
                    : (float) $row['growth'];
                if ($nominalField === 'saldo_bank') {
                    // Run Off Saldo Bank mengikuti komponen nominatif, dengan
                    // nilai restruck summary sebagai faktor pengurang.
                    $tot_run = $pelunasan + $angsuran_murni - $runoffRestruck;
                    $noa_run_off = $noa_lunas + $noa_angsuran;
                }

                $cleanedRows[] = [
                    'kode_kantor'     => $row['kode_kantor'],
                    'kode_kankas'     => $displayMode === 'BREAKDOWN_KANKAS' ? (string)$row['kode_kantor'] : null,
                    'nama_kantor'     => str_replace('Kc. ', '', $row['nama_kantor']),
                    'noa_realisasi'   => $noa_real,
                    'total_realisasi' => $tot_real,
                    'noa_restruck'    => $noa_res,
                    'total_restruck'  => $tot_res,
                    'noa_pelunasan'   => $noa_lunas,
                    'pelunasan'       => $pelunasan,
                    'noa_angsuran_murni' => $noa_angsuran,
                    'angsuran_murni'  => $angsuran_murni,
                    'noa_run_off'     => $noa_run_off,
                    'total_run_off'   => $tot_run,
                    'growth'          => $growth,
                    'saldo_bank_closing' => $saldoClosing,
                    'saldo_bank_actual'  => $saldoActual,
                    'nominal_closing' => $saldoClosing,
                    'nominal_actual'  => $saldoActual,
                    // Alias lama agar consumer lain tidak langsung rusak.
                    'portofolio_closing' => $saldoClosing,
                    'portofolio_harian'  => $saldoActual
                ];

                $grandTotal['noa_realisasi']   += $noa_real;
                $grandTotal['total_realisasi'] += $tot_real;
                $grandTotal['noa_restruck']    += $noa_res;
                $grandTotal['total_restruck']  += $tot_res;
                $grandTotal['noa_pelunasan']   += $noa_lunas;
                $grandTotal['pelunasan']       += $pelunasan;
                $grandTotal['noa_angsuran_murni'] += $noa_angsuran;
                $grandTotal['angsuran_murni']  += $angsuran_murni;
                $grandTotal['noa_run_off']     += $noa_run_off;
                $grandTotal['total_run_off']   += $tot_run;
                $grandTotal['growth']          += $growth;
                $grandTotal['saldo_bank_closing'] += $saldoClosing;
                $grandTotal['saldo_bank_actual']  += $saldoActual;
                $grandTotal['nominal_closing'] += $saldoClosing;
                $grandTotal['nominal_actual']  += $saldoActual;
                $grandTotal['portofolio_closing'] += $saldoClosing;
                $grandTotal['portofolio_harian']  += $saldoActual;
            }

            sendResponse(200, "Sukses Realisasi & Growth ($displayMode)", [
                'meta' => [
                    'mode'    => $displayMode,
                    'closing' => $closing_date,
                    'harian'  => $harian_date,
                    'nominal_field' => $nominalField
                ],
                'data'        => $cleanedRows,
                'grand_total' => $grandTotal
            ]);

        } catch (Exception $e) {
            error_log("Error getRealisasiSum: " . $e->getMessage());
            sendResponse(500, "Error DB: " . $e->getMessage());
        }
    }


    public function getDetailRealisasiUpdate($input = []) {
        $b = is_array($input) ? $input : (json_decode(file_get_contents('php://input'), true) ?: []);

        // 1. Ambil Parameter Dasar
        $closing_date = $b['closing_date'] ?? date('Y-m-d', strtotime('last day of previous month'));
        $harian_date  = $b['harian_date']  ?? date('Y-m-d');
        $kode_trans   = $b['kode_trans']   ?? null; // 110 = Baru, 109 = Restruck
        $page   = isset($b['page']) ? max(1, (int)$b['page']) : 1;
        $limit  = isset($b['limit']) ? max(1, (int)$b['limit']) : 20;
        $offset = ($page - 1) * $limit;

        // kode_group2 pada data rekening bisa berisi kode AO atau id_peg.
        // Satukan keduanya sebagai key lookup supaya join tidak menggandakan detail.
        $aoMasterSql = "(
            SELECT ao_names.kode_kantor, ao_names.ao_key, MAX(ao_names.nama_ao) AS nama_ao
            FROM (
                SELECT LPAD(CAST(ao.kode_kantor AS CHAR), 3, '0') AS kode_kantor,
                       NULLIF(TRIM(CAST(ao.kode_group2 AS CHAR)), '') AS ao_key,
                       NULLIF(TRIM(ao.nama_ao), '') AS nama_ao
                FROM ao_kredit ao
                WHERE NULLIF(TRIM(CAST(ao.kode_group2 AS CHAR)), '') IS NOT NULL
                UNION ALL
                SELECT LPAD(CAST(ao.kode_kantor AS CHAR), 3, '0') AS kode_kantor,
                       NULLIF(TRIM(CAST(ao.id_peg AS CHAR)), '') AS ao_key,
                       NULLIF(TRIM(ao.nama_ao), '') AS nama_ao
                FROM ao_kredit ao
                WHERE NULLIF(TRIM(CAST(ao.id_peg AS CHAR)), '') IS NOT NULL
            ) ao_names
            GROUP BY ao_names.kode_kantor, ao_names.ao_key
        ) ao";

        if (strtolower(trim((string)($b['nominal_field'] ?? ''))) === 'saldo_bank' && (string)$kode_trans === '110') {
            $filterData = buildBankFilters($b, 'n');
            $filterSql = str_replace(
                'n.kode_group1 = :kankas',
                "COALESCE(NULLIF(TRIM(n.kode_group1), ''), CONCAT(n.kode_cabang, '000')) = :kankas",
                $filterData['sql']
            );
            $paramsBind = $filterData['params'];
            if (!empty($b['pusat_only']) && (string)($b['kode_kantor'] ?? '') === '000') {
                $filterSql .= ' AND n.kode_cabang = :kode_kantor_pusat';
                $paramsBind[':kode_kantor_pusat'] = '000';
            }
            $paramsBind[':snapshot_date'] = $harian_date;
            $paramsBind[':closing_date'] = $closing_date;
            $paramsBind[':harian_date'] = $harian_date;

            $where = "WHERE n.created = :snapshot_date
                      AND STR_TO_DATE(REPLACE(CAST(n.tgl_realisasi AS CHAR), '-', ''), '%Y%m%d')
                          > STR_TO_DATE(:closing_date, '%Y-%m-%d')
                      AND STR_TO_DATE(REPLACE(CAST(n.tgl_realisasi AS CHAR), '-', ''), '%Y%m%d')
                          <= STR_TO_DATE(:harian_date, '%Y-%m-%d')
                      AND TRIM(COALESCE(n.no_rekening, '')) <> '' {$filterSql}";

            try {
                $countStmt = $this->pdo->prepare("SELECT COUNT(DISTINCT n.no_rekening) FROM nominatif n {$where}");
                foreach ($paramsBind as $key => $value) $countStmt->bindValue($key, $value);
                $countStmt->execute();
                $total_records = (int)$countStmt->fetchColumn();

                $detailSql = "
                    SELECT n.no_rekening, n.nama_nasabah,
                           n.jml_pinjaman AS plafond, n.baki_debet,
                           n.tgl_realisasi, n.tgl_jatuh_tempo,
                           n.kode_cabang AS kode_cabang, 110 AS kode_trans,
                           COALESCE(k.deskripsi_group1, COALESCE(NULLIF(TRIM(n.kode_group1), ''), CONCAT(n.kode_cabang, '000'))) AS nama_kankas,
                           COALESCE(NULLIF(TRIM(ao.nama_ao), ''), '-') AS nama_ao,
                           n.alamat
                    FROM nominatif n
                    LEFT JOIN kankas k ON k.kode_group1 = COALESCE(NULLIF(TRIM(n.kode_group1), ''), CONCAT(n.kode_cabang, '000'))
                    LEFT JOIN {$aoMasterSql}
                        ON ao.kode_kantor = LPAD(CAST(n.kode_cabang AS CHAR), 3, '0')
                        AND ao.ao_key = NULLIF(TRIM(CAST(n.kode_group2 AS CHAR)), '')
                    {$where}
                    ORDER BY n.tgl_realisasi DESC, n.no_rekening ASC
                    LIMIT :limit OFFSET :offset
                ";
                $detailStmt = $this->pdo->prepare($detailSql);
                foreach ($paramsBind as $key => $value) $detailStmt->bindValue($key, $value);
                $detailStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
                $detailStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
                $detailStmt->execute();
                $data = $detailStmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($data as &$row) {
                    $row['plafond'] = (float)$row['plafond'];
                    $row['baki_debet'] = (float)$row['baki_debet'];
                }
                unset($row);

                sendResponse(200, 'Detail Realisasi Nominatif Sukses', [
                    'total_records' => $total_records,
                    'total_pages' => (int)ceil($total_records / $limit),
                    'current_page' => $page,
                    'data' => $data
                ]);
                return;
            } catch (Exception $e) {
                error_log('Error getDetailRealisasiNominatif: ' . $e->getMessage());
                sendResponse(500, 'Error DB: ' . $e->getMessage());
                return;
            }
        }

        // 2. Panggil Helper Filter (Prefix 't1')
        $filterData = buildBankFilters($b, 't1');
        $filterSql  = $filterData['sql'];
        
        // Penyesuaian nama kolom khusus tabel update_realisasi_kredit
        $filterSql  = str_replace('t1.kode_cabang', 't1.kode_kantor', $filterSql);
        // Samakan dengan grouping rekap: kankas kosong memakai kode fallback
        // {kode_cabang}000 sehingga detail tetap menemukan transaksinya.
        $filterSql  = str_replace(
            't1.kode_group1 = :kankas',
            "COALESCE(NULLIF(TRIM(t1.kode_group1), ''), CONCAT(t1.kode_kantor, '000')) = :kankas",
            $filterSql
        );
        $paramsBind = $filterData['params'];
        if (!empty($b['pusat_only']) && (string)($b['kode_kantor'] ?? '') === '000') {
            $filterSql .= " AND t1.kode_kantor = :kode_kantor_pusat";
            $paramsBind[':kode_kantor_pusat'] = '000';
        }

        // 3. Base Where Clause untuk range tanggal
        $where = "WHERE t1.tanggal_realisasi > :closing AND t1.tanggal_realisasi <= :harian";
        $paramsBind[':closing'] = $closing_date;
        $paramsBind[':harian']  = $harian_date;

        // Detail realisasi menampilkan transaksi kredit baru (110) dan top up (080).
        // Kode dinormalisasi karena di sebagian sumber nilainya tersimpan sebagai 80,
        // sementara sumber lain menyimpannya sebagai string "080".
        $kodeTransFilter = trim((string)$kode_trans);
        if ($kodeTransFilter !== '') {
            if ($kodeTransFilter === '110') {
                $where .= " AND LPAD(TRIM(CAST(t1.kode_trans AS CHAR)), 3, '0') IN ('110', '080')";
            } elseif (
                $kodeTransFilter === '109'
                && strtolower(trim((string)($b['nominal_field'] ?? ''))) === 'saldo_bank'
            ) {
                $where .= " AND LPAD(TRIM(CAST(t1.kode_trans AS CHAR)), 3, '0') IN ('109', '080')";
            } else {
                $where .= " AND LPAD(TRIM(CAST(t1.kode_trans AS CHAR)), 3, '0') = :kode_trans";
                $paramsBind[':kode_trans'] = str_pad($kodeTransFilter, 3, '0', STR_PAD_LEFT);
            }
        }

        try {
            // 4. Hitung Total Records untuk Pagination
            $sqlCount = "SELECT COUNT(*) FROM update_realisasi_kredit t1 $where {$filterSql}";
            $stmtCount = $this->pdo->prepare($sqlCount);
            foreach ($paramsBind as $k => $v) { $stmtCount->bindValue($k, $v); }
            $stmtCount->execute();
            $total_records = $stmtCount->fetchColumn();

            // 5. Query Utama Detail (Dengan handling Kankas Kosong)
            $sql = "
                SELECT 
                    t1.no_rekening,
                    t1.nama_nasabah,
                    t1.realisasi_pokok AS plafond,
                    t1.realisasi_pokok AS baki_debet,
                    CASE WHEN n_actual.no_rekening IS NULL THEN 1 ELSE 0 END AS is_lunas_actual,
                    t1.tanggal_realisasi AS tgl_realisasi,
                    NULL AS tgl_jatuh_tempo, 
                    t1.kode_kantor AS kode_cabang,
                    t1.kode_trans,
                    
                    COALESCE(k.deskripsi_group1, COALESCE(NULLIF(t1.kode_group1, ''), CONCAT(t1.kode_kantor, '000'))) AS nama_kankas,
                    COALESCE(NULLIF(TRIM(ao.nama_ao), ''), '-') AS nama_ao,
                    t1.alamat
                FROM update_realisasi_kredit t1
                LEFT JOIN (
                    SELECT DISTINCT no_rekening
                    FROM nominatif
                    WHERE created = :actual_snapshot_date
                ) n_actual ON n_actual.no_rekening = t1.no_rekening
                LEFT JOIN kankas k ON k.kode_group1 = COALESCE(NULLIF(t1.kode_group1, ''), CONCAT(t1.kode_kantor, '000'))
                LEFT JOIN {$aoMasterSql}
                    ON ao.kode_kantor = LPAD(CAST(t1.kode_kantor AS CHAR), 3, '0')
                    AND ao.ao_key = NULLIF(TRIM(CAST(t1.kode_group2 AS CHAR)), '')
                $where
                {$filterSql}
                ORDER BY t1.tanggal_realisasi DESC, t1.no_rekening ASC
                LIMIT :limit OFFSET :offset
            ";

            $stmt = $this->pdo->prepare($sql);
            $detailParamsBind = $paramsBind;
            $detailParamsBind[':actual_snapshot_date'] = $harian_date;
            
            // Bind Semua Parameter
            foreach ($detailParamsBind as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            
            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Tipe data casting nominal
            foreach ($data as &$row) {
                $row['plafond']    = (float) $row['plafond'];
                $row['baki_debet'] = (float) $row['baki_debet'];
                $row['is_lunas_actual'] = (bool) $row['is_lunas_actual'];
            }
            unset($row);

            sendResponse(200, "Detail Realisasi Update Sukses", [
                'total_records' => $total_records,
                'total_pages'   => ceil($total_records / $limit),
                'current_page'  => $page,
                'data'          => $data
            ]);

        } catch (Exception $e) {
            error_log("Error getDetailRealisasiUpdate: " . $e->getMessage());
            sendResponse(500, "Error DB: " . $e->getMessage());
        }
    }


    // ===================================================================
    // 1. FUNGSI UNTUK MENDAPATKAN LIST PROMO (Untuk Dropdown FE)
    // ===================================================================
    public function getListPromo() {
        // Ambil data promo unik yang pernah terpakai di tabel realisasi
        // (Bisa juga di-JOIN ke tabel master promo jika ada)
        $sql = "SELECT DISTINCT kode_promo 
                FROM update_realisasi_kredit 
                WHERE kode_promo IS NOT NULL AND kode_promo != ''
                ORDER BY kode_promo ASC";
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            sendResponse(200, "List Promo", $data);
        } catch (Exception $e) {
            sendResponse(500, "Error: " . $e->getMessage());
        }
    }

    // ===================================================================
    // 2. FUNGSI REKAP PROMO (Dengan Filter Tanggal)
    // ===================================================================
    public function getRekapPromo($input = []) {
        $closing_date = $input['closing_date'] ?? date('Y-m-d', strtotime('last day of previous month'));
        $harian_date  = $input['harian_date']  ?? date('Y-m-d');
        $kode_promo   = $input['kode_promo'] ?? '';
        $kc           = $input['kode_kantor'] ?? null;
        
        if ($kc === '000' || $kc === '') $kc = null;

        // Wajib filter tanggal dan pastikan kode_promo tidak kosong
        $filterClause = "WHERE t.kode_promo IS NOT NULL AND t.kode_promo != '' 
                         AND t.tanggal_realisasi > :closing_date 
                         AND t.tanggal_realisasi <= :harian_date";
        
        $params = [
            ':closing_date' => $closing_date,
            ':harian_date'  => $harian_date
        ];

        if (!empty($kode_promo)) {
            $filterClause .= " AND t.kode_promo = :promo";
            $params[':promo'] = $kode_promo;
        }

        if ($kc) {
            $filterClause .= " AND t.kode_kantor = :kc";
            $params[':kc'] = str_pad((string)$kc, 3, '0', STR_PAD_LEFT);
        }

        $sql = "
            SELECT 
                t.kode_kantor,
                COALESCE(k.nama_kantor, CONCAT('CABANG ', t.kode_kantor)) AS nama_kantor,
                COUNT(DISTINCT t.no_rekening) AS noa,
                SUM(COALESCE(t.realisasi_pokok, 0)) AS nominal
            FROM update_realisasi_kredit t
            LEFT JOIN kode_kantor k ON t.kode_kantor = k.kode_kantor
            $filterClause
            GROUP BY t.kode_kantor, k.nama_kantor
            ORDER BY t.kode_kantor ASC
        ";

        try {
            $stmt = $this->pdo->prepare($sql);
            foreach ($params as $key => $val) {
                $stmt->bindValue($key, $val);
            }
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $grandTotal = [
                'kode_kantor' => '', 
                'nama_kantor' => 'TOTAL KONSOLIDASI',
                'noa'         => 0, 
                'nominal'     => 0
            ];

            $cleanedRows = [];
            foreach ($rows as $row) {
                $noa = (int) $row['noa'];
                $nom = (float) $row['nominal'];

                $cleanedRows[] = [
                    'kode_kantor' => $row['kode_kantor'],
                    'nama_kantor' => $row['nama_kantor'],
                    'noa'         => $noa,
                    'nominal'     => $nom
                ];

                $grandTotal['noa']     += $noa;
                $grandTotal['nominal'] += $nom;
            }

            sendResponse(200, "Sukses Rekap Promo", [
                'meta' => [
                    'promo_dipilih' => $kode_promo ?: 'SEMUA PROMO',
                    'closing'       => $closing_date,
                    'harian'        => $harian_date
                ],
                'data' => $cleanedRows,
                'grand_total' => $grandTotal
            ]);

        } catch (Exception $e) {
            error_log("Error getRekapPromo: " . $e->getMessage());
            sendResponse(500, "Error: " . $e->getMessage());
        }
    }

    // ===================================================================
    // 3. FUNGSI DETAIL PROMO (Dengan Filter Tanggal, Kankas, dan AO)
    // ===================================================================
    public function getDetailPromo($input = []) {
        $closing_date = $input['closing_date'] ?? date('Y-m-d', strtotime('last day of previous month'));
        $harian_date  = $input['harian_date']  ?? date('Y-m-d');
        $kode_promo   = $input['kode_promo'] ?? '';
        
        $kc           = $input['kode_kantor'] ?? null;
        $kankas       = $input['kode_kankas'] ?? null; 
        $kode_ao      = $input['kode_ao'] ?? null; // 🔥 TAMBAHAN: Tangkap Filter AO

        if ($kc === '000' || $kc === '') $kc = null;

        $filterClause = "WHERE t.kode_promo IS NOT NULL AND t.kode_promo != '' 
                         AND t.tanggal_realisasi > :closing_date 
                         AND t.tanggal_realisasi <= :harian_date";
                         
        $params = [
            ':closing_date' => $closing_date,
            ':harian_date'  => $harian_date
        ];

        if (!empty($kode_promo)) {
            $filterClause .= " AND t.kode_promo = :promo";
            $params[':promo'] = $kode_promo;
        }

        if ($kc) {
            $filterClause .= " AND t.kode_kantor = :kc";
            $params[':kc'] = str_pad((string)$kc, 3, '0', STR_PAD_LEFT);
        }

        // Filter Kankas
        if ($kankas) {
            $filterClause .= " AND t.kode_group1 = :kankas";
            $params[':kankas'] = $kankas;
        }

        // 🔥 TAMBAHAN: Filter AO (Biar dropdown AO di FE jalan)
        if ($kode_ao) {
            $filterClause .= " AND t.kode_group2 = :kode_ao";
            $params[':kode_ao'] = $kode_ao;
        }

        $sql = "SELECT 
                    t.no_rekening,
                    t.nama_nasabah,
                    t.realisasi_pokok AS plafond,
                    t.tanggal_realisasi,
                    t.kode_promo,
                    t.kode_kantor AS kode_cabang,
                    COALESCE(k.deskripsi_group1, t.kode_group1) AS nama_kankas,
                    COALESCE(ao.nama_ao, t.kode_group2) AS nama_ao,
                    t.alamat
                FROM update_realisasi_kredit t
                LEFT JOIN kankas k ON t.kode_group1 = k.kode_group1
                LEFT JOIN ao_kredit ao ON t.kode_group2 = ao.kode_group2
                $filterClause
                ORDER BY t.tanggal_realisasi DESC, t.no_rekening ASC";

        try {
            $stmt = $this->pdo->prepare($sql);
            foreach ($params as $k => $v) $stmt->bindValue($k, $v);
            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            sendResponse(200, "Detail Promo Sukses", $data);
        } catch (Exception $e) {
            error_log("Error getDetailPromo: " . $e->getMessage());
            sendResponse(500, "Error: " . $e->getMessage());
        }
    }


    public function getChartPromo($input = []) {
        // 🔥 FIX 1: Closing Date BEBAS diubah, tapi default-nya 2026-02-23
        $closing_date = $input['closing_date'] ?? '2026-02-23'; 
        $harian_date  = $input['harian_date']  ?? date('Y-m-d');
        
        // Hardcode kode promo sesuai permintaan
        $promo_code   = '000011'; 

        // 1. Panggil Helper Filter Korwil & Cabang
        $filterData    = $this->buildFilterQuery($input, 't');
        $sqlWilayah    = $filterData['sql'];
        $paramsWilayah = $filterData['params'];

        // 2. Gabungkan klausa WHERE
        $filterClause = "WHERE t.tanggal_realisasi > :closing_date 
                           AND t.tanggal_realisasi <= :harian_date 
                           {$sqlWilayah}";
                           
        // 3. Setup Parameter Bawaan
        $params = [
            ':closing_date' => $closing_date,
            ':harian_date'  => $harian_date,
            ':promo1'       => $promo_code,
            ':promo2'       => $promo_code,
            ':promo3'       => $promo_code,
            ':promo4'       => $promo_code
        ];

        // 4. Merge parameter
        $params = array_merge($params, $paramsWilayah);

        // 🔥 FIX 2: GROUP BY YEARWEEK (Jadikan mingguan) 
        // Mengambil MIN() dan MAX() tanggal realisasi di minggu tersebut untuk label chart
        $sql = "
            SELECT 
                MIN(t.tanggal_realisasi) as start_date,
                MAX(t.tanggal_realisasi) as end_date,
                SUM(CASE WHEN t.kode_promo = :promo1 THEN COALESCE(t.realisasi_pokok, 0) ELSE 0 END) as promo_nominal,
                SUM(CASE WHEN t.kode_promo != :promo2 OR t.kode_promo IS NULL THEN COALESCE(t.realisasi_pokok, 0) ELSE 0 END) as non_promo_nominal,
                COUNT(DISTINCT CASE WHEN t.kode_promo = :promo3 THEN t.no_rekening END) as promo_noa,
                COUNT(DISTINCT CASE WHEN t.kode_promo != :promo4 OR t.kode_promo IS NULL THEN t.no_rekening END) as non_promo_noa
            FROM update_realisasi_kredit t
            $filterClause
            GROUP BY YEARWEEK(t.tanggal_realisasi, 1)
            ORDER BY MIN(t.tanggal_realisasi) ASC
        ";

        try {
            $stmt = $this->pdo->prepare($sql);
            foreach ($params as $k => $v) { $stmt->bindValue($k, $v); }
            $stmt->execute();
            $weeklyRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Variabel penyimpan Total keseluruhan
            $totals = [
                'promo_nominal' => 0, 'promo_noa' => 0,
                'non_promo_nominal' => 0, 'non_promo_noa' => 0
            ];

            $chartData = [];
            foreach ($weeklyRows as $r) {
                $p_nom  = (float)$r['promo_nominal'];
                $np_nom = (float)$r['non_promo_nominal'];
                $p_noa  = (int)$r['promo_noa'];
                $np_noa = (int)$r['non_promo_noa'];

                // 🔥 FORMAT LABEL TANGGAL: "02 Mar - 08 Mar"
                $start = date('d M', strtotime($r['start_date']));
                $end   = date('d M', strtotime($r['end_date']));
                $label = ($start === $end) ? $start : "$start - $end";

                $chartData[] = [
                    'tanggal'           => $label, // Label yang akan muncul di Chart FE
                    'promo_nominal'     => $p_nom,
                    'non_promo_nominal' => $np_nom,
                    'promo_noa'         => $p_noa,
                    'non_promo_noa'     => $np_noa
                ];

                // Akumulasi Total
                $totals['promo_nominal']     += $p_nom;
                $totals['promo_noa']         += $p_noa;
                $totals['non_promo_nominal'] += $np_nom;
                $totals['non_promo_noa']     += $np_noa;
            }

            // Kembalikan Response ke FE
            sendResponse(200, "Sukses Chart Promo", [
                'meta' => [
                    'closing' => $closing_date,
                    'harian'  => $harian_date,
                    'filter'  => $input['korwil'] ?? $input['kode_kantor'] ?? 'KONSOLIDASI'
                ],
                'totals' => $totals,
                'trend'  => $chartData
            ]);

        } catch (Exception $e) {
            error_log("Error getChartPromo: " . $e->getMessage());
            sendResponse(500, "Error: " . $e->getMessage());
        }
    }
    
    public function getMigrasiKolek($input) {
        $closing_date = !empty($input['closing_date']) ? $input['closing_date'] : date('Y-m-d', strtotime('last day of previous month'));
        $harian_date  = !empty($input['harian_date'])  ? $input['harian_date']  : date('Y-m-d');
        
        // 1. Ambil Input Kode Kantor (Prioritas Utama)
        $kode_kantor  = !empty($input['kode_kantor'])  ? str_pad($input['kode_kantor'], 3, '0', STR_PAD_LEFT) : null;
        
        // 2. Ambil Input Korwil (Prioritas Kedua)
        $korwil_input = !empty($input['korwil']) ? strtoupper($input['korwil']) : null;
        $kw_start = null;
        $kw_end   = null;

        // Mapping Kode Korwil
        if (!$kode_kantor && $korwil_input) {
            switch ($korwil_input) {
                case 'SEMARANG':   $kw_start = '001'; $kw_end = '007'; break;
                case 'SOLO':       $kw_start = '008'; $kw_end = '014'; break;
                case 'BANYUMAS':   $kw_start = '015'; $kw_end = '021'; break;
                case 'PEKALONGAN': $kw_start = '022'; $kw_end = '028'; break;
            }
        }

        // 3. Siapkan String Filter SQL (Pilih salah satu: Cabang atau Korwil)
        $filter_cabang_closing = "";
        $filter_cabang_harian  = "";

        if ($kode_kantor) {
            // Filter Cabang Spesifik
            $filter_cabang_closing = " AND c.kode_cabang = :kode_kantor_c ";
            $filter_cabang_harian  = " AND h.kode_cabang = :kode_kantor_h ";
        } elseif ($kw_start && $kw_end) {
            // Filter Range Korwil
            $filter_cabang_closing = " AND c.kode_cabang BETWEEN :kw_start_c AND :kw_end_c ";
            $filter_cabang_harian  = " AND h.kode_cabang BETWEEN :kw_start_h AND :kw_end_h ";
        }

        $sql = "
            WITH 
            closing AS (
                SELECT c.no_rekening, c.kode_cabang, c.kolektibilitas AS kolek_closed, c.baki_debet AS baki_closed
                FROM nominatif c
                WHERE c.created = :closing_date_m
                AND c.kolektibilitas IN ('L','DP','KL','D','M')
                $filter_cabang_closing
            ),
            harian AS (
                SELECT h.no_rekening, h.kode_cabang, h.kolektibilitas AS kolek_update, h.baki_debet AS baki_harian
                FROM nominatif h
                WHERE h.created = :harian_date_m
                AND h.kolektibilitas IN ('L','DP','KL','D','M')
                $filter_cabang_harian
            ),
            gabung AS (
                SELECT 
                    c.no_rekening,
                    c.kolek_closed,
                    h.kolek_update,
                    c.baki_closed,
                    COALESCE(h.baki_harian, 0) AS baki_harian,
                    (c.baki_closed - COALESCE(h.baki_harian, 0)) AS pembayaran,
                    CASE WHEN h.no_rekening IS NULL THEN 1 ELSE 0 END AS is_lunas
                FROM closing c
                LEFT JOIN harian h ON h.no_rekening = c.no_rekening
            )
            /* ===== Per-kolek: + run_off_asli (lunas_osc - pembayaran) ===== */
            SELECT 
                g.kolek_closed,
                SUM(g.baki_closed) AS saldo_closed,
                SUM(CASE WHEN g.kolek_update = 'L'  THEN g.baki_harian ELSE 0 END) AS migrasi_L,
                SUM(CASE WHEN g.kolek_update = 'DP' THEN g.baki_harian ELSE 0 END) AS migrasi_DP,
                SUM(CASE WHEN g.kolek_update = 'KL' THEN g.baki_harian ELSE 0 END) AS migrasi_KL,
                SUM(CASE WHEN g.kolek_update = 'D'  THEN g.baki_harian ELSE 0 END) AS migrasi_D,
                SUM(CASE WHEN g.kolek_update = 'M'  THEN g.baki_harian ELSE 0 END) AS migrasi_M,
                SUM(g.pembayaran) AS pembayaran,
                SUM(CASE WHEN g.is_lunas = 1 THEN g.baki_closed ELSE 0 END) AS lunas_osc,
                (SUM(CASE WHEN g.is_lunas = 1 THEN g.baki_closed ELSE 0 END) - SUM(g.pembayaran)) AS run_off_asli
            FROM gabung g
            GROUP BY g.kolek_closed

            UNION ALL

            /* ===== Baris TOTAL ===== */
            SELECT 
                'TOTAL' AS kolek_closed,
                SUM(g.baki_closed) AS saldo_closed,
                SUM(CASE WHEN g.kolek_update = 'L'  THEN g.baki_harian ELSE 0 END) AS migrasi_L,
                SUM(CASE WHEN g.kolek_update = 'DP' THEN g.baki_harian ELSE 0 END) AS migrasi_DP,
                SUM(CASE WHEN g.kolek_update = 'KL' THEN g.baki_harian ELSE 0 END) AS migrasi_KL,
                SUM(CASE WHEN g.kolek_update = 'D'  THEN g.baki_harian ELSE 0 END) AS migrasi_D,
                SUM(CASE WHEN g.kolek_update = 'M'  THEN g.baki_harian ELSE 0 END) AS migrasi_M,
                SUM(g.pembayaran) AS pembayaran,
                SUM(CASE WHEN g.is_lunas = 1 THEN g.baki_closed ELSE 0 END) AS lunas_osc,
                (SUM(CASE WHEN g.is_lunas = 1 THEN g.baki_closed ELSE 0 END) - SUM(g.pembayaran)) AS run_off_asli
            FROM gabung g

            ORDER BY 
                CASE 
                    WHEN kolek_closed = 'L'     THEN 1
                    WHEN kolek_closed = 'DP'    THEN 2
                    WHEN kolek_closed = 'KL'    THEN 3
                    WHEN kolek_closed = 'D'     THEN 4
                    WHEN kolek_closed = 'M'     THEN 5
                    WHEN kolek_closed = 'TOTAL' THEN 99
                    ELSE 98
                END
        ";

        try {
            // 1) Eksekusi migrasi
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':closing_date_m', $closing_date);
            $stmt->bindValue(':harian_date_m',  $harian_date);
            
            if ($kode_kantor) {
                $stmt->bindValue(':kode_kantor_c', $kode_kantor);
                $stmt->bindValue(':kode_kantor_h', $kode_kantor);
            } elseif ($kw_start && $kw_end) {
                // Bind range korwil
                $stmt->bindValue(':kw_start_c', $kw_start);
                $stmt->bindValue(':kw_end_c',   $kw_end);
                $stmt->bindValue(':kw_start_h', $kw_start);
                $stmt->bindValue(':kw_end_h',   $kw_end);
            }

            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // cari indeks TOTAL + pembayaran_total
            $pembayaran_total = 0.0; $totalIdx = null;
            foreach ($rows as $i => $r) {
                if (($r['kolek_closed'] ?? '') === 'TOTAL') {
                    $totalIdx = $i;
                    $pembayaran_total = (float)($r['pembayaran'] ?? 0);
                    break;
                }
            }

            // ================== HITUNG METRIK TOTAL SAJA ==================
            $backflow_total = 0.0; 
            $lunas_npl      = 0.0; 
            $angsuran_npl   = 0.0; 
            $flow_par       = 0.0; 

            foreach ($rows as $r) {
                $kc = $r['kolek_closed'] ?? '';
                if ($kc === 'TOTAL') continue;

                $migrasiL   = (float)($r['migrasi_L']  ?? 0);
                $migrasiDP  = (float)($r['migrasi_DP'] ?? 0);
                $migrasiKL  = (float)($r['migrasi_KL'] ?? 0);
                $migrasiD   = (float)($r['migrasi_D']  ?? 0);
                $migrasiM   = (float)($r['migrasi_M']  ?? 0);
                $bayar      = (float)($r['pembayaran'] ?? 0);
                $lunas      = (float)($r['lunas_osc']  ?? 0);

                if ($kc === 'KL' || $kc === 'D' || $kc === 'M') {
                    $backflow_total += ($migrasiL + $migrasiDP);
                    $lunas_npl     += $lunas;
                    $angsuran_npl  += max(0.0, $bayar - $lunas);
                }

                if ($kc === 'L' || $kc === 'DP') {
                    $flow_par += ($migrasiKL + $migrasiD + $migrasiM);
                }
            }

            // ================== META: %NPL, REALISASI, GROWTH (Filter Korwil Applied) ==================
            $awal_bulan = date('Y-m-01', strtotime($harian_date));
            
            // Siapkan filter untuk query META
            $filter_np = ""; $filter_nn = ""; $filter_tp = ""; $filter_tn = ""; $filter_rl = "";
            
            if ($kode_kantor) {
                $filter_np = " AND kode_cabang = :kode_np ";
                $filter_nn = " AND kode_cabang = :kode_nn ";
                $filter_tp = " AND kode_cabang = :kode_tp ";
                $filter_tn = " AND kode_cabang = :kode_tn ";
                $filter_rl = " AND kode_cabang = :kode_rl ";
            } elseif ($kw_start && $kw_end) {
                $filter_np = " AND kode_cabang BETWEEN :kw_start_np AND :kw_end_np ";
                $filter_nn = " AND kode_cabang BETWEEN :kw_start_nn AND :kw_end_nn ";
                $filter_tp = " AND kode_cabang BETWEEN :kw_start_tp AND :kw_end_tp ";
                $filter_tn = " AND kode_cabang BETWEEN :kw_start_tn AND :kw_end_tn ";
                $filter_rl = " AND kode_cabang BETWEEN :kw_start_rl AND :kw_end_rl ";
            }

            $sqlMeta = "
                SELECT
                (SELECT COALESCE(SUM(baki_debet),0) FROM nominatif
                    WHERE created = :closing_date_np
                    AND kolektibilitas IN ('KL','D','M') $filter_np) AS npl_prev,
                (SELECT COALESCE(SUM(baki_debet),0) FROM nominatif
                    WHERE created = :harian_date_nn
                    AND kolektibilitas IN ('KL','D','M') $filter_nn) AS npl_now,
                (SELECT COALESCE(SUM(baki_debet),0) FROM nominatif
                    WHERE created = :closing_date_tp
                    AND kolektibilitas IN ('L','DP','KL','D','M') $filter_tp) AS total_prev,
                (SELECT COALESCE(SUM(baki_debet),0) FROM nominatif
                    WHERE created = :harian_date_tn
                    AND kolektibilitas IN ('L','DP','KL','D','M') $filter_tn) AS total_now,
                (SELECT COALESCE(SUM(baki_debet),0) FROM nominatif
                    WHERE created = :harian_date_rl1
                    AND tgl_realisasi >= :awal_bulan
                    AND tgl_realisasi <= :harian_date_rl2 $filter_rl) AS realisasi_bulan_ini
            ";

            $st = $this->pdo->prepare($sqlMeta);
            // Bind tanggal
            $st->bindValue(':closing_date_np', $closing_date);
            $st->bindValue(':harian_date_nn',  $harian_date);
            $st->bindValue(':closing_date_tp', $closing_date);
            $st->bindValue(':harian_date_tn',  $harian_date);
            $st->bindValue(':harian_date_rl1', $harian_date);
            $st->bindValue(':harian_date_rl2', $harian_date);
            $st->bindValue(':awal_bulan',      $awal_bulan);

            // Bind Cabang atau Korwil
            if ($kode_kantor) {
                $st->bindValue(':kode_np', $kode_kantor);
                $st->bindValue(':kode_nn', $kode_kantor);
                $st->bindValue(':kode_tp', $kode_kantor);
                $st->bindValue(':kode_tn', $kode_kantor);
                $st->bindValue(':kode_rl', $kode_kantor);
            } elseif ($kw_start && $kw_end) {
                // Kita bind berulang untuk tiap subquery agar aman
                $st->bindValue(':kw_start_np', $kw_start); $st->bindValue(':kw_end_np', $kw_end);
                $st->bindValue(':kw_start_nn', $kw_start); $st->bindValue(':kw_end_nn', $kw_end);
                $st->bindValue(':kw_start_tp', $kw_start); $st->bindValue(':kw_end_tp', $kw_end);
                $st->bindValue(':kw_start_tn', $kw_start); $st->bindValue(':kw_end_tn', $kw_end);
                $st->bindValue(':kw_start_rl', $kw_start); $st->bindValue(':kw_end_rl', $kw_end);
            }

            $st->execute();
            $meta = $st->fetch(PDO::FETCH_ASSOC) ?: [
                'npl_prev'=>0,'npl_now'=>0,'total_prev'=>0,'total_now'=>0,'realisasi_bulan_ini'=>0
            ];

            $npl_prev = (float)$meta['npl_prev'];
            $npl_now  = (float)$meta['npl_now'];
            $tot_prev = (float)$meta['total_prev'];
            $tot_now  = (float)$meta['total_now'];
            $realisasi= (float)$meta['realisasi_bulan_ini'];

            $npl_prev_pct = $tot_prev > 0 ? round($npl_prev * 100.0 / $tot_prev, 2) : 0.0;
            $npl_now_pct  = $tot_now  > 0 ? round($npl_now  * 100.0 / $tot_now , 2) : 0.0;
            $npl_delta_pct= round($npl_now_pct - $npl_prev_pct, 2);
            $growth       = $realisasi - $pembayaran_total;

            if ($totalIdx !== null) {
                $rows[$totalIdx]['realisasi_bulan_ini'] = $realisasi;
                $rows[$totalIdx]['npl_prev']            = $npl_prev;
                $rows[$totalIdx]['npl_now']             = $npl_now;
                $rows[$totalIdx]['total_prev']          = $tot_prev;
                $rows[$totalIdx]['total_now']           = $tot_now;
                $rows[$totalIdx]['npl_prev_pct']        = $npl_prev_pct;
                $rows[$totalIdx]['npl_now_pct']         = $npl_now_pct;
                $rows[$totalIdx]['npl_delta_pct']       = $npl_delta_pct;
                $rows[$totalIdx]['growth']              = $growth;
                $rows[$totalIdx]['pembayaran_total']    = $pembayaran_total;

                $rows[$totalIdx]['backflow_total']      = $backflow_total;
                $rows[$totalIdx]['lunas_npl']           = $lunas_npl;
                $rows[$totalIdx]['angsuran_npl']        = $angsuran_npl;
                $rows[$totalIdx]['flow_par']            = $flow_par;
            }

            sendResponse(200, "Berhasil ambil data migrasi kolektibilitas", $rows);

        } catch (PDOException $e) {
            sendResponse(500, "PDO Error: " . $e->getMessage(), null);
        }
    }

    public function getKolek($input) {
        // 1. Ambil Parameter
        $harian_date = isset($input['harian_date']) ? $input['harian_date'] : date('Y-m-d');
        $kc          = isset($input['kode_kantor']) ? $input['kode_kantor'] : null;
        $korwil      = strtoupper(trim($input['korwil'] ?? ''));
        
        // --- LOGIK TAMBAHAN: Pilih Kolom Nominal ---
        $modeHitung = $input['hitung_berdasarkan'] ?? 'saldo_bank';
        $colValue   = ($modeHitung === 'saldo_bank') ? 'saldo_bank' : 'baki_debet';

        // Normalisasi: '000' dianggap null (Pusat)
        if ($kc === '000' || $kc === '') $kc = null;

        // 2. Logic Switch Query (Pusat vs Cabang)
        if ($kc) {
            // === MODE DETAIL PER KANKAS (User Cabang) ===
            $colKey       = "kode_group1"; 
            $selectName   = "COALESCE(k.deskripsi_group1, CONCAT('KAS ', d.kode_key))";
            $joinTable    = "LEFT JOIN kankas k ON d.kode_key = k.kode_group1";
            
            $filterClause = "AND kode_cabang = :kc"; 
            $kc_val       = str_pad((string)$kc, 3, '0', STR_PAD_LEFT);
        } else {
            // === MODE KONSOLIDASI (User Pusat) ===
            $colKey       = "kode_cabang";
            $selectName   = "k.nama_kantor";
            $joinTable    = "LEFT JOIN kode_kantor k ON d.kode_key = k.kode_kantor";
            
            $filterClause = ""; 
            if ($korwil === 'SEMARANG') {
                $filterClause = "AND kode_cabang BETWEEN '001' AND '007'";
            } elseif ($korwil === 'SOLO') {
                $filterClause = "AND kode_cabang BETWEEN '008' AND '014'";
            } elseif ($korwil === 'BANYUMAS') {
                $filterClause = "AND kode_cabang BETWEEN '015' AND '021'";
            } elseif ($korwil === 'PEKALONGAN') {
                $filterClause = "AND kode_cabang BETWEEN '022' AND '028'";
            }
            $kc_val       = null;
        }

        $sql = "
            WITH data_harian AS (
                SELECT 
                    $colKey as kode_key,
                    kolektibilitas,
                    $colValue as nilai_nominal
                FROM nominatif FORCE INDEX (idx_nominatif_filter)
                WHERE created = :harian_date
                $filterClause
            ),
            
            agregat AS (
                SELECT
                    d.kode_key,
                    $selectName as nama_unit,

                    -- LANCAR (L)
                    COUNT(CASE WHEN d.kolektibilitas = 'L' THEN 1 END) AS noa_L,
                    SUM(CASE WHEN d.kolektibilitas = 'L' THEN d.nilai_nominal ELSE 0 END) AS bd_L,

                    -- DALAM PERHATIAN KHUSUS (DP)
                    COUNT(CASE WHEN d.kolektibilitas = 'DP' THEN 1 END) AS noa_DP,
                    SUM(CASE WHEN d.kolektibilitas = 'DP' THEN d.nilai_nominal ELSE 0 END) AS bd_DP,

                    -- KURANG LANCAR (KL)
                    COUNT(CASE WHEN d.kolektibilitas = 'KL' THEN 1 END) AS noa_KL,
                    SUM(CASE WHEN d.kolektibilitas = 'KL' THEN d.nilai_nominal ELSE 0 END) AS bd_KL,

                    -- DIRAGUKAN (D)
                    COUNT(CASE WHEN d.kolektibilitas = 'D' THEN 1 END) AS noa_D,
                    SUM(CASE WHEN d.kolektibilitas = 'D' THEN d.nilai_nominal ELSE 0 END) AS bd_D,

                    -- MACET (M)
                    COUNT(CASE WHEN d.kolektibilitas = 'M' THEN 1 END) AS noa_M,
                    SUM(CASE WHEN d.kolektibilitas = 'M' THEN d.nilai_nominal ELSE 0 END) AS bd_M,

                    -- TOTAL PORTOFOLIO
                    COUNT(*) AS total_noa,
                    SUM(d.nilai_nominal) AS total_bd,

                    -- TOTAL NPL (KL + D + M)
                    SUM(CASE WHEN d.kolektibilitas IN ('KL', 'D', 'M') THEN 1 ELSE 0 END) AS noa_npl,
                    SUM(CASE WHEN d.kolektibilitas IN ('KL', 'D', 'M') THEN d.nilai_nominal ELSE 0 END) AS bd_npl

                FROM data_harian d
                $joinTable
                GROUP BY d.kode_key, $selectName
            )

            SELECT
                kode_key as kode_unit,
                nama_unit,
                noa_L, bd_L,
                noa_DP, bd_DP,
                noa_KL, bd_KL,
                noa_D, bd_D,
                noa_M, bd_M,
                total_noa,
                total_bd,
                noa_npl,
                bd_npl,
                ROUND(CASE WHEN total_bd = 0 THEN 0 ELSE (bd_npl * 100.0) / total_bd END, 2) AS persentase_npl
            FROM agregat

            UNION ALL

            SELECT
                '' as kode_unit,
                'TOTAL KONSOLIDASI' as nama_unit,
                SUM(noa_L), SUM(bd_L),
                SUM(noa_DP), SUM(bd_DP),
                SUM(noa_KL), SUM(bd_KL),
                SUM(noa_D), SUM(bd_D),
                SUM(noa_M), SUM(bd_M),
                SUM(total_noa),
                SUM(total_bd),
                SUM(noa_npl),
                SUM(bd_npl),
                ROUND(CASE WHEN SUM(total_bd) = 0 THEN 0 ELSE (SUM(bd_npl) * 100.0) / SUM(total_bd) END, 2)
            FROM agregat

            ORDER BY 
                CASE WHEN nama_unit = 'TOTAL KONSOLIDASI' THEN 1 ELSE 0 END,
                kode_unit ASC
        ";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':harian_date', $harian_date);
            
            if ($kc_val) {
                $stmt->bindValue(':kc', $kc_val);
            }

            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $grandTotal = array_pop($data);
            if (!$grandTotal) {
                $grandTotal = [
                    'kode_unit' => '', 'nama_unit' => 'TOTAL KONSOLIDASI',
                    'noa_L'=>0, 'bd_L'=>0, 'noa_DP'=>0, 'bd_DP'=>0, 
                    'noa_KL'=>0, 'bd_KL'=>0, 'noa_D'=>0, 'bd_D'=>0, 'noa_M'=>0, 'bd_M'=>0,
                    'total_noa'=>0, 'total_bd'=>0, 'noa_npl'=>0, 'bd_npl'=>0, 'persentase_npl'=>0
                ];
            }

            sendResponse(200, "Berhasil menghitung berdasarkan $colValue", [
                'data' => $data,
                'grand_total' => $grandTotal
            ]);

        } catch (Exception $e) {
            sendResponse(500, "Error: " . $e->getMessage());
        }
    }

    public function getTopRealisasi($input = [])
    {
        set_time_limit(300);
        ini_set('memory_limit', '1024M');

        $b = is_array($input) ? $input : (json_decode(file_get_contents('php://input'), true) ?: []);

        $harian_date = $b['harian_date'] ?? date('Y-m-d'); 

        // Default closing_date = last day of previous month dari harian_date
        $closing_date = $b['closing_date'] ?? date('Y-m-d', strtotime('last day of previous month', strtotime($harian_date)));

        $page  = isset($b['page']) ? max(1, (int)$b['page']) : 1;
        $limit = isset($b['limit']) ? max(1, (int)$b['limit']) : 10;
        $offset = ($page - 1) * $limit;
        $sortByInput = $b['sort_by'] ?? 'total_realisasi';
        $sortBy = is_string($sortByInput) ? strtolower(trim($sortByInput)) : 'total_realisasi';
        $sortColumns = [
            'nama_kantor' => 'nama_kantor',
            'nama_ao' => 'nama_ao',
            'total_noa' => 'total_noa',
            'total_realisasi' => 'total_realisasi',
            'total_noa_topup' => 'total_noa_topup',
            'total_topup' => 'total_topup',
        ];
        $sortColumn = $sortColumns[$sortBy] ?? 'total_realisasi';
        $sortDirectionInput = $b['sort_direction'] ?? 'DESC';
        $sortDirection = is_string($sortDirectionInput) && strtoupper(trim($sortDirectionInput)) === 'ASC' ? 'ASC' : 'DESC';

        $kode_kantor = $b['kode_kantor'] ?? null;
        $kode_ao     = $b['kode_ao'] ?? null;
        $korwil      = strtoupper(trim($b['korwil'] ?? ''));

        $kode_kantor_norm = $kode_kantor ? str_pad((string)$kode_kantor, 3, '0', STR_PAD_LEFT) : null;
        $is_konsolidasi = empty($kode_kantor) || $kode_kantor === '000' || strtolower((string)$kode_kantor) === 'konsolidasi';
        $korwilRanges = [
            'SEMARANG' => ['001', '007'],
            'SOLO' => ['008', '014'],
            'BANYUMAS' => ['015', '021'],
            'PEKALONGAN' => ['022', '028'],
        ];
        $korwilRange = $korwilRanges[$korwil] ?? null;

        /*
        * AO aktif tampil sebagai daftar master. AO nonaktif atau yang sudah
        * tidak ada di master hanya ditampilkan jika ada transaksi pada periode
        * yang dipilih di update_realisasi_kredit.
        */
        $is_bulan_berjalan = date('Y-m', strtotime($harian_date)) === date('Y-m');

        try {
            /*
            * =========================
            * FILTER MASTER AO
            * =========================
            * Basis query dari ao_kredit supaya AO yang belum realisasi tetap muncul.
            */
            $aoWhere = [];
            $aoParams = [];

            if (!$is_konsolidasi) {
                $aoWhere[] = "LPAD(CAST(ao.kode_kantor AS CHAR), 3, '0') = :ao_kode_kantor";
                $aoParams[':ao_kode_kantor'] = $kode_kantor_norm;
            } elseif ($korwilRange) {
                $aoWhere[] = "LPAD(CAST(ao.kode_kantor AS CHAR), 3, '0') BETWEEN :ao_korwil_awal AND :ao_korwil_akhir";
                $aoParams[':ao_korwil_awal'] = $korwilRange[0];
                $aoParams[':ao_korwil_akhir'] = $korwilRange[1];
            }

            if (!empty($kode_ao) && strtoupper((string)$kode_ao) !== 'ALL') {
                $aoWhere[] = "(TRIM(CAST(ao.kode_group2 AS CHAR)) = TRIM(CAST(:ao_kode_ao AS CHAR)) OR TRIM(CAST(ao.id_peg AS CHAR)) = TRIM(CAST(:ao_id_peg AS CHAR)))";
                $aoParams[':ao_kode_ao'] = $kode_ao;
                $aoParams[':ao_id_peg'] = $kode_ao;
            }

            $aoWhere[] = "ao.status = 1";

            $aoWhereSql = '';
            if (!empty($aoWhere)) {
                $aoWhereSql = " WHERE " . implode(" AND ", $aoWhere);
            }

            /*
            * =========================
            * FILTER TRANSAKSI REALISASI DAN TOP UP
            * =========================
            * Kode 110 untuk realisasi kredit baru, kode 080 untuk top up.
            */
            $trxWhere = [];
            $trxParams = [];

            $trxWhere[] = "t1.tanggal_realisasi > :closing_date";
            $trxWhere[] = "t1.tanggal_realisasi <= :harian_date";
            $trxWhere[] = "LPAD(TRIM(CAST(t1.kode_trans AS CHAR)), 3, '0') IN ('110', '080')";
            $trxAoSourceSql = "COALESCE(NULLIF(TRIM(n.kode_group2), ''), NULLIF(TRIM(t1.kode_group2), ''))";
            $trxBranchSql = "COALESCE(LPAD(CAST(n.kode_cabang AS CHAR), 3, '0'), LPAD(CAST(t1.kode_kantor AS CHAR), 3, '0'))";

            if (!$is_konsolidasi) {
                $trxWhere[] = "{$trxBranchSql} = :trx_kode_kantor";
                $trxParams[':trx_kode_kantor'] = $kode_kantor_norm;
            } elseif ($korwilRange) {
                $trxWhere[] = "{$trxBranchSql} BETWEEN :trx_korwil_awal AND :trx_korwil_akhir";
                $trxParams[':trx_korwil_awal'] = $korwilRange[0];
                $trxParams[':trx_korwil_akhir'] = $korwilRange[1];
            }

            if (!empty($kode_ao) && strtoupper((string)$kode_ao) !== 'ALL') {
                $trxWhere[] = "(
                    TRIM(CAST({$trxAoSourceSql} AS CHAR)) = TRIM(CAST(:trx_kode_ao AS CHAR))
                    OR EXISTS (
                        SELECT 1
                        FROM ao_kredit ao_filter
                        WHERE (TRIM(CAST(ao_filter.kode_group2 AS CHAR)) = TRIM(:trx_kode_ao_master)
                               OR TRIM(CAST(ao_filter.id_peg AS CHAR)) = TRIM(:trx_kode_ao_id_peg))
                          AND (TRIM(CAST(ao_filter.id_peg AS CHAR)) = TRIM(CAST({$trxAoSourceSql} AS CHAR))
                               OR TRIM(CAST(ao_filter.kode_group2 AS CHAR)) = TRIM(CAST({$trxAoSourceSql} AS CHAR)))
                    )
                )";
                $trxParams[':trx_kode_ao'] = $kode_ao;
                $trxParams[':trx_kode_ao_master'] = $kode_ao;
                $trxParams[':trx_kode_ao_id_peg'] = $kode_ao;
            }

            $trxWhereSql = implode(" AND ", $trxWhere);

            $realisasiVisibilitySql = $is_bulan_berjalan
                ? " WHERE (total_realisasi > 0 OR total_topup > 0) AND (is_active = 1 OR has_master = 0)"
                : '';
            // AO aktif tetap muncul di actual meskipun belum punya realisasi atau top up.
            $masterListSql = 'SELECT kode_kantor, ao_key FROM ao_master_scope UNION';

            /*
            * =========================
            * IDENTITAS AO + TRANSAKSI
            * =========================
            * Kode cabang hanya untuk lokasi transaksi. Identitas AO dipetakan
            * dari kode_group2/id_peg supaya riwayat tetap cocok setelah pindah.
            */
            $sqlCte = "
                WITH ao_identity_candidates AS (
                    SELECT
                        TRIM(CAST(ao.kode_group2 AS CHAR)) AS source_key,
                        COALESCE(NULLIF(TRIM(CAST(ao.id_peg AS CHAR)), ''), TRIM(CAST(ao.kode_group2 AS CHAR))) AS ao_key,
                        NULLIF(TRIM(CAST(ao.kode_group2 AS CHAR)), '') AS kode_ao,
                        NULLIF(TRIM(CAST(ao.id_peg AS CHAR)), '') AS id_peg,
                        NULLIF(TRIM(ao.nama_ao), '') AS nama_ao,
                        CASE WHEN ao.status = 1 THEN 1 ELSE 0 END AS is_active,
                        0 AS source_priority,
                        ao.id AS master_id
                    FROM ao_kredit ao
                    WHERE NULLIF(TRIM(CAST(ao.kode_group2 AS CHAR)), '') IS NOT NULL
                    UNION ALL
                    SELECT
                        TRIM(CAST(ao.id_peg AS CHAR)) AS source_key,
                        COALESCE(NULLIF(TRIM(CAST(ao.id_peg AS CHAR)), ''), NULLIF(TRIM(CAST(ao.kode_group2 AS CHAR)), '')) AS ao_key,
                        NULLIF(TRIM(CAST(ao.kode_group2 AS CHAR)), '') AS kode_ao,
                        NULLIF(TRIM(CAST(ao.id_peg AS CHAR)), '') AS id_peg,
                        NULLIF(TRIM(ao.nama_ao), '') AS nama_ao,
                        CASE WHEN ao.status = 1 THEN 1 ELSE 0 END AS is_active,
                        1 AS source_priority,
                        ao.id AS master_id
                    FROM ao_kredit ao
                    WHERE NULLIF(TRIM(CAST(ao.id_peg AS CHAR)), '') IS NOT NULL
                ), ao_identity_ranked AS (
                    SELECT
                        candidates.*,
                        ROW_NUMBER() OVER (
                            PARTITION BY source_key
                            ORDER BY
                                is_active DESC,
                                source_priority ASC,
                                CASE WHEN id_peg IS NOT NULL THEN 0 ELSE 1 END ASC,
                                master_id DESC
                        ) AS identity_rank
                    FROM ao_identity_candidates candidates
                ), ao_identity AS (
                    SELECT source_key, ao_key, kode_ao, id_peg, nama_ao, is_active
                    FROM ao_identity_ranked
                    WHERE identity_rank = 1
                ), ao_master_scope AS (
                    SELECT
                        LPAD(CAST(ao.kode_kantor AS CHAR), 3, '0') AS kode_kantor,
                        COALESCE(
                            ai.ao_key,
                            NULLIF(TRIM(CAST(ao.id_peg AS CHAR)), ''),
                            NULLIF(TRIM(CAST(ao.kode_group2 AS CHAR)), '')
                        ) AS ao_key,
                        MAX(NULLIF(TRIM(CAST(ao.kode_group2 AS CHAR)), '')) AS kode_ao,
                        MAX(NULLIF(TRIM(CAST(ao.id_peg AS CHAR)), '')) AS id_peg,
                        MAX(NULLIF(TRIM(ao.nama_ao), '')) AS nama_ao
                    FROM ao_kredit ao
                    LEFT JOIN ao_identity ai
                        ON ai.source_key = TRIM(CAST(ao.kode_group2 AS CHAR))
                    {$aoWhereSql}
                    GROUP BY
                        LPAD(CAST(ao.kode_kantor AS CHAR), 3, '0'),
                        COALESCE(
                            ai.ao_key,
                            NULLIF(TRIM(CAST(ao.id_peg AS CHAR)), ''),
                            NULLIF(TRIM(CAST(ao.kode_group2 AS CHAR)), '')
                        )
                ), realisasi_ao AS (
                    SELECT
                        {$trxBranchSql} AS kode_kantor,
                        COALESCE(ai.ao_key, {$trxAoSourceSql}) AS ao_key,
                        MAX(ai.kode_ao) AS kode_ao,
                        MAX(ai.id_peg) AS id_peg,
                        MAX(ai.nama_ao) AS nama_ao,
                        MAX(CASE WHEN ai.source_key IS NULL THEN 0 ELSE 1 END) AS has_master,
                        MAX(COALESCE(ai.is_active, 0)) AS is_active,
                        SUM(CASE WHEN LPAD(TRIM(CAST(t1.kode_trans AS CHAR)), 3, '0') = '110' THEN 1 ELSE 0 END) AS total_noa,
                        COALESCE(SUM(CASE WHEN LPAD(TRIM(CAST(t1.kode_trans AS CHAR)), 3, '0') = '110' THEN t1.realisasi_pokok ELSE 0 END), 0) AS total_realisasi,
                        SUM(CASE WHEN LPAD(TRIM(CAST(t1.kode_trans AS CHAR)), 3, '0') = '080' THEN 1 ELSE 0 END) AS total_noa_topup,
                        COALESCE(SUM(CASE WHEN LPAD(TRIM(CAST(t1.kode_trans AS CHAR)), 3, '0') = '080' THEN t1.realisasi_pokok ELSE 0 END), 0) AS total_topup
                    FROM update_realisasi_kredit t1
                    LEFT JOIN nominatif n
                        ON t1.no_rekening = n.no_rekening
                        AND DATE(n.created) = :posisi_date
                    LEFT JOIN ao_identity ai
                        ON ai.source_key = TRIM(CAST({$trxAoSourceSql} AS CHAR))
                    WHERE {$trxWhereSql}
                    GROUP BY
                        {$trxBranchSql},
                        COALESCE(ai.ao_key, {$trxAoSourceSql})
                ), daftar_ao AS (
                    {$masterListSql}
                    SELECT kode_kantor, ao_key FROM realisasi_ao
                    {$realisasiVisibilitySql}
                ), ao_rows AS (
                    SELECT
                        d.kode_kantor,
                        MAX(COALESCE(kk.nama_kantor, d.kode_kantor)) AS nama_kantor,
                        COALESCE(NULLIF(a.kode_ao, ''), NULLIF(r.kode_ao, ''), d.ao_key) AS kode_ao,
                        MAX(COALESCE(NULLIF(a.nama_ao, ''), NULLIF(r.nama_ao, ''), d.ao_key)) AS nama_ao,
                        MAX(COALESCE(NULLIF(a.id_peg, ''), NULLIF(r.id_peg, ''), d.ao_key)) AS id_peg,
                        MAX(CASE WHEN a.ao_key IS NOT NULL OR COALESCE(r.has_master, 0) = 1 THEN 1 ELSE 0 END) AS is_ao_master,
                        SUM(COALESCE(r.total_noa, 0)) AS total_noa,
                        SUM(COALESCE(r.total_realisasi, 0)) AS total_realisasi,
                        SUM(COALESCE(r.total_noa_topup, 0)) AS total_noa_topup,
                        SUM(COALESCE(r.total_topup, 0)) AS total_topup
                    FROM daftar_ao d
                    LEFT JOIN ao_master_scope a
                        ON a.kode_kantor = d.kode_kantor AND a.ao_key = d.ao_key
                    LEFT JOIN realisasi_ao r
                        ON r.kode_kantor <=> d.kode_kantor AND r.ao_key <=> d.ao_key
                    LEFT JOIN kode_kantor kk ON kk.kode_kantor = d.kode_kantor
                    GROUP BY
                        d.kode_kantor,
                        COALESCE(NULLIF(a.kode_ao, ''), NULLIF(r.kode_ao, ''), d.ao_key)
                )
            ";

            $bindTopRealisasiParams = function ($stmt) use ($harian_date, $closing_date, $trxParams, $aoParams) {
                $stmt->bindValue(':posisi_date', $harian_date);
                $stmt->bindValue(':closing_date', $closing_date);
                $stmt->bindValue(':harian_date', $harian_date);
                foreach ($trxParams as $key => $val) $stmt->bindValue($key, $val);
                foreach ($aoParams as $key => $val) $stmt->bindValue($key, $val);
            };

            $stmtCount = $this->pdo->prepare($sqlCte . " SELECT COUNT(*) AS total FROM ao_rows");
            $bindTopRealisasiParams($stmtCount);
            $stmtCount->execute();
            $totalData = (int)($stmtCount->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

            $sqlBase = $sqlCte . "
                SELECT
                    kode_kantor,
                    nama_kantor,
                    kode_ao,
                    nama_ao,
                    id_peg,
                    is_ao_master,
                    total_noa,
                    total_realisasi,
                    total_noa_topup,
                    total_topup
                FROM ao_rows
            ";

            /*
            * GRAND TOTAL harus dihitung dari seluruh AO sesuai filter aktif,
            * bukan hanya 10 baris yang sedang tampil pada pagination.
            */
            $sqlSummary = $sqlCte . "
                SELECT
                    COUNT(*) AS total_ao,
                    COALESCE(SUM(total_noa), 0) AS total_noa,
                    COALESCE(SUM(total_realisasi), 0) AS total_realisasi,
                    COALESCE(SUM(total_noa_topup), 0) AS total_noa_topup,
                    COALESCE(SUM(total_topup), 0) AS total_topup
                FROM ao_rows
            ";

            $stmtSummary = $this->pdo->prepare($sqlSummary);
            $bindTopRealisasiParams($stmtSummary);
            $stmtSummary->execute();
            $summaryRow = $stmtSummary->fetch(PDO::FETCH_ASSOC) ?: [];
            $summary = [
                'total_ao'        => (int)($summaryRow['total_ao'] ?? $totalData),
                'total_noa'       => (int)($summaryRow['total_noa'] ?? 0),
                'total_realisasi' => (float)($summaryRow['total_realisasi'] ?? 0),
                'total_noa_topup' => (int)($summaryRow['total_noa_topup'] ?? 0),
                'total_topup'     => (float)($summaryRow['total_topup'] ?? 0),
            ];

            $tieBreakers = $sortColumn === 'nama_ao' ? 'kode_kantor ASC' : 'nama_ao ASC, kode_kantor ASC';
            $sql = $sqlBase . " ORDER BY {$sortColumn} {$sortDirection}, {$tieBreakers}";

            if ($is_konsolidasi && !$korwilRange) {
                $sql .= " LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
            }

            $stmt = $this->pdo->prepare($sql);
            $bindTopRealisasiParams($stmt);
            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Gabungkan alias identitas AO yang tampil dengan kode_group2/id_peg sama.
            $rowsByIdentity = [];
            $identityAliases = [];
            foreach ($data as $index => $row) {
                $branchKey = strtoupper(trim((string)($row['kode_kantor'] ?? '')));
                $codeKey = strtoupper(trim((string)($row['kode_ao'] ?? '')));
                $idPegKey = strtoupper(trim((string)($row['id_peg'] ?? '')));
                $aliases = [];
                if ($codeKey !== '') $aliases[] = $branchKey . '|CODE:' . $codeKey;
                if ($idPegKey !== '') $aliases[] = $branchKey . '|ID:' . $idPegKey;

                $identityKey = null;
                foreach ($aliases as $alias) {
                    if (isset($identityAliases[$alias])) {
                        $identityKey = $identityAliases[$alias];
                        break;
                    }
                }
                if ($identityKey === null) {
                    $identityKey = $aliases[0] ?? ($branchKey . '|ROW:' . $index);
                    $rowsByIdentity[$identityKey] = $row;
                    $rowsByIdentity[$identityKey]['total_noa'] = (int)($row['total_noa'] ?? 0);
                    $rowsByIdentity[$identityKey]['total_realisasi'] = (float)($row['total_realisasi'] ?? 0);
                    $rowsByIdentity[$identityKey]['total_noa_topup'] = (int)($row['total_noa_topup'] ?? 0);
                    $rowsByIdentity[$identityKey]['total_topup'] = (float)($row['total_topup'] ?? 0);
                } else {
                    $rowsByIdentity[$identityKey]['total_noa'] += (int)($row['total_noa'] ?? 0);
                    $rowsByIdentity[$identityKey]['total_realisasi'] += (float)($row['total_realisasi'] ?? 0);
                    $rowsByIdentity[$identityKey]['total_noa_topup'] += (int)($row['total_noa_topup'] ?? 0);
                    $rowsByIdentity[$identityKey]['total_topup'] += (float)($row['total_topup'] ?? 0);

                    $currentName = trim((string)($rowsByIdentity[$identityKey]['nama_ao'] ?? ''));
                    $candidateName = trim((string)($row['nama_ao'] ?? ''));
                    $currentAliases = array_filter([
                        strtoupper(trim((string)($rowsByIdentity[$identityKey]['kode_ao'] ?? ''))),
                        strtoupper(trim((string)($rowsByIdentity[$identityKey]['id_peg'] ?? ''))),
                    ]);
                    $candidateAliases = array_filter([$codeKey, $idPegKey]);
                    $currentNameIsCode = $currentName === '' || in_array(strtoupper($currentName), $currentAliases, true);
                    $candidateNameIsCode = $candidateName === '' || in_array(strtoupper($candidateName), $candidateAliases, true);
                    if ($currentNameIsCode && !$candidateNameIsCode) {
                        $rowsByIdentity[$identityKey]['nama_ao'] = $row['nama_ao'];
                    }
                    if (empty($rowsByIdentity[$identityKey]['id_peg']) && !empty($row['id_peg'])) {
                        $rowsByIdentity[$identityKey]['id_peg'] = $row['id_peg'];
                    }
                    $rowsByIdentity[$identityKey]['is_ao_master'] = max(
                        (int)($rowsByIdentity[$identityKey]['is_ao_master'] ?? 0),
                        (int)($row['is_ao_master'] ?? 0)
                    );
                }
                foreach ($aliases as $alias) {
                    $identityAliases[$alias] = $identityKey;
                }
            }
            $data = array_values($rowsByIdentity);
            usort($data, static function ($left, $right) use ($sortColumn, $sortDirection) {
                if (in_array($sortColumn, ['total_noa', 'total_realisasi', 'total_noa_topup', 'total_topup'], true)) {
                    $comparison = (float)($left[$sortColumn] ?? 0) <=> (float)($right[$sortColumn] ?? 0);
                } else {
                    $comparison = strcasecmp((string)($left[$sortColumn] ?? ''), (string)($right[$sortColumn] ?? ''));
                }
                if ($sortDirection === 'DESC') $comparison *= -1;
                if ($comparison !== 0) return $comparison;

                $nameComparison = strcasecmp((string)($left['nama_ao'] ?? ''), (string)($right['nama_ao'] ?? ''));
                return $nameComparison !== 0
                    ? $nameComparison
                    : strcmp((string)($left['kode_kantor'] ?? ''), (string)($right['kode_kantor'] ?? ''));
            });

            // Cabang/Korwil tidak dipaginasi, jadi ringkasan ikut memakai baris yang sudah digabung.
            if (!($is_konsolidasi && !$korwilRange)) {
                $totalData = count($data);
                $summary = [
                    'total_ao' => $totalData,
                    'total_noa' => array_sum(array_map(static fn($row) => (int)($row['total_noa'] ?? 0), $data)),
                    'total_realisasi' => array_sum(array_map(static fn($row) => (float)($row['total_realisasi'] ?? 0), $data)),
                    'total_noa_topup' => array_sum(array_map(static fn($row) => (int)($row['total_noa_topup'] ?? 0), $data)),
                    'total_topup' => array_sum(array_map(static fn($row) => (float)($row['total_topup'] ?? 0), $data)),
                ];
            }

            $dropdownData = [];
            if (function_exists('getDropdownKankasAo')) {
                $dropdownData = getDropdownKankasAo($this->pdo, $b);
            }

            return sendResponse(200, "Sukses load top realisasi AO", [
                'posisi_data' => $harian_date,
                'periode' => [
                    'closing_date' => $closing_date,
                    'harian_date'  => $harian_date,
                ],
                'mode' => [
                    'bulan_berjalan'  => $is_bulan_berjalan,
                    'filter_status_ao' => $is_bulan_berjalan ? 1 : 'ALL',
                ],
                'filter_aktif' => [
                    'kode_kantor' => $kode_kantor ?? 'ALL',
                    'korwil'      => $korwil ?: 'ALL',
                    'kode_ao'     => $kode_ao ?? 'ALL',
                ],
                'dropdown_lists' => $dropdownData,
                'summary' => $summary,
                'data' => $data,
                'pagination' => [
                    'total_data'     => $totalData,
                    'total_page'     => ($is_konsolidasi && !$korwilRange) ? (int)ceil($totalData / $limit) : 1,
                    'current_page'   => $page,
                    'limit'          => $limit,
                    'is_konsolidasi' => $is_konsolidasi && !$korwilRange,
                ],
            ]);
        } catch (Exception $e) {
            return sendResponse(500, "Error: " . $e->getMessage());
        }
    }


    public function getKelolaanAoBe($input = [])
    {
        $b = is_array($input) ? $input : [];
        $actual = $b['harian_date'] ?? date('Y-m-d');
        $closing = $b['closing_date'] ?? date('Y-m-d', strtotime('last day of previous month', strtotime($actual)));
        $kode = trim((string)($b['kode_kantor'] ?? ''));
        $korwil = strtoupper(trim((string)($b['korwil'] ?? '')));
        $kelolaanScope = strtoupper(trim((string)($b['kelolaan_scope'] ?? 'SC')));
        $closingDpdScope = $kelolaanScope === 'ALL' ? '' : ' AND COALESCE(n.hari_menunggak,0) BETWEEN 0 AND 30';
        $ranges = ['SEMARANG'=>['001','007'],'SOLO'=>['008','014'],'BANYUMAS'=>['015','021'],'PEKALONGAN'=>['022','028']];
        $scopeClosing = '';
        $scopeActual = '';
        $params = [
            ':closing_date'=>$closing,
            ':actual_cohort'=>$actual,
            ':actual_realisasi_date'=>$actual,
            ':closing_realisasi'=>$closing,
            ':actual_realisasi'=>$actual,
        ];
        if ($kode !== '' && $kode !== '000' && strtoupper($kode) !== 'ALL') {
            $scopeClosing = " AND LPAD(CAST(n.kode_cabang AS CHAR),3,'0') = :kode_closing";
            $scopeActual = " AND LPAD(CAST(n.kode_cabang AS CHAR),3,'0') = :kode_actual";
            $params[':kode_closing'] = str_pad($kode, 3, '0', STR_PAD_LEFT);
            $params[':kode_actual'] = str_pad($kode, 3, '0', STR_PAD_LEFT);
        } elseif (isset($ranges[$korwil])) {
            $scopeClosing = " AND LPAD(CAST(n.kode_cabang AS CHAR),3,'0') BETWEEN :awal_closing AND :akhir_closing";
            $scopeActual = " AND LPAD(CAST(n.kode_cabang AS CHAR),3,'0') BETWEEN :awal_actual AND :akhir_actual";
            $params[':awal_closing'] = $ranges[$korwil][0];
            $params[':akhir_closing'] = $ranges[$korwil][1];
            $params[':awal_actual'] = $ranges[$korwil][0];
            $params[':akhir_actual'] = $ranges[$korwil][1];
        }

        $sql = "
            WITH ao_ranked AS (
                SELECT ak.*, ROW_NUMBER() OVER (
                    PARTITION BY LPAD(CAST(ak.kode_kantor AS CHAR),3,'0'), ak.kode_group2
                    ORDER BY ak.status DESC, ak.id DESC
                ) urutan
                FROM ao_kredit ak
            ), ao_master AS (
                SELECT kode_group2,nama_ao,LPAD(CAST(kode_kantor AS CHAR),3,'0') kode_kantor,id_peg,status
                FROM ao_ranked WHERE urutan=1
            ), ao_key_map AS (
                SELECT kode_kantor,TRIM(kode_group2) kode_sumber,kode_group2
                FROM ao_master
                UNION
                SELECT kode_kantor,TRIM(id_peg) kode_sumber,kode_group2
                FROM ao_master
                WHERE NULLIF(TRIM(id_peg),'') IS NOT NULL
            ), closing_accounts AS (
                SELECT LPAD(CAST(n.kode_cabang AS CHAR),3,'0') kode_cabang,COALESCE(am.kode_group2,n.kode_group2) kode_group2,
                    n.no_rekening,COALESCE(n.baki_debet,0) baki_debet,COALESCE(n.nilai_ckpn,0) nilai_ckpn
                FROM nominatif n
                LEFT JOIN ao_key_map am
                    ON am.kode_kantor=LPAD(CAST(n.kode_cabang AS CHAR),3,'0')
                    AND am.kode_sumber=TRIM(n.kode_group2)
                WHERE n.created=:closing_date {$closingDpdScope} {$scopeClosing}
            ), porto_closing AS (
                SELECT kode_cabang,kode_group2,COUNT(*) noa_closing,SUM(baki_debet) porto_closing,SUM(nilai_ckpn) ckpn_closing
                FROM closing_accounts GROUP BY kode_cabang,kode_group2
            ), porto_actual AS (
                SELECT c.kode_cabang,c.kode_group2,
                    COUNT(n.no_rekening) noa_actual,SUM(COALESCE(n.baki_debet,0)) porto_actual,
                    SUM(COALESCE(n.nilai_ckpn,0)) ckpn_actual,
                    SUM(CASE WHEN UPPER(TRIM(CAST(n.kolektibilitas AS CHAR))) IN ('L','1') AND COALESCE(n.hari_menunggak,0) BETWEEN 0 AND 7 THEN 1 ELSE 0 END) noa_0_7,
                    SUM(CASE WHEN UPPER(TRIM(CAST(n.kolektibilitas AS CHAR))) IN ('L','1') AND COALESCE(n.hari_menunggak,0) BETWEEN 0 AND 7 THEN COALESCE(n.baki_debet,0) ELSE 0 END) nominal_0_7,
                    SUM(CASE WHEN UPPER(TRIM(CAST(n.kolektibilitas AS CHAR))) IN ('L','1') AND COALESCE(n.hari_menunggak,0) BETWEEN 8 AND 30 THEN 1 ELSE 0 END) noa_8_30,
                    SUM(CASE WHEN UPPER(TRIM(CAST(n.kolektibilitas AS CHAR))) IN ('L','1') AND COALESCE(n.hari_menunggak,0) BETWEEN 8 AND 30 THEN COALESCE(n.baki_debet,0) ELSE 0 END) nominal_8_30,
                    SUM(CASE WHEN UPPER(TRIM(CAST(n.kolektibilitas AS CHAR))) IN ('DP','DPK','2') AND COALESCE(n.hari_menunggak,0) BETWEEN 0 AND 30 THEN 1 ELSE 0 END) noa_dp,
                    SUM(CASE WHEN UPPER(TRIM(CAST(n.kolektibilitas AS CHAR))) IN ('DP','DPK','2') AND COALESCE(n.hari_menunggak,0) BETWEEN 0 AND 30 THEN COALESCE(n.baki_debet,0) ELSE 0 END) nominal_dp,
                    SUM(CASE WHEN UPPER(TRIM(CAST(n.kolektibilitas AS CHAR))) IN ('KL','D','M') THEN 1 ELSE 0 END) noa_npl,
                    SUM(CASE WHEN UPPER(TRIM(CAST(n.kolektibilitas AS CHAR))) IN ('KL','D','M') THEN COALESCE(n.baki_debet,0) ELSE 0 END) nominal_npl,
                    SUM(CASE WHEN COALESCE(n.hari_menunggak,0)>30 THEN 1 ELSE 0 END) noa_flow_fe
                FROM closing_accounts c
                LEFT JOIN nominatif n ON n.no_rekening=c.no_rekening AND n.created=:actual_cohort
                GROUP BY c.kode_cabang,c.kode_group2
            ), realisasi_ao AS (
                SELECT LPAD(CAST(n.kode_cabang AS CHAR),3,'0') kode_cabang,COALESCE(am.kode_group2,n.kode_group2) kode_group2,
                    COUNT(DISTINCT n.no_rekening) noa_realisasi,
                    SUM(COALESCE(n.jml_pinjaman,0)) realisasi,
                    SUM(COALESCE(n.baki_debet,0)) bd_realisasi_actual,
                    SUM(COALESCE(n.nilai_ckpn,0)) ckpn_realisasi_actual
                FROM nominatif n
                LEFT JOIN ao_key_map am
                    ON am.kode_kantor=LPAD(CAST(n.kode_cabang AS CHAR),3,'0')
                    AND am.kode_sumber=TRIM(n.kode_group2)
                WHERE n.created=:actual_realisasi_date {$scopeActual}
                    AND STR_TO_DATE(REPLACE(CAST(n.tgl_realisasi AS CHAR),'-',''),'%Y%m%d')>:closing_realisasi
                    AND STR_TO_DATE(REPLACE(CAST(n.tgl_realisasi AS CHAR),'-',''),'%Y%m%d')<=:actual_realisasi
                GROUP BY LPAD(CAST(n.kode_cabang AS CHAR),3,'0'),COALESCE(am.kode_group2,n.kode_group2)
            ), daftar_ao AS (
                SELECT kode_cabang,kode_group2 FROM porto_closing
                UNION SELECT kode_cabang,kode_group2 FROM realisasi_ao WHERE realisasi<>0
            )
            SELECT d.kode_cabang,COALESCE(kk.nama_kantor,d.kode_cabang) nama_kantor,d.kode_group2,
                COALESCE(NULLIF(TRIM(a.nama_ao),''),d.kode_group2) nama_ao,
                a.id_peg,COALESCE(a.status,0) status_ao,
                COALESCE(c.noa_closing,0) noa_closing,COALESCE(c.porto_closing,0) porto_closing,
                COALESCE(r.noa_realisasi,0) noa_realisasi,COALESCE(r.realisasi,0) realisasi,
                COALESCE(r.bd_realisasi_actual,0) bd_realisasi_actual,
                COALESCE(x.noa_0_7,0) noa_0_7,COALESCE(x.nominal_0_7,0) nominal_0_7,
                COALESCE(x.noa_8_30,0) noa_8_30,COALESCE(x.nominal_8_30,0) nominal_8_30,
                COALESCE(x.noa_dp,0) noa_dp,COALESCE(x.nominal_dp,0) nominal_dp,
                COALESCE(x.noa_npl,0) noa_npl,COALESCE(x.nominal_npl,0) nominal_npl,
                COALESCE(x.noa_actual,0)+COALESCE(r.noa_realisasi,0) noa_actual,
                COALESCE(x.porto_actual,0)+COALESCE(r.bd_realisasi_actual,0) porto_actual,
                ROUND(COALESCE(x.nominal_npl,0)/NULLIF(COALESCE(x.porto_actual,0)+COALESCE(r.bd_realisasi_actual,0),0)*100,2) persen_npl,
                COALESCE(c.ckpn_closing,0) ckpn_closing,
                COALESCE(x.ckpn_actual,0)+COALESCE(r.ckpn_realisasi_actual,0) ckpn_actual,
                COALESCE(x.ckpn_actual,0)+COALESCE(r.ckpn_realisasi_actual,0)-COALESCE(c.ckpn_closing,0) selisih_ckpn,
                COALESCE(x.porto_actual,0)+COALESCE(r.bd_realisasi_actual,0)-COALESCE(c.porto_closing,0) growth,
                ROUND((COALESCE(x.porto_actual,0)+COALESCE(r.bd_realisasi_actual,0)-COALESCE(c.porto_closing,0))/NULLIF(COALESCE(c.porto_closing,0),0)*100,2) growth_persen,
                COALESCE(x.porto_actual,0)+COALESCE(r.bd_realisasi_actual,0)-COALESCE(c.porto_closing,0) run_off,
                COALESCE(x.noa_flow_fe,0) noa_flow_fe
            FROM daftar_ao d
            LEFT JOIN porto_closing c ON c.kode_cabang=d.kode_cabang AND c.kode_group2=d.kode_group2
            LEFT JOIN porto_actual x ON x.kode_cabang=d.kode_cabang AND x.kode_group2=d.kode_group2
            LEFT JOIN realisasi_ao r ON r.kode_cabang=d.kode_cabang AND r.kode_group2=d.kode_group2
            LEFT JOIN ao_master a ON a.kode_kantor=d.kode_cabang AND a.kode_group2=d.kode_group2
            LEFT JOIN kode_kantor kk ON kk.kode_kantor=d.kode_cabang
            ORDER BY CASE WHEN a.kode_group2 IS NULL OR COALESCE(a.status,0)=0 THEN 0 ELSE 1 END,d.kode_cabang,d.kode_group2
        ";
        try {
            $stmt=$this->pdo->prepare($sql);
            foreach($params as $key=>$value) $stmt->bindValue($key,$value);
            $stmt->execute();
            $data=$stmt->fetchAll(PDO::FETCH_ASSOC);
            $total=['kode_cabang'=>'ALL','nama_kantor'=>'GRAND TOTAL','kode_group2'=>'ALL','nama_ao'=>count($data).' AO'];
            foreach(['noa_closing','porto_closing','noa_realisasi','realisasi','noa_0_7','nominal_0_7','noa_8_30','nominal_8_30','noa_dp','nominal_dp','noa_npl','nominal_npl','noa_actual','porto_actual','ckpn_closing','ckpn_actual','selisih_ckpn','growth','run_off','noa_flow_fe'] as $field){$total[$field]=array_sum(array_map(fn($row)=>(float)($row[$field]??0),$data));}
            $total['persen_npl']=$total['porto_actual']?round($total['nominal_npl']/$total['porto_actual']*100,2):0;
            $total['growth_persen']=$total['porto_closing']?round($total['growth']/$total['porto_closing']*100,2):0;
            return sendResponse(200,'Sukses load kelolaan AO BE',['data'=>$data,'grand_total'=>$total,'periode'=>['closing_date'=>$closing,'harian_date'=>$actual],'kelolaan_scope'=>$kelolaanScope]);
        } catch(Exception $e){return sendResponse(500,'Error: '.$e->getMessage());}
    }

    public function getDetailKelolaanAoBe($input = [])
    {
        $b=is_array($input)?$input:[];
        $actual=$b['harian_date']??date('Y-m-d');
        $closing=$b['closing_date']??date('Y-m-d',strtotime('last day of previous month',strtotime($actual)));
        $vaPosition=date('Y-m-t',strtotime($actual));
        $kode=str_pad((string)($b['kode_kantor']??''),3,'0',STR_PAD_LEFT);
        $ao=(string)($b['kode_ao']??'');
        $bucket=strtoupper((string)($b['bucket']??'ALL'));
        $status=strtoupper((string)($b['status_bayar']??'ALL'));
        $kelolaanScope=strtoupper(trim((string)($b['kelolaan_scope']??'SC')));
        if($kode===''||$kode==='000'||$ao===''||$ao==='ALL') return sendResponse(400,'Kode kantor dan AO wajib diisi');
        $where=[
            "c.created=:closing_posisi",
            "LPAD(CAST(c.kode_cabang AS CHAR),3,'0')=:kode",
            "(TRIM(c.kode_group2)=:ao_code OR EXISTS (
                SELECT 1 FROM ao_kredit ao_match
                WHERE (ao_match.kode_group2=:ao_master_code OR TRIM(ao_match.id_peg)=TRIM(:ao_master_id_peg))
                  AND (TRIM(ao_match.kode_group2)=TRIM(c.kode_group2) OR TRIM(ao_match.id_peg)=TRIM(c.kode_group2))
                  AND LPAD(CAST(ao_match.kode_kantor AS CHAR),3,'0')=LPAD(CAST(c.kode_cabang AS CHAR),3,'0')
            ))"
        ];
        if($kelolaanScope!=='ALL')$where[]="COALESCE(c.hari_menunggak,0) BETWEEN 0 AND 30";
        if($bucket==='0_7')$where[]="UPPER(TRIM(CAST(n.kolektibilitas AS CHAR))) IN ('L','1') AND COALESCE(n.hari_menunggak,0) BETWEEN 0 AND 7";
        elseif($bucket==='8_30')$where[]="UPPER(TRIM(CAST(n.kolektibilitas AS CHAR))) IN ('L','1') AND COALESCE(n.hari_menunggak,0) BETWEEN 8 AND 30";
        elseif($bucket==='DP')$where[]="UPPER(TRIM(CAST(n.kolektibilitas AS CHAR))) IN ('DP','DPK','2') AND COALESCE(n.hari_menunggak,0) BETWEEN 0 AND 30";
        elseif($bucket==='NPL')$where[]="UPPER(TRIM(CAST(n.kolektibilitas AS CHAR))) IN ('KL','D','M')";
        if($status==='SUDAH')$where[]="COALESCE(tx.total_bayar,0)>0";
        elseif($status==='BELUM')$where[]="COALESCE(tx.total_bayar,0)<=0";
        $realisasiDate="STR_TO_DATE(REPLACE(CAST(COALESCE(n.tgl_realisasi,c.tgl_realisasi) AS CHAR),'-',''),'%Y%m%d')";
        $sql="SELECT c.no_rekening,COALESCE(n.nama_nasabah,c.nama_nasabah) nama_nasabah,COALESCE(n.alamat,c.alamat) alamat,
                    COALESCE(n.kode_produk,c.kode_produk) kode_produk,c.kode_group1,c.kode_group2,
                    c.kolektibilitas kolektibilitas_closing,c.hari_menunggak hari_menunggak_closing,c.baki_debet baki_debet_closing,
                    n.kolektibilitas,n.hari_menunggak,n.hari_menunggak_pokok,n.hari_menunggak_bunga,
                    n.tunggakan_pokok,n.tunggakan_bunga,
                    COALESCE(n.tunggakan_pokok,0)+COALESCE(n.tunggakan_bunga,0) total_tunggakan,
                    n.jml_pinjaman,COALESCE(n.baki_debet,0) baki_debet,n.nilai_ckpn,
                    COALESCE(tb.saldo_akhir,0) saldo_tabungan,
                    COALESCE(va.va_mandiri,'') va_mandiri,COALESCE(va.va_permata,'') va_permata,
                    COALESCE(n.tgl_jatuh_tempo,c.tgl_jatuh_tempo) tgl_jatuh_tempo,{$realisasiDate} tanggal_realisasi,
                    COALESCE(tx.total_bayar,0) total_bayar,tx.tgl_bayar_terakhir,
                    CASE WHEN COALESCE(tx.total_bayar,0)>0 THEN 'SUDAH BAYAR'
                         WHEN COALESCE(n.tgl_jatuh_tempo,c.tgl_jatuh_tempo)<:actual_due_status THEN 'LEWAT TANGGAL BAYAR / BELUM BAYAR'
                         ELSE 'BELUM JATUH TANGGAL BAYAR' END status_bayar,
                    CASE WHEN n.no_rekening IS NULL OR COALESCE(n.baki_debet,0)<=0 THEN 'LUNAS'
                         WHEN COALESCE(n.hari_menunggak,0)>30 THEN 'FLOW KE FE' ELSE 'TETAP KELOLAAN' END status_flow,
                    CASE WHEN {$realisasiDate} IS NULL THEN 'EXISTING'
                         WHEN TIMESTAMPDIFF(MONTH,DATE_FORMAT({$realisasiDate},'%Y-%m-01'),DATE_FORMAT(:actual_cohort_label,'%Y-%m-01'))=0 THEN 'REALISASI BARU'
                         WHEN TIMESTAMPDIFF(MONTH,DATE_FORMAT({$realisasiDate},'%Y-%m-01'),DATE_FORMAT(:actual_cohort_mob,'%Y-%m-01'))=1 THEN 'FPD'
                         WHEN TIMESTAMPDIFF(MONTH,DATE_FORMAT({$realisasiDate},'%Y-%m-01'),DATE_FORMAT(:actual_cohort_existing,'%Y-%m-01')) BETWEEN 2 AND 6 THEN 'MOB'
                         ELSE 'EXISTING' END status_cohort
              FROM nominatif c
              LEFT JOIN nominatif n ON n.no_rekening=c.no_rekening AND n.created=:actual_posisi
              LEFT JOIN tabungan tb ON tb.no_rekening=COALESCE(n.norek_tabungan,c.norek_tabungan)
              LEFT JOIN (SELECT no_rekening,MAX(va_mandiri) va_mandiri,MAX(va_permata) va_permata
                         FROM nominatif_proyeksi_va WHERE created=:va_position GROUP BY no_rekening) va ON va.no_rekening=c.no_rekening
              LEFT JOIN (SELECT no_rekening,MAX(tgl_trans) tgl_bayar_terakhir,
                                SUM(COALESCE(angsuran_pokok,0)+COALESCE(angsuran_bunga,0)-COALESCE(diskon_bunga,0)) total_bayar
                         FROM transaksi_kredit WHERE tgl_trans>:closing_transaksi AND tgl_trans<=:actual_transaksi GROUP BY no_rekening) tx ON tx.no_rekening=n.no_rekening
              WHERE ".implode(' AND ',$where)." ORDER BY FIELD(status_flow,'FLOW KE FE','TETAP KELOLAAN','LUNAS'),status_bayar ASC,COALESCE(n.baki_debet,c.baki_debet) DESC,c.no_rekening";
        try {
            $stmt=$this->pdo->prepare($sql);
            foreach([':actual_posisi'=>$actual,':closing_posisi'=>$closing,':va_position'=>$vaPosition,':closing_transaksi'=>$closing,':actual_transaksi'=>$actual,':actual_due_status'=>$actual,':actual_cohort_label'=>$actual,':actual_cohort_mob'=>$actual,':actual_cohort_existing'=>$actual,':kode'=>$kode,':ao_code'=>$ao,':ao_master_code'=>$ao,':ao_master_id_peg'=>$ao] as $key=>$value)$stmt->bindValue($key,$value);
            $stmt->execute();
            $data=$stmt->fetchAll(PDO::FETCH_ASSOC);
            $bucketDpd=static function($value):array{
                $dpd=max(0,(int)($value??0));
                if($dpd===0)return ['code'=>'A','label'=>'DPD 0','tag'=>'SC'];
                if($dpd<=30)return ['code'=>'B','label'=>'DPD 1-30','tag'=>'SC'];
                if($dpd<=60)return ['code'=>'C','label'=>'DPD 31-60','tag'=>'FE'];
                if($dpd<=90)return ['code'=>'D','label'=>'DPD 61-90','tag'=>'FE'];
                if($dpd<=120)return ['code'=>'E','label'=>'DPD 91-120','tag'=>'FE'];
                if($dpd<=150)return ['code'=>'F','label'=>'DPD 121-150','tag'=>'FE'];
                if($dpd<=180)return ['code'=>'G','label'=>'DPD 151-180','tag'=>'FE'];
                if($dpd<=210)return ['code'=>'H','label'=>'DPD 181-210','tag'=>'BE'];
                if($dpd<=240)return ['code'=>'I','label'=>'DPD 211-240','tag'=>'BE'];
                if($dpd<=270)return ['code'=>'J','label'=>'DPD 241-270','tag'=>'BE'];
                if($dpd<=300)return ['code'=>'K','label'=>'DPD 271-300','tag'=>'BE'];
                if($dpd<=330)return ['code'=>'L','label'=>'DPD 301-330','tag'=>'BE'];
                if($dpd<=360)return ['code'=>'M','label'=>'DPD 331-360','tag'=>'BE'];
                return ['code'=>'N','label'=>'DPD >360','tag'=>'BE'];
            };
            $summary=['total_noa'=>count($data),'sudah_bayar'=>0,'belum_bayar'=>0,'perbaikan'=>0,'pemburukan'=>0,'restruk'=>0,'total_baki'=>0,'total_bayar'=>0,'total_tunggakan'=>0];
            foreach($data as &$row){
                $closingBucket=$bucketDpd($row['hari_menunggak_closing']??0);
                $actualBucket=$bucketDpd($row['hari_menunggak']??0);
                $row['bucket_closing']=$closingBucket['label'];
                $row['bucket_actual']=$actualBucket['label'];
                $row['tag_closing']=$closingBucket['tag'];
                $row['tag_actual']=$actualBucket['tag'];
                $steps=ord($actualBucket['code'])-ord($closingBucket['code']);
                if($steps>0){$movement='PEMBURUKAN '.$steps.' BUCKET';$summary['pemburukan']++;}
                elseif($steps<0){$movement='PERBAIKAN '.abs($steps).' BUCKET';$summary['perbaikan']++;}
                else{$movement='TETAP '.$actualBucket['label'];}
                if(in_array($closingBucket['tag'],['FE','BE'],true)&&$actualBucket['tag']==='SC')$movement='BACKFLOW DARI '.$closingBucket['tag'].' · '.$movement;
                if(empty($row['kolektibilitas'])||(float)$row['baki_debet']<=0)$statusRekening='LUNAS';
                elseif((float)$row['baki_debet']>(float)$row['baki_debet_closing']){$statusRekening='RESTRUK';$summary['restruk']++;}
                else{$statusRekening=$movement;}
                $row['pergerakan_bucket']=$movement;
                $row['status_rekening']=$statusRekening;
                $row['status_flow']=$statusRekening;
                $summary[$row['status_bayar']==='SUDAH BAYAR'?'sudah_bayar':'belum_bayar']++;
                $summary['total_baki']+=(float)$row['baki_debet'];
                $summary['total_bayar']+=(float)$row['total_bayar'];
                $summary['total_tunggakan']+=(float)$row['total_tunggakan'];
            }
            unset($row);
            return sendResponse(200,'Sukses load detail kelolaan AO BE',['data'=>$data,'summary'=>$summary,'va_position'=>$vaPosition]);
        } catch(Exception $e){return sendResponse(500,'Error: '.$e->getMessage());}
    }

    public function getDetailRealisasiAO($input = [])
    {
        set_time_limit(300);
        ini_set('memory_limit', '1024M');

        $b = is_array($input) ? $input : (json_decode(file_get_contents('php://input'), true) ?: []);

        $harian_date = $b['harian_date'] ?? date('Y-m-d');

        // Default closing_date = last day of previous month dari harian_date
        $closing_date = $b['closing_date'] ?? date('Y-m-d', strtotime('last day of previous month', strtotime($harian_date)));

        $kode_ao = $b['kode_ao'] ?? null;
        $kode_trans_filter = trim((string)($b['kode_trans'] ?? ''));
        if (!in_array($kode_trans_filter, ['', '110', '080'], true)) {
            $kode_trans_filter = '';
        }

        $kode_kantor = $b['kode_kantor'] ?? null;
        $korwil = strtoupper(trim($b['korwil'] ?? ''));
        $kode_kantor_norm = $kode_kantor ? str_pad((string)$kode_kantor, 3, '0', STR_PAD_LEFT) : null;
        $is_konsolidasi = empty($kode_kantor) || $kode_kantor === '000' || strtolower((string)$kode_kantor) === 'konsolidasi';
        $korwilRanges = [
            'SEMARANG' => ['001', '007'],
            'SOLO' => ['008', '014'],
            'BANYUMAS' => ['015', '021'],
            'PEKALONGAN' => ['022', '028'],
        ];
        $korwilRange = $korwilRanges[$korwil] ?? null;

        if (!$harian_date || !$closing_date) {
            return sendResponse(400, "Parameter harian_date / closing_date tidak lengkap");
        }

        if (!$kode_ao || strtoupper((string)$kode_ao) === 'ALL') {
            return sendResponse(400, "Parameter kode_ao wajib diisi untuk detail realisasi AO");
        }

        try {
            /*
            * =========================
            * MASTER AO
            * =========================
            * Supaya modal tetap punya data AO walaupun realisasi kosong.
            */
            $sqlAo = "
                SELECT
                    LPAD(CAST(ao.kode_kantor AS CHAR), 3, '0') AS kode_kantor,
                    COALESCE(kk.nama_kantor, LPAD(CAST(ao.kode_kantor AS CHAR), 3, '0')) AS nama_kantor,
                    ao.kode_group2 AS kode_ao,
                    COALESCE(NULLIF(TRIM(ao.nama_ao), ''), ao.kode_group2) AS nama_ao,
                    ao.status
                FROM ao_kredit ao
                LEFT JOIN kode_kantor kk
                    ON LPAD(CAST(ao.kode_kantor AS CHAR), 3, '0') = kk.kode_kantor
                WHERE (TRIM(CAST(ao.kode_group2 AS CHAR)) = TRIM(CAST(:master_kode_ao AS CHAR))
                       OR TRIM(CAST(ao.id_peg AS CHAR)) = TRIM(CAST(:master_id_peg AS CHAR)))
            ";

            // Identitas AO lintas kantor; kode_kantor hanya untuk lokasi transaksi.
            $sqlAo .= " ORDER BY (ao.status = 1) DESC, ao.id DESC LIMIT 1";

            $stmtAo = $this->pdo->prepare($sqlAo);
            $stmtAo->bindValue(':master_kode_ao', $kode_ao);
            $stmtAo->bindValue(':master_id_peg', $kode_ao);

            $stmtAo->execute();
            $masterAo = $stmtAo->fetch(PDO::FETCH_ASSOC) ?: null;

            /*
            * =========================
            * DETAIL TRANSAKSI REALISASI DAN TOP UP
            * =========================
            * Kode 110 untuk realisasi kredit baru, kode 080 untuk top up.
            */
            $where = [];
            $params = [];

            $where[] = "t1.tanggal_realisasi > :closing_date";
            $where[] = "t1.tanggal_realisasi <= :harian_date";
            $where[] = "LPAD(TRIM(CAST(t1.kode_trans AS CHAR)), 3, '0') IN ('110', '080')";
            if ($kode_trans_filter !== '') {
                $where[] = "LPAD(TRIM(CAST(t1.kode_trans AS CHAR)), 3, '0') = :kode_trans";
                $params[':kode_trans'] = $kode_trans_filter;
            }
            $aoSourceSql = "COALESCE(NULLIF(TRIM(n.kode_group2), ''), NULLIF(TRIM(t1.kode_group2), ''))";
            $branchSourceSql = "COALESCE(LPAD(CAST(n.kode_cabang AS CHAR), 3, '0'), LPAD(CAST(t1.kode_kantor AS CHAR), 3, '0'))";
            $where[] = "(
                TRIM(CAST({$aoSourceSql} AS CHAR)) = TRIM(CAST(:kode_ao AS CHAR))
                OR EXISTS (
                    SELECT 1 FROM ao_kredit ao_filter
                    WHERE (TRIM(CAST(ao_filter.kode_group2 AS CHAR)) = TRIM(:kode_ao_master)
                           OR TRIM(CAST(ao_filter.id_peg AS CHAR)) = TRIM(:kode_ao_id_peg))
                      AND (TRIM(CAST(ao_filter.id_peg AS CHAR)) = TRIM(CAST({$aoSourceSql} AS CHAR))
                           OR TRIM(CAST(ao_filter.kode_group2 AS CHAR)) = TRIM(CAST({$aoSourceSql} AS CHAR)))
                )
            )";

            $params[':closing_date'] = $closing_date;
            $params[':harian_date']  = $harian_date;
            $params[':kode_ao']      = $kode_ao;
            $params[':kode_ao_master'] = $kode_ao;
            $params[':kode_ao_id_peg'] = $kode_ao;

            if (!$is_konsolidasi) {
                $where[] = "{$branchSourceSql} = :kode_kantor";
                $params[':kode_kantor'] = $kode_kantor_norm;
            } elseif ($korwilRange) {
                $where[] = "{$branchSourceSql} BETWEEN :korwil_awal AND :korwil_akhir";
                $params[':korwil_awal'] = $korwilRange[0];
                $params[':korwil_akhir'] = $korwilRange[1];
            }

            $whereSql = implode(" AND ", $where);

            $sql = "
                SELECT
                    t1.no_rekening,
                    COALESCE(t1.nama_nasabah, n.nama_nasabah, '-') AS nama_nasabah,
                    n.alamat,
                    t1.realisasi_pokok AS plafond,
                    t1.tanggal_realisasi,
                    LPAD(TRIM(CAST(t1.kode_trans AS CHAR)), 3, '0') AS kode_trans,
                    CASE WHEN LPAD(TRIM(CAST(t1.kode_trans AS CHAR)), 3, '0') = '080' THEN 'TOP UP' ELSE 'REALISASI KREDIT' END AS status_transaksi,

                    {$branchSourceSql} AS kode_kantor,
                    COALESCE(k.nama_kantor, {$branchSourceSql}) AS nama_kantor,

                    n.kode_group1 AS kode_kankas,
                    COALESCE(kks.deskripsi_group1, n.kode_group1) AS nama_kankas,

                    COALESCE(NULLIF(TRIM(:kode_ao_display), ''), {$aoSourceSql}) AS kode_ao,
                    COALESCE(NULLIF(TRIM(:kode_ao_nama_fallback), ''), {$aoSourceSql}) AS nama_ao,

                    n.kode_produk,
                 
                    n.baki_debet,
                    n.hari_menunggak
                FROM update_realisasi_kredit t1
                LEFT JOIN nominatif n
                    ON t1.no_rekening = n.no_rekening
                    AND DATE(n.created) = :posisi_date
                LEFT JOIN kode_kantor k
                    ON {$branchSourceSql} = k.kode_kantor
                LEFT JOIN kankas kks
                    ON n.kode_group1 = kks.kode_group1
                    AND LPAD(CAST(n.kode_cabang AS CHAR), 3, '0') = LPAD(CAST(kks.kode_kantor AS CHAR), 3, '0')
                WHERE {$whereSql}
                ORDER BY
                    t1.tanggal_realisasi DESC,
                    t1.realisasi_pokok DESC,
                    t1.no_rekening ASC
            ";

            $stmt = $this->pdo->prepare($sql);

            $stmt->bindValue(':posisi_date', $harian_date);
            $stmt->bindValue(':kode_ao_display', $masterAo['kode_ao'] ?? $kode_ao);
            $stmt->bindValue(':kode_ao_nama_fallback', $masterAo['nama_ao'] ?? $kode_ao);

            foreach ($params as $key => $val) {
                $stmt->bindValue($key, $val);
            }

            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $summary = [
                'total_noa'       => 0,
                'total_realisasi' => 0,
                'total_noa_topup' => 0,
                'total_topup'     => 0,
            ];

            foreach ($data as $row) {
                $summary['total_noa']++;
                $summary['total_realisasi'] += (float)($row['plafond'] ?? 0);
                if ((string)($row['kode_trans'] ?? '') === '080') {
                    $summary['total_noa_topup']++;
                    $summary['total_topup'] += (float)($row['plafond'] ?? 0);
                }
            }

            return sendResponse(200, "Sukses load detail realisasi AO", [
                'posisi_data' => $harian_date,
                'periode' => [
                    'closing_date' => $closing_date,
                    'harian_date'  => $harian_date,
                ],
                'filter_aktif' => [
                    'kode_kantor' => $kode_kantor ?? 'ALL',
                    'korwil'      => $korwil ?: 'ALL',
                    'kode_ao'     => $kode_ao,
                ],
                'ao' => $masterAo,
                'summary' => $summary,
                'data' => $data,
            ]);
        } catch (Exception $e) {
            return sendResponse(500, "Error: " . $e->getMessage());
        }
    }

    public function getRekapMob6Bulan($input = null, bool $canViewSavings = false, bool $canExportDetail = false) {
        set_time_limit(300); 
        ini_set('memory_limit', '512M');
        
        // --- 1. SETUP & REQUEST BODY ---
        $b = is_array($input) ? $input : (json_decode(file_get_contents('php://input'), true) ?: []);
        $harian_date = $b['harian_date'] ?? date('Y-m-d'); 
        $modeHitung = strtolower(trim((string)($b['hitung_berdasarkan'] ?? $b['tipe_saldo'] ?? 'saldo_bank')));
        $colValue = ($modeHitung === 'saldo_bank') ? 'saldo_bank' : 'baki_debet';
        
        // Fitur dinamis grouping: 'bulan', 'ao', atau 'kankas'
        $rekap_by = $b['rekap_by'] ?? 'bulan'; 
        
        // Panggil Helper Filter (PENTING: pakai prefix 'n' karena kita mau JOIN)
        $filterData = buildBankFilters($b, 'n', true);
        $filterSql  = $filterData['sql'];
        $paramsBind = $filterData['params'];
        $statusJatuhTempo = strtoupper(trim((string)($b['status_jatuh_tempo'] ?? 'ALL')));
        $jatuhTempoSql = '';
        if ($statusJatuhTempo === 'SUDAH_LEWAT') {
            $jatuhTempoSql = ' AND n.tgl_jatuh_tempo IS NOT NULL AND DAY(n.tgl_jatuh_tempo) <= DAY(:mob_due_date)';
        } elseif ($statusJatuhTempo === 'BELUM_LEWAT') {
            $jatuhTempoSql = ' AND n.tgl_jatuh_tempo IS NOT NULL AND DAY(n.tgl_jatuh_tempo) > DAY(:mob_due_date)';
        } else {
            $statusJatuhTempo = 'ALL';
        }

        // --- 2. TENTUKAN RANGE REALISASI ---
        $tgl_data_obj = new DateTime($harian_date);
        
        $end_obj = clone $tgl_data_obj;
        $end_obj->modify('last day of previous month');
        $end_date_realisasi = $end_obj->format('Y-m-d');

        $start_obj = clone $end_obj;
        $start_obj->modify('first day of this month');
        $start_obj->modify('-5 months');
        $start_date_realisasi = $start_obj->format('Y-m-d');

        // --- 3. QUERY UTAMA NOMINATIF (Dengan JOIN) ---
        $sql = "SELECT 
                    n.kode_cabang, 
                    n.kode_group1,
                    n.kode_group2,
                    (SELECT ao.nama_ao
                     FROM ao_kredit ao
                     WHERE NULLIF(TRIM(CAST(ao.kode_kantor AS CHAR)), '') IS NOT NULL
                       AND NULLIF(TRIM(CAST(n.kode_cabang AS CHAR)), '') IS NOT NULL
                       AND TRIM(LEADING '0' FROM TRIM(CAST(ao.kode_kantor AS CHAR))) =
                           TRIM(LEADING '0' FROM TRIM(CAST(n.kode_cabang AS CHAR)))
                       AND NULLIF(TRIM(CAST(n.kode_group2 AS CHAR)), '') IS NOT NULL
                       AND (TRIM(CAST(ao.kode_group2 AS CHAR)) = TRIM(CAST(n.kode_group2 AS CHAR))
                            OR TRIM(CAST(ao.id_peg AS CHAR)) = TRIM(CAST(n.kode_group2 AS CHAR)))
                     ORDER BY CASE WHEN TRIM(CAST(ao.kode_group2 AS CHAR)) = TRIM(CAST(n.kode_group2 AS CHAR)) THEN 0 ELSE 1 END,
                              ao.nama_ao ASC, ao.id_peg ASC
                     LIMIT 1) as nama_ao,
                    (SELECT kk.deskripsi_group1
                     FROM kankas kk
                     WHERE TRIM(CAST(kk.kode_group1 AS CHAR)) = TRIM(CAST(n.kode_group1 AS CHAR))
                       AND TRIM(LEADING '0' FROM TRIM(CAST(kk.kode_kantor AS CHAR))) =
                           TRIM(LEADING '0' FROM TRIM(CAST(n.kode_cabang AS CHAR)))
                     ORDER BY kk.deskripsi_group1 ASC
                     LIMIT 1) as nama_kankas,
                    n.tgl_realisasi,
                    n.jml_pinjaman as plafond, 
                    n.{$colValue} as os,            
                    n.hari_menunggak
                FROM nominatif n
                WHERE DATE(n.created) = :harian_date
                AND n.tgl_realisasi BETWEEN :start_date AND :end_date
                {$jatuhTempoSql}
                {$filterSql}"; 

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':harian_date', $harian_date);
            $stmt->bindValue(':start_date', $start_date_realisasi);
            $stmt->bindValue(':end_date', $end_date_realisasi);
            if ($jatuhTempoSql !== '') {
                $stmt->bindValue(':mob_due_date', $harian_date);
            }
            
            // Eksekusi Parameter Dinamis
            foreach ($paramsBind as $key => $val) {
                $stmt->bindValue($key, $val);
            }

            $stmt->execute();
            
            // --- 4. DATA PROCESSING (Grouping Dinamis) ---
            $grouped = [];
            $report_year  = (int)$tgl_data_obj->format('Y');
            $report_month = (int)$tgl_data_obj->format('n');

            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $real_time   = strtotime($row['tgl_realisasi']);
                $real_month  = (int)date('n', $real_time);
                $real_year   = (int)date('Y', $real_time);
                $label_bulan = date('Y-m', $real_time);

                // Tetap pastikan hanya data MOB 1-6 yang diambil
                $mob = (($report_year - $real_year) * 12) + ($report_month - $real_month);
                if ($mob < 1 || $mob > 6) continue; 

                // --- TENTUKAN KEY GROUPING ---
                if ($rekap_by === 'ao') {
                    $group_key  = $row['kode_group2'] ?: 'UNKNOWN_AO';
                    $group_name = $row['nama_ao'] ? $row['nama_ao'] : 'AO belum terpetakan';
                } elseif ($rekap_by === 'kankas') {
                    $group_key  = $row['kode_group1'] ?: 'UNKNOWN_KANKAS';
                    $group_name = $row['nama_kankas'] ? $row['nama_kankas'] : ($row['kode_group1'] ?: 'TANPA KANKAS');
                } else {
                    // Default Rekap By Bulan Realisasi
                    $group_key  = $label_bulan; 
                    $group_name = $label_bulan;
                }

                if (!isset($grouped[$group_key])) {
                    $grouped[$group_key] = [
                        'group_id'        => $group_key,
                        'group_name'      => $group_name,
                        'total_plafond'   => 0,
                        'buckets'         => []
                    ];
                    
                    // Kalau mode bulan, kita selipkan atribut "mob" ke response
                    if ($rekap_by === 'bulan') {
                        $grouped[$group_key]['mob'] = $mob;
                    }

                    $bk = ['0', '1 - 7', '8 - 14', '15 - 21', '22 - 30', '31 - 60', '61 - 90', '> 90'];
                    foreach($bk as $k) $grouped[$group_key]['buckets'][$k] = ['os'=>0, 'noa'=>0];
                }

                $grouped[$group_key]['total_plafond'] += (float)$row['plafond'];
                
                $dpd = (int)$row['hari_menunggak'];
                $bucketKey = '0';
                if ($dpd > 0 && $dpd <= 7) $bucketKey = '1 - 7';
                elseif ($dpd > 7 && $dpd <= 14) $bucketKey = '8 - 14';
                elseif ($dpd > 14 && $dpd <= 21) $bucketKey = '15 - 21';
                elseif ($dpd > 21 && $dpd <= 30) $bucketKey = '22 - 30';
                elseif ($dpd > 30 && $dpd <= 60) $bucketKey = '31 - 60';
                elseif ($dpd > 60 && $dpd <= 90) $bucketKey = '61 - 90';
                elseif ($dpd > 90) $bucketKey = '> 90';

                $grouped[$group_key]['buckets'][$bucketKey]['os'] += (float)$row['os'];
                $grouped[$group_key]['buckets'][$bucketKey]['noa']++;
            }

            $final_data = array_values($grouped);
            
            // --- 5. SORTING DATA BIAR RAPI ---
            usort($final_data, function($a, $b) {
                return $a['group_name'] <=> $b['group_name']; // Sort by nama / bulan (Ascending)
            });

            // Ambil Dropdown Data dari Helper
            $dropdownData = getDropdownKankasAo($this->pdo, $b, true);

            return sendResponse(200, "Rekap MOB (Group by: $rekap_by)", [
                'posisi_data'     => $harian_date,
                'rekap_by'        => $rekap_by,
                'filter_aktif'    => [
                    'korwil'      => $b['korwil'] ?? null,
                    'kode_kantor' => $b['kode_kantor'] ?? 'ALL',
                    'kode_kankas' => $b['kode_kankas'] ?? 'ALL',
                    'kode_ao'     => $b['kode_ao'] ?? 'ALL',
                    'status_jatuh_tempo' => $statusJatuhTempo,
                    'hitung_berdasarkan' => $colValue
                ],
                'dropdown_lists'  => $dropdownData, 
                'buckets_order'   => ['0', '1 - 7', '8 - 14', '15 - 21', '22 - 30', '31 - 60', '61 - 90', '> 90'],
                'permissions' => [
                    'can_view_savings' => $canViewSavings,
                    'can_export_detail' => $canExportDetail,
                ],
                'data'            => $final_data
            ]);

        } catch (PDOException $e) {
            return sendResponse(500, "DB Error: " . $e->getMessage());
        }
    }

    public function getDetailMobDebitur($input = null, bool $canViewSavings = false, bool $canExportDetail = false) {
        $b = is_array($input) ? $input : (json_decode(file_get_contents('php://input'), true) ?: []);

        // --- REQUEST BODY ---
        // harian_date, bulan_realisasi, bucket_label, page
        // korwil, kode_kantor, kode_kankas, kode_ao

        $harian_date   = $b['harian_date'] ?? date('Y-m-d');
        $harianTimestamp = strtotime((string)$harian_date);
        $harian_date = $harianTimestamp !== false ? date('Y-m-d', $harianTimestamp) : date('Y-m-d');
        $closingDateInput = trim((string)($b['closing_date'] ?? ''));
        $closing_date = $closingDateInput !== '' && strtotime($closingDateInput) !== false
            ? date('Y-m-d', strtotime($closingDateInput))
            : date('Y-m-d', strtotime('last day of previous month', strtotime($harian_date)));
        $modeHitung = strtolower(trim((string)($b['hitung_berdasarkan'] ?? $b['tipe_saldo'] ?? 'saldo_bank')));
        $colValue = ($modeHitung === 'saldo_bank') ? 'saldo_bank' : 'baki_debet';
        $bln_realisasi = $b['bulan_realisasi'] ?? null; 
        $bucket_label  = isset($b['bucket_label']) ? (string)$b['bucket_label'] : null;
        $migrationState = strtoupper(trim((string)($b['migration_state'] ?? '')));
        $isMigrationState = in_array($migrationState, ['MIGRATED', 'NOT_MIGRATED'], true);
        $isAllExport   = !$isMigrationState && (!empty($b['export_all']) || strtoupper((string)$bln_realisasi) === 'ALL' || strtoupper((string)$bucket_label) === 'ALL');
        
        $page   = isset($b['page']) ? (int)$b['page'] : 1;
        $limit  = isset($b['limit']) ? max(1, min((int)$b['limit'], 50000)) : 10; 
        $offset = ($page - 1) * $limit;
        $includeTotal = !array_key_exists('include_total', $b)
            || filter_var($b['include_total'], FILTER_VALIDATE_BOOLEAN);
        $harianStart = $harian_date . ' 00:00:00';
        $harianEnd = date('Y-m-d', strtotime($harian_date . ' +1 day')) . ' 00:00:00';
        $transactionMonthStart = date('Y-m-01', strtotime($harian_date));
        $transactionMonthEnd = date('Y-m-01', strtotime($transactionMonthStart . ' +1 month'));

        if (!$isAllExport && (!$bln_realisasi || (($bucket_label === null || $bucket_label === '') && !$isMigrationState))) {
            return sendResponse(400, "Parameter 'bulan_realisasi' dan 'bucket_label' wajib diisi.");
        }

        // 1. Panggil Helper Filter (Gunakan prefix 'n' karena query JOIN)
        $filterData = buildBankFilters($b, 'n', true);
        $filterSql  = $filterData['sql'];
        $paramsBind = $filterData['params'];
        $statusJatuhTempo = strtoupper(trim((string)($b['status_jatuh_tempo'] ?? 'ALL')));
        $jatuhTempoSql = '';
        if ($statusJatuhTempo === 'SUDAH_LEWAT') {
            $jatuhTempoSql = 'AND n.tgl_jatuh_tempo IS NOT NULL AND DAY(n.tgl_jatuh_tempo) <= DAY(:mob_due_date)';
        } elseif ($statusJatuhTempo === 'BELUM_LEWAT') {
            $jatuhTempoSql = 'AND n.tgl_jatuh_tempo IS NOT NULL AND DAY(n.tgl_jatuh_tempo) > DAY(:mob_due_date)';
        } else {
            $statusJatuhTempo = 'ALL';
        }

        // 2. Mapping Bucket DPD
        $dpd_min = 0; $dpd_max = 99999;
        if ($isAllExport)                    { $dpd_min = null; $dpd_max = null; }
        elseif ($migrationState === 'NOT_MIGRATED') { $dpd_min = 0;  $dpd_max = 0; }
        elseif ($migrationState === 'MIGRATED')     { $dpd_min = 1;  $dpd_max = 99999; }
        elseif ($bucket_label === '0')       { $dpd_min = 0;  $dpd_max = 0; }
        elseif ($bucket_label === '1 - 7')   { $dpd_min = 1;  $dpd_max = 7; }
        elseif ($bucket_label === '8 - 14')  { $dpd_min = 8;  $dpd_max = 14; }
        elseif ($bucket_label === '15 - 21') { $dpd_min = 15; $dpd_max = 21; }
        elseif ($bucket_label === '22 - 30') { $dpd_min = 22; $dpd_max = 30; }
        elseif ($bucket_label === '31 - 60') { $dpd_min = 31; $dpd_max = 60; }
        elseif ($bucket_label === '61 - 90') { $dpd_min = 61; $dpd_max = 90; }
        elseif ($bucket_label === '> 90')    { $dpd_min = 91; $dpd_max = 99999; }
        else {
            return sendResponse(400, "Label Bucket tidak valid: " . $bucket_label);
        }

        if ($isAllExport) {
            $tgl_data_obj = new DateTime($harian_date);
            $end_obj = clone $tgl_data_obj;
            $end_obj->modify('last day of previous month');
            $tgl_akhir_bulan = $end_obj->format('Y-m-d');

            $start_obj = clone $end_obj;
            $start_obj->modify('first day of this month');
            $start_obj->modify('-5 months');
            $tgl_awal_bulan = $start_obj->format('Y-m-d');
        } else {
            $tgl_awal_bulan  = $bln_realisasi . '-01';
            $tgl_akhir_bulan = date('Y-m-t', strtotime($tgl_awal_bulan));
        }

        $dpdSql = $isAllExport ? "" : "AND n.hari_menunggak BETWEEN :dpd_min AND :dpd_max";

        try {
            // Hitung jumlah halaman hanya saat detail/filter pertama kali dimuat.
            $total_records = null;
            if ($includeTotal) {
                $sqlCount = "
                    SELECT COUNT(*)
                    FROM nominatif n
                    WHERE n.created >= :harian_start AND n.created < :harian_end
                    AND n.tgl_realisasi BETWEEN :start AND :end
                    {$dpdSql}
                    {$jatuhTempoSql}
                    {$filterSql}
                ";

                $stmtCount = $this->pdo->prepare($sqlCount);
                $stmtCount->bindValue(':harian_start', $harianStart);
                $stmtCount->bindValue(':harian_end', $harianEnd);
                $stmtCount->bindValue(':start', $tgl_awal_bulan);
                $stmtCount->bindValue(':end', $tgl_akhir_bulan);
                if ($jatuhTempoSql !== '') {
                    $stmtCount->bindValue(':mob_due_date', $harian_date);
                }
                if (!$isAllExport) {
                    $stmtCount->bindValue(':dpd_min', $dpd_min);
                    $stmtCount->bindValue(':dpd_max', $dpd_max);
                }
                foreach ($paramsBind as $key => $val) {
                    $stmtCount->bindValue($key, $val);
                }
                $stmtCount->execute();
                $total_records = (int)$stmtCount->fetchColumn();
            }

            // 4. Query Utama Detail
            $sql = "
                SELECT 
                    n.no_rekening, 
                    n.nama_nasabah, 
                    n.alamat,
                    n.hp as no_hp,
                    
                    COALESCE((SELECT kk.deskripsi_group1
                        FROM kankas kk
                        WHERE TRIM(CAST(kk.kode_group1 AS CHAR)) = TRIM(CAST(n.kode_group1 AS CHAR))
                          AND TRIM(LEADING '0' FROM TRIM(CAST(kk.kode_kantor AS CHAR))) =
                              TRIM(LEADING '0' FROM TRIM(CAST(n.kode_cabang AS CHAR)))
                        ORDER BY kk.deskripsi_group1 ASC
                        LIMIT 1), n.kode_group1) as nama_kankas,
                    COALESCE((SELECT ao.nama_ao
                        FROM ao_kredit ao
                        WHERE NULLIF(TRIM(CAST(ao.kode_kantor AS CHAR)), '') IS NOT NULL
                          AND NULLIF(TRIM(CAST(n.kode_cabang AS CHAR)), '') IS NOT NULL
                          AND TRIM(LEADING '0' FROM TRIM(CAST(ao.kode_kantor AS CHAR))) =
                              TRIM(LEADING '0' FROM TRIM(CAST(n.kode_cabang AS CHAR)))
                          AND NULLIF(TRIM(CAST(n.kode_group2 AS CHAR)), '') IS NOT NULL
                          AND (TRIM(CAST(ao.kode_group2 AS CHAR)) = TRIM(CAST(n.kode_group2 AS CHAR))
                               OR TRIM(CAST(ao.id_peg AS CHAR)) = TRIM(CAST(n.kode_group2 AS CHAR)))
                        ORDER BY CASE WHEN TRIM(CAST(ao.kode_group2 AS CHAR)) = TRIM(CAST(n.kode_group2 AS CHAR)) THEN 0 ELSE 1 END,
                                 ao.nama_ao ASC, ao.id_peg ASC
                        LIMIT 1), 'AO belum terpetakan') as nama_ao,
                    
                    tb.saldo_akhir as __saldo_tabungan,
                    n.tgl_realisasi, 
                    n.tgl_jatuh_tempo,
                    n.jml_pinjaman as plafond, 
                    n.jml_angsuran,
                    n.suku_bunga_per_tahun,
                    n.type_kredit,
                    n.{$colValue} as os, 
                    n.hari_menunggak,
                    COALESCE(n.hari_menunggak_pokok, 0) as hari_menunggak_pokok,
                    COALESCE(n.hari_menunggak_bunga, 0) as hari_menunggak_bunga,
                    COALESCE(n.tunggakan_pokok, 0) as tunggakan_pokok,
                    COALESCE(n.tunggakan_bunga, 0) as tunggakan_bunga,
                    GREATEST((COALESCE(n.tunggakan_pokok, 0) + COALESCE(n.tunggakan_bunga, 0)), 0) as totung,
                    n.kolektibilitas,
                    n.kode_cabang,
                    DATE_FORMAT(n.tgl_realisasi, '%Y-%m') as bulan_realisasi,
                    NULL as tgl_trans,
                    0 as transaksi,
                    0 as total_pokok,
                    0 as total_bunga
                FROM nominatif n
                LEFT JOIN nominatif c ON c.no_rekening = n.no_rekening AND c.created = :closing_date
                LEFT JOIN tabungan tb ON COALESCE(
                    NULLIF(TRIM(CAST(n.norek_tabungan AS CHAR)), ''),
                    NULLIF(TRIM(CAST(c.norek_tabungan AS CHAR)), '')
                ) = tb.no_rekening
                
                WHERE n.created >= :harian_start AND n.created < :harian_end
                AND n.tgl_realisasi BETWEEN :start AND :end
                {$dpdSql}
                {$jatuhTempoSql}
                {$filterSql}
                ORDER BY n.{$colValue} DESC, n.no_rekening ASC LIMIT :limit OFFSET :offset
            ";

            $stmt = $this->pdo->prepare($sql);
            
            $stmt->bindValue(':harian_start', $harianStart);
            $stmt->bindValue(':harian_end', $harianEnd);
            $stmt->bindValue(':closing_date', $closing_date);
            $stmt->bindValue(':start', $tgl_awal_bulan);
            $stmt->bindValue(':end', $tgl_akhir_bulan);
            if ($jatuhTempoSql !== '') {
                $stmt->bindValue(':mob_due_date', $harian_date);
            }
            if (!$isAllExport) {
                $stmt->bindValue(':dpd_min', $dpd_min);
                $stmt->bindValue(':dpd_max', $dpd_max);
            }
            
            // Bind parameter filter helper lagi untuk query utama
            foreach ($paramsBind as $key => $val) {
                $stmt->bindValue($key, $val);
            }
            
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            
            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Cari transaksi hanya untuk rekening pada halaman aktif. Agregasi
            // satu bulan penuh sebelumnya dijalankan ulang setiap pindah halaman.
            $trxByAccount = [];
            $pageAccounts = array_values(array_unique(array_filter(array_map(
                static fn($row) => trim((string)($row['no_rekening'] ?? '')),
                $data
            ))));
            foreach (array_chunk($pageAccounts, 500) as $accountChunk) {
                $placeholders = implode(',', array_fill(0, count($accountChunk), '?'));
                $trxSql = "SELECT no_rekening,
                                  MAX(tgl_trans) AS tgl_trans,
                                  SUM(COALESCE(angsuran_pokok, 0) + COALESCE(angsuran_bunga, 0)) AS total_bayar,
                                  SUM(COALESCE(angsuran_pokok, 0)) AS total_pokok,
                                  SUM(COALESCE(angsuran_bunga, 0)) AS total_bunga
                           FROM transaksi_kredit
                           WHERE no_rekening IN ({$placeholders})
                             AND tgl_trans >= ? AND tgl_trans < ?
                           GROUP BY no_rekening";
                $trxStmt = $this->pdo->prepare($trxSql);
                $trxStmt->execute(array_merge($accountChunk, [$transactionMonthStart, $transactionMonthEnd]));
                while ($trxRow = $trxStmt->fetch(PDO::FETCH_ASSOC)) {
                    $trxByAccount[trim((string)$trxRow['no_rekening'])] = $trxRow;
                }
            }
            foreach ($data as &$row) {
                $trxRow = $trxByAccount[trim((string)($row['no_rekening'] ?? ''))] ?? [];
                $row['tgl_trans'] = $trxRow['tgl_trans'] ?? null;
                $row['transaksi'] = (float)($trxRow['total_bayar'] ?? 0);
                $row['total_pokok'] = (float)($trxRow['total_pokok'] ?? 0);
                $row['total_bunga'] = (float)($trxRow['total_bunga'] ?? 0);
            }
            unset($row);

            // 5. Data Type Casting
            foreach ($data as &$row) {
                $row['transaksi'] = (float)$row['transaksi']; 
                $row['plafond']   = (float)$row['plafond'];
                $row['os']        = (float)$row['os'];
                $row['tunggakan_pokok'] = (float)$row['tunggakan_pokok'];
                $row['tunggakan_bunga'] = (float)$row['tunggakan_bunga'];
                $row['totung']    = (float)$row['totung'];
                $row['total_pokok'] = (float)$row['total_pokok'];
                $row['total_bunga'] = (float)$row['total_bunga'];
                
                $row['hari_menunggak']       = (int)$row['hari_menunggak'];
                $row['hari_menunggak_pokok'] = (int)$row['hari_menunggak_pokok'];
                $row['hari_menunggak_bunga'] = (int)$row['hari_menunggak_bunga'];
                
                $bill = LoanInstallmentHelper::calculateMonthlyBill([
                    'jml_pinjaman' => $row['plafond'],
                    'jml_angsuran' => $row['jml_angsuran'],
                    'suku_bunga_per_tahun' => $row['suku_bunga_per_tahun'],
                    'type_kredit' => $row['type_kredit'],
                    'tgl_realisasi' => $row['tgl_realisasi'],
                ], (string)$harian_date);
                $row['kewajiban_angsuran_pokok'] = $bill['pokok'];
                $row['kewajiban_angsuran_bunga'] = $bill['bunga'];
                $row['kewajiban_angsuran'] = $bill['total'];
                $totung = (float)($row['tunggakan_pokok'] ?? 0) + (float)($row['tunggakan_bunga'] ?? 0);
                $row['totung'] = $totung;
                $saldoAkhirTabungan = $row['__saldo_tabungan'] ?? null;
                $row['status_tabungan'] = $saldoAkhirTabungan === null || $saldoAkhirTabungan === ''
                    ? 'Data tabungan tidak tersedia'
                    : ((float)$saldoAkhirTabungan >= $totung ? 'Saldo cukup' : 'Saldo kurang');
                $dueDate = substr(trim((string)($row['tgl_jatuh_tempo'] ?? '')), 0, 10);
                $actualDate = substr(trim((string)$harian_date), 0, 10);
                $dueDateValue = DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate);
                $actualDateValue = DateTimeImmutable::createFromFormat('!Y-m-d', $actualDate);
                $mappedDueDate = null;
                if ($dueDateValue && $dueDateValue->format('Y-m-d') === $dueDate
                    && $actualDateValue && $actualDateValue->format('Y-m-d') === $actualDate) {
                    $mappedDay = min((int)$dueDateValue->format('d'), (int)$actualDateValue->format('t'));
                    $mappedDueDate = $actualDateValue->setDate(
                        (int)$actualDateValue->format('Y'),
                        (int)$actualDateValue->format('m'),
                        $mappedDay
                    )->format('Y-m-d');
                }
                $row['status_jatuh_tempo_angsuran'] = $mappedDueDate === null
                    ? 'Tanggal angsuran tidak tersedia'
                    : ($mappedDueDate <= $actualDate ? 'Sudah jatuh tempo angsuran' : 'Belum jatuh tempo angsuran');
                if ($canViewSavings && $row['__saldo_tabungan'] !== null) {
                    $row['saldo_tabungan'] = (float)$row['__saldo_tabungan'];
                }
                unset($row['__saldo_tabungan']);

                $dpd = $row['hari_menunggak'];
                if ($dpd <= 0) $row['bucket_label'] = '0';
                elseif ($dpd <= 7) $row['bucket_label'] = '1 - 7';
                elseif ($dpd <= 14) $row['bucket_label'] = '8 - 14';
                elseif ($dpd <= 21) $row['bucket_label'] = '15 - 21';
                elseif ($dpd <= 30) $row['bucket_label'] = '22 - 30';
                elseif ($dpd <= 60) $row['bucket_label'] = '31 - 60';
                elseif ($dpd <= 90) $row['bucket_label'] = '61 - 90';
                else $row['bucket_label'] = '> 90';
            }
            unset($row); 

            return sendResponse(200, "Detail Debitur Sukses (Bucket: $bucket_label)", [
                'total_records' => $includeTotal ? $total_records : null,
                'total_pages'   => $includeTotal ? (int)ceil($total_records / $limit) : null,
                'current_page'  => $page,
                'migration_state' => $migrationState ?: 'ALL',
                'permissions' => [
                    'can_view_savings' => $canViewSavings,
                    'can_export_detail' => $canExportDetail,
                ],
                'data'          => $data
            ]);

        } catch (PDOException $e) {
            return sendResponse(500, "Database Error: " . $e->getMessage());
        }
    }


    public function getMigrasiKolek1($input) {
        $closing_date = !empty($input['closing_date']) ? $input['closing_date'] : date('Y-m-d', strtotime('last day of previous month'));
        $harian_date  = !empty($input['harian_date'])  ? $input['harian_date']  : date('Y-m-d');
        $kode_kantor  = !empty($input['kode_kantor'])  ? str_pad($input['kode_kantor'], 3, '0', STR_PAD_LEFT) : null;

        // filter cabang (pakai placeholder BERBEDA)
        $filter_cabang_closing = $kode_kantor ? " AND c.kode_cabang = :kode_kantor_c " : "";
        $filter_cabang_harian  = $kode_kantor ? " AND h.kode_cabang = :kode_kantor_h " : "";

        $sql = "
            WITH 
            closing AS (
                SELECT c.no_rekening, c.kode_cabang, c.kolektibilitas AS kolek_closed, c.baki_debet AS baki_closed
                FROM nominatif c
                WHERE c.created = :closing_date_m
                AND c.kolektibilitas IN ('L','DP','KL','D','M')
                $filter_cabang_closing
            ),
            harian AS (
                SELECT h.no_rekening, h.kode_cabang, h.kolektibilitas AS kolek_update, h.baki_debet AS baki_harian
                FROM nominatif h
                WHERE h.created = :harian_date_m
                AND h.kolektibilitas IN ('L','DP','KL','D','M')
                $filter_cabang_harian
            ),
            gabung AS (
                SELECT 
                    c.kolek_closed,
                    h.kolek_update,
                    c.baki_closed,
                    COALESCE(h.baki_harian, 0) AS baki_harian,
                    (c.baki_closed - COALESCE(h.baki_harian, 0)) AS pembayaran,
                    CASE WHEN h.no_rekening IS NULL THEN 1 ELSE 0 END AS is_lunas
                FROM closing c
                LEFT JOIN harian h ON h.no_rekening = c.no_rekening
            )
            SELECT 
                g.kolek_closed,
                SUM(g.baki_closed) AS saldo_closed,
                SUM(CASE WHEN g.kolek_update = 'L'  THEN g.baki_harian ELSE 0 END) AS migrasi_L,
                SUM(CASE WHEN g.kolek_update = 'DP' THEN g.baki_harian ELSE 0 END) AS migrasi_DP,
                SUM(CASE WHEN g.kolek_update = 'KL' THEN g.baki_harian ELSE 0 END) AS migrasi_KL,
                SUM(CASE WHEN g.kolek_update = 'D'  THEN g.baki_harian ELSE 0 END) AS migrasi_D,
                SUM(CASE WHEN g.kolek_update = 'M'  THEN g.baki_harian ELSE 0 END) AS migrasi_M,
                SUM(g.pembayaran) AS pembayaran,
                SUM(CASE WHEN g.is_lunas = 1 THEN g.baki_closed ELSE 0 END) AS lunas_osc
            FROM gabung g
            GROUP BY g.kolek_closed

            UNION ALL

            SELECT 
                'TOTAL' AS kolek_closed,
                SUM(g.baki_closed) AS saldo_closed,
                SUM(CASE WHEN g.kolek_update = 'L'  THEN g.baki_harian ELSE 0 END) AS migrasi_L,
                SUM(CASE WHEN g.kolek_update = 'DP' THEN g.baki_harian ELSE 0 END) AS migrasi_DP,
                SUM(CASE WHEN g.kolek_update = 'KL' THEN g.baki_harian ELSE 0 END) AS migrasi_KL,
                SUM(CASE WHEN g.kolek_update = 'D'  THEN g.baki_harian ELSE 0 END) AS migrasi_D,
                SUM(CASE WHEN g.kolek_update = 'M'  THEN g.baki_harian ELSE 0 END) AS migrasi_M,
                SUM(g.pembayaran) AS pembayaran,
                SUM(CASE WHEN g.is_lunas = 1 THEN g.baki_closed ELSE 0 END) AS lunas_osc
            FROM gabung g

            ORDER BY 
                CASE 
                    WHEN kolek_closed = 'L'     THEN 1
                    WHEN kolek_closed = 'DP'    THEN 2
                    WHEN kolek_closed = 'KL'    THEN 3
                    WHEN kolek_closed = 'D'     THEN 4
                    WHEN kolek_closed = 'M'     THEN 5
                    WHEN kolek_closed = 'TOTAL' THEN 99
                    ELSE 98
                END
        ";

        try {
            // 1) Eksekusi migrasi
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':closing_date_m', $closing_date);
            $stmt->bindValue(':harian_date_m',  $harian_date);
            if ($kode_kantor) {
                $stmt->bindValue(':kode_kantor_c', $kode_kantor);
                $stmt->bindValue(':kode_kantor_h', $kode_kantor);
            }
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // ambil pembayaran TOTAL
            $pembayaran_total = 0.0; $totalIdx = null;
            foreach ($rows as $i => $r) {
                if (($r['kolek_closed'] ?? '') === 'TOTAL') {
                    $totalIdx = $i;
                    $pembayaran_total = (float)($r['pembayaran'] ?? 0);
                    break;
                }
            }

            // ================== META: %NPL, REALISASI, GROWTH ==================
            $awal_bulan = date('Y-m-01', strtotime($harian_date));
            $filter_np = $kode_kantor ? " AND kode_cabang = :kode_np " : "";
            $filter_nn = $kode_kantor ? " AND kode_cabang = :kode_nn " : "";
            $filter_tp = $kode_kantor ? " AND kode_cabang = :kode_tp " : "";
            $filter_tn = $kode_kantor ? " AND kode_cabang = :kode_tn " : "";
            $filter_rl = $kode_kantor ? " AND kode_cabang = :kode_rl " : "";

            $sqlMeta = "
                SELECT
                (SELECT COALESCE(SUM(baki_debet),0) FROM nominatif
                    WHERE created = :closing_date_np
                    AND kolektibilitas IN ('KL','D','M') $filter_np) AS npl_prev,
                (SELECT COALESCE(SUM(baki_debet),0) FROM nominatif
                    WHERE created = :harian_date_nn
                    AND kolektibilitas IN ('KL','D','M') $filter_nn) AS npl_now,
                (SELECT COALESCE(SUM(baki_debet),0) FROM nominatif
                    WHERE created = :closing_date_tp
                    AND kolektibilitas IN ('L','DP','KL','D','M') $filter_tp) AS total_prev,
                (SELECT COALESCE(SUM(baki_debet),0) FROM nominatif
                    WHERE created = :harian_date_tn
                    AND kolektibilitas IN ('L','DP','KL','D','M') $filter_tn) AS total_now,
                (SELECT COALESCE(SUM(baki_debet),0) FROM nominatif
                    WHERE created = :harian_date_rl1
                    AND tgl_realisasi >= :awal_bulan
                    AND tgl_realisasi <= :harian_date_rl2 $filter_rl) AS realisasi_bulan_ini
            ";

            $st = $this->pdo->prepare($sqlMeta);
            // bind tanggal – semua UNIK
            $st->bindValue(':closing_date_np', $closing_date);
            $st->bindValue(':harian_date_nn',  $harian_date);
            $st->bindValue(':closing_date_tp', $closing_date);
            $st->bindValue(':harian_date_tn',  $harian_date);
            $st->bindValue(':harian_date_rl1', $harian_date);
            $st->bindValue(':harian_date_rl2', $harian_date);
            $st->bindValue(':awal_bulan',      $awal_bulan);
            // bind cabang opsional
            if ($kode_kantor) {
                $st->bindValue(':kode_np', $kode_kantor);
                $st->bindValue(':kode_nn', $kode_kantor);
                $st->bindValue(':kode_tp', $kode_kantor);
                $st->bindValue(':kode_tn', $kode_kantor);
                $st->bindValue(':kode_rl', $kode_kantor);
            }
            $st->execute();
            $meta = $st->fetch(PDO::FETCH_ASSOC) ?: [
                'npl_prev'=>0,'npl_now'=>0,'total_prev'=>0,'total_now'=>0,'realisasi_bulan_ini'=>0
            ];

            $npl_prev = (float)$meta['npl_prev'];
            $npl_now  = (float)$meta['npl_now'];
            $tot_prev = (float)$meta['total_prev'];
            $tot_now  = (float)$meta['total_now'];
            $realisasi= (float)$meta['realisasi_bulan_ini'];

            $npl_prev_pct = $tot_prev > 0 ? round($npl_prev * 100.0 / $tot_prev, 2) : 0.0;
            $npl_now_pct  = $tot_now  > 0 ? round($npl_now  * 100.0 / $tot_now , 2) : 0.0;
            $npl_delta_pct= round($npl_now_pct - $npl_prev_pct, 2);
            $growth       = $realisasi - $pembayaran_total;

            if ($totalIdx !== null) {
                $rows[$totalIdx]['realisasi_bulan_ini'] = $realisasi;
                $rows[$totalIdx]['npl_prev']            = $npl_prev;
                $rows[$totalIdx]['npl_now']             = $npl_now;
                $rows[$totalIdx]['total_prev']          = $tot_prev;
                $rows[$totalIdx]['total_now']           = $tot_now;
                $rows[$totalIdx]['npl_prev_pct']        = $npl_prev_pct;
                $rows[$totalIdx]['npl_now_pct']         = $npl_now_pct;
                $rows[$totalIdx]['npl_delta_pct']       = $npl_delta_pct;
                $rows[$totalIdx]['growth']              = $growth;
                $rows[$totalIdx]['pembayaran_total']    = $pembayaran_total;
            }

            sendResponse(200, "Berhasil ambil data migrasi kolektibilitas (dengan lunas_osc)", $rows);

        } catch (PDOException $e) {
            sendResponse(500, "PDO Error: " . $e->getMessage(), null);
        }
    }

    /**
     * 5. REKAP USIA KREDIT (Berdasarkan Range Bulan)
     * Filter: Korwil, Cabang, Kankas.
     * Note: Kolom created bertipe DATE
     */
    public function getRekapUsiaKredit($input = null) {
        set_time_limit(300); ini_set('memory_limit', '1024M');

        $b = is_array($input) ? $input : [];
        $harian  = $b['harian_date'] ?? date('Y-m-d');
        $kode_kantor = !empty($b['kode_kantor']) ? str_pad($b['kode_kantor'], 3, '0', STR_PAD_LEFT) : null;
        $korwil  = !empty($b['korwil']) ? strtoupper($b['korwil']) : null;
        $kankas  = !empty($b['kode_kankas']) ? $b['kode_kankas'] : null;

        if (!$harian) {
            return sendResponse(400, "Tanggal Actual (Harian) wajib diisi.", null);
        }

        // --- 1. BUILD FILTER QUERY ---
        $sqlFilter = "";
        $params = [
            ':harian' => $harian 
        ];

        // Filter Cabang / Korwil
        if ($kode_kantor && $kode_kantor !== '000') {
            $sqlFilter .= " AND t.kode_cabang = :kode_kantor ";
            $params[':kode_kantor'] = $kode_kantor;
        } elseif ($korwil) {
            $kw_start = null; $kw_end = null;
            switch ($korwil) {
                case 'SEMARANG':   $kw_start = '001'; $kw_end = '007'; break;
                case 'SOLO':       $kw_start = '008'; $kw_end = '014'; break;
                case 'BANYUMAS':   $kw_start = '015'; $kw_end = '021'; break;
                case 'PEKALONGAN': $kw_start = '022'; $kw_end = '028'; break;
            }
            if ($kw_start && $kw_end) {
                $sqlFilter .= " AND t.kode_cabang BETWEEN :kw_start AND :kw_end ";
                $params[':kw_start'] = $kw_start;
                $params[':kw_end'] = $kw_end;
            }
        }

        // Filter Kankas
        if ($kankas) {
            $sqlFilter .= " AND COALESCE(NULLIF(t.kode_group1, ''), CONCAT(t.kode_cabang, '000')) = :kode_kankas ";
            $params[':kode_kankas'] = $kankas;
        }

        // --- 2. MAIN QUERY ---
        // 🔥 FIX: Kategori umur ditambahkan sampai > 4 Tahun (Tahun ke-5 dst)
        $sql = "SELECT 
                    CASE 
                        WHEN TIMESTAMPDIFF(MONTH, t.tgl_realisasi, p.harian) < 6 THEN '< 6 Bulan'
                        WHEN TIMESTAMPDIFF(MONTH, t.tgl_realisasi, p.harian) BETWEEN 6 AND 12 THEN '6 - 12 Bulan'
                        WHEN TIMESTAMPDIFF(MONTH, t.tgl_realisasi, p.harian) BETWEEN 13 AND 24 THEN '1 - 2 Tahun'
                        WHEN TIMESTAMPDIFF(MONTH, t.tgl_realisasi, p.harian) BETWEEN 25 AND 48 THEN '> 2 - 4 Tahun'
                        ELSE '> 4 Tahun'
                    END as kategori,
                    CASE 
                        WHEN TIMESTAMPDIFF(MONTH, t.tgl_realisasi, p.harian) < 6 THEN 1
                        WHEN TIMESTAMPDIFF(MONTH, t.tgl_realisasi, p.harian) BETWEEN 6 AND 12 THEN 2
                        WHEN TIMESTAMPDIFF(MONTH, t.tgl_realisasi, p.harian) BETWEEN 13 AND 24 THEN 3
                        WHEN TIMESTAMPDIFF(MONTH, t.tgl_realisasi, p.harian) BETWEEN 25 AND 48 THEN 4
                        ELSE 5
                    END as sort_order,
                    COUNT(t.no_rekening) as total_noa,
                    SUM(t.baki_debet) as total_os,
                    
                    -- Pemilahan berdasarkan Kolektibilitas
                    SUM(CASE WHEN t.kolektibilitas = 'L' THEN t.baki_debet ELSE 0 END) as os_lancar,
                    SUM(CASE WHEN t.kolektibilitas IN ('DP', 'DPK') THEN t.baki_debet ELSE 0 END) as os_dpk,
                    SUM(CASE WHEN t.kolektibilitas IN ('KL', 'D', 'M') THEN t.baki_debet ELSE 0 END) as os_npl,
                    
                    SUM(CASE WHEN t.tgl_jatuh_tempo < p.harian THEN t.baki_debet ELSE 0 END) as os_lewat_jt
                FROM nominatif t
                CROSS JOIN (SELECT :harian AS harian) p
                WHERE t.created = p.harian 
                AND t.baki_debet > 0
                $sqlFilter
                GROUP BY kategori, sort_order
                ORDER BY sort_order ASC";

        try {
            $stmt = $this->pdo->prepare($sql);
            foreach ($params as $key => $val) {
                $stmt->bindValue($key, $val);
            }
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // --- 3. DYNAMIC META DATA (NAMA KANTOR) ---
            $nama_kantor_filter = "SEMUA CABANG (KONSOLIDASI)";
            if ($kankas) {
                $stmtK = $this->pdo->prepare("SELECT deskripsi_group1 FROM kankas WHERE kode_group1 = ?");
                $stmtK->execute([$kankas]);
                $nama = $stmtK->fetchColumn();
                $nama_kantor_filter = $nama ?: "KANKAS " . $kankas;
            } elseif ($kode_kantor && $kode_kantor !== '000') {
                $stmtK = $this->pdo->prepare("SELECT nama_kantor FROM kode_kantor WHERE kode_kantor = ?");
                $stmtK->execute([$kode_kantor]);
                $nama = $stmtK->fetchColumn();
                $nama_kantor_filter = $nama ?: "CABANG " . $kode_kantor;
            } elseif ($korwil) {
                $nama_kantor_filter = "KORWIL " . $korwil;
            }

            // --- 4. DATA PROCESSING ---
            $grandTotal = [
                'total_noa' => 0, 
                'total_os' => 0, 
                'os_lancar' => 0, 
                'os_dpk' => 0, 
                'os_npl' => 0, 
                'os_lewat_jt' => 0, 
                'persen_npl' => 0
            ];

            foreach ($rows as &$r) {
                $r['total_noa']   = (int)$r['total_noa'];
                $r['total_os']    = (float)$r['total_os'];
                $r['os_lancar']   = (float)$r['os_lancar'];
                $r['os_dpk']      = (float)$r['os_dpk'];
                $r['os_npl']      = (float)$r['os_npl'];
                $r['os_lewat_jt'] = (float)$r['os_lewat_jt'];
                $r['persen_npl']  = $r['total_os'] > 0 ? round(($r['os_npl'] / $r['total_os']) * 100, 2) : 0;

                $grandTotal['total_noa']   += $r['total_noa'];
                $grandTotal['total_os']    += $r['total_os'];
                $grandTotal['os_lancar']   += $r['os_lancar'];
                $grandTotal['os_dpk']      += $r['os_dpk'];
                $grandTotal['os_npl']      += $r['os_npl'];
                $grandTotal['os_lewat_jt'] += $r['os_lewat_jt'];
            }

            $grandTotal['persen_npl'] = $grandTotal['total_os'] > 0 ? round(($grandTotal['os_npl'] / $grandTotal['total_os']) * 100, 2) : 0;

            $responseData = [
                'meta' => [
                    'filter_aktif' => $nama_kantor_filter,
                    'tanggal'      => $harian
                ],
                'grand_total' => $grandTotal,
                'data' => $rows
            ];

            return sendResponse(200, "Berhasil ambil rekap usia kredit", $responseData);

        } catch (PDOException $e) {
            error_log("Error getRekapUsiaKredit: " . $e->getMessage());
            return sendResponse(500, "PDO Error: " . $e->getMessage(), null);
        }
    }


    /**
     * 6. REKAP PROGRESS KREDIT (%)
     */
    public function getRekapProgressKredit($input = null) {
        set_time_limit(300); ini_set('memory_limit', '1024M');

        $b = is_array($input) ? $input : [];
        $harian  = $b['harian_date'] ?? date('Y-m-d');
        $kode_kantor = !empty($b['kode_kantor']) ? str_pad($b['kode_kantor'], 3, '0', STR_PAD_LEFT) : null;
        $korwil  = !empty($b['korwil']) ? strtoupper($b['korwil']) : null;
        $kankas  = !empty($b['kode_kankas']) ? $b['kode_kankas'] : null;

        if (!$harian) return sendResponse(400, "Tanggal Actual (Harian) wajib diisi.", null);

        $sqlFilter = "";
        $params = [':harian' => $harian];
        $yearsFilterRequested = array_key_exists('realisasi_tahun', $b);
        $requestedYears = $b['realisasi_tahun'] ?? [];
        if (!is_array($requestedYears)) $requestedYears = [$requestedYears];
        $realisasiYears = [];
        foreach ($requestedYears as $year) {
            $year = (int)$year;
            if ($year >= 1900 && $year <= 2100) $realisasiYears[$year] = $year;
        }
        $realisasiYears = array_values($realisasiYears);
        if ($realisasiYears) {
            $placeholders = [];
            foreach ($realisasiYears as $index => $year) {
                $placeholder = ':progress_year_' . $index;
                $placeholders[] = $placeholder;
                $params[$placeholder] = $year;
            }
            $sqlFilter .= ' AND YEAR(t.tgl_realisasi) IN (' . implode(', ', $placeholders) . ') ';
        } elseif ($yearsFilterRequested) {
            $sqlFilter .= ' AND 1 = 0 ';
        }

        if ($kode_kantor && $kode_kantor !== '000') {
            $sqlFilter .= " AND t.kode_cabang = :kode_kantor ";
            $params[':kode_kantor'] = $kode_kantor;
        } elseif ($korwil) {
            $kw_start = null; $kw_end = null;
            switch ($korwil) {
                case 'SEMARANG':   $kw_start = '001'; $kw_end = '007'; break;
                case 'SOLO':       $kw_start = '008'; $kw_end = '014'; break;
                case 'BANYUMAS':   $kw_start = '015'; $kw_end = '021'; break;
                case 'PEKALONGAN': $kw_start = '022'; $kw_end = '028'; break;
            }
            if ($kw_start && $kw_end) {
                $sqlFilter .= " AND t.kode_cabang BETWEEN :kw_start AND :kw_end ";
                $params[':kw_start'] = $kw_start;
                $params[':kw_end'] = $kw_end;
            }
        }

        // 🔥 FIX KANKAS: Pakai TRIM untuk jaga-jaga spasi kosong di database
        if ($kankas) {
            $sqlFilter .= " AND COALESCE(NULLIF(TRIM(t.kode_group1), ''), CONCAT(t.kode_cabang, '000')) = :kode_kankas ";
            $params[':kode_kankas'] = $kankas;
        }

        $sql = "SELECT 
                    CASE 
                        WHEN t.tgl_jatuh_tempo < p.harian THEN '> 100% (Lewat JT)'
                        WHEN TIMESTAMPDIFF(MONTH, t.tgl_realisasi, t.tgl_jatuh_tempo) <= 0 THEN 'Data Error'
                        WHEN (TIMESTAMPDIFF(MONTH, t.tgl_realisasi, p.harian) / TIMESTAMPDIFF(MONTH, t.tgl_realisasi, t.tgl_jatuh_tempo)) * 100 <= 25 THEN '0% - 25% (Awal)'
                        WHEN (TIMESTAMPDIFF(MONTH, t.tgl_realisasi, p.harian) / TIMESTAMPDIFF(MONTH, t.tgl_realisasi, t.tgl_jatuh_tempo)) * 100 <= 50 THEN '26% - 50%'
                        WHEN (TIMESTAMPDIFF(MONTH, t.tgl_realisasi, p.harian) / TIMESTAMPDIFF(MONTH, t.tgl_realisasi, t.tgl_jatuh_tempo)) * 100 <= 75 THEN '51% - 75%'
                        WHEN (TIMESTAMPDIFF(MONTH, t.tgl_realisasi, p.harian) / TIMESTAMPDIFF(MONTH, t.tgl_realisasi, t.tgl_jatuh_tempo)) * 100 <= 95 THEN '76% - 95%'
                        ELSE '96% - 100% (Pantauan)'
                    END as kategori,
                    CASE 
                        WHEN t.tgl_jatuh_tempo < p.harian THEN 6
                        WHEN TIMESTAMPDIFF(MONTH, t.tgl_realisasi, t.tgl_jatuh_tempo) <= 0 THEN 7
                        WHEN (TIMESTAMPDIFF(MONTH, t.tgl_realisasi, p.harian) / TIMESTAMPDIFF(MONTH, t.tgl_realisasi, t.tgl_jatuh_tempo)) * 100 <= 25 THEN 1
                        WHEN (TIMESTAMPDIFF(MONTH, t.tgl_realisasi, p.harian) / TIMESTAMPDIFF(MONTH, t.tgl_realisasi, t.tgl_jatuh_tempo)) * 100 <= 50 THEN 2
                        WHEN (TIMESTAMPDIFF(MONTH, t.tgl_realisasi, p.harian) / TIMESTAMPDIFF(MONTH, t.tgl_realisasi, t.tgl_jatuh_tempo)) * 100 <= 75 THEN 3
                        WHEN (TIMESTAMPDIFF(MONTH, t.tgl_realisasi, p.harian) / TIMESTAMPDIFF(MONTH, t.tgl_realisasi, t.tgl_jatuh_tempo)) * 100 <= 95 THEN 4
                        ELSE 5
                    END as sort_order,
                    COUNT(t.no_rekening) as total_noa,
                    SUM(t.baki_debet) as total_os,
                    
                    SUM(CASE WHEN UPPER(TRIM(CAST(t.kolektibilitas AS CHAR))) IN ('L', '1', 'DP', 'DPK', '2') THEN 1 ELSE 0 END) as noa_performing,
                    SUM(CASE WHEN UPPER(TRIM(CAST(t.kolektibilitas AS CHAR))) IN ('L', '1', 'DP', 'DPK', '2') THEN t.baki_debet ELSE 0 END) as os_performing,
                    
                    SUM(CASE WHEN UPPER(TRIM(CAST(t.kolektibilitas AS CHAR))) IN ('KL', 'D', 'M') THEN 1 ELSE 0 END) as noa_npl,
                    SUM(CASE WHEN UPPER(TRIM(CAST(t.kolektibilitas AS CHAR))) IN ('KL', 'D', 'M') THEN t.baki_debet ELSE 0 END) as os_npl,

                    SUM(CASE WHEN UPPER(TRIM(CAST(t.kolektibilitas AS CHAR))) IN ('L', '1') THEN 1 ELSE 0 END) as noa_l,
                    SUM(CASE WHEN UPPER(TRIM(CAST(t.kolektibilitas AS CHAR))) IN ('L', '1') THEN t.baki_debet ELSE 0 END) as os_l,
                    SUM(CASE WHEN UPPER(TRIM(CAST(t.kolektibilitas AS CHAR))) IN ('DP', 'DPK', '2') THEN 1 ELSE 0 END) as noa_dp,
                    SUM(CASE WHEN UPPER(TRIM(CAST(t.kolektibilitas AS CHAR))) IN ('DP', 'DPK', '2') THEN t.baki_debet ELSE 0 END) as os_dp,
                    SUM(CASE WHEN UPPER(TRIM(CAST(t.kolektibilitas AS CHAR))) = 'KL' THEN 1 ELSE 0 END) as noa_kl,
                    SUM(CASE WHEN UPPER(TRIM(CAST(t.kolektibilitas AS CHAR))) = 'KL' THEN t.baki_debet ELSE 0 END) as os_kl,
                    SUM(CASE WHEN UPPER(TRIM(CAST(t.kolektibilitas AS CHAR))) = 'D' THEN 1 ELSE 0 END) as noa_d,
                    SUM(CASE WHEN UPPER(TRIM(CAST(t.kolektibilitas AS CHAR))) = 'D' THEN t.baki_debet ELSE 0 END) as os_d,
                    SUM(CASE WHEN UPPER(TRIM(CAST(t.kolektibilitas AS CHAR))) = 'M' THEN 1 ELSE 0 END) as noa_m,
                    SUM(CASE WHEN UPPER(TRIM(CAST(t.kolektibilitas AS CHAR))) = 'M' THEN t.baki_debet ELSE 0 END) as os_m
                FROM nominatif t
                CROSS JOIN (SELECT :harian AS harian) p
                WHERE t.created = p.harian 
                AND t.baki_debet > 0
                $sqlFilter
                GROUP BY kategori, sort_order
                ORDER BY sort_order ASC";

        try {
            $stmt = $this->pdo->prepare($sql);
            foreach ($params as $key => $val) { $stmt->bindValue($key, $val); }
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $nama_kantor_filter = "SEMUA CABANG (KONSOLIDASI)";
            if ($kankas) {
                $stmtK = $this->pdo->prepare("SELECT deskripsi_group1 FROM kankas WHERE kode_group1 = ?");
                $stmtK->execute([$kankas]);
                $nama_kantor_filter = $stmtK->fetchColumn() ?: "KANKAS " . $kankas;
            } elseif ($kode_kantor && $kode_kantor !== '000') {
                $stmtK = $this->pdo->prepare("SELECT nama_kantor FROM kode_kantor WHERE kode_kantor = ?");
                $stmtK->execute([$kode_kantor]);
                $nama_kantor_filter = $stmtK->fetchColumn() ?: "CABANG " . $kode_kantor;
            } elseif ($korwil) {
                $nama_kantor_filter = "KORWIL " . $korwil;
            }

            $grandTotal = ['total_noa'=>0, 'total_os'=>0, 'noa_performing'=>0, 'os_performing'=>0, 'noa_npl'=>0, 'os_npl'=>0, 'persen_npl'=>0, 'noa_l'=>0, 'os_l'=>0, 'noa_dp'=>0, 'os_dp'=>0, 'noa_kl'=>0, 'os_kl'=>0, 'noa_d'=>0, 'os_d'=>0, 'noa_m'=>0, 'os_m'=>0];

            foreach ($rows as $r) {
                $grandTotal['total_noa']      += (int)$r['total_noa'];
                $grandTotal['total_os']       += (float)$r['total_os'];
                $grandTotal['noa_performing'] += (int)$r['noa_performing'];
                $grandTotal['os_performing']  += (float)$r['os_performing'];
                $grandTotal['noa_npl']        += (int)$r['noa_npl'];
                $grandTotal['os_npl']         += (float)$r['os_npl'];
                foreach (['noa_l','noa_dp','noa_kl','noa_d','noa_m'] as $key) $grandTotal[$key] += (int)$r[$key];
                foreach (['os_l','os_dp','os_kl','os_d','os_m'] as $key) $grandTotal[$key] += (float)$r[$key];
            }
            $grandTotal['persen_npl'] = $grandTotal['total_os'] > 0 ? round(($grandTotal['os_npl'] / $grandTotal['total_os']) * 100, 2) : 0;

            foreach ($rows as &$r) {
                $r['total_noa']      = (int)$r['total_noa'];
                $r['total_os']       = (float)$r['total_os'];
                $r['noa_performing'] = (int)$r['noa_performing'];
                $r['os_performing']  = (float)$r['os_performing'];
                $r['noa_npl']        = (int)$r['noa_npl'];
                $r['os_npl']         = (float)$r['os_npl'];
                foreach (['noa_l','noa_dp','noa_kl','noa_d','noa_m'] as $key) $r[$key] = (int)$r[$key];
                foreach (['os_l','os_dp','os_kl','os_d','os_m'] as $key) $r[$key] = (float)$r[$key];
                $r['persen_npl']     = $grandTotal['total_os'] > 0 ? round(($r['os_npl'] / $grandTotal['total_os']) * 100, 2) : 0;
            }

            return sendResponse(200, "Berhasil", [
                'meta' => ['filter_aktif' => $nama_kantor_filter, 'tanggal' => $harian],
                'grand_total' => $grandTotal,
                'data' => $rows
            ]);
        } catch (PDOException $e) { return sendResponse(500, "PDO Error: " . $e->getMessage(), null); }
    }

    /**
     * 7. DETAIL PROGRESS KREDIT (Pagination)
     */
    public function getDetailProgressKredit($input = null) {
        set_time_limit(300); ini_set('memory_limit', '1024M');

        $b = is_array($input) ? $input : [];
        $harian  = $b['harian_date'] ?? date('Y-m-d');
        $kode_kantor = !empty($b['kode_kantor']) ? str_pad($b['kode_kantor'], 3, '0', STR_PAD_LEFT) : null;
        $korwil  = !empty($b['korwil']) ? strtoupper($b['korwil']) : null;
        $kankas  = !empty($b['kode_kankas']) ? $b['kode_kankas'] : null;
        
        // 🔥 PASTIKAN 3 BARIS INI ADA AGAR FILTER NPL & AO JALAN!
        $kategori= $b['kategori'] ?? 'ALL'; 
        $status  = $b['status'] ?? 'ALL'; 
        $ao      = $b['kode_ao'] ?? null; 
        
        $page    = $b['page'] ?? 1;
        $limit   = $b['limit'] ?? 20;
        $offset  = ($page - 1) * $limit;

        if (!$harian) return sendResponse(400, "Tanggal Actual (Harian) wajib diisi.", null);

        $sqlFilter = "";
        $params = [':harian' => $harian];

        $yearsFilterRequested = array_key_exists('realisasi_tahun', $b);
        $requestedYears = $b['realisasi_tahun'] ?? [];
        if (!is_array($requestedYears)) $requestedYears = [$requestedYears];
        $realisasiYears = [];
        foreach ($requestedYears as $year) {
            $year = (int)$year;
            if ($year >= 1900 && $year <= 2100) $realisasiYears[$year] = $year;
        }
        $realisasiYears = array_values($realisasiYears);
        if ($realisasiYears) {
            $placeholders = [];
            foreach ($realisasiYears as $index => $year) {
                $placeholder = ':progress_detail_year_' . $index;
                $placeholders[] = $placeholder;
                $params[$placeholder] = $year;
            }
            $sqlFilter .= ' AND YEAR(t.tgl_realisasi) IN (' . implode(', ', $placeholders) . ') ';
        } elseif ($yearsFilterRequested) {
            $sqlFilter .= ' AND 1 = 0 ';
        }

        // 1. Filter Area
        if ($kode_kantor && $kode_kantor !== '000') {
            $sqlFilter .= " AND t.kode_cabang = :kode_kantor ";
            $params[':kode_kantor'] = $kode_kantor;
        } elseif ($korwil) {
            $kw_start = null; $kw_end = null;
            switch ($korwil) {
                case 'SEMARANG':   $kw_start = '001'; $kw_end = '007'; break;
                case 'SOLO':       $kw_start = '008'; $kw_end = '014'; break;
                case 'BANYUMAS':   $kw_start = '015'; $kw_end = '021'; break;
                case 'PEKALONGAN': $kw_start = '022'; $kw_end = '028'; break;
            }
            if ($kw_start && $kw_end) {
                $sqlFilter .= " AND t.kode_cabang BETWEEN :kw_start AND :kw_end ";
                $params[':kw_start'] = $kw_start;
                $params[':kw_end'] = $kw_end;
            }
        }

        if ($kankas) {
            $sqlFilter .= " AND COALESCE(NULLIF(TRIM(t.kode_group1), ''), CONCAT(t.kode_cabang, '000')) = :kode_kankas ";
            $params[':kode_kankas'] = $kankas;
        }

        // 🔥 2. Filter AO (Dari Dropdown Modal)
        if ($ao) {
            $sqlFilter .= " AND t.kode_group2 = :kode_ao ";
            $params[':kode_ao'] = $ao;
        }

        // 3. Filter Range Kategori Persentase
        $pct_calc = "(TIMESTAMPDIFF(MONTH, t.tgl_realisasi, p.harian) / TIMESTAMPDIFF(MONTH, t.tgl_realisasi, t.tgl_jatuh_tempo)) * 100";
        $catFilter = "";

        if ($kategori === 'Lewat JT') {
            $catFilter = " AND t.tgl_jatuh_tempo < p.harian ";
        } elseif ($kategori === 'Error') {
            $catFilter = " AND t.tgl_jatuh_tempo >= p.harian AND TIMESTAMPDIFF(MONTH, t.tgl_realisasi, t.tgl_jatuh_tempo) <= 0 ";
        } elseif ($kategori === '0-25') {
            $catFilter = " AND t.tgl_jatuh_tempo >= p.harian AND TIMESTAMPDIFF(MONTH, t.tgl_realisasi, t.tgl_jatuh_tempo) > 0 AND $pct_calc <= 25 ";
        } elseif ($kategori === '26-50') {
            $catFilter = " AND t.tgl_jatuh_tempo >= p.harian AND TIMESTAMPDIFF(MONTH, t.tgl_realisasi, t.tgl_jatuh_tempo) > 0 AND $pct_calc > 25 AND $pct_calc <= 50 ";
        } elseif ($kategori === '51-75') {
            $catFilter = " AND t.tgl_jatuh_tempo >= p.harian AND TIMESTAMPDIFF(MONTH, t.tgl_realisasi, t.tgl_jatuh_tempo) > 0 AND $pct_calc > 50 AND $pct_calc <= 75 ";
        } elseif ($kategori === '76-95') {
            $catFilter = " AND t.tgl_jatuh_tempo >= p.harian AND TIMESTAMPDIFF(MONTH, t.tgl_realisasi, t.tgl_jatuh_tempo) > 0 AND $pct_calc > 75 AND $pct_calc <= 95 ";
        } elseif ($kategori === '96-100') {
            $catFilter = " AND t.tgl_jatuh_tempo >= p.harian AND TIMESTAMPDIFF(MONTH, t.tgl_realisasi, t.tgl_jatuh_tempo) > 0 AND $pct_calc > 95 AND $pct_calc <= 100 ";
        }

        // 🔥 4. Filter Status Murni (Lancar vs NPL)
        if ($status === 'PERFORMING') {
            $catFilter .= " AND t.kolektibilitas IN ('L', 'DP', 'DPK') ";
        } elseif ($status === 'NPL') {
            $catFilter .= " AND t.kolektibilitas IN ('KL', 'D', 'M') ";
        } elseif ($status === 'L') {
            $catFilter .= " AND UPPER(TRIM(CAST(t.kolektibilitas AS CHAR))) IN ('L', '1') ";
        } elseif ($status === 'DP') {
            $catFilter .= " AND UPPER(TRIM(CAST(t.kolektibilitas AS CHAR))) IN ('DP', 'DPK', '2') ";
        } elseif (in_array($status, ['KL', 'D', 'M'], true)) {
            $catFilter .= " AND UPPER(TRIM(CAST(t.kolektibilitas AS CHAR))) = '{$status}' ";
        }

        $baseQuery = "FROM nominatif t
                      CROSS JOIN (SELECT :harian AS harian) p
                      LEFT JOIN kankas kn ON t.kode_group1 = kn.kode_group1
                      LEFT JOIN ao_kredit ao ON t.kode_group2 = ao.kode_group2
                      WHERE t.created = p.harian AND t.baki_debet > 0 
                      $sqlFilter $catFilter";

        try {
            $stmtCnt = $this->pdo->prepare("SELECT COUNT(1) $baseQuery");
            foreach ($params as $key => $val) { $stmtCnt->bindValue($key, $val); }
            $stmtCnt->execute();
            $totalRecords = $stmtCnt->fetchColumn();

            $cols = "t.no_rekening, t.nama_nasabah, t.alamat, t.hp as no_hp, 
                     COALESCE(kn.deskripsi_group1, t.kode_group1) as kankas,
                     COALESCE(ao.nama_ao, t.kode_group2) as nama_ao,
                     t.tgl_realisasi, t.tgl_jatuh_tempo, t.jml_pinjaman, t.baki_debet, t.kolektibilitas,
                     CASE 
                        WHEN t.tgl_jatuh_tempo < p.harian THEN 100 
                        WHEN TIMESTAMPDIFF(MONTH, t.tgl_realisasi, t.tgl_jatuh_tempo) <= 0 THEN 0
                        ELSE ROUND($pct_calc, 2)
                     END as persen_jalan";

            $sqlData = "SELECT $cols $baseQuery ORDER BY t.baki_debet DESC LIMIT :lim OFFSET :off";
            
            $stmt = $this->pdo->prepare($sqlData);
            foreach ($params as $key => $val) { $stmt->bindValue($key, $val); }
            $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
            $stmt->bindValue(':off', (int)$offset, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as &$r) {
                $r['baki_debet'] = (float)$r['baki_debet'];
                $r['jml_pinjaman'] = (float)$r['jml_pinjaman'];
                $r['persen_jalan'] = (float)$r['persen_jalan'];
                
                if (in_array($r['kolektibilitas'], ['L', 'DP', 'DPK'])) {
                    $r['status_ket'] = 'PERFORMING';
                } else {
                    $r['status_ket'] = 'NPL';
                }
            }

            return sendResponse(200, "Berhasil", [
                'pagination' => ['current_page' => (int)$page, 'total_records' => (int)$totalRecords, 'total_pages' => ceil($totalRecords / $limit)],
                'data' => $rows
            ]);
        } catch (PDOException $e) { return sendResponse(500, "PDO Error: " . $e->getMessage(), null); }
    }

    /** Rekap NPL berdasarkan tahun, produk, tenor angsuran, atau kelompok plafond. */
    public function getNplBreakdown($input = null) {
        $b = is_array($input) ? $input : [];
        $harian = $b['harian_date'] ?? date('Y-m-d');
        $dimension = strtoupper(trim((string)($b['dimension'] ?? 'TAHUN')));
        if (!in_array($dimension, ['TAHUN', 'PRODUK', 'ANGSURAN', 'PLAFOND'], true)) $dimension = 'TAHUN';

        $nominalField = strtolower(trim((string)($b['nominal_field'] ?? $b['hitung_berdasarkan'] ?? 'saldo_bank')));
        $nominalColumn = $nominalField === 'baki_debet' ? 'baki_debet' : 'saldo_bank';
        $kodeKantor = !empty($b['kode_kantor']) ? str_pad((string)$b['kode_kantor'], 3, '0', STR_PAD_LEFT) : null;
        $korwil = !empty($b['korwil']) ? strtoupper(trim((string)$b['korwil'])) : null;
        $kankas = !empty($b['kode_kankas']) ? trim((string)$b['kode_kankas']) : null;

        if (!$harian) return sendResponse(400, 'Tanggal Actual (Harian) wajib diisi.', null);

        $scopeSql = '';
        $params = [':harian_npl_breakdown' => $harian];
        if ($kodeKantor && $kodeKantor !== '000') {
            $scopeSql .= ' AND n.kode_cabang = :npl_breakdown_kantor';
            $params[':npl_breakdown_kantor'] = $kodeKantor;
        } elseif ($korwil) {
            $ranges = [
                'SEMARANG' => ['001', '007'],
                'SOLO' => ['008', '014'],
                'BANYUMAS' => ['015', '021'],
                'PEKALONGAN' => ['022', '028'],
            ];
            if (isset($ranges[$korwil])) {
                $scopeSql .= ' AND n.kode_cabang BETWEEN :npl_breakdown_kw_start AND :npl_breakdown_kw_end';
                $params[':npl_breakdown_kw_start'] = $ranges[$korwil][0];
                $params[':npl_breakdown_kw_end'] = $ranges[$korwil][1];
            }
        }
        if ($kankas) {
            $scopeSql .= " AND COALESCE(NULLIF(TRIM(n.kode_group1), ''), CONCAT(n.kode_cabang, '000')) = :npl_breakdown_kankas";
            $params[':npl_breakdown_kankas'] = $kankas;
        }

        $productCodeExpr = "CASE WHEN n.created >= '2026-06-01'
                                THEN COALESCE(NULLIF(TRIM(CAST(pk.kode_baru AS CHAR)), ''), CAST(n.kode_produk AS CHAR))
                                ELSE CAST(n.kode_produk AS CHAR) END";
        $base = "(
            SELECT n.*,
                   {$productCodeExpr} AS kode_produk_laporan
            FROM nominatif n
            LEFT JOIN produk_kredit pk ON CAST(pk.kode_produk AS CHAR) = CAST(n.kode_produk AS CHAR)
            WHERE n.created = :harian_npl_breakdown
              AND COALESCE(n.{$nominalColumn}, 0) > 0
              {$scopeSql}
        ) x";

        $productLabelExpr = "COALESCE(NULLIF(TRIM(p.nama_produk), ''), CONCAT('PRODUK ', COALESCE(x.kode_produk_laporan, '-')))";
        switch ($dimension) {
            case 'PRODUK':
                $groupKeyExpr = 'x.kode_produk_laporan';
                $groupLabelExpr = $productLabelExpr;
                $groupBy = "x.kode_produk_laporan, p.nama_produk";
                $orderBy = 'npl_os DESC, group_label ASC';
                break;
            case 'ANGSURAN':
                $groupKeyExpr = "CASE
                    WHEN x.jml_angsuran IS NULL OR x.jml_angsuran <= 0 THEN 'UNKNOWN'
                    WHEN x.jml_angsuran <= 12 THEN '1'
                    WHEN x.jml_angsuran <= 36 THEN '2'
                    WHEN x.jml_angsuran <= 60 THEN '3'
                    ELSE '4' END";
                $groupLabelExpr = "CASE
                    WHEN x.jml_angsuran IS NULL OR x.jml_angsuran <= 0 THEN 'Tidak diketahui'
                    WHEN x.jml_angsuran <= 12 THEN '<= 1 tahun'
                    WHEN x.jml_angsuran <= 36 THEN '2 - 3 tahun'
                    WHEN x.jml_angsuran <= 60 THEN '> 3 - <= 5 tahun'
                    ELSE '> 5 tahun' END";
                $groupBy = $groupKeyExpr;
                $orderBy = "CASE WHEN group_key = 'UNKNOWN' THEN 1 ELSE 0 END, CAST(NULLIF(group_key, 'UNKNOWN') AS UNSIGNED) ASC";
                break;
            case 'PLAFOND':
                $groupKeyExpr = "CASE
                    WHEN COALESCE(x.jml_pinjaman, x.plafond, 0) <= 10000000 THEN '1'
                    WHEN COALESCE(x.jml_pinjaman, x.plafond, 0) <= 100000000 THEN '2'
                    WHEN COALESCE(x.jml_pinjaman, x.plafond, 0) <= 500000000 THEN '3'
                    ELSE '4' END";
                $groupLabelExpr = "CASE
                    WHEN COALESCE(x.jml_pinjaman, x.plafond, 0) <= 10000000 THEN '<= 10 Juta'
                    WHEN COALESCE(x.jml_pinjaman, x.plafond, 0) <= 100000000 THEN '> 10 - 100 Juta'
                    WHEN COALESCE(x.jml_pinjaman, x.plafond, 0) <= 500000000 THEN '> 100 - 500 Juta'
                    ELSE '> 500 Juta' END";
                $groupBy = $groupKeyExpr;
                $orderBy = 'CAST(group_key AS UNSIGNED) ASC';
                break;
            case 'TAHUN':
            default:
                $groupKeyExpr = "CASE
                    WHEN x.tgl_realisasi IS NULL OR YEAR(x.tgl_realisasi) < 1900 THEN 'UNKNOWN'
                    WHEN YEAR(x.tgl_realisasi) <= 2019 THEN '<= 2019'
                    ELSE CAST(YEAR(x.tgl_realisasi) AS CHAR) END";
                $groupLabelExpr = $groupKeyExpr;
                $groupBy = $groupKeyExpr;
                $orderBy = "CASE WHEN group_key = 'UNKNOWN' THEN 2 WHEN group_key = '<= 2019' THEN 0 ELSE 1 END, CAST(NULLIF(group_key, '<= 2019') AS UNSIGNED) ASC";
                break;
        }

        $nplCondition = "UPPER(TRIM(CAST(x.kolektibilitas AS CHAR))) IN ('KL', 'D', 'M')";
        $nominalExpr = "COALESCE(x.{$nominalColumn}, 0)";
        $sql = "
            SELECT
                {$groupKeyExpr} AS group_key,
                {$groupLabelExpr} AS group_label,
                COUNT(x.no_rekening) AS total_noa,
                SUM({$nominalExpr}) AS total_os,
                SUM(CASE WHEN {$nplCondition} THEN 1 ELSE 0 END) AS npl_noa,
                SUM(CASE WHEN {$nplCondition} THEN {$nominalExpr} ELSE 0 END) AS npl_os
            FROM {$base}
            LEFT JOIN produk_kredit p ON CAST(p.kode_produk AS CHAR) = CAST(x.kode_produk_laporan AS CHAR)
            GROUP BY {$groupBy}
            ORDER BY {$orderBy}
        ";

        try {
            $stmt = $this->pdo->prepare($sql);
            foreach ($params as $key => $value) $stmt->bindValue($key, $value);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $grand = ['total_noa' => 0, 'total_os' => 0.0, 'npl_noa' => 0, 'npl_os' => 0.0];
            foreach ($rows as &$row) {
                $row['total_noa'] = (int)$row['total_noa'];
                $row['total_os'] = (float)$row['total_os'];
                $row['npl_noa'] = (int)$row['npl_noa'];
                $row['npl_os'] = (float)$row['npl_os'];
                $row['npl_pct'] = $row['total_os'] > 0 ? round($row['npl_os'] * 100 / $row['total_os'], 2) : 0;
                $grand['total_noa'] += $row['total_noa'];
                $grand['total_os'] += $row['total_os'];
                $grand['npl_noa'] += $row['npl_noa'];
                $grand['npl_os'] += $row['npl_os'];
            }
            unset($row);
            $grand['npl_pct'] = $grand['total_os'] > 0 ? round($grand['npl_os'] * 100 / $grand['total_os'], 2) : 0;

            return sendResponse(200, 'Berhasil ambil breakdown NPL', [
                'meta' => [
                    'dimension' => $dimension,
                    'nominal_field' => $nominalColumn,
                    'tanggal' => $harian,
                    'aturan_tahun' => '<= 2019 digabung, lalu 2020 dan seterusnya.',
                ],
                'dimension' => $dimension,
                'nominal_field' => $nominalColumn,
                'grand_total' => $grand,
                'data' => $rows,
            ]);
        } catch (PDOException $e) {
            error_log('Error getNplBreakdown: ' . $e->getMessage());
            return sendResponse(500, 'PDO Error: ' . $e->getMessage(), null);
        }
    }

    /** Detail debitur untuk irisan NPL pada card breakdown dashboard. */
    public function getNplBreakdownDetail($input = null) {
        $b = is_array($input) ? $input : [];
        $harian = $b['harian_date'] ?? date('Y-m-d');
        $dimension = strtoupper(trim((string)($b['dimension'] ?? 'TAHUN')));
        if (!in_array($dimension, ['TAHUN', 'PRODUK', 'ANGSURAN', 'PLAFOND'], true)) $dimension = 'TAHUN';
        $groupKey = trim((string)($b['group_key'] ?? ''));
        $nominalField = strtolower(trim((string)($b['nominal_field'] ?? $b['hitung_berdasarkan'] ?? 'saldo_bank')));
        $nominalColumn = $nominalField === 'baki_debet' ? 'baki_debet' : 'saldo_bank';
        $kodeKantor = !empty($b['kode_kantor']) ? str_pad((string)$b['kode_kantor'], 3, '0', STR_PAD_LEFT) : null;
        $korwil = !empty($b['korwil']) ? strtoupper(trim((string)$b['korwil'])) : null;
        $kankas = !empty($b['kode_kankas']) ? trim((string)$b['kode_kankas']) : null;
        if (!$harian) return sendResponse(400, 'Tanggal Actual (Harian) wajib diisi.', null);

        $scopeSql = '';
        $params = [':harian_npl_detail' => $harian];
        if ($kodeKantor && $kodeKantor !== '000') {
            $scopeSql .= ' AND x.kode_cabang = :npl_detail_kantor';
            $params[':npl_detail_kantor'] = $kodeKantor;
        } elseif ($korwil) {
            $ranges = ['SEMARANG'=>['001','007'],'SOLO'=>['008','014'],'BANYUMAS'=>['015','021'],'PEKALONGAN'=>['022','028']];
            if (isset($ranges[$korwil])) {
                $scopeSql .= ' AND x.kode_cabang BETWEEN :npl_detail_kw_start AND :npl_detail_kw_end';
                $params[':npl_detail_kw_start'] = $ranges[$korwil][0];
                $params[':npl_detail_kw_end'] = $ranges[$korwil][1];
            }
        }
        if ($kankas) {
            $scopeSql .= " AND COALESCE(NULLIF(TRIM(x.kode_group1), ''), CONCAT(x.kode_cabang, '000')) = :npl_detail_kankas";
            $params[':npl_detail_kankas'] = $kankas;
        }

        $productCodeExpr = "CASE WHEN x.created >= '2026-06-01'
                                THEN COALESCE(NULLIF(TRIM(CAST(pk.kode_baru AS CHAR)), ''), CAST(x.kode_produk AS CHAR))
                                ELSE CAST(x.kode_produk AS CHAR) END";
        $productLabelExpr = "COALESCE(NULLIF(TRIM(p.nama_produk), ''), CONCAT('PRODUK ', COALESCE({$productCodeExpr}, '-')))";
        switch ($dimension) {
            case 'PRODUK':
                $groupExpr = $productCodeExpr;
                break;
            case 'ANGSURAN':
                $groupExpr = "CASE
                    WHEN x.jml_angsuran IS NULL OR x.jml_angsuran <= 0 THEN 'UNKNOWN'
                    WHEN x.jml_angsuran <= 12 THEN '1'
                    WHEN x.jml_angsuran <= 36 THEN '2'
                    WHEN x.jml_angsuran <= 60 THEN '3'
                    ELSE '4' END";
                break;
            case 'PLAFOND':
                $groupExpr = "CASE
                    WHEN COALESCE(x.jml_pinjaman, x.plafond, 0) <= 10000000 THEN '1'
                    WHEN COALESCE(x.jml_pinjaman, x.plafond, 0) <= 100000000 THEN '2'
                    WHEN COALESCE(x.jml_pinjaman, x.plafond, 0) <= 500000000 THEN '3'
                    ELSE '4' END";
                break;
            case 'TAHUN':
            default:
                $groupExpr = "CASE
                    WHEN x.tgl_realisasi IS NULL OR YEAR(x.tgl_realisasi) < 1900 THEN 'UNKNOWN'
                    WHEN YEAR(x.tgl_realisasi) <= 2019 THEN '<= 2019'
                    ELSE CAST(YEAR(x.tgl_realisasi) AS CHAR) END";
                break;
        }
        $groupFilter = $groupKey !== '' ? " AND ({$groupExpr}) = :npl_detail_group_key" : '';
        if ($groupKey !== '') $params[':npl_detail_group_key'] = $groupKey;
        $nplCondition = "UPPER(TRIM(CAST(x.kolektibilitas AS CHAR))) IN ('KL', 'D', 'M')";

        $sql = "
            SELECT x.no_rekening, x.nama_nasabah, x.kode_cabang, x.kode_group1,
                   {$productLabelExpr} AS nama_produk,
                   x.kolektibilitas, x.tgl_realisasi, x.jml_angsuran,
                   COALESCE(x.jml_pinjaman, x.plafond, 0) AS jml_pinjaman,
                   COALESCE(x.{$nominalColumn}, 0) AS nominal_npl,
                   COALESCE(x.hari_menunggak, 0) AS hari_menunggak,
                   COALESCE(x.tunggakan_pokok, 0) AS tunggakan_pokok,
                   COALESCE(x.tunggakan_bunga, 0) AS tunggakan_bunga,
                   COALESCE(x.tunggakan_pokok, 0) + COALESCE(x.tunggakan_bunga, 0) AS total_tunggakan
            FROM nominatif x
            LEFT JOIN produk_kredit pk ON CAST(pk.kode_produk AS CHAR) = CAST(x.kode_produk AS CHAR)
            LEFT JOIN produk_kredit p ON CAST(p.kode_produk AS CHAR) = CAST({$productCodeExpr} AS CHAR)
            WHERE x.created = :harian_npl_detail
              AND COALESCE(x.{$nominalColumn}, 0) > 0
              AND {$nplCondition}{$scopeSql}{$groupFilter}
            ORDER BY nominal_npl DESC, x.no_rekening ASC
            LIMIT 5000
        ";
        try {
            $stmt = $this->pdo->prepare($sql);
            foreach ($params as $key => $value) $stmt->bindValue($key, $value);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$row) {
                foreach (['jml_pinjaman','nominal_npl','hari_menunggak','tunggakan_pokok','tunggakan_bunga','total_tunggakan'] as $key) $row[$key] = (float)($row[$key] ?? 0);
                $row['jml_angsuran'] = (int)($row['jml_angsuran'] ?? 0);
                $row['hari_menunggak'] = (int)$row['hari_menunggak'];
            }
            unset($row);
            return sendResponse(200, 'Berhasil ambil detail NPL', [
                'dimension' => $dimension,
                'group_key' => $groupKey,
                'nominal_field' => $nominalColumn,
                'data' => $rows,
            ]);
        } catch (PDOException $e) {
            error_log('Error getNplBreakdownDetail: ' . $e->getMessage());
            return sendResponse(500, 'PDO Error: ' . $e->getMessage(), null);
        }
    }

    /**
     * Gambaran kredit per kantor memakai lima kode produk hasil perampingan.
     */
    public function getGambaranKreditCabang($input = null) {
        $b = is_array($input) ? $input : [];
        $harian = trim((string)($b['harian_date'] ?? ''));
        $parsedDate = DateTime::createFromFormat('!Y-m-d', $harian);
        if (!$parsedDate || $parsedDate->format('Y-m-d') !== $harian) {
            return sendResponse(400, 'Tanggal nominatif tidak valid.', null);
        }
        if (!empty($b['resolve_latest_on_or_before'])) {
            try {
                $dateStmt = $this->pdo->prepare("SELECT DATE(MAX(created)) FROM nominatif WHERE created < DATE_ADD(:harian, INTERVAL 1 DAY)");
                $dateStmt->execute([':harian' => $harian]);
                $latestAvailableDate = (string)$dateStmt->fetchColumn();
                if ($latestAvailableDate !== '') $harian = $latestAvailableDate;
            } catch (PDOException $e) {
                error_log('Error resolving Gambaran Kredit Cabang snapshot date: ' . $e->getMessage());
                return sendResponse(500, 'Gagal menentukan tanggal snapshot terakhir.', null);
            }
        }

        $nominalField = strtolower(trim((string)($b['nominal_field'] ?? 'saldo_bank')));
        $nominalColumn = $nominalField === 'baki_debet' ? 'baki_debet' : 'saldo_bank';

        $larClosingDate = DateTimeImmutable::createFromFormat('!Y-m-d', $harian);
        $larPeriodStart = $larClosingDate->modify('first day of this month')->modify('-2 months')->format('Y-m-d');
        $larPeriodEndExclusive = $larClosingDate->modify('+1 day')->format('Y-m-d');

        $productCodes = ['135', '136', '137', '138', '139'];
        $nplCondition = "UPPER(TRIM(CAST(x.kolektibilitas AS CHAR))) IN ('KL','D','M')";
        $productSums = [];
        foreach ($productCodes as $code) {
            $productSums[] = "SUM(CASE WHEN x.kode_produk_laporan = '{$code}' THEN COALESCE(x.{$nominalColumn},0) ELSE 0 END) AS kredit_produk_{$code}";
            $productSums[] = "COUNT(DISTINCT CASE WHEN x.kode_produk_laporan = '{$code}' THEN x.no_rekening END) AS noa_produk_{$code}";
            $productSums[] = "SUM(CASE WHEN x.kode_produk_laporan = '{$code}' AND {$nplCondition} THEN COALESCE(x.{$nominalColumn},0) ELSE 0 END) AS npl_produk_{$code}";
        }

        $metrics = [
            "COUNT(DISTINCT x.no_rekening) AS noa_total",
            "SUM(COALESCE(x.{$nominalColumn},0)) AS kredit_total",
            "SUM(COALESCE(x.saldo_bank,0)) AS ead_total",
            "SUM(CASE WHEN {$nplCondition} THEN COALESCE(x.{$nominalColumn},0) ELSE 0 END) AS kredit_npl",
            "COUNT(DISTINCT CASE WHEN {$nplCondition} THEN x.no_rekening END) AS noa_npl",
        ];
        $metrics = array_merge($metrics, $productSums);

        $dpdBuckets = [
            '0' => 'COALESCE(x.hari_menunggak,0) = 0',
            '1_7' => 'x.hari_menunggak BETWEEN 1 AND 7',
            '8_30' => 'x.hari_menunggak BETWEEN 8 AND 30',
            '31_60' => 'x.hari_menunggak BETWEEN 31 AND 60',
            '61_90' => 'x.hari_menunggak BETWEEN 61 AND 90',
            '91_plus' => 'x.hari_menunggak > 90',
        ];
        foreach ($dpdBuckets as $key => $condition) {
            $metrics[] = "SUM(CASE WHEN {$condition} THEN COALESCE(x.{$nominalColumn},0) ELSE 0 END) AS kredit_dpd_{$key}";
            $metrics[] = "COUNT(DISTINCT CASE WHEN {$condition} THEN x.no_rekening END) AS noa_dpd_{$key}";
            $metrics[] = "SUM(CASE WHEN {$condition} THEN COALESCE(x.saldo_bank,0) ELSE 0 END) AS ead_dpd_{$key}";
            $ckpnDpdCondition = $condition;
            if ((string)$key === '0') {
                $ckpnDpdCondition = "({$condition}) AND UPPER(TRIM(COALESCE(x.status_rekening_ckpn,''))) <> 'TERDAPAT TUNGGAKAN ATAU RESTRUK'";
            } elseif ((string)$key === '8_30') {
                $ckpnDpdCondition = "({$condition}) OR (COALESCE(x.hari_menunggak,0) = 0 AND UPPER(TRIM(COALESCE(x.status_rekening_ckpn,''))) = 'TERDAPAT TUNGGAKAN ATAU RESTRUK')";
            }
            $metrics[] = "SUM(CASE WHEN ({$ckpnDpdCondition}) AND UPPER(TRIM(COALESCE(x.metode_hitung_ckpn,''))) = 'COLLECTIVE' THEN COALESCE(x.nilai_ckpn,0) ELSE 0 END) AS ckpn_collective_dpd_{$key}";
            $metrics[] = "SUM(CASE WHEN ({$ckpnDpdCondition}) AND UPPER(TRIM(COALESCE(x.metode_hitung_ckpn,''))) = 'INDIVIDUAL' THEN COALESCE(x.nilai_ckpn,0) ELSE 0 END) AS ckpn_individual_dpd_{$key}";
        }

        $kolekConditions = [
            'l' => "UPPER(TRIM(CAST(x.kolektibilitas AS CHAR))) IN ('L','1')",
            'dp' => "UPPER(TRIM(CAST(x.kolektibilitas AS CHAR))) IN ('DP','DPK','2')",
            'kl' => "UPPER(TRIM(CAST(x.kolektibilitas AS CHAR))) = 'KL'",
            'd' => "UPPER(TRIM(CAST(x.kolektibilitas AS CHAR))) = 'D'",
            'm' => "UPPER(TRIM(CAST(x.kolektibilitas AS CHAR))) = 'M'",
        ];
        foreach ($kolekConditions as $key => $condition) {
            $metrics[] = "SUM(CASE WHEN {$condition} THEN COALESCE(x.{$nominalColumn},0) ELSE 0 END) AS kredit_kolek_{$key}";
            $metrics[] = "COUNT(DISTINCT CASE WHEN {$condition} THEN x.no_rekening END) AS noa_kolek_{$key}";
            $metrics[] = "SUM(CASE WHEN {$condition} THEN COALESCE(x.saldo_bank,0) ELSE 0 END) AS ead_kolek_{$key}";
            $metrics[] = "SUM(CASE WHEN {$condition} AND UPPER(TRIM(COALESCE(x.metode_hitung_ckpn,''))) = 'COLLECTIVE' THEN COALESCE(x.nilai_ckpn,0) ELSE 0 END) AS ckpn_collective_kolek_{$key}";
            $metrics[] = "SUM(CASE WHEN {$condition} AND UPPER(TRIM(COALESCE(x.metode_hitung_ckpn,''))) = 'INDIVIDUAL' THEN COALESCE(x.nilai_ckpn,0) ELSE 0 END) AS ckpn_individual_kolek_{$key}";
            $metrics[] = "SUM(CASE WHEN {$condition} THEN COALESCE(x.nilai_ppapwd,0) ELSE 0 END) AS nilai_ppapwd_kolek_{$key}";
        }
        $larDpkCondition = "UPPER(TRIM(CAST(x.kolektibilitas AS CHAR))) IN ('DP','DPK','2')";
        $larNplCondition = "UPPER(TRIM(CAST(x.kolektibilitas AS CHAR))) IN ('KL','D','M')";
        $larRestrukCondition = "UPPER(TRIM(CAST(x.kolektibilitas AS CHAR))) IN ('L','1') AND UPPER(TRIM(COALESCE(x.status_restruk,''))) = 'RESTRUK' AND x.lar_restruk_match IS NOT NULL";
        $metrics[] = "SUM(CASE WHEN {$larDpkCondition} THEN COALESCE(x.baki_debet,0) ELSE 0 END) AS lar_dpk";
        $metrics[] = "SUM(CASE WHEN {$larNplCondition} THEN COALESCE(x.baki_debet,0) ELSE 0 END) AS lar_npl";
        $metrics[] = "SUM(CASE WHEN {$larRestrukCondition} THEN COALESCE(x.baki_debet,0) ELSE 0 END) AS lar_restruk_l";
        $metrics[] = "SUM(CASE WHEN UPPER(TRIM(COALESCE(x.metode_hitung_ckpn,''))) = 'COLLECTIVE' THEN COALESCE(x.nilai_ckpn,0) ELSE 0 END) AS ckpn_collective_total";
        $metrics[] = "SUM(CASE WHEN UPPER(TRIM(COALESCE(x.metode_hitung_ckpn,''))) = 'INDIVIDUAL' THEN COALESCE(x.nilai_ckpn,0) ELSE 0 END) AS ckpn_individual_total";

        $sql = "SELECT x.kode_cabang, ".implode(",\n", $metrics)."
            FROM (
                SELECT n.kode_cabang, n.no_rekening, n.kolektibilitas, n.hari_menunggak,
                       n.baki_debet, n.saldo_bank, n.jml_pinjaman, n.nilai_ckpn, n.nilai_ppapwd, n.metode_hitung_ckpn,
                       n.status_rekening_ckpn, n.status_restruk, r.no_rekening AS lar_restruk_match,
                       COALESCE(NULLIF(TRIM(CAST(pk.kode_baru AS CHAR)), ''), CAST(n.kode_produk AS CHAR)) AS kode_produk_laporan
                FROM nominatif n
                LEFT JOIN produk_kredit pk ON CAST(pk.kode_produk AS CHAR) = CAST(n.kode_produk AS CHAR)
                LEFT JOIN (
                    SELECT DISTINCT kode_kantor, no_rekening
                    FROM update_realisasi_kredit
                    WHERE tanggal_realisasi >= :lar_period_start
                      AND tanggal_realisasi < :lar_period_end_exclusive
                ) r ON r.kode_kantor = n.kode_cabang AND r.no_rekening = n.no_rekening
                WHERE n.created = :harian
                  AND n.kode_cabang BETWEEN '001' AND '028'
                  AND (COALESCE(n.baki_debet,0) > 0 OR COALESCE(n.saldo_bank,0) > 0)
            ) x
            WHERE x.kode_produk_laporan IN ('135','136','137','138','139')
            GROUP BY x.kode_cabang
            ORDER BY x.kode_cabang";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':harian' => $harian,
                ':lar_period_start' => $larPeriodStart,
                ':lar_period_end_exclusive' => $larPeriodEndExclusive,
            ]);
            $byOffice = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $code = str_pad((string)$row['kode_cabang'], 3, '0', STR_PAD_LEFT);
                unset($row['kode_cabang']);
                foreach ($row as $key => $value) $row[$key] = (float)$value;
                $row['lar_total'] = $row['lar_dpk'] + $row['lar_npl'] + $row['lar_restruk_l'];
                $byOffice[$code] = $row;
            }

            $officeStmt = $this->pdo->query("SELECT LPAD(CAST(kode_kantor AS CHAR),3,'0') AS kode_kantor, nama_kantor FROM kode_kantor WHERE LPAD(CAST(kode_kantor AS CHAR),3,'0') BETWEEN '001' AND '028' ORDER BY kode_kantor");
            $offices = [];
            foreach ($officeStmt->fetchAll(PDO::FETCH_ASSOC) as $office) {
                $code = (string)$office['kode_kantor'];
                $offices[] = ['kode_kantor' => $code, 'nama_kantor' => $office['nama_kantor'], 'metrics' => $byOffice[$code] ?? []];
            }

            return sendResponse(200, 'Berhasil mengambil gambaran kredit cabang.', [
                'harian_date' => $harian,
                'nominal_field' => $nominalColumn,
                'produk' => [
                    ['kode_produk' => '135', 'nama_produk' => 'BKK Mikro'],
                    ['kode_produk' => '136', 'nama_produk' => 'BKK Agrari'],
                    ['kode_produk' => '137', 'nama_produk' => 'BKK Joglo'],
                    ['kode_produk' => '138', 'nama_produk' => 'BKK Migunani'],
                    ['kode_produk' => '139', 'nama_produk' => 'BKK Makaryo'],
                ],
                'offices' => $offices,
            ]);
        } catch (PDOException $e) {
            error_log('Error getGambaranKreditCabang: ' . $e->getMessage());
            return sendResponse(500, 'Gagal mengambil gambaran kredit cabang.', null);
        }
    }

    /**
     * REKAP PORTOFOLIO BERDASARKAN PRODUK LAPORAN.
     * Produk lama otomatis diarahkan ke kode_baru mulai tanggal efektif SK.
     */
    public function getRekapProdukKredit($input = null) {
        set_time_limit(300); ini_set('memory_limit', '1024M');

        $b = is_array($input) ? $input : [];
        $harian = $b['harian_date'] ?? date('Y-m-d');
        $yearsFilterRequested = array_key_exists('realisasi_tahun', $b);
        $requestedYears = $b['realisasi_tahun'] ?? [];
        if (!is_array($requestedYears)) $requestedYears = [$requestedYears];
        $realisasiYears = [];
        foreach ($requestedYears as $year) {
            $year = (int)$year;
            if ($year >= 1900 && $year <= 2100) $realisasiYears[$year] = $year;
        }
        $realisasiYears = array_values($realisasiYears);
        $kodeKantor = !empty($b['kode_kantor']) ? str_pad((string)$b['kode_kantor'], 3, '0', STR_PAD_LEFT) : null;
        $korwil = !empty($b['korwil']) ? strtoupper(trim((string)$b['korwil'])) : null;
        $kankas = !empty($b['kode_kankas']) ? trim((string)$b['kode_kankas']) : null;

        if (!$harian) return sendResponse(400, 'Tanggal Actual (Harian) wajib diisi.', null);

        $buildScope = static function (string $suffix) use ($kodeKantor, $korwil, $kankas): array {
            $where = '';
            $params = [];
            $param = static function (string $name) use ($suffix): string {
                return ':' . $name . '_' . $suffix;
            };

            if ($kodeKantor && $kodeKantor !== '000') {
                $name = $param('kode_kantor');
                $where .= ' AND n.kode_cabang = ' . $name;
                $params[$name] = $kodeKantor;
            } elseif ($korwil) {
                $ranges = [
                    'SEMARANG' => ['001', '007'],
                    'SOLO' => ['008', '014'],
                    'BANYUMAS' => ['015', '021'],
                    'PEKALONGAN' => ['022', '028'],
                ];
                if (isset($ranges[$korwil])) {
                    $start = $param('kw_start');
                    $end = $param('kw_end');
                    $where .= ' AND n.kode_cabang BETWEEN ' . $start . ' AND ' . $end;
                    $params[$start] = $ranges[$korwil][0];
                    $params[$end] = $ranges[$korwil][1];
                }
            }
            if ($kankas) {
                $name = $param('kode_kankas');
                $where .= " AND COALESCE(NULLIF(TRIM(n.kode_group1), ''), CONCAT(n.kode_cabang, '000')) = " . $name;
                $params[$name] = $kankas;
            }

            return ['sql' => $where, 'params' => $params];
        };

        $currentScope = $buildScope('produk');
        $yearWhere = '';
        $yearParams = [];
        if ($realisasiYears) {
            $yearPlaceholders = [];
            foreach ($realisasiYears as $index => $year) {
                $placeholder = ':realisasi_year_' . $index;
                $yearPlaceholders[] = $placeholder;
                $yearParams[$placeholder] = $year;
            }
            $yearWhere = ' AND YEAR(n.tgl_realisasi) IN (' . implode(', ', $yearPlaceholders) . ')';
        } elseif ($yearsFilterRequested) {
            // Checklist kosong berarti pengguna memang tidak memilih tahun apa pun.
            $yearWhere = ' AND 1 = 0';
        }
        $params = array_merge([':harian' => $harian], $currentScope['params'], $yearParams);

        $sql = "
            SELECT
                m.kode_produk_laporan AS kode_produk,
                COALESCE(p.nama_produk, CONCAT('PRODUK ', m.kode_produk_laporan)) AS nama_produk,
                COUNT(m.no_rekening) AS total_noa,
                SUM(COALESCE(m.baki_debet, 0)) AS total_os,
                SUM(CASE WHEN UPPER(TRIM(CAST(m.kolektibilitas AS CHAR))) IN ('L','1') THEN 1 ELSE 0 END) AS noa_l,
                SUM(CASE WHEN UPPER(TRIM(CAST(m.kolektibilitas AS CHAR))) IN ('L','1') THEN COALESCE(m.baki_debet,0) ELSE 0 END) AS os_l,
                SUM(CASE WHEN UPPER(TRIM(CAST(m.kolektibilitas AS CHAR))) IN ('DP','DPK','2') THEN 1 ELSE 0 END) AS noa_dp,
                SUM(CASE WHEN UPPER(TRIM(CAST(m.kolektibilitas AS CHAR))) IN ('DP','DPK','2') THEN COALESCE(m.baki_debet,0) ELSE 0 END) AS os_dp,
                SUM(CASE WHEN UPPER(TRIM(CAST(m.kolektibilitas AS CHAR))) = 'KL' THEN 1 ELSE 0 END) AS noa_kl,
                SUM(CASE WHEN UPPER(TRIM(CAST(m.kolektibilitas AS CHAR))) = 'KL' THEN COALESCE(m.baki_debet,0) ELSE 0 END) AS os_kl,
                SUM(CASE WHEN UPPER(TRIM(CAST(m.kolektibilitas AS CHAR))) = 'D' THEN 1 ELSE 0 END) AS noa_d,
                SUM(CASE WHEN UPPER(TRIM(CAST(m.kolektibilitas AS CHAR))) = 'D' THEN COALESCE(m.baki_debet,0) ELSE 0 END) AS os_d,
                SUM(CASE WHEN UPPER(TRIM(CAST(m.kolektibilitas AS CHAR))) = 'M' THEN 1 ELSE 0 END) AS noa_m,
                SUM(CASE WHEN UPPER(TRIM(CAST(m.kolektibilitas AS CHAR))) = 'M' THEN COALESCE(m.baki_debet,0) ELSE 0 END) AS os_m
            FROM (
                SELECT
                    n.*,
                    CASE
                        WHEN n.created >= '2026-06-01' THEN COALESCE(NULLIF(TRIM(CAST(pk.kode_baru AS CHAR)), ''), n.kode_produk)
                        ELSE n.kode_produk
                    END AS kode_produk_laporan
                FROM nominatif n
                LEFT JOIN produk_kredit pk ON CAST(pk.kode_produk AS CHAR) = CAST(n.kode_produk AS CHAR)
                WHERE n.created = :harian
                  AND COALESCE(n.baki_debet, 0) > 0
                  {$yearWhere}
                  {$currentScope['sql']}
            ) m
            LEFT JOIN produk_kredit p ON CAST(p.kode_produk AS CHAR) = CAST(m.kode_produk_laporan AS CHAR)
            GROUP BY m.kode_produk_laporan, p.nama_produk
            ORDER BY CAST(m.kode_produk_laporan AS UNSIGNED), m.kode_produk_laporan
        ";

        try {
            $stmt = $this->pdo->prepare($sql);
            foreach ($params as $key => $value) $stmt->bindValue($key, $value);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $grand = [
                'total_noa' => 0, 'total_os' => 0,
                'noa_l' => 0, 'os_l' => 0, 'noa_dp' => 0, 'os_dp' => 0,
                'noa_kl' => 0, 'os_kl' => 0, 'noa_d' => 0, 'os_d' => 0,
                'noa_m' => 0, 'os_m' => 0, 'noa_npl' => 0, 'os_npl' => 0,
            ];
            foreach ($rows as &$row) {
                foreach (['total_noa','noa_l','noa_dp','noa_kl','noa_d','noa_m'] as $key) $row[$key] = (int)$row[$key];
                foreach (['total_os','os_l','os_dp','os_kl','os_d','os_m'] as $key) $row[$key] = (float)$row[$key];
                $row['noa_npl'] = $row['noa_kl'] + $row['noa_d'] + $row['noa_m'];
                $row['os_npl'] = $row['os_kl'] + $row['os_d'] + $row['os_m'];
                foreach ($grand as $key => $_) $grand[$key] += (float)($row[$key] ?? 0);
            }
            unset($row);
            $grand['persen_npl'] = $grand['total_os'] > 0 ? round($grand['os_npl'] * 100 / $grand['total_os'], 2) : 0;

            $filterAktif = 'SEMUA CABANG (KONSOLIDASI)';
            if ($kankas) {
                $st = $this->pdo->prepare('SELECT deskripsi_group1 FROM kankas WHERE kode_group1 = ?');
                $st->execute([$kankas]);
                $filterAktif = $st->fetchColumn() ?: 'KANKAS ' . $kankas;
            } elseif ($kodeKantor && $kodeKantor !== '000') {
                $st = $this->pdo->prepare('SELECT nama_kantor FROM kode_kantor WHERE kode_kantor = ?');
                $st->execute([$kodeKantor]);
                $filterAktif = $st->fetchColumn() ?: 'CABANG ' . $kodeKantor;
            } elseif ($korwil) {
                $filterAktif = 'KORWIL ' . $korwil;
            }

            $yearOptionsStmt = $this->pdo->prepare("SELECT DISTINCT YEAR(tgl_realisasi) AS tahun FROM nominatif WHERE created = :tahun_created AND tgl_realisasi IS NOT NULL AND YEAR(tgl_realisasi) BETWEEN 1900 AND 2100 ORDER BY tahun DESC");
            $yearOptionsStmt->execute([':tahun_created' => $harian]);
            $yearOptions = array_values(array_filter(array_map('intval', $yearOptionsStmt->fetchAll(PDO::FETCH_COLUMN))));

            return sendResponse(200, 'Berhasil ambil rekap produk kredit', [
                'meta' => [
                    'filter_aktif' => $filterAktif,
                    'tanggal' => $harian,
                    'realisasi_tahun' => $realisasiYears ?: 'TIDAK ADA',
                    'realisasi_tahun_options' => $yearOptions,
                    'tanggal_efektif_produk_baru' => '2026-06-01',
                    'aturan_produk' => 'Produk lama dipetakan ke kode_baru mulai 01/06/2026.',
                ],
                'grand_total' => $grand,
                'data' => $rows,
            ]);
        } catch (PDOException $e) {
            error_log('Error getRekapProdukKredit: ' . $e->getMessage());
            return sendResponse(500, 'PDO Error: ' . $e->getMessage(), null);
        }
    }

    /** Detail akun untuk report By Produk, dengan filter status L/DP/KL/D/M. */
    public function getDetailProdukKredit($input = null) {
        set_time_limit(300); ini_set('memory_limit', '1024M');

        $b = is_array($input) ? $input : [];
        $harian = $b['harian_date'] ?? date('Y-m-d');
        $kodeProduk = isset($b['kode_produk']) ? trim((string)$b['kode_produk']) : '';
        $kodeProdukLama = isset($b['kode_produk_lama']) ? trim((string)$b['kode_produk_lama']) : '';
        $status = strtoupper(trim((string)($b['status'] ?? 'ALL')));
        $page = max(1, (int)($b['page'] ?? 1));
        $isExport = !empty($b['export_all']);
        $limit = $isExport ? min(15000, max(1, (int)($b['limit'] ?? 15000))) : min(200, max(1, (int)($b['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;
        $kodeKantor = !empty($b['kode_kantor']) ? str_pad((string)$b['kode_kantor'], 3, '0', STR_PAD_LEFT) : null;
        $korwil = !empty($b['korwil']) ? strtoupper(trim((string)$b['korwil'])) : null;
        $kankas = !empty($b['kode_kankas']) ? trim((string)$b['kode_kankas']) : null;

        $where = '';
        $params = [':harian' => $harian];
        $yearsFilterRequested = array_key_exists('realisasi_tahun', $b);
        $requestedYears = $b['realisasi_tahun'] ?? [];
        if (!is_array($requestedYears)) $requestedYears = [$requestedYears];
        $realisasiYears = [];
        foreach ($requestedYears as $year) {
            $year = (int)$year;
            if ($year >= 1900 && $year <= 2100) $realisasiYears[$year] = $year;
        }
        $realisasiYears = array_values($realisasiYears);
        if ($realisasiYears) {
            $placeholders = [];
            foreach ($realisasiYears as $index => $year) {
                $placeholder = ':produk_detail_year_' . $index;
                $placeholders[] = $placeholder;
                $params[$placeholder] = $year;
            }
            $where .= ' AND YEAR(m.tgl_realisasi) IN (' . implode(', ', $placeholders) . ')';
        } elseif ($yearsFilterRequested) {
            $where .= ' AND 1 = 0';
        }
        if ($kodeProduk !== '') { $where .= ' AND CAST(m.kode_produk_laporan AS CHAR) = :kode_produk'; $params[':kode_produk'] = $kodeProduk; }
        if ($kodeKantor && $kodeKantor !== '000') { $where .= ' AND m.kode_cabang = :kode_kantor'; $params[':kode_kantor'] = $kodeKantor; }
        elseif ($korwil) {
            $ranges = ['SEMARANG'=>['001','007'],'SOLO'=>['008','014'],'BANYUMAS'=>['015','021'],'PEKALONGAN'=>['022','028']];
            if (isset($ranges[$korwil])) { $where .= ' AND m.kode_cabang BETWEEN :kw_start AND :kw_end'; $params[':kw_start']=$ranges[$korwil][0]; $params[':kw_end']=$ranges[$korwil][1]; }
        }
        if ($kankas) { $where .= " AND COALESCE(NULLIF(TRIM(m.kode_group1), ''), CONCAT(m.kode_cabang, '000')) = :kode_kankas"; $params[':kode_kankas'] = $kankas; }
        if (in_array($status, ['L','DP','KL','D','M'], true)) {
            $statusSql = $status === 'L' ? "('L','1')" : ($status === 'DP' ? "('DP','DPK','2')" : "('{$status}')");
            $where .= " AND UPPER(TRIM(CAST(m.kolektibilitas AS CHAR))) IN $statusSql";
        }
        $optionWhere = $where;
        $optionParams = $params;
        if ($kodeProdukLama !== '') {
            $where .= ' AND CAST(m.kode_produk AS CHAR) = :kode_produk_lama';
            $params[':kode_produk_lama'] = $kodeProdukLama;
        }

        $base = "FROM (
                    SELECT n.*,
                           CASE WHEN n.created >= '2026-06-01'
                                THEN COALESCE(NULLIF(TRIM(CAST(pk.kode_baru AS CHAR)), ''), n.kode_produk)
                                ELSE n.kode_produk END AS kode_produk_laporan
                    FROM nominatif n
                    LEFT JOIN produk_kredit pk ON CAST(pk.kode_produk AS CHAR) = CAST(n.kode_produk AS CHAR)
                    WHERE n.created = :harian AND COALESCE(n.baki_debet,0) > 0
                 ) m
                 LEFT JOIN produk_kredit p ON CAST(p.kode_produk AS CHAR) = CAST(m.kode_produk_laporan AS CHAR)
                 LEFT JOIN produk_kredit pl ON CAST(pl.kode_produk AS CHAR) = CAST(m.kode_produk AS CHAR)
                 WHERE 1=1 $where";

        try {
            $options = [];
            $optionSql = "SELECT CAST(m.kode_produk AS CHAR) AS kode_produk_lama,
                                 COALESCE(pl.nama_produk, CONCAT('PRODUK ', m.kode_produk)) AS nama_produk_lama
                          $base";
            $optionSql = str_replace("WHERE 1=1 $where", "WHERE 1=1 $optionWhere", $optionSql)
                       . " GROUP BY m.kode_produk, pl.nama_produk
                           ORDER BY CAST(m.kode_produk AS UNSIGNED), m.kode_produk";
            $optionStmt = $this->pdo->prepare($optionSql);
            foreach ($optionParams as $key => $value) $optionStmt->bindValue($key, $value);
            $optionStmt->execute();
            $options = $optionStmt->fetchAll(PDO::FETCH_ASSOC);

            $count = $this->pdo->prepare("SELECT COUNT(1) $base");
            foreach ($params as $key => $value) $count->bindValue($key, $value);
            $count->execute();
            $total = (int)$count->fetchColumn();

            $sql = "SELECT m.no_rekening, m.nama_nasabah, m.alamat, m.hp AS no_hp,
                           m.kode_cabang, m.kode_group1, m.kode_group2,
                           COALESCE(p.nama_produk, CONCAT('PRODUK ', m.kode_produk_laporan)) AS nama_produk,
                           m.kode_produk_laporan AS kode_produk,
                           CAST(m.kode_produk AS CHAR) AS kode_produk_lama,
                           COALESCE(pl.nama_produk, CONCAT('PRODUK ', m.kode_produk)) AS nama_produk_lama,
                           m.tgl_realisasi, m.tgl_jatuh_tempo,
                           m.jml_pinjaman, m.baki_debet, m.saldo_bank, m.kolektibilitas,
                           m.hari_menunggak, m.tunggakan_pokok, m.tunggakan_bunga
                    $base ORDER BY m.baki_debet DESC, m.no_rekening ASC LIMIT :lim OFFSET :off";
            $stmt = $this->pdo->prepare($sql);
            foreach ($params as $key => $value) $stmt->bindValue($key, $value);
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $harianTs = strtotime($harian);
            foreach ($rows as &$row) {
                $row['baki_debet'] = (float)$row['baki_debet'];
                $row['saldo_bank'] = (float)$row['saldo_bank'];
                $row['jml_pinjaman'] = (float)$row['jml_pinjaman'];
                $row['tunggakan_pokok'] = (float)($row['tunggakan_pokok'] ?? 0);
                $row['tunggakan_bunga'] = (float)($row['tunggakan_bunga'] ?? 0);
                $row['hari_menunggak'] = (int)($row['hari_menunggak'] ?? 0);
                $realTs = !empty($row['tgl_realisasi']) ? strtotime((string)$row['tgl_realisasi']) : false;
                $row['usia_kredit_hari'] = ($realTs && $harianTs) ? max(0, (int)floor(($harianTs - $realTs) / 86400)) : null;
            }
            unset($row);

            return sendResponse(200, 'Berhasil ambil detail produk kredit', [
                'pagination' => ['current_page'=>$page, 'total_records'=>$total, 'total_pages'=>max(1, (int)ceil($total / $limit))],
                'produk_options' => $options,
                'data' => $rows,
            ]);
        } catch (PDOException $e) {
            error_log('Error getDetailProdukKredit: ' . $e->getMessage());
            return sendResponse(500, 'PDO Error: ' . $e->getMessage(), null);
        }
    }



}
