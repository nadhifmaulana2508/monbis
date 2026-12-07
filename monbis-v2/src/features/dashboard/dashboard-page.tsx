import { useEffect, useMemo, useRef, useState } from "react"
import { Activity, CalendarDays, Filter, LoaderCircle, SlidersHorizontal } from "lucide-react"

import { AppShell } from "@/components/app/app-shell"
import { ReportFilterButton } from "@/components/app/report-filter"
import { SearchableSelect, type SearchableOption } from "@/components/searchable-select"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { appRoutes } from "@/lib/routes"
import { DashboardAttentionPanels, DashboardComparePanel, DashboardRankingPanels, DashboardSavingsPanel } from "./dashboard-panels"
import { DashboardRunoffTrendPanel, type RunoffPeriod } from "./dashboard-runoff-trend-panel"
import {
  dashboardAmount,
  dashboardAreaOptions,
  dashboardDateLabel,
  dashboardNumber,
  dashboardPayload,
  dashboardUserCode,
  emptyDashboardData,
  localDate,
  previousDay,
  previousMonthEnd,
  requestDashboard,
  type DashboardData,
  type DashboardFilters,
  type DashboardOffice,
  type DashboardRecord,
  type DashboardTrend,
} from "./dashboard-data"

type TrendPeriod = "bulanan" | "mingguan" | "30_hari" | "14_hari" | "7_hari" | "tahunan"
type TrendMode = "npl" | "pct" | "nom"
type MetricComparison = { label: string; value: string; delta?: number; unit?: "amount" | "percent"; invert?: boolean }

function DashboardFilterPanel({ filters, areas, onChange }: { filters: DashboardFilters; areas: SearchableOption[]; onChange: (next: Partial<DashboardFilters>) => void }) {
  const field = "h-12 min-w-0 rounded-xl border bg-muted/30 px-3 text-sm font-semibold text-foreground outline-none focus-visible:ring-2 focus-visible:ring-ring/50"
  return <div className="grid min-w-0 grid-cols-2 gap-3">
    <label className="grid min-w-0 gap-1.5 text-xs font-semibold text-muted-foreground"><span className="flex items-center gap-1.5"><CalendarDays className="size-3.5" aria-hidden="true" />Closing M-1</span><input type="date" value={filters.closingDate} onChange={(event) => onChange({ closingDate: event.target.value })} className={field} /></label>
    <label className="grid min-w-0 gap-1.5 text-xs font-semibold text-muted-foreground"><span className="flex items-center gap-1.5"><CalendarDays className="size-3.5" aria-hidden="true" />Harian / Actual</span><input type="date" value={filters.actualDate} onChange={(event) => onChange({ actualDate: event.target.value, closingDate: previousMonthEnd(event.target.value) })} className={field} /></label>
    <label className="grid min-w-0 gap-1.5 text-xs font-semibold text-muted-foreground"><span className="flex items-center gap-1.5"><SlidersHorizontal className="size-3.5" aria-hidden="true" />Basis Nominal</span><SearchableSelect value={filters.nominalField} options={[{ value: "saldo_bank", label: "Saldo Bank" }, { value: "baki_debet", label: "Baki Debet" }]} placeholder="Basis nominal" onChange={(value) => onChange({ nominalField: value as DashboardFilters["nominalField"] })} className="h-12 rounded-xl px-3 text-sm font-semibold" /></label>
    <label className="grid min-w-0 gap-1.5 text-xs font-semibold text-muted-foreground"><span className="flex items-center gap-1.5"><Filter className="size-3.5" aria-hidden="true" />Area / Cabang</span><SearchableSelect value={filters.area} options={areas} placeholder="Pilih area" onChange={(area) => onChange({ area })} className="h-12 rounded-xl px-3 text-sm font-semibold" /></label>
  </div>
}

