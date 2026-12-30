<?php

require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/LoanInstallmentHelper.php';
require_once __DIR__ . '/../helpers/rbac.php';

class FlowParController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    private function getKlFlowClassSql(string $alias = 'h'): string {
        $jtExpr = "({$alias}.tgl_jatuh_tempo IS NOT NULL AND {$alias}.tgl_jatuh_tempo <= :harian_date_class)";
        return "
            CASE
                WHEN COALESCE({$alias}.hari_menunggak_pokok, 0) > 90 AND COALESCE({$alias}.hari_menunggak_bunga, 0) > 90
                    THEN 'KL karena tunggakan pokok & bunga > 90 hari'
                WHEN COALESCE({$alias}.hari_menunggak_pokok, 0) > 90
                    THEN 'KL karena tunggakan pokok > 90 hari'
                WHEN COALESCE({$alias}.hari_menunggak_bunga, 0) > 90
                    THEN 'KL karena tunggakan bunga > 90 hari'
                WHEN {$jtExpr}
                    THEN 'KL karena jatuh tempo tagihan terakhir'
                WHEN COALESCE({$alias}.hari_menunggak, 0) < 90
                    THEN 'KL karena lainnya / one obligor'
                ELSE 'KL karena lainnya / one obligor'
            END
        ";
    }



    public function getFlowPar($input = []) {
        $closing_date = $input['closing_date'] ?? date('Y-m-d', strtotime('last day of previous month'));
        $harian_date  = $input['harian_date']  ?? date('Y-m-d');
        $modeHitung = strtolower(trim((string)($input['hitung_berdasarkan'] ?? 'saldo_bank')));
        $nominalColumn = $modeHitung === 'baki_debet' ? 'baki_debet' : 'saldo_bank';
        $kc           = $input['kode_kantor']  ?? null;
        $korwil       = strtoupper(trim((string)($input['korwil'] ?? '')));
        $korwilRanges = [
            'SEMARANG' => ['001', '007'],
            'SOLO' => ['008', '014'],
            'BANYUMAS' => ['015', '021'],
            'PEKALONGAN' => ['022', '028'],
        ];
        $korwilRange = $korwilRanges[$korwil] ?? null;

        if ($kc === '000' || $kc === '' || strtoupper((string)$kc) === 'ALL') $kc = null;

        // LOGIC GROUPING OTOMATIS
        if ($kc) {
            $masterTable  = "kankas k";
            $colKey       = "kode_group1"; 
            $selectName   = "k.deskripsi_group1 AS nama_kantor";
            $filterMaster = "WHERE k.kode_kantor = :kc_master";
            $joinKey      = "k.kode_group1";
            $filterHarian = "AND h.kode_cabang = :kc1";
            $filterClosing = "AND c.kode_cabang = :kc2";
            $kc_val       = str_pad((string)$kc, 3, '0', STR_PAD_LEFT);
        } else {
            $masterTable  = "kode_kantor k";
            $colKey       = "kode_cabang";
            $selectName   = "k.nama_kantor AS nama_kantor";
            $filterMaster = "WHERE k.kode_kantor <> '000'";
            if ($korwilRange) {
                $filterMaster .= " AND k.kode_kantor BETWEEN :kw_start_master AND :kw_end_master";
            }
            $joinKey      = "k.kode_kantor";
            $filterHarian = "";
            $filterClosing = "";
            $kc_val       = null;
        }

        $sql = "
            SELECT 
                $joinKey AS kode_cabang,
                $selectName,
                COUNT(c.no_rekening) AS noa_flow,
                COALESCE(SUM(CASE WHEN c.no_rekening IS NOT NULL THEN h.$nominalColumn ELSE 0 END), 0) AS baki_debet_flow,
                SUM(CASE
                    WHEN c.no_rekening IS NOT NULL
                     AND COALESCE(h.hari_menunggak_pokok, 0) <= 90
                     AND COALESCE(h.hari_menunggak_bunga, 0) <= 90
                    THEN 1 ELSE 0
                END) AS noa_jt_lain,
                COALESCE(SUM(CASE
                    WHEN c.no_rekening IS NOT NULL
                     AND COALESCE(h.hari_menunggak_pokok, 0) <= 90
                     AND COALESCE(h.hari_menunggak_bunga, 0) <= 90
                    THEN h.$nominalColumn ELSE 0
                END), 0) AS nom_jt_lain,
                SUM(CASE
                    WHEN c.no_rekening IS NOT NULL
                     AND COALESCE(h.hari_menunggak_pokok, 0) > 90
                     AND COALESCE(h.hari_menunggak_bunga, 0) <= 90
                    THEN 1 ELSE 0
                END) AS noa_pokok_90,
                COALESCE(SUM(CASE
                    WHEN c.no_rekening IS NOT NULL
                     AND COALESCE(h.hari_menunggak_pokok, 0) > 90
                     AND COALESCE(h.hari_menunggak_bunga, 0) <= 90
                    THEN h.$nominalColumn ELSE 0
                END), 0) AS nom_pokok_90,
                SUM(CASE
                    WHEN c.no_rekening IS NOT NULL
                     AND COALESCE(h.hari_menunggak_pokok, 0) <= 90
                     AND COALESCE(h.hari_menunggak_bunga, 0) > 90
                    THEN 1 ELSE 0
                END) AS noa_bunga_90,
                COALESCE(SUM(CASE
                    WHEN c.no_rekening IS NOT NULL
                     AND COALESCE(h.hari_menunggak_pokok, 0) <= 90
                     AND COALESCE(h.hari_menunggak_bunga, 0) > 90
                    THEN h.$nominalColumn ELSE 0
                END), 0) AS nom_bunga_90,
                SUM(CASE
                    WHEN c.no_rekening IS NOT NULL
                     AND COALESCE(h.hari_menunggak_pokok, 0) > 90
                     AND COALESCE(h.hari_menunggak_bunga, 0) > 90
                    THEN 1 ELSE 0
                END) AS noa_pokok_bunga_90,
                COALESCE(SUM(CASE
                    WHEN c.no_rekening IS NOT NULL
                     AND COALESCE(h.hari_menunggak_pokok, 0) > 90
                     AND COALESCE(h.hari_menunggak_bunga, 0) > 90
                    THEN h.$nominalColumn ELSE 0
                END), 0) AS nom_pokok_bunga_90
            FROM $masterTable
            LEFT JOIN nominatif h
                ON h.created = :harian_date
                AND h.kolektibilitas IN ('KL', 'D', 'M')
                AND h.$colKey = $joinKey
                $filterHarian
            LEFT JOIN nominatif c
                ON c.created = :closing_date
                AND c.no_rekening = h.no_rekening
                AND c.kolektibilitas IN ('L', 'DP')
                $filterClosing
            $filterMaster
            GROUP BY $joinKey, nama_kantor
            ORDER BY $joinKey ASC
        ";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':closing_date', $closing_date);
            $stmt->bindValue(':harian_date', $harian_date);
            
            if ($kc_val) {
                // Bind untuk filter master
                $stmt->bindValue(':kc_master', $kc_val);
                // Bind untuk CTE
                $stmt->bindValue(':kc1', $kc_val);
                $stmt->bindValue(':kc2', $kc_val);
            }
            if (!$kc_val && $korwilRange) {
                $stmt->bindValue(':kw_start_master', $korwilRange[0]);
                $stmt->bindValue(':kw_end_master', $korwilRange[1]);
            }
            
            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $grandTotal = [
                'kode_cabang'=>'',
                'nama_kantor'=>'TOTAL',
                'noa_flow'=>0,
                'baki_debet_flow'=>0,
                'noa_jt_lain'=>0,
                'nom_jt_lain'=>0,
                'noa_pokok_90'=>0,
                'nom_pokok_90'=>0,
                'noa_bunga_90'=>0,
                'nom_bunga_90'=>0,
                'noa_pokok_bunga_90'=>0,
                'nom_pokok_bunga_90'=>0
            ];
            foreach ($data as $row) {
                $grandTotal['noa_flow'] += (int)($row['noa_flow'] ?? 0);
                $grandTotal['baki_debet_flow'] += (float)($row['baki_debet_flow'] ?? 0);
                $grandTotal['noa_jt_lain'] += (int)($row['noa_jt_lain'] ?? 0);
                $grandTotal['nom_jt_lain'] += (float)($row['nom_jt_lain'] ?? 0);
                $grandTotal['noa_pokok_90'] += (int)($row['noa_pokok_90'] ?? 0);
                $grandTotal['nom_pokok_90'] += (float)($row['nom_pokok_90'] ?? 0);
                $grandTotal['noa_bunga_90'] += (int)($row['noa_bunga_90'] ?? 0);
                $grandTotal['nom_bunga_90'] += (float)($row['nom_bunga_90'] ?? 0);
                $grandTotal['noa_pokok_bunga_90'] += (int)($row['noa_pokok_bunga_90'] ?? 0);
                $grandTotal['nom_pokok_bunga_90'] += (float)($row['nom_pokok_bunga_90'] ?? 0);
            }

            sendResponse(200, "Berhasil ambil data Flow PAR", ['data' => $data, 'grand_total' => $grandTotal]);
        } catch (Exception $e) {
            sendResponse(500, "Error: " . $e->getMessage());
        }
    }

    /**
     * Ringkasan cockpit kredit: penyebab Flow PAR dan antrean potensi flow
     * per minggu jatuh tempo. Endpoint ini sengaja hanya mengembalikan
     * agregasi sehingga halaman dashboard tidak perlu memuat detail debitur.
     */
    public function getFlowParDashboard($input = []) {
        $closing_date = !empty($input['closing_date']) ? date('Y-m-d', strtotime($input['closing_date'])) : date('Y-m-d', strtotime('last day of previous month'));
        $harian_date  = !empty($input['harian_date']) ? date('Y-m-d', strtotime($input['harian_date'])) : date('Y-m-d');
        $modeHitung   = strtolower(trim((string)($input['hitung_berdasarkan'] ?? 'saldo_bank')));
        $nominalColumn = $modeHitung === 'baki_debet' ? 'baki_debet' : 'saldo_bank';
        $kodeKantor = trim((string)($input['kode_kantor'] ?? ''));
        $kodeKantor = str_replace('CABANG:', '', $kodeKantor);
        $kodeKantor = ($kodeKantor === '' || $kodeKantor === '000' || strtoupper($kodeKantor) === 'ALL') ? null : str_pad($kodeKantor, 3, '0', STR_PAD_LEFT);
        $korwil = strtoupper(trim((string)($input['korwil'] ?? '')));
        $korwil = str_replace('KORWIL:', '', $korwil);
        $korwilRanges = [
            'SEMARANG' => ['001', '007'],
            'SOLO' => ['008', '014'],
            'BANYUMAS' => ['015', '021'],
            'PEKALONGAN' => ['022', '028'],
        ];
        $korwilRange = $korwilRanges[$korwil] ?? null;
        $monthStart = date('Y-m-01', strtotime($harian_date));
        $monthEnd   = date('Y-m-t', strtotime($harian_date));

        $scope = function (string $alias, array &$params, string $suffix) use ($kodeKantor, $korwilRange): string {
            if ($kodeKantor !== null) {
                $params[":kc_{$suffix}"] = $kodeKantor;
                return " AND {$alias}.kode_cabang = :kc_{$suffix} ";
            }
            if ($korwilRange) {
                $params[":kw_start_{$suffix}"] = $korwilRange[0];
                $params[":kw_end_{$suffix}"] = $korwilRange[1];
                return " AND {$alias}.kode_cabang BETWEEN :kw_start_{$suffix} AND :kw_end_{$suffix} ";
            }
            return " AND {$alias}.kode_cabang <> '000' ";
        };

        $params = [
            ':closing_date' => $closing_date,
            ':harian_date' => $harian_date,
        ];
        $scopeHFlow = $scope('h', $params, 'flow_h');
        $scopeCFlow = $scope('c', $params, 'flow_c');

        try {
            $flowSql = "
                SELECT
                    COUNT(h.no_rekening) AS total_noa,
                    COALESCE(SUM(h.{$nominalColumn}), 0) AS total_nominal,
                    SUM(CASE WHEN COALESCE(h.hari_menunggak_pokok, 0) > 90 AND COALESCE(h.hari_menunggak_bunga, 0) <= 90 THEN 1 ELSE 0 END) AS pokok_noa,
                    COALESCE(SUM(CASE WHEN COALESCE(h.hari_menunggak_pokok, 0) > 90 AND COALESCE(h.hari_menunggak_bunga, 0) <= 90 THEN h.{$nominalColumn} ELSE 0 END), 0) AS pokok_nominal,
                    SUM(CASE WHEN COALESCE(h.hari_menunggak_pokok, 0) <= 90 AND COALESCE(h.hari_menunggak_bunga, 0) > 90 THEN 1 ELSE 0 END) AS bunga_noa,
                    COALESCE(SUM(CASE WHEN COALESCE(h.hari_menunggak_pokok, 0) <= 90 AND COALESCE(h.hari_menunggak_bunga, 0) > 90 THEN h.{$nominalColumn} ELSE 0 END), 0) AS bunga_nominal,
                    SUM(CASE WHEN COALESCE(h.hari_menunggak_pokok, 0) > 90 AND COALESCE(h.hari_menunggak_bunga, 0) > 90 THEN 1 ELSE 0 END) AS pokok_bunga_noa,
                    COALESCE(SUM(CASE WHEN COALESCE(h.hari_menunggak_pokok, 0) > 90 AND COALESCE(h.hari_menunggak_bunga, 0) > 90 THEN h.{$nominalColumn} ELSE 0 END), 0) AS pokok_bunga_nominal,
                    SUM(CASE WHEN COALESCE(h.hari_menunggak_pokok, 0) <= 90 AND COALESCE(h.hari_menunggak_bunga, 0) <= 90 THEN 1 ELSE 0 END) AS lainnya_noa,
                    COALESCE(SUM(CASE WHEN COALESCE(h.hari_menunggak_pokok, 0) <= 90 AND COALESCE(h.hari_menunggak_bunga, 0) <= 90 THEN h.{$nominalColumn} ELSE 0 END), 0) AS lainnya_nominal
                FROM nominatif h
                INNER JOIN nominatif c ON c.no_rekening = h.no_rekening
                    AND c.created = :closing_date
                    AND c.kolektibilitas IN ('L', 'DP')
                    {$scopeCFlow}
                WHERE h.created = :harian_date
                    AND h.kolektibilitas IN ('KL', 'D', 'M')
                    {$scopeHFlow}
            ";
            $stmt = $this->pdo->prepare($flowSql);
            foreach ($params as $key => $value) $stmt->bindValue($key, $value);
            $stmt->execute();
            $flow = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

            $weekParams = [
                ':closing_date_week' => $closing_date,
                ':harian_date_week' => $harian_date,
                ':month_start_week' => $monthStart,
                ':month_end_week' => $monthEnd,
                ':harian_date_overdue' => $harian_date,
                ':harian_date_overdue_nominal' => $harian_date,
            ];
            $scopeHWeek = $scope('h', $weekParams, 'week_h');
            $scopeCWeek = $scope('c', $weekParams, 'week_c');
            $weekSql = "
                SELECT
                    CASE
                        WHEN DAY(h.tgl_jatuh_tempo) <= 7 THEN 1
                        WHEN DAY(h.tgl_jatuh_tempo) <= 14 THEN 2
                        WHEN DAY(h.tgl_jatuh_tempo) <= 21 THEN 3
                        ELSE 4
                    END AS week_no,
                    COUNT(h.no_rekening) AS noa,
                    COALESCE(SUM(h.{$nominalColumn}), 0) AS nominal,
                    COALESCE(SUM(h.tunggakan_pokok), 0) AS tunggakan_pokok,
                    COALESCE(SUM(h.tunggakan_bunga), 0) AS tunggakan_bunga,
                    SUM(CASE WHEN h.tgl_jatuh_tempo < DATE_ADD(:harian_date_overdue, INTERVAL 1 DAY) THEN 1 ELSE 0 END) AS overdue_noa,
                    COALESCE(SUM(CASE WHEN h.tgl_jatuh_tempo < DATE_ADD(:harian_date_overdue_nominal, INTERVAL 1 DAY) THEN h.{$nominalColumn} ELSE 0 END), 0) AS overdue_nominal
                FROM nominatif h
                INNER JOIN nominatif c ON c.no_rekening = h.no_rekening
                    AND c.created = :closing_date_week
                    AND c.kolektibilitas IN ('L', 'DP')
                    {$scopeCWeek}
                WHERE h.created = :harian_date_week
                    AND h.kolektibilitas IN ('L', 'DP')
                    AND h.tgl_jatuh_tempo IS NOT NULL
                    AND h.tgl_jatuh_tempo >= :month_start_week
                    AND h.tgl_jatuh_tempo < DATE_ADD(:month_end_week, INTERVAL 1 DAY)
                    {$scopeHWeek}
                GROUP BY week_no
                ORDER BY week_no
            ";
            $weekStmt = $this->pdo->prepare($weekSql);
            foreach ($weekParams as $key => $value) $weekStmt->bindValue($key, $value);
            $weekStmt->execute();
            $weeks = $weekStmt->fetchAll(PDO::FETCH_ASSOC);

            $weekMap = [];
            foreach ($weeks as $week) {
                $weekNo = (int)($week['week_no'] ?? 0);
                if ($weekNo < 1 || $weekNo > 4) continue;
                $weekMap[$weekNo] = [
                    'week' => $weekNo,
                    'label' => 'Minggu ' . $weekNo,
                    'range' => $weekNo === 1 ? 'Tgl 1–7' : ($weekNo === 2 ? 'Tgl 8–14' : ($weekNo === 3 ? 'Tgl 15–21' : 'Tgl 22–akhir bulan')),
                    'noa' => (int)($week['noa'] ?? 0),
                    'nominal' => (float)($week['nominal'] ?? 0),
                    'tunggakan_pokok' => (float)($week['tunggakan_pokok'] ?? 0),
                    'tunggakan_bunga' => (float)($week['tunggakan_bunga'] ?? 0),
                    'total_tunggakan' => (float)($week['tunggakan_pokok'] ?? 0) + (float)($week['tunggakan_bunga'] ?? 0),
                    'overdue_noa' => (int)($week['overdue_noa'] ?? 0),
                    'overdue_nominal' => (float)($week['overdue_nominal'] ?? 0),
                ];
            }
            for ($i = 1; $i <= 4; $i++) {
                if (!isset($weekMap[$i])) $weekMap[$i] = [
                    'week' => $i,
                    'label' => 'Minggu ' . $i,
                    'range' => $i === 1 ? 'Tgl 1–7' : ($i === 2 ? 'Tgl 8–14' : ($i === 3 ? 'Tgl 15–21' : 'Tgl 22–akhir bulan')),
                    'noa' => 0, 'nominal' => 0, 'tunggakan_pokok' => 0, 'tunggakan_bunga' => 0,
                    'total_tunggakan' => 0, 'overdue_noa' => 0, 'overdue_nominal' => 0,
                ];
            }
            ksort($weekMap);

            $flowKeys = ['total_noa','total_nominal','pokok_noa','pokok_nominal','bunga_noa','bunga_nominal','pokok_bunga_noa','pokok_bunga_nominal','lainnya_noa','lainnya_nominal'];
            $flowOut = [];
            foreach ($flowKeys as $key) $flowOut[$key] = (float)($flow[$key] ?? 0);
            foreach (['total_noa','pokok_noa','bunga_noa','pokok_bunga_noa','lainnya_noa'] as $key) $flowOut[$key] = (int)$flowOut[$key];
            $flowOut['categories'] = [
                ['key'=>'pokok','label'=>'Tunggakan pokok >90 hari','noa'=>$flowOut['pokok_noa'],'nominal'=>$flowOut['pokok_nominal']],
                ['key'=>'bunga','label'=>'Tunggakan bunga >90 hari','noa'=>$flowOut['bunga_noa'],'nominal'=>$flowOut['bunga_nominal']],
                ['key'=>'pokok_bunga','label'=>'Tunggakan pokok & bunga >90 hari','noa'=>$flowOut['pokok_bunga_noa'],'nominal'=>$flowOut['pokok_bunga_nominal']],
                ['key'=>'lainnya','label'=>'Lainnya / JT / one obligor','noa'=>$flowOut['lainnya_noa'],'nominal'=>$flowOut['lainnya_nominal']],
            ];
            $flowOut['weeks'] = array_values($weekMap);

            sendResponse(200, 'Berhasil ambil cockpit Flow PAR', [
                'params' => [
                    'closing_date' => $closing_date,
                    'harian_date' => $harian_date,
                    'kode_kantor' => $kodeKantor,
                    'korwil' => $korwil ?: null,
                    'nominal_field' => $nominalColumn,
                ],
                'data' => $flowOut,
            ]);
        } catch (Exception $e) {
            sendResponse(500, 'Error cockpit Flow PAR: ' . $e->getMessage());
        }
    }

    /**
     * Detail Flow PAR untuk cockpit migrasi kolek.
     * Endpoint ini memakai query detail yang sudah teruji di menu Flow PAR,
     * tetapi menerima klasifikasi ringkas dari kartu dashboard.
     */
    public function getFlowParDashboardDetail($input = []) {
        $classification = strtolower(trim((string)($input['klasifikasi_flow'] ?? '')));
        $classificationMap = [
            'pokok' => 'pokok_90',
            'pokok_90' => 'pokok_90',
            'bunga' => 'bunga_90',
            'bunga_90' => 'bunga_90',
            'pokok_bunga' => 'pokok_bunga_90',
            'pokok_bunga_90' => 'pokok_bunga_90',
            'lainnya' => 'jt_lain',
            'jt_lain' => 'jt_lain',
        ];
        $input['klasifikasi_flow'] = $classificationMap[$classification] ?? '';
        $this->getDebiturFlowPar($input);
    }

    public function getDebiturFlowPar($input) {
        $kode_kantor  = str_pad($input['kode_kantor'] ?? '', 3, '0', STR_PAD_LEFT);
        $kode_kankas  = $input['kode_kankas'] ?? '';
        $korwil       = strtoupper(trim((string)($input['korwil'] ?? '')));
        $korwilRanges = [
            'SEMARANG' => ['001', '007'],
            'SOLO' => ['008', '014'],
            'BANYUMAS' => ['015', '021'],
            'PEKALONGAN' => ['022', '028'],
        ];
        $korwilRange = $korwilRanges[$korwil] ?? null;
        $closing_date = $input['closing_date'] ?? date('Y-m-d', strtotime('last day of previous month'));
        $harian_date  = $input['harian_date']  ?? date('Y-m-d');
        $modeHitung = strtolower(trim((string)($input['hitung_berdasarkan'] ?? 'saldo_bank')));
        $nominalColumn = $modeHitung === 'baki_debet' ? 'baki_debet' : 'saldo_bank';
        $month_start  = date('Y-m-01', strtotime($harian_date));
        $next_month_start = date('Y-m-01', strtotime('+1 month', strtotime($harian_date)));
        $serverPagination = !empty($input['server_pagination']);
        $exportAll = $serverPagination && !empty($input['export_all']);
        $page = min(100000, max(1, (int)($input['page'] ?? 1)));
        $pageSize = min(100, max(10, (int)($input['limit'] ?? 50)));
        $offset = ($page - 1) * $pageSize;
        $search = trim((string)($input['search'] ?? ''));
        $search = function_exists('mb_substr') ? mb_substr($search, 0, 100, 'UTF-8') : substr($search, 0, 100);
        $commitmentFilter = in_array(($input['commitment_filter'] ?? 'all'), ['committed', 'none'], true)
            ? $input['commitment_filter']
            : 'all';

        $filterCabang = "";
        $filterKankas = "";
        $filterKlasifikasi = "";
        $klasifikasi = $input['klasifikasi_flow'] ?? '';
        
        if ($kode_kantor !== '000' && $kode_kantor !== '') {
            $filterCabang = " AND h.kode_cabang = :kc1 ";
        } elseif ($korwilRange) {
            $filterCabang = " AND h.kode_cabang BETWEEN :kw_start AND :kw_end ";
        }
        if ($kode_kankas !== '') {
            $filterKankas = " AND h.kode_group1 = :kankas1 ";
        }
        if ($klasifikasi === 'jt_lain') {
            $filterKlasifikasi = " AND COALESCE(h.hari_menunggak_pokok, 0) <= 90 AND COALESCE(h.hari_menunggak_bunga, 0) <= 90 ";
        } elseif ($klasifikasi === 'pokok_90') {
            $filterKlasifikasi = " AND COALESCE(h.hari_menunggak_pokok, 0) > 90 AND COALESCE(h.hari_menunggak_bunga, 0) <= 90 ";
        } elseif ($klasifikasi === 'bunga_90') {
            $filterKlasifikasi = " AND COALESCE(h.hari_menunggak_pokok, 0) <= 90 AND COALESCE(h.hari_menunggak_bunga, 0) > 90 ";
        } elseif ($klasifikasi === 'pokok_bunga_90') {
            $filterKlasifikasi = " AND COALESCE(h.hari_menunggak_pokok, 0) > 90 AND COALESCE(h.hari_menunggak_bunga, 0) > 90 ";
        }

        $filterHarian = $filterCabang . $filterKankas . $filterKlasifikasi;
        $hasCommitmentSql = "((TRIM(COALESCE(km_last.komitmen, '')) <> ''
            AND LOWER(TRIM(km_last.komitmen)) NOT IN ('-', 'belum ada', 'belum komitmen', 'tidak ada'))
            OR km_last.tgl_pembayaran IS NOT NULL
            OR COALESCE(km_last.nominal, 0) > 0)";
        $filterCommitment = '';
        if ($serverPagination && $commitmentFilter === 'committed') {
            $filterCommitment = " AND $hasCommitmentSql";
        } elseif ($serverPagination && $commitmentFilter === 'none') {
            $filterCommitment = " AND NOT $hasCommitmentSql";
        }

        $filterSearch = '';
        if ($serverPagination && $search !== '') {
            $filterSearch = " AND (
                LOWER(COALESCE(h.no_rekening, '')) LIKE :search_rekening ESCAPE '!'
                OR LOWER(COALESCE(h.nama_nasabah, '')) LIKE :search_nama ESCAPE '!'
                OR LOWER(COALESCE(h.alamat, '')) LIKE :search_alamat ESCAPE '!'
                OR LOWER(COALESCE(h.kolektibilitas, '')) LIKE :search_kolek ESCAPE '!'
                OR LOWER(COALESCE(km_last.komitmen, '')) LIKE :search_komitmen ESCAPE '!'
                OR LOWER(COALESCE(CAST(km_last.tgl_pembayaran AS CHAR), '')) LIKE :search_tanggal ESCAPE '!'
            )";
        }

        $summarySelect = $serverPagination ? ",
                COUNT(*) OVER() AS __summary_candidates,
                SUM(CASE WHEN $hasCommitmentSql THEN 1 ELSE 0 END) OVER() AS __summary_committed,
                SUM(CASE WHEN $hasCommitmentSql THEN COALESCE(km_last.nominal, 0) ELSE 0 END) OVER() AS __summary_promise,
                SUM(COALESCE(h.$nominalColumn, 0)) OVER() AS __summary_bd,
                SUM(COALESCE(h.tunggakan_pokok, 0)) OVER() AS __summary_tp,
                SUM(COALESCE(h.tunggakan_bunga, 0)) OVER() AS __summary_tb,
                SUM(COALESCE(h.tunggakan_pokok, 0) + COALESCE(h.tunggakan_bunga, 0)) OVER() AS __summary_tt,
                SUM(COALESCE(tb.saldo_akhir, 0)) OVER() AS __summary_sa,
                SUM(COALESCE(trx.angsuran_pokok, 0)) OVER() AS __summary_ap,
                SUM(COALESCE(trx.angsuran_bunga, 0)) OVER() AS __summary_ab
            " : '';
        $pageLimit = $serverPagination && !$exportAll ? " LIMIT $pageSize OFFSET $offset" : '';

        $sql = "
            SELECT
                h.kode_cabang,
                kk.nama_kantor,
                kas.deskripsi_group1 AS nama_kankas,
                h.no_rekening,
                h.nama_nasabah,
                c.kolektibilitas AS kolek_closing,
                h.kolektibilitas AS kolek_harian,
                h.$nominalColumn AS baki_debet,
                h.alamat,
                h.tunggakan_pokok,
                h.tunggakan_bunga,
                (COALESCE(h.tunggakan_pokok, 0) + COALESCE(h.tunggakan_bunga, 0)) AS total_tunggakan,
                h.hari_menunggak,
                h.hari_menunggak_pokok,
                h.hari_menunggak_bunga,
                tb.saldo_akhir,
                h.tgl_realisasi,
                h.tgl_jatuh_tempo,
                trx.angsuran_pokok,
                trx.angsuran_bunga,
                trx.tgl_trans,
                km_last.komitmen,
                km_last.tgl_pembayaran,
                km_last.nominal,
                km_last.alasan
                $summarySelect
            FROM nominatif h
            STRAIGHT_JOIN nominatif c
                ON c.created = :closing_date
                AND c.no_rekening = h.no_rekening
                AND c.kolektibilitas IN ('L','DP')
            LEFT JOIN (
                SELECT no_rekening, MAX(tgl_trans) AS tgl_trans,
                       SUM(COALESCE(angsuran_pokok,0)) AS angsuran_pokok,
                       SUM(COALESCE(angsuran_bunga,0)) AS angsuran_bunga
                FROM transaksi_kredit
                WHERE tgl_trans > :closing_date_trx AND tgl_trans <= :harian_date_trx
                GROUP BY no_rekening
            ) trx ON h.no_rekening = trx.no_rekening
            LEFT JOIN (
                SELECT k.no_rekening, k.komitmen, k.tgl_pembayaran, k.nominal, k.alasan
                FROM komitmen_flowpar k
                JOIN (
                    SELECT no_rekening, MAX(COALESCE(updated, created)) AS last_ts
                    FROM komitmen_flowpar
                    WHERE COALESCE(updated, created) >= :month_start_km
                      AND COALESCE(updated, created) < :next_month_start_km
                    GROUP BY no_rekening
                ) s ON s.no_rekening = k.no_rekening AND COALESCE(k.updated, k.created) = s.last_ts
            ) km_last ON km_last.no_rekening = h.no_rekening
            LEFT JOIN kode_kantor kk ON h.kode_cabang = kk.kode_kantor
            LEFT JOIN kankas kas ON h.kode_group1 = kas.kode_group1
            LEFT JOIN tabungan tb ON tb.no_rekening = h.norek_tabungan
            WHERE h.created = :harian_date
              AND h.kolektibilitas IN ('KL','D','M')
              $filterHarian
              $filterCommitment
              $filterSearch
            ORDER BY h.$nominalColumn DESC, h.no_rekening ASC
            $pageLimit
        ";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':closing_date', $closing_date);
            $stmt->bindValue(':harian_date', $harian_date);
            $stmt->bindValue(':closing_date_trx', $closing_date);
            $stmt->bindValue(':harian_date_trx', $harian_date);
            $stmt->bindValue(':month_start_km', $month_start);
            $stmt->bindValue(':next_month_start_km', $next_month_start);

            if ($kode_kantor !== '000' && $kode_kantor !== '') {
                $stmt->bindValue(':kc1', $kode_kantor);
            } elseif ($korwilRange) {
                $stmt->bindValue(':kw_start', $korwilRange[0]);
                $stmt->bindValue(':kw_end', $korwilRange[1]);
            }
            if ($kode_kankas !== '') {
                $stmt->bindValue(':kankas1', $kode_kankas);
            }
            if ($serverPagination && $search !== '') {
                $searchTerm = function_exists('mb_strtolower') ? mb_strtolower($search, 'UTF-8') : strtolower($search);
                $searchTerm = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $searchTerm);
                $searchPattern = '%' . $searchTerm . '%';
                foreach (['rekening', 'nama', 'alamat', 'kolek', 'komitmen', 'tanggal'] as $key) {
                    $stmt->bindValue(':search_' . $key, $searchPattern);
                }
            }

            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if ($serverPagination) {
                $summaryFields = [
                    '__summary_candidates', '__summary_committed', '__summary_promise',
                    '__summary_bd', '__summary_tp', '__summary_tb', '__summary_tt',
                    '__summary_sa', '__summary_ap', '__summary_ab',
                ];
                $firstRow = $data[0] ?? [];
                $totalRecords = (int)($firstRow['__summary_candidates'] ?? 0);
                $summary = [
                    'candidate_count' => $totalRecords,
                    'committed_count' => (int)($firstRow['__summary_committed'] ?? 0),
                    'promise_amount' => (float)($firstRow['__summary_promise'] ?? 0),
                    'totals' => [
                        'bd' => (float)($firstRow['__summary_bd'] ?? 0),
                        'tp' => (float)($firstRow['__summary_tp'] ?? 0),
                        'tb' => (float)($firstRow['__summary_tb'] ?? 0),
                        'tt' => (float)($firstRow['__summary_tt'] ?? 0),
                        'sa' => (float)($firstRow['__summary_sa'] ?? 0),
                        'ap' => (float)($firstRow['__summary_ap'] ?? 0),
                        'ab' => (float)($firstRow['__summary_ab'] ?? 0),
                    ],
                ];
                foreach ($data as &$row) {
                    foreach ($summaryFields as $field) unset($row[$field]);
                }
                unset($row);

                if ($exportAll) {
                    sendResponse(200, "Detail debitur flow PAR", $data);
                }

                sendResponse(200, "Detail debitur flow PAR", [
                    'rows' => $data,
                    'pagination' => [
                        'current_page' => $page,
                        'page_size' => $pageSize,
                        'total_records' => $totalRecords,
                        'total_pages' => max(1, (int)ceil($totalRecords / $pageSize)),
                    ],
                    'summary' => $summary,
                ]);
            }

            sendResponse(200, "Detail debitur flow PAR", $data);
        } catch (Exception $e) {
            sendResponse(500, "Error: " . $e->getMessage());
        }
    }

    public function searchDebiturKredit($input, bool $canViewSavings = false) {
        // --- 1. AMBIL PARAMETER ---
        $user_login_kode = $input['user_kode'] ?? '000'; 
        $kc_input = $input['kode_kantor'] ?? '';

        if ($user_login_kode !== '000' && $user_login_kode !== '') {
            $kode_kantor = str_pad($user_login_kode, 3, '0', STR_PAD_LEFT);
        } else {
            $kode_kantor = ($kc_input !== '') ? str_pad($kc_input, 3, '0', STR_PAD_LEFT) : '';
        }

        $kolek       = $input['kolek'] ?? 'Semua';
        $search      = trim($input['search'] ?? '');
        $kode_group1 = $input['kode_group1'] ?? $input['kode_kankas'] ?? '';
        $kode_group2 = trim((string)($input['kode_group2'] ?? ''));
        $ao_id_peg = trim((string)($input['ao_id_peg'] ?? ''));
        $ao_kode_kantor = trim((string)($input['ao_kode_kantor'] ?? ''));
        $ao_kode_kantor = preg_match('/^\d{1,3}$/', $ao_kode_kantor) ? str_pad($ao_kode_kantor, 3, '0', STR_PAD_LEFT) : '';
        $jt_week = (int)($input['jt_week'] ?? 0);
        if (!in_array($jt_week, [1, 2, 3, 4], true)) $jt_week = 0;
        $kelurahan   = $input['kelurahan'] ?? '';
        $kecamatan   = $input['kecamatan'] ?? '';
        $status_jt   = $input['status_jt'] ?? ''; 
        $totung      = (isset($input['totung']) && $input['totung'] !== '') ? (float)$input['totung'] : null;
        $modeHitung  = strtolower(trim((string)($input['hitung_berdasarkan'] ?? 'baki_debet')));
        $nominalColumn = $modeHitung === 'saldo_bank' ? 'saldo_bank' : 'baki_debet';
        // Detail VA hanya dipakai ekspor; kewajiban angsuran ditampilkan di tabel utama.
        $includeHiddenDetails = !array_key_exists('include_hidden_details', $input)
            || filter_var($input['include_hidden_details'], FILTER_VALIDATE_BOOLEAN);
        // Summary dihitung di halaman pertama. Navigasi halaman berikutnya tidak
        // perlu mengulang hitung total dan saldo seluruh hasil filter.
        $includeSummary = !array_key_exists('include_summary', $input)
            || filter_var($input['include_summary'], FILTER_VALIDATE_BOOLEAN);
        
        $h_input = $input['harian_date'] ?? '';
        $c_input = $input['closing_date'] ?? '';

        $harian_date  = ($h_input !== '') ? date('Y-m-d', strtotime($h_input)) : date('Y-m-d', strtotime('-1 day'));
        $closing_date = ($c_input !== '') ? date('Y-m-d', strtotime($c_input)) : date('Y-m-d', strtotime('last day of previous month', strtotime($harian_date)));
        $month_start = date('Y-m-01', strtotime($harian_date));
        $next_month_start = date('Y-m-01', strtotime('+1 month', strtotime($harian_date)));
        $prev_month_start = date('Y-m-01', strtotime('-1 month', strtotime($harian_date)));

        $page   = min(100000, max(1, isset($input['page']) ? (int)$input['page'] : 1));
        $requestedLimit = min(1000000, max(1, isset($input['limit']) ? (int)$input['limit'] : 50));
        $limit = $includeHiddenDetails ? $requestedLimit : min(100, $requestedLimit);
        $offset = ($page - 1) * $limit;

        $where  = " WHERE 1=1 ";
        $params = [];
        $subWhere = "";
        if ($kode_kantor !== '' && $kode_kantor !== '000') {
            // Bind kode kantor agar scope awal tetap aman sekaligus bisa memakai index.
            $subWhere .= " AND kode_cabang = :scope_kode_cabang ";
            $params[':scope_kode_cabang'] = $kode_kantor;
        }

        // --- 2. LOGIC FILTERING ---
        // 🔥 UBAHAN BARU: FILTER KOLEK BERDASARKAN KOLEK LALU (Tabel c)
        if ($kolek !== 'Semua' && $kolek !== '') {
            $kolekArray = array_map('trim', explode(',', $kolek));
            $kolekPlaceholders = [];
            foreach ($kolekArray as $index => $val) {
                $key = ":kolek_$index";
                $kolekPlaceholders[] = $key;
                $params[$key] = $val;
            }
            // Pakai c.kolektibilitas (Data Closing/Bulan Lalu)
            $where .= " AND COALESCE(c.kolektibilitas, 'Lunas') IN (" . implode(',', $kolekPlaceholders) . ") ";
        }

        if ($search !== '') {
            $where .= " AND (act.no_rekening LIKE :search OR COALESCE(n.nama_nasabah, c.nama_nasabah) LIKE :search_nama OR COALESCE(n.alamat, c.alamat) LIKE :search_alamat) ";
            $params[':search'] = "%$search%";
            $params[':search_nama'] = "%$search%";
            $params[':search_alamat'] = "%$search%";
        }

        if ($totung !== null) {
            $where .= " AND (COALESCE(n.tunggakan_pokok, 0) + COALESCE(n.tunggakan_bunga, 0)) > 0 ";
            $where .= " AND (COALESCE(n.tunggakan_pokok, 0) + COALESCE(n.tunggakan_bunga, 0)) <= :totung ";
            $params[':totung'] = $totung;
        }

        if ($kode_group1 !== '') {
            $where .= " AND COALESCE(n.kode_group1, c.kode_group1) = :kode_group1 ";
            $params[':kode_group1'] = $kode_group1;
        }
        if ($kode_group2 !== '' || $ao_id_peg !== '') {
            if ($ao_kode_kantor !== '') {
                $aoRecordMatchers = [];
                if ($kode_group2 !== '') {
                    $aoRecordMatchers[] = "TRIM(ao_filter.kode_group2) = :ao_selected_group";
                    $params[':ao_selected_group'] = $kode_group2;
                }
                if ($ao_id_peg !== '') {
                    $aoRecordMatchers[] = "TRIM(ao_filter.id_peg) = :ao_selected_peg";
                    $params[':ao_selected_peg'] = $ao_id_peg;
                }
                $where .= " AND LPAD(CAST(COALESCE(n.kode_cabang, c.kode_cabang) AS CHAR), 3, '0') = :ao_branch_row
                    AND EXISTS (
                        SELECT 1
                        FROM ao_kredit ao_filter
                        WHERE LPAD(CAST(ao_filter.kode_kantor AS CHAR), 3, '0') = :ao_branch_lookup
                          AND (" . implode(' OR ', $aoRecordMatchers) . ")
                          AND (
                              TRIM(COALESCE(n.kode_group2, c.kode_group2)) = TRIM(ao_filter.kode_group2)
                              OR TRIM(COALESCE(n.kode_group2, c.kode_group2)) = TRIM(ao_filter.id_peg)
                          )
                    ) ";
                $params[':ao_branch_row'] = $ao_kode_kantor;
                $params[':ao_branch_lookup'] = $ao_kode_kantor;
            } else {
                $directAoMatchers = [];
                if ($kode_group2 !== '') {
                    $directAoMatchers[] = "COALESCE(n.kode_group2, c.kode_group2) = :kode_group2";
                    $params[':kode_group2'] = $kode_group2;
                }
                if ($ao_id_peg !== '') {
                    $directAoMatchers[] = "COALESCE(n.kode_group2, c.kode_group2) = :ao_id_peg";
                    $params[':ao_id_peg'] = $ao_id_peg;
                }
                $where .= ' AND (' . implode(' OR ', $directAoMatchers) . ') ';
            }
        }
        if ($jt_week > 0) {
            $weekStartDay = (($jt_week - 1) * 7) + 1;
            $weekEndDay = $jt_week === 4 ? 31 : $jt_week * 7;
            $where .= " AND DAY(COALESCE(n.tgl_jatuh_tempo, c.tgl_jatuh_tempo)) BETWEEN :jt_week_start AND :jt_week_end ";
            $params[':jt_week_start'] = $weekStartDay;
            $params[':jt_week_end'] = $weekEndDay;
        }
        if ($kelurahan !== '') {
            $where .= " AND COALESCE(n.deskripsi_kode_kelurahan, c.deskripsi_kode_kelurahan) = :kelurahan ";
            $params[':kelurahan'] = $kelurahan;
        }
        if ($kecamatan !== '') {
            $where .= " AND COALESCE(n.deskripsi_kode_kecamatan, c.deskripsi_kode_kecamatan) = :kecamatan ";
            $params[':kecamatan'] = $kecamatan;
        }

        $needs_trx_filter = in_array($status_jt, [
            'otp_sesuai',
            'otp_tidak_sesuai',
            'byr_tunggakan',
            'belum_bayar_belum_jt',
            'belum_bayar_lewat_jt'
        ], true);

        // --- 3. FROM & JOIN STATEMENT ---
        // Ambil daftar rekening dari dua snapshot dalam satu pass. GROUP BY menjaga
        // satu rekening tetap satu baris saat rekening ada di kedua snapshot.
        $from_join_core = "
            FROM (
                SELECT no_rekening
                FROM nominatif
                WHERE created IN ('$harian_date', '$closing_date') $subWhere
                GROUP BY no_rekening
            ) act
            LEFT JOIN nominatif n ON act.no_rekening = n.no_rekening AND n.created = '$harian_date'
            LEFT JOIN nominatif c ON act.no_rekening = c.no_rekening AND c.created = '$closing_date'
        ";

        $trx_join = "
            LEFT JOIN (
                SELECT 
                    no_rekening,
                    MAX(CASE WHEN tgl_trans >= '$month_start' AND tgl_trans < '$next_month_start' THEN tgl_trans END) as tgl_trans_sekarang,
                    SUM(CASE WHEN tgl_trans >= '$month_start' AND tgl_trans < '$next_month_start' THEN (COALESCE(angsuran_pokok, 0) + COALESCE(angsuran_bunga, 0) - COALESCE(diskon_bunga, 0)) ELSE 0 END) as total_bayar_sekarang,
                    SUM(CASE WHEN tgl_trans >= '$month_start' AND tgl_trans < '$next_month_start' THEN COALESCE(angsuran_pokok, 0) ELSE 0 END) as pokok_sekarang,
                    SUM(CASE WHEN tgl_trans >= '$month_start' AND tgl_trans < '$next_month_start' THEN (COALESCE(angsuran_bunga, 0) - COALESCE(diskon_bunga, 0)) ELSE 0 END) as bunga_sekarang,
                    
                    MAX(CASE WHEN tgl_trans >= '$prev_month_start' AND tgl_trans < '$month_start' THEN tgl_trans END) as tgl_trans_lalu,
                    SUM(CASE WHEN tgl_trans >= '$prev_month_start' AND tgl_trans < '$month_start' THEN COALESCE(angsuran_pokok, 0) ELSE 0 END) as pokok_lalu,
                    SUM(CASE WHEN tgl_trans >= '$prev_month_start' AND tgl_trans < '$month_start' THEN (COALESCE(angsuran_bunga, 0) - COALESCE(diskon_bunga, 0)) ELSE 0 END) as bunga_lalu
                FROM transaksi_kredit
                WHERE tgl_trans >= '$prev_month_start' AND tgl_trans < '$next_month_start'
                GROUP BY no_rekening
            ) trx ON act.no_rekening = trx.no_rekening
        ";

        $from_join = $from_join_core . ($needs_trx_filter ? $trx_join : "");

        // --- FILTER STATUS ---
        if ($status_jt === 'otp_sesuai') {
            $where .= " AND n.no_rekening IS NOT NULL AND n.hari_menunggak = 0 AND n.kolektibilitas = 'L' AND trx.total_bayar_sekarang > 0 AND DAY(trx.tgl_trans_sekarang) <= DAY(n.tgl_jatuh_tempo) ";
        } else if ($status_jt === 'otp_tidak_sesuai') {
            $where .= " AND n.no_rekening IS NOT NULL AND n.hari_menunggak = 0 AND n.kolektibilitas = 'L' AND trx.total_bayar_sekarang > 0 AND DAY(trx.tgl_trans_sekarang) > DAY(n.tgl_jatuh_tempo) ";
        } else if ($status_jt === 'lunas') {
            $where .= " AND n.no_rekening IS NULL AND c.no_rekening IS NOT NULL ";
        } else if ($status_jt === 'jt_potensi_npl') {
            $where .= " AND COALESCE(n.tgl_jatuh_tempo, c.tgl_jatuh_tempo) >= DATE_ADD(LAST_DAY(DATE_SUB('$harian_date', INTERVAL 1 MONTH)), INTERVAL -15 DAY) AND COALESCE(n.tgl_jatuh_tempo, c.tgl_jatuh_tempo) <= LAST_DAY('$harian_date') AND c.kolektibilitas IN ('L', 'DP') AND n.baki_debet > 0 ";
        } else if ($status_jt === 'recovery_npl') {
            $where .= " AND c.kolektibilitas IN ('KL', 'D', 'M') AND (n.no_rekening IS NULL OR n.kolektibilitas IN ('L', 'DP') OR n.baki_debet < c.baki_debet) ";
        } else if ($status_jt === 'flow_par') {
            $where .= " AND c.kolektibilitas IN ('L', 'DP') AND n.kolektibilitas IN ('KL', 'D', 'M') ";
        } else if ($status_jt === 'realisasi_baru') {
            $where .= " AND c.no_rekening IS NULL AND n.no_rekening IS NOT NULL ";
        } else if ($status_jt === 'restruktur') {
            // 🔥 UPDATE BARU: Tambah OR n.tgl_jatuh_tempo != c.tgl_jatuh_tempo
            $where .= " AND (n.baki_debet > c.baki_debet OR n.tgl_jatuh_tempo != c.tgl_jatuh_tempo) AND c.no_rekening IS NOT NULL ";
        } else if ($status_jt === 'byr_tunggakan') {
            $where .= " AND n.no_rekening IS NOT NULL AND trx.total_bayar_sekarang > 0 AND (COALESCE(n.tunggakan_pokok, 0) + COALESCE(n.tunggakan_bunga, 0)) > 0 ";
        } else if ($status_jt === 'belum_bayar_belum_jt') {
            $where .= " AND n.no_rekening IS NOT NULL AND n.hari_menunggak = 0 AND n.kolektibilitas = 'L' AND (trx.total_bayar_sekarang IS NULL OR trx.total_bayar_sekarang <= 0) AND DAY('$harian_date') <= DAY(n.tgl_jatuh_tempo) ";
        } else if ($status_jt === 'belum_bayar_lewat_jt') {
            $where .= " AND n.no_rekening IS NOT NULL AND (trx.total_bayar_sekarang IS NULL OR trx.total_bayar_sekarang <= 0) AND DAY('$harian_date') > DAY(n.tgl_jatuh_tempo) ";
        }

        try {
            $serverVersion = strtolower((string)$this->pdo->getAttribute(PDO::ATTR_SERVER_VERSION));
            $isMariaWindowDb = preg_match('/(\d+\.\d+\.\d+)-mariadb/i', $serverVersion, $mariaVersion)
                && version_compare($mariaVersion[1], '10.2.0', '>=');
            $useWindowSummary = $isMariaWindowDb || version_compare($serverVersion, '8.0.0', '>=');

            // Kolom inti tetap diambil dari dua snapshot, tetapi tidak membawa
            // tabel dimensi saat proses filter + sorting.
            $baseColumns = "
                COALESCE(n.kode_cabang, c.kode_cabang) AS kode_cabang,
                COALESCE(n.nama_nasabah, c.nama_nasabah) AS nama_nasabah,
                act.no_rekening,
                COALESCE(n.norek_tabungan, c.norek_tabungan) AS norek_tabungan,
                COALESCE(n.kode_produk, c.kode_produk) AS kode_produk,
                COALESCE(n.alamat, c.alamat) AS alamat,
                COALESCE(n.kolektibilitas, 'Lunas') AS kolek,
                COALESCE(n.hari_menunggak, 0) AS dpd,
                COALESCE(n.hari_menunggak_pokok, 0) AS hmp,
                COALESCE(n.hari_menunggak_bunga, 0) AS hmb,
                COALESCE(n.tgl_jatuh_tempo, c.tgl_jatuh_tempo) AS tgl_jatuh_tempo,
                COALESCE(c.baki_debet, 0) AS baki_debet_m1,
                COALESCE(n.baki_debet, 0) AS baki_debet,
                COALESCE(n.{$nominalColumn}, 0) AS nominal_basis,
                COALESCE(n.saldo_bank, 0) AS saldo_bank_actual,
                COALESCE(n.tunggakan_pokok, 0) AS tunggakan_pokok,
                COALESCE(n.tunggakan_bunga, 0) AS tunggakan_bunga,
                (COALESCE(n.tunggakan_pokok, 0) + COALESCE(n.tunggakan_bunga, 0)) AS totung,
                COALESCE(n.kode_group1, c.kode_group1) AS kode_group1,
                COALESCE(n.kode_group2, c.kode_group2) AS kode_group2,
                COALESCE(n.deskripsi_kode_kelurahan, c.deskripsi_kode_kelurahan) AS deskripsi_kode_kelurahan,
                COALESCE(n.deskripsi_kode_kecamatan, c.deskripsi_kode_kecamatan) AS deskripsi_kode_kecamatan,
                COALESCE(n.jml_pinjaman, c.jml_pinjaman) AS plafon,
                COALESCE(n.jml_angsuran, c.jml_angsuran) AS jml_angsuran,
                COALESCE(n.suku_bunga_per_tahun, c.suku_bunga_per_tahun) AS suku_bunga_per_tahun,
                COALESCE(n.type_kredit, c.type_kredit) AS type_kredit,
                COALESCE(n.tgl_realisasi, c.tgl_realisasi) AS tgl_realisasi,
                COALESCE(n.nilai_ckpn, c.nilai_ckpn) AS nilai_ckpn,
                c.kolektibilitas AS kolek_lalu,
                CASE WHEN n.no_rekening IS NULL THEN 0 ELSE 1 END AS has_harian,
                CASE WHEN c.no_rekening IS NULL THEN 0 ELSE 1 END AS has_closing
            ";
            $windowSummaryColumns = ($includeSummary && $useWindowSummary) ? ",
                            COUNT(*) OVER() AS __total_data,
                            SUM(COALESCE(n.{$nominalColumn}, 0)) OVER() AS __sum_bd" : "";

            $savingsJoin = $canViewSavings
                ? 'LEFT JOIN tabungan tb ON base.norek_tabungan = tb.no_rekening'
                : '';
            $savingsSelect = $canViewSavings
                ? 'tb.saldo_akhir AS saldo_tabungan'
                : 'NULL AS saldo_tabungan';
            $latestProductCode = "CASE WHEN '$harian_date' >= '2026-06-01'
                THEN COALESCE(NULLIF(TRIM(CAST(product_source.kode_baru AS CHAR)), ''), CAST(base.kode_produk AS CHAR))
                ELSE CAST(base.kode_produk AS CHAR) END";
            $outerDimensions = "
                {$savingsJoin}
                LEFT JOIN kankas kas ON base.kode_group1 = kas.kode_group1
                LEFT JOIN (
                    SELECT CAST(kode_produk AS CHAR) AS kode_produk,
                           MAX(NULLIF(TRIM(CAST(kode_baru AS CHAR)), '')) AS kode_baru
                    FROM produk_kredit
                    GROUP BY CAST(kode_produk AS CHAR)
                ) product_source ON product_source.kode_produk = CAST(base.kode_produk AS CHAR)
                LEFT JOIN (
                    SELECT CAST(kode_produk AS CHAR) AS kode_produk,
                           MAX(NULLIF(TRIM(nama_produk), '')) AS nama_produk
                    FROM produk_kredit
                    GROUP BY CAST(kode_produk AS CHAR)
                ) product_name ON product_name.kode_produk = CAST(($latestProductCode) AS CHAR)
                LEFT JOIN (
                    SELECT LPAD(CAST(kode_kantor AS CHAR), 3, '0') AS kode_kantor,
                           TRIM(kode_group2) AS ao_key,
                           MAX(NULLIF(TRIM(nama_ao), '')) AS nama_ao
                    FROM ao_kredit
                    WHERE NULLIF(TRIM(kode_group2), '') IS NOT NULL
                    GROUP BY LPAD(CAST(kode_kantor AS CHAR), 3, '0'), TRIM(kode_group2)
                ) ao_group
                    ON ao_group.kode_kantor = LPAD(CAST(base.kode_cabang AS CHAR), 3, '0')
                    AND ao_group.ao_key = TRIM(base.kode_group2)
                LEFT JOIN (
                    SELECT LPAD(CAST(kode_kantor AS CHAR), 3, '0') AS kode_kantor,
                           TRIM(id_peg) AS ao_key,
                           MAX(NULLIF(TRIM(nama_ao), '')) AS nama_ao
                    FROM ao_kredit
                    WHERE NULLIF(TRIM(id_peg), '') IS NOT NULL
                    GROUP BY LPAD(CAST(kode_kantor AS CHAR), 3, '0'), TRIM(id_peg)
                ) ao_id
                    ON ao_id.kode_kantor = LPAD(CAST(base.kode_cabang AS CHAR), 3, '0')
                    AND ao_id.ao_key = TRIM(base.kode_group2)
            ";

            $trxAlias = $needs_trx_filter ? 'base' : 'trx';
            $statusCase = "
                CASE
                    WHEN base.has_harian = 0 AND base.has_closing = 1 THEN 'Lunas'
                    WHEN base.has_closing = 0 THEN 'Realisasi Baru'
                    WHEN base.baki_debet > base.baki_debet_m1 AND base.has_closing = 1 THEN 'Restruktur'
                    WHEN base.kolek_lalu IN ('L', 'DP') AND base.kolek IN ('KL', 'D', 'M') THEN 'Flow Par'
                    WHEN base.kolek_lalu IN ('KL', 'D', 'M') AND (base.has_harian = 0 OR base.kolek IN ('L', 'DP') OR base.baki_debet < base.baki_debet_m1) THEN 'Recovery NPL'
                    WHEN base.tgl_jatuh_tempo >= DATE_ADD(LAST_DAY(DATE_SUB('$harian_date', INTERVAL 1 MONTH)), INTERVAL -15 DAY) AND base.tgl_jatuh_tempo <= LAST_DAY('$harian_date') AND base.kolek_lalu IN ('L', 'DP') AND base.baki_debet > 0 THEN 'JT Potensi NPL'
                    WHEN base.dpd = 0 AND base.kolek = 'L' AND {$trxAlias}.total_bayar_sekarang > 0 AND DAY({$trxAlias}.tgl_trans_sekarang) <= DAY(base.tgl_jatuh_tempo) THEN 'OTP (Sesuai JT)'
                    WHEN base.dpd = 0 AND base.kolek = 'L' AND {$trxAlias}.total_bayar_sekarang > 0 AND DAY({$trxAlias}.tgl_trans_sekarang) > DAY(base.tgl_jatuh_tempo) THEN 'OTP (Tidak Sesuai JT)'
                    WHEN {$trxAlias}.total_bayar_sekarang > 0 AND base.totung > 0 THEN 'Byr, Ada Tunggakan'
                    WHEN base.dpd = 0 AND base.kolek = 'L' AND ({$trxAlias}.total_bayar_sekarang IS NULL OR {$trxAlias}.total_bayar_sekarang <= 0) AND DAY('$harian_date') <= DAY(base.tgl_jatuh_tempo) THEN 'Blm Byr, Belum JT'
                    WHEN ({$trxAlias}.total_bayar_sekarang IS NULL OR {$trxAlias}.total_bayar_sekarang <= 0) AND DAY('$harian_date') > DAY(base.tgl_jatuh_tempo) THEN 'Blm Byr, Lewat JT'
                    ELSE '-'
                END AS status_bayar_berjalan
            ";

            // --- 5. QUERY DATA UTAMA ---
            // Filter/sort/limit dilakukan di snapshot inti terlebih dahulu.
            // Lookup tabel dimensi baru dilakukan untuk baris halaman yang tampil.
            if (!$needs_trx_filter) {
                $sqlData = "
                    SELECT
                        base.*,
                        {$savingsSelect},
                        kas.deskripsi_group1 AS nama_kankas,
                        COALESCE(NULLIF(TRIM(product_name.nama_produk), ''), CONCAT('PRODUK ', COALESCE(($latestProductCode), '-'))) AS nama_produk,
                        COALESCE(ao_group.nama_ao, ao_id.nama_ao) AS nama_ao
                    FROM (
                        SELECT
                            $baseColumns
                            $windowSummaryColumns
                        $from_join_core
                        $where
                        ORDER BY nominal_basis DESC, n.no_rekening ASC
                        LIMIT $limit OFFSET $offset
                    ) base
                    $outerDimensions
                    ORDER BY base.nominal_basis DESC, base.no_rekening ASC
                ";
            } else {
                $sqlData = "
                    SELECT
                        base.*,
                        {$savingsSelect},
                        kas.deskripsi_group1 AS nama_kankas,
                        COALESCE(NULLIF(TRIM(product_name.nama_produk), ''), CONCAT('PRODUK ', COALESCE(($latestProductCode), '-'))) AS nama_produk,
                        COALESCE(ao_group.nama_ao, ao_id.nama_ao) AS nama_ao,
                        $statusCase
                    FROM (
                        SELECT
                            $baseColumns$windowSummaryColumns,
                            trx.tgl_trans_sekarang,
                            trx.total_bayar_sekarang,
                            trx.pokok_sekarang,
                            trx.bunga_sekarang,
                            trx.tgl_trans_lalu,
                            trx.pokok_lalu,
                            trx.bunga_lalu
                        $from_join_core
                        $trx_join
                        $where
                        ORDER BY nominal_basis DESC, n.no_rekening ASC
                        LIMIT $limit OFFSET $offset
                    ) base
                    $outerDimensions
                ";
            }

            $stmtData = $this->pdo->prepare($sqlData);
            foreach ($params as $key => $val) { $stmtData->bindValue($key, $val); }
            $stmtData->execute();
            $data = $stmtData->fetchAll(PDO::FETCH_ASSOC);

            // Detail tambahan hanya dihitung untuk baris halaman yang tampil agar
            // pencarian tetap ringan. VA memakai snapshot proyeksi akhir bulan actual.
            $pageAccounts = array_values(array_unique(array_filter(array_map(
                static fn($row) => trim((string)($row['no_rekening'] ?? '')),
                $data
            ))));

            // Ambil transaksi hanya untuk rekening pada halaman aktif. Sebelumnya
            // agregasi satu bulan penuh dijalankan sebelum LIMIT sehingga konsolidasi
            // tetap berat walaupun tabel sudah menggunakan pagination.
            if (!$needs_trx_filter && $pageAccounts) {
                $trxMap = [];
                foreach (array_chunk($pageAccounts, 500) as $accountChunk) {
                    $placeholders = implode(',', array_fill(0, count($accountChunk), '?'));
                    $trxPageSql = "SELECT
                                      no_rekening,
                                      MAX(CASE WHEN tgl_trans >= ? AND tgl_trans < ? THEN tgl_trans END) AS tgl_trans_sekarang,
                                      SUM(CASE WHEN tgl_trans >= ? AND tgl_trans < ? THEN (COALESCE(angsuran_pokok, 0) + COALESCE(angsuran_bunga, 0) - COALESCE(diskon_bunga, 0)) ELSE 0 END) AS total_bayar_sekarang,
                                      SUM(CASE WHEN tgl_trans >= ? AND tgl_trans < ? THEN COALESCE(angsuran_pokok, 0) ELSE 0 END) AS pokok_sekarang,
                                      SUM(CASE WHEN tgl_trans >= ? AND tgl_trans < ? THEN (COALESCE(angsuran_bunga, 0) - COALESCE(diskon_bunga, 0)) ELSE 0 END) AS bunga_sekarang,
                                      MAX(CASE WHEN tgl_trans >= ? AND tgl_trans < ? THEN tgl_trans END) AS tgl_trans_lalu,
                                      SUM(CASE WHEN tgl_trans >= ? AND tgl_trans < ? THEN COALESCE(angsuran_pokok, 0) ELSE 0 END) AS pokok_lalu,
                                      SUM(CASE WHEN tgl_trans >= ? AND tgl_trans < ? THEN (COALESCE(angsuran_bunga, 0) - COALESCE(diskon_bunga, 0)) ELSE 0 END) AS bunga_lalu
                                   FROM transaksi_kredit
                                   WHERE no_rekening IN ({$placeholders})
                                     AND tgl_trans >= ? AND tgl_trans < ?
                                   GROUP BY no_rekening";
                    $trxPageStmt = $this->pdo->prepare($trxPageSql);
                    $trxPageParams = [
                        $month_start, $next_month_start, $month_start, $next_month_start,
                        $month_start, $next_month_start, $month_start, $next_month_start,
                        $prev_month_start, $month_start, $prev_month_start, $month_start,
                        $prev_month_start, $month_start,
                    ];
                    $trxPageParams = array_merge($trxPageParams, $accountChunk, [$prev_month_start, $next_month_start]);
                    $trxPageStmt->execute($trxPageParams);
                    while ($trxRow = $trxPageStmt->fetch(PDO::FETCH_ASSOC)) {
                        $trxMap[trim((string)$trxRow['no_rekening'])] = $trxRow;
                    }
                }

                $dayOfHarian = (int)date('j', strtotime($harian_date));
                $jtWindowStart = strtotime('-15 days', strtotime(date('Y-m-t', strtotime($harian_date . ' -1 month'))));
                $harianMonthEnd = strtotime(date('Y-m-t', strtotime($harian_date)));
                foreach ($data as &$row) {
                    $trxRow = $trxMap[trim((string)($row['no_rekening'] ?? ''))] ?? [];
                    $row['tgl_trans_sekarang'] = $trxRow['tgl_trans_sekarang'] ?? null;
                    $row['total_bayar_sekarang'] = $trxRow['total_bayar_sekarang'] ?? null;
                    $row['pokok_sekarang'] = $trxRow['pokok_sekarang'] ?? null;
                    $row['bunga_sekarang'] = $trxRow['bunga_sekarang'] ?? null;
                    $row['tgl_trans_lalu'] = $trxRow['tgl_trans_lalu'] ?? null;
                    $row['pokok_lalu'] = $trxRow['pokok_lalu'] ?? null;
                    $row['bunga_lalu'] = $trxRow['bunga_lalu'] ?? null;

                    $jtDay = !empty($row['tgl_jatuh_tempo']) ? (int)date('j', strtotime((string)$row['tgl_jatuh_tempo'])) : 0;
                    $paidThisMonth = (float)($row['total_bayar_sekarang'] ?? 0);
                    $row['status_bayar_berjalan'] = '-';
                    if ((int)$row['has_harian'] === 0 && (int)$row['has_closing'] === 1) {
                        $row['status_bayar_berjalan'] = 'Lunas';
                    } elseif ((int)$row['has_closing'] === 0) {
                        $row['status_bayar_berjalan'] = 'Realisasi Baru';
                    } elseif ((float)$row['baki_debet'] > (float)$row['baki_debet_m1']) {
                        $row['status_bayar_berjalan'] = 'Restruktur';
                    } elseif (in_array($row['kolek_lalu'], ['L', 'DP'], true) && in_array($row['kolek'], ['KL', 'D', 'M'], true)) {
                        $row['status_bayar_berjalan'] = 'Flow Par';
                    } elseif (in_array($row['kolek_lalu'], ['KL', 'D', 'M'], true) && ((int)$row['has_harian'] === 0 || in_array($row['kolek'], ['L', 'DP'], true) || (float)$row['baki_debet'] < (float)$row['baki_debet_m1'])) {
                        $row['status_bayar_berjalan'] = 'Recovery NPL';
                    } elseif ($jtDay > 0 && strtotime((string)$row['tgl_jatuh_tempo']) >= $jtWindowStart && strtotime((string)$row['tgl_jatuh_tempo']) <= $harianMonthEnd && in_array($row['kolek_lalu'], ['L', 'DP'], true) && (float)$row['baki_debet'] > 0) {
                        $row['status_bayar_berjalan'] = 'JT Potensi NPL';
                    } elseif ((int)$row['dpd'] === 0 && $row['kolek'] === 'L' && $paidThisMonth > 0 && $row['tgl_trans_sekarang'] && $jtDay > 0 && (int)date('j', strtotime((string)$row['tgl_trans_sekarang'])) <= $jtDay) {
                        $row['status_bayar_berjalan'] = 'OTP (Sesuai JT)';
                    } elseif ((int)$row['dpd'] === 0 && $row['kolek'] === 'L' && $paidThisMonth > 0 && $row['tgl_trans_sekarang'] && $jtDay > 0 && (int)date('j', strtotime((string)$row['tgl_trans_sekarang'])) > $jtDay) {
                        $row['status_bayar_berjalan'] = 'OTP (Tidak Sesuai JT)';
                    } elseif ($paidThisMonth > 0 && (float)$row['totung'] > 0) {
                        $row['status_bayar_berjalan'] = 'Byr, Ada Tunggakan';
                    } elseif ((int)$row['dpd'] === 0 && $row['kolek'] === 'L' && $paidThisMonth <= 0 && $jtDay > 0 && $dayOfHarian <= $jtDay) {
                        $row['status_bayar_berjalan'] = 'Blm Byr, Belum JT';
                    } elseif ($paidThisMonth <= 0 && $jtDay > 0 && $dayOfHarian > $jtDay) {
                        $row['status_bayar_berjalan'] = 'Blm Byr, Lewat JT';
                    }
                }
                unset($row);
            }

            $billPeriod = date('Y-m-01', strtotime($harian_date));
            foreach ($data as &$row) {
                $bill = LoanInstallmentHelper::calculateMonthlyBill([
                    'jml_pinjaman' => $row['plafon'] ?? 0,
                    'jml_angsuran' => $row['jml_angsuran'] ?? 0,
                    'suku_bunga_per_tahun' => $row['suku_bunga_per_tahun'] ?? 0,
                    'type_kredit' => $row['type_kredit'] ?? '',
                    'tgl_realisasi' => $row['tgl_realisasi'] ?? null,
                ], $billPeriod);
                $row['kewajiban_angsuran_pokok'] = $bill['pokok'];
                $row['kewajiban_angsuran_bunga'] = $bill['bunga'];
                $row['kewajiban_angsuran'] = $bill['total'];
            }
            unset($row);

            if ($includeHiddenDetails) {
                $vaMap = [];
                foreach (array_chunk($pageAccounts, 500) as $accountChunk) {
                    $placeholders = implode(',', array_fill(0, count($accountChunk), '?'));
                    $vaSql = "SELECT no_rekening,
                                     MAX(va_mandiri) AS va_mandiri,
                                     MAX(va_permata) AS va_permata
                              FROM nominatif_proyeksi_va
                              WHERE created = ? AND no_rekening IN ({$placeholders})
                              GROUP BY no_rekening";
                    $vaStmt = $this->pdo->prepare($vaSql);
                    $vaStmt->execute(array_merge([date('Y-m-t', strtotime($harian_date))], $accountChunk));
                    while ($vaRow = $vaStmt->fetch(PDO::FETCH_ASSOC)) {
                        $vaMap[trim((string)$vaRow['no_rekening'])] = $vaRow;
                    }
                }
                foreach ($data as &$row) {
                    $va = $vaMap[trim((string)($row['no_rekening'] ?? ''))] ?? [];
                    $row['va_mandiri'] = $va['va_mandiri'] ?? null;
                    $row['va_permata'] = $va['va_permata'] ?? null;
                }
                unset($row);
            }

            // Metadata window dihasilkan bersamaan dengan query halaman. Fallback
            // tetap tersedia untuk halaman kosong agar total pagination tetap benar.
            if (!$includeSummary) {
                $totalData = null;
                $summary = null;
            } elseif (!empty($data) && array_key_exists('__total_data', $data[0])) {
                $totalData = (int)($data[0]['__total_data'] ?? 0);
                $summary = ['sum_bd' => $data[0]['__sum_bd'] ?? 0];
                foreach ($data as &$row) {
                    unset($row['__total_data'], $row['__sum_bd']);
                }
                unset($row);
            } else {
                $sqlSum = "SELECT COUNT(*) as total_data, SUM(COALESCE(n.{$nominalColumn}, 0)) AS sum_bd $from_join $where";
                $stmtSum = $this->pdo->prepare($sqlSum);
                foreach ($params as $key => $val) { $stmtSum->bindValue($key, $val); }
                $stmtSum->execute();
                $summary = $stmtSum->fetch(PDO::FETCH_ASSOC) ?: ['total_data' => 0, 'sum_bd' => 0];
                $totalData = (int)($summary['total_data'] ?? 0);
            }
            $totalPages = $includeSummary ? (int)ceil($totalData / $limit) : null;

            sendResponse(200, "Sukses", [
                'permissions' => ['can_view_savings' => $canViewSavings],
                'summary' => $includeSummary ? [
                    'noa' => $totalData,
                    'bd_act' => $summary['sum_bd'] ?? 0,
                    'nominal_basis' => $nominalColumn,
                ] : null,
                'pagination' => [
                    'total_data'   => $includeSummary ? $totalData : null,
                    'total_page'   => $totalPages,
                    'current_page' => $page,
                    'limit'        => $limit
                ],
                'data' => $data
            ]);
        } catch (Exception $e) {
            sendResponse(500, "Error BE: " . $e->getMessage());
        }
    }





    
    public function getLastCreatedDate() {
        $sql = "SELECT MAX(created) AS last_created FROM nominatif";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        $lastCreated = $result['last_created'];
        $closingDate = null;
        $awalBulan   = null;

        if ($lastCreated) {
            $closingDateObj = new DateTime($lastCreated);

            // Hitung closing date: akhir bulan sebelum tanggal lastCreated
            $closingDateObj->modify('last day of previous month');
            $closingDate = $closingDateObj->format('Y-m-d');

            // Hitung awal bulan dari lastCreated
            $awalBulanObj = new DateTime($lastCreated);
            $awalBulanObj->modify('first day of this month');
            $awalBulan = $awalBulanObj->format('Y-m-d');
        }

        sendResponse(200, "Tanggal terakhir data nominatif", [
            'awal_bulan'   => $awalBulan,
            'last_created' => $lastCreated,
            'last_closing' => $closingDate
        ]);
    }

    public function getTop50FlowPar($input) {
        $closing_date  = $input['closing_date'] ?? date('Y-m-d', strtotime('last day of previous month'));
        $awal_date     = $input['awal_date'] ?? date('Y-m-01');
        $harian_date   = $input['harian_date'] ?? date('Y-m-d');

        $sql = "
            WITH closing AS (
                SELECT 
                    no_rekening,
                    kolektibilitas AS kolek_closing
                FROM nominatif
                WHERE created = :closing_date
                AND kolektibilitas IN ('L', 'DP')
            ),

            harian AS (
                SELECT 
                    no_rekening,
                    kode_cabang,
                    kolektibilitas AS kolek_harian,
                    baki_debet,
                    alamat,
                    tunggakan_pokok,
                    tunggakan_bunga,
                    nama_nasabah,
                    tgl_realisasi
                FROM nominatif
                WHERE created = :harian_date
                AND kolektibilitas IN ('KL', 'D', 'M')
            ),

            trx AS (
                SELECT 
                    no_rekening,
                    MAX(tgl_trans) AS tgl_trans,
                    SUM(angsuran_pokok) AS angsuran_pokok,
                    SUM(angsuran_bunga) AS angsuran_bunga,
                    SUM(angsuran_denda) AS angsuran_denda
                FROM transaksi_kredit
                WHERE tgl_trans BETWEEN :awal_date AND :harian_date_trx
                GROUP BY no_rekening
            )

            SELECT
                h.kode_cabang,
                k.nama_kantor,
                h.no_rekening,
                h.nama_nasabah,
                c.kolek_closing,
                h.alamat,
                h.kolek_harian,
                h.baki_debet,
                h.tunggakan_pokok,
                h.tunggakan_bunga,
                h.tgl_realisasi,
                trx.tgl_trans,
                trx.angsuran_pokok,
                trx.angsuran_bunga,
                trx.angsuran_denda
            FROM harian h
            JOIN closing c ON h.no_rekening = c.no_rekening
            LEFT JOIN trx ON h.no_rekening = trx.no_rekening
            LEFT JOIN kode_kantor k ON h.kode_cabang = k.kode_kantor
            ORDER BY h.baki_debet DESC
            LIMIT 50
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':closing_date', $closing_date);
        $stmt->bindValue(':harian_date', $harian_date);
        $stmt->bindValue(':harian_date_trx', $harian_date);
        $stmt->bindValue(':awal_date', $awal_date);

        $stmt->execute();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        sendResponse(200, "Top 50 debitur flow PAR konsolidasi", $data);
    }

    public function updateKomitmenKlBaru($input, array $actor = []) {
        $rekening        = $input['rekening'] ?? null;
        $komitmen        = $input['komitmen'] ?? null;
        $alasan          = $input['alasan'] ?? null;
        $tgl_pembayaran  = $input['tgl_pembayaran'] ?? date('Y-m-d');
        // Tangkap nilai nominal, pastikan hanya angka yang masuk (hapus karakter selain digit jika perlu, atau cast to int)
        $nominal         = isset($input['nominal']) ? (int) $input['nominal'] : 0; 
        
        $tanggal = date('Y-m-d');

        if (!$rekening || !$komitmen) {
            sendResponse(400, "Request tidak valid");
            return;
        }

        // Cek apakah data dengan rekening dan bulan yang sama sudah ada
        $sql_check = "
            SELECT id, created FROM komitmen_flowpar 
            WHERE no_rekening = :rekening 
            AND DATE_FORMAT(created, '%Y-%m') = DATE_FORMAT(:created, '%Y-%m')
            LIMIT 1
        ";
        $stmt = $this->pdo->prepare($sql_check);
        $stmt->execute([
            ':rekening' => $rekening,
            ':created' => $tanggal
        ]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            // Data sudah ada → lakukan UPDATE, pertahankan created, UPDATE nominal
            $sql_update = "
                UPDATE komitmen_flowpar 
                SET 
                    tgl_pembayaran = :tgl_pembayaran,
                    komitmen = :komitmen,
                    alasan = :alasan,
                    nominal = :nominal,
                    updated = NOW()
                WHERE id = :id
            ";

            $stmt = $this->pdo->prepare($sql_update);
            $stmt->execute([
                ':tgl_pembayaran' => $tgl_pembayaran,
                ':komitmen' => $komitmen,
                ':alasan' => $alasan,
                ':nominal' => $nominal, // Bind parameter nominal
                ':id' => $existing['id']
            ]);

            rbacLogAuditEvent($this->pdo, $actor, 'update_flowpar', 'update', 'Update komitmen berhasil', (string)$rekening);
            sendResponse(200, "Data komitmen berhasil diupdate");
        } else {
            // Data belum ada → lakukan INSERT baru termasuk nominal
            $sql_insert = "
                INSERT INTO komitmen_flowpar 
                    (no_rekening, komitmen, alasan, tgl_pembayaran, nominal, created, updated)
                VALUES 
                    (:rekening, :komitmen, :alasan, :tgl_pembayaran, :nominal, NOW(), NOW())
            ";
            $stmt = $this->pdo->prepare($sql_insert);
            $stmt->execute([
                ':rekening' => $rekening,
                ':komitmen' => $komitmen,
                ':alasan' => $alasan,
                ':tgl_pembayaran' => $tgl_pembayaran,
                ':nominal' => $nominal // Bind parameter nominal
            ]);

            rbacLogAuditEvent($this->pdo, $actor, 'update_flowpar', 'update', 'Update komitmen berhasil', (string)$rekening);
            sendResponse(200, "Data komitmen berhasil disimpan");
        }
    }




    // ======================= Helper Buckets & Utilities =======================
