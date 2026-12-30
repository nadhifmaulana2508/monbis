<?php

require_once __DIR__ . '/../helpers/LoanInstallmentHelper.php';

class RepaymentRateController {

    private $pdo;
    private bool $canViewSavings = false;
    private $reportCacheTtl = 300;

    public function __construct($pdo, bool $canViewSavings = false) {
        $this->pdo = $pdo;
        $this->canViewSavings = $canViewSavings;
    }

    public function setCanViewSavings(bool $allowed): void {
        $this->canViewSavings = $allowed;
    }

    private function reportCachePath(string $key): string {
        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'report_dpk_rr_cache';
        if (!is_dir($dir)) @mkdir($dir, 0777, true);
        return $dir . DIRECTORY_SEPARATOR . hash('sha256', $key) . '.json';
    }

    private function getReportCache(string $key, bool $refresh = false): ?array {
        $path = $this->reportCachePath($key);
        if ($refresh || !is_file($path)) return null;
        $age = time() - (int)filemtime($path);
        if ($age > $this->reportCacheTtl) return null;
        $data = json_decode((string)@file_get_contents($path), true);
        if (!is_array($data)) return null;
        $data['meta'] = is_array($data['meta'] ?? null) ? $data['meta'] : [];
        $data['meta']['cache_hit'] = true;
        $data['meta']['cache_age_seconds'] = max(0, $age);
        return $data;
    }

    private function putReportCache(string $key, array $data): void {
        $data['meta'] = is_array($data['meta'] ?? null) ? $data['meta'] : [];
        $data['meta']['cache_hit'] = false;
        @file_put_contents($this->reportCachePath($key), json_encode($data), LOCK_EX);
    }

    private function send($status, $msg, $data = []) {
        header('Content-Type: application/json');
        http_response_code($status);
        echo json_encode(['status' => $status, 'message' => $msg, 'data' => $data]);
        exit;
    }

    private function getDayRange($date) {
        return [$date . ' 00:00:00', $date . ' 23:59:59'];
    }

    private function getMappedDay($originalDay, $month, $year) {
        $lastDayOfMonth = (int)date('t', mktime(0, 0, 0, $month, 1, $year));
        $effectiveDay = min($originalDay, $lastDayOfMonth);
        
        if ($effectiveDay == $lastDayOfMonth) {
            $dateString = "$year-$month-$effectiveDay";
            $dayOfWeek  = date('w', strtotime($dateString)); 
            if ($dayOfWeek == 0) { 
                $effectiveDay = $effectiveDay - 1; 
            }
        }
        return $effectiveDay;
    }

    private function getDpdWhere(string $column, string $bucket): string {
        if ($bucket === 'dpd1-30') {
            return "AND {$column} BETWEEN 1 AND 30";
        }
        if ($bucket === 'all' || $bucket === 'dpd0-30') {
            return "AND {$column} BETWEEN 0 AND 30";
        }
        return "AND {$column} = 0";
    }

    private function getKppExclusionWhere(string $alias = ''): string {
        $prefix = $alias !== '' ? rtrim($alias, '.') . '.' : '';
        return "AND NOT ({$prefix}kode_produk = '127' OR ({$prefix}kode_produk = '139' AND COALESCE({$prefix}no_alternatif_1, '') = '1'))";
    }

    private function getSaldoColumn(array $input, string $default = 'saldo_bank'): string {
        $mode = strtolower(trim((string)($input['hitung_berdasarkan'] ?? $input['tipe_saldo'] ?? $default)));
        // Only the two supported nominal bases are allowed. Any omitted or
        // unknown value must stay on the application default: saldo_bank.
        return $mode === 'baki_debet' ? 'baki_debet' : 'saldo_bank';
    }

    private function getAoIdentityMapForOffice(string $kodeKantor): array {
        $stmt = $this->pdo->prepare("SELECT
                TRIM(CAST(kode_group2 AS CHAR)) AS kode_group2,
                TRIM(CAST(id_peg AS CHAR)) AS id_peg,
                TRIM(CAST(nama_ao AS CHAR)) AS nama_ao
            FROM ao_kredit
            WHERE NULLIF(TRIM(CAST(kode_kantor AS CHAR)), '') IS NOT NULL
              AND TRIM(LEADING '0' FROM TRIM(CAST(kode_kantor AS CHAR))) =
                  TRIM(LEADING '0' FROM TRIM(:kode_kantor))
            ORDER BY TRIM(CAST(id_peg AS CHAR)), TRIM(CAST(kode_group2 AS CHAR)), TRIM(CAST(nama_ao AS CHAR))");
        $stmt->bindValue(':kode_kantor', $kodeKantor);
        $stmt->execute();

        $candidatesBySource = [];
        $namesByCanonical = [];
        $sourcesByCanonical = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $groupCode = trim((string)($row['kode_group2'] ?? ''));
            $employeeId = trim((string)($row['id_peg'] ?? ''));
            $name = trim((string)($row['nama_ao'] ?? ''));
            $canonical = $employeeId !== '' ? $employeeId : $groupCode;
            if ($canonical === '') continue;

            if ($name !== '' && !isset($namesByCanonical[$canonical])) {
                $namesByCanonical[$canonical] = $name;
            }

            foreach (array_unique(array_filter([$groupCode, $employeeId], static function ($value) {
                return $value !== '';
            })) as $sourceCode) {
                $candidatesBySource[$sourceCode][$canonical] = true;
                $sourcesByCanonical[$canonical][$sourceCode] = true;
            }
        }

        $canonicalBySource = [];
        foreach ($candidatesBySource as $sourceCode => $candidates) {
            // Ambiguous master mappings stay as their raw code so totals are
            // never silently assigned to the wrong AO.
            if (count($candidates) === 1) {
                $canonicalBySource[$sourceCode] = (string)array_key_first($candidates);
            }
        }

        return [
            'canonical_by_source' => $canonicalBySource,
            'names_by_canonical' => $namesByCanonical,
            'sources_by_canonical' => array_map(static function ($sources) {
                return array_keys($sources);
            }, $sourcesByCanonical),
        ];
    }