function MetricCard({ label, value, detail, title, comparisons = [] }: { label: string; value: string; detail: string; title?: string; comparisons?: MetricComparison[] }) {
  return <Card size="sm" className="min-w-0 bg-background">
    <CardContent className="min-w-0">
      <p className="truncate text-xs font-medium text-muted-foreground">{label}</p>
      <p className="mt-2 truncate text-xl font-semibold tracking-tight tabular-nums sm:text-2xl" title={title || value}>{value}</p>
      <p className="mt-1 truncate text-[0.7rem] text-muted-foreground" title={detail}>{detail}</p>
      {comparisons.length > 0 && <div className="mt-2 grid grid-cols-2 gap-2 border-t pt-2">
        {comparisons.map((comparison) => {
          const delta = comparison.delta
          const deltaLabel = delta === undefined ? "" : delta === 0 ? "Tetap 0" : `${delta > 0 ? "↑" : "↓"} ${comparison.unit === "percent" ? `${Math.abs(delta).toLocaleString("id-ID", { maximumFractionDigits: 2 })}%` : dashboardAmount(Math.abs(delta))}`
          return <div key={comparison.label} className="min-w-0">
            <p className="truncate text-[0.62rem] text-muted-foreground" title={comparison.label}>{comparison.label}</p>
            <p className="truncate text-[0.68rem] font-semibold tabular-nums" title={comparison.value}>{comparison.value}</p>
            {delta !== undefined && <p className="truncate text-[0.62rem] font-semibold tabular-nums text-muted-foreground" title={deltaLabel}>{deltaLabel}</p>}
          </div>
        })}
      </div>}
    </CardContent>
  </Card>
}

type TrendSeries = { label: string; key: string; tone: string; percent?: boolean }

function trendSeries(mode: TrendMode): TrendSeries[] {
  if (mode === "nom") return [
    { label: "OS Total", key: "osc_total", tone: "text-primary" },
    { label: "OS Lancar", key: "osc_rr", tone: "text-muted-foreground" },
    { label: "OS NPL", key: "osc_npl", tone: "text-foreground/60" },
  ]
  if (mode === "pct") return [
    { label: "RR", key: "rr_persen", tone: "text-primary", percent: true },
    { label: "NPL", key: "npl_persen", tone: "text-muted-foreground", percent: true },
  ]
  return [{ label: "NPL", key: "npl_persen", tone: "text-primary", percent: true }]
}

function TrendChart({ rows, mode }: { rows: DashboardTrend; mode: TrendMode }) {
  const series = trendSeries(mode)
  const values = rows.flatMap((row) => series.map((item) => dashboardNumber(row[item.key])))
  if (!rows.length) return <div className="flex min-h-64 items-center justify-center rounded-lg bg-muted/20 px-4 text-center text-sm text-muted-foreground">Tren belum tersedia untuk tanggal dan area ini.</div>

  const dataMin = Math.min(...values)
  const percentOnly = series.every((item) => item.percent)
  const dataMax = percentOnly ? Math.max(...values) : Math.max(0, ...values)
  const dataRange = dataMax - dataMin
  const percentPadding = percentOnly
    ? dataRange > 0 ? dataRange * 0.12 : Math.max(Math.abs(dataMin) * 0.01, 0.1)
    : 0
  const minValue = percentOnly ? dataMin - percentPadding : 0
  const maxValue = Math.max(minValue + 1, dataMax + percentPadding)
  const valueRange = maxValue - minValue
  const left = 66
  const right = 710
  const top = 20
  const bottom = 224
  const x = (index: number) => rows.length < 2 ? (left + right) / 2 : left + (right - left) * index / (rows.length - 1)
  const y = (value: number) => bottom - ((value - minValue) / valueRange) * (bottom - top)
  const numberFormat = new Intl.NumberFormat("id-ID", { maximumFractionDigits: 2 })

  return <div className="min-w-0">
    <div className="mb-2 flex flex-wrap gap-x-4 gap-y-1 text-xs">{series.map((item) => <span key={item.key} className={`inline-flex items-center gap-1.5 ${item.tone}`}><span className="size-2 rounded-full bg-current" aria-hidden="true" />{item.label}</span>)}</div>
    <svg viewBox="0 0 740 270" className="h-64 w-full overflow-visible" role="img" aria-label={`Tren ${series.map((item) => item.label).join(" dan ")}`}>
      {[0, 1, 2, 3].map((step) => {
        const value = maxValue - valueRange * step / 3
        const yy = top + (bottom - top) * step / 3
        return <g key={step}><line x1={left} x2={right} y1={yy} y2={yy} stroke="currentColor" className="text-border" strokeDasharray={step === 3 ? undefined : "3 5"} /><text x={left - 8} y={yy + 4} textAnchor="end" className="fill-muted-foreground" fontSize="10">{series[0]?.percent ? `${numberFormat.format(value)}%` : dashboardAmount(value).replace("Rp ", "")}</text></g>
      })}
      {series.map((item) => <g key={item.key} className={item.tone}>
        <polyline fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinejoin="round" strokeLinecap="round" points={rows.map((row, index) => `${x(index)},${y(dashboardNumber(row[item.key]))}`).join(" ")} />
        {rows.map((row, index) => <circle key={`${item.key}-${String(row.tanggal || index)}`} cx={x(index)} cy={y(dashboardNumber(row[item.key]))} r="3.5" fill="var(--background)" stroke="currentColor" strokeWidth="2"><title>{`${String(row.label || dashboardDateLabel(row.tanggal))} · ${item.label}: ${item.percent ? `${numberFormat.format(dashboardNumber(row[item.key]))}%` : dashboardAmount(row[item.key])}`}</title></circle>)}
      </g>)}
      {rows.map((row, index) => <text key={String(row.tanggal || index)} x={x(index)} y={bottom + 20} textAnchor="middle" className="fill-muted-foreground" fontSize="10">{index % Math.max(1, Math.ceil(rows.length / 7)) === 0 || index === rows.length - 1 ? String(row.label || dashboardDateLabel(row.tanggal)).replace(" (Act)", "") : ""}</text>)}
    </svg>
  </div>
}