private function loadBuckets(): array {
    $rows = $this->pdo->query("
      SELECT dpd_code, dpd_name, min_day, max_day, status_tag
      FROM ref_dpd_bucket ORDER BY min_day
    ")->fetchAll(PDO::FETCH_ASSOC);

    $def = []; $name=[]; $tag=[];
    foreach ($rows as $r){
      $def[] = [
        'code'=>$r['dpd_code'],
        'name'=>$r['dpd_name'],
        'min'=>(int)$r['min_day'],
        'max'=>is_null($r['max_day'])?null:(int)$r['max_day'],
        'tag'=>$r['status_tag'] ?? null
      ];
      $name[$r['dpd_code']] = $r['dpd_name'];
      $tag[$r['dpd_code']]  = $r['status_tag'] ?? null;
    }
    return [$def,$name,$tag];
}

private function dpdToCode(int $dpd, array $defs): ?string {
    foreach ($defs as $b) {
      if ($dpd >= $b['min'] && ($b['max']===null || $dpd <= $b['max'])) return $b['code'];
    }
    return null;
}

private function dayRange(string $d): array {
    return [$d." 00:00:00", date('Y-m-d', strtotime("$d +1 day"))." 00:00:00"];
}

// ======================= Endpoint: Detail Debitur Flow PAR =======================
public function getDebiturFlowParXX($input) {
    // --- Parse & normalisasi input
    $kode_kantor  = isset($input['kode_kantor']) ? str_pad($input['kode_kantor'], 3, '0', STR_PAD_LEFT) : null;
    if (!$kode_kantor) {
        sendResponse(400, "Parameter 'kode_kantor' wajib diisi", []);
        return;
    }
    $closing_date = $input['closing_date'] ?? date('Y-m-d', strtotime('last day of previous month'));
    $awal_date    = $input['awal_date']    ?? date('Y-m-01');
    $harian_date  = $input['harian_date']  ?? date('Y-m-d');

    $sql = "
        WITH closing AS (
            SELECT 
                no_rekening,
                kode_cabang,
                kolektibilitas AS kolek_closing,
                tunggakan_pokok,
                tunggakan_bunga
            FROM nominatif
            WHERE created = :closing_date
              AND kolektibilitas IN ('L', 'DP')
              AND kode_cabang = :kode_kantor_closing
        ),
        harian AS (
            SELECT 
                no_rekening,
                kode_cabang,
                kolektibilitas AS kolek_harian,
                baki_debet,
                tunggakan_pokok,
                tunggakan_bunga,
                nama_nasabah,
                tgl_realisasi,
                tgl_jatuh_tempo,
                hari_menunggak,
                norek_tabungan
            FROM nominatif
            WHERE created = :harian_date
              AND kolektibilitas IN ('KL', 'D', 'M')
              AND kode_cabang = :kode_kantor_harian
        ),
        trx AS (
            SELECT 
                no_rekening,
                MAX(tgl_trans)      AS tgl_trans,
                SUM(angsuran_pokok) AS angsuran_pokok,
                SUM(angsuran_bunga) AS angsuran_bunga,
                SUM(angsuran_denda) AS angsuran_denda
            FROM transaksi_kredit
            WHERE tgl_trans BETWEEN :awal_date AND :harian_date_trx
              AND kode_kantor = :kode_kantor_trx
            GROUP BY no_rekening
        )
        SELECT
            h.kode_cabang,
            k.nama_kantor,
            h.no_rekening,
            h.nama_nasabah,
            c.kolek_closing,
            h.kolek_harian,
            h.baki_debet,
            h.tunggakan_pokok,
            h.tunggakan_bunga,
            h.hari_menunggak,
            tb.saldo_akhir,
            tb.saldo_blokir,
            h.tgl_realisasi,
            h.tgl_jatuh_tempo,
            h.norek_tabungan,
            trx.angsuran_pokok,
            trx.angsuran_bunga,
            trx.angsuran_denda,
            trx.tgl_trans,
            km.komitmen,
            km.tgl_pembayaran,
            km.alasan
        FROM harian h
        JOIN closing c 
          ON h.no_rekening = c.no_rekening
        LEFT JOIN trx 
          ON h.no_rekening = trx.no_rekening
        LEFT JOIN kode_kantor k 
          ON h.kode_cabang = k.kode_kantor
        LEFT JOIN komitmen_flowpar km 
          ON h.no_rekening = km.no_rekening
         AND DATE_FORMAT(COALESCE(km.updated, km.created), '%Y-%m') = DATE_FORMAT(:harian_date_km, '%Y-%m')
        LEFT JOIN tabungan tb
          ON tb.no_rekening = h.norek_tabungan
        ORDER BY h.baki_debet DESC
    ";

    $stmt = $this->pdo->prepare($sql);
    $stmt->bindValue(':closing_date',        $closing_date);
    $stmt->bindValue(':harian_date',         $harian_date);
    $stmt->bindValue(':harian_date_trx',     $harian_date);
    $stmt->bindValue(':awal_date',           $awal_date);
    $stmt->bindValue(':kode_kantor_closing', $kode_kantor);
    $stmt->bindValue(':kode_kantor_harian',  $kode_kantor);
    $stmt->bindValue(':kode_kantor_trx',     $kode_kantor);
    $stmt->bindValue(':harian_date_km',      $harian_date);

    $stmt->execute();
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ---------- Tambahkan kolom DPD berdasar hari_menunggak ----------
    list($defs, $nameMap, $tagMap) = $this->loadBuckets(); // defs: [code,min,max,....], nameMap: code=>name, tagMap: code=>tag
    foreach ($data as &$row) {
        $hm = isset($row['hari_menunggak']) && $row['hari_menunggak'] !== '' ? (int)$row['hari_menunggak'] : null;
        if ($hm !== null) {
            $code = $this->dpdToCode($hm, $defs); // contoh hasil: "E_DPD"
            $row['dpd_code']   = $code;                             // opsional
            $row['dpd_name']   = $code ? ($nameMap[$code] ?? null) : null; // contoh: "91-120"
            $row['status_tag'] = $code ? ($tagMap[$code] ?? null) : null;   // opsional
            $row['DPD']        = ($code && isset($nameMap[$code]))
                                  ? ($code . ' ' . $nameMap[$code])          // "E_DPD 91-120"
                                  : null;
        } else {
            $row['dpd_code'] = $row['dpd_name'] = $row['status_tag'] = $row['DPD'] = null;
        }
    }
    unset($row);

    sendResponse(200, "Detail debitur flow PAR untuk cabang $kode_kantor", $data);
}


public function getDetailDebitur($input) {
    // ===== Validasi input dasar =====
    $no_rekening  = trim($input['no_rekening']  ?? '');
    $kode_cabangI = trim($input['kode_cabang']  ?? '');
    if ($no_rekening === '' || $kode_cabangI === '') {
        return sendResponse(400, "no_rekening dan kode_cabang wajib diisi", []);
    }

    // Normalisasi kode cabang (3 digit)
    $kode_cabang  = str_pad($kode_cabangI, 3, '0', STR_PAD_LEFT);

    // Tanggal default
    $closing_date = $input['closing_date'] ?? date('Y-m-d', strtotime('last day of previous month'));
    $harian_date  = $input['harian_date']  ?? date('Y-m-d');

    // Awal periode transaksi = awal bulan dari harian_date (bisa diubah jika perlu)
    $awal_date    = date('Y-m-01', strtotime($harian_date));

    $sql = "
        WITH closing AS (
            SELECT 
                no_rekening,
                kode_cabang,
                kolektibilitas AS kolek_closing,
                tunggakan_pokok,
                tunggakan_bunga
            FROM nominatif
            WHERE created = :closing_date
              AND kolektibilitas IN ('L','DP')
              AND kode_cabang = :kode_cabang_closing
              AND no_rekening = :no_rekening_closing
        ),
        harian AS (
            SELECT 
                no_rekening,
                kode_cabang,
                kolektibilitas AS kolek_harian,
                baki_debet,
                tunggakan_pokok,
                tunggakan_bunga,
                nama_nasabah,
                tgl_realisasi,
                tgl_jatuh_tempo,
                hari_menunggak,
                norek_tabungan
            FROM nominatif
            WHERE created = :harian_date
              AND kolektibilitas IN ('KL','D','M')
              AND kode_cabang = :kode_cabang_harian
              AND no_rekening = :no_rekening_harian
        ),
        trx AS (
            SELECT 
                no_rekening,
                MAX(tgl_trans)      AS tgl_trans,
                SUM(angsuran_pokok) AS angsuran_pokok,
                SUM(angsuran_bunga) AS angsuran_bunga,
                SUM(angsuran_denda) AS angsuran_denda
            FROM transaksi_kredit
            WHERE tgl_trans BETWEEN :awal_date AND :harian_date_trx
              AND kode_kantor = :kode_kantor_trx
              AND no_rekening = :no_rekening_trx
            GROUP BY no_rekening
        )
        SELECT
            h.kode_cabang,
            k.nama_kantor,
            h.no_rekening,
            h.nama_nasabah,
            c.kolek_closing,
            h.kolek_harian,
            h.baki_debet,
            h.tunggakan_pokok,
            h.tunggakan_bunga,
            h.hari_menunggak,
            tb.saldo_akhir,
            tb.saldo_blokir,
            h.tgl_realisasi,
            h.tgl_jatuh_tempo,
            h.norek_tabungan,
            trx.angsuran_pokok,
            trx.angsuran_bunga,
            trx.angsuran_denda,
            trx.tgl_trans,
            km.komitmen,
            km.tgl_pembayaran,
            km.alasan
        FROM harian h
        JOIN closing c 
          ON h.no_rekening = c.no_rekening
        LEFT JOIN trx 
          ON h.no_rekening = trx.no_rekening
        LEFT JOIN kode_kantor k 
          ON h.kode_cabang = k.kode_kantor
        LEFT JOIN komitmen_flowpar km 
          ON h.no_rekening = km.no_rekening
         AND DATE_FORMAT(COALESCE(km.updated, km.created), '%Y-%m') = DATE_FORMAT(:harian_date_km, '%Y-%m')
        LEFT JOIN tabungan tb
          ON tb.no_rekening = h.norek_tabungan
        ORDER BY h.baki_debet DESC
        LIMIT 1
    ";

    $stmt = $this->pdo->prepare($sql);

    // Bind tanggal
    $stmt->bindValue(':closing_date',      $closing_date);
    $stmt->bindValue(':harian_date',       $harian_date);     // untuk CTE harian
    $stmt->bindValue(':awal_date',         $awal_date);
    $stmt->bindValue(':harian_date_trx',   $harian_date);     // untuk trx
    $stmt->bindValue(':harian_date_km',    $harian_date);     // join komitmen

    // Bind kode cabang / kantor
    $stmt->bindValue(':kode_cabang_closing', $kode_cabang);
    $stmt->bindValue(':kode_cabang_harian',  $kode_cabang);
    $stmt->bindValue(':kode_kantor_trx',     $kode_cabang);

    // Bind no rekening (semua tempat)
    $stmt->bindValue(':no_rekening_closing', $no_rekening);
    $stmt->bindValue(':no_rekening_harian',  $no_rekening);
    $stmt->bindValue(':no_rekening_trx',     $no_rekening);

    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        return sendResponse(404, "Detail debitur tidak ditemukan untuk $no_rekening di cabang $kode_cabang", []);
    }

    return sendResponse(200, "Detail debitur flow PAR ($no_rekening) – cabang $kode_cabang", $row);
}











    












}
