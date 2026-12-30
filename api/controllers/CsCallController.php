<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/LoanInstallmentHelper.php';

final class CsCallController
{
    public function __construct(private PDO $pdo, private bool $canViewSavings = false) {}

    public function handle(string $type, array $input, array $actor): void
    {
        try {
            if ($type === 'save_phone') {
                $this->savePhone($input, $actor);
            } elseif ($type === 'save_outcome') {
                $this->saveOutcome($input, $actor);
            } elseif ($type === 'history') {
                sendResponse(200, 'Riwayat CS Call berhasil dimuat.', $this->history($input));
            } elseif ($type === 'evidence') {
                sendResponse(200, 'Bukti percakapan berhasil dimuat.', $this->evidence($input));
            } elseif ($type === 'summary') {
                sendResponse(200, 'Rekap CS Call berhasil dimuat.', $this->summary($input));
            } elseif ($type === 'list') {
                sendResponse(200, 'Daftar CS Call berhasil dimuat.', $this->listing($input));
            } else {
                sendResponse(400, 'Jenis permintaan CS Call tidak dikenal.');
            }
        } catch (InvalidArgumentException $error) {
            sendResponse(422, $error->getMessage());
        } catch (Throwable $error) {
            error_log('CS Call request failed: ' . $error->getMessage());
            sendResponse(500, 'Data CS Call belum dapat diproses. Silakan coba lagi.');
        }
    }

    private function listing(array $input): array
    {
        $summaryTarget = (string)($input['summary_target'] ?? '') === '1';
        [$where, $params, $dates] = $this->filters($input, $summaryTarget ? 'month' : 'rolling');
        if ($summaryTarget) {
            $where .= " AND COALESCE(ps.contact_status, 'CONTACTABLE') = 'CONTACTABLE'
                AND COALESCE(NULLIF(TRIM(t.no_telp), ''), NULLIF(TRIM(a.hp), ''), NULLIF(TRIM(c.hp), '')) IS NOT NULL";
        }
        $status = strtoupper(trim((string)($input['status'] ?? '')));
        if ($status === 'NO_CALL') {
            $where .= " AND ca.id IS NULL";
        } elseif ($status === 'NC') {
            $where .= " AND ca.outcome = 'NC'";
        } elseif ($status === 'PTP') {
            $where .= " AND ca.outcome = 'PTP'";
        }

        $from = $this->fromSql();
        $count = $this->pdo->prepare("SELECT COUNT(*) {$from} WHERE {$where}");
        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $page = min(1000000, max(1, (int)($input['page'] ?? 1)));
        $limit = min(100, max(1, (int)($input['limit'] ?? 25)));
        $offset = ($page - 1) * $limit;
        $productCode = "COALESCE(NULLIF(TRIM(a.kode_produk), ''), c.kode_produk)";
        $actualProductCode = $dates['actual'] >= '2026-06-01'
            ? "COALESCE(NULLIF(TRIM(CAST(product_source.kode_baru AS CHAR)), ''), {$productCode})"
            : $productCode;
        $sql = "SELECT
                c.no_rekening,
                c.nasabah_id AS cif_closing,
                a.nasabah_id AS cif_actual,
                a.no_rekening AS actual_no_rekening,
                COALESCE(NULLIF(TRIM(a.nama_nasabah), ''), c.nama_nasabah) AS nama_nasabah,
                COALESCE(NULLIF(TRIM(a.kode_cabang), ''), c.kode_cabang) AS kode_cabang,
                COALESCE(NULLIF(TRIM(a.kode_group1), ''), c.kode_group1) AS kode_group1,
                COALESCE(NULLIF(TRIM(a.kode_group2), ''), c.kode_group2) AS kode_group2,
                COALESCE(NULLIF(TRIM(a.tgl_jatuh_tempo), ''), c.tgl_jatuh_tempo) AS tgl_jatuh_tempo,
                COALESCE(a.tunggakan_pokok, c.tunggakan_pokok, 0) AS tunggakan_pokok,
                COALESCE(a.tunggakan_bunga, c.tunggakan_bunga, 0) AS tunggakan_bunga,
                COALESCE(c.tunggakan_pokok, 0) AS tunggakan_pokok_closing,
                COALESCE(c.tunggakan_bunga, 0) AS tunggakan_bunga_closing,
                COALESCE(c.baki_debet, 0) AS baki_debet_closing,
                a.baki_debet AS baki_debet_actual,
                a.hari_menunggak AS hari_menunggak_actual,
                a.tunggakan_pokok AS tunggakan_pokok_actual,
                a.tunggakan_bunga AS tunggakan_bunga_actual,
                a.kolektibilitas AS kolektibilitas_actual,
                NULLIF(TRIM(a.alamat), '') AS alamat_actual,
                COALESCE(a.hari_menunggak, 0) AS hari_menunggak,
                COALESCE(a.jml_pinjaman, c.jml_pinjaman, 0) AS jml_pinjaman,
                COALESCE(a.jml_angsuran, c.jml_angsuran, 0) AS jml_angsuran,
                COALESCE(a.suku_bunga_per_tahun, c.suku_bunga_per_tahun, 0) AS suku_bunga_per_tahun,
                COALESCE(a.type_kredit, c.type_kredit, '') AS type_kredit,
                COALESCE(a.tgl_realisasi, c.tgl_realisasi) AS tgl_realisasi,
                COALESCE(NULLIF(TRIM(product_name.nama_produk), ''), CONCAT('Produk ', {$actualProductCode})) AS nama_produk_actual,
                tb.saldo_akhir AS __saldo_tabungan,
                c.kolektibilitas AS kolek_closing,
                COALESCE(ps.contact_status, 'CONTACTABLE') AS contact_status,
                ps.updated_at AS contact_status_updated_at,
                (SELECT COUNT(*) FROM cs_call_attempt ca_frequency
                    INNER JOIN cs_call_case cc_frequency ON cc_frequency.id = ca_frequency.case_id
                    WHERE cc_frequency.no_rekening = c.no_rekening
                      AND ca_frequency.attempted_at >= DATE_FORMAT(CURRENT_DATE(), '%Y-%m-01')
                      AND ca_frequency.attempted_at < DATE_ADD(LAST_DAY(CURRENT_DATE()), INTERVAL 1 DAY)) AS call_count_month,
                COALESCE(NULLIF(TRIM(t.no_telp), ''), NULLIF(TRIM(a.hp), ''), NULLIF(TRIM(c.hp), '')) AS no_telp,
                CASE
                    WHEN NULLIF(TRIM(t.no_telp), '') IS NOT NULL THEN 'UPDATED'
                    WHEN NULLIF(TRIM(a.hp), '') IS NOT NULL OR NULLIF(TRIM(c.hp), '') IS NOT NULL THEN 'NOMINATIF'
                    ELSE 'MISSING'
                END AS phone_source,
                (SELECT MAX(NULLIF(TRIM(k.deskripsi_group1), '')) FROM kankas k
                    WHERE CONVERT(TRIM(k.kode_group1) USING utf8mb4) COLLATE utf8mb4_general_ci
                        = TRIM(COALESCE(NULLIF(a.kode_group1, ''), c.kode_group1))) AS nama_kankas,
                (SELECT MAX(NULLIF(TRIM(ao.nama_ao), '')) FROM ao_kredit ao
                    WHERE LPAD(CAST(ao.kode_kantor AS CHAR), 3, '0') = LPAD(CAST(COALESCE(NULLIF(a.kode_cabang, ''), c.kode_cabang) AS CHAR), 3, '0')
                      AND (TRIM(ao.kode_group2) = TRIM(COALESCE(NULLIF(a.kode_group2, ''), c.kode_group2))
                           OR TRIM(ao.id_peg) = TRIM(COALESCE(NULLIF(a.kode_group2, ''), c.kode_group2)))) AS nama_ao,
                cc.id AS case_id,
                ca.id AS attempt_id,
                ca.outcome AS last_outcome,
                ca.promise_date,
                ca.promise_amount,
                ca.promise_interest,
                ca.promise_principal,
                ca.paid_before_promise,
                ca.note AS last_note,
                ca.attempted_at AS last_attempt_at
            {$from}
            LEFT JOIN tabungan tb ON tb.no_rekening = COALESCE(NULLIF(TRIM(a.norek_tabungan), ''), c.norek_tabungan)
            LEFT JOIN (
                SELECT CAST(kode_produk AS CHAR) AS kode_produk,
                       MAX(NULLIF(TRIM(CAST(kode_baru AS CHAR)), '')) AS kode_baru
                FROM produk_kredit
                GROUP BY CAST(kode_produk AS CHAR)
            ) product_source ON product_source.kode_produk = CAST({$productCode} AS CHAR)
            LEFT JOIN (
                SELECT CAST(kode_produk AS CHAR) AS kode_produk,
                       MAX(NULLIF(TRIM(nama_produk), '')) AS nama_produk
                FROM produk_kredit
                GROUP BY CAST(kode_produk AS CHAR)
            ) product_name ON product_name.kode_produk = CAST({$actualProductCode} AS CHAR)
            WHERE {$where}
            ORDER BY COALESCE(NULLIF(TRIM(a.tgl_jatuh_tempo), ''), c.tgl_jatuh_tempo) ASC, c.no_rekening ASC
            LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) $stmt->bindValue($key, $value);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($rows) {
            $this->addPayments($rows, $dates['closing'], $dates['actual']);
            $this->addProspectStatus($rows, $dates['actual']);
            $this->addPromiseResults($rows, $dates['actual']);
            foreach ($rows as &$row) {
                $this->calculateRow($row, $dates['actual']);
                $this->addSavingsStatus($row, $dates['actual']);
            }
            unset($row);
        }