function DashboardTrendPanel({ rows, loading, onPeriodChange }: { rows: DashboardTrend; loading: boolean; onPeriodChange: (period: TrendPeriod) => void }) {
  const [period, setPeriod] = useState<TrendPeriod>("bulanan")
  const [mode, setMode] = useState<TrendMode>("npl")
  const metricOptions: SearchableOption[] = [
    { value: "npl", label: "NPL" }, { value: "pct", label: "Persentase" }, { value: "nom", label: "Nominal" },
  ]
  const periodOptions: SearchableOption[] = [
    { value: "bulanan", label: "Bulanan" }, { value: "mingguan", label: "Mingguan" },
    { value: "30_hari", label: "30 hari" }, { value: "14_hari", label: "14 hari" },
    { value: "7_hari", label: "7 hari" }, { value: "tahunan", label: "Tahunan" },
  ]
  return <Card className="min-w-0 overflow-hidden">
    <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2 border-b py-3">
      <CardTitle>Tren Portofolio Kredit</CardTitle>
      <div className="flex min-w-0 gap-2">
        <SearchableSelect value={mode} options={metricOptions} placeholder="Metrik tren" onChange={(value) => setMode(value as TrendMode)} className="h-8 w-auto min-w-[6.5rem] px-2 text-xs" />
        <SearchableSelect value={period} options={periodOptions} placeholder="Periode tren" onChange={(value) => { const next = value as TrendPeriod; setPeriod(next); onPeriodChange(next) }} className="h-8 w-auto min-w-[6.5rem] px-2 text-xs" />
      </div>
    </CardHeader>
    <CardContent className="min-w-0 pt-3">
      {loading ? <div className="flex min-h-64 items-center justify-center gap-2 text-sm text-muted-foreground"><LoaderCircle className="size-4 animate-spin" aria-hidden="true" />Memuat tren portofolio...</div> : <TrendChart rows={rows} mode={mode} />}
    </CardContent>
  </Card>
}

function ProductPanel({ data }: { data: DashboardRecord | null }) {
  const products = Array.isArray(data?.detail_produk) ? data.detail_produk as DashboardRecord[] : []
  const total = dashboardNumber((data?.grand_total as DashboardRecord | undefined)?.total_realisasi)
  const largest = Math.max(0, ...products.map((product) => dashboardNumber(product.total_realisasi)))
  return <Card className="min-w-0">
    <CardHeader className="border-b py-3"><CardTitle>Realisasi per Produk</CardTitle><p className="text-xs text-muted-foreground">Total {dashboardAmount(total)}</p></CardHeader>
    <CardContent className="space-y-4 pt-4">
      {products.length ? products.slice(0, 5).map((product, index) => {
        const value = dashboardNumber(product.total_realisasi)
        const width = largest > 0 ? Math.max(2, value / largest * 100) : 0
        return <div key={String(product.kode_produk || index)} className="min-w-0">
          <div className="flex items-center justify-between gap-3 text-xs"><span className="min-w-0 truncate font-medium" title={String(product.nama_produk || "Produk")}>{String(product.nama_produk || "Produk")}</span><span className="shrink-0 tabular-nums">{dashboardAmount(value)}</span></div>
          <div className="mt-1.5 h-1.5 overflow-hidden rounded-full bg-muted"><div className="h-full rounded-full bg-primary" style={{ width: `${width}%` }} /></div>
          <p className="mt-1 text-[0.68rem] text-muted-foreground">{new Intl.NumberFormat("id-ID").format(dashboardNumber(product.noa_realisasi))} NOA</p>
        </div>
      }) : <p className="rounded-md bg-muted/30 p-3 text-xs text-muted-foreground">Realisasi produk belum tersedia untuk filter ini.</p>}
    </CardContent>
  </Card>
}