    private function getAoFilterExistsSql(string $nominatifAlias, string $prefix): string {
        $masterAlias = $prefix . '_master';
        $groupParam = ':' . $prefix . '_group';
        $employeeParam = ':' . $prefix . '_id';

        return "EXISTS (
            SELECT 1
            FROM ao_kredit {$masterAlias}
            WHERE NULLIF(TRIM(CAST({$masterAlias}.kode_kantor AS CHAR)), '') IS NOT NULL
              AND TRIM(LEADING '0' FROM TRIM(CAST({$masterAlias}.kode_kantor AS CHAR))) =
                  TRIM(LEADING '0' FROM TRIM(CAST({$nominatifAlias}.kode_cabang AS CHAR)))
              AND NULLIF(TRIM(CAST({$nominatifAlias}.kode_group2 AS CHAR)), '') IS NOT NULL
              AND (
                  TRIM(CAST({$masterAlias}.kode_group2 AS CHAR)) = TRIM(CAST({$nominatifAlias}.kode_group2 AS CHAR))
                  OR TRIM(CAST({$masterAlias}.id_peg AS CHAR)) = TRIM(CAST({$nominatifAlias}.kode_group2 AS CHAR))
              )
              AND (
                  TRIM(CAST({$masterAlias}.kode_group2 AS CHAR)) = {$groupParam}
                  OR TRIM(CAST({$masterAlias}.id_peg AS CHAR)) = {$employeeParam}
              )
        )";
    }

    private function bindAoFilter($stmt, $aoCode, string $prefix): void {
        if ($aoCode === null || trim((string)$aoCode) === '') return;
        $groupParam = ':' . $prefix . '_group';
        $employeeParam = ':' . $prefix . '_id';
        foreach ([$groupParam, $employeeParam] as $placeholder) {
            if (preg_match('/' . preg_quote($placeholder, '/') . '(?![A-Za-z0-9_])/', $stmt->queryString)) {
                $stmt->bindValue($placeholder, trim((string)$aoCode), PDO::PARAM_STR);
            }
        }
    }

    private function getDueDaysForRequest(string $harian, $tglTagih = 'ALL'): array {
        $curTime = strtotime($harian);
        $month = (int)date('n', $curTime);
        $year = (int)date('Y', $curTime);
        $cutoffDay = min((int)date('j', $curTime), (int)date('t', $curTime));

        $days = [];
        if ($tglTagih !== 'ALL') {
            $tglMap = (int)$tglTagih;
            for ($d = 1; $d <= 31; $d++) {
                if ($this->getMappedDay($d, $month, $year) === $tglMap) {
                    $days[] = $d;
                }
            }
            return $days ?: [$tglMap];
        }

        for ($d = 1; $d <= 31; $d++) {
            if ($this->getMappedDay($d, $month, $year) <= $cutoffDay) {
                $days[] = $d;
            }
        }

        return $days ?: [1];
    }

    private function getMappedDueDateForHarian(string $harian, ?string $dueDate): ?string {
        if (!$dueDate) return null;
        $dueDay = (int)date('j', strtotime(substr($dueDate, 0, 10)));
        if ($dueDay < 1) return null;

        $harianTs = strtotime(substr($harian, 0, 10));
        if (!$harianTs) return null;

        $month = (int)date('n', $harianTs);
        $year = (int)date('Y', $harianTs);
        $mappedDay = $this->getMappedDay($dueDay, $month, $year);
        return sprintf('%04d-%02d-%02d', $year, $month, $mappedDay);
    }

    private function getInstallmentDueFlag(string $harian, ?string $dueDate): string {
        $reportDate = substr(trim($harian), 0, 10);
        $dueDateOnly = substr(trim((string)$dueDate), 0, 10);
        $reportDateValue = DateTimeImmutable::createFromFormat('!Y-m-d', $reportDate);
        $dueDateValue = DateTimeImmutable::createFromFormat('!Y-m-d', $dueDateOnly);
        if (!$reportDateValue || $reportDateValue->format('Y-m-d') !== $reportDate
            || !$dueDateValue || $dueDateValue->format('Y-m-d') !== $dueDateOnly) {
            return 'Tanggal angsuran tidak tersedia';
        }

        $mappedDueDate = $this->getMappedDueDateForHarian($reportDate, $dueDateOnly);
        if (!$mappedDueDate) return 'Tanggal angsuran tidak tersedia';

        return $mappedDueDate <= $reportDate
            ? 'Sudah jatuh tempo angsuran'
            : 'Belum jatuh tempo angsuran';
    }

    private function buildPaymentStatus(string $harian, ?string $dueDate, ?string $paidDate, float $paidAmount, int $fallbackDpd = 0, float $remainingArrears = 0, string $currentKolek = 'L'): array {
        $mappedDueDate = $this->getMappedDueDateForHarian($harian, $dueDate);
        $dueTs = $mappedDueDate ? strtotime($mappedDueDate) : false;
        $harianTs = strtotime(substr($harian, 0, 10));
        $paidTs = ($paidAmount > 0 && $paidDate) ? strtotime(substr($paidDate, 0, 10)) : false;

        if ($paidAmount > 0 && $paidTs && $dueTs) {
            $lateDays = max(0, (int)floor(($paidTs - $dueTs) / 86400));
            if ($lateDays === 0) {
                if ($fallbackDpd > 0 || $remainingArrears > 0 || strtoupper(trim($currentKolek)) !== 'L') {
                    return ['status_code' => 'TUNGGAKAN', 'label' => 'Masih Tunggakan', 'hari_telat' => 0, 'hari_menunggak' => 0];
                }
                return ['status_code' => 'OTP', 'label' => 'OTP', 'hari_telat' => 0, 'hari_menunggak' => 0];
            }
            return ['status_code' => 'TELAT', 'label' => 'Telat', 'hari_telat' => $lateDays, 'hari_menunggak' => 0];
        }

        if ($dueTs && $harianTs <= $dueTs) {
            return ['status_code' => 'BELUM_JATUH_TEMPO', 'label' => 'Belum Jatuh Tempo', 'hari_telat' => 0, 'hari_menunggak' => 0];
        }

        $lateDays = ($dueTs && $harianTs) ? max(0, (int)floor(($harianTs - $dueTs) / 86400)) : max(0, $fallbackDpd);
        return ['status_code' => 'BELUM_BAYAR', 'label' => 'Belum Bayar', 'hari_telat' => 0, 'hari_menunggak' => $lateDays];
    }

    private function getOtpDuePaymentStatus(array $loan, string $harian, ?string $dueDate, array $dailyPayments, array $actual = []): array {
        $mappedDueDate = $this->getMappedDueDateForHarian($harian, $dueDate);
        $empty = ['status' => null, 'kewajiban' => 0.0, 'bayar_sampai_jt' => 0.0, 'bayar_sampai_harian' => 0.0];
        if (!$mappedDueDate || $mappedDueDate > substr($harian, 0, 10)) return $empty;

        $arrearsPrincipal = (float)($actual['tunggakan_pokok'] ?? 0);
        $arrearsInterest = (float)($actual['tunggakan_bunga'] ?? 0);
        $isCurrent = (int)($actual['dpd'] ?? $actual['hari_menunggak'] ?? 0) === 0
            && strtoupper(trim((string)($actual['kolek'] ?? $actual['kolek_actual'] ?? ''))) === 'L'
            && round($arrearsPrincipal, 2) === 0.0
            && round($arrearsInterest, 2) === 0.0
            && (float)($actual['os'] ?? $actual['saldo_terpilih'] ?? 0) > 0;
        if (!$isCurrent) return $empty;

        $bill = LoanInstallmentHelper::calculateMonthlyBill($loan, $harian);
        $obligation = max(0.0, (float)($bill['total'] ?? 0));
        if ($obligation <= 0) return $empty;

        $paidByDue = 0.0;
        $paidByHarian = 0.0;
        foreach ($dailyPayments as $payment) {
            $paidDate = substr((string)($payment['paid_date'] ?? ''), 0, 10);
            if ($paidDate === '') continue;
            $amount = (float)($payment['paid_amount'] ?? 0);
            $paidByHarian += $amount;
            if ($paidDate <= $mappedDueDate) $paidByDue += $amount;
        }

        $meetsObligation = static fn(float $paid): bool => $paid + 0.01 >= $obligation;
        $status = $meetsObligation($paidByDue) ? 'sesuai' : ($meetsObligation($paidByHarian) ? 'lewat' : null);
        return [
            'status' => $status,
            'kewajiban' => $obligation,
            'bayar_sampai_jt' => $paidByDue,
            'bayar_sampai_harian' => $paidByHarian,
        ];
    }

    /**
     * 1. REKAP UTAMA (Summary Per Tanggal) (OTP RR)
     */
    public function getRepaymentRate($input = null) {
            set_time_limit(300); ini_set('memory_limit', '1024M');

            $b = is_array($input) ? $input : [];
            $closing = $b['closing_date'] ?? null;
            $harian  = $b['harian_date'] ?? null;
            $kc      = !empty($b['kode_kantor']) ? str_pad($b['kode_kantor'], 3, '0', STR_PAD_LEFT) : null;
            $korwil  = !empty($b['korwil']) ? strtoupper($b['korwil']) : null;
            $kankas  = !empty($b['kode_kankas']) ? $b['kode_kankas'] : null;
            $ao      = !empty($b['kode_ao']) ? trim((string)$b['kode_ao']) : null;
            $dpdBucket = $b['dpd_bucket'] ?? 'dpd0'; // dpd0, dpd1-30, all
            
            // 🔥 Tangkap parameter include_127 dari FE
            $include127 = filter_var($b['include_127'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $whereProduk = !$include127 ? $this->getKppExclusionWhere() : "";
             $saldoCol = $this->getSaldoColumn($b, 'saldo_bank');
             $t1Saldo = "COALESCE(t1.{$saldoCol}, 0)";
             $t2Saldo = "COALESCE(t2.{$saldoCol}, 0)";
             $t2Arrears = "(COALESCE(t2.tunggakan_pokok, 0) + COALESCE(t2.tunggakan_bunga, 0))";

            if (!$closing || !$harian) return $this->send(400, "Tanggal wajib diisi.");

            $reportCacheKey = 'rekap_rr|' . json_encode([
                'closing' => $closing, 'harian' => $harian, 'kantor' => $kc,
                'korwil' => $korwil, 'kankas' => $kankas, 'ao' => $ao,
                 'dpd' => $dpdBucket, 'include_127' => $include127, 'saldo' => $saldoCol,
                 'ao_identity_match' => 1,
                 'split_lancar_due' => 6,
            ]);
            $cachedReport = $this->getReportCache($reportCacheKey, filter_var($b['refresh'] ?? false, FILTER_VALIDATE_BOOLEAN));
            if ($cachedReport !== null) $this->send(200, "Sukses Rekap RR (cache)", $cachedReport);

            [$s1, $e1] = $this->getDayRange($closing);
            [$s2, $e2] = $this->getDayRange($harian);

            $curTime  = strtotime($harian);
            $curMonth = date('n', $curTime);
            $curYear  = date('Y', $curTime);
            
            // 🔥 Tampilkan full kalender 1 bulan penuh (misal: 30 atau 31 hari)
            $cutoffDay = (int)date('t', $curTime);
            // 🔥 Ambil tanggal aktual harian untuk membatasi hitungan akumulasi persentase TOTAL
            $actualDay = (int)date('j', $curTime); 

            // 🔥 Filter DPD Bucket di M-1
            $whereDpd = $this->getDpdWhere('hari_menunggak', $dpdBucket);

            // 🔥 Korwil mapping
            $kw_start = null; $kw_end = null;
            if ($korwil) {
                switch ($korwil) {
                    case 'SEMARANG':   $kw_start = '001'; $kw_end = '007'; break;
                    case 'SOLO':       $kw_start = '008'; $kw_end = '014'; break;
                    case 'BANYUMAS':   $kw_start = '015'; $kw_end = '021'; break;
                    case 'PEKALONGAN': $kw_start = '022'; $kw_end = '028'; break;
                }
            }

            // 🔥 Terapkan $whereProduk + $whereDpd
            $txStart = date('Y-m-01 00:00:00', strtotime($harian));
            $txEnd   = date('Y-m-d 23:59:59', strtotime($harian));

            $dayMapParts = [];
            for ($day = 1; $day <= 31; $day++) {
                $dayMapParts[] = "WHEN {$day} THEN " . $this->getMappedDay($day, (int)$curMonth, (int)$curYear);
            }
            $dayMapCase = "CASE DAY(t1.tgl_jatuh_tempo) " . implode(' ', $dayMapParts) . " ELSE DAY(t1.tgl_jatuh_tempo) END";
            $whereDpdFast = $this->getDpdWhere('t1.hari_menunggak', $dpdBucket);
            $whereProdukFast = !$include127 ? $this->getKppExclusionWhere('t1') : "";

            try {
                $fastMainStarted = microtime(true);
                // Target dan actual diambil terpisah agar filter korwil/cabang
                // membatasi data sebelum agregasi, bukan setelah join besar.
                $sqlTargetFast = "SELECT
                                      {$dayMapCase} AS tgl,
                                      t1.no_rekening,
                                      t1.tgl_jatuh_tempo,
                                      t1.jml_pinjaman,
                                      t1.jml_angsuran,
                                      t1.suku_bunga_per_tahun,
                                      t1.type_kredit,
                                      t1.tgl_realisasi,
                                      {$t1Saldo} AS target_os
                                  FROM nominatif t1
                                  WHERE t1.created BETWEEN :s1_fast AND :e1_fast
                                    AND t1.kolektibilitas = 'L'
                                    AND t1.{$saldoCol} > 0
                                    {$whereDpdFast}
                                    {$whereProdukFast}";
                if ($kc && $kc !== '000') $sqlTargetFast .= " AND t1.kode_cabang = :kc_fast";
                elseif ($korwil && $kw_start && $kw_end) $sqlTargetFast .= " AND t1.kode_cabang BETWEEN :kw_start_fast AND :kw_end_fast";
                if ($kankas) $sqlTargetFast .= " AND t1.kode_group1 = :kankas_fast";
                if ($ao) $sqlTargetFast .= " AND " . $this->getAoFilterExistsSql('t1', 'ao_fast');

                $stmtTargetFast = $this->pdo->prepare($sqlTargetFast);
                $stmtTargetFast->bindValue(':s1_fast', $s1);
                $stmtTargetFast->bindValue(':e1_fast', $e1);
                if ($kc && $kc !== '000') $stmtTargetFast->bindValue(':kc_fast', $kc);
                elseif ($korwil && $kw_start && $kw_end) {
                    $stmtTargetFast->bindValue(':kw_start_fast', $kw_start);
                    $stmtTargetFast->bindValue(':kw_end_fast', $kw_end);
                }
                if ($kankas) $stmtTargetFast->bindValue(':kankas_fast', $kankas);
                if ($ao) $this->bindAoFilter($stmtTargetFast, $ao, 'ao_fast');
                $stmtTargetFast->execute();
                $targetRowsFast = $stmtTargetFast->fetchAll(PDO::FETCH_ASSOC);

                $actualMapFast = [];
                $rekeningFast = array_values(array_unique(array_filter(
                    array_column($targetRowsFast, 'no_rekening'),
                    static function ($rekening): bool {
                        return $rekening !== null && $rekening !== '';
                    }
                )));
                // Keep well below MySQL's prepared-statement parameter limit while
                // reducing the number of round trips for large all-branch rekap.
                foreach (array_chunk($rekeningFast, 10000) as $actualChunkIndex => $actualChunk) {
                    $actualPlaceholders = [];
                    foreach ($actualChunk as $actualIndex => $rekening) {
                        $actualPlaceholders[] = ':actual_fast_' . $actualChunkIndex . '_' . $actualIndex;
                    }
                    $stmtActualFast = $this->pdo->prepare("SELECT no_rekening, {$saldoCol} AS actual_os, COALESCE(hari_menunggak, 0) AS actual_dpd,
                          UPPER(TRIM(COALESCE(kolektibilitas, ''))) AS actual_kolek,
                          COALESCE(tunggakan_pokok, 0) AS actual_arrears_principal,
                          COALESCE(tunggakan_bunga, 0) AS actual_arrears_interest
                        FROM nominatif
                        WHERE created BETWEEN :s2_actual_fast AND :e2_actual_fast
                          AND no_rekening IN (" . implode(',', $actualPlaceholders) . ")");
                    $stmtActualFast->bindValue(':s2_actual_fast', $s2);
                    $stmtActualFast->bindValue(':e2_actual_fast', $e2);
                    foreach ($actualChunk as $actualIndex => $rekening) {
                        $stmtActualFast->bindValue($actualPlaceholders[$actualIndex], $rekening);
                    }
                    $stmtActualFast->execute();
                    foreach ($stmtActualFast->fetchAll(PDO::FETCH_ASSOC) as $actualRowFast) {
                        $actualMapFast[$actualRowFast['no_rekening']] = [
                            'os' => (float)($actualRowFast['actual_os'] ?? 0),
                            'dpd' => (int)($actualRowFast['actual_dpd'] ?? 0),
                            'kolek' => (string)($actualRowFast['actual_kolek'] ?? ''),
                            'tunggakan_pokok' => (float)($actualRowFast['actual_arrears_principal'] ?? 0),
                            'tunggakan_bunga' => (float)($actualRowFast['actual_arrears_interest'] ?? 0)
                        ];
                    }
                }

                $fastRows = [];
                for ($i = 1; $i <= $cutoffDay; $i++) {
                    $fastRows[$i] = [
                        'tgl' => $i,
                        'target_noa' => 0, 'target_os' => 0,
                        'lancar_noa' => 0, 'lancar_os' => 0,
                        'lancar_sesuai_noa' => 0, 'lancar_sesuai_os' => 0,
                        'lancar_lewat_noa' => 0, 'lancar_lewat_os' => 0,
                        'macet_noa' => 0, 'macet_os' => 0,
                        'lunas_noa' => 0, 'lunas_os' => 0,
                        'angsuran' => 0, 'angsuran_sesuai' => 0,
                        'angsuran_sesuai_noa' => 0, 'angsuran_sesuai_baki_debet' => 0,
                        'angsuran_lewat' => 0, 'angsuran_lewat_noa' => 0,
                        'angsuran_lewat_baki_debet' => 0,
                        'angsuran_tanpa_tanggal' => 0, 'angsuran_tanpa_tanggal_noa' => 0,
                        'angsuran_tanpa_tanggal_baki_debet' => 0
                    ];
                }
                foreach ($targetRowsFast as $targetRowFast) {
                    $tglMapFast = (int)($targetRowFast['tgl'] ?? 0);
                    if (!isset($fastRows[$tglMapFast])) continue;
                    $targetOsFast = (float)($targetRowFast['target_os'] ?? 0);
                    $actualFast = $actualMapFast[$targetRowFast['no_rekening']] ?? null;
                    $actualOsFast = $actualFast['os'] ?? 0;
                    $actualDpdFast = $actualFast['dpd'] ?? 0;
                    $actualLancarFast = $actualDpdFast === 0 && ($actualFast['kolek'] ?? '') === 'L' && ($actualFast['arrears'] ?? 0) <= 0;
                    $rowFast =& $fastRows[$tglMapFast];
                    $rowFast['target_noa']++;
                    $rowFast['target_os'] += $targetOsFast;
                    if ($actualFast === null || $actualOsFast <= 0) {
                        $rowFast['lunas_noa']++;
                        $rowFast['lunas_os'] += $targetOsFast;
                    } elseif ($actualLancarFast) {
                        $rowFast['lancar_noa']++;
                        $rowFast['lancar_os'] += $actualOsFast;
                        if ($actualOsFast < $targetOsFast) $rowFast['angsuran'] += $targetOsFast - $actualOsFast;
                    } else {
                        $rowFast['macet_noa']++;
                        $rowFast['macet_os'] += $actualOsFast;
                    }
                    unset($rowFast);
                }
                $fastMainMs = round((microtime(true) - $fastMainStarted) * 1000);

                $report = [];
                for ($i = 1; $i <= $cutoffDay; $i++) {
                    $report[$i] = [
                        'tgl' => $i,
                        'target_noa' => 0, 'target_os' => 0,
                        'lancar_noa' => 0, 'lancar_os' => 0,
                    'lancar_sesuai_noa' => 0, 'lancar_sesuai_os' => 0,
                    'lancar_lewat_noa' => 0, 'lancar_lewat_os' => 0,
                        'macet_noa' => 0, 'macet_os' => 0,
                        'lunas_noa' => 0, 'lunas_os' => 0,
                        'angsuran' => 0, 'angsuran_sesuai' => 0, 'angsuran_sesuai_noa' => 0,
                        'angsuran_lewat' => 0, 'angsuran_lewat_noa' => 0,
                        'angsuran_tanpa_tanggal' => 0, 'angsuran_tanpa_tanggal_noa' => 0,
                        'angsuran_sesuai_baki_debet' => 0, 'angsuran_lewat_baki_debet' => 0,
                        'angsuran_tanpa_tanggal_baki_debet' => 0,
                        'angsuran_sesuai_persen' => 0, 'angsuran_lewat_persen' => 0,
                        'total_bayar' => 0,
                        'persen' => null
                    ];
                }
                $grandTotal = [
                    'target_noa'=>0, 'target_os'=>0, 'lancar_noa'=>0, 'lancar_os'=>0,
                    'lancar_sesuai_noa'=>0, 'lancar_sesuai_os'=>0,
                    'lancar_lewat_noa'=>0, 'lancar_lewat_os'=>0,
                    'macet_noa'=>0, 'macet_os'=>0, 'lunas_noa'=>0, 'lunas_os'=>0,
                    'angsuran'=>0, 'angsuran_sesuai'=>0, 'angsuran_sesuai_noa'=>0,
                    'angsuran_lewat'=>0, 'angsuran_lewat_noa'=>0,
                    'angsuran_tanpa_tanggal'=>0, 'angsuran_tanpa_tanggal_noa'=>0,
                    'angsuran_sesuai_baki_debet'=>0, 'angsuran_lewat_baki_debet'=>0,
                    'angsuran_tanpa_tanggal_baki_debet'=>0,
                    'angsuran_sesuai_persen'=>0, 'angsuran_lewat_persen'=>0,
                    'total_bayar'=>0, 'persen'=>0
                ];
                $dueSummary = [
                    'sesuai' => ['noa' => 0, 'angsuran' => 0, 'baki_debet' => 0, 'persen' => 0],
                    'lewat' => ['noa' => 0, 'angsuran' => 0, 'baki_debet' => 0, 'persen' => 0],
                    'tanpa_tanggal' => ['noa' => 0, 'angsuran' => 0, 'baki_debet' => 0, 'persen' => 0],
                    'total' => ['noa' => 0, 'angsuran' => 0, 'baki_debet' => 0, 'persen' => 100]
                ];

                foreach ($fastRows as $rowFast) {
                    $tglMap = (int)$rowFast['tgl'];
                    if ($tglMap < 1 || $tglMap > $cutoffDay || !isset($report[$tglMap])) continue;

                    foreach (['target_noa','lancar_noa','macet_noa','lunas_noa','angsuran_sesuai_noa','angsuran_lewat_noa','angsuran_tanpa_tanggal_noa'] as $key) {
                        $report[$tglMap][$key] = (int)($rowFast[$key] ?? 0);
                        $grandTotal[$key] += $report[$tglMap][$key];
                    }
                    foreach (['target_os','lancar_os','macet_os','lunas_os','angsuran','angsuran_sesuai','angsuran_lewat','angsuran_tanpa_tanggal','angsuran_sesuai_baki_debet','angsuran_lewat_baki_debet','angsuran_tanpa_tanggal_baki_debet'] as $key) {
                        $report[$tglMap][$key] = (float)($rowFast[$key] ?? 0);
                        $grandTotal[$key] += $report[$tglMap][$key];
                    }

                    $dueSummary['sesuai']['noa'] += (int)($rowFast['angsuran_sesuai_noa'] ?? 0);
                    $dueSummary['sesuai']['angsuran'] += (float)($rowFast['angsuran_sesuai'] ?? 0);
                    $dueSummary['sesuai']['baki_debet'] += (float)($rowFast['angsuran_sesuai_baki_debet'] ?? 0);
                    $dueSummary['lewat']['noa'] += (int)($rowFast['angsuran_lewat_noa'] ?? 0);
                    $dueSummary['lewat']['angsuran'] += (float)($rowFast['angsuran_lewat'] ?? 0);
                    $dueSummary['lewat']['baki_debet'] += (float)($rowFast['angsuran_lewat_baki_debet'] ?? 0);
                    $dueSummary['tanpa_tanggal']['noa'] += (int)($rowFast['angsuran_tanpa_tanggal_noa'] ?? 0);
                    $dueSummary['tanpa_tanggal']['angsuran'] += (float)($rowFast['angsuran_tanpa_tanggal'] ?? 0);
                    $dueSummary['tanpa_tanggal']['baki_debet'] += (float)($rowFast['angsuran_tanpa_tanggal_baki_debet'] ?? 0);
                }

                $fastPaidStarted = microtime(true);
                $dailyPaymentsByRek = [];
                $paidTransactionDayMap = [];
                foreach (array_chunk($rekeningFast, 10000) as $transactionChunkIndex => $transactionChunk) {
                    $transactionPlaceholders = [];
                    foreach ($transactionChunk as $transactionIndex => $rekening) {
                        $transactionPlaceholders[] = ':paid_rek_' . $transactionChunkIndex . '_' . $transactionIndex;
                    }
                    $stmtPaidTransactions = $this->pdo->prepare("SELECT no_rekening, DATE(tgl_trans) AS paid_date,
                            SUM(COALESCE(angsuran_pokok, 0) + COALESCE(angsuran_bunga, 0) - COALESCE(diskon_bunga, 0)) AS paid_amount
                        FROM transaksi_kredit
                        WHERE tgl_trans BETWEEN :tx_start_fast AND :tx_end_fast
                          AND no_rekening IN (" . implode(',', $transactionPlaceholders) . ")
                        GROUP BY no_rekening, DATE(tgl_trans)");
                    $stmtPaidTransactions->bindValue(':tx_start_fast', $txStart);
                    $stmtPaidTransactions->bindValue(':tx_end_fast', $txEnd);
                    foreach ($transactionChunk as $transactionIndex => $rekening) {
                        $stmtPaidTransactions->bindValue($transactionPlaceholders[$transactionIndex], $rekening);
                    }
                    $stmtPaidTransactions->execute();
                    foreach ($stmtPaidTransactions->fetchAll(PDO::FETCH_ASSOC) as $transactionRow) {
                        $rekening = (string)$transactionRow['no_rekening'];
                        $paidDate = (string)$transactionRow['paid_date'];
                        $paidAmount = (float)($transactionRow['paid_amount'] ?? 0);
                        $dailyPaymentsByRek[$rekening][] = ['paid_date' => $paidDate, 'paid_amount' => $paidAmount];
                        if ($paidAmount > 0 && (!isset($paidTransactionDayMap[$rekening]) || $paidDate > $paidTransactionDayMap[$rekening]['date'])) {
                            $paidTransactionDayMap[$rekening] = [
                                'date' => $paidDate,
                                'day' => (int)date('j', strtotime($paidDate)),
                            ];
                        }
                    }
                }

                // Tanggal transaksi diambil sekali untuk rekening target. Dua
                // agregasi JOIN sebelumnya membaca tabel transaksi dua kali.
                $paidSeenFast = [];
                $lancarPaidSeenFast = [];
                foreach ($targetRowsFast as $targetRowFast) {
                    $rekening = (string)($targetRowFast['no_rekening'] ?? '');
                    $tglPaid = (int)($targetRowFast['tgl'] ?? 0);
                    if ($rekening === '' || !isset($report[$tglPaid])) continue;

                    $targetOsFast = (float)($targetRowFast['target_os'] ?? 0);
                    $actualFast = $actualMapFast[$rekening] ?? null;
                    if ($actualFast === null) continue;

                    $actualOsFast = (float)($actualFast['os'] ?? 0);
                    $actualLancarFast = (int)($actualFast['dpd'] ?? 0) === 0
                        && strtoupper(trim((string)($actualFast['kolek'] ?? ''))) === 'L'
                        && round((float)($actualFast['tunggakan_pokok'] ?? 0), 2) === 0.0
                        && round((float)($actualFast['tunggakan_bunga'] ?? 0), 2) === 0.0;
                    $paidDay = $paidTransactionDayMap[$rekening]['day'] ?? null;

                    // Cocokkan GROUP BY rekening/tanggal/saldo yang dipakai
                    // query lama supaya rekening ganda tidak ikut dihitung ulang.
                    if ($actualOsFast > 0 && $actualLancarFast && $actualOsFast < $targetOsFast) {
                        $paidKey = implode('|', [$rekening, $tglPaid, (string)$targetRowFast['target_os'], (string)$actualFast['os'], $paidDay ?? '']);
                        if (!isset($paidSeenFast[$paidKey])) {
                            $paidSeenFast[$paidKey] = true;
                            $bucket = $paidDay === null ? 'tanpa_tanggal' : ($paidDay <= $tglPaid ? 'sesuai' : 'lewat');
                            $fieldPrefix = $bucket === 'sesuai' ? 'angsuran_sesuai' : ($bucket === 'lewat' ? 'angsuran_lewat' : 'angsuran_tanpa_tanggal');
                            $angsuranPaid = $targetOsFast - $actualOsFast;

                            $report[$tglPaid][$fieldPrefix] += $angsuranPaid;
                            $report[$tglPaid][$fieldPrefix . '_noa']++;
                            $report[$tglPaid][$fieldPrefix . '_baki_debet'] += $actualOsFast;
                            $grandTotal[$fieldPrefix] += $angsuranPaid;
                            $grandTotal[$fieldPrefix . '_noa']++;
                            $grandTotal[$fieldPrefix . '_baki_debet'] += $actualOsFast;
                            $dueSummary[$bucket]['noa']++;
                            $dueSummary[$bucket]['angsuran'] += $angsuranPaid;
                            $dueSummary[$bucket]['baki_debet'] += $actualOsFast;
                        }
                    }

                    // OTP lancar memakai semua rekening yang masih lancar,
                    // selama ada transaksi positif pada bulan berjalan.
                    $otpPayment = $this->getOtpDuePaymentStatus(
                        $targetRowFast,
                        (string)$harian,
                        $targetRowFast['tgl_jatuh_tempo'] ?? null,
                        $dailyPaymentsByRek[$rekening] ?? [],
                        $actualFast
                    );
                    if ($actualOsFast > 0 && $actualLancarFast && $otpPayment['status'] !== null) {
                        $lancarKey = implode('|', [$rekening, $tglPaid, (string)$targetRowFast['target_os'], (string)$actualFast['os'], $otpPayment['status']]);
                        if (!isset($lancarPaidSeenFast[$lancarKey])) {
                            $lancarPaidSeenFast[$lancarKey] = true;
                            $lancarPrefix = $otpPayment['status'] === 'sesuai' ? 'lancar_sesuai' : 'lancar_lewat';
                            $report[$tglPaid][$lancarPrefix . '_noa']++;
                            $report[$tglPaid][$lancarPrefix . '_os'] += $actualOsFast;
                            $grandTotal[$lancarPrefix . '_noa']++;
                            $grandTotal[$lancarPrefix . '_os'] += $actualOsFast;
                        }
                    }
                }
                $fastPaidMs = round((microtime(true) - $fastPaidStarted) * 1000);

                $dueSummary['total']['noa'] = $dueSummary['sesuai']['noa'] + $dueSummary['lewat']['noa'] + $dueSummary['tanpa_tanggal']['noa'];
                $dueSummary['total']['angsuran'] = $dueSummary['sesuai']['angsuran'] + $dueSummary['lewat']['angsuran'] + $dueSummary['tanpa_tanggal']['angsuran'];
                $dueSummary['total']['baki_debet'] = $dueSummary['sesuai']['baki_debet'] + $dueSummary['lewat']['baki_debet'] + $dueSummary['tanpa_tanggal']['baki_debet'];

                $cumTargetOs = 0;
                $cumLancarOs = 0;
                $cumLunasOs = 0;
                $cumAngsuran = 0;

                foreach ($report as &$fastReportRow) {
                    $fastReportRow['total_bayar'] = $fastReportRow['lunas_os'] + $fastReportRow['angsuran'];
                    $otpDenom = (float)$fastReportRow['lancar_os'];
                    $fastReportRow['angsuran_sesuai_persen'] = $otpDenom > 0 ? round(($fastReportRow['angsuran_sesuai_baki_debet'] / $otpDenom) * 100, 2) : 0;
                    $fastReportRow['angsuran_lewat_persen'] = $otpDenom > 0 ? round(($fastReportRow['angsuran_lewat_baki_debet'] / $otpDenom) * 100, 2) : 0;

                    if ($fastReportRow['tgl'] <= $actualDay) {
                        $cumTargetOs += $fastReportRow['target_os'];
                        $cumLancarOs += $fastReportRow['lancar_os'];
                        $cumLunasOs += $fastReportRow['lunas_os'];
                        $cumAngsuran += $fastReportRow['angsuran'];
                        $dailyPerformance = $fastReportRow['lancar_os'] + $fastReportRow['lunas_os'] + $fastReportRow['angsuran'];
                        $fastReportRow['persen'] = $fastReportRow['target_os'] > 0 ? round(($dailyPerformance / $fastReportRow['target_os']) * 100, 2) : 0;
                    } else {
                        $fastReportRow['persen'] = null;
                    }
                }
                unset($fastReportRow);

                $grandTotal['total_bayar'] = $grandTotal['lunas_os'] + $grandTotal['angsuran'];
                $grandOtpDenom = (float)$grandTotal['lancar_os'];
                $grandTotal['angsuran_sesuai_persen'] = $grandOtpDenom > 0 ? round(($grandTotal['angsuran_sesuai_baki_debet'] / $grandOtpDenom) * 100, 2) : 0;
                $grandTotal['angsuran_lewat_persen'] = $grandOtpDenom > 0 ? round(($grandTotal['angsuran_lewat_baki_debet'] / $grandOtpDenom) * 100, 2) : 0;
                $gtPerformanceCum = $cumLancarOs + $cumLunasOs + $cumAngsuran;
                $grandTotal['persen'] = $cumTargetOs > 0 ? round(($gtPerformanceCum / $cumTargetOs) * 100, 2) : 0;

                foreach (['sesuai', 'lewat', 'tanpa_tanggal'] as $summaryKey) {
                    $dueSummary[$summaryKey]['persen'] = $dueSummary['total']['angsuran'] > 0
                        ? round(($dueSummary[$summaryKey]['angsuran'] / $dueSummary['total']['angsuran']) * 100, 2)
                        : 0;
                }

                $reportRows = array_values(array_filter($report, function($r) {
                    return (float)$r['target_os'] > 0;
                }));

                $responseData = [
                    'meta' => ['m1' => $closing, 'cur' => $harian, 'include_127' => $include127, 'dpd_bucket' => $dpdBucket, 'cutoff_day' => $cutoffDay, 'actual_day' => $actualDay, 'hitung_berdasarkan' => $saldoCol, 'mode' => 'fast', 'main_query_ms' => $fastMainMs, 'paid_query_ms' => $fastPaidMs],
                    'grand_total' => $grandTotal,
                    'due_summary' => $dueSummary,
                    'data' => $reportRows
                ];
                $this->putReportCache($reportCacheKey, $responseData);
                $this->send(200, "Sukses Rekap RR", $responseData);
            } catch (Exception $fastError) {
                // Fallback ke jalur lama jika SQL agregasi tidak cocok di server.
            }
            $whereDpdTarget = $this->getDpdWhere('t1.hari_menunggak', $dpdBucket);
            $whereProdukTarget = !$include127 ? $this->getKppExclusionWhere('t1') : "";
            $sqlRows = "SELECT
                            t1.no_rekening,
                            t1.tgl_jatuh_tempo,
                            t1.jml_pinjaman,
                            t1.jml_angsuran,
                            t1.suku_bunga_per_tahun,
                            t1.type_kredit,
                            t1.tgl_realisasi,
                            {$t1Saldo} AS target_os,
                            DAY(t1.tgl_jatuh_tempo) AS tgl_ori,
                            t2.no_rekening AS rekening_harian,
                            {$t2Saldo} AS os_actual,
                            COALESCE(t2.hari_menunggak, 0) AS dpd_actual,
                            UPPER(TRIM(COALESCE(t2.kolektibilitas, ''))) AS kolek_actual,
                            COALESCE(t2.tunggakan_pokok, 0) AS arrears_principal_actual,
                            COALESCE(t2.tunggakan_bunga, 0) AS arrears_interest_actual,
                            0 AS nominal_bayar,
                            NULL AS tgl_bayar
                        FROM nominatif t1
                        LEFT JOIN nominatif t2 ON t1.no_rekening = t2.no_rekening
                            AND t2.created BETWEEN :s2 AND :e2
                        WHERE t1.created BETWEEN :s1 AND :e1
                          AND t1.kolektibilitas = 'L'
                          AND {$t1Saldo} > 0
                          $whereDpdTarget
                          $whereProdukTarget";

            if ($kc && $kc !== '000') $sqlRows .= " AND t1.kode_cabang = :kc";
            elseif ($korwil && $kw_start && $kw_end) $sqlRows .= " AND t1.kode_cabang BETWEEN :kw_start AND :kw_end";
            if ($kankas) $sqlRows .= " AND t1.kode_group1 = :kankas";
            if ($ao) $sqlRows .= " AND " . $this->getAoFilterExistsSql('t1', 'ao_main');

            $stmtRows = $this->pdo->prepare($sqlRows);
            $stmtRows->bindValue(':s1', $s1); $stmtRows->bindValue(':e1', $e1);
            $stmtRows->bindValue(':s2', $s2); $stmtRows->bindValue(':e2', $e2);
            if ($kc && $kc !== '000') $stmtRows->bindValue(':kc', $kc);
            elseif ($korwil && $kw_start && $kw_end) { $stmtRows->bindValue(':kw_start', $kw_start); $stmtRows->bindValue(':kw_end', $kw_end); }
            if ($kankas) $stmtRows->bindValue(':kankas', $kankas);
            if ($ao) $this->bindAoFilter($stmtRows, $ao, 'ao_main');
            $stmtRows->execute();
            $otpRows = $stmtRows->fetchAll(PDO::FETCH_ASSOC);

            $trxMap = [];
            $sqlTrx = "SELECT no_rekening, DATE(tgl_trans) AS paid_date,
                            SUM(COALESCE(angsuran_pokok, 0) + COALESCE(angsuran_bunga, 0) - COALESCE(diskon_bunga, 0)) AS paid_amount
                        FROM transaksi_kredit
                        WHERE tgl_trans BETWEEN :tx_start AND :tx_end
                        GROUP BY no_rekening, DATE(tgl_trans)";
            $stmtTrx = $this->pdo->prepare($sqlTrx);
            $stmtTrx->bindValue(':tx_start', $txStart);
            $stmtTrx->bindValue(':tx_end', $txEnd);
            $stmtTrx->execute();
            foreach ($stmtTrx->fetchAll(PDO::FETCH_ASSOC) as $trxRow) {
                $rekening = (string)$trxRow['no_rekening'];
                $trxMap[$rekening]['nominal_bayar'] = (float)($trxMap[$rekening]['nominal_bayar'] ?? 0) + (float)($trxRow['paid_amount'] ?? 0);
                $trxMap[$rekening]['daily_payments'][] = [
                    'paid_date' => (string)$trxRow['paid_date'],
                    'paid_amount' => (float)($trxRow['paid_amount'] ?? 0),
                ];
                if ((float)($trxRow['paid_amount'] ?? 0) > 0 && (!isset($trxMap[$rekening]['tgl_bayar']) || (string)$trxRow['paid_date'] > (string)$trxMap[$rekening]['tgl_bayar'])) {
                    $trxMap[$rekening]['tgl_bayar'] = (string)$trxRow['paid_date'];
                }
            }

            $report = [];
            for ($i = 1; $i <= $cutoffDay; $i++) {
                $report[$i] = [
                    'tgl' => $i,
                    'target_noa' => 0, 'target_os' => 0,
                    'lancar_noa' => 0, 'lancar_os' => 0,
                    'lancar_sesuai_noa' => 0, 'lancar_sesuai_os' => 0,
                    'lancar_lewat_noa' => 0, 'lancar_lewat_os' => 0,
                    'macet_noa'  => 0, 'macet_os'  => 0,
                    'lunas_noa'  => 0, 'lunas_os'  => 0,
                    'angsuran'   => 0, 'angsuran_sesuai' => 0, 'angsuran_sesuai_noa' => 0,
                    'angsuran_lewat' => 0, 'angsuran_lewat_noa' => 0,
                    'angsuran_tanpa_tanggal' => 0, 'angsuran_tanpa_tanggal_noa' => 0,
                    'angsuran_sesuai_baki_debet' => 0, 'angsuran_lewat_baki_debet' => 0,
                    'angsuran_tanpa_tanggal_baki_debet' => 0,
                    'angsuran_sesuai_persen' => 0, 'angsuran_lewat_persen' => 0,
                    'total_bayar'=> 0, 
                    'persen' => null 
                ];
            }
            $grandTotal = [
                'target_noa'=>0, 'target_os'=>0, 'lancar_noa'=>0, 'lancar_os'=>0,
                'lancar_sesuai_noa'=>0, 'lancar_sesuai_os'=>0,
                'lancar_lewat_noa'=>0, 'lancar_lewat_os'=>0,
                'macet_noa'=>0,  'macet_os'=>0,  'lunas_noa'=>0,  'lunas_os'=>0, 
                'angsuran'=>0, 'angsuran_sesuai'=>0, 'angsuran_sesuai_noa'=>0,
                'angsuran_lewat'=>0, 'angsuran_lewat_noa'=>0,
                'angsuran_tanpa_tanggal'=>0, 'angsuran_tanpa_tanggal_noa'=>0,
                'angsuran_sesuai_baki_debet'=>0, 'angsuran_lewat_baki_debet'=>0,
                'angsuran_tanpa_tanggal_baki_debet'=>0,
                'angsuran_sesuai_persen'=>0, 'angsuran_lewat_persen'=>0,
                'total_bayar'=>0, 'persen'=>0
            ];
            $dueSummary = [
                'sesuai' => ['noa' => 0, 'angsuran' => 0, 'baki_debet' => 0, 'persen' => 0],
                'lewat'  => ['noa' => 0, 'angsuran' => 0, 'baki_debet' => 0, 'persen' => 0],
                'tanpa_tanggal' => ['noa' => 0, 'angsuran' => 0, 'baki_debet' => 0, 'persen' => 0],
                'total'  => ['noa' => 0, 'angsuran' => 0, 'baki_debet' => 0, 'persen' => 100]
            ];

            foreach ($otpRows as $row) {
                $tglOri = (int)$row['tgl_ori']; 
                if ($tglOri < 1 || $tglOri > 31) continue;

                $tglMap = $this->getMappedDay($tglOri, $curMonth, $curYear);
                if ($tglMap > $cutoffDay || !isset($report[$tglMap])) continue;
                $osTarget = (float)$row['target_os'];

                $report[$tglMap]['target_noa']++; $report[$tglMap]['target_os'] += $osTarget;
                $grandTotal['target_noa']++; $grandTotal['target_os'] += $osTarget;

                if (!empty($row['rekening_harian'])) {
                    $osActual  = (float)$row['os_actual'];
                    $dpdActual = (int)$row['dpd_actual'];
                    $actualLancar = $dpdActual === 0
                        && strtoupper(trim((string)($row['kolek_actual'] ?? ''))) === 'L'
                        && round((float)($row['arrears_principal_actual'] ?? 0), 2) === 0.0
                        && round((float)($row['arrears_interest_actual'] ?? 0), 2) === 0.0;

                    if ($osActual <= 0) {
                        $report[$tglMap]['lunas_noa']++; $report[$tglMap]['lunas_os'] += $osTarget;
                        $grandTotal['lunas_noa']++; $grandTotal['lunas_os'] += $osTarget;
                    } else {
                        if ($actualLancar) {
                            $report[$tglMap]['lancar_noa']++; $report[$tglMap]['lancar_os'] += $osActual;
                            $grandTotal['lancar_noa']++; $grandTotal['lancar_os'] += $osActual;

                            $trxCurrent = $trxMap[$row['no_rekening']] ?? null;
                            $otpStatus = $this->getOtpDuePaymentStatus(
                                $row,
                                (string)$harian,
                                $row['tgl_jatuh_tempo'] ?? null,
                                $trxCurrent['daily_payments'] ?? [],
                                [
                                    'os' => $osActual,
                                    'dpd' => $dpdActual,
                                    'kolek' => $row['kolek_actual'] ?? '',
                                    'tunggakan_pokok' => $row['arrears_principal_actual'] ?? 0,
                                    'tunggakan_bunga' => $row['arrears_interest_actual'] ?? 0,
                                ]
                            );
                            if ($otpStatus['status'] !== null) {
                                $lancarBucket = $otpStatus['status'];
                                $lancarPrefix = $lancarBucket === 'sesuai' ? 'lancar_sesuai' : 'lancar_lewat';
                                $report[$tglMap][$lancarPrefix . '_noa']++;
                                $report[$tglMap][$lancarPrefix . '_os'] += $osActual;
                                $grandTotal[$lancarPrefix . '_noa']++;
                                $grandTotal[$lancarPrefix . '_os'] += $osActual;
                            }
                        } else {
                            $report[$tglMap]['macet_noa']++; $report[$tglMap]['macet_os'] += $osActual;
                            $grandTotal['macet_noa']++; $grandTotal['macet_os'] += $osActual;
                        }
                        if ($actualLancar && $osTarget > $osActual) {
                            $bayar = $osTarget - $osActual;
                            $report[$tglMap]['angsuran'] += $bayar;
                            $grandTotal['angsuran'] += $bayar;
                            $dueSummary['total']['noa']++;
                            $dueSummary['total']['angsuran'] += $bayar;
                            $dueSummary['total']['baki_debet'] += $osTarget;

                            if (!empty($trxMap[$row['no_rekening']]['tgl_bayar'])) {
                                $hariBayar = (int)date('j', strtotime($trxMap[$row['no_rekening']]['tgl_bayar']));
                                $bucketKey = $hariBayar <= $tglMap ? 'sesuai' : 'lewat';
                            } else {
                                $bucketKey = 'tanpa_tanggal';
                            }
                            if ($bucketKey === 'sesuai') {
                                $report[$tglMap]['angsuran_sesuai'] += $bayar;
                                $report[$tglMap]['angsuran_sesuai_noa']++;
                                $report[$tglMap]['angsuran_sesuai_baki_debet'] += $osActual;
                                $grandTotal['angsuran_sesuai'] += $bayar;
                                $grandTotal['angsuran_sesuai_noa']++;
                                $grandTotal['angsuran_sesuai_baki_debet'] += $osActual;
                            } elseif ($bucketKey === 'lewat') {
                                $report[$tglMap]['angsuran_lewat'] += $bayar;
                                $report[$tglMap]['angsuran_lewat_noa']++;
                                $report[$tglMap]['angsuran_lewat_baki_debet'] += $osActual;
                                $grandTotal['angsuran_lewat'] += $bayar;
                                $grandTotal['angsuran_lewat_noa']++;
                                $grandTotal['angsuran_lewat_baki_debet'] += $osActual;
                            } else {
                                $report[$tglMap]['angsuran_tanpa_tanggal'] += $bayar;
                                $report[$tglMap]['angsuran_tanpa_tanggal_noa']++;
                                $report[$tglMap]['angsuran_tanpa_tanggal_baki_debet'] += $osActual;
                                $grandTotal['angsuran_tanpa_tanggal'] += $bayar;
                                $grandTotal['angsuran_tanpa_tanggal_noa']++;
                                $grandTotal['angsuran_tanpa_tanggal_baki_debet'] += $osActual;
                            }
                            $dueSummary[$bucketKey]['noa']++;
                            $dueSummary[$bucketKey]['angsuran'] += $bayar;
                            $dueSummary[$bucketKey]['baki_debet'] += $osActual;
                        }
                    }
                } else {
                    $report[$tglMap]['lunas_noa']++; $report[$tglMap]['lunas_os'] += $osTarget;
                    $grandTotal['lunas_noa']++; $grandTotal['lunas_os'] += $osTarget;
                }
            }

            // Variabel penampung akumulasi khusus untuk menghitung Grand Total Persen Real
            $cumTargetOs = 0;
            $cumLancarOs = 0;
            $cumLunasOs  = 0;
            $cumAngsuran = 0;

            foreach ($report as &$r) {
                $r['total_bayar'] = $r['lunas_os'] + $r['angsuran'];
                $otpDenom = (float)$r['lancar_os'];
                $r['angsuran_sesuai_persen'] = $otpDenom > 0 ? round(($r['angsuran_sesuai_baki_debet'] / $otpDenom) * 100, 2) : 0;
                $r['angsuran_lewat_persen'] = $otpDenom > 0 ? round(($r['angsuran_lewat_baki_debet'] / $otpDenom) * 100, 2) : 0;
                $dailyPerformance = $r['lancar_os'] + $r['lunas_os'] + $r['angsuran'];
                
                if ($r['tgl'] <= $actualDay) {
                    // Masukkan ke perhitungan akumulasi Grand Total Persen Real (Sesuai Rumus Gambar Excel)
                    $cumTargetOs += $r['target_os'];
                    $cumLancarOs += $r['lancar_os'];
                    $cumLunasOs  += $r['lunas_os'];
                    $cumAngsuran += $r['angsuran'];

                    if ($r['target_os'] > 0) {
                        $r['persen'] = round(($dailyPerformance / $r['target_os']) * 100, 2);
                    } else {
                        $r['persen'] = 0.00;
                    }
                } else {
                    $r['persen'] = null; 
                }
            }
            unset($r);

            // 🔥 PERBAIKAN UTAMA: Rumus Grand Total % Akumulatif s.d Hari Aktual (Bukan Full Sebulan)
            $grandTotal['total_bayar'] = $grandTotal['lunas_os'] + $grandTotal['angsuran'];
            $grandOtpDenom = (float)$grandTotal['lancar_os'];
            $grandTotal['angsuran_sesuai_persen'] = $grandOtpDenom > 0 ? round(($grandTotal['angsuran_sesuai_baki_debet'] / $grandOtpDenom) * 100, 2) : 0;
            $grandTotal['angsuran_lewat_persen'] = $grandOtpDenom > 0 ? round(($grandTotal['angsuran_lewat_baki_debet'] / $grandOtpDenom) * 100, 2) : 0;
            
            $gtPerformanceCum = $cumLancarOs + $cumLunasOs + $cumAngsuran;
            if ($cumTargetOs > 0) {
                $grandTotal['persen'] = round(($gtPerformanceCum / $cumTargetOs) * 100, 2);
            } else {
                $grandTotal['persen'] = 0.00;
            }

            // 🔥 Saring data: Buang baris tanggal yang tidak memiliki target jatuh tempo (target_os == 0)
            foreach (['sesuai', 'lewat', 'tanpa_tanggal'] as $summaryKey) {
                $dueSummary[$summaryKey]['persen'] = $dueSummary['total']['angsuran'] > 0
                    ? round(($dueSummary[$summaryKey]['angsuran'] / $dueSummary['total']['angsuran']) * 100, 2)
                    : 0;
            }

            $reportRows = array_values(array_filter($report, function($r) {
                return (float)$r['target_os'] > 0;
            }));

            $responseData = [
                'meta' => [
                    'm1' => $closing,
                    'cur' => $harian,
                    'include_127' => $include127,
                    'dpd_bucket' => $dpdBucket,
                    'cutoff_day' => $cutoffDay,
                    'actual_day' => $actualDay,
                    'hitung_berdasarkan' => $saldoCol,
                ],
                'grand_total' => $grandTotal,
                'due_summary' => $dueSummary,
                'data' => $reportRows
            ];
            $this->putReportCache($reportCacheKey, $responseData);
            $this->send(200, "Sukses Rekap RR", $responseData);
    }

    /**
     * 2. DETAIL DATA
     * Menampilkan data Lancar & Menunggak (OTP  RR)
     */
    public function getRepaymentRateArea($input = null) {
        set_time_limit(300); ini_set('memory_limit', '1024M');

        try {
            $b = is_array($input) ? $input : [];
            $closing = $b['closing_date'] ?? null;
            $harian  = $b['harian_date'] ?? null;
            $kc      = !empty($b['kode_kantor']) ? str_pad($b['kode_kantor'], 3, '0', STR_PAD_LEFT) : null;
            $korwil  = !empty($b['korwil']) ? strtoupper($b['korwil']) : null;
            $kankas  = !empty($b['kode_kankas']) ? $b['kode_kankas'] : null;
            $ao      = !empty($b['kode_ao']) ? $b['kode_ao'] : null;
            $dpdBucket = $b['dpd_bucket'] ?? 'dpd0';
            $include127 = filter_var($b['include_127'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $whereProduk = !$include127 ? $this->getKppExclusionWhere('t1') : "";
            $saldoCol = $this->getSaldoColumn($b, 'saldo_bank');
            $t1Saldo = "COALESCE(t1.{$saldoCol}, 0)";
            $t2Saldo = "COALESCE(t2.{$saldoCol}, 0)";

            if (!$closing || !$harian) return $this->send(400, "Tanggal wajib diisi.");

            [$s1, $e1] = $this->getDayRange($closing);
            [$s2, $e2] = $this->getDayRange($harian);
            $whereDpd = $this->getDpdWhere('t1.hari_menunggak', $dpdBucket);

            $kw_start = null; $kw_end = null;
            if ($korwil) {
                switch ($korwil) {
                    case 'SEMARANG':   $kw_start = '001'; $kw_end = '007'; break;
                    case 'SOLO':       $kw_start = '008'; $kw_end = '014'; break;
                    case 'BANYUMAS':   $kw_start = '015'; $kw_end = '021'; break;
                    case 'PEKALONGAN': $kw_start = '022'; $kw_end = '028'; break;
                }
            }

            $groupCode = ($kc && $kc !== '000') ? 't1.kode_group1' : 't1.kode_cabang';
            $groupName = ($kc && $kc !== '000') ? "COALESCE(kn.deskripsi_group1, t1.kode_group1)" : "COALESCE(kk.nama_kantor, t1.kode_cabang)";

            // Ambil target dan actual secara terpisah. Ini mencegah join besar
            // nominatif M-1 x harian ketika endpoint dipakai untuk korwil.
            $sqlTarget = "SELECT
                              {$groupCode} AS kode_area,
                              {$groupName} AS nama_area,
                              t1.no_rekening,
                              {$t1Saldo} AS target_os
                          FROM nominatif t1
                          LEFT JOIN kode_kantor kk ON t1.kode_cabang = kk.kode_kantor
                          LEFT JOIN kankas kn ON t1.kode_group1 = kn.kode_group1
                          WHERE t1.created BETWEEN :s1 AND :e1
                            AND t1.kolektibilitas = 'L'
                            AND {$t1Saldo} > 0
                            {$whereDpd}
                            {$whereProduk}";

            if ($kc && $kc !== '000') $sqlTarget .= " AND t1.kode_cabang = :kc";
            elseif ($korwil && $kw_start && $kw_end) $sqlTarget .= " AND t1.kode_cabang BETWEEN :kw_start AND :kw_end";
            if ($kankas) $sqlTarget .= " AND t1.kode_group1 = :kankas";
            if ($ao) $sqlTarget .= " AND " . $this->getAoFilterExistsSql('t1', 'ao_area');
            $sqlTarget .= " ORDER BY kode_area ASC";

            $stmtTarget = $this->pdo->prepare($sqlTarget);
            $stmtTarget->bindValue(':s1', $s1); $stmtTarget->bindValue(':e1', $e1);
            if ($kc && $kc !== '000') $stmtTarget->bindValue(':kc', $kc);
            elseif ($korwil && $kw_start && $kw_end) { $stmtTarget->bindValue(':kw_start', $kw_start); $stmtTarget->bindValue(':kw_end', $kw_end); }
            if ($kankas) $stmtTarget->bindValue(':kankas', $kankas);
            if ($ao) $this->bindAoFilter($stmtTarget, $ao, 'ao_area');
            $stmtTarget->execute();
            $targetRows = $stmtTarget->fetchAll(PDO::FETCH_ASSOC);

            $rekeningList = array_values(array_unique(array_filter(array_column($targetRows, 'no_rekening'))));
            $actualMap = [];
            foreach (array_chunk($rekeningList, 1000) as $chunkIndex => $rekeningChunk) {
                $placeholders = [];
                foreach ($rekeningChunk as $rekeningIndex => $rekening) {
                    $placeholders[] = ':area_actual_' . $chunkIndex . '_' . $rekeningIndex;
                }
                $stmtActual = $this->pdo->prepare("SELECT no_rekening, {$saldoCol} AS actual_os, COALESCE(hari_menunggak, 0) AS actual_dpd,
                        UPPER(TRIM(COALESCE(kolektibilitas, ''))) AS actual_kolek,
                        GREATEST(0, COALESCE(tunggakan_pokok, 0) + COALESCE(tunggakan_bunga, 0)) AS actual_arrears
                    FROM nominatif
                    WHERE created BETWEEN :s2_actual AND :e2_actual
                      AND no_rekening IN (" . implode(',', $placeholders) . ")");
                $stmtActual->bindValue(':s2_actual', $s2);
                $stmtActual->bindValue(':e2_actual', $e2);
                foreach ($rekeningChunk as $rekeningIndex => $rekening) {
                    $stmtActual->bindValue($placeholders[$rekeningIndex], $rekening);
                }
                $stmtActual->execute();
                foreach ($stmtActual->fetchAll(PDO::FETCH_ASSOC) as $actualRow) {
                    $actualMap[$actualRow['no_rekening']] = [
                        'os' => (float)($actualRow['actual_os'] ?? 0),
                        'dpd' => (int)($actualRow['actual_dpd'] ?? 0),
                        'kolek' => (string)($actualRow['actual_kolek'] ?? ''),
                        'arrears' => (float)($actualRow['actual_arrears'] ?? 0)
                    ];
                }
            }

            $rowsByArea = [];
            foreach ($targetRows as $targetRow) {
                $areaCode = $targetRow['kode_area'] ?: '-';
                if (!isset($rowsByArea[$areaCode])) {
                    $rowsByArea[$areaCode] = [
                        'kode_area' => $areaCode,
                        'nama_area' => $targetRow['nama_area'] ?: $areaCode,
                        'target_noa' => 0, 'target_os' => 0,
                        'lancar_noa' => 0, 'lancar_os' => 0,
                        'macet_noa' => 0, 'macet_os' => 0,
                        'lunas_noa' => 0, 'lunas_os' => 0,
                        'angsuran' => 0, 'total_bayar' => 0, 'persen' => 0
                    ];
                }
                $targetOs = (float)($targetRow['target_os'] ?? 0);
                $actual = $actualMap[$targetRow['no_rekening']] ?? null;
                $actualOs = $actual['os'] ?? 0;
                $actualDpd = $actual['dpd'] ?? 0;
                $actualLancar = $actualDpd === 0 && ($actual['kolek'] ?? '') === 'L' && ($actual['arrears'] ?? 0) <= 0;
                $row =& $rowsByArea[$areaCode];
                $row['target_noa']++;
                $row['target_os'] += $targetOs;
                if ($actual === null || $actualOs <= 0) {
                    $row['lunas_noa']++;
                    $row['lunas_os'] += $targetOs;
                } elseif ($actualLancar) {
                    $row['lancar_noa']++;
                    $row['lancar_os'] += $actualOs;
                } else {
                    $row['macet_noa']++;
                    $row['macet_os'] += $actualOs;
                }
                if ($actualLancar && $actualOs > 0 && $actualOs < $targetOs) {
                    $row['angsuran'] += $targetOs - $actualOs;
                }
                unset($row);
            }
            $rows = array_values($rowsByArea);
            usort($rows, static fn($a, $b) => strcmp((string)$a['kode_area'], (string)$b['kode_area']));
            $total = ['kode_area'=>'TOTAL','nama_area'=>'TOTAL','target_noa'=>0,'target_os'=>0,'lancar_noa'=>0,'lancar_os'=>0,'macet_noa'=>0,'macet_os'=>0,'lunas_noa'=>0,'lunas_os'=>0,'angsuran'=>0,'total_bayar'=>0,'persen'=>0];
            foreach ($rows as &$r) {
                foreach (['target_noa','lancar_noa','macet_noa','lunas_noa'] as $k) $r[$k] = (int)($r[$k] ?? 0);
                foreach (['target_os','lancar_os','macet_os','lunas_os','angsuran'] as $k) $r[$k] = (float)($r[$k] ?? 0);
                $r['total_bayar'] = $r['lunas_os'] + $r['angsuran'];
                $r['persen'] = $r['target_os'] > 0 ? round(($r['total_bayar'] / $r['target_os']) * 100, 2) : 0;
                foreach ($total as $k => $v) if (is_numeric($v) && isset($r[$k])) $total[$k] += $r[$k];
            }
            unset($r);
            $total['total_bayar'] = $total['lunas_os'] + $total['angsuran'];
            $total['persen'] = $total['target_os'] > 0 ? round(($total['total_bayar'] / $total['target_os']) * 100, 2) : 0;

            $this->send(200, "Rekap Area RR", ['summary' => $total, 'data' => $rows]);
        } catch (Exception $e) {
            $this->send(500, "Error Rekap Area RR: " . $e->getMessage());
        }
    }

    public function getRepaymentRateCollectionArea($input = null) {
        set_time_limit(300); ini_set('memory_limit', '1024M');

        try {
            $b = is_array($input) ? $input : [];
            $closing = $b['closing_date'] ?? null;
            $harian  = $b['harian_date'] ?? null;
            $kc      = !empty($b['kode_kantor']) ? str_pad($b['kode_kantor'], 3, '0', STR_PAD_LEFT) : null;
            $korwil  = !empty($b['korwil']) ? strtoupper($b['korwil']) : null;
            $kankas  = !empty($b['kode_kankas']) ? $b['kode_kankas'] : null;
            $ao      = !empty($b['kode_ao']) ? $b['kode_ao'] : null;
            $dpdBucket = $b['dpd_bucket'] ?? 'dpd0';
            $include127 = filter_var($b['include_127'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $whereProduk = !$include127 ? $this->getKppExclusionWhere('t1') : "";
            $saldoCol = $this->getSaldoColumn($b, 'saldo_bank');

            if (!$closing || !$harian) return $this->send(400, "Tanggal wajib diisi.");

            $reportCacheKey = 'rekap_rr_collection_area|' . json_encode([
                'closing' => $closing, 'harian' => $harian, 'kantor' => $kc,
                'korwil' => $korwil, 'kankas' => $kankas, 'ao' => $ao,
                'dpd' => $dpdBucket, 'include_127' => $include127, 'saldo' => $saldoCol,
            ]);
            $cachedReport = $this->getReportCache(
                $reportCacheKey,
                filter_var($b['refresh'] ?? false, FILTER_VALIDATE_BOOLEAN)
            );
            if ($cachedReport !== null) $this->send(200, "Rekap Collection RR (cache)", $cachedReport);

            [$s1, $e1] = $this->getDayRange($closing);
            [$s2, $e2] = $this->getDayRange($harian);
            $txStart = date('Y-m-01 00:00:00', strtotime($harian));
            $txEnd = date('Y-m-d 23:59:59', strtotime($harian));
            $komitStart = date('Y-m-01 00:00:00', strtotime($harian));
            $komitEnd = date('Y-m-d 23:59:59', strtotime($harian));
            $whereDpd = $this->getDpdWhere('t1.hari_menunggak', $dpdBucket);

            $kw_start = null; $kw_end = null;
            if ($korwil) {
                switch ($korwil) {
                    case 'SEMARANG':   $kw_start = '001'; $kw_end = '007'; break;
                    case 'SOLO':       $kw_start = '008'; $kw_end = '014'; break;
                    case 'BANYUMAS':   $kw_start = '015'; $kw_end = '021'; break;
                    case 'PEKALONGAN': $kw_start = '022'; $kw_end = '028'; break;
                }
            }

            $groupCode = ($kc && $kc !== '000') ? 't1.kode_group1' : 't1.kode_cabang';
            $groupName = ($kc && $kc !== '000') ? 't1.kode_group1' : 't1.kode_cabang';

            $sqlTarget = "SELECT
                              $groupCode AS kode_area,
                              $groupName AS nama_area,
                              t1.no_rekening,
                              t1.{$saldoCol} AS os_m1
                          FROM nominatif t1
                          WHERE t1.created BETWEEN :s1 AND :e1
                            AND t1.kolektibilitas = 'L'
                            AND COALESCE(t1.{$saldoCol}, 0) > 0
                            $whereDpd
                            $whereProduk";
            if ($kc && $kc !== '000') $sqlTarget .= " AND t1.kode_cabang = :kc";
            elseif ($korwil && $kw_start && $kw_end) $sqlTarget .= " AND t1.kode_cabang BETWEEN :kw_start AND :kw_end";
            if ($kankas) $sqlTarget .= " AND t1.kode_group1 = :kankas";
            if ($ao) $sqlTarget .= " AND " . $this->getAoFilterExistsSql('t1', 'ao_collection');
            $timingStart = microtime(true);
            $timing = [];

            $stmtTarget = $this->pdo->prepare($sqlTarget);
            $stmtTarget->bindValue(':s1', $s1);
            $stmtTarget->bindValue(':e1', $e1);
            if ($kc && $kc !== '000') $stmtTarget->bindValue(':kc', $kc);
            elseif ($korwil && $kw_start && $kw_end) {
                $stmtTarget->bindValue(':kw_start', $kw_start);
                $stmtTarget->bindValue(':kw_end', $kw_end);
            }
            if ($kankas) $stmtTarget->bindValue(':kankas', $kankas);
            if ($ao) $this->bindAoFilter($stmtTarget, $ao, 'ao_collection');
            $stmtTarget->execute();
            $targetRows = $stmtTarget->fetchAll(PDO::FETCH_ASSOC);
            $areaNameMap = [];
            if ($kc && $kc !== '000') {
                $stmtAreaName = $this->pdo->query("SELECT kode_group1 AS kode_area, deskripsi_group1 AS nama_area FROM kankas");
            } else {
                $stmtAreaName = $this->pdo->query("SELECT kode_kantor AS kode_area, nama_kantor AS nama_area FROM kode_kantor");
            }
            foreach ($stmtAreaName->fetchAll(PDO::FETCH_ASSOC) as $areaNameRow) {
                $areaNameMap[$areaNameRow['kode_area']] = $areaNameRow['nama_area'];
            }
            foreach ($targetRows as &$targetNameRow) {
                $targetCode = $targetNameRow['kode_area'];
                $targetNameRow['nama_area'] = $areaNameMap[$targetCode] ?? $targetCode;
            }
            unset($targetNameRow);
            $timing['target_ms'] = round((microtime(true) - $timingStart) * 1000);

            $rekeningList = [];
            foreach ($targetRows as $targetRow) {
                if (!empty($targetRow['no_rekening'])) $rekeningList[] = $targetRow['no_rekening'];
            }
            $rekeningList = array_values(array_unique($rekeningList));

            $trxMap = [];
            $actualMap = [];
            $komitMap = [];
            $komitFreqMap = [];
            $chunkSize = 1000;

            foreach (array_chunk($rekeningList, $chunkSize) as $chunkIndex => $rekeningChunk) {
                $placeholders = [];
                foreach ($rekeningChunk as $rekeningIndex => $rekening) {
                    $placeholders[] = ':actual_rek_' . $chunkIndex . '_' . $rekeningIndex;
                }
                $stmtActualAll = $this->pdo->prepare("SELECT no_rekening, {$saldoCol} AS baki_debet
                    FROM nominatif
                    WHERE created BETWEEN :s2_actual AND :e2_actual
                      AND no_rekening IN (" . implode(',', $placeholders) . ")");
                $stmtActualAll->bindValue(':s2_actual', $s2);
                $stmtActualAll->bindValue(':e2_actual', $e2);
                foreach ($rekeningChunk as $rekeningIndex => $rekening) {
                    $stmtActualAll->bindValue($placeholders[$rekeningIndex], $rekening);
                }
                $stmtActualAll->execute();
                foreach ($stmtActualAll->fetchAll(PDO::FETCH_ASSOC) as $actualRow) {
                    $actualMap[$actualRow['no_rekening']] = (float)($actualRow['baki_debet'] ?? 0);
                }
            }

            $commitmentStarted = microtime(true);
            foreach (array_chunk($rekeningList, $chunkSize) as $chunkIndex => $rekeningChunk) {
                $placeholders = [];
                foreach ($rekeningChunk as $rekeningIndex => $rekening) {
                    $placeholders[] = ':commit_rek_' . $chunkIndex . '_' . $rekeningIndex;
                }
                $stmtCommitment = $this->pdo->prepare("SELECT activity.rekening,
                           activity.frekuensi_monitoring,
                           COALESCE(SUM(COALESCE(rk.nom_pok, 0) + COALESCE(rk.nom_bung, 0)), 0) AS nominal_janji
                    FROM (
                        SELECT rekening, COUNT(1) AS frekuensi_monitoring, MAX(tanggal) AS latest_created
                        FROM report_komitmen
                        WHERE tanggal BETWEEN :commit_start AND :commit_end
                          AND rekening IN (" . implode(',', $placeholders) . ")
                        GROUP BY rekening
                    ) activity
                    LEFT JOIN report_komitmen rk
                      ON rk.rekening = activity.rekening
                     AND rk.tanggal = activity.latest_created
                    GROUP BY activity.rekening, activity.frekuensi_monitoring");
                $stmtCommitment->bindValue(':commit_start', $komitStart);
                $stmtCommitment->bindValue(':commit_end', $komitEnd);
                foreach ($rekeningChunk as $rekeningIndex => $rekening) {
                    $stmtCommitment->bindValue($placeholders[$rekeningIndex], $rekening);
                }
                $stmtCommitment->execute();
                foreach ($stmtCommitment->fetchAll(PDO::FETCH_ASSOC) as $komitRow) {
                    $komitFreqMap[$komitRow['rekening']] = (int)($komitRow['frekuensi_monitoring'] ?? 0);
                    $komitMap[$komitRow['rekening']] = (float)($komitRow['nominal_janji'] ?? 0);
                }
            }
            $timing['komit_lookup_ms'] = round((microtime(true) - $commitmentStarted) * 1000);

            $rowsByArea = [];
            foreach ($targetRows as $targetRow) {
                $rek = $targetRow['no_rekening'];
                $areaCode = $targetRow['kode_area'] ?: '-';
                $areaName = $targetRow['nama_area'] ?: $areaCode;
                if (!isset($rowsByArea[$areaCode])) {
                    $rowsByArea[$areaCode] = [
                        'kode_area' => $areaCode, 'nama_area' => $areaName,
                        'target_noa' => 0, 'call_noa' => 0, 'call_frekuensi' => 0,
                        'nc_noa' => 0, 'nc_os' => 0, 'nc_bayar' => 0,
                        'ptp_noa' => 0, 'ptp_os' => 0, 'ptp_bayar' => 0,
                        'po_noa' => 0, 'po_os' => 0, 'po_bayar' => 0,
                        'call_percent' => 0
                    ];
                }

                $osM1 = (float)($targetRow['os_m1'] ?? 0);
                if (!array_key_exists($rek, $actualMap) || $actualMap[$rek] <= 0) {
                    $pembayaran = $osM1;
                } elseif ($osM1 > $actualMap[$rek]) {
                    $pembayaran = $osM1 - $actualMap[$rek];
                } else {
                    $pembayaran = 0;
                }
                $nominalJanji = (float)($komitMap[$rek] ?? 0);
                $frekuensi = (int)($komitFreqMap[$rek] ?? 0);

                if ($nominalJanji <= 0 && $pembayaran <= 0) $status = 'NC';
                elseif ($nominalJanji <= 0 && $pembayaran > 0) $status = 'PO';
                elseif ($nominalJanji > 0 && $pembayaran <= 0) $status = 'PTP';
                elseif ($pembayaran >= ($nominalJanji * 0.8)) $status = 'PO';
                else $status = 'PTP';

                $row =& $rowsByArea[$areaCode];
                $row['target_noa']++;
                if ($frekuensi > 0) $row['call_noa']++;
                $row['call_frekuensi'] += $frekuensi;
                $prefix = strtolower($status);
                $row[$prefix . '_noa']++;
                $row[$prefix . '_os'] += $osM1;
                $row[$prefix . '_bayar'] += $pembayaran;
                unset($row);
            }

            $rows = array_values($rowsByArea);
            usort($rows, static function ($left, $right) {
                return strcmp((string)($left['kode_area'] ?? ''), (string)($right['kode_area'] ?? ''));
            });
            $total = ['kode_area'=>'TOTAL','nama_area'=>'TOTAL','target_noa'=>0,'call_noa'=>0,'call_frekuensi'=>0,'nc_noa'=>0,'nc_os'=>0,'nc_bayar'=>0,'ptp_noa'=>0,'ptp_os'=>0,'ptp_bayar'=>0,'po_noa'=>0,'po_os'=>0,'po_bayar'=>0,'call_percent'=>0];
            foreach ($rows as &$r) {
                foreach (['target_noa','call_noa','call_frekuensi','nc_noa','ptp_noa','po_noa'] as $k) $r[$k] = (int)($r[$k] ?? 0);
                foreach (['nc_os','nc_bayar','ptp_os','ptp_bayar','po_os','po_bayar'] as $k) $r[$k] = (float)($r[$k] ?? 0);
                $r['call_percent'] = $r['target_noa'] > 0 ? round(($r['call_noa'] / $r['target_noa']) * 100, 2) : 0;
                foreach ($total as $k => $v) if (isset($r[$k]) && is_numeric($v)) $total[$k] += $r[$k];
            }
            unset($r);
            $total['call_percent'] = $total['target_noa'] > 0 ? round(($total['call_noa'] / $total['target_noa']) * 100, 2) : 0;
            $timing['total_ms'] = round((microtime(true) - $timingStart) * 1000);

            $response = ['summary' => $total, 'data' => $rows, 'meta' => ['timing' => $timing]];
            $this->putReportCache($reportCacheKey, $response);
            $this->send(200, "Rekap Collection RR", $response);
        } catch (Exception $e) {
            $this->send(500, "Error Rekap Collection RR: " . $e->getMessage());
        }
    }

    public function getDetailRepaymentRate($input = null) {
        $b = is_array($input) ? $input : [];
        $closing = $b['closing_date'] ?? null;
        $harian  = $b['harian_date'] ?? null;
        $kc      = !empty($b['kode_kantor']) ? str_pad($b['kode_kantor'], 3, '0', STR_PAD_LEFT) : null;
        $korwil  = !empty($b['korwil']) ? strtoupper($b['korwil']) : null;
        $kankas  = $b['kode_kankas'] ?? null; 
        $ao      = isset($b['kode_ao']) && trim((string)$b['kode_ao']) !== '' ? trim((string)$b['kode_ao']) : null;
        $search  = trim($b['search'] ?? '');
        $dpdBucket = $b['dpd_bucket'] ?? 'dpd0'; // dpd0, dpd1-30, all
        $statusBayar = strtolower(trim((string)($b['status_bayar'] ?? 'all')));
        $statusTunggakan = strtolower(trim((string)($b['status_tunggakan'] ?? 'all')));
        $statusPembayaran = strtoupper(trim((string)($b['status_pembayaran'] ?? 'ALL')));
        if (!in_array($statusBayar, ['all', 'sudah_bayar', 'belum_bayar'], true)) $statusBayar = 'all';
        if (!in_array($statusTunggakan, ['all', 'nol', 'lebih'], true)) $statusTunggakan = 'all';
        if (!in_array($statusPembayaran, ['ALL', 'OTP', 'TELAT', 'TUNGGAKAN', 'BELUM_JATUH_TEMPO', 'BELUM_BAYAR'], true)) $statusPembayaran = 'ALL';
        
        $tglTagih = $b['tgl_tagih'] ?? 'ALL'; 
        $status  = strtoupper($b['status'] ?? 'ALL');
        $collectionStatus = strtoupper($b['collection_status'] ?? 'ALL');
        if (!in_array($collectionStatus, ['ALL', 'CALL', 'NC', 'PTP', 'PO'], true)) $collectionStatus = 'ALL';
        $page    = $b['page'] ?? 1;
        $limit   = $b['limit'] ?? 10;
        $offset  = ($page - 1) * $limit;

        // 🔥 Tangkap parameter include_127 dari FE
        $include127 = filter_var($b['include_127'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $whereProduk = !$include127 ? $this->getKppExclusionWhere('t1') : "";
        $saldoCol = $this->getSaldoColumn($b, 'saldo_bank');
        $t1Saldo = "COALESCE(t1.{$saldoCol}, 0)";
        $t2Saldo = "COALESCE(t2.{$saldoCol}, 0)";

        if (!$closing || !$harian) return $this->send(400, "Data kurang lengkap.");

        [$s1, $e1] = $this->getDayRange($closing);
        [$s2, $e2] = $this->getDayRange($harian);
        $txCurStart = date('Y-m-01 00:00:00', strtotime($harian));
        $txCurEnd = date('Y-m-d 23:59:59', strtotime($harian));
        $txPrevStart = date('Y-m-01 00:00:00', strtotime($harian . ' -1 month'));
        $txPrevEnd = date('Y-m-t 23:59:59', strtotime($harian . ' -1 month'));
        $komitStart = date('Y-m-01 00:00:00', strtotime($harian));
        $komitEnd = date('Y-m-d 23:59:59', strtotime($harian));
        $kw_start = null; $kw_end = null;
        $bindTxParams = function($stmt, $withKomit = true) use ($txCurStart, $txCurEnd, $txPrevStart, $txPrevEnd, $komitStart, $komitEnd) {
            $stmt->bindValue(':tx_cur_start_sum', $txCurStart);
            $stmt->bindValue(':tx_cur_end_sum', $txCurEnd);
            $stmt->bindValue(':tx_cur_start_max', $txCurStart);
            $stmt->bindValue(':tx_cur_end_max', $txCurEnd);
            $stmt->bindValue(':tx_prev_start_sum', $txPrevStart);
            $stmt->bindValue(':tx_prev_end_sum', $txPrevEnd);
            $stmt->bindValue(':tx_prev_start_max', $txPrevStart);
            $stmt->bindValue(':tx_prev_end_max', $txPrevEnd);
            $stmt->bindValue(':tx_range_start', $txPrevStart);
            $stmt->bindValue(':tx_range_end', $txCurEnd);
            if ($withKomit) {
                $stmt->bindValue(':komit_start', $komitStart);
                $stmt->bindValue(':komit_end', $komitEnd);
            }
        };

        // 🔥 Filter DPD Bucket di M-1
        $whereDpd = $this->getDpdWhere('t1.hari_menunggak', $dpdBucket);

        // 🔥 Korwil mapping
        if ($korwil) {
            switch ($korwil) {
                case 'SEMARANG':   $kw_start = '001'; $kw_end = '007'; break;
                case 'SOLO':       $kw_start = '008'; $kw_end = '014'; break;
                case 'BANYUMAS':   $kw_start = '015'; $kw_end = '021'; break;
                case 'PEKALONGAN': $kw_start = '022'; $kw_end = '028'; break;
            }
        }

        $detailDueDays = strtoupper((string)$tglTagih) === 'ALL'
            ? range(1, 31)
            : $this->getDueDaysForRequest($harian, $tglTagih);
        $daysStr = implode(',', $detailDueDays);
        $detailMonth = (int)date('n', strtotime($harian));
        $detailYear = (int)date('Y', strtotime($harian));
        $detailDayMapParts = [];
        for ($day = 1; $day <= 31; $day++) {
            $detailDayMapParts[] = "WHEN {$day} THEN " . $this->getMappedDay($day, $detailMonth, $detailYear);
        }
        $detailDayMapCase = "CASE DAY(t1.tgl_jatuh_tempo) " . implode(' ', $detailDayMapParts) . " ELSE DAY(t1.tgl_jatuh_tempo) END";

        $isOtpDueStatusFast = in_array($status, ['LANCAR_SESUAI', 'LANCAR_LEWAT'], true)
            && $statusBayar === 'all'
            && $statusTunggakan === 'all'
            && $statusPembayaran === 'ALL';
        $isOtpPaymentFilterFast = $status === 'ALL'
            && $statusBayar === 'all'
            && $statusTunggakan === 'all'
            && $statusPembayaran === 'OTP';
        if (($status === 'ALL' && strtoupper((string)$tglTagih) === 'ALL') || $isOtpDueStatusFast || $isOtpPaymentFilterFast) {
            $sqlFastTarget = "SELECT
                                  t1.no_rekening,
                                  t1.nama_nasabah,
                                  t1.kode_produk,
                                  t1.alamat,
                                  t1.hp AS no_hp,
                                  t1.kode_group1 AS kode_kankas,
                                  t1.kode_group2 AS kode_ao,
                                  t1.kode_cabang AS kode_kantor,
                                  t1.norek_tabungan,
                                  t1.tgl_jatuh_tempo,
                                  t1.jml_pinjaman,
                                  t1.jml_angsuran,
                                  t1.suku_bunga_per_tahun,
                                  t1.type_kredit,
                                  t1.tgl_realisasi,
                                  t1.{$saldoCol} AS os_m1
                              FROM nominatif t1
                              WHERE t1.created BETWEEN :s1_fast_detail AND :e1_fast_detail
                                AND t1.kolektibilitas = 'L'
                                AND {$t1Saldo} > 0
                                $whereDpd
                                AND DAY(t1.tgl_jatuh_tempo) IN ($daysStr)
                                $whereProduk";
            if ($kc && $kc !== '000') $sqlFastTarget .= " AND t1.kode_cabang = :kc_fast_detail";
            elseif ($korwil && $kw_start && $kw_end) $sqlFastTarget .= " AND t1.kode_cabang BETWEEN :kw_start_fast_detail AND :kw_end_fast_detail";
            if ($kankas) $sqlFastTarget .= " AND t1.kode_group1 = :kankas_fast_detail";
            if ($ao) $sqlFastTarget .= " AND " . $this->getAoFilterExistsSql('t1', 'ao_fast_detail');
            if ($search !== '') $sqlFastTarget .= " AND (t1.no_rekening LIKE :search_fast_detail OR t1.nama_nasabah LIKE :search2_fast_detail OR t1.hp LIKE :search3_fast_detail)";
            $sqlFastTarget .= " ORDER BY {$t1Saldo} DESC";

            $needsPostFilterFast = $statusBayar !== 'all' || $statusTunggakan !== 'all' || $statusPembayaran !== 'ALL';
            $isPrePagedFast = $status === 'ALL' && $collectionStatus === 'ALL' && !$needsPostFilterFast;
            $totalFastPre = null;
            $bindFastTarget = function($stmt) use ($s1, $e1, $kc, $korwil, $kw_start, $kw_end, $kankas, $ao, $search) {
                $stmt->bindValue(':s1_fast_detail', $s1);
                $stmt->bindValue(':e1_fast_detail', $e1);
                if ($kc && $kc !== '000') $stmt->bindValue(':kc_fast_detail', $kc);
                elseif ($korwil && $kw_start && $kw_end) {
                    $stmt->bindValue(':kw_start_fast_detail', $kw_start);
                    $stmt->bindValue(':kw_end_fast_detail', $kw_end);
                }
                if ($kankas) $stmt->bindValue(':kankas_fast_detail', $kankas);
                if ($ao) $this->bindAoFilter($stmt, $ao, 'ao_fast_detail');
                if ($search !== '') {
                    $stmt->bindValue(':search_fast_detail', "%$search%");
                    $stmt->bindValue(':search2_fast_detail', "%$search%");
                    $stmt->bindValue(':search3_fast_detail', "%$search%");
                }
            };

            if ($isPrePagedFast) {
                $sqlFastCount = preg_replace('/SELECT\s+.*?\s+FROM nominatif t1/s', 'SELECT COUNT(1) FROM nominatif t1', $sqlFastTarget, 1);
                $sqlFastCount = preg_replace('/\s+ORDER BY.*$/s', '', $sqlFastCount);
                $stmtFastCount = $this->pdo->prepare($sqlFastCount);
                $bindFastTarget($stmtFastCount);
                $stmtFastCount->execute();
                $totalFastPre = (int)$stmtFastCount->fetchColumn();
                $sqlFastTarget .= " LIMIT :limit_fast_detail OFFSET :offset_fast_detail";
            }

            $stmtFastTarget = $this->pdo->prepare($sqlFastTarget);
            $bindFastTarget($stmtFastTarget);
            if ($isPrePagedFast) {
                $stmtFastTarget->bindValue(':limit_fast_detail', $limit, PDO::PARAM_INT);
                $stmtFastTarget->bindValue(':offset_fast_detail', $offset, PDO::PARAM_INT);
            }
            $stmtFastTarget->execute();
            $targetRowsFast = $stmtFastTarget->fetchAll(PDO::FETCH_ASSOC);

            $actualMap = [];
            if ($isPrePagedFast) {
                $pageLookupReks = array_values(array_filter(array_column($targetRowsFast, 'no_rekening')));
                if (!empty($pageLookupReks)) {
                    $actualPh = [];
                    $actualParams = [':s2_fast_detail' => $s2, ':e2_fast_detail' => $e2];
                    foreach ($pageLookupReks as $idx => $rek) {
                        $key = ':actual_rek_fast_detail_' . $idx;
                        $actualPh[] = $key;
                        $actualParams[$key] = $rek;
                    }
                    $stmtActualFast = $this->pdo->prepare("SELECT no_rekening, norek_tabungan, {$saldoCol} AS saldo_terpilih, hari_menunggak, tunggakan_pokok, tunggakan_bunga,
                            tgl_jatuh_tempo, jml_pinjaman, jml_angsuran, suku_bunga_per_tahun, type_kredit, tgl_realisasi,
                            UPPER(TRIM(COALESCE(kolektibilitas, ''))) AS kolek_actual
                        FROM nominatif
                        WHERE no_rekening IN (" . implode(',', $actualPh) . ")
                          AND created BETWEEN :s2_fast_detail AND :e2_fast_detail");
                    foreach ($actualParams as $key => $value) $stmtActualFast->bindValue($key, $value);
                    $stmtActualFast->execute();
                    foreach ($stmtActualFast->fetchAll(PDO::FETCH_ASSOC) as $actualRow) {
                        $actualMap[$actualRow['no_rekening']] = $actualRow;
                    }
                }
            } else {
                $candidateReks = array_values(array_unique(array_filter(array_column($targetRowsFast, 'no_rekening'))));
                foreach (array_chunk($candidateReks, 1000) as $chunkIndex => $candidateChunk) {
                    $actualPh = [];
                    $actualParams = [':s2_fast_detail_' . $chunkIndex => $s2, ':e2_fast_detail_' . $chunkIndex => $e2];
                    foreach ($candidateChunk as $candidateIndex => $rek) {
                        $key = ':actual_candidate_fast_detail_' . $chunkIndex . '_' . $candidateIndex;
                        $actualPh[] = $key;
                        $actualParams[$key] = $rek;
                    }
                    if (!$actualPh) continue;
                    $stmtActualFast = $this->pdo->prepare("SELECT no_rekening, norek_tabungan, {$saldoCol} AS saldo_terpilih, hari_menunggak, tunggakan_pokok, tunggakan_bunga,
                            tgl_jatuh_tempo, jml_pinjaman, jml_angsuran, suku_bunga_per_tahun, type_kredit, tgl_realisasi,
                            UPPER(TRIM(COALESCE(kolektibilitas, ''))) AS kolek_actual
                        FROM nominatif
                        WHERE created BETWEEN :s2_fast_detail_{$chunkIndex} AND :e2_fast_detail_{$chunkIndex}
                          AND no_rekening IN (" . implode(',', $actualPh) . ")");
                    foreach ($actualParams as $key => $value) $stmtActualFast->bindValue($key, $value);
                    $stmtActualFast->execute();
                    foreach ($stmtActualFast->fetchAll(PDO::FETCH_ASSOC) as $actualRow) {
                        $actualMap[$actualRow['no_rekening']] = $actualRow;
                    }
                }
            }

            $needsOtpPaymentDataFast = $isOtpDueStatusFast || $statusPembayaran === 'OTP';
            $dailyPaymentsFast = [];
            if ($needsOtpPaymentDataFast) {
                $candidateReks = array_values(array_unique(array_filter(array_column($targetRowsFast, 'no_rekening'))));
                foreach (array_chunk($candidateReks, 1000) as $chunkIndex => $candidateChunk) {
                    $paymentPh = [];
                    $paymentParams = [
                        ':tx_start_otp_fast_' . $chunkIndex => $txCurStart,
                        ':tx_end_otp_fast_' . $chunkIndex => $txCurEnd,
                    ];
                    foreach ($candidateChunk as $candidateIndex => $rek) {
                        $key = ':otp_rek_fast_detail_' . $chunkIndex . '_' . $candidateIndex;
                        $paymentPh[] = $key;
                        $paymentParams[$key] = $rek;
                    }
                    if (!$paymentPh) continue;
                    $stmtOtpPayments = $this->pdo->prepare("SELECT no_rekening, DATE(tgl_trans) AS paid_date,
                            SUM(COALESCE(angsuran_pokok, 0) + COALESCE(angsuran_bunga, 0) - COALESCE(diskon_bunga, 0)) AS paid_amount
                        FROM transaksi_kredit
                        WHERE tgl_trans BETWEEN :tx_start_otp_fast_{$chunkIndex} AND :tx_end_otp_fast_{$chunkIndex}
                          AND no_rekening IN (" . implode(',', $paymentPh) . ")
                        GROUP BY no_rekening, DATE(tgl_trans)");
                    foreach ($paymentParams as $key => $value) $stmtOtpPayments->bindValue($key, $value);
                    $stmtOtpPayments->execute();
                    foreach ($stmtOtpPayments->fetchAll(PDO::FETCH_ASSOC) as $paymentRow) {
                        $dailyPaymentsFast[(string)$paymentRow['no_rekening']][] = [
                            'paid_date' => (string)$paymentRow['paid_date'],
                            'paid_amount' => (float)($paymentRow['paid_amount'] ?? 0),
                        ];
                    }
                }
            }

            $komitMap = [];
            // The fast path already paginates when no collection post-filter is active, so hydrate only visible accounts.
            $scopeKomitToCandidates = $isOtpDueStatusFast || $isOtpPaymentFilterFast;
            $pageKomitReks = ($isPrePagedFast || $scopeKomitToCandidates)
                ? array_values(array_unique(array_filter(array_column($targetRowsFast, 'no_rekening'))))
                : [];
            if (!$isPrePagedFast || $pageKomitReks) {
                $komitRekChunks = $pageKomitReks ? array_chunk($pageKomitReks, 500) : [null];
                foreach ($komitRekChunks as $scopeIndex => $komitReks) {
                    $latestRekPh = [];
                    $outerRekPh = [];
                    $komitParams = [
                        ':komit_start_fast_detail' => $komitStart,
                        ':komit_end_fast_detail' => $komitEnd,
                    ];
                    if ($komitReks) {
                        foreach ($komitReks as $idx => $rek) {
                            $latestKey = ':komit_latest_rek_fast_detail_' . $scopeIndex . '_' . $idx;
                            $outerKey = ':komit_outer_rek_fast_detail_' . $scopeIndex . '_' . $idx;
                            $latestRekPh[] = $latestKey;
                            $outerRekPh[] = $outerKey;
                            $komitParams[$latestKey] = $rek;
                            $komitParams[$outerKey] = $rek;
                        }
                    }
                    $latestScope = $latestRekPh ? ' AND rekening IN (' . implode(',', $latestRekPh) . ')' : '';
                    $outerScope = $outerRekPh ? 'WHERE rk.rekening IN (' . implode(',', $outerRekPh) . ')' : '';
                    $stmtKomitFast = $this->pdo->prepare("SELECT rk.rekening,
                               SUM(COALESCE(rk.nom_pok, 0)) AS nominal_pokok,
                               SUM(COALESCE(rk.nom_bung, 0)) AS nominal_bunga,
                               SUM(COALESCE(rk.nom_pok, 0) + COALESCE(rk.nom_bung, 0)) AS nominal_janji,
                               COUNT(1) AS frekuensi_monitoring,
                               MAX(rk.tgl_komit) AS tgl_komitmen,
                               MAX(rk.tanggal) AS created,
                               MAX(rk.kendala) AS keterangan
                        FROM report_komitmen rk
                        JOIN (
                            SELECT rekening, MAX(tanggal) AS latest_created
                            FROM report_komitmen
                            WHERE tanggal BETWEEN :komit_start_fast_detail AND :komit_end_fast_detail
                              $latestScope
                            GROUP BY rekening
                        ) latest ON latest.rekening = rk.rekening AND latest.latest_created = rk.tanggal
                        $outerScope
                        GROUP BY rk.rekening");
                    foreach ($komitParams as $key => $value) $stmtKomitFast->bindValue($key, $value);
                    $stmtKomitFast->execute();
                    foreach ($stmtKomitFast->fetchAll(PDO::FETCH_ASSOC) as $komitRow) {
                        $komitMap[$komitRow['rekening']] = $komitRow;
                    }
                }
            }

            $filteredFast = [];
            foreach ($targetRowsFast as $rowFast) {
                $rek = $rowFast['no_rekening'];
                $actual = $actualMap[$rek] ?? null;
                if ($isOtpDueStatusFast) {
                    $otpStatus = $this->getOtpDuePaymentStatus(
                        $rowFast,
                        (string)$harian,
                        $rowFast['tgl_jatuh_tempo'] ?? null,
                        $dailyPaymentsFast[$rek] ?? [],
                        $actual ?? []
                    );
                    if ($otpStatus['status'] !== ($status === 'LANCAR_SESUAI' ? 'sesuai' : 'lewat')) continue;
                    $rowFast['_otp_due_status'] = $otpStatus['status'];
                } elseif ($statusPembayaran === 'OTP') {
                    $otpStatus = $this->getOtpDuePaymentStatus(
                        $rowFast,
                        (string)$harian,
                        $rowFast['tgl_jatuh_tempo'] ?? null,
                        $dailyPaymentsFast[$rek] ?? [],
                        $actual ?? []
                    );
                    if ($otpStatus['status'] !== 'sesuai') continue;
                    $rowFast['_otp_due_status'] = $otpStatus['status'];
                }
                $osM1 = (float)($rowFast['os_m1'] ?? 0);
                $osCur = $actual ? (float)($actual['saldo_terpilih'] ?? 0) : 0;
                $pembayaran = (!$actual || $osCur <= 0) ? $osM1 : max(0, $osM1 - $osCur);
                $komit = $komitMap[$rek] ?? [];
                $nominalJanji = (float)($komit['nominal_janji'] ?? 0);

                if ($nominalJanji <= 0 && $pembayaran <= 0) $rowCollectionStatus = 'NC';
                elseif ($nominalJanji <= 0 && $pembayaran > 0) $rowCollectionStatus = 'PO';
                elseif ($nominalJanji > 0 && $pembayaran <= 0) $rowCollectionStatus = 'PTP';
                elseif ($pembayaran >= ($nominalJanji * 0.8)) $rowCollectionStatus = 'PO';
                else $rowCollectionStatus = 'PTP';

                if ($collectionStatus === 'CALL' && empty($komitMap[$rek])) continue;
                if (!in_array($collectionStatus, ['ALL', 'CALL'], true) && $rowCollectionStatus !== $collectionStatus) continue;

                $rowFast['_collection_status'] = $rowCollectionStatus;
                $filteredFast[] = $rowFast;
            }

            $totalFast = $isPrePagedFast ? (int)$totalFastPre : count($filteredFast);
            $pageRows = $isPrePagedFast ? $filteredFast : array_slice($filteredFast, $offset, $limit);
            $pageReks = array_values(array_filter(array_column($pageRows, 'no_rekening')));
            $trxMap = [];
            $tabunganMap = [];
            $aoIdentityByOffice = [];
            $kankasMap = [];

            foreach ($pageRows as $pageRow) {
                $officeCode = trim((string)($pageRow['kode_kantor'] ?? ''));
                if ($officeCode !== '' && !isset($aoIdentityByOffice[$officeCode])) {
                    $aoIdentityByOffice[$officeCode] = $this->getAoIdentityMapForOffice($officeCode);
                }
            }
            $kankasCodes = array_values(array_unique(array_filter(array_column($pageRows, 'kode_kankas'))));
            if ($kankasCodes) {
                $kankasPh = [];
                $kankasParams = [];
                foreach ($kankasCodes as $idx => $code) {
                    $key = ':kankas_fast_detail_' . $idx;
                    $kankasPh[] = $key;
                    $kankasParams[$key] = $code;
                }
                $stmtKankasFast = $this->pdo->prepare("SELECT kode_group1, deskripsi_group1 FROM kankas WHERE kode_group1 IN (" . implode(',', $kankasPh) . ")");
                foreach ($kankasParams as $key => $value) $stmtKankasFast->bindValue($key, $value);
                $stmtKankasFast->execute();
                foreach ($stmtKankasFast->fetchAll(PDO::FETCH_ASSOC) as $kankasRow) {
                    $kankasMap[$kankasRow['kode_group1']] = $kankasRow['deskripsi_group1'];
                }
            }

            if (!empty($pageReks)) {
                $ph = [];
                $params = [
                    ':tx_prev_start_fast_detail' => $txPrevStart,
                    ':tx_cur_end_fast_detail' => $txCurEnd,
                    ':tx_cur_start_sum_fast_detail' => $txCurStart,
                    ':tx_cur_end_sum_fast_detail' => $txCurEnd,
                    ':tx_cur_start_max_fast_detail' => $txCurStart,
                    ':tx_cur_end_max_fast_detail' => $txCurEnd,
                    ':tx_prev_start_sum_fast_detail' => $txPrevStart,
                    ':tx_prev_end_sum_fast_detail' => $txPrevEnd,
                    ':tx_prev_start_max_fast_detail' => $txPrevStart,
                    ':tx_prev_end_max_fast_detail' => $txPrevEnd
                ];
                foreach ($pageReks as $idx => $rek) {
                    $key = ':rek_fast_detail_' . $idx;
                    $ph[] = $key;
                    $params[$key] = $rek;
                }
                $stmtTrxFast = $this->pdo->prepare("SELECT no_rekening,
                           SUM(CASE WHEN tgl_trans BETWEEN :tx_cur_start_sum_fast_detail AND :tx_cur_end_sum_fast_detail THEN (COALESCE(angsuran_pokok, 0) + COALESCE(angsuran_bunga, 0) - COALESCE(diskon_bunga, 0)) ELSE 0 END) AS trx_bulan_ini,
                           MAX(CASE WHEN tgl_trans BETWEEN :tx_cur_start_max_fast_detail AND :tx_cur_end_max_fast_detail
                               AND (COALESCE(angsuran_pokok, 0) + COALESCE(angsuran_bunga, 0) - COALESCE(diskon_bunga, 0)) > 0 THEN tgl_trans END) AS tgl_bayar_ini,
                           SUM(CASE WHEN tgl_trans BETWEEN :tx_prev_start_sum_fast_detail AND :tx_prev_end_sum_fast_detail THEN (COALESCE(angsuran_pokok, 0) + COALESCE(angsuran_bunga, 0) - COALESCE(diskon_bunga, 0)) ELSE 0 END) AS trx_bulan_lalu,
                           MAX(CASE WHEN tgl_trans BETWEEN :tx_prev_start_max_fast_detail AND :tx_prev_end_max_fast_detail THEN tgl_trans END) AS tgl_bayar_lalu
                    FROM transaksi_kredit
                    WHERE no_rekening IN (" . implode(',', $ph) . ")
                      AND tgl_trans BETWEEN :tx_prev_start_fast_detail AND :tx_cur_end_fast_detail
                    GROUP BY no_rekening");
                foreach ($params as $key => $value) $stmtTrxFast->bindValue($key, $value);
                $stmtTrxFast->execute();
                foreach ($stmtTrxFast->fetchAll(PDO::FETCH_ASSOC) as $trxRow) {
                    $trxMap[$trxRow['no_rekening']] = $trxRow;
                }

                $tabunganReks = [];
                foreach ($pageRows as $pageRow) {
                    $currentNorek = trim((string)($actualMap[$pageRow['no_rekening']]['norek_tabungan'] ?? ''));
                    $fallbackNorek = trim((string)($pageRow['norek_tabungan'] ?? ''));
                    $tabunganReks[] = $currentNorek !== '' ? $currentNorek : $fallbackNorek;
                }
                $tabunganReks = array_values(array_unique(array_filter($tabunganReks, static function ($rekening): bool {
                    return $rekening !== null && $rekening !== '';
                })));
                if (!empty($tabunganReks)) {
                    $tabPh = [];
                    $tabParams = [];
                    foreach ($tabunganReks as $idx => $tabRek) {
                        $key = ':tab_fast_detail_' . $idx;
                        $tabPh[] = $key;
                        $tabParams[$key] = $tabRek;
                    }
                    $stmtTabFast = $this->pdo->prepare("SELECT no_rekening, saldo_akhir FROM tabungan WHERE no_rekening IN (" . implode(',', $tabPh) . ")");
                    foreach ($tabParams as $key => $value) $stmtTabFast->bindValue($key, $value);
                    $stmtTabFast->execute();
                    foreach ($stmtTabFast->fetchAll(PDO::FETCH_ASSOC) as $tabRow) {
                        $tabunganMap[$tabRow['no_rekening']] = $tabRow['saldo_akhir'] === null
                            ? null
                            : (float)$tabRow['saldo_akhir'];
                    }
                }
            }

            $rows = [];
            foreach ($pageRows as $rowFast) {
                $rek = $rowFast['no_rekening'];
                $actual = $actualMap[$rek] ?? [];
                $komit = $komitMap[$rek] ?? [];
                $trx = $trxMap[$rek] ?? [];
                $osM1 = (float)($rowFast['os_m1'] ?? 0);
                $osCur = (float)($actual['saldo_terpilih'] ?? 0);
                $dpd = (int)($actual['hari_menunggak'] ?? 0);
                $tunggakanPokok = (float)($actual['tunggakan_pokok'] ?? 0);
                $tunggakanBunga = (float)($actual['tunggakan_bunga'] ?? 0);
                $totung = $tunggakanPokok + $tunggakanBunga;
                $kolek = strtoupper(trim((string)($actual['kolek_actual'] ?? '')));
                $tglBayarIni = $trx['tgl_bayar_ini'] ?? null;
                $trxBulanIni = (float)($trx['trx_bulan_ini'] ?? 0);
                $dueDate = $rowFast['tgl_jatuh_tempo'] ?? null;
                $statusInfo = $this->buildPaymentStatus($harian, $dueDate, $tglBayarIni, $trxBulanIni, $dpd, $totung, $kolek);
                if (($rowFast['_otp_due_status'] ?? null) === 'sesuai') {
                    $statusInfo = ['status_code' => 'OTP', 'label' => 'OTP', 'hari_telat' => 0, 'hari_menunggak' => 0];
                }

                if ($statusBayar === 'sudah_bayar' && $trxBulanIni <= 0) continue;
                if ($statusBayar === 'belum_bayar' && $trxBulanIni > 0) continue;
                if ($statusTunggakan === 'nol' && $totung > 0) continue;
                if ($statusTunggakan === 'lebih' && $totung <= 0) continue;
                if ($statusPembayaran !== 'ALL' && $statusInfo['status_code'] !== $statusPembayaran) continue;
                $tabunganNorek = trim((string)($actual['norek_tabungan'] ?? ''));
                if ($tabunganNorek === '') $tabunganNorek = trim((string)($rowFast['norek_tabungan'] ?? ''));
                $tabungan = $tabunganNorek !== '' && array_key_exists($tabunganNorek, $tabunganMap)
                    ? $tabunganMap[$tabunganNorek]
                    : null;

                $rowFast['kankas'] = $kankasMap[$rowFast['kode_kankas']] ?? $rowFast['kode_kankas'];
                $officeCode = trim((string)($rowFast['kode_kantor'] ?? ''));
                $aoIdentity = $aoIdentityByOffice[$officeCode] ?? ['canonical_by_source' => [], 'names_by_canonical' => []];
                $rawAoCode = trim((string)($rowFast['kode_ao'] ?? ''));
                $canonicalAoCode = $aoIdentity['canonical_by_source'][$rawAoCode] ?? $rawAoCode;
                $rowFast['nama_ao'] = $aoIdentity['names_by_canonical'][$canonicalAoCode] ?? 'AO belum terpetakan';
                $rowFast['tabungan'] = $tabungan;
                $rowFast['os_m1'] = $osM1;
                $rowFast['os_curr'] = $osCur;
                $rowFast['dpd_curr'] = $dpd;
                $rowFast['kolek_curr'] = $kolek;
                $rowFast['totung'] = $totung;
                $rowFast['trx_bulan_lalu'] = (float)($trx['trx_bulan_lalu'] ?? 0);
                $rowFast['tgl_bayar_lalu'] = $trx['tgl_bayar_lalu'] ?? null;
                $rowFast['trx_bulan_ini'] = $trxBulanIni;
                $rowFast['tgl_bayar_ini'] = $tglBayarIni;
                $rowFast['status_pembayaran'] = $statusInfo['label'];
                $rowFast['status_pembayaran_code'] = $statusInfo['status_code'];
                $rowFast['hari_telat'] = $statusInfo['hari_telat'];
                $rowFast['hari_menunggak_jt'] = $statusInfo['hari_menunggak'];
                $rowFast['janji_pokok'] = (float)($komit['nominal_pokok'] ?? 0);
                $rowFast['janji_bunga'] = (float)($komit['nominal_bunga'] ?? 0);
                $rowFast['nominal_janji'] = (float)($komit['nominal_janji'] ?? 0);
                $rowFast['frekuensi_monitoring'] = (int)($komit['frekuensi_monitoring'] ?? 0);
                $rowFast['tgl_komitmen'] = $komit['tgl_komitmen'] ?? null;
                $rowFast['komit_created'] = $komit['created'] ?? null;
                $rowFast['komit_keterangan'] = $komit['keterangan'] ?? null;
                $rowFast['collection_status'] = $rowFast['_collection_status'];
                unset($rowFast['_collection_status']);
                $rowFast['status_ket'] = $osCur <= 0 ? 'LUNAS' : (
                    $dpd === 0 && $kolek === 'L'
                    && round((float)($actual['tunggakan_pokok'] ?? 0), 2) === 0.0
                    && round((float)($actual['tunggakan_bunga'] ?? 0), 2) === 0.0
                        ? 'LANCAR'
                        : 'MENUNGGAK'
                );
                $rowFast['bayar_pokok'] = ($osM1 > $osCur) ? ($osM1 - $osCur) : 0;
                $bill = LoanInstallmentHelper::calculateMonthlyBill([
                    'jml_pinjaman' => $actual['jml_pinjaman'] ?? $rowFast['jml_pinjaman'] ?? 0,
                    'jml_angsuran' => $actual['jml_angsuran'] ?? $rowFast['jml_angsuran'] ?? 0,
                    'suku_bunga_per_tahun' => $actual['suku_bunga_per_tahun'] ?? $rowFast['suku_bunga_per_tahun'] ?? 0,
                    'type_kredit' => $actual['type_kredit'] ?? $rowFast['type_kredit'] ?? '',
                    'tgl_realisasi' => $actual['tgl_realisasi'] ?? $rowFast['tgl_realisasi'] ?? '',
                ], (string)$harian);
                $rowFast['kewajiban_angsuran_pokok'] = $bill['pokok'];
                $rowFast['kewajiban_angsuran_bunga'] = $bill['bunga'];
                $rowFast['kewajiban_angsuran'] = $bill['total'];
                $rowFast['tunggakan_pokok'] = (float)($actual['tunggakan_pokok'] ?? 0);
                $rowFast['tunggakan_bunga'] = (float)($actual['tunggakan_bunga'] ?? 0);
                $rowFast['totung'] = $rowFast['tunggakan_pokok'] + $rowFast['tunggakan_bunga'];
                unset($rowFast['_otp_due_status']);
                $rowFast['status_tabungan'] = $tabungan === null
                    ? 'Data tabungan tidak tersedia'
                    : ($tabungan >= $rowFast['totung'] ? 'Saldo cukup' : 'Saldo kurang');
                $rowFast['status_jatuh_tempo_angsuran'] = $this->getInstallmentDueFlag(
                    $harian,
                    $actual['tgl_jatuh_tempo'] ?? $rowFast['tgl_jatuh_tempo'] ?? null
                );
                if (!$this->canViewSavings) unset($rowFast['tabungan']);
                $rows[] = $rowFast;
            }

            $this->send(200, "Detail Data RR", [
                'pagination' => ['current_page' => $page, 'total_records' => (int)$totalFast, 'total_pages' => (int)ceil($totalFast / max(1, $limit))],
                'collection_summary' => null,
                'data' => $rows,
                'meta' => ['mode' => 'fast_detail']
            ]);
        }

        $joinType = "LEFT JOIN";
        $whereStatus = "";
        $lancarCurrentWhere = "COALESCE(t2.hari_menunggak, 0) = 0 AND UPPER(TRIM(COALESCE(t2.kolektibilitas, ''))) = 'L' AND COALESCE(t2.tunggakan_pokok, 0) = 0 AND COALESCE(t2.tunggakan_bunga, 0) = 0";
        $otpDuePassedWhere = "DAY(:harian_otp_due) >= ({$detailDayMapCase})";
        $menunggakCurrentWhere = "(COALESCE(t2.hari_menunggak, 0) > 0 OR UPPER(TRIM(COALESCE(t2.kolektibilitas, ''))) <> 'L' OR COALESCE(t2.tunggakan_pokok, 0) > 0 OR COALESCE(t2.tunggakan_bunga, 0) > 0)";
        $lancarPaidCondition = "trx.trx_bulan_ini > 0 AND trx.tgl_bayar_ini IS NOT NULL";
        if ($status === 'LUNAS') {
            $whereStatus = "AND (t2.no_rekening IS NULL OR {$t2Saldo} <= 0)";
        } elseif ($status === 'LANCAR') {
            $joinType = "JOIN";
            $whereStatus = "AND {$t2Saldo} > 0 AND {$lancarCurrentWhere}";
        } elseif ($status === 'MENUNGGAK') {
            $joinType = "JOIN";
            $whereStatus = "AND {$t2Saldo} > 0 AND {$menunggakCurrentWhere}";
        } elseif ($status === 'ANGSURAN') {
            $joinType = "JOIN";
            $whereStatus = "AND {$t2Saldo} > 0 AND {$lancarCurrentWhere} AND {$t2Saldo} < {$t1Saldo}";
        } elseif ($status === 'SESUAI_TAGIH') {
            $joinType = "JOIN";
            $whereStatus = "AND {$t2Saldo} > 0 AND {$lancarCurrentWhere} AND {$t2Saldo} < {$t1Saldo} AND trx.trx_bulan_ini > 0 AND DAY(trx.tgl_bayar_ini) <= ({$detailDayMapCase})";
        } elseif ($status === 'LEWAT_TAGIH') {
            $joinType = "JOIN";
            $whereStatus = "AND {$t2Saldo} > 0 AND {$lancarCurrentWhere} AND {$t2Saldo} < {$t1Saldo} AND trx.trx_bulan_ini > 0 AND DAY(trx.tgl_bayar_ini) > ({$detailDayMapCase})";
        } elseif ($status === 'LANCAR_SESUAI') {
            $joinType = "JOIN";
            $whereStatus = "AND {$t2Saldo} > 0 AND {$lancarCurrentWhere} AND {$otpDuePassedWhere} AND {$lancarPaidCondition} AND DAY(trx.tgl_bayar_ini) <= ({$detailDayMapCase})";
        } elseif ($status === 'LANCAR_LEWAT') {
            $joinType = "JOIN";
            $whereStatus = "AND {$t2Saldo} > 0 AND {$lancarCurrentWhere} AND {$otpDuePassedWhere} AND {$lancarPaidCondition} AND DAY(trx.tgl_bayar_ini) > ({$detailDayMapCase})";
        } elseif ($status === 'TOTAL_BAYAR') {
            $whereStatus = "AND (t2.no_rekening IS NULL OR {$t2Saldo} <= 0 OR {$t2Saldo} < {$t1Saldo})";
        }

        $collectionCase = "CASE
                            WHEN COALESCE(komit.nominal_janji, 0) <= 0 AND COALESCE(trx.trx_bulan_ini, 0) <= 0 THEN 'NC'
                            WHEN COALESCE(komit.nominal_janji, 0) <= 0 AND COALESCE(trx.trx_bulan_ini, 0) > 0 THEN 'PO'
                            WHEN COALESCE(komit.nominal_janji, 0) > 0 AND COALESCE(trx.trx_bulan_ini, 0) <= 0 THEN 'PTP'
                            WHEN COALESCE(trx.trx_bulan_ini, 0) >= (COALESCE(komit.nominal_janji, 0) * 0.8) THEN 'PO'
                            ELSE 'PTP'
                          END";

        // 🔥 Terapkan $whereProduk ke Base Query
        $baseQuery = "FROM nominatif t1 
                      $joinType nominatif t2 ON t1.no_rekening = t2.no_rekening 
                          AND (t2.created BETWEEN :s2 AND :e2)
                      LEFT JOIN tabungan tb ON COALESCE(NULLIF(TRIM(t2.norek_tabungan), ''), t1.norek_tabungan) = tb.no_rekening
                      LEFT JOIN kankas kn ON t1.kode_group1 = kn.kode_group1
                      LEFT JOIN (
                          SELECT
                              tk.no_rekening,
                              SUM(CASE WHEN tgl_trans BETWEEN :tx_cur_start_sum AND :tx_cur_end_sum THEN (COALESCE(angsuran_pokok, 0) + COALESCE(angsuran_bunga, 0) - COALESCE(diskon_bunga, 0)) ELSE 0 END) AS trx_bulan_ini,
                              MAX(CASE WHEN tgl_trans BETWEEN :tx_cur_start_max AND :tx_cur_end_max
                                  AND (COALESCE(angsuran_pokok, 0) + COALESCE(angsuran_bunga, 0) - COALESCE(diskon_bunga, 0)) > 0 THEN tgl_trans END) AS tgl_bayar_ini,
                              SUM(CASE WHEN tgl_trans BETWEEN :tx_prev_start_sum AND :tx_prev_end_sum THEN (COALESCE(angsuran_pokok, 0) + COALESCE(angsuran_bunga, 0) - COALESCE(diskon_bunga, 0)) ELSE 0 END) AS trx_bulan_lalu,
                              MAX(CASE WHEN tgl_trans BETWEEN :tx_prev_start_max AND :tx_prev_end_max THEN tgl_trans END) AS tgl_bayar_lalu
                          FROM transaksi_kredit tk
                          WHERE tk.tgl_trans BETWEEN :tx_range_start AND :tx_range_end
                          GROUP BY tk.no_rekening
                      ) trx ON t1.no_rekening = trx.no_rekening
                      LEFT JOIN (
                          SELECT
                              rk.rekening,
                              MAX(rk.kode_kantor) AS kode_kantor,
                              SUM(COALESCE(rk.nom_pok, 0)) AS nominal_pokok,
                              SUM(COALESCE(rk.nom_bung, 0)) AS nominal_bunga,
                              SUM(COALESCE(rk.nom_pok, 0) + COALESCE(rk.nom_bung, 0)) AS nominal_janji,
                              COUNT(1) AS frekuensi_monitoring,
                              MAX(rk.tgl_komit) AS tgl_komitmen,
                              MAX(rk.tanggal) AS created,
                              MAX(rk.kendala) AS keterangan
                          FROM report_komitmen rk
                          JOIN (
                              SELECT rekening, MAX(tanggal) AS latest_created
                              FROM report_komitmen
                              WHERE tanggal BETWEEN :komit_start AND :komit_end
                              GROUP BY rekening
                          ) latest ON latest.rekening = rk.rekening AND latest.latest_created = rk.tanggal
                          GROUP BY rk.rekening
                      ) komit ON t1.no_rekening = komit.rekening
                      WHERE (t1.created BETWEEN :s1 AND :e1)
                      AND t1.kolektibilitas = 'L' 
                      AND {$t1Saldo} > 0
                      $whereDpd 
                      AND DAY(t1.tgl_jatuh_tempo) IN ($daysStr)
                      $whereStatus
                      $whereProduk";
        
        if ($kc && $kc !== '000') $baseQuery .= " AND t1.kode_cabang = :kc";
        elseif ($korwil && $kw_start && $kw_end) $baseQuery .= " AND t1.kode_cabang BETWEEN :kw_start AND :kw_end";
        if ($kankas) $baseQuery .= " AND t1.kode_group1 = :kankas"; 
        if ($ao) $baseQuery .= " AND " . $this->getAoFilterExistsSql('t1', 'ao_detail');
        if ($search !== '') $baseQuery .= " AND (t1.no_rekening LIKE :search OR t1.nama_nasabah LIKE :search2 OR t1.hp LIKE :search3)";
        if ($collectionStatus === 'CALL') $baseQuery .= " AND komit.rekening IS NOT NULL";
        elseif ($collectionStatus !== 'ALL') $baseQuery .= " AND ($collectionCase) = :collection_status";
        if ($statusBayar === 'sudah_bayar') $baseQuery .= " AND COALESCE(trx.trx_bulan_ini, 0) > 0";
        elseif ($statusBayar === 'belum_bayar') $baseQuery .= " AND COALESCE(trx.trx_bulan_ini, 0) <= 0";
        if ($statusTunggakan === 'nol') $baseQuery .= " AND COALESCE(t2.tunggakan_pokok, 0) = 0 AND COALESCE(t2.tunggakan_bunga, 0) = 0";
        elseif ($statusTunggakan === 'lebih') $baseQuery .= " AND (COALESCE(t2.tunggakan_pokok, 0) > 0 OR COALESCE(t2.tunggakan_bunga, 0) > 0)";
        if ($statusPembayaran === 'OTP') $baseQuery .= " AND COALESCE(trx.trx_bulan_ini, 0) > 0 AND DAY(trx.tgl_bayar_ini) <= ({$detailDayMapCase}) AND DAY(:harian_otp_due) >= ({$detailDayMapCase}) AND COALESCE(t2.hari_menunggak, 0) = 0 AND UPPER(TRIM(COALESCE(t2.kolektibilitas, ''))) = 'L' AND COALESCE(t2.tunggakan_pokok, 0) = 0 AND COALESCE(t2.tunggakan_bunga, 0) = 0";
        elseif ($statusPembayaran === 'TELAT') $baseQuery .= " AND COALESCE(trx.trx_bulan_ini, 0) > 0 AND DAY(trx.tgl_bayar_ini) > ({$detailDayMapCase})";
        elseif ($statusPembayaran === 'TUNGGAKAN') $baseQuery .= " AND COALESCE(trx.trx_bulan_ini, 0) > 0 AND DAY(trx.tgl_bayar_ini) <= ({$detailDayMapCase}) AND (COALESCE(t2.tunggakan_pokok, 0) + COALESCE(t2.tunggakan_bunga, 0)) > 0";
        elseif ($statusPembayaran === 'BELUM_JATUH_TEMPO') $baseQuery .= " AND COALESCE(trx.trx_bulan_ini, 0) <= 0 AND DAY(:harian_status) <= ({$detailDayMapCase})";
        elseif ($statusPembayaran === 'BELUM_BAYAR') $baseQuery .= " AND COALESCE(trx.trx_bulan_ini, 0) <= 0 AND DAY(:harian_status) > ({$detailDayMapCase})";

        $baseQueryNoKomitmen = preg_replace('/\s+LEFT JOIN\s+\(\s+SELECT\s+rk\.rekening,.*?\)\s+komit\s+ON\s+t1\.no_rekening\s+=\s+komit\.rekening/s', '', $baseQuery);
        if (!$baseQueryNoKomitmen) $baseQueryNoKomitmen = $baseQuery;

        $stmtCnt = $this->pdo->prepare("SELECT COUNT(1) " . ($collectionStatus === 'ALL' ? $baseQueryNoKomitmen : $baseQuery));
        $bindTxParams($stmtCnt, $collectionStatus !== 'ALL');
        $stmtCnt->bindValue(':s1', $s1); $stmtCnt->bindValue(':e1', $e1);
        $stmtCnt->bindValue(':s2', $s2); $stmtCnt->bindValue(':e2', $e2);
        if ($kc && $kc !== '000') $stmtCnt->bindValue(':kc', $kc);
        elseif ($korwil && $kw_start && $kw_end) { $stmtCnt->bindValue(':kw_start', $kw_start); $stmtCnt->bindValue(':kw_end', $kw_end); }
        if ($kankas) $stmtCnt->bindValue(':kankas', $kankas); 
        if ($ao) $this->bindAoFilter($stmtCnt, $ao, 'ao_detail');
        if ($search !== '') {
            $stmtCnt->bindValue(':search', "%$search%");
            $stmtCnt->bindValue(':search2', "%$search%");
            $stmtCnt->bindValue(':search3', "%$search%");
        }
        if (!in_array($collectionStatus, ['ALL', 'CALL'], true)) $stmtCnt->bindValue(':collection_status', $collectionStatus);
        if (in_array($statusPembayaran, ['BELUM_JATUH_TEMPO', 'BELUM_BAYAR'], true)) $stmtCnt->bindValue(':harian_status', $harian);
        if ($statusPembayaran === 'OTP' || in_array($status, ['LANCAR_SESUAI', 'LANCAR_LEWAT'], true)) $stmtCnt->bindValue(':harian_otp_due', $harian);
        $stmtCnt->execute();
        $total = $stmtCnt->fetchColumn();

        $collectionSummary = null;

        $cols = "t1.no_rekening, t1.nama_nasabah, t1.kode_produk,
                 t1.alamat, t1.hp as no_hp, 
                 COALESCE(kn.deskripsi_group1, t1.kode_group1) as kankas,
                 t1.kode_group1 as kode_kankas,
                tb.saldo_akhir as tabungan,
                 COALESCE((SELECT ak.nama_ao
                     FROM ao_kredit ak
                     WHERE TRIM(LEADING '0' FROM TRIM(CAST(ak.kode_kantor AS CHAR))) =
                           TRIM(LEADING '0' FROM TRIM(CAST(t1.kode_cabang AS CHAR)))
                       AND (TRIM(CAST(ak.kode_group2 AS CHAR)) = TRIM(CAST(t1.kode_group2 AS CHAR))
                            OR TRIM(CAST(ak.id_peg AS CHAR)) = TRIM(CAST(t1.kode_group2 AS CHAR)))
                     ORDER BY CASE WHEN TRIM(CAST(ak.kode_group2 AS CHAR)) = TRIM(CAST(t1.kode_group2 AS CHAR)) THEN 0 ELSE 1 END,
                              ak.id_peg ASC
                     LIMIT 1), 'AO belum terpetakan') as nama_ao,
                 t1.kode_group2 as kode_ao,
                 t1.tgl_jatuh_tempo, t1.jml_pinjaman, t1.jml_angsuran,
                 t1.suku_bunga_per_tahun, t1.type_kredit, t1.tgl_realisasi,
                 COALESCE(t2.tgl_jatuh_tempo, t1.tgl_jatuh_tempo) AS status_tgl_jatuh_tempo,
                 COALESCE(t2.jml_pinjaman, t1.jml_pinjaman, 0) AS status_jml_pinjaman,
                 COALESCE(t2.jml_angsuran, t1.jml_angsuran, 0) AS status_jml_angsuran,
                 COALESCE(t2.suku_bunga_per_tahun, t1.suku_bunga_per_tahun, 0) AS status_suku_bunga_per_tahun,
                 COALESCE(t2.type_kredit, t1.type_kredit, '') AS status_type_kredit,
                 COALESCE(t2.tgl_realisasi, t1.tgl_realisasi) AS status_tgl_realisasi,
                 t1.{$saldoCol} as os_m1, 
                 COALESCE(t2.{$saldoCol}, 0) as os_curr, 
                 COALESCE(t2.hari_menunggak, 0) as dpd_curr,
                 UPPER(TRIM(COALESCE(t2.kolektibilitas, ''))) AS kolek_curr,
                 COALESCE(t2.tunggakan_pokok, 0) AS tunggakan_pokok,
                 COALESCE(t2.tunggakan_bunga, 0) AS tunggakan_bunga,
                 (COALESCE(t2.tunggakan_pokok, 0) + COALESCE(t2.tunggakan_bunga, 0)) as totung,
                 COALESCE(trx.trx_bulan_lalu, 0) as trx_bulan_lalu,
                 trx.tgl_bayar_lalu,
                 COALESCE(trx.trx_bulan_ini, 0) as trx_bulan_ini,
                 trx.tgl_bayar_ini,
                 COALESCE(komit.nominal_pokok, 0) AS janji_pokok,
                 COALESCE(komit.nominal_bunga, 0) AS janji_bunga,
                 COALESCE(komit.nominal_janji, 0) AS nominal_janji,
                 COALESCE(komit.frekuensi_monitoring, 0) AS frekuensi_monitoring,
                 komit.tgl_komitmen,
                 komit.created AS komit_created,
                 komit.keterangan AS komit_keterangan,
                 $collectionCase AS collection_status";
        
        $sqlData = "SELECT $cols $baseQuery ORDER BY
                    CASE
                      WHEN COALESCE(trx.trx_bulan_ini, 0) <= 0 AND DAY(:harian_order) > ({$detailDayMapCase}) THEN 0
                      WHEN COALESCE(trx.trx_bulan_ini, 0) <= 0 THEN 1
                      ELSE 2
                    END ASC,
                    CASE WHEN DAY(:harian_order2) > ({$detailDayMapCase}) THEN DAY(:harian_order3) - ({$detailDayMapCase}) ELSE 0 END DESC,
                    {$t1Saldo} DESC LIMIT :lim OFFSET :off";
        $stmt = $this->pdo->prepare($sqlData);
        $bindTxParams($stmt);
        $stmt->bindValue(':s1', $s1); $stmt->bindValue(':e1', $e1);
        $stmt->bindValue(':s2', $s2); $stmt->bindValue(':e2', $e2);
        if ($kc && $kc !== '000') $stmt->bindValue(':kc', $kc);
        elseif ($korwil && $kw_start && $kw_end) { $stmt->bindValue(':kw_start', $kw_start); $stmt->bindValue(':kw_end', $kw_end); }
        if ($kankas) $stmt->bindValue(':kankas', $kankas); 
        if ($ao) $this->bindAoFilter($stmt, $ao, 'ao_detail');
        if ($search !== '') {
            $stmt->bindValue(':search', "%$search%");
            $stmt->bindValue(':search2', "%$search%");
            $stmt->bindValue(':search3', "%$search%");
        }
        if (!in_array($collectionStatus, ['ALL', 'CALL'], true)) $stmt->bindValue(':collection_status', $collectionStatus);
        if (in_array($statusPembayaran, ['BELUM_JATUH_TEMPO', 'BELUM_BAYAR'], true)) $stmt->bindValue(':harian_status', $harian);
        if ($statusPembayaran === 'OTP' || in_array($status, ['LANCAR_SESUAI', 'LANCAR_LEWAT'], true)) $stmt->bindValue(':harian_otp_due', $harian);
        $stmt->bindValue(':harian_order', $harian);
        $stmt->bindValue(':harian_order2', $harian);
        $stmt->bindValue(':harian_order3', $harian);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$r) {
            $osM1 = (float)$r['os_m1']; $osCur = (float)$r['os_curr']; $dpd = (int)$r['dpd_curr'];
            $totung = (float)($r['tunggakan_pokok'] ?? 0) + (float)($r['tunggakan_bunga'] ?? 0);
            $rawTabungan = $r['tabungan'] ?? null;
            $tabungan = ($rawTabungan === null || $rawTabungan === '') ? null : (float)$rawTabungan;
            $r['totung'] = $totung;
            $kolek = strtoupper(trim((string)($r['kolek_curr'] ?? '')));
            
            if ($osCur <= 0) { $r['status_ket'] = 'LUNAS'; }
            elseif ($dpd == 0 && $kolek === 'L' && $totung <= 0) { $r['status_ket'] = 'LANCAR'; }
            else { $r['status_ket'] = 'MENUNGGAK'; }

            $r['os_m1']=$osM1; $r['os_curr']=$osCur; 
            $r['trx_bulan_lalu'] = (float)($r['trx_bulan_lalu'] ?? 0);
            $r['trx_bulan_ini'] = (float)($r['trx_bulan_ini'] ?? 0);
            $r['tgl_bayar_lalu'] = $r['tgl_bayar_lalu'] ?? null;
            $r['tgl_bayar_ini'] = $r['tgl_bayar_ini'] ?? null;
            $statusInfo = $this->buildPaymentStatus($harian, $r['tgl_jatuh_tempo'] ?? null, $r['tgl_bayar_ini'], $r['trx_bulan_ini'], $dpd, (float)($r['totung'] ?? 0), (string)($r['kolek_curr'] ?? ''));
            $r['status_pembayaran'] = $statusInfo['label'];
            $r['status_pembayaran_code'] = $statusInfo['status_code'];
            $r['hari_telat'] = $statusInfo['hari_telat'];
            $r['hari_menunggak_jt'] = $statusInfo['hari_menunggak'];
            $r['janji_pokok'] = (float)($r['janji_pokok'] ?? 0);
            $r['janji_bunga'] = (float)($r['janji_bunga'] ?? 0);
            $r['nominal_janji'] = (float)($r['nominal_janji'] ?? 0);
            $r['frekuensi_monitoring'] = (int)($r['frekuensi_monitoring'] ?? 0);
            $r['collection_status'] = $r['collection_status'] ?? 'NC';
            $r['bayar_pokok'] = ($osM1 > $osCur) ? ($osM1 - $osCur) : 0;

            $bill = LoanInstallmentHelper::calculateMonthlyBill([
                'jml_pinjaman' => $r['status_jml_pinjaman'] ?? $r['jml_pinjaman'] ?? 0,
                'jml_angsuran' => $r['status_jml_angsuran'] ?? $r['jml_angsuran'] ?? 0,
                'suku_bunga_per_tahun' => $r['status_suku_bunga_per_tahun'] ?? $r['suku_bunga_per_tahun'] ?? 0,
                'type_kredit' => $r['status_type_kredit'] ?? $r['type_kredit'] ?? '',
                'tgl_realisasi' => $r['status_tgl_realisasi'] ?? $r['tgl_realisasi'] ?? '',
            ], (string)$harian);
            $r['kewajiban_angsuran_pokok'] = $bill['pokok'];
            $r['kewajiban_angsuran_bunga'] = $bill['bunga'];
            $r['kewajiban_angsuran'] = $bill['total'];
            $r['status_tabungan'] = $tabungan === null
                ? 'Data tabungan tidak tersedia'
                : ($tabungan >= $totung ? 'Saldo cukup' : 'Saldo kurang');
            $r['status_jatuh_tempo_angsuran'] = $this->getInstallmentDueFlag(
                $harian,
                $r['status_tgl_jatuh_tempo'] ?? $r['tgl_jatuh_tempo'] ?? null
            );
            if (!$this->canViewSavings) unset($r['tabungan']);
            unset(
                $r['status_tgl_jatuh_tempo'],
                $r['status_jml_pinjaman'],
                $r['status_jml_angsuran'],
                $r['status_suku_bunga_per_tahun'],
                $r['status_type_kredit'],
                $r['status_tgl_realisasi']
            );
        }

        $this->send(200, "Detail Data RR", [
            'pagination' => ['current_page' => $page, 'total_records' => (int)$total, 'total_pages' => ceil($total / $limit)],
            'collection_summary' => $collectionSummary,
            'data' => $rows
        ]);
    }

    public function getDetailRekapRr($input = null) {
        set_time_limit(180); ini_set('memory_limit', '768M');

        $b = is_array($input) ? $input : [];
        $closing = $b['closing_date'] ?? null;
        $harian  = $b['harian_date'] ?? null;
        $kc      = !empty($b['kode_kantor']) ? str_pad($b['kode_kantor'], 3, '0', STR_PAD_LEFT) : null;
        $korwil  = strtoupper(trim((string)($b['korwil'] ?? '')));
        $kwStart = null;
        $kwEnd = null;
        switch ($korwil) {
            case 'SEMARANG':   $kwStart = '001'; $kwEnd = '007'; break;
            case 'SOLO':       $kwStart = '008'; $kwEnd = '014'; break;
            case 'BANYUMAS':   $kwStart = '015'; $kwEnd = '021'; break;
            case 'PEKALONGAN': $kwStart = '022'; $kwEnd = '028'; break;
            default: $korwil = '';
        }
        $kankas  = $b['kode_kankas'] ?? null;
        $ao      = isset($b['kode_ao']) ? trim((string)$b['kode_ao']) : '';
        $search  = trim($b['search'] ?? '');
        $status  = strtoupper(trim((string)($b['status'] ?? 'ALL')));
        $statusBayar = strtolower(trim((string)($b['status_bayar'] ?? 'all')));
        $statusTunggakan = strtolower(trim((string)($b['status_tunggakan'] ?? 'all')));
        $statusPembayaran = strtoupper(trim((string)($b['status_pembayaran'] ?? 'ALL')));
        $page    = max(1, (int)($b['page'] ?? 1));
        $limit   = max(1, min(500, (int)($b['limit'] ?? 20)));
        $offset  = ($page - 1) * $limit;
        $skipCount = filter_var($b['skip_count'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $total = 0;

        $aoFilterCodes = $ao !== '' ? [$ao] : [];
        if ($ao !== '' && $kc) {
            $aoIdentity = $this->getAoIdentityMapForOffice($kc);
            $canonicalAo = $aoIdentity['canonical_by_source'][$ao] ?? $ao;
            $aoFilterCodes = array_values(array_unique(array_merge(
                $aoFilterCodes,
                [$canonicalAo],
                $aoIdentity['sources_by_canonical'][$canonicalAo] ?? []
            )));
        }
        $buildAoFilterClause = static function (string $column, string $prefix) use ($aoFilterCodes): string {
            $placeholders = [];
            foreach ($aoFilterCodes as $index => $_code) {
                $placeholders[] = ':' . $prefix . '_' . $index;
            }
            return $column . ' IN (' . implode(', ', $placeholders) . ')';
        };
        $bindAoFilterValues = static function ($stmt) use ($aoFilterCodes): void {
            foreach (['ao_filter', 'ao_key_m1', 'ao_key_cur'] as $prefix) {
                foreach ($aoFilterCodes as $index => $code) {
                    $placeholder = ':' . $prefix . '_' . $index;
                    if (preg_match('/' . preg_quote($placeholder, '/') . '(?![A-Za-z0-9_])/', $stmt->queryString)) {
                        $stmt->bindValue($placeholder, $code, PDO::PARAM_STR);
                    }
                }
            }
        };

        if (!$closing || !$harian) return $this->send(400, "Tanggal wajib diisi.");

        [$s1, $e1] = $this->getDayRange($closing);
        [$s2, $e2] = $this->getDayRange($harian);
        $txStart = date('Y-m-01 00:00:00', strtotime($harian));
        $txEnd = date('Y-m-d 23:59:59', strtotime($harian));

        $saldoCol = $this->getSaldoColumn($b);
        $t1Saldo = "COALESCE(t1.{$saldoCol}, 0)";
        $t2Saldo = "COALESCE(t2.{$saldoCol}, 0)";
        $mode = $status === 'MIGRASI'
            ? 'MIGRASI'
            : (($status === 'TOTAL_BAYAR' || $status === 'DELTA') ? 'DELTA' : 'ACTUAL');

        $lancarM1 = "({$t1Saldo} > 0 AND COALESCE(t1.kolektibilitas, '') = 'L' AND COALESCE(t1.hari_menunggak, 0) = 0)";
        $lancarCur = "({$t2Saldo} > 0 AND UPPER(TRIM(COALESCE(t2.kolektibilitas, ''))) = 'L' AND COALESCE(t2.hari_menunggak, 0) = 0 AND (COALESCE(t2.tunggakan_pokok, 0) + COALESCE(t2.tunggakan_bunga, 0)) <= 0)";
        // Migrasi RR: rekening yang memenuhi basis lancar pada closing M-1,
        // lalu pada snapshot actual sudah memiliki hari tunggakan > 0.
        // Kolektibilitas actual tidak dibatasi ke L karena perubahan kolek
        // merupakan salah satu bentuk migrasi yang ingin ditampilkan.
        $migrasiRr = "({$t2Saldo} > 0 AND t2.hari_menunggak > 0 AND EXISTS (
            SELECT 1
            FROM nominatif t1_mig
            WHERE t1_mig.no_rekening = t2.no_rekening
              AND t1_mig.created BETWEEN :s1 AND :e1
              AND COALESCE(t1_mig.{$saldoCol}, 0) > 0
              AND COALESCE(t1_mig.kolektibilitas, '') = 'L'
              AND COALESCE(t1_mig.hari_menunggak, 0) = 0
        ))";
        $trxJoin = "LEFT JOIN (
                        SELECT no_rekening,
                               SUM(COALESCE(angsuran_pokok, 0) + COALESCE(angsuran_bunga, 0) - COALESCE(diskon_bunga, 0)) AS trx_bulan_ini,
                               MAX(tgl_trans) AS tgl_bayar_ini
                        FROM transaksi_kredit
                        WHERE tgl_trans BETWEEN :tx_start AND :tx_end
                        GROUP BY no_rekening
                    ) trx ON trx.no_rekening = t2.no_rekening";
        $detailExtraWhere = "";
        $needsTrxFilter = $statusBayar !== 'all' || $statusPembayaran !== 'ALL';
        if ($statusBayar === 'sudah_bayar') $detailExtraWhere .= " AND COALESCE(trx.trx_bulan_ini, 0) > 0";
        if ($statusBayar === 'belum_bayar') $detailExtraWhere .= " AND COALESCE(trx.trx_bulan_ini, 0) <= 0";
        if ($statusTunggakan === 'nol') $detailExtraWhere .= " AND COALESCE(t2.tunggakan_pokok, 0) = 0 AND COALESCE(t2.tunggakan_bunga, 0) = 0";
        if ($statusTunggakan === 'lebih') $detailExtraWhere .= " AND (COALESCE(t2.tunggakan_pokok, 0) > 0 OR COALESCE(t2.tunggakan_bunga, 0) > 0)";
        $dueDaySql = "LEAST(DAY(t2.tgl_jatuh_tempo), DAY(LAST_DAY(:harian_status_rr_due)))";
        if ($status === 'LANCAR_SESUAI' || $status === 'LANCAR_LEWAT') {
            $dueComparison = $status === 'LANCAR_SESUAI' ? '<=' : '>';
            $detailExtraWhere .= " AND EXISTS (
                SELECT 1
                FROM transaksi_kredit tx_due
                WHERE tx_due.no_rekening = t2.no_rekening
                  AND tx_due.tgl_trans BETWEEN :tx_start AND :tx_end
                  AND (COALESCE(tx_due.angsuran_pokok, 0) + COALESCE(tx_due.angsuran_bunga, 0) - COALESCE(tx_due.diskon_bunga, 0)) > 0
                  AND DAY(tx_due.tgl_trans) {$dueComparison} {$dueDaySql}
            )";
        }
        if ($statusPembayaran === 'OTP') $detailExtraWhere .= " AND COALESCE(trx.trx_bulan_ini, 0) > 0 AND DAY(trx.tgl_bayar_ini) <= {$dueDaySql} AND DAY(:harian_otp_due) >= {$dueDaySql} AND COALESCE(t2.hari_menunggak, 0) = 0 AND UPPER(TRIM(COALESCE(t2.kolektibilitas, ''))) = 'L' AND COALESCE(t2.tunggakan_pokok, 0) = 0 AND COALESCE(t2.tunggakan_bunga, 0) = 0";
        if ($statusPembayaran === 'TELAT') $detailExtraWhere .= " AND COALESCE(trx.trx_bulan_ini, 0) > 0 AND DAY(trx.tgl_bayar_ini) > {$dueDaySql}";
        if ($statusPembayaran === 'TUNGGAKAN') $detailExtraWhere .= " AND COALESCE(trx.trx_bulan_ini, 0) > 0 AND DAY(trx.tgl_bayar_ini) <= {$dueDaySql} AND (COALESCE(t2.tunggakan_pokok, 0) + COALESCE(t2.tunggakan_bunga, 0)) > 0";
        if ($statusPembayaran === 'BELUM_JATUH_TEMPO') $detailExtraWhere .= " AND COALESCE(trx.trx_bulan_ini, 0) <= 0 AND DAY(:harian_status_rr) <= {$dueDaySql}";
        if ($statusPembayaran === 'BELUM_BAYAR') $detailExtraWhere .= " AND COALESCE(trx.trx_bulan_ini, 0) <= 0 AND DAY(:harian_status_rr) > {$dueDaySql}";

        $bind = function($stmt) use ($s1, $e1, $s2, $e2, $txStart, $txEnd, $harian, $kc, $kwStart, $kwEnd, $kankas, $search, $bindAoFilterValues) {
            if (preg_match('/\\:s1(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':s1', $s1);
            if (preg_match('/\\:e1(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':e1', $e1);
            if (preg_match('/\\:s2(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':s2', $s2);
            if (preg_match('/\\:e2(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':e2', $e2);
            if (preg_match('/\\:tx_start(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':tx_start', $txStart);
            if (preg_match('/\\:tx_end(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':tx_end', $txEnd);
            if (preg_match('/\\:tx_start_outer(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':tx_start_outer', $txStart);
            if (preg_match('/\\:tx_end_outer(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':tx_end_outer', $txEnd);
            if (preg_match('/\\:harian_status_rr(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':harian_status_rr', $harian);
            if (preg_match('/\\:harian_status_rr_due(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':harian_status_rr_due', $harian);
            if (preg_match('/\\:harian_otp_due(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':harian_otp_due', $harian);
            if (preg_match('/\\:s1_lancar_due(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':s1_lancar_due', $s1);
            if (preg_match('/\\:e1_lancar_due(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':e1_lancar_due', $e1);
            if ($kc && $kc !== '000') $stmt->bindValue(':kc', $kc);
            if ($kwStart && $kwEnd) {
                if (preg_match('/\\:kw_start(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':kw_start', $kwStart);
                if (preg_match('/\\:kw_end(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':kw_end', $kwEnd);
            }
            if ($kankas) $stmt->bindValue(':kankas', $kankas);
            $bindAoFilterValues($stmt);
            if ($search !== '') {
                $stmt->bindValue(':search', "%$search%");
                $stmt->bindValue(':search2', "%$search%");
                $stmt->bindValue(':search3', "%$search%");
            }
        };
        $bindActualOnly = function($stmt) use ($s1, $e1, $s2, $e2, $txStart, $txEnd, $harian, $kc, $kwStart, $kwEnd, $kankas, $search, $bindAoFilterValues) {
            $stmt->bindValue(':s2', $s2);
            $stmt->bindValue(':e2', $e2);
            if (strpos($stmt->queryString, ':tx_start') !== false) $stmt->bindValue(':tx_start', $txStart);
            if (strpos($stmt->queryString, ':tx_end') !== false) $stmt->bindValue(':tx_end', $txEnd);
            if (preg_match('/\\:harian_status_rr(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':harian_status_rr', $harian);
            if (preg_match('/\\:harian_status_rr_due(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':harian_status_rr_due', $harian);
            if (preg_match('/\\:harian_otp_due(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':harian_otp_due', $harian);
            if (preg_match('/\\:s1_lancar_due(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':s1_lancar_due', $s1);
            if (preg_match('/\\:e1_lancar_due(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':e1_lancar_due', $e1);
            if ($kc && $kc !== '000') $stmt->bindValue(':kc', $kc);
            if ($kwStart && $kwEnd) {
                if (preg_match('/\\:kw_start(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':kw_start', $kwStart);
                if (preg_match('/\\:kw_end(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':kw_end', $kwEnd);
            }
            if ($kankas) $stmt->bindValue(':kankas', $kankas);
            $bindAoFilterValues($stmt);
            if ($search !== '') {
                $stmt->bindValue(':search', "%$search%");
                $stmt->bindValue(':search2', "%$search%");
                $stmt->bindValue(':search3', "%$search%");
            }
        };

        $selectColumns = "COALESCE(t2.kode_cabang, t1.kode_cabang) AS kode_kantor,
                    COALESCE(t2.no_rekening, t1.no_rekening) AS no_rekening,
                    COALESCE(t2.nama_nasabah, t1.nama_nasabah) AS nama_nasabah,
                    COALESCE(t2.alamat, t1.alamat) AS alamat,
                    COALESCE(t2.hp, t1.hp) AS no_hp,
                    COALESCE(kn.deskripsi_group1, COALESCE(t2.kode_group1, t1.kode_group1)) AS kankas,
                    COALESCE(t2.kode_group1, t1.kode_group1) AS kode_kankas,
                    COALESCE((SELECT ak.nama_ao
                        FROM ao_kredit ak
                        WHERE NULLIF(TRIM(CAST(ak.kode_kantor AS CHAR)), '') IS NOT NULL
                          AND NULLIF(TRIM(CAST(COALESCE(t2.kode_cabang, t1.kode_cabang) AS CHAR)), '') IS NOT NULL
                          AND TRIM(LEADING '0' FROM TRIM(CAST(ak.kode_kantor AS CHAR))) =
                              TRIM(LEADING '0' FROM TRIM(CAST(COALESCE(t2.kode_cabang, t1.kode_cabang) AS CHAR)))
                          AND NULLIF(TRIM(CAST(COALESCE(t2.kode_group2, t1.kode_group2) AS CHAR)), '') IS NOT NULL
                          AND (TRIM(CAST(ak.kode_group2 AS CHAR)) = TRIM(CAST(COALESCE(t2.kode_group2, t1.kode_group2) AS CHAR))
                               OR TRIM(CAST(ak.id_peg AS CHAR)) = TRIM(CAST(COALESCE(t2.kode_group2, t1.kode_group2) AS CHAR)))
                        ORDER BY CASE WHEN TRIM(CAST(ak.kode_group2 AS CHAR)) = TRIM(CAST(COALESCE(t2.kode_group2, t1.kode_group2) AS CHAR)) THEN 0 ELSE 1 END,
                                 ak.id_peg ASC
                        LIMIT 1), 'AO belum terpetakan') AS nama_ao,
                    COALESCE(t2.kode_group2, t1.kode_group2) AS kode_ao,
                    COALESCE(t2.tgl_realisasi, t1.tgl_realisasi) AS tgl_realisasi,
                    COALESCE(t2.tgl_jatuh_tempo, t1.tgl_jatuh_tempo) AS tgl_jatuh_tempo,
                    COALESCE(t2.jml_pinjaman, t1.jml_pinjaman, 0) AS jml_pinjaman,
                    COALESCE(t2.jml_angsuran, t1.jml_angsuran, 0) AS jml_angsuran,
                    COALESCE(t2.suku_bunga_per_tahun, t1.suku_bunga_per_tahun, 0) AS suku_bunga_per_tahun,
                    COALESCE(t2.type_kredit, t1.type_kredit, '') AS type_kredit,
                    {$t1Saldo} AS os_m1,
                    {$t2Saldo} AS os_curr,
                    0 AS trx_bulan_ini,
                    NULL AS tgl_bayar_ini,
                    (GREATEST(0, COALESCE(t2.tunggakan_pokok, 0)) + GREATEST(0, COALESCE(t2.tunggakan_bunga, 0))) AS totung,
                    COALESCE(t2.tunggakan_pokok, 0) AS tunggakan_pokok,
                    COALESCE(t2.tunggakan_bunga, 0) AS tunggakan_bunga,
                    COALESCE(t2.hari_menunggak, 0) AS dpd_curr,
                    UPPER(TRIM(COALESCE(t2.kolektibilitas, ''))) AS kolek_curr,
                    tb.saldo_akhir AS tabungan,
                    CASE WHEN {$lancarCur} THEN 'LANCAR' ELSE 'MENUNGGAK' END AS status_ket,
                    CASE WHEN {$lancarM1} THEN 'LANCAR' ELSE 'TIDAK LANCAR' END AS status_m1,
                    CASE WHEN {$lancarCur} THEN 'LANCAR' ELSE 'TIDAK LANCAR' END AS status_actual,
                    ({$t2Saldo} - {$t1Saldo}) AS delta_os,
                    '' AS status_pembayaran_code,
                    '' AS status_pembayaran,
                    0 AS hari_telat,
                    COALESCE(t2.hari_menunggak, 0) AS hari_menunggak_jt,
                    '' AS status_tabungan";
        if ($mode === 'MIGRASI') {
            // Detail migrasi hanya memuat rekening yang lancar pada closing M-1,
            // lalu menjadi menunggak pada actual. Jangan gunakan union basis RR
            // seperti detail delta karena itu menampilkan semua rekening RR.
            $filters = "";
            if ($kc && $kc !== '000') $filters .= " AND t2.kode_cabang = :kc";
            elseif ($kwStart && $kwEnd) $filters .= " AND t2.kode_cabang BETWEEN :kw_start AND :kw_end";
            if ($kankas) $filters .= " AND t2.kode_group1 = :kankas";
            if ($aoFilterCodes) $filters .= " AND " . $buildAoFilterClause("TRIM(CAST(t2.kode_group2 AS CHAR))", 'ao_filter');
            if ($search !== '') {
                $filters .= " AND (t2.no_rekening LIKE :search
                    OR t2.nama_nasabah LIKE :search2
                    OR t2.hp LIKE :search3)";
            }

            // Jika filter pembayaran tidak aktif, agregasi transaksi tidak perlu
            // dijalankan untuk seluruh portofolio; cukup untuk baris halaman.
            $migrasiJoinForFilter = $needsTrxFilter ? $trxJoin : '';
            $sqlBase = "FROM nominatif t2
                        {$migrasiJoinForFilter}
                        WHERE t2.created BETWEEN :s2 AND :e2
                          AND {$migrasiRr}
                          {$filters} {$detailExtraWhere}";

            if (!$skipCount) {
                $stmtCnt = $this->pdo->prepare("SELECT COUNT(DISTINCT t2.no_rekening) {$sqlBase}");
                $bind($stmtCnt);
                $stmtCnt->execute();
                $total = (int)$stmtCnt->fetchColumn();
            }

            $sqlPick = "SELECT t2.no_rekening,
                               MAX({$t2Saldo}) AS _rr_sort_saldo,
                               MAX(t2.nama_nasabah) AS _rr_sort_nama
                        {$sqlBase}
                        GROUP BY t2.no_rekening
                        ORDER BY _rr_sort_saldo DESC, _rr_sort_nama ASC
                        LIMIT :lim OFFSET :off";
            $sql = "SELECT {$selectColumns}
                    FROM ({$sqlPick}) pick
                    INNER JOIN nominatif t1 ON t1.no_rekening = pick.no_rekening AND t1.created BETWEEN :s1_join AND :e1_join
                    INNER JOIN nominatif t2 ON t2.no_rekening = pick.no_rekening AND t2.created BETWEEN :s2_join AND :e2_join
                    LEFT JOIN kankas kn ON COALESCE(t2.kode_group1, t1.kode_group1) = kn.kode_group1
                    LEFT JOIN tabungan tb ON COALESCE(t2.norek_tabungan, t1.norek_tabungan) = tb.no_rekening
                    ORDER BY pick._rr_sort_saldo DESC, pick._rr_sort_nama ASC";

            $stmt = $this->pdo->prepare($sql);
            $bind($stmt);
            $stmt->bindValue(':s1_join', $s1);
            $stmt->bindValue(':e1_join', $e1);
            $stmt->bindValue(':s2_join', $s2);
            $stmt->bindValue(':e2_join', $e2);
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
            $stmt->execute();
        } elseif ($mode === 'ACTUAL') {
            $actualFilters = "";
            if ($kc && $kc !== '000') $actualFilters .= " AND t2.kode_cabang = :kc";
            elseif ($kwStart && $kwEnd) $actualFilters .= " AND t2.kode_cabang BETWEEN :kw_start AND :kw_end";
            if ($kankas) $actualFilters .= " AND t2.kode_group1 = :kankas";
            if ($aoFilterCodes) $actualFilters .= " AND " . $buildAoFilterClause("TRIM(CAST(t2.kode_group2 AS CHAR))", 'ao_filter');
            if ($search !== '') {
                $actualFilters .= " AND (t2.no_rekening LIKE :search OR t2.nama_nasabah LIKE :search2 OR t2.hp LIKE :search3)";
            }

            $whereActual = "t2.created BETWEEN :s2 AND :e2
                            AND {$t2Saldo} > 0
                            AND COALESCE(t2.kolektibilitas, '') = 'L'
                            AND COALESCE(t2.hari_menunggak, 0) = 0
                            {$actualFilters}";

            $actualJoinForFilter = $needsTrxFilter ? $trxJoin : '';
            if (!$skipCount) {
                $stmtCnt = $this->pdo->prepare("SELECT COUNT(1) FROM nominatif t2 {$actualJoinForFilter} WHERE {$whereActual} {$detailExtraWhere}");
                $bindActualOnly($stmtCnt);
                $stmtCnt->execute();
                $total = (int)$stmtCnt->fetchColumn();
            }

            $sql = "SELECT {$selectColumns}
                    FROM (
                        SELECT t2.no_rekening,
                               {$t2Saldo} AS _rr_sort_saldo,
                               t2.nama_nasabah AS _rr_sort_nama
                        FROM nominatif t2
                        {$actualJoinForFilter}
                        WHERE {$whereActual}
                          {$detailExtraWhere}
                        ORDER BY _rr_sort_saldo DESC, _rr_sort_nama ASC
                        LIMIT :lim OFFSET :off
                    ) pick
                    INNER JOIN nominatif t2 ON t2.no_rekening = pick.no_rekening AND t2.created BETWEEN :s2_join AND :e2_join
                    LEFT JOIN nominatif t1 ON t1.no_rekening = pick.no_rekening AND t1.created BETWEEN :s1 AND :e1
                    LEFT JOIN kankas kn ON t2.kode_group1 = kn.kode_group1
                    LEFT JOIN tabungan tb ON t2.norek_tabungan = tb.no_rekening
                    ORDER BY pick._rr_sort_saldo DESC, pick._rr_sort_nama ASC";

            $stmt = $this->pdo->prepare($sql);
            $bind($stmt);
            $stmt->bindValue(':s2_join', $s2);
            $stmt->bindValue(':e2_join', $e2);
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
            $stmt->execute();
        } else {
            // Detail Delta mengikuti selisih langsung Actual - M-1. Karena
            // rekening dapat hanya ada di salah satu snapshot, mulai dari
            // UNION seluruh nomor rekening pada dua tanggal.
            $filters = "";
            if ($kc && $kc !== '000') $filters .= " AND COALESCE(t2.kode_cabang, t1.kode_cabang) = :kc";
            elseif ($kwStart && $kwEnd) $filters .= " AND COALESCE(t2.kode_cabang, t1.kode_cabang) BETWEEN :kw_start AND :kw_end";
            if ($kankas) $filters .= " AND COALESCE(t2.kode_group1, t1.kode_group1) = :kankas";
            if ($aoFilterCodes) $filters .= " AND " . $buildAoFilterClause("TRIM(CAST(COALESCE(t2.kode_group2, t1.kode_group2) AS CHAR))", 'ao_filter');
            if ($search !== '') {
                $filters .= " AND (COALESCE(t2.no_rekening, t1.no_rekening) LIKE :search
                    OR COALESCE(t2.nama_nasabah, t1.nama_nasabah) LIKE :search2
                    OR COALESCE(t2.hp, t1.hp) LIKE :search3)";
            }

            $deltaJoinForFilter = $needsTrxFilter ? $trxJoin : "";
            $deltaM1Os = "CASE WHEN {$lancarM1} THEN {$t1Saldo} ELSE 0 END";
            $deltaCurOs = "CASE WHEN {$lancarCur} THEN {$t2Saldo} ELSE 0 END";
            $deltaWhere = "({$lancarM1} OR {$lancarCur}) {$filters} {$detailExtraWhere}";

            $keyFilterM1 = '';
            $keyFilterCur = '';
            if ($kc && $kc !== '000') {
                $keyFilterM1 .= ' AND kode_cabang = :kc_key_m1';
                $keyFilterCur .= ' AND kode_cabang = :kc_key_cur';
            }
            if ($kankas) {
                $keyFilterM1 .= ' AND kode_group1 = :kankas_key_m1';
                $keyFilterCur .= ' AND kode_group1 = :kankas_key_cur';
            }
            if ($aoFilterCodes) {
                $keyFilterM1 .= ' AND ' . $buildAoFilterClause('TRIM(CAST(kode_group2 AS CHAR))', 'ao_key_m1');
                $keyFilterCur .= ' AND ' . $buildAoFilterClause('TRIM(CAST(kode_group2 AS CHAR))', 'ao_key_cur');
            }
            $selectColumnsDelta = str_replace(
                ["{$t1Saldo} AS os_m1", "{$t2Saldo} AS os_curr", "({$t2Saldo} - {$t1Saldo}) AS delta_os"],
                ["{$deltaM1Os} AS os_m1", "{$deltaCurOs} AS os_curr", "({$deltaCurOs} - {$deltaM1Os}) AS delta_os"],
                $selectColumns
            );
            // Ambil hanya rekening yang memang masuk basis RR pada salah satu
            // snapshot. Ini menjaga detail tetap sama dengan summary sekaligus
            // mencegah database menggabungkan seluruh nominatif terlebih dahulu.
            $keysSql = "(SELECT no_rekening
                         FROM nominatif
                         WHERE created BETWEEN :s1_keys AND :e1_keys
                           AND {$saldoCol} > 0
                           AND COALESCE(kolektibilitas, '') = 'L'
                           AND COALESCE(hari_menunggak, 0) = 0
                           {$keyFilterM1}
                         UNION
                         SELECT no_rekening
                         FROM nominatif
                         WHERE created BETWEEN :s2_keys AND :e2_keys
                           AND {$saldoCol} > 0
                           AND COALESCE(kolektibilitas, '') = 'L'
                           AND COALESCE(hari_menunggak, 0) = 0
                           {$keyFilterCur}) rr_keys";

            $sqlBase = "FROM {$keysSql}
                        LEFT JOIN nominatif t1 ON t1.no_rekening = rr_keys.no_rekening AND t1.created BETWEEN :s1 AND :e1
                        LEFT JOIN nominatif t2 ON t2.no_rekening = rr_keys.no_rekening AND t2.created BETWEEN :s2 AND :e2
                        {$deltaJoinForFilter}";

            $bindDelta = function($stmt) use ($bind, $s1, $e1, $s2, $e2, $kc, $kankas) {
                $stmt->bindValue(':s1_keys', $s1);
                $stmt->bindValue(':e1_keys', $e1);
                $stmt->bindValue(':s2_keys', $s2);
                $stmt->bindValue(':e2_keys', $e2);
                if ($kc && $kc !== '000') {
                    $stmt->bindValue(':kc_key_m1', $kc);
                    $stmt->bindValue(':kc_key_cur', $kc);
                }
                if ($kankas) {
                    $stmt->bindValue(':kankas_key_m1', $kankas);
                    $stmt->bindValue(':kankas_key_cur', $kankas);
                }
                if (preg_match('/\:s1_join(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':s1_join', $s1);
                if (preg_match('/\:e1_join(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':e1_join', $e1);
                if (preg_match('/\:s2_join(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':s2_join', $s2);
                if (preg_match('/\:e2_join(?![A-Za-z0-9_])/', $stmt->queryString)) $stmt->bindValue(':e2_join', $e2);
                $bind($stmt);
            };

            if (!$skipCount) {
                $stmtCnt = $this->pdo->prepare("SELECT COUNT(1) {$sqlBase} WHERE {$deltaWhere}");
                $bindDelta($stmtCnt);
                $stmtCnt->execute();
                $total = (int)$stmtCnt->fetchColumn();
            }

            // Paginate nomor rekening terlebih dahulu. Join transaksi yang
            // relatif berat hanya dilakukan untuk baris yang benar-benar tampil.
            $sqlPick = "SELECT rr_keys.no_rekening,
                               ABS({$deltaCurOs} - {$deltaM1Os}) AS _rr_sort_delta,
                               COALESCE(t2.nama_nasabah, t1.nama_nasabah) AS _rr_sort_nama
                        {$sqlBase}
                        WHERE {$deltaWhere}
                        ORDER BY _rr_sort_delta DESC, _rr_sort_nama ASC
                        LIMIT :lim OFFSET :off";

            $sql = "SELECT {$selectColumnsDelta}
                    FROM ({$sqlPick}) pick
                    LEFT JOIN nominatif t1 ON t1.no_rekening = pick.no_rekening AND t1.created BETWEEN :s1_join AND :e1_join
                    LEFT JOIN nominatif t2 ON t2.no_rekening = pick.no_rekening AND t2.created BETWEEN :s2_join AND :e2_join
                    LEFT JOIN kankas kn ON COALESCE(t2.kode_group1, t1.kode_group1) = kn.kode_group1
                    LEFT JOIN tabungan tb ON COALESCE(t2.norek_tabungan, t1.norek_tabungan) = tb.no_rekening
                    ORDER BY pick._rr_sort_delta DESC, pick._rr_sort_nama ASC";

            $stmt = $this->pdo->prepare($sql);
            $bindDelta($stmt);
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
            $stmt->execute();
        }

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $detailAccounts = array_values(array_unique(array_filter(array_map(
            static fn($row) => trim((string)($row['no_rekening'] ?? '')),
            $rows
        ), static fn($account) => $account !== '')));
        if ($detailAccounts) {
            $accountParams = [];
            foreach ($detailAccounts as $index => $account) {
                $accountParams[] = ':account_' . $index;
            }
            $trxPageSql = "SELECT no_rekening,
                                  SUM(COALESCE(angsuran_pokok, 0) + COALESCE(angsuran_bunga, 0) - COALESCE(diskon_bunga, 0)) AS trx_bulan_ini,
                                  MAX(tgl_trans) AS tgl_bayar_ini
                           FROM transaksi_kredit
                           WHERE tgl_trans BETWEEN :tx_start_page AND :tx_end_page
                             AND no_rekening IN (" . implode(',', $accountParams) . ")
                           GROUP BY no_rekening";
            $stmtTrxPage = $this->pdo->prepare($trxPageSql);
            $stmtTrxPage->bindValue(':tx_start_page', $txStart);
            $stmtTrxPage->bindValue(':tx_end_page', $txEnd);
            foreach ($detailAccounts as $index => $account) {
                $stmtTrxPage->bindValue(':account_' . $index, $account, PDO::PARAM_STR);
            }
            $stmtTrxPage->execute();
            $trxByAccount = [];
            foreach ($stmtTrxPage->fetchAll(PDO::FETCH_ASSOC) as $trxRow) {
                $trxByAccount[(string)$trxRow['no_rekening']] = $trxRow;
            }
            foreach ($rows as &$row) {
                $trxRow = $trxByAccount[(string)$row['no_rekening']] ?? [];
                $row['trx_bulan_ini'] = (float)($trxRow['trx_bulan_ini'] ?? 0);
                $row['tgl_bayar_ini'] = $trxRow['tgl_bayar_ini'] ?? null;
            }
            unset($row);
        }
        foreach ($rows as &$row) {
            $paid = (float)($row['trx_bulan_ini'] ?? 0);
            $dpd = (int)($row['dpd_curr'] ?? 0);
            $bill = LoanInstallmentHelper::calculateMonthlyBill([
                'jml_pinjaman' => $row['jml_pinjaman'] ?? 0,
                'jml_angsuran' => $row['jml_angsuran'] ?? 0,
                'suku_bunga_per_tahun' => $row['suku_bunga_per_tahun'] ?? 0,
                'type_kredit' => $row['type_kredit'] ?? '',
                'tgl_realisasi' => $row['tgl_realisasi'] ?? '',
            ], (string)$harian);
            $row['kewajiban_angsuran_pokok'] = $bill['pokok'];
            $row['kewajiban_angsuran_bunga'] = $bill['bunga'];
            $row['kewajiban_angsuran'] = $bill['total'];
            $row['totung'] = (float)($row['tunggakan_pokok'] ?? 0) + (float)($row['tunggakan_bunga'] ?? 0);
            $saldoAkhirTabungan = $row['tabungan'] ?? null;
            $row['status_tabungan'] = $saldoAkhirTabungan === null || $saldoAkhirTabungan === ''
                ? 'Data tabungan tidak tersedia'
                : ((float)$saldoAkhirTabungan >= $row['totung'] ? 'Saldo cukup' : 'Saldo kurang');
            $row['status_jatuh_tempo_angsuran'] = $this->getInstallmentDueFlag(
                $harian,
                $row['tgl_jatuh_tempo'] ?? null
            );
            if (!$this->canViewSavings) unset($row['tabungan']);
            $statusInfo = $this->buildPaymentStatus($harian, $row['tgl_jatuh_tempo'] ?? null, $row['tgl_bayar_ini'] ?? null, $paid, $dpd, (float)($row['totung'] ?? 0), (string)($row['kolek_curr'] ?? ''));
            $row['status_pembayaran_code'] = $statusInfo['status_code'];
            $row['status_pembayaran'] = $statusInfo['label'];
            $row['hari_telat'] = $statusInfo['hari_telat'];
            $row['hari_menunggak_jt'] = $statusInfo['hari_menunggak'];
        }
        unset($row);
        $this->send(200, "Detail Rekap RR", [
            'pagination' => [
                'current_page' => $page,
                'total_records' => $total,
                'total_pages' => (int)ceil($total / $limit)
            ],
            'data' => $rows,
            'meta' => ['mode' => strtolower($mode), 'hitung_berdasarkan' => $saldoCol]
        ]);
    }

    /**
     * 3. DETAIL LUNAS (REFINANCING CHECK)
     */
    public function getDetailLunasRR($input = null) {
        set_time_limit(300); ini_set('memory_limit', '1024M');

        $b = is_array($input) ? $input : [];
        $saldoCol = $this->getSaldoColumn($b, 'saldo_bank');
        $t1Saldo = "COALESCE(t1.{$saldoCol}, 0)";
        $t2Saldo = "COALESCE(t2.{$saldoCol}, 0)";
        $closing = $b['closing_date'] ?? null;
        $harian  = $b['harian_date'] ?? null;
        $kc      = !empty($b['kode_kantor']) ? str_pad($b['kode_kantor'], 3, '0', STR_PAD_LEFT) : null;
        $korwil  = !empty($b['korwil']) ? strtoupper($b['korwil']) : null;
        $kankas  = $b['kode_kankas'] ?? null; 
        $ao      = $b['kode_ao'] ?? null;     
        $search  = trim($b['search'] ?? '');
        $dpdBucket = $b['dpd_bucket'] ?? 'dpd0';
        $tglTagih = $b['tgl_tagih'] ?? 'ALL'; // 🔥 FIX: Set default to ALL
        $page    = $b['page'] ?? 1;
        $limit   = $b['limit'] ?? 10;
        $offset  = ($page - 1) * $limit;

        // 🔥 FIX: Terapkan Filter Produk 127
        $include127 = filter_var($b['include_127'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $whereProduk = !$include127 ? $this->getKppExclusionWhere('t1') : "";

        if (!$closing || !$harian) return $this->send(400, "Parameter kurang."); // 🔥 FIX: Hilangkan validasi !$tglMap

        [$s1, $e1] = $this->getDayRange($closing);
        [$s2, $e2] = $this->getDayRange($harian);

        // 🔥 FIX: Filter DPD Bucket di M-1
        $whereDpd = $this->getDpdWhere('t1.hari_menunggak', $dpdBucket);

        // 🔥 FIX: Korwil mapping
        $kw_start = null; $kw_end = null;
        if ($korwil) {
            switch ($korwil) {
                case 'SEMARANG':   $kw_start = '001'; $kw_end = '007'; break;
                case 'SOLO':       $kw_start = '008'; $kw_end = '014'; break;
                case 'BANYUMAS':   $kw_start = '015'; $kw_end = '021'; break;
                case 'PEKALONGAN': $kw_start = '022'; $kw_end = '028'; break;
            }
        }

        // Rekap utama menampilkan seluruh tanggal dalam bulan. Saat detail
        // dibuka dengan Tgl ALL, jangan batasi ke tanggal harian karena itu
        // membuat total pelunasan detail lebih kecil dari total rekap.
        $detailDueDays = strtoupper((string)$tglTagih) === 'ALL'
            ? range(1, 31)
            : $this->getDueDaysForRequest($harian, $tglTagih);
        $daysStr = implode(',', $detailDueDays);

        $baseQuery = "FROM nominatif t1 
                      LEFT JOIN nominatif t2 ON t1.no_rekening = t2.no_rekening 
                          AND (t2.created BETWEEN :s2 AND :e2)
                      LEFT JOIN kankas kn ON t1.kode_group1 = kn.kode_group1
                      WHERE (t1.created BETWEEN :s1 AND :e1)
                      AND t1.kolektibilitas = 'L' 
                      AND {$t1Saldo} > 0
                      $whereDpd 
                      AND (t2.no_rekening IS NULL OR {$t2Saldo} <= 0)
                      AND DAY(t1.tgl_jatuh_tempo) IN ($daysStr)
                      $whereProduk";

        if ($kc && $kc !== '000') $baseQuery .= " AND t1.kode_cabang = :kc";
        elseif ($korwil && $kw_start && $kw_end) $baseQuery .= " AND t1.kode_cabang BETWEEN :kw_start AND :kw_end";
        if ($kankas) $baseQuery .= " AND t1.kode_group1 = :kankas"; 
        if ($ao) $baseQuery .= " AND " . $this->getAoFilterExistsSql('t1', 'ao_lunas');
        if ($search !== '') $baseQuery .= " AND (t1.no_rekening LIKE :search OR t1.nama_nasabah LIKE :search2 OR t1.nasabah_id LIKE :search3)";

        // Count
        $stmtCnt = $this->pdo->prepare("SELECT COUNT(1) $baseQuery");
        $stmtCnt->bindValue(':s1', $s1); $stmtCnt->bindValue(':e1', $e1);
        $stmtCnt->bindValue(':s2', $s2); $stmtCnt->bindValue(':e2', $e2);
        if ($kc && $kc !== '000') $stmtCnt->bindValue(':kc', $kc);
        elseif ($korwil && $kw_start && $kw_end) { $stmtCnt->bindValue(':kw_start', $kw_start); $stmtCnt->bindValue(':kw_end', $kw_end); }
        if ($kankas) $stmtCnt->bindValue(':kankas', $kankas); 
        if ($ao) $this->bindAoFilter($stmtCnt, $ao, 'ao_lunas');
        if ($search !== '') {
            $stmtCnt->bindValue(':search', "%$search%");
            $stmtCnt->bindValue(':search2', "%$search%");
            $stmtCnt->bindValue(':search3', "%$search%");
        }
        $stmtCnt->execute();
        $total = $stmtCnt->fetchColumn();

        $sqlData = "SELECT t1.nasabah_id, t1.no_rekening, t1.nama_nasabah, 
                           t1.alamat, t1.hp as no_hp, 
                           COALESCE(kn.deskripsi_group1, t1.kode_group1) as kankas,
                           t1.kode_group1 as kode_kankas,
                           COALESCE((SELECT ak.nama_ao
                               FROM ao_kredit ak
                               WHERE TRIM(LEADING '0' FROM TRIM(CAST(ak.kode_kantor AS CHAR))) =
                                     TRIM(LEADING '0' FROM TRIM(CAST(t1.kode_cabang AS CHAR)))
                                 AND (TRIM(CAST(ak.kode_group2 AS CHAR)) = TRIM(CAST(t1.kode_group2 AS CHAR))
                                      OR TRIM(CAST(ak.id_peg AS CHAR)) = TRIM(CAST(t1.kode_group2 AS CHAR)))
                               ORDER BY CASE WHEN TRIM(CAST(ak.kode_group2 AS CHAR)) = TRIM(CAST(t1.kode_group2 AS CHAR)) THEN 0 ELSE 1 END,
                                        ak.id_peg ASC
                               LIMIT 1), 'AO belum terpetakan') as nama_ao,
                           t1.kode_group2 as kode_ao,
                           t1.jml_pinjaman as plafon_lama, 
                           {$t1Saldo} as os_lunas, t1.tgl_realisasi as tgl_lama
                    $baseQuery 
                    ORDER BY {$t1Saldo} DESC 
                    LIMIT :lim OFFSET :off";

        $stmt = $this->pdo->prepare($sqlData);
        $stmt->bindValue(':s1', $s1); $stmt->bindValue(':e1', $e1);
        $stmt->bindValue(':s2', $s2); $stmt->bindValue(':e2', $e2);
        if ($kc && $kc !== '000') $stmt->bindValue(':kc', $kc);
        elseif ($korwil && $kw_start && $kw_end) { $stmt->bindValue(':kw_start', $kw_start); $stmt->bindValue(':kw_end', $kw_end); }
        if ($kankas) $stmt->bindValue(':kankas', $kankas); 
        if ($ao) $this->bindAoFilter($stmt, $ao, 'ao_lunas');
        if ($search !== '') {
            $stmt->bindValue(':search', "%$search%");
            $stmt->bindValue(':search2', "%$search%");
            $stmt->bindValue(':search3', "%$search%");
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $closingDateStr = date('Y-m-d', strtotime($closing));
        $harianDateStr  = date('Y-m-d', strtotime($harian));
        $newLoanByNasabah = [];
        $nasabahIds = array_values(array_unique(array_filter(array_column($rows, 'nasabah_id'), function($id) {
            return $id !== null && $id !== '';
        })));
        if ($nasabahIds) {
            $nasabahPlaceholders = [];
            $nasabahParams = [
                ':s2_new_loan' => $s2,
                ':e2_new_loan' => $e2,
                ':closing_date_new_loan' => $closingDateStr,
                ':harian_date_new_loan' => $harianDateStr,
            ];
            foreach ($nasabahIds as $idx => $nasabahId) {
                $key = ':nasabah_new_loan_' . $idx;
                $nasabahPlaceholders[] = $key;
                $nasabahParams[$key] = $nasabahId;
            }
            $sqlCheck = "SELECT nasabah_id, no_rekening, jml_pinjaman, tgl_realisasi
                         FROM nominatif
                         WHERE created BETWEEN :s2_new_loan AND :e2_new_loan
                           AND nasabah_id IN (" . implode(',', $nasabahPlaceholders) . ")
                           AND tgl_realisasi > :closing_date_new_loan
                           AND tgl_realisasi <= :harian_date_new_loan";
            $stmtCheck = $this->pdo->prepare($sqlCheck);
            foreach ($nasabahParams as $key => $value) $stmtCheck->bindValue($key, $value);
            $stmtCheck->execute();
            foreach ($stmtCheck->fetchAll(PDO::FETCH_ASSOC) as $newLoan) {
                $newLoanByNasabah[$newLoan['nasabah_id']][] = $newLoan;
            }
        }

        foreach ($rows as &$r) {
            $newLoan = null;
            foreach ($newLoanByNasabah[$r['nasabah_id']] ?? [] as $candidate) {
                if ((string)$candidate['no_rekening'] !== (string)$r['no_rekening']) {
                    $newLoan = $candidate;
                    break;
                }
            }

            if ($newLoan) {
                $r['status_lunas'] = 'REFINANCING / Top Up';
                $r['rek_baru']     = $newLoan['no_rekening'];
                $r['plafond_baru'] = $newLoan['jml_pinjaman'];
                $r['tgl_baru']     = $newLoan['tgl_realisasi'];
            } else {
                $r['status_lunas'] = 'PROSPEK (PELUNASAN)';
                $r['rek_baru']     = '-';
                $r['plafond_baru'] = 0;
                $r['tgl_baru']     = '-';
            }
        }

        $this->send(200, "Detail Lunas RR", [
            'pagination' => ['current_page' => $page, 'total_records' => (int)$total, 'total_pages' => ceil($total / $limit)],
            'data' => $rows
        ]);
    }

/*
     * 4. REKAP RR (Summary M-1 vs Actual)
     * Kolom: Total OS, Total NOA.
     * Persen: (OS DPD=0 / Total OS) * 100
     */
    public function getRekapRr($input = null) {
        set_time_limit(300); ini_set('memory_limit', '1024M');

        $b = is_array($input) ? $input : [];
        $closing = $b['closing_date'] ?? null;
        $harian  = $b['harian_date'] ?? null;
        $userKode = str_pad((string)($b['kode_kantor'] ?? '000'), 3, '0', STR_PAD_LEFT);
        $kc      = $userKode !== '000' ? $userKode : null;
        $korwil  = strtoupper(trim((string)($b['korwil'] ?? '')));
        $kwStart = null;
        $kwEnd = null;
        switch ($korwil) {
            case 'SEMARANG':   $kwStart = '001'; $kwEnd = '007'; break;
            case 'SOLO':       $kwStart = '008'; $kwEnd = '014'; break;
            case 'BANYUMAS':   $kwStart = '015'; $kwEnd = '021'; break;
            case 'PEKALONGAN': $kwStart = '022'; $kwEnd = '028'; break;
            default: $korwil = '';
        }
        $saldoCol = $this->getSaldoColumn($b);
        $saldoExpr = "COALESCE({$saldoCol}, 0)";
        $t2Saldo = "COALESCE(t2.{$saldoCol}, 0)";

        if (!$closing || !$harian) return $this->send(400, "Tanggal wajib diisi.");

        [$s1, $e1] = $this->getDayRange($closing);
        [$s2, $e2] = $this->getDayRange($harian);

        // Konsolidasi dan Korwil diringkas per cabang. Pada satu cabang,
        // breakdown dapat dipilih per Kankas atau AO Kredit. Cabang tanpa
        // master Kankas otomatis memakai AO agar tabel tidak kosong.
        $isPusat = !$kc;
        $requestedBreakdown = strtoupper(trim((string)($b['breakdown_by'] ?? 'KANKAS')));
        if (!in_array($requestedBreakdown, ['KANKAS', 'AO'], true)) $requestedBreakdown = 'KANKAS';
        $hasKankas = false;
        if ($kc) {
            $stmtHasKankas = $this->pdo->prepare("SELECT EXISTS(
                SELECT 1
                FROM kankas
                WHERE kode_kantor = :kc_has_kankas
                  AND kode_group1 <> CONCAT(:kc_main, '000')
                LIMIT 1
            )");
            $stmtHasKankas->bindValue(':kc_has_kankas', $kc);
            $stmtHasKankas->bindValue(':kc_main', $kc);
            $stmtHasKankas->execute();
            $hasKankas = (bool)$stmtHasKankas->fetchColumn();
        }
        $effectiveBreakdown = $isPusat
            ? 'CABANG'
            : (($requestedBreakdown === 'AO' || !$hasKankas) ? 'AO' : 'KANKAS');
        $groupByCol = $isPusat
            ? 'kode_cabang'
            : ($effectiveBreakdown === 'AO' ? 'kode_group2' : 'kode_group1');

        // 1. QUERY M-1 (CLOSING)
        // 🔥 FIX: all_noa diisi dengan jumlah rekening yang masuk kriteria Lancar/RR
        $sqlM1 = "SELECT 
                    $groupByCol as grp,
                    SUM(CASE WHEN COALESCE(hari_menunggak, 0) = 0 AND kolektibilitas = 'L' THEN 1 ELSE 0 END) as all_noa,
                    SUM({$saldoExpr}) as all_os,
                    SUM(CASE WHEN COALESCE(hari_menunggak, 0) = 0 AND kolektibilitas = 'L' THEN {$saldoExpr} ELSE 0 END) as lancar_os
                  FROM nominatif
                  WHERE created BETWEEN :s1 AND :e1 
                  AND {$saldoExpr} > 0";
                  
        if ($kc) $sqlM1 .= " AND kode_cabang = :kc";
        elseif ($kwStart && $kwEnd) $sqlM1 .= " AND kode_cabang BETWEEN :kw_start AND :kw_end";
        $sqlM1 .= " GROUP BY $groupByCol";

        $stmt1 = $this->pdo->prepare($sqlM1);
        $stmt1->bindValue(':s1', $s1); $stmt1->bindValue(':e1', $e1);
        if ($kc) $stmt1->bindValue(':kc', $kc);
        elseif ($kwStart && $kwEnd) { $stmt1->bindValue(':kw_start', $kwStart); $stmt1->bindValue(':kw_end', $kwEnd); }
        $stmt1->execute();
        $dataM1 = $stmt1->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

        // 2. QUERY ACTUAL (HARIAN)
        // 🔥 FIX: all_noa diisi dengan jumlah rekening yang masuk kriteria Lancar/RR
        $sqlCur = "SELECT 
                    $groupByCol as grp,
                    SUM(CASE WHEN COALESCE(hari_menunggak, 0) = 0 AND kolektibilitas = 'L' THEN 1 ELSE 0 END) as all_noa,
                    SUM({$saldoExpr}) as all_os,
                    SUM(CASE WHEN COALESCE(hari_menunggak, 0) = 0 AND kolektibilitas = 'L' THEN {$saldoExpr} ELSE 0 END) as lancar_os
                   FROM nominatif
                   WHERE created BETWEEN :s2 AND :e2 
                   AND {$saldoExpr} > 0";

        if ($kc) $sqlCur .= " AND kode_cabang = :kc";
        elseif ($kwStart && $kwEnd) $sqlCur .= " AND kode_cabang BETWEEN :kw_start AND :kw_end";
        $sqlCur .= " GROUP BY $groupByCol";

        $stmt2 = $this->pdo->prepare($sqlCur);
        $stmt2->bindValue(':s2', $s2); $stmt2->bindValue(':e2', $e2);
        if ($kc) $stmt2->bindValue(':kc', $kc);
        elseif ($kwStart && $kwEnd) { $stmt2->bindValue(':kw_start', $kwStart); $stmt2->bindValue(':kw_end', $kwEnd); }
        $stmt2->execute();
        $dataCur = $stmt2->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

        // Delta nominal/NOA adalah arus rekening yang keluar dari RR:
        // lancar pada closing M-1 lalu menunggak pada actual. Nominal memakai
        // saldo actual agar menunjukkan eksposur migrasi yang masih berjalan.
        $migrationGroupExpr = $isPusat
            ? 't2.kode_cabang'
            : ($effectiveBreakdown === 'AO' ? 't2.kode_group2' : 't2.kode_group1');
        $migrationSql = "SELECT migration.grp,
                                COUNT(*) AS migrasi_noa,
                                SUM(migration.migrasi_os) AS migrasi_os
                         FROM (
                             SELECT {$migrationGroupExpr} AS grp,
                                    t2.no_rekening,
                                    MAX({$t2Saldo}) AS migrasi_os
                             FROM nominatif t2
                             WHERE t2.created BETWEEN :sm2 AND :em2
                               AND {$t2Saldo} > 0
                               AND t2.hari_menunggak > 0
                               AND EXISTS (
                                   SELECT 1
                                   FROM nominatif t1_mig
                                   WHERE t1_mig.no_rekening = t2.no_rekening
                                     AND t1_mig.created BETWEEN :sm1 AND :em1
                                     AND COALESCE(t1_mig.{$saldoCol}, 0) > 0
                                     AND COALESCE(t1_mig.kolektibilitas, '') = 'L'
                                     AND COALESCE(t1_mig.hari_menunggak, 0) = 0
                               )";

        if ($kc) $migrationSql .= " AND t2.kode_cabang = :kc_mig";
        elseif ($kwStart && $kwEnd) $migrationSql .= " AND t2.kode_cabang BETWEEN :kw_start_mig AND :kw_end_mig";
        $migrationSql .= " GROUP BY t2.no_rekening, {$migrationGroupExpr}
                         ) migration
                         GROUP BY migration.grp";

        $stmtMigration = $this->pdo->prepare($migrationSql);
        $stmtMigration->bindValue(':sm1', $s1);
        $stmtMigration->bindValue(':em1', $e1);
        $stmtMigration->bindValue(':sm2', $s2);
        $stmtMigration->bindValue(':em2', $e2);
        if ($kc) $stmtMigration->bindValue(':kc_mig', $kc);
        elseif ($kwStart && $kwEnd) {
            $stmtMigration->bindValue(':kw_start_mig', $kwStart);
            $stmtMigration->bindValue(':kw_end_mig', $kwEnd);
        }
        $stmtMigration->execute();
        $dataMigrasi = $stmtMigration->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

        // 3. FETCH MASTER NAMA
        $namaMap = [];
        $aoIdentity = ['canonical_by_source' => [], 'names_by_canonical' => []];
        if ($isPusat) {
            try {
                $stmtN = $this->pdo->query("SELECT kode_kantor, nama_kantor FROM kode_kantor");
                while ($r = $stmtN->fetch(PDO::FETCH_ASSOC)) $namaMap[$r['kode_kantor']] = $r['nama_kantor'];
            } catch (Exception $e) {}
        } elseif ($effectiveBreakdown === 'AO') {
            $aoIdentity = $this->getAoIdentityMapForOffice((string)$kc);
            $namaMap = $aoIdentity['names_by_canonical'];

            // Snapshot yang berbeda bisa menyimpan group2 sebagai kode AO
            // lama atau id_peg. Rekey agregatnya sebelum menghitung delta agar
            // satu AO tetap menjadi satu baris tanpa join yang menggandakan saldo.
            $canonicalizeAoGroups = static function (array $groups, array $canonicalBySource): array {
                $merged = [];
                foreach ($groups as $sourceCode => $metrics) {
                    $source = trim((string)$sourceCode);
                    $canonical = $canonicalBySource[$source] ?? $source;
                    if (!isset($merged[$canonical])) {
                        $merged[$canonical] = $metrics;
                        continue;
                    }
                    foreach ($metrics as $field => $value) {
                        $merged[$canonical][$field] = (float)($merged[$canonical][$field] ?? 0) + (float)$value;
                    }
                }
                return $merged;
            };
            $dataM1 = $canonicalizeAoGroups($dataM1, $aoIdentity['canonical_by_source']);
            $dataCur = $canonicalizeAoGroups($dataCur, $aoIdentity['canonical_by_source']);
            $dataMigrasi = $canonicalizeAoGroups($dataMigrasi, $aoIdentity['canonical_by_source']);
        } else {
            try {
                $stmtN = $this->pdo->prepare("SELECT kode_group1, deskripsi_group1 FROM kankas WHERE kode_group1 LIKE ?");
                $stmtN->execute([$userKode . '%']);
                while ($r = $stmtN->fetch(PDO::FETCH_ASSOC)) $namaMap[$r['kode_group1']] = $r['deskripsi_group1'];
            } catch (Exception $e) {}
        }

        // 4. MENGGABUNGKAN DATA M-1 DAN ACTUAL
        $finalData = [];
        $allKeys = array_unique(array_merge(array_keys($dataM1), array_keys($dataCur), array_keys($dataMigrasi)));

        $grandTotal = [
            'm1_all_noa' => 0, 'm1_all_os' => 0, 'm1_lancar_os' => 0,
            'cur_all_noa' => 0, 'cur_all_os' => 0, 'cur_lancar_os' => 0,
            'delta_noa' => 0, 'delta_os' => 0, 'delta_os_lancar' => 0,
            'migrasi_noa' => 0, 'migrasi_os' => 0,
            'm1_pct' => 0, 'cur_pct' => 0, 'delta_pct' => 0
        ];

        foreach ($allKeys as $grpId) {
            if (!$grpId) continue; 

            $nama = $namaMap[$grpId] ?? ($isPusat
                ? "Kc. $grpId"
                : ($effectiveBreakdown === 'AO' ? "AO $grpId" : "Kas $grpId"));
            
            $m1  = $dataM1[$grpId] ?? ['all_noa'=>0, 'all_os'=>0, 'lancar_os'=>0];
            $cur = $dataCur[$grpId] ?? ['all_noa'=>0, 'all_os'=>0, 'lancar_os'=>0];
            $migration = $dataMigrasi[$grpId] ?? ['migrasi_noa'=>0, 'migrasi_os'=>0];
            $m1AllOs = (float)$m1['all_os'];
            $curAllOs = (float)$cur['all_os'];

            $m1LancarOs = (float)$m1['lancar_os'];
            $curLancarOs = (float)$cur['lancar_os'];
            $migrasiNoa = (int)$migration['migrasi_noa'];
            $migrasiOs = (float)$migration['migrasi_os'];
            $deltaNoa = -$migrasiNoa;
            $deltaOsLancar = -$migrasiOs;

            // Kalkulasi persentase RR per Cabang/Kankas
            $m1Pct  = $m1AllOs > 0 ? ($m1LancarOs / $m1AllOs) * 100 : 0;
            $curPct = $curAllOs > 0 ? ($curLancarOs / $curAllOs) * 100 : 0;

            $finalData[] = [
                'kode' => $grpId,
                'nama' => $nama,
                
                'm1_all_noa'    => (int)$m1['all_noa'],
                'm1_all_os'     => $m1AllOs,
                'm1_lancar_os'  => $m1LancarOs, 
                'm1_pct'        => round($m1Pct, 2),
                
                'cur_all_noa'   => (int)$cur['all_noa'],
                'cur_all_os'    => $curAllOs,
                'cur_lancar_os' => $curLancarOs, 
                'cur_pct'       => round($curPct, 2),

                'delta_noa'       => $deltaNoa,
                'delta_os'        => $curAllOs - $m1AllOs,
                'delta_os_lancar' => $deltaOsLancar,
                'migrasi_noa'     => $migrasiNoa,
                'migrasi_os'      => $migrasiOs,
                'delta_pct'       => round($curPct - $m1Pct, 2)
            ];

            // Akumulasi Grand Total
            $grandTotal['m1_all_noa']   += (int)$m1['all_noa'];
            $grandTotal['m1_all_os']    += $m1AllOs;
            $grandTotal['m1_lancar_os'] += $m1LancarOs;

            $grandTotal['cur_all_noa']   += (int)$cur['all_noa'];
            $grandTotal['cur_all_os']    += $curAllOs;
            $grandTotal['cur_lancar_os'] += $curLancarOs;

            $grandTotal['delta_noa']       += $deltaNoa;
            $grandTotal['delta_os_lancar'] += $deltaOsLancar;
            $grandTotal['migrasi_noa']     += $migrasiNoa;
            $grandTotal['migrasi_os']      += $migrasiOs;
        }

        // Urutkan ASC by Kode
        usort($finalData, function($a, $b) { return strcmp($a['kode'], $b['kode']); });

        // Kalkulasi Persentase Grand Total
        $gtM1Pct  = $grandTotal['m1_all_os'] > 0 ? ($grandTotal['m1_lancar_os'] / $grandTotal['m1_all_os']) * 100 : 0;
        $gtCurPct = $grandTotal['cur_all_os'] > 0 ? ($grandTotal['cur_lancar_os'] / $grandTotal['cur_all_os']) * 100 : 0;

        $grandTotal['m1_pct']          = round($gtM1Pct, 2);
        $grandTotal['cur_pct']         = round($gtCurPct, 2);
        $grandTotal['delta_os']        = $grandTotal['cur_all_os'] - $grandTotal['m1_all_os'];
        $grandTotal['delta_pct']       = round($grandTotal['cur_pct'] - $grandTotal['m1_pct'], 2);

        $this->send(200, "Sukses", [
            'meta' => [
                'level'      => $isPusat ? 'PUSAT' : 'CABANG',
                'label_kode' => $isPusat ? 'KODE CABANG' : ($effectiveBreakdown === 'AO' ? 'KODE AO' : 'KODE KANKAS'),
                'label_nama' => $isPusat ? 'NAMA CABANG' : ($effectiveBreakdown === 'AO' ? 'NAMA AO KREDIT' : 'NAMA KANKAS'),
                'breakdown_by' => $effectiveBreakdown,
                'requested_breakdown' => $requestedBreakdown,
                'has_kankas' => $hasKankas,
                'hitung_berdasarkan' => $saldoCol
            ],
            'grand_total' => $grandTotal,
            'data'        => $finalData
        ]);
    }

    /**
     * 1. REKAP UTAMA OTP BUCKET (Group by Tgl Jatuh Tempo + Migration)
     */
    public function getRekapOtpBucket($input = null) {
        set_time_limit(300); ini_set('memory_limit', '1024M');

        $b = is_array($input) ? $input : [];
        $closing = $b['closing_date'] ?? null;
        $harian  = $b['harian_date'] ?? null;
        $kc      = !empty($b['kode_kantor']) ? str_pad($b['kode_kantor'], 3, '0', STR_PAD_LEFT) : null;
        $korwil  = !empty($b['korwil']) ? strtoupper($b['korwil']) : null;
        $kankas  = !empty($b['kode_kankas']) ? $b['kode_kankas'] : null; // 🔥 FIX: Tangkap filter kankas
        $typeB   = $b['type_bucket'] ?? 'fe_all'; // fe_all, 31-60, 61-90
        $saldoCol = $this->getSaldoColumn($b, 'saldo_bank');
        $include127 = filter_var($b['include_127'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $whereKpp = $include127 ? '' : $this->getKppExclusionWhere();

        if (!$closing || !$harian) return $this->send(400, "Tanggal wajib diisi.");

        [$s1, $e1] = $this->getDayRange($closing);
        [$s2, $e2] = $this->getDayRange($harian);

        $curTime  = strtotime($harian);
        $curMonth = date('n', $curTime);
        $curYear  = date('Y', $curTime);

        $kw_start = null; $kw_end = null;
        if ($korwil) {
            switch ($korwil) {
                case 'SEMARANG':   $kw_start = '001'; $kw_end = '007'; break;
                case 'SOLO':       $kw_start = '008'; $kw_end = '014'; break;
                case 'BANYUMAS':   $kw_start = '015'; $kw_end = '021'; break;
                case 'PEKALONGAN': $kw_start = '022'; $kw_end = '028'; break;
            }
        }

        // Tentukan Filter Bucket di M-1
        $whereBucket = "AND hari_menunggak BETWEEN 31 AND 90"; 
        if ($typeB === '31-60') $whereBucket = "AND hari_menunggak BETWEEN 31 AND 60";
        elseif ($typeB === '61-90') $whereBucket = "AND hari_menunggak BETWEEN 61 AND 90";

        // AMBIL DATA CLOSING (M1)
        $sqlM1 = "SELECT no_rekening, {$saldoCol} AS baki_debet, hari_menunggak as dpd_ori, DAY(tgl_jatuh_tempo) as tgl_ori 
                  FROM nominatif 
                  WHERE created BETWEEN :s1 AND :e1 
                  AND COALESCE({$saldoCol}, 0) > 0
                  {$whereKpp}
                  $whereBucket"; 
        
        if ($kc && $kc !== '000') $sqlM1 .= " AND kode_cabang = :kc";
        elseif ($korwil && $kw_start && $kw_end) $sqlM1 .= " AND kode_cabang BETWEEN :kw_start AND :kw_end";
        if ($kankas) $sqlM1 .= " AND kode_group1 = :kankas"; // 🔥 FIX: Filter kankas di rekap

        $stmt1 = $this->pdo->prepare($sqlM1);
        $stmt1->bindValue(':s1', $s1); $stmt1->bindValue(':e1', $e1);
        if ($kc && $kc !== '000') $stmt1->bindValue(':kc', $kc);
        elseif ($korwil && $kw_start && $kw_end) { $stmt1->bindValue(':kw_start', $kw_start); $stmt1->bindValue(':kw_end', $kw_end); }
        if ($kankas) $stmt1->bindValue(':kankas', $kankas); // 🔥 FIX: Bind kankas
        $stmt1->execute();
        $dataM1 = $stmt1->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

        // AMBIL DATA HARIAN (CURRENT)
        $sqlCur = "SELECT no_rekening, {$saldoCol} AS baki_debet, hari_menunggak 
                   FROM nominatif 
                   WHERE created BETWEEN :s2 AND :e2
                   {$whereKpp}";
        if ($kc && $kc !== '000') $sqlCur .= " AND kode_cabang = :kc";
        elseif ($korwil && $kw_start && $kw_end) $sqlCur .= " AND kode_cabang BETWEEN :kw_start AND :kw_end";
        if ($kankas) $sqlCur .= " AND kode_group1 = :kankas"; // 🔥 FIX: Filter kankas di current

        $stmt2 = $this->pdo->prepare($sqlCur);
        $stmt2->bindValue(':s2', $s2); $stmt2->bindValue(':e2', $e2);
        if ($kc && $kc !== '000') $stmt2->bindValue(':kc', $kc);
        elseif ($korwil && $kw_start && $kw_end) { $stmt2->bindValue(':kw_start', $kw_start); $stmt2->bindValue(':kw_end', $kw_end); }
        if ($kankas) $stmt2->bindValue(':kankas', $kankas); // 🔥 FIX: Bind kankas
        $stmt2->execute();
        $dataCur = $stmt2->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

        // INISIALISASI BUCKET TANGGAL (1 - 31)
        $report = [];
        for ($i = 1; $i <= 31; $i++) {
            $report[$i] = [
                'tgl' => $i, 'm1_noa' => 0, 'm1_os' => 0,
                'btc_noa' => 0, 'btc_os' => 0, 'btc_pct' => 0,
                'backflow_noa' => 0, 'backflow_os' => 0, 'backflow_pct' => 0,
                'stay_noa' => 0, 'stay_os' => 0, 'stay_pct' => 0,
                'migrasi_noa' => 0, 'migrasi_os' => 0, 'migrasi_pct' => 0,
                'angsuran_os' => 0,
                'runoff_noa' => 0, 'runoff_os' => 0, 'runoff_pct' => 0
            ];
        }

        $grandTotal = [
            'm1_noa'=>0, 'm1_os'=>0, 'btc_noa'=>0, 'btc_os'=>0, 'btc_pct'=>0,
            'backflow_noa'=>0, 'backflow_os'=>0, 'backflow_pct'=>0,
            'stay_noa'=>0, 'stay_os'=>0, 'stay_pct'=>0,
            'migrasi_noa'=>0, 'migrasi_os'=>0, 'migrasi_pct'=>0,
            'angsuran_os'=>0,
            'runoff_noa'=>0, 'runoff_os'=>0, 'runoff_pct'=>0
        ];

        foreach ($dataM1 as $norek => $row) {
            $tglOri = (int)$row['tgl_ori']; 
            if ($tglOri < 1 || $tglOri > 31) continue;
            
            // Gunakan fungsi map tanggal yang Anda miliki
            $tglMap = $this->getMappedDay($tglOri, $curMonth, $curYear);
            $dpdOri = (int)$row['dpd_ori']; 
            $osM1   = (float)$row['baki_debet'];

            // Tentukan dynamic limit per nasabah
            if ($dpdOri >= 31 && $dpdOri <= 60) { $minB = 31; $maxB = 60; }
            else { $minB = 61; $maxB = 90; }

            $report[$tglMap]['m1_noa']++; $report[$tglMap]['m1_os'] += $osM1;
            $grandTotal['m1_noa']++; $grandTotal['m1_os'] += $osM1;

            if (!isset($dataCur[$norek])) {
                // Tidak ada di data harian = LUNAS
                $report[$tglMap]['runoff_noa']++; $report[$tglMap]['runoff_os'] += $osM1;
                $grandTotal['runoff_noa']++; $grandTotal['runoff_os'] += $osM1;
            } else {
                $osCur  = (float)$dataCur[$norek]['baki_debet'];
                $dpdCur = (int)$dataCur[$norek]['hari_menunggak'];

                if ($osCur <= 0) {
                    // Baki debet = 0 = LUNAS
                    $report[$tglMap]['runoff_noa']++; $report[$tglMap]['runoff_os'] += $osM1;
                    $grandTotal['runoff_noa']++; $grandTotal['runoff_os'] += $osM1;
                } else {
                    // 🔥 FIX: Pakai osCur (actual) bukan osM1 untuk OS kolom migrasi
                    if ($dpdCur == 0) {
                        $report[$tglMap]['btc_noa']++; $report[$tglMap]['btc_os'] += $osCur;
                        $grandTotal['btc_noa']++; $grandTotal['btc_os'] += $osCur;
                    } elseif ($dpdCur > 0 && $dpdCur < $minB) {
                        $report[$tglMap]['backflow_noa']++; $report[$tglMap]['backflow_os'] += $osCur;
                        $grandTotal['backflow_noa']++; $grandTotal['backflow_os'] += $osCur;
                    } elseif ($dpdCur >= $minB && $dpdCur <= $maxB) {
                        $report[$tglMap]['stay_noa']++; $report[$tglMap]['stay_os'] += $osCur;
                        $grandTotal['stay_noa']++; $grandTotal['stay_os'] += $osCur;
                    } elseif ($dpdCur > $maxB) {
                        $report[$tglMap]['migrasi_noa']++; $report[$tglMap]['migrasi_os'] += $osCur;
                        $grandTotal['migrasi_noa']++; $grandTotal['migrasi_os'] += $osCur;
                    }

                    // 🔥 Kolom ANGSURAN = selisih (osM1 - osCur) jika ada pengurangan
                    if ($osCur < $osM1) {
                        $selisih = $osM1 - $osCur;
                        $report[$tglMap]['angsuran_os'] += $selisih;
                        $grandTotal['angsuran_os'] += $selisih;
                    }
                }
            }
        }

        // Kalkulasi Persentase
        $calcPct = function($val, $tot) { return $tot > 0 ? round(($val / $tot) * 100, 2) : 0; };
        
        foreach ($report as &$r) {
            $r['btc_pct']      = $calcPct($r['btc_os'], $r['m1_os']);
            $r['backflow_pct'] = $calcPct($r['backflow_os'], $r['m1_os']);
            $r['stay_pct']     = $calcPct($r['stay_os'], $r['m1_os']);
            $r['migrasi_pct']  = $calcPct($r['migrasi_os'], $r['m1_os']);
            $r['runoff_pct']   = $calcPct($r['runoff_os'], $r['m1_os']);
        }

        $grandTotal['btc_pct']      = $calcPct($grandTotal['btc_os'], $grandTotal['m1_os']);
        $grandTotal['backflow_pct'] = $calcPct($grandTotal['backflow_os'], $grandTotal['m1_os']);
        $grandTotal['stay_pct']     = $calcPct($grandTotal['stay_os'], $grandTotal['m1_os']);
        $grandTotal['migrasi_pct']  = $calcPct($grandTotal['migrasi_os'], $grandTotal['m1_os']);
        $grandTotal['runoff_pct']   = $calcPct($grandTotal['runoff_os'], $grandTotal['m1_os']);

        return $this->send(200, "Sukses Rekap OTP Per Tanggal & Migration", [
            'meta' => ['m1' => $closing, 'cur' => $harian, 'type_bucket' => $typeB, 'hitung_berdasarkan' => $saldoCol, 'include_127' => $include127],
            'grand_total' => $grandTotal,
            'data' => array_values($report)
        ]);
    }

    /**
     * 2. DETAIL DATA OTP BUCKET (Filter per Tanggal Tagih + Status Migration)
     */
    public function getDetailOtpBucket($input = null) {
        $b = is_array($input) ? $input : [];
        $saldoCol = $this->getSaldoColumn($b, 'saldo_bank');
        $include127 = filter_var($b['include_127'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $whereKpp = $include127 ? '' : $this->getKppExclusionWhere('t1');
        $closing = $b['closing_date'] ?? null;
        $harian  = $b['harian_date'] ?? null;
        $kc      = !empty($b['kode_kantor']) ? str_pad($b['kode_kantor'], 3, '0', STR_PAD_LEFT) : null;
        $korwil  = !empty($b['korwil']) ? strtoupper($b['korwil']) : null;
        $kankas  = $b['kode_kankas'] ?? null; 
        $ao      = $b['kode_ao'] ?? null;
        $search  = trim($b['search'] ?? '');
        
        $tglMap  = isset($b['tgl_tagih']) ? (int)$b['tgl_tagih'] : null;
        $typeB   = $b['type_bucket'] ?? 'fe_all'; 
        $status  = strtoupper($b['status'] ?? 'ALL'); 
        $page    = $b['page'] ?? 1;
        $limit   = $b['limit'] ?? 10;
        $offset  = ($page - 1) * $limit;

        if (!$closing || !$harian) return $this->send(400, "Data kurang lengkap.");

        [$s1, $e1] = $this->getDayRange($closing);
        [$s2, $e2] = $this->getDayRange($harian);

        // Logika Map Hari
        $daysStr = "1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,16,17,18,19,20,21,22,23,24,25,26,27,28,29,30,31";
        if ($tglMap) {
            $curTime = strtotime($harian);
            $month = date('n', $curTime); $year = date('Y', $curTime);
            $includedDays = [];
            for ($d = 1; $d <= 31; $d++) {
                if ($this->getMappedDay($d, $month, $year) == $tglMap) {
                    $includedDays[] = $d;
                }
            }
            if (!empty($includedDays)) $daysStr = implode(',', $includedDays);
            else $daysStr = $tglMap;
        }

        $kw_start = null; $kw_end = null;
        if ($korwil) {
            switch ($korwil) {
                case 'SEMARANG':   $kw_start = '001'; $kw_end = '007'; break;
                case 'SOLO':       $kw_start = '008'; $kw_end = '014'; break;
                case 'BANYUMAS':   $kw_start = '015'; $kw_end = '021'; break;
                case 'PEKALONGAN': $kw_start = '022'; $kw_end = '028'; break;
            }
        }

        // Tentukan Filter Type Bucket Asal (M-1)
        $whereBucket = "AND t1.hari_menunggak BETWEEN 31 AND 90"; 
        if ($typeB === '31-60') $whereBucket = "AND t1.hari_menunggak BETWEEN 31 AND 60";
        elseif ($typeB === '61-90') $whereBucket = "AND t1.hari_menunggak BETWEEN 61 AND 90";

        // Filter Logic Roll Rate / Migration Status pakai SQL Logic Aman
        $joinType = "LEFT JOIN";
        $whereStatus = "";
        
        if ($status === 'RUNOFF') {
            $whereStatus = "AND (t2.no_rekening IS NULL OR COALESCE(t2.{$saldoCol}, 0) <= 0)";
        } elseif ($status === 'BTC') {
            $joinType = "JOIN";
            $whereStatus = "AND COALESCE(t2.{$saldoCol}, 0) > 0 AND t2.hari_menunggak = 0";
        } elseif ($status === 'BACKFLOW') {
            $joinType = "JOIN";
            $whereStatus = "AND COALESCE(t2.{$saldoCol}, 0) > 0 AND (
                (t1.hari_menunggak BETWEEN 31 AND 60 AND t2.hari_menunggak > 0 AND t2.hari_menunggak < 31) 
                OR 
                (t1.hari_menunggak BETWEEN 61 AND 90 AND t2.hari_menunggak > 0 AND t2.hari_menunggak < 61)
            )";
        } elseif ($status === 'STAY') {
            $joinType = "JOIN";
            $whereStatus = "AND COALESCE(t2.{$saldoCol}, 0) > 0 AND (
                (t1.hari_menunggak BETWEEN 31 AND 60 AND t2.hari_menunggak BETWEEN 31 AND 60) 
                OR 
                (t1.hari_menunggak BETWEEN 61 AND 90 AND t2.hari_menunggak BETWEEN 61 AND 90)
            )";
        } elseif ($status === 'MIGRASI') {
            $joinType = "JOIN";
            $whereStatus = "AND COALESCE(t2.{$saldoCol}, 0) > 0 AND (
                (t1.hari_menunggak BETWEEN 31 AND 60 AND t2.hari_menunggak > 60) 
                OR 
                (t1.hari_menunggak BETWEEN 61 AND 90 AND t2.hari_menunggak > 90)
            )";
        }

        // Base Query 
        $baseQuery = "FROM nominatif t1 
                      $joinType nominatif t2 ON t1.no_rekening = t2.no_rekening 
                          AND (t2.created BETWEEN :s2 AND :e2)
                      LEFT JOIN ao_kredit ao ON t1.kode_group2 = ao.kode_group2
                      LEFT JOIN tabungan tb ON COALESCE(NULLIF(TRIM(t2.norek_tabungan), ''), t1.norek_tabungan) = tb.no_rekening
                      LEFT JOIN kankas kn ON t1.kode_group1 = kn.kode_group1
                      LEFT JOIN (
                          SELECT 
                              no_rekening,
                              MAX(CASE WHEN DATE_FORMAT(tgl_trans, '%Y-%m') = DATE_FORMAT('$harian', '%Y-%m') THEN tgl_trans END) as tgl_trans_sekarang,
                              SUM(CASE WHEN DATE_FORMAT(tgl_trans, '%Y-%m') = DATE_FORMAT('$harian', '%Y-%m') THEN (COALESCE(angsuran_pokok, 0) + COALESCE(angsuran_bunga, 0) - COALESCE(diskon_bunga, 0)) ELSE 0 END) as total_bayar_sekarang,
                              MAX(CASE WHEN DATE_FORMAT(tgl_trans, '%Y-%m') = DATE_FORMAT(DATE_SUB('$harian', INTERVAL 1 MONTH), '%Y-%m') THEN tgl_trans END) as tgl_trans_lalu,
                              SUM(CASE WHEN DATE_FORMAT(tgl_trans, '%Y-%m') = DATE_FORMAT(DATE_SUB('$harian', INTERVAL 1 MONTH), '%Y-%m') THEN (COALESCE(angsuran_pokok, 0) + COALESCE(angsuran_bunga, 0) - COALESCE(diskon_bunga, 0)) ELSE 0 END) as total_bayar_lalu
                          FROM transaksi_kredit
                          WHERE tgl_trans >= DATE_FORMAT(DATE_SUB('$harian', INTERVAL 1 MONTH), '%Y-%m-01')
                          GROUP BY no_rekening
                      ) trx ON t1.no_rekening = trx.no_rekening
                      WHERE (t1.created BETWEEN :s1 AND :e1)
                      AND COALESCE(t1.{$saldoCol}, 0) > 0
                      {$whereKpp}
                      AND DAY(t1.tgl_jatuh_tempo) IN ($daysStr)
                      $whereBucket
                      $whereStatus";
        
        if ($kc && $kc !== '000') $baseQuery .= " AND t1.kode_cabang = :kc";
        elseif ($korwil && $kw_start && $kw_end) $baseQuery .= " AND t1.kode_cabang BETWEEN :kw_start AND :kw_end";
        
        if ($kankas) $baseQuery .= " AND t1.kode_group1 = :kankas"; 
        if ($ao) $baseQuery .= " AND t1.kode_group2 = :ao";
        if ($search !== '') $baseQuery .= " AND (t1.no_rekening LIKE :search OR t1.nama_nasabah LIKE :search2)";

        $bindParams = function($stmt) use ($s1, $e1, $s2, $e2, $kc, $korwil, $kw_start, $kw_end, $kankas, $ao, $search) {
            $stmt->bindValue(':s1', $s1); $stmt->bindValue(':e1', $e1);
            $stmt->bindValue(':s2', $s2); $stmt->bindValue(':e2', $e2);
            if ($kc && $kc !== '000') $stmt->bindValue(':kc', $kc);
            elseif ($korwil && $kw_start && $kw_end) { $stmt->bindValue(':kw_start', $kw_start); $stmt->bindValue(':kw_end', $kw_end); }
            if ($kankas) $stmt->bindValue(':kankas', $kankas); 
            if ($ao) $stmt->bindValue(':ao', $ao);
            if ($search !== '') { $stmt->bindValue(':search', "%$search%"); $stmt->bindValue(':search2', "%$search%"); }
        };

        // Count Total Row
        $stmtCnt = $this->pdo->prepare("SELECT COUNT(1) $baseQuery");
        $bindParams($stmtCnt);
        $stmtCnt->execute();
        $total = $stmtCnt->fetchColumn();

        $cols = "t1.no_rekening, t1.nama_nasabah, t1.hari_menunggak as dpd_m1,
                 t1.alamat, t1.hp as no_hp, 
                 COALESCE(kn.deskripsi_group1, t1.kode_group1) as kankas,
                 t1.kode_group1,
            tb.saldo_akhir as tabungan,
                 COALESCE(ao.nama_ao, t1.kode_group2) as nama_ao,
                 t1.kode_group2,
                 t1.tgl_jatuh_tempo, t1.jml_pinjaman, t1.jml_angsuran,
                 t1.suku_bunga_per_tahun, t1.type_kredit, t1.tgl_realisasi,
                 COALESCE(t2.tgl_jatuh_tempo, t1.tgl_jatuh_tempo) AS status_tgl_jatuh_tempo,
                 COALESCE(t2.jml_pinjaman, t1.jml_pinjaman, 0) AS status_jml_pinjaman,
                 COALESCE(t2.jml_angsuran, t1.jml_angsuran, 0) AS status_jml_angsuran,
                 COALESCE(t2.suku_bunga_per_tahun, t1.suku_bunga_per_tahun, 0) AS status_suku_bunga_per_tahun,
                 COALESCE(t2.type_kredit, t1.type_kredit, '') AS status_type_kredit,
                 COALESCE(t2.tgl_realisasi, t1.tgl_realisasi) AS status_tgl_realisasi,
                 COALESCE(t1.{$saldoCol}, 0) as os_m1, 
                 COALESCE(t2.{$saldoCol}, 0) as os_curr, 
                 COALESCE(t2.hari_menunggak, 0) as dpd_curr,
                 t2.kolektibilitas,
                 t2.tunggakan_pokok,
                 t2.tunggakan_bunga,
                 t2.hari_menunggak_pokok as dpd_pokok,
                 t2.hari_menunggak_bunga as dpd_bunga,
                 (COALESCE(t2.tunggakan_pokok, 0) + COALESCE(t2.tunggakan_bunga, 0)) as totung,
                 trx.tgl_trans_sekarang,
                 COALESCE(trx.total_bayar_sekarang, 0) as total_bayar_sekarang,
                 trx.tgl_trans_lalu,
                 COALESCE(trx.total_bayar_lalu, 0) as total_bayar_lalu";
        
        $sqlData = "SELECT $cols $baseQuery ORDER BY COALESCE(t1.{$saldoCol}, 0) DESC LIMIT :lim OFFSET :off";
        $stmt = $this->pdo->prepare($sqlData);
        $bindParams($stmt);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$r) {
            $osM1 = (float)$r['os_m1']; $osCur = (float)$r['os_curr']; 
            $dpdCur = (int)$r['dpd_curr']; $dpdM1 = (int)$r['dpd_m1'];
            $totung = (float)($r['tunggakan_pokok'] ?? 0) + (float)($r['tunggakan_bunga'] ?? 0);
            $rawTabungan = $r['tabungan'] ?? null;
            $tabungan = ($rawTabungan === null || $rawTabungan === '') ? null : (float)$rawTabungan;
            $r['totung'] = $totung;
            
            if ($dpdM1 >= 31 && $dpdM1 <= 60) { $cMin = 31; $cMax = 60; }
            else { $cMin = 61; $cMax = 90; }

            if ($osCur <= 0) { $r['status_ket'] = 'RUNOFF (LUNAS)'; }
            elseif ($dpdCur == 0) { $r['status_ket'] = 'BTC (LANCAR)'; }
            elseif ($dpdCur > 0 && $dpdCur < $cMin) { $r['status_ket'] = 'BACKFLOW'; }
            elseif ($dpdCur >= $cMin && $dpdCur <= $cMax) { $r['status_ket'] = 'STAY'; }
            elseif ($dpdCur > $cMax) { $r['status_ket'] = 'MIGRASI (MEMBURUK)'; }

            $r['os_m1']=$osM1; $r['os_curr']=$osCur; 
            $r['bayar_pokok'] = ($osM1 > $osCur) ? ($osM1 - $osCur) : 0;
            $bill = LoanInstallmentHelper::calculateMonthlyBill([
                'jml_pinjaman' => $r['status_jml_pinjaman'] ?? $r['jml_pinjaman'] ?? 0,
                'jml_angsuran' => $r['status_jml_angsuran'] ?? $r['jml_angsuran'] ?? 0,
                'suku_bunga_per_tahun' => $r['status_suku_bunga_per_tahun'] ?? $r['suku_bunga_per_tahun'] ?? 0,
                'type_kredit' => $r['status_type_kredit'] ?? $r['type_kredit'] ?? '',
                'tgl_realisasi' => $r['status_tgl_realisasi'] ?? $r['tgl_realisasi'] ?? '',
            ], (string)$harian);
            $r['kewajiban_angsuran_pokok'] = $bill['pokok'];
            $r['kewajiban_angsuran_bunga'] = $bill['bunga'];
            $r['kewajiban_angsuran'] = $bill['total'];
            $r['status_tabungan'] = $tabungan === null
                ? 'Data tabungan tidak tersedia'
                : ($tabungan >= $totung ? 'Saldo cukup' : 'Saldo kurang');
            $r['status_jatuh_tempo_angsuran'] = $this->getInstallmentDueFlag(
                $harian,
                $r['status_tgl_jatuh_tempo'] ?? $r['tgl_jatuh_tempo'] ?? null
            );
            if (!$this->canViewSavings) unset($r['tabungan']);
            unset(
                $r['status_tgl_jatuh_tempo'],
                $r['status_jml_pinjaman'],
                $r['status_jml_angsuran'],
                $r['status_suku_bunga_per_tahun'],
                $r['status_type_kredit'],
                $r['status_tgl_realisasi']
            );

            // 🔥 Format transaksi data
            $r['tgl_trans_sekarang'] = $r['tgl_trans_sekarang'] ?? null;
            $r['total_bayar_sekarang'] = (float)($r['total_bayar_sekarang'] ?? 0);
            $r['tgl_trans_lalu'] = $r['tgl_trans_lalu'] ?? null;
            $r['total_bayar_lalu'] = (float)($r['total_bayar_lalu'] ?? 0);
        }

        return $this->send(200, "Detail Data OTP By Tgl & Migration", [
            'meta' => ['hitung_berdasarkan' => $saldoCol, 'type_bucket' => $typeB, 'include_127' => $include127],
            'pagination' => ['current_page' => $page, 'total_records' => (int)$total, 'total_pages' => ceil($total / $limit)],
            'data' => $rows
        ]);
    }

}
?>