        return [
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => max(1, (int)ceil($total / $limit)),
            'closing_date' => $dates['closing'],
            'actual_date' => $dates['actual'],
            'permissions' => ['can_view_savings' => $this->canViewSavings],
        ];
    }

    private function fromSql(): string
    {
        return "FROM nominatif c
            LEFT JOIN nominatif a ON a.no_rekening = c.no_rekening AND a.created = :actual_created
            LEFT JOIN telpon_nasabah t ON t.no_rekening = c.no_rekening
            LEFT JOIN cs_call_phone_status ps ON ps.no_rekening = c.no_rekening
            LEFT JOIN cs_call_case cc ON cc.no_rekening = c.no_rekening AND cc.closing_date = c.created
            LEFT JOIN cs_call_attempt ca ON ca.id = (
                SELECT MAX(ca2.id) FROM cs_call_attempt ca2 WHERE ca2.case_id = cc.id
            )";
    }

    private function filters(array $input, string $rangeMode = 'rolling'): array
    {
        $actual = $this->dateValue($input['actual_date'] ?? '', date('Y-m-d'));
        $closingDefault = date('Y-m-t', strtotime('-1 month', strtotime($actual)));
        $closing = $this->dateValue($input['closing_date'] ?? '', $closingDefault);
        $where = "c.created = :closing_date AND c.kolektibilitas IN ('L', 'DP')";
        $where .= " AND NOT (" . $this->employeeCreditCondition('c') . " OR " . $this->employeeCreditCondition('a') . ")";
        $params = [':closing_date' => $closing, ':actual_created' => $actual];

        $actualDate = $this->validDate($actual);
        $closingDate = $this->validDate($closing);
        if (!$actualDate || !$closingDate) throw new InvalidArgumentException('Rentang tanggal tidak valid.');
        $monthDays = (int)$actualDate->format('t');
        $dueDay = "DAY(COALESCE(NULLIF(TRIM(a.tgl_jatuh_tempo), ''), c.tgl_jatuh_tempo))";
        if ($rangeMode === 'month') {
            $where .= " AND LEAST({$dueDay}, :jt_month_days) BETWEEN :jt_range_start AND :jt_range_end";
            $params[':jt_month_days'] = $monthDays;
            $params[':jt_range_start'] = 1;
            $params[':jt_range_end'] = $monthDays;
        } else {
            $targetThrough = $actualDate->modify('+3 days');
            $sameMonth = $targetThrough->format('Y-m') === $actualDate->format('Y-m');
            $currentMonthEnd = $sameMonth ? (int)$targetThrough->format('j') : $monthDays;
            $where .= " AND (LEAST({$dueDay}, :jt_current_month_days) BETWEEN 1 AND :jt_current_month_end";
            $params[':jt_current_month_days'] = $monthDays;
            $params[':jt_current_month_end'] = $currentMonthEnd;
            if (!$sameMonth) {
                $nextMonthDays = (int)$targetThrough->format('t');
                $where .= " OR LEAST({$dueDay}, :jt_next_month_days) BETWEEN 1 AND :jt_next_month_end";
                $params[':jt_next_month_days'] = $nextMonthDays;
                $params[':jt_next_month_end'] = (int)$targetThrough->format('j');
            }
            $where .= ')';
        }

        $branch = trim((string)($input['kode_kantor'] ?? ''));
        if ($branch !== '') {
            if (!preg_match('/^\d{1,3}$/', $branch)) throw new InvalidArgumentException('Kode kantor tidak valid.');
            $where .= " AND LPAD(CAST(COALESCE(NULLIF(a.kode_cabang, ''), c.kode_cabang) AS CHAR), 3, '0') = :kode_kantor";
            $params[':kode_kantor'] = str_pad($branch, 3, '0', STR_PAD_LEFT);
        }
        $group1 = trim((string)($input['kode_group1'] ?? ''));
        if ($group1 !== '') {
            $where .= " AND TRIM(COALESCE(NULLIF(a.kode_group1, ''), c.kode_group1)) = :kode_group1";
            $params[':kode_group1'] = $group1;
        }
        $group2 = trim((string)($input['kode_group2'] ?? ''));
        if ($group2 !== '') {
            $where .= " AND TRIM(COALESCE(NULLIF(a.kode_group2, ''), c.kode_group2)) = :kode_group2";
            $params[':kode_group2'] = $group2;
        }
        $search = trim((string)($input['search'] ?? ''));
        if ($search !== '') {
            $search = mb_substr($search, 0, 100);
            $where .= " AND (c.no_rekening LIKE :search_rekening OR COALESCE(a.nama_nasabah, c.nama_nasabah) LIKE :search_nama)";
            $params[':search_rekening'] = '%' . $search . '%';
            $params[':search_nama'] = '%' . $search . '%';
        }
        $week = (int)($input['jt_week'] ?? 0);
        if ($week >= 1 && $week <= 4) {
            $start = (($week - 1) * 7) + 1;
            $end = $week === 4 ? 31 : ($week * 7);
            $where .= " AND LEAST({$dueDay}, :jt_week_month_days) BETWEEN :jt_start AND :jt_end";
            $params[':jt_week_month_days'] = $monthDays;
            $params[':jt_start'] = $start;
            $params[':jt_end'] = $end;
        }
        return [$where, $params, ['closing' => $closing, 'actual' => $actual]];
    }

    private function employeeCreditCondition(string $alias): string
    {
        return "(COALESCE({$alias}.kode_produk, '') = '127' OR (COALESCE({$alias}.kode_produk, '') = '139' AND COALESCE({$alias}.no_alternatif_1, '') = '1'))";
    }

    private function addSavingsStatus(array &$row, string $actual): void
    {
        $balance = $row['__saldo_tabungan'] ?? null;
        $totung = (float)($row['tunggakan_pokok'] ?? 0) + (float)($row['tunggakan_bunga'] ?? 0);
        $row['totung'] = $totung;
        if ($balance === null || $balance === '') {
            $row['saldo_tabungan_status'] = 'UNAVAILABLE';
        } else {
            $row['saldo_tabungan_status'] = (float)$balance >= $totung
                ? 'SUFFICIENT'
                : 'INSUFFICIENT';
        }
        $dueDate = substr(trim((string)($row['monthly_due_date'] ?? '')), 0, 10);
        $actualDate = substr(trim($actual), 0, 10);
        $row['status_jatuh_tempo_angsuran'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', $actualDate)
                ? ($dueDate <= $actualDate ? 'Sudah jatuh tempo angsuran' : 'Belum jatuh tempo angsuran')
                : 'Tanggal angsuran tidak tersedia';
        if ($this->canViewSavings) $row['saldo_tabungan'] = $balance === null ? null : (float)$balance;
        unset($row['__saldo_tabungan']);
    }

    private function addPayments(array &$rows, string $closing, string $actual): void
    {
        $accountParams = [];
        $maps = [];
        $mappedAccounts = [];
        $mapIndex = 0;
        foreach ($rows as &$row) {
            $dueDate = $this->followupDueDate($row, $actual);
            $row['billing_due_date'] = $dueDate?->format('Y-m-d');
            $account = (string)$row['no_rekening'];
            if (isset($mappedAccounts[$account])) continue;
            $mappedAccounts[$account] = true;
            $key = ':account_' . $mapIndex;
            $dueKey = ':due_date_' . $mapIndex;
            $maps[] = "SELECT {$key} AS no_rekening, {$dueKey} AS due_date";
            $accountParams[$key] = $account;
            $accountParams[$dueKey] = $row['billing_due_date'];
            $mapIndex++;
        }
        unset($row);
        $sql = "SELECT tx.no_rekening,
                    COALESCE(SUM(COALESCE(tx.angsuran_pokok, 0) + COALESCE(tx.angsuran_bunga, 0) - COALESCE(tx.diskon_bunga, 0)), 0) AS total_bayar,
                    COALESCE(SUM(COALESCE(tx.angsuran_pokok, 0)), 0) AS pokok_bayar,
                    COALESCE(SUM(COALESCE(tx.angsuran_bunga, 0) - COALESCE(tx.diskon_bunga, 0)), 0) AS bunga_bayar,
                    MAX(DATE(tx.tgl_trans)) AS last_payment_date,
                    COALESCE(SUM(CASE WHEN tx.tgl_trans < DATE_ADD(payment_due.due_date, INTERVAL 1 DAY)
                        THEN COALESCE(tx.angsuran_pokok, 0) + COALESCE(tx.angsuran_bunga, 0) - COALESCE(tx.diskon_bunga, 0) ELSE 0 END), 0) AS paid_by_due
                FROM transaksi_kredit tx
                INNER JOIN (" . implode(' UNION ALL ', $maps) . ") payment_due ON payment_due.no_rekening = tx.no_rekening
                WHERE tx.tgl_trans > :payment_closing
                  AND tx.tgl_trans < DATE_ADD(:payment_actual, INTERVAL 1 DAY)
                GROUP BY tx.no_rekening";
        $stmt = $this->pdo->prepare($sql);
        foreach ($accountParams as $key => $value) $stmt->bindValue($key, $value, $value === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':payment_closing', $closing);
        $stmt->bindValue(':payment_actual', $actual);
        $stmt->execute();
        $payments = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $payment) $payments[(string)$payment['no_rekening']] = $payment;
        foreach ($rows as &$row) {
            $payment = $payments[(string)$row['no_rekening']] ?? [];
            $row['total_bayar'] = (float)($payment['total_bayar'] ?? 0);
            $row['pokok_bayar'] = (float)($payment['pokok_bayar'] ?? 0);
            $row['bunga_bayar'] = (float)($payment['bunga_bayar'] ?? 0);
            $row['last_payment_date'] = $payment['last_payment_date'] ?? null;
            $row['paid_by_due'] = (float)($payment['paid_by_due'] ?? 0);
        }
        unset($row);
    }

    private function addProspectStatus(array &$rows, string $actual): void
    {
        $cifs = [];
        foreach ($rows as $row) {
            $cif = trim((string)($row['cif_closing'] ?? ''));
            if ($cif === '') $cif = trim((string)($row['cif_actual'] ?? ''));
            if ($cif !== '') $cifs[$cif] = true;
        }

        $activeAccountsByCif = [];
        if ($cifs) {
            $holders = [];
            $params = [':prospect_actual' => $actual];
            $index = 0;
            foreach (array_keys($cifs) as $cif) {
                $key = ':prospect_cif_' . $index++;
                $holders[] = $key;
                $params[$key] = $cif;
            }
            $sql = "SELECT TRIM(nasabah_id) AS cif, no_rekening
                FROM nominatif
                WHERE created = :prospect_actual
                  AND COALESCE(baki_debet, 0) > 0
                  AND TRIM(COALESCE(nasabah_id, '')) IN (" . implode(',', $holders) . ")";
            $stmt = $this->pdo->prepare($sql);
            foreach ($params as $key => $value) $stmt->bindValue($key, $value, PDO::PARAM_STR);
            $stmt->execute();
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $activeAccount) {
                $cif = trim((string)($activeAccount['cif'] ?? ''));
                if ($cif !== '') $activeAccountsByCif[$cif][] = (string)$activeAccount['no_rekening'];
            }
        }

        foreach ($rows as &$row) {
            $cif = trim((string)($row['cif_closing'] ?? ''));
            if ($cif === '') $cif = trim((string)($row['cif_actual'] ?? ''));
            $closingBalance = max(0, (float)($row['baki_debet_closing'] ?? 0));
            $actualAccount = trim((string)($row['actual_no_rekening'] ?? ''));
            $actualBalance = $row['baki_debet_actual'] ?? null;
            $loanIsPaid = false;
            if ($closingBalance > 0 && $actualAccount !== '' && $actualBalance !== null && $actualBalance !== '') {
                $actualArrears = max(0, (float)($row['tunggakan_pokok_actual'] ?? 0))
                    + max(0, (float)($row['tunggakan_bunga_actual'] ?? 0));
                $loanIsPaid = (float)$actualBalance <= 0 && $actualArrears <= 0;
            } elseif ($closingBalance > 0 && $actualAccount === '') {
                $closingInterest = max(0, (float)($row['tunggakan_bunga_closing'] ?? 0));
                $loanIsPaid = (float)($row['pokok_bayar'] ?? 0) + 0.01 >= $closingBalance
                    && (float)($row['bunga_bayar'] ?? 0) + 0.01 >= $closingInterest;
            }
            $row['closing_loan_paid'] = $loanIsPaid;

            if ($cif === '') {
                $row['prospect_status'] = 'CIF_MISSING';
            } elseif ($closingBalance <= 0) {
                $row['prospect_status'] = 'CLOSING_NO_BALANCE';
            } else {
                if (!$loanIsPaid) {
                    $row['prospect_status'] = $actualAccount !== '' && ($actualBalance === null || $actualBalance === '')
                        ? 'LOAN_BALANCE_UNKNOWN'
                        : 'LOAN_NOT_PAID';
                } else {
                    $otherActiveCredit = false;
                    foreach ($activeAccountsByCif[$cif] ?? [] as $activeAccount) {
                        if ($activeAccount !== (string)$row['no_rekening']) {
                            $otherActiveCredit = true;
                            break;
                        }
                    }
                    $row['prospect_status'] = $otherActiveCredit ? 'OTHER_CREDIT_ACTIVE' : 'CANDIDATE';
                }
            }

            if ($loanIsPaid) {
                $row['baki_debet_actual'] = 0;
                $row['tunggakan_pokok'] = 0;
                $row['tunggakan_bunga'] = 0;
                $row['tunggakan_pokok_actual'] = 0;
                $row['tunggakan_bunga_actual'] = 0;
            }

            unset($row['cif_closing'], $row['cif_actual'], $row['actual_no_rekening']);
        }
        unset($row);
    }

    private function addPromiseResults(array &$rows, string $actual): void
    {
        $promises = array_values(array_filter($rows, static fn(array $row): bool =>
            ($row['last_outcome'] ?? '') === 'PTP' && !empty($row['promise_date'])
        ));
        if (!$promises) return;
        $placeholders = [];
        $params = [];
        foreach ($promises as $index => $row) {
            $key = ':promise_case_' . $index;
            $placeholders[] = $key;
            $params[$key] = (int)$row['case_id'];
        }
        $sql = "SELECT cc.id AS case_id,
                    COALESCE(SUM(COALESCE(tx.angsuran_pokok, 0) + COALESCE(tx.angsuran_bunga, 0) - COALESCE(tx.diskon_bunga, 0)), 0) AS paid_by_promise
                FROM cs_call_case cc
                INNER JOIN cs_call_attempt ca ON ca.id = (SELECT MAX(ca2.id) FROM cs_call_attempt ca2 WHERE ca2.case_id = cc.id)
                LEFT JOIN transaksi_kredit tx ON tx.no_rekening = cc.no_rekening
                    AND tx.tgl_trans > cc.closing_date
                    AND tx.tgl_trans < DATE_ADD(ca.promise_date, INTERVAL 1 DAY)
                    AND tx.tgl_trans < DATE_ADD(:promise_actual, INTERVAL 1 DAY)
                WHERE cc.id IN (" . implode(',', $placeholders) . ")
                  AND ca.outcome = 'PTP'
                GROUP BY cc.id";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) $stmt->bindValue($key, $value);
        $stmt->bindValue(':promise_actual', $actual);
        $stmt->execute();
        $result = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) $result[(int)$row['case_id']] = (float)$row['paid_by_promise'];
        foreach ($rows as &$row) {
            if (($row['last_outcome'] ?? '') === 'PTP') {
                $row['paid_by_promise'] = $result[(int)($row['case_id'] ?? 0)] ?? 0.0;
            }
        }
        unset($row);
    }

    private function calculateRow(array &$row, string $actual): void
    {
        $due = trim((string)($row['tgl_jatuh_tempo'] ?? ''));
        $daysLate = max(0, (int)($row['hari_menunggak'] ?? 0));
        $scheduledDue = $this->billingMonthDueDate($due, $actual);
        $monthlyDue = $this->followupDueDate($row, $actual);
        $billPeriod = $monthlyDue !== null && $monthlyDue->format('Y-m') > substr($actual, 0, 7)
            ? $monthlyDue->format('Y-m-d')
            : $actual;
        $bill = LoanInstallmentHelper::calculateMonthlyBill([
            'jml_pinjaman' => $row['jml_pinjaman'],
            'jml_angsuran' => $row['jml_angsuran'],
            'suku_bunga_per_tahun' => $row['suku_bunga_per_tahun'],
            'type_kredit' => $row['type_kredit'],
            'tgl_realisasi' => $row['tgl_realisasi'],
        ], $billPeriod);
        $row['monthly_due_date'] = $monthlyDue?->format('Y-m-d');
        $beforeDue = $monthlyDue !== null && $actual < $monthlyDue->format('Y-m-d');
        $arrearsPrincipal = max(0, (float)$row['tunggakan_pokok']);
        $arrearsInterest = max(0, (float)$row['tunggakan_bunga']);
        $arrears = $arrearsPrincipal + $arrearsInterest;
        $billPrincipal = $beforeDue && empty($row['closing_loan_paid']) ? (float)$bill['pokok'] : 0.0;
        $billInterest = $beforeDue && empty($row['closing_loan_paid']) ? (float)$bill['bunga'] : 0.0;
        $need = $arrears + $billPrincipal + $billInterest;
        $paid = (float)$row['total_bayar'];
        $isPaid = $need <= 0 || $paid >= $need;
        $row['remaining_interest'] = max(0, $arrearsInterest + $billInterest - (float)$row['bunga_bayar']);
        $row['remaining_principal'] = max(0, $arrearsPrincipal + $billPrincipal - (float)$row['pokok_bayar']);
        $row['kewajiban_pokok'] = $bill['pokok'];
        $row['kewajiban_bunga'] = $bill['bunga'];
        $row['kewajiban_angsuran'] = $bill['total'];
        $row['total_tunggakan'] = $arrears;
        $row['kebutuhan_bayar'] = $need;
        $row['sisa_kebutuhan'] = max(0, $need - $paid);
        $row['before_due'] = $beforeDue;
        $row['is_paid'] = $isPaid;

        if ($arrears <= 0) {
            $openingArrears = max(0, (float)($row['tunggakan_pokok_closing'] ?? 0))
                + max(0, (float)($row['tunggakan_bunga_closing'] ?? 0));
            $expectedByDue = $openingArrears + max(0, (float)$bill['total']);
            $paidByDue = (float)($row['paid_by_due'] ?? 0);
            $row['payment_status'] = $paid <= 0 || $paidByDue >= $expectedByDue ? 'PAID_ON_TIME' : 'PAID_LATE';
        } else {
            $row['payment_status'] = (float)$row['total_bayar'] > 0 ? 'PARTIAL' : 'UNPAID';
        }

        $asOfDay = $this->validDate($actual);
        $daysToDue = $monthlyDue && $asOfDay ? (int)$asOfDay->diff($monthlyDue)->format('%r%a') : null;
        $row['days_to_due'] = $daysToDue;
        if (($row['last_outcome'] ?? '') === 'PTP' && !empty($row['promise_date'])) {
            $received = max(0, (float)($row['paid_by_promise'] ?? 0) - (float)($row['paid_before_promise'] ?? 0));
            $promise = (float)($row['promise_amount'] ?? 0);
            $row['paid_for_promise'] = $received;
            if ($promise > 0 && $received >= $promise) {
                $row['promise_status'] = 'PTP_KEPT';
            } elseif ((string)$row['promise_date'] > $actual) {
                $row['promise_status'] = 'PTP_PENDING';
            } else {
                $row['promise_status'] = $received > 0 ? 'PTP_BROKEN_PARTIAL' : 'PTP_BROKEN';
            }
        }
        if ($isPaid) {
            $row['followup_status'] = 'PAID';
        } elseif (($row['last_outcome'] ?? '') === 'PTP') {
            $row['followup_status'] = $row['promise_status'] ?? 'PTP_PENDING';
        } elseif (($row['last_outcome'] ?? '') === 'NC') {
            $row['followup_status'] = $daysToDue === null ? 'NC_NO_DUE' : ($daysToDue > 0 ? 'NC_BEFORE_DUE' : 'NC_AFTER_DUE');
        } elseif ($daysLate > 0 || ($daysToDue !== null && $daysToDue <= 2)) {
            $row['followup_status'] = 'NO_CALL_JT';
        } else {
            $row['followup_status'] = 'NOT_DUE';
        }
        $isPromiseKept = ($row['promise_status'] ?? '') === 'PTP_KEPT';
        $callTarget = in_array(strtoupper(trim((string)($row['kolek_closing'] ?? ''))), ['L', 'DP'], true)
            && $scheduledDue !== null
            && $scheduledDue->format('Y-m') === substr($actual, 0, 7);
        $callEligible = false;
        $callReason = '';
        if ($isPromiseKept) {
            $callReason = 'Janji pembayaran sudah dipenuhi.';
        } elseif ($isPaid) {
            $callReason = 'Kewajiban periode sudah terpenuhi.';
        } elseif (($row['last_outcome'] ?? '') === 'PTP' && !empty($row['promise_date'])) {
            $promiseDate = $this->validDate((string)$row['promise_date']);
            $reminderStart = $promiseDate?->modify('-3 days');
            $row['promise_reminder_start'] = $reminderStart?->format('Y-m-d');
            $inPromiseWindow = $reminderStart !== null
                && $actual >= $reminderStart->format('Y-m-d')
                && $actual <= $promiseDate->format('Y-m-d');
            if ($inPromiseWindow) {
                $callEligible = true;
                $callReason = 'Pengingat PTP aktif; janji belum terpenuhi.';
            } elseif ($promiseDate !== null && $actual > $promiseDate->format('Y-m-d')) {
                $callEligible = $monthlyDue !== null && $actual >= $monthlyDue->format('Y-m-d');
                $callReason = $callEligible
                    ? 'Tanggal janji terlewati dan JT sudah tiba.'
                    : 'Tanggal janji terlewati; tunggu sampai tanggal JT untuk follow-up berikutnya.';
            } else {
                $callReason = 'Pengingat PTP dimulai tiga hari sebelum tanggal janji.';
            }
        } elseif (strtoupper(trim((string)($row['kolektibilitas_actual'] ?? ''))) === 'KL') {
            $callEligible = $monthlyDue !== null && $actual >= $monthlyDue->format('Y-m-d');
            $callReason = $callEligible
                ? 'Kolektibilitas actual KL; minta penyelesaian tunggakan.'
                : 'JT actual KL belum tiba atau berada di luar bulan ini dan bulan sebelumnya.';
        } else {
            $callEligible = $monthlyDue !== null && $actual >= $monthlyDue->format('Y-m-d');
            $callReason = $callEligible ? 'JT tiba dan kewajiban belum terpenuhi.' : 'Belum waktunya dihubungi; tunggu tanggal JT.';
        }
        if (strtoupper(trim((string)($row['kolektibilitas_actual'] ?? ''))) === 'KL') {
            if ($monthlyDue === null) {
                $callEligible = false;
                $callReason = 'JT actual KL berada di luar bulan ini dan bulan sebelumnya.';
            } elseif ($callEligible) {
                $callReason = 'Kolektibilitas actual KL; minta penyelesaian tunggakan.';
            }
        }
        $contactStatus = strtoupper(trim((string)($row['contact_status'] ?? 'CONTACTABLE')));
        $row['contact_status'] = $contactStatus;
        $row['call_count_month'] = (int)($row['call_count_month'] ?? 0);
        $row['call_limit_month'] = 5;
        $phone = trim((string)($row['no_telp'] ?? ''));
        $phoneDigits = preg_replace('/\D+/', '', $phone) ?? '';
        $phoneValid = strlen($phoneDigits) >= 8 && strlen($phoneDigits) <= 15 && preg_match('/^\+?[0-9() .-]+$/', $phone) === 1;
        if ($contactStatus !== 'CONTACTABLE') {
            $callEligible = false;
            $callReason = match ($contactStatus) {
                'INACTIVE' => 'Nomor ditandai tidak aktif.',
                'WRONG' => 'Nomor ditandai salah.',
                'NO_PHONE' => 'Debitur ditandai tidak memiliki nomor telepon.',
                'UNREACHABLE' => 'Nomor ditandai tidak dapat dihubungi.',
                default => 'Status kontak tidak mengizinkan panggilan.',
            };
        } elseif ($row['call_count_month'] >= $row['call_limit_month']) {
            $callEligible = false;
            $callReason = 'Batas lima kali panggilan bulan ini sudah tercapai.';
        } elseif (!$phoneValid) {
            $callEligible = false;
            $callReason = $phone === '' ? 'Nomor telepon belum tersedia.' : 'Nomor telepon belum valid.';
        }
        $row['prospect_cohort'] = $callTarget;
        $row['call_target'] = $callTarget
            && $contactStatus === 'CONTACTABLE'
            && $phoneValid
            && !$isPaid
            && !$isPromiseKept
            && $row['call_count_month'] < $row['call_limit_month'];
        $row['call_eligible'] = $callEligible;
        $row['call_reason'] = $callReason;
        $row['can_call'] = $callEligible && trim((string)($row['no_telp'] ?? '')) !== '';
    }

    private function history(array $input): array
    {
        $account = trim((string)($input['no_rekening'] ?? ''));
        if ($account === '' || strlen($account) > 32) throw new InvalidArgumentException('Nomor rekening tidak valid.');

        $summaryTarget = (string)($input['summary_target'] ?? '') === '1';
        [$where, $params, $dates] = $this->filters($input, $summaryTarget ? 'month' : 'rolling');
        if ($summaryTarget) {
            $where .= " AND COALESCE(ps.contact_status, 'CONTACTABLE') = 'CONTACTABLE'
                AND COALESCE(NULLIF(TRIM(t.no_telp), ''), NULLIF(TRIM(a.hp), ''), NULLIF(TRIM(c.hp), '')) IS NOT NULL";
        }
        $where .= ' AND c.no_rekening = :history_account';
        // Riwayat hanya perlu memvalidasi cohort; join kasus dan call terakhir
        // dari fromSql() tidak dipakai di filter dan memperlambat pembukaan modal.
        $scopeFrom = "FROM nominatif c
            LEFT JOIN nominatif a ON a.no_rekening = c.no_rekening AND a.created = :actual_created
            LEFT JOIN telpon_nasabah t ON t.no_rekening = c.no_rekening
            LEFT JOIN cs_call_phone_status ps ON ps.no_rekening = c.no_rekening";
        $scope = $this->pdo->prepare("SELECT 1 {$scopeFrom} WHERE {$where} LIMIT 1");
        $scope->execute($params + [':history_account' => $account]);
        if (!$scope->fetchColumn()) throw new InvalidArgumentException('Rekening tidak termasuk cohort CS Call pada filter ini.');

        $stmt = $this->pdo->prepare("SELECT ca.id, ca.employee_id, ca.outcome, ca.promise_date,
                    ca.promise_amount, ca.promise_interest, ca.promise_principal, ca.note, ca.attempted_at,
                    EXISTS(SELECT 1 FROM cs_call_attempt_evidence ev WHERE ev.attempt_id = ca.id) AS has_evidence
                FROM cs_call_case cc
                INNER JOIN cs_call_attempt ca ON ca.case_id = cc.id
                WHERE cc.no_rekening = :account AND cc.closing_date = :closing
                ORDER BY ca.attempted_at DESC, ca.id DESC");
        $stmt->execute([':account' => $account, ':closing' => $dates['closing']]);
        return ['rows' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
    }

    private function evidence(array $input): array
    {
        $attemptId = filter_var($input['attempt_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($attemptId === false) throw new InvalidArgumentException('Percobaan call tidak valid.');
        $rows = $this->history($input)['rows'];
        $allowed = false;
        foreach ($rows as $row) {
            if ((int)$row['id'] === (int)$attemptId && !empty($row['has_evidence'])) {
                $allowed = true;
                break;
            }
        }
        if (!$allowed) throw new InvalidArgumentException('Bukti tidak tersedia untuk rekening dan filter ini.');

        $stmt = $this->pdo->prepare('SELECT mime_type, image_data FROM cs_call_attempt_evidence WHERE attempt_id = :attempt_id LIMIT 1');
        $stmt->execute([':attempt_id' => (int)$attemptId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new InvalidArgumentException('Bukti percakapan tidak ditemukan.');
        return ['mime_type' => (string)$row['mime_type'], 'image_data' => base64_encode((string)$row['image_data'])];
    }

    private function summary(array $input): array
    {
        [$where, $params, $dates] = $this->filters($input, 'month');
        $where .= " AND COALESCE(ps.contact_status, 'CONTACTABLE') = 'CONTACTABLE'
            AND COALESCE(NULLIF(TRIM(t.no_telp), ''), NULLIF(TRIM(a.hp), ''), NULLIF(TRIM(c.hp), '')) IS NOT NULL";
        $from = $this->fromSql();
        $paymentTargetWhere = $where;
        $paymentTargetParams = [];
        foreach ($params as $key => $value) {
            $targetKey = ':payment_target_' . ltrim($key, ':');
            $paymentTargetWhere = str_replace($key, $targetKey, $paymentTargetWhere);
            $paymentTargetParams[$targetKey] = $value;
        }
        $paymentTargetFrom = "FROM nominatif c
            LEFT JOIN nominatif a ON a.no_rekening = c.no_rekening AND a.created = :payment_target_actual_created
            LEFT JOIN telpon_nasabah t ON t.no_rekening = c.no_rekening
            LEFT JOIN cs_call_phone_status ps ON ps.no_rekening = c.no_rekening";
        $branchCode = "LPAD(CAST(COALESCE(NULLIF(a.kode_cabang, ''), c.kode_cabang) AS CHAR), 3, '0')";
        $sql = "SELECT
                    {$branchCode} AS kode_kantor,
                    COALESCE(MAX(k.nama_kantor), CONCAT('Kantor ', {$branchCode})) AS nama_kantor,
                    COUNT(DISTINCT c.no_rekening) AS target_noa,
                    COALESCE(SUM(COALESCE(a.baki_debet, 0)), 0) AS target_os,
                    COUNT(DISTINCT CASE WHEN ca.id IS NOT NULL THEN c.no_rekening END) AS called_noa,
                    COALESCE(SUM(CASE WHEN ca.id IS NOT NULL THEN COALESCE(a.baki_debet, 0) ELSE 0 END), 0) AS called_os,
                    COUNT(DISTINCT CASE WHEN ca.outcome = 'NC' THEN c.no_rekening END) AS nc_noa,
                    COALESCE(SUM(CASE WHEN ca.outcome = 'NC' THEN COALESCE(a.baki_debet, 0) ELSE 0 END), 0) AS nc_os,
                    COUNT(DISTINCT CASE WHEN ca.outcome = 'PTP' THEN c.no_rekening END) AS ptp_noa,
                    COALESCE(SUM(CASE WHEN ca.outcome = 'PTP' THEN COALESCE(a.baki_debet, 0) ELSE 0 END), 0) AS ptp_os,
                    COALESCE(SUM(CASE WHEN ca.outcome = 'PTP' THEN ca.promise_amount ELSE 0 END), 0) AS nominal_janji,
                    COUNT(DISTINCT CASE WHEN COALESCE(pay.total_bayar, 0) > 0 THEN c.no_rekening END) AS paid_noa,
                    COALESCE(SUM(CASE WHEN COALESCE(pay.total_bayar, 0) > 0 THEN COALESCE(a.baki_debet, 0) ELSE 0 END), 0) AS paid_os,
                    COUNT(DISTINCT CASE WHEN a.no_rekening IS NOT NULL
                        AND COALESCE(a.tunggakan_pokok, 0) + COALESCE(a.tunggakan_bunga, 0) <= 0
                        AND COALESCE(pay.total_bayar, 0) > 0 THEN c.no_rekening END) AS paid_billed_noa,
                    COALESCE(SUM(CASE WHEN a.no_rekening IS NOT NULL
                        AND COALESCE(a.tunggakan_pokok, 0) + COALESCE(a.tunggakan_bunga, 0) <= 0
                        AND COALESCE(pay.total_bayar, 0) > 0 THEN COALESCE(a.baki_debet, 0) ELSE 0 END), 0) AS paid_billed_os,
                    COALESCE(SUM(COALESCE(pay.pokok_bayar, 0)), 0) AS paid_pokok,
                    COALESCE(SUM(COALESCE(pay.bunga_bayar, 0)), 0) AS paid_bunga,
                    COALESCE(SUM(COALESCE(pay.total_bayar, 0)), 0) AS paid_total
                {$from}
                LEFT JOIN kode_kantor k ON LPAD(CAST(k.kode_kantor AS CHAR), 3, '0') = {$branchCode}
                LEFT JOIN (
                    SELECT tx.no_rekening,
                        SUM(COALESCE(angsuran_pokok, 0) + COALESCE(angsuran_bunga, 0) - COALESCE(diskon_bunga, 0)) AS total_bayar,
                        SUM(COALESCE(angsuran_pokok, 0)) AS pokok_bayar,
                        SUM(COALESCE(angsuran_bunga, 0) - COALESCE(diskon_bunga, 0)) AS bunga_bayar
                    FROM transaksi_kredit tx
                    INNER JOIN (
                        SELECT DISTINCT c.no_rekening
                        {$paymentTargetFrom}
                        WHERE {$paymentTargetWhere}
                    ) summary_accounts ON summary_accounts.no_rekening = tx.no_rekening
                    WHERE tx.tgl_trans > :summary_closing
                      AND tx.tgl_trans < DATE_ADD(:summary_actual, INTERVAL 1 DAY)
                    GROUP BY tx.no_rekening
                ) pay ON pay.no_rekening = c.no_rekening
                WHERE {$where}
                GROUP BY {$branchCode}
                ORDER BY {$branchCode}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params + $paymentTargetParams + [':summary_closing' => $dates['closing'], ':summary_actual' => $dates['actual']]);
        $branches = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $promiseParams = $params;
        $promiseStmt = $this->pdo->prepare("SELECT cc.id AS case_id, cc.no_rekening, {$branchCode} AS kode_kantor,
                ca.outcome AS last_outcome, ca.promise_date, ca.promise_amount, ca.paid_before_promise
            {$from} WHERE {$where} AND ca.outcome = 'PTP'");
        $promiseStmt->execute($promiseParams);
        $promiseRows = $promiseStmt->fetchAll(PDO::FETCH_ASSOC);
        $this->addPromiseResults($promiseRows, $dates['actual']);
        $promiseCounts = ['PTP_PENDING' => 0, 'PTP_KEPT' => 0, 'PTP_BROKEN' => 0, 'PTP_BROKEN_PARTIAL' => 0];
        $branchIndex = [];
        foreach ($branches as $index => $branch) {
            $branchIndex[(string)$branch['kode_kantor']] = $index;
            $branches[$index]['ptp_pending'] = 0;
            $branches[$index]['ptp_kept'] = 0;
            $branches[$index]['ptp_broken'] = 0;
            $branches[$index]['ptp_broken_partial'] = 0;
        }
        foreach ($promiseRows as $row) {
            $status = 'PTP_PENDING';
            if (!empty($row['promise_date']) && (string)$row['promise_date'] <= $dates['actual']) {
                $received = max(0, (float)($row['paid_by_promise'] ?? 0) - (float)($row['paid_before_promise'] ?? 0));
                if ($received >= (float)($row['promise_amount'] ?? 0)) $status = 'PTP_KEPT';
                elseif ($received > 0) $status = 'PTP_BROKEN_PARTIAL';
                else $status = 'PTP_BROKEN';
            }
            $promiseCounts[$status]++;
            $branchKey = (string)($row['kode_kantor'] ?? '');
            if (isset($branchIndex[$branchKey])) $branches[$branchIndex[$branchKey]][strtolower($status)]++;
        }

        $sumFields = ['target_noa', 'target_os', 'called_noa', 'called_os', 'nc_noa', 'nc_os', 'ptp_noa', 'ptp_os', 'nominal_janji', 'paid_noa', 'paid_os', 'paid_billed_noa', 'paid_billed_os', 'paid_pokok', 'paid_bunga', 'paid_total', 'ptp_pending', 'ptp_kept', 'ptp_broken', 'ptp_broken_partial'];
        $total = array_fill_keys($sumFields, 0);
        foreach ($branches as $branch) {
            foreach ($sumFields as $field) $total[$field] += (float)($branch[$field] ?? 0);
        }
        return [
            'rows' => $branches,
            'total' => $total,
            'closing_date' => $dates['closing'],
            'actual_date' => $dates['actual'],
            'promise_counts' => $promiseCounts,
        ];
    }

    private function savePhone(array $input, array $actor): never
    {
        $account = trim((string)($input['no_rekening'] ?? ''));
        $phone = trim((string)($input['no_telp'] ?? ''));
        $contactStatus = strtoupper(trim((string)($input['contact_status'] ?? 'CONTACTABLE')));
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($account === '' || strlen($account) > 32) throw new InvalidArgumentException('Nomor rekening tidak valid.');
        if (!in_array($contactStatus, ['CONTACTABLE', 'INACTIVE', 'WRONG', 'NO_PHONE', 'UNREACHABLE'], true)) {
            throw new InvalidArgumentException('Status kontak tidak valid.');
        }
        if (strlen($phone) > 30 || ($contactStatus === 'CONTACTABLE' && (strlen($digits) < 8 || strlen($digits) > 15 || preg_match('/^\+?[0-9() .-]+$/', $phone) !== 1))) {
            throw new InvalidArgumentException('Nomor telepon harus berisi 8 sampai 15 digit.');
        }
        if ($contactStatus === 'CONTACTABLE' && $phone === '') throw new InvalidArgumentException('Nomor telepon wajib diisi untuk status dapat dihubungi.');
        $exists = $this->pdo->prepare("SELECT 1 FROM nominatif c WHERE c.no_rekening = :account AND c.created = :closing AND c.kolektibilitas IN ('L', 'DP') AND NOT " . $this->employeeCreditCondition('c') . " LIMIT 1");
        $exists->execute([':account' => $account, ':closing' => $this->dateValue($input['closing_date'] ?? '', date('Y-m-d'))]);
        if (!$exists->fetchColumn()) throw new InvalidArgumentException('Rekening tidak ada pada closing L/DP yang dipilih.');
        $actorId = substr((string)$actor['employee_id'], 0, 32);
        $this->pdo->beginTransaction();
        try {
            if ($phone !== '') {
                $stmt = $this->pdo->prepare("INSERT INTO telpon_nasabah (no_rekening, no_telp, updated_by)
                    VALUES (:account, :phone, :actor)
                    ON DUPLICATE KEY UPDATE no_telp = VALUES(no_telp), updated_by = VALUES(updated_by), updated_at = CURRENT_TIMESTAMP");
                $stmt->execute([':account' => $account, ':phone' => $phone, ':actor' => $actorId]);
            }
            $status = $this->pdo->prepare("INSERT INTO cs_call_phone_status (no_rekening, contact_status, updated_by)
                VALUES (:account, :status, :actor)
                ON DUPLICATE KEY UPDATE contact_status = VALUES(contact_status), updated_by = VALUES(updated_by), updated_at = CURRENT_TIMESTAMP");
            $status->execute([':account' => $account, ':status' => $contactStatus, ':actor' => $actorId]);
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $error;
        }
        sendResponse(200, 'Kontak debitur berhasil diperbarui.');
    }

    private function saveOutcome(array $input, array $actor): never
    {
        $account = trim((string)($input['no_rekening'] ?? ''));
        $closing = $this->dateValue($input['closing_date'] ?? '', '');
        $actual = $this->dateValue($input['actual_date'] ?? '', '');
        $outcome = strtoupper(trim((string)($input['outcome'] ?? '')));
        if ($account === '' || strlen($account) > 32) throw new InvalidArgumentException('Nomor rekening tidak valid.');
        if ($closing === '' || $actual === '') throw new InvalidArgumentException('Tanggal closing dan harian wajib diisi.');
        if (!in_array($outcome, ['NC', 'PTP'], true)) throw new InvalidArgumentException('Hasil call tidak valid.');
        [$evidenceMime, $evidenceBytes] = $this->decodeEvidence((string)($input['evidence_data'] ?? ''));

        $loan = $this->loanForOutcome($account, $closing, $actual);
        if (!$loan) throw new InvalidArgumentException('Rekening tidak ditemukan pada closing L/DP.');
        $this->addPayments($loan, $closing, $actual);
        $this->addProspectStatus($loan, $actual);
        $this->addPromiseResults($loan, $actual);
        $this->calculateRow($loan[0], $actual);
        $row = $loan[0];
        if (empty($row['can_call'])) throw new InvalidArgumentException($row['call_reason'] ?: 'Rekening belum masuk waktu follow-up atau nomor telepon belum tersedia.');

        $promiseDate = null;
        $promiseAmount = null;
        $promiseInterest = null;
        $promisePrincipal = null;
        $paidBeforePromise = 0.0;
        if ($outcome === 'PTP') {
            $promiseDate = $this->dateValue($input['promise_date'] ?? '', '');
            $promiseAmount = filter_var($input['promise_amount'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($promiseDate === '' || $promiseAmount === false || $promiseAmount <= 0) {
                throw new InvalidArgumentException('Tanggal janji dan nominal komitmen wajib diisi dengan nilai yang valid.');
            }
            if ($promiseDate < $actual) throw new InvalidArgumentException('Tanggal janji tidak boleh sebelum tanggal harian.');
            $paidBeforePromise = $this->paymentsBeforePromise($account, $closing, $actual);
            $remainingInterest = max(0, (float)$row['tunggakan_bunga'] + ($row['before_due'] ? (float)$row['kewajiban_bunga'] : 0) - (float)$row['bunga_bayar']);
            $remainingPrincipal = max(0, (float)$row['tunggakan_pokok'] + ($row['before_due'] ? (float)$row['kewajiban_pokok'] : 0) - (float)$row['pokok_bayar']);
            $promiseLimit = $remainingInterest + $remainingPrincipal;
            if ((float)$promiseAmount > $promiseLimit + 0.01) {
                throw new InvalidArgumentException('Nominal janji tidak boleh melebihi sisa kewajiban pokok dan bunga sebesar ' . number_format($promiseLimit, 0, ',', '.') . '.');
            }
            if (strtoupper(trim((string)($row['kolektibilitas_actual'] ?? ''))) === 'KL') {
                $promisePrincipal = min((float)$promiseAmount, $remainingPrincipal);
                $promiseInterest = min(max(0, (float)$promiseAmount - $promisePrincipal), $remainingInterest);
            } else {
                $promiseInterest = min((float)$promiseAmount, $remainingInterest);
                $promisePrincipal = min(max(0, (float)$promiseAmount - $promiseInterest), $remainingPrincipal);
            }
        }

        $this->pdo->beginTransaction();
        try {
            $case = $this->pdo->prepare("INSERT INTO cs_call_case (no_rekening, closing_date, created_by)
                VALUES (:account, :closing, :actor)
                ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)");
            $case->execute([':account' => $account, ':closing' => $closing, ':actor' => substr((string)$actor['employee_id'], 0, 32)]);
            $caseId = (int)$this->pdo->lastInsertId();
            if ($caseId <= 0) {
                $findCase = $this->pdo->prepare('SELECT id FROM cs_call_case WHERE no_rekening = :account AND closing_date = :closing');
                $findCase->execute([':account' => $account, ':closing' => $closing]);
                $caseId = (int)$findCase->fetchColumn();
            }
            if ($caseId <= 0) throw new RuntimeException('Kasus call gagal disimpan.');
            $lockCases = $this->pdo->prepare('SELECT id FROM cs_call_case WHERE no_rekening = :account ORDER BY id FOR UPDATE');
            $lockCases->execute([':account' => $account]);
            $lockCases->fetchAll(PDO::FETCH_COLUMN);
            $frequency = $this->pdo->prepare("SELECT COUNT(*) FROM cs_call_attempt ca_frequency
                INNER JOIN cs_call_case cc_frequency ON cc_frequency.id = ca_frequency.case_id
                WHERE cc_frequency.no_rekening = :account
                  AND ca_frequency.attempted_at >= DATE_FORMAT(CURRENT_DATE(), '%Y-%m-01')
                  AND ca_frequency.attempted_at < DATE_ADD(LAST_DAY(CURRENT_DATE()), INTERVAL 1 DAY)");
            $frequency->execute([':account' => $account]);
            if ((int)$frequency->fetchColumn() >= 5) throw new InvalidArgumentException('Batas lima kali panggilan untuk rekening ini pada bulan berjalan sudah tercapai.');
            $attempt = $this->pdo->prepare("INSERT INTO cs_call_attempt
                (case_id, employee_id, outcome, promise_date, promise_amount, promise_interest, promise_principal, paid_before_promise, note)
                VALUES (:case_id, :actor, :outcome, :promise_date, :promise_amount, :promise_interest, :promise_principal, :paid_before, :note)");
            $attempt->execute([
                ':case_id' => $caseId,
                ':actor' => substr((string)$actor['employee_id'], 0, 32),
                ':outcome' => $outcome,
                ':promise_date' => $promiseDate,
                ':promise_amount' => $promiseAmount,
                ':promise_interest' => $promiseInterest,
                ':promise_principal' => $promisePrincipal,
                ':paid_before' => $paidBeforePromise,
                ':note' => trim((string)($input['note'] ?? '')) ?: null,
            ]);
            $attemptId = (int)$this->pdo->lastInsertId();
            if ($attemptId <= 0) throw new RuntimeException('Hasil call gagal disimpan.');
            $evidence = $this->pdo->prepare('INSERT INTO cs_call_attempt_evidence (attempt_id, mime_type, image_data, image_size) VALUES (:attempt_id, :mime_type, :image_data, :image_size)');
            $evidence->bindValue(':attempt_id', $attemptId, PDO::PARAM_INT);
            $evidence->bindValue(':mime_type', $evidenceMime, PDO::PARAM_STR);
            $evidence->bindValue(':image_data', $evidenceBytes, PDO::PARAM_LOB);
            $evidence->bindValue(':image_size', strlen($evidenceBytes), PDO::PARAM_INT);
            $evidence->execute();
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $error;
        }
        sendResponse(200, 'Hasil call berhasil dicatat.', [
            'evidence_saved' => true,
            'promise_interest' => $promiseInterest,
            'promise_principal' => $promisePrincipal,
            'promise_amount' => $promiseAmount,
        ]);
    }

    private function decodeEvidence(string $dataUrl): array
    {
        if ($dataUrl === '') throw new InvalidArgumentException('Tempel screenshot percakapan sebelum menyimpan hasil call.');
        if (strlen($dataUrl) > 4_300_000 || preg_match('#^data:(image/(?:png|jpeg|webp));base64,([A-Za-z0-9+/]+={0,2})$#D', $dataUrl, $match) !== 1) {
            throw new InvalidArgumentException('Bukti harus berupa gambar PNG, JPG, atau WebP maksimal 3 MB.');
        }
        $bytes = base64_decode($match[2], true);
        if ($bytes === false || strlen($bytes) === 0 || strlen($bytes) > 3 * 1024 * 1024) {
            throw new InvalidArgumentException('Ukuran bukti maksimal 3 MB.');
        }
        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $fileInfo->buffer($bytes);
        $allowed = ['image/png', 'image/jpeg', 'image/webp'];
        $dimensions = function_exists('getimagesizefromstring') ? @getimagesizefromstring($bytes) : false;
        if (!in_array($mime, $allowed, true) || $mime !== $match[1] || !$dimensions
            || (int)$dimensions[0] > 12000 || (int)$dimensions[1] > 12000
            || (int)$dimensions[0] * (int)$dimensions[1] > 40_000_000) {
            throw new InvalidArgumentException('File bukti bukan gambar yang valid atau dimensinya terlalu besar.');
        }
        return [$mime, $bytes];
    }

    private function loanForOutcome(string $account, string $closing, string $actual): array
    {
        $sql = "SELECT c.no_rekening,
                    c.nasabah_id AS cif_closing,
                    a.nasabah_id AS cif_actual,
                    a.no_rekening AS actual_no_rekening,
                    c.kolektibilitas AS kolek_closing,
                    COALESCE(c.baki_debet, 0) AS baki_debet_closing,
                    a.baki_debet AS baki_debet_actual,
                    a.tunggakan_pokok AS tunggakan_pokok_actual,
                    a.tunggakan_bunga AS tunggakan_bunga_actual,
                    COALESCE(a.tunggakan_pokok, c.tunggakan_pokok, 0) AS tunggakan_pokok,
                    COALESCE(a.tunggakan_bunga, c.tunggakan_bunga, 0) AS tunggakan_bunga,
                    COALESCE(c.tunggakan_pokok, 0) AS tunggakan_pokok_closing,
                    COALESCE(c.tunggakan_bunga, 0) AS tunggakan_bunga_closing,
                    COALESCE(a.hari_menunggak, 0) AS hari_menunggak,
                    COALESCE(a.jml_pinjaman, c.jml_pinjaman, 0) AS jml_pinjaman,
                    COALESCE(a.jml_angsuran, c.jml_angsuran, 0) AS jml_angsuran,
                    COALESCE(a.suku_bunga_per_tahun, c.suku_bunga_per_tahun, 0) AS suku_bunga_per_tahun,
                    COALESCE(a.type_kredit, c.type_kredit, '') AS type_kredit,
                    COALESCE(a.tgl_realisasi, c.tgl_realisasi) AS tgl_realisasi,
                    COALESCE(a.tgl_jatuh_tempo, c.tgl_jatuh_tempo) AS tgl_jatuh_tempo,
                    cc.id AS case_id,
                    ca.outcome AS last_outcome,
                    ca.promise_date,
                    ca.promise_amount,
                    ca.promise_interest,
                    ca.promise_principal,
                    ca.paid_before_promise,
                    COALESCE(ps.contact_status, 'CONTACTABLE') AS contact_status,
                    COALESCE(NULLIF(TRIM(t.no_telp), ''), NULLIF(TRIM(a.hp), ''), NULLIF(TRIM(c.hp), '')) AS no_telp,
                    (SELECT COUNT(*) FROM cs_call_attempt ca_frequency
                        INNER JOIN cs_call_case cc_frequency ON cc_frequency.id = ca_frequency.case_id
                        WHERE cc_frequency.no_rekening = c.no_rekening
                          AND ca_frequency.attempted_at >= DATE_FORMAT(CURRENT_DATE(), '%Y-%m-01')
                          AND ca_frequency.attempted_at < DATE_ADD(LAST_DAY(CURRENT_DATE()), INTERVAL 1 DAY)) AS call_count_month
                FROM nominatif c LEFT JOIN nominatif a ON a.no_rekening = c.no_rekening AND a.created = :actual
                LEFT JOIN telpon_nasabah t ON t.no_rekening = c.no_rekening
                LEFT JOIN cs_call_phone_status ps ON ps.no_rekening = c.no_rekening
                LEFT JOIN cs_call_case cc ON cc.no_rekening = c.no_rekening AND cc.closing_date = c.created
                LEFT JOIN cs_call_attempt ca ON ca.id = (
                    SELECT MAX(ca2.id) FROM cs_call_attempt ca2 WHERE ca2.case_id = cc.id
                )
                WHERE c.created = :closing AND c.no_rekening = :account AND c.kolektibilitas IN ('L','DP')
                  AND NOT (" . $this->employeeCreditCondition('c') . " OR " . $this->employeeCreditCondition('a') . ") LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':actual' => $actual, ':closing' => $closing, ':account' => $account]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? [$row] : [];
    }

    private function paymentsBeforePromise(string $account, string $closing, string $actual): float
    {
        $stmt = $this->pdo->prepare("SELECT COALESCE(SUM(COALESCE(angsuran_pokok,0) + COALESCE(angsuran_bunga,0) - COALESCE(diskon_bunga,0)),0)
            FROM transaksi_kredit WHERE no_rekening = :account AND tgl_trans > :closing AND tgl_trans < DATE_ADD(:actual, INTERVAL 1 DAY)");
        $stmt->execute([':account' => $account, ':closing' => $closing, ':actual' => $actual]);
        return (float)$stmt->fetchColumn();
    }

    private function dateValue($value, string $fallback): string
    {
        $value = trim((string)$value);
        if ($value === '') return $fallback;
        $date = $this->validDate($value);
        if (!$date || $date->format('Y-m-d') !== $value) throw new InvalidArgumentException('Format tanggal harus YYYY-MM-DD.');
        return $value;
    }

    private function validDate(string $value): ?DateTimeImmutable
    {
        if ($value === '') return null;
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        return $date && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0)) ? $date : null;
    }

    private function billingMonthDueDate(string $due, string $actual): ?DateTimeImmutable
    {
        $source = $this->validDate($due);
        $asOf = $this->validDate($actual);
        if (!$source || !$asOf) return null;
        $day = (int)$source->format('j');
        return $this->dueDateInMonth($asOf->modify('first day of this month'), $day);
    }

    private function followupDueDate(array $row, string $actual): ?DateTimeImmutable
    {
        $source = trim((string)($row['tgl_jatuh_tempo'] ?? ''));
        if (strtoupper(trim((string)($row['kolektibilitas_actual'] ?? ''))) !== 'KL') {
            $scheduled = $this->billingMonthDueDate($source, $actual);
            $asOf = $this->validDate($actual);
            $sourceDate = $this->validDate($source);
            if (!$scheduled || !$asOf || !$sourceDate || $scheduled >= $asOf) return $scheduled;
            $actualArrears = max(0.0, (float)($row['tunggakan_pokok_actual'] ?? $row['tunggakan_pokok'] ?? 0))
                + max(0.0, (float)($row['tunggakan_bunga_actual'] ?? $row['tunggakan_bunga'] ?? 0));
            if ($actualArrears > 0) return $scheduled;

            $targetThrough = $asOf->modify('+3 days');
            if ($targetThrough->format('Y-m') === $asOf->format('Y-m')) return $scheduled;
            $nextDue = $this->dueDateInMonth($asOf->modify('first day of next month'), (int)$sourceDate->format('j'));
            return $nextDue <= $targetThrough ? $nextDue : $scheduled;
        }

        $due = $this->validDate($source);
        $asOf = $this->validDate($actual);
        if (!$due || !$asOf) return null;
        $firstAllowed = $asOf->modify('first day of this month')->modify('-1 month');
        $lastAllowed = $asOf->modify('last day of this month');
        return $due >= $firstAllowed && $due <= $lastAllowed ? $due : null;
    }

    private function dueDateInMonth(DateTimeImmutable $month, int $day): DateTimeImmutable
    {
        $month = $month->modify('first day of this month');
        return $month->setDate((int)$month->format('Y'), (int)$month->format('n'), min($day, (int)$month->format('t')));
    }
}