function latestYearEnd(actualDate: string) {
  const year = Number(actualDate.slice(0, 4)) - 1
  return `${year}-12-31`
}

export function DashboardPage() {
  const userCode = dashboardUserCode()
  const today = localDate()
  const [filters, setFilters] = useState<DashboardFilters>(() => ({ actualDate: today, closingDate: previousMonthEnd(today), nominalField: "saldo_bank", area: userCode === "000" ? "ALL" : `CAB-${userCode}` }))
  const [defaultActualDate, setDefaultActualDate] = useState(today)
  const [offices, setOffices] = useState<DashboardOffice[]>([])
  const [ready, setReady] = useState(false)
  const [dashboardResult, setDashboardResult] = useState<{ key: string; data: DashboardData; failures: string[] } | null>(null)
  const [trendResult, setTrendResult] = useState<{ key: string; rows: DashboardTrend } | null>(null)
  const [runoffResult, setRunoffResult] = useState<{ key: string; rows: DashboardTrend; baseDate: string } | null>(null)
  const [performanceResult, setPerformanceResult] = useState<{ key: string; real: DashboardRecord | null; delta: DashboardRecord | null; failures: string[] } | null>(null)
  const [savingsResult, setSavingsResult] = useState<{ key: string; deposits: DashboardRecord | null; savings: DashboardRecord | null; failures: string[] } | null>(null)
  const [period, setPeriod] = useState<TrendPeriod>("bulanan")
  const [runoffPeriod, setRunoffPeriod] = useState<RunoffPeriod>("6_bulan")
  const scrollRef = useRef<HTMLDivElement>(null)
  const performanceRef = useRef<HTMLDivElement>(null)
  const savingsRef = useRef<HTMLDivElement>(null)
  const [performanceVisible, setPerformanceVisible] = useState(false)
  const [savingsVisible, setSavingsVisible] = useState(false)

  useEffect(() => {
    const controller = new AbortController()
    void Promise.allSettled([
      requestDashboard<{ last_created?: string; last_closing?: string }>("date", { signal: controller.signal }),
      requestDashboard<DashboardOffice[]>("kode", { method: "POST", body: JSON.stringify({ type: "kode_kantor" }), signal: controller.signal }),
    ]).then(([date, office]) => {
      if (controller.signal.aborted) return
      if (office.status === "fulfilled" && Array.isArray(office.value.data)) setOffices(office.value.data)
      if (date.status === "fulfilled" && date.value.data?.last_created) {
        setDefaultActualDate(date.value.data.last_created)
        setFilters((current) => ({ ...current, actualDate: date.value.data?.last_created || current.actualDate, closingDate: date.value.data?.last_closing || current.closingDate }))
      }
      setReady(true)
    })
    return () => controller.abort()
  }, [])

  const areas = useMemo(() => dashboardAreaOptions(offices, userCode), [offices, userCode])
  const areaLabel = areas.find((area) => area.value === filters.area)?.label || filters.area
  const dashboardKey = JSON.stringify(filters)
  const trendKey = JSON.stringify([filters, period])
  const runoffKey = JSON.stringify([filters, runoffPeriod])
  const performanceKey = dashboardKey
  const savingsKey = dashboardKey
  const currentDashboardResult = dashboardResult?.key === dashboardKey ? dashboardResult : null
  const currentTrendResult = trendResult?.key === trendKey ? trendResult : null
  const currentRunoffResult = runoffResult?.key === runoffKey ? runoffResult : null
  const currentPerformanceResult = performanceResult?.key === performanceKey ? performanceResult : null
  const currentSavingsResult = savingsResult?.key === savingsKey ? savingsResult : null
  const loading = !ready || currentDashboardResult === null
  const failures = [...new Set([
    ...(currentDashboardResult?.failures || []),
    ...(currentPerformanceResult?.failures || []),
    ...(currentSavingsResult?.failures || []),
  ])]
  const data = currentDashboardResult?.data || emptyDashboardData
  const trendLoading = !ready || currentTrendResult === null
  const trend = currentTrendResult?.rows || []
  const runoffLoading = !ready || currentRunoffResult === null
  const runoffTrend = currentRunoffResult?.rows || []

  useEffect(() => {
    const root = scrollRef.current
    const performanceTarget = performanceRef.current
    const savingsTarget = savingsRef.current
    if (!root || !performanceTarget || !savingsTarget || !("IntersectionObserver" in window)) {
      setPerformanceVisible(true)
      setSavingsVisible(true)
      return undefined
    }
    const observer = new IntersectionObserver((entries) => {
      for (const entry of entries) {
        if (!entry.isIntersecting) continue
        if (entry.target === performanceTarget) setPerformanceVisible(true)
        if (entry.target === savingsTarget) setSavingsVisible(true)
        observer.unobserve(entry.target)
      }
    }, { root, rootMargin: "320px 0px" })
    observer.observe(performanceTarget)
    observer.observe(savingsTarget)
    return () => observer.disconnect()
  }, [ready])

  useEffect(() => {
    if (!ready || !filters.actualDate || !filters.closingDate) return undefined
    const controller = new AbortController()
    const key = JSON.stringify(filters)
    const realtimeDate = filters.actualDate === defaultActualDate ? localDate() : filters.actualDate
    const payload = (type: string, extra?: DashboardRecord) => JSON.stringify({ ...dashboardPayload(type, filters, extra), harian_date_realisasi: realtimeDate })
    const requests = [
      ["Saldo Bank & NPL", requestDashboard<DashboardRecord>("dashboard", { method: "POST", body: payload("saldo_bank", { year_end_date: latestYearEnd(filters.actualDate) }), signal: controller.signal })],
      ["Repayment Rate", requestDashboard<DashboardRecord>("dashboard", { method: "POST", body: payload("test rr cabang", { year_end_date: latestYearEnd(filters.actualDate) }), signal: controller.signal })],
      ["Simpanan & Laba", requestDashboard<DashboardRecord>("lapkeu", { method: "POST", body: payload("dashboard_acc_history_kpi", { year_end_date: latestYearEnd(filters.actualDate) }), signal: controller.signal })],
      ["Realisasi Produk", requestDashboard<DashboardRecord>("dashboard", { method: "POST", body: payload("realisasi_by_produk"), signal: controller.signal })],
      ["Flow & Recovery NPL", requestDashboard<DashboardRecord>("dashboard", { method: "POST", body: payload("test flow recovery npl"), signal: controller.signal })],
      ["Realisasi & Run-off", requestDashboard<DashboardRecord>("dashboard", { method: "POST", body: payload("test runoff korwil"), signal: controller.signal })],
    ] as const
    void Promise.allSettled(requests.map(([, request]) => request)).then((results) => {
      if (controller.signal.aborted) return
      const values = results.map((result) => result.status === "fulfilled" ? result.value.data || null : null)
      setDashboardResult({
        key,
        data: { saldo: values[0], repayment: values[1], financial: values[2], products: values[3], recovery: values[4], runoff: values[5] },
        failures: results.flatMap((result, index) => result.status === "rejected" ? [requests[index][0]] : []),
      })
    })
    return () => controller.abort()
  }, [filters, ready, defaultActualDate])

  useEffect(() => {
    if (!ready || !filters.actualDate) return undefined
    const controller = new AbortController()
    const key = JSON.stringify([filters, period])
    void requestDashboard<DashboardTrend | { tren_portofolio?: DashboardTrend }>("dashboard", {
      method: "POST",
      body: JSON.stringify(dashboardPayload("tren_portofolio_kredit", filters, { periode: period })),
      signal: controller.signal,
    }).then((response) => {
      if (controller.signal.aborted) return
      const result = response.data
      setTrendResult({ key, rows: Array.isArray(result) ? result : result?.tren_portofolio || [] })
    }).catch(() => { if (!controller.signal.aborted) setTrendResult({ key, rows: [] }) })
    return () => controller.abort()
  }, [filters, period, ready])

  useEffect(() => {
    if (!ready || !filters.actualDate) return undefined
    const controller = new AbortController()
    const key = JSON.stringify([filters, runoffPeriod])
    const isDefaultDate = filters.actualDate === defaultActualDate
    const baseDate = isDefaultDate ? localDate() : filters.actualDate
    const load = (date: string) => requestDashboard<DashboardTrend | { tren_runoff_realisasi?: DashboardTrend }>("dashboard", {
      method: "POST",
      body: JSON.stringify(dashboardPayload("tren_runoff_realisasi", filters, { harian_date: date, harian_date_realisasi: date, periode: runoffPeriod })),
      signal: controller.signal,
    }).then((response) => {
      const result = response.data
      return Array.isArray(result) ? result : result?.tren_runoff_realisasi || []
    })
    void load(baseDate).then(async (rows) => {
      const allZero = rows.length > 0 && rows.every((row) => dashboardNumber(row.total_realisasi) === 0 && dashboardNumber(row.total_runoff) === 0)
      if (isDefaultDate && (!rows.length || allZero)) {
        const fallbackDate = previousDay(localDate())
        rows = await load(fallbackDate)
        if (controller.signal.aborted) return
        setRunoffResult({ key, rows, baseDate: fallbackDate })
        return
      }
      if (!controller.signal.aborted) setRunoffResult({ key, rows, baseDate })
    }).catch(() => {
      if (!controller.signal.aborted) setRunoffResult({ key, rows: [], baseDate })
    })
    return () => controller.abort()
  }, [filters, runoffPeriod, ready, defaultActualDate])

  useEffect(() => {
    if (!ready || !performanceVisible) return undefined
    const controller = new AbortController()
    const key = JSON.stringify(filters)
    const payload = (type: string) => JSON.stringify(dashboardPayload(type, filters, { harian_date_realisasi: filters.actualDate === defaultActualDate ? localDate() : filters.actualDate }))
    const requests = [
      ["Peringkat realisasi", requestDashboard<DashboardRecord>("dashboard", { method: "POST", body: payload("test top realisasi"), signal: controller.signal })],
      ["Peringkat NPL", requestDashboard<DashboardRecord>("dashboard", { method: "POST", body: payload("test delta npl"), signal: controller.signal })],
    ] as const
    void Promise.allSettled(requests.map(([, request]) => request)).then((results) => {
      if (controller.signal.aborted) return
      setPerformanceResult({
        key,
        real: results[0].status === "fulfilled" ? results[0].value.data || null : null,
        delta: results[1].status === "fulfilled" ? results[1].value.data || null : null,
        failures: results.flatMap((result, index) => result.status === "rejected" ? [requests[index][0]] : []),
      })
    })
    return () => controller.abort()
  }, [filters, ready, performanceVisible, defaultActualDate])

  useEffect(() => {
    if (!ready || !savingsVisible) return undefined
    const controller = new AbortController()
    const key = JSON.stringify(filters)
    const savingsDate = filters.actualDate === localDate() ? previousDay(filters.actualDate) : filters.actualDate
    const realtimeDate = filters.actualDate === defaultActualDate ? localDate() : filters.actualDate
    const requestSavings = (type: string, date: string) => requestDashboard<DashboardRecord>("dashboard", {
      method: "POST",
      body: JSON.stringify(dashboardPayload(type, filters, { harian_date: date, harian_date_realisasi: date === defaultActualDate ? localDate() : realtimeDate })),
      signal: controller.signal,
    })
    const requests = [
      ["Deposito", requestSavings("test perkembangan deposito", filters.actualDate)],
      ["Tabungan", requestSavings("test perkembangan tabungan", savingsDate)],
    ] as const
    void Promise.allSettled(requests.map(([, request]) => request)).then((results) => {
      if (controller.signal.aborted) return
      setSavingsResult({
        key,
        deposits: results[0].status === "fulfilled" ? results[0].value.data || null : null,
        savings: results[1].status === "fulfilled" ? results[1].value.data || null : null,
        failures: results.flatMap((result, index) => result.status === "rejected" ? [requests[index][0]] : []),
      })
    })
    return () => controller.abort()
  }, [filters, ready, savingsVisible, defaultActualDate])

  const updateFilters = (next: Partial<DashboardFilters>) => {
    if (next.nominalField) setRunoffPeriod((current) => next.nominalField === "saldo_bank" ? "6_bulan" : current === "6_bulan" ? "bulanan" : current)
    setFilters((current) => ({ ...current, ...next }))
  }
  const filterPanel = <DashboardFilterPanel filters={filters} areas={areas} onChange={updateFilters} />
  const saldo = data.saldo
  const financial = data.financial?.snapshots as DashboardRecord | undefined
  const actual = financial?.actual as DashboardRecord | undefined
  const closing = financial?.closing as DashboardRecord | undefined
  const yearEnd = financial?.year_end as DashboardRecord | undefined
  const repayment = data.repayment?.grand_total as DashboardRecord | undefined
  const closingLabel = filters.closingDate === previousMonthEnd(filters.actualDate) ? "Bulanan" : dashboardDateLabel(filters.closingDate)
  const yearEndLabel = yearEnd?.tanggal ? dashboardDateLabel(yearEnd.tanggal) : dashboardDateLabel(latestYearEnd(filters.actualDate))
  const percent = (value: unknown) => `${dashboardNumber(value).toLocaleString("id-ID", { maximumFractionDigits: 2 })}%`
  const metricComparisons = (current: unknown, prior: unknown, annual: unknown, unit: "amount" | "percent" = "amount", invert = false): MetricComparison[] => {
    const value = dashboardNumber(current)
    const comparisons: MetricComparison[] = []
    if (prior !== null && prior !== undefined) {
      const previous = dashboardNumber(prior)
      comparisons.push({ label: closingLabel, value: unit === "percent" ? percent(previous) : dashboardAmount(previous), delta: value - previous, unit, invert })
    }
    if (annual !== null && annual !== undefined) {
      const previous = dashboardNumber(annual)
      comparisons.push({ label: yearEndLabel, value: unit === "percent" ? percent(previous) : dashboardAmount(previous), delta: value - previous, unit, invert })
    }
    return comparisons
  }
  const filterSummary = `${filters.nominalField === "baki_debet" ? "Baki Debet" : "Saldo Bank"} · Closing ${dashboardDateLabel(filters.closingDate)} · Actual ${dashboardDateLabel(filters.actualDate)} · ${areaLabel}`
  return <AppShell title="Ringkasan Portofolio" description="Ikhtisar kinerja portofolio MONBIS." activeHref={appRoutes.dashboard} reportFilterContent={filterPanel} showPageTitle={false}>
    <div ref={scrollRef} className="density-page h-full min-h-0 overflow-auto px-3 py-3 sm:px-5 sm:py-5 lg:px-8">
      <div className="mx-auto flex w-full max-w-[1800px] flex-col gap-4">
        <header className="flex min-w-0 flex-wrap items-start justify-between gap-3">
          <div className="min-w-0"><h1 className="text-xl font-semibold tracking-tight sm:text-2xl">Ringkasan Portofolio</h1><p className="mt-1 truncate text-xs text-muted-foreground" title={filterSummary}>{filterSummary}</p></div>
          <ReportFilterButton />
        </header>

        {failures.length > 0 && <div role="status" className="rounded-lg border border-amber-500/30 bg-amber-500/10 px-3 py-2 text-xs text-amber-800 dark:text-amber-200">Sebagian data belum termuat: {failures.join(", ")}. Coba ubah filter atau muat ulang halaman.</div>}

        {loading ? <div className="flex min-h-20 items-center justify-center gap-2 text-sm text-muted-foreground"><LoaderCircle className="size-4 animate-spin" aria-hidden="true" />Memuat ringkasan portofolio...</div> : <section aria-label="Indikator utama" className="grid min-w-0 grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-5">
          <MetricCard label="Saldo Bank" value={saldo ? dashboardAmount(saldo.actual) : "Belum tersedia"} title={saldo ? `Rp ${new Intl.NumberFormat("id-ID").format(dashboardNumber(saldo.actual))}` : undefined} detail={`Aktual ${dashboardDateLabel(saldo?.actual_date || filters.actualDate)}`} comparisons={saldo ? metricComparisons(saldo.actual, saldo.closing, saldo.year_end) : []} />
          <MetricCard label="NPL" value={saldo ? dashboardAmount(saldo.npl_actual) : "Belum tersedia"} title={saldo ? `Rp ${new Intl.NumberFormat("id-ID").format(dashboardNumber(saldo.npl_actual))}` : undefined} detail={saldo ? `${percent(saldo.npl_persen_actual)} aktual` : "Data NPL belum tersedia."} comparisons={saldo ? metricComparisons(saldo.npl_persen_actual, saldo.npl_persen_closing, saldo.npl_persen_year_end, "percent", true) : []} />
          <MetricCard label="RR - Saldo Lancar" value={repayment ? dashboardAmount(repayment.os_lancar) : "Belum tersedia"} title={repayment ? `Rp ${new Intl.NumberFormat("id-ID").format(dashboardNumber(repayment.os_lancar))}` : undefined} detail={repayment ? `${percent(repayment.rr_persen_curr)} rasio aktual` : "Data RR belum tersedia."} comparisons={repayment ? metricComparisons(repayment.rr_persen_curr, repayment.rr_persen_prev, repayment.rr_persen_year_end, "percent") : []} />
          <MetricCard label="Simpanan" value={actual ? dashboardAmount(actual.simpanan) : "Belum tersedia"} title={actual ? `Rp ${new Intl.NumberFormat("id-ID").format(dashboardNumber(actual.simpanan))}` : undefined} detail={actual ? `Aktual ${dashboardDateLabel(actual.tanggal)}` : "Data simpanan belum tersedia."} comparisons={actual ? metricComparisons(actual.simpanan, closing?.simpanan, yearEnd?.simpanan) : []} />
          <MetricCard label="Laba" value={actual ? dashboardAmount(actual.laba_kotor) : "Belum tersedia"} title={actual ? `Rp ${new Intl.NumberFormat("id-ID").format(dashboardNumber(actual.laba_kotor))}` : undefined} detail={actual ? `Aktual ${dashboardDateLabel(actual.tanggal)}` : "Data laba belum tersedia."} comparisons={actual ? metricComparisons(actual.laba_kotor, closing?.laba_kotor, yearEnd?.laba_kotor) : []} />
        </section>}

        <section className="grid min-w-0 gap-3 xl:grid-cols-[minmax(0,1.5fr)_minmax(18rem,1fr)]">
          <DashboardTrendPanel rows={trend} loading={trendLoading} onPeriodChange={setPeriod} />
          <ProductPanel data={data.products} />
        </section>

        <section className="grid min-w-0 gap-3 lg:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,2fr)]">
          <DashboardComparePanel title="Realisasi & Run-off" data={data.runoff} firstField="realisasi" secondField="total_runoff" firstLabel="Realisasi" secondLabel="Run-off" firstColor="bg-primary" secondColor="bg-muted-foreground/45" specificBranch={filters.area.startsWith("CAB-")} />
          <DashboardComparePanel title="Flow & Recovery NPL" data={data.recovery} firstField="flow_npl" secondField="total_recovery" firstLabel="Arus NPL" secondLabel="Pemulihan" firstColor="bg-primary" secondColor="bg-muted-foreground/45" specificBranch={filters.area.startsWith("CAB-")} />
          <DashboardRunoffTrendPanel rows={runoffTrend} loading={runoffLoading} baseDate={currentRunoffResult?.baseDate || (filters.actualDate === defaultActualDate ? localDate() : filters.actualDate)} period={runoffPeriod} onPeriodChange={setRunoffPeriod} disabled={filters.nominalField === "saldo_bank"} className="lg:col-span-2 xl:col-span-1" />
        </section>

        <div ref={performanceRef} className="space-y-3">
          <DashboardAttentionPanels realData={currentPerformanceResult?.real || null} deltaData={currentPerformanceResult?.delta || null} loading={!performanceVisible || currentPerformanceResult === null} />
          <DashboardRankingPanels realData={currentPerformanceResult?.real || null} deltaData={currentPerformanceResult?.delta || null} rrData={data.repayment} loading={!performanceVisible || currentPerformanceResult === null || loading} />
        </div>

        <div ref={savingsRef}>
          <DashboardSavingsPanel deposits={currentSavingsResult?.deposits || null} savings={currentSavingsResult?.savings || null} depositDate={dashboardDateLabel(filters.actualDate)} savingsDate={dashboardDateLabel(filters.actualDate === localDate() ? previousDay(filters.actualDate) : filters.actualDate)} loading={!savingsVisible || currentSavingsResult === null} />
        </div>
        <footer className="flex items-center gap-2 border-t pt-3 text-xs text-muted-foreground"><Activity className="size-3.5" aria-hidden="true" />Data mengikuti filter aktif dan endpoint dashboard MONBIS.</footer>
      </div>
    </div>
  </AppShell>
}
