import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { TvSkeleton } from "./tv-display-panels"

type DataRecord = Record<string, unknown>

type PeriodConfig = {
  key: "minggu_lalu" | "hari_ini" | "minggu_ini" | "bulan_ini"
  title: string
  zeroFirst: boolean
}

const periods: PeriodConfig[] = [
  { key: "minggu_lalu", title: "Minggu Lalu", zeroFirst: false },
  { key: "hari_ini", title: "Hari Ini", zeroFirst: true },
  { key: "minggu_ini", title: "Minggu Ini", zeroFirst: true },
  { key: "bulan_ini", title: "Bulan Ini", zeroFirst: false },
]

function record(value: unknown): DataRecord {
  return value && typeof value === "object" && !Array.isArray(value) ? value as DataRecord : {}
}

function numberValue(value: unknown) {
  const number = Number(value ?? 0)
  return Number.isFinite(number) ? number : 0
}

function formatNumber(value: unknown) {
  return new Intl.NumberFormat("id-ID", { maximumFractionDigits: 0 }).format(numberValue(value))
}

function formatMoney(value: unknown) {
  const amount = numberValue(value)
  const absolute = Math.abs(amount)
  if (absolute >= 1e12) return `${(amount / 1e12).toLocaleString("id-ID", { maximumFractionDigits: 2 })} T`
  if (absolute >= 1e9) return `${(amount / 1e9).toLocaleString("id-ID", { maximumFractionDigits: 2 })} M`
  if (absolute >= 1e6) return `${(amount / 1e6).toLocaleString("id-ID", { maximumFractionDigits: 1 })} Jt`
  return formatNumber(amount)
}

function formatGrowth(value: unknown) {
  const growth = numberValue(value)
  if (growth === 0) return "Rp 0"
  return `${growth < 0 ? "−" : "+"} Rp ${formatMoney(Math.abs(growth))}`
}

function valueRows(value: unknown): DataRecord[] {
  return Array.isArray(value) ? value.map(record) : []
}

function dateRange(period: DataRecord) {
  const start = String(period.start || "—")
  const end = String(period.end || "—")
  return start === end ? start : `${start} s/d ${end}`
}

function WeeklySummaryCard({ week, index }: { week: DataRecord; index: number }) {
  return <Card className="min-w-0 gap-0 border border-border/70 bg-muted/20 py-0 shadow-none ring-0">
    <CardContent className="flex min-h-[2.75rem] items-center justify-between gap-2 p-1.5 sm:p-2">
      <div className="min-w-0">
        <p className="truncate text-[0.58rem] font-semibold uppercase tracking-wider text-muted-foreground">{String(week.label || `Minggu ${index + 1}`)}</p>
        <p className="mt-0.5 truncate text-[clamp(0.84rem,1vw,1.05rem)] font-bold tabular-nums">Rp {formatMoney(week.total_realisasi)}</p>
      </div>
      <div className="shrink-0 text-right">
      <p className="text-[0.56rem] text-muted-foreground">Run off</p>
        <p className="text-[0.68rem] font-semibold tabular-nums">Rp {formatMoney(week.total_runoff)}</p>
      </div>
      <p className="sr-only">{dateRange(week)}; growth {formatGrowth(week.growth)}</p>
    </CardContent>
  </Card>
}

function PeriodCard({ config, value }: { config: PeriodConfig; value: DataRecord }) {
  const rows = valueRows(value.display_rows ?? (config.zeroFirst ? value.ranking : value.negative_growth))
  const count = config.zeroFirst ? value.zero_count : value.negative_count
  const badgeText = config.zeroFirst ? `${formatNumber(count)} belum` : `${formatNumber(count)} minus`

  return <Card className="flex min-h-0 min-w-0 flex-col gap-0 border border-border/70 bg-card py-0 shadow-none ring-0">
    <CardHeader className="flex shrink-0 flex-row items-start justify-between gap-2 border-b border-border/60 px-2.5 !py-1.5">
      <div className="min-w-0 space-y-0.5">
        <CardTitle className="truncate text-sm font-semibold">{config.title}</CardTitle>
        <p className="truncate text-[0.62rem] text-muted-foreground" title={dateRange(value)}>{dateRange(value)}</p>
      </div>
      <span className="shrink-0 rounded-full border border-border bg-muted/40 px-2 py-1 text-[0.6rem] font-medium text-muted-foreground">{badgeText}</span>
    </CardHeader>
    <CardContent className="tv-period-list min-h-0 flex-1 space-y-1 overflow-y-auto px-1.5 pb-1.5 pt-1.5">
      {rows.length ? rows.map((row, index) => {
        const growth = numberValue(row.growth)
        const realisasi = numberValue(row.total_realisasi)
        const isZero = realisasi <= 0
        const growthTone = growth < 0
          ? "border-red-800 bg-red-50 text-red-800 shadow-[0_0_5px_rgba(220,38,38,0.18)] dark:border-red-300 dark:bg-red-950 dark:text-red-300 dark:shadow-[0_0_7px_rgba(248,113,113,0.25)]"
          : growth > 0
            ? "border-green-800 bg-green-50 text-green-800 shadow-[0_0_5px_rgba(22,163,74,0.18)] dark:border-green-300 dark:bg-green-950 dark:text-green-300 dark:shadow-[0_0_7px_rgba(74,222,128,0.25)]"
            : "border-border bg-muted text-muted-foreground"
        return <div key={`${String(row.kode_unit || row.nama_unit || "unit")}-${index}`} className="flex min-w-0 items-center justify-between gap-2 rounded-md border border-border/60 bg-background px-2.5 py-2" title={`Realisasi Rp ${formatMoney(row.total_realisasi)} · Run off Rp ${formatMoney(row.total_runoff)} · Growth ${formatGrowth(growth)}`}>
          <div className="min-w-0">
            <p className="truncate text-[clamp(0.72rem,0.82vw,0.9rem)] font-semibold leading-tight">{String(row.nama_unit || "—")}</p>
            <p className="mt-0.5 truncate text-[clamp(0.6rem,0.68vw,0.72rem)] font-medium text-muted-foreground">
              {formatNumber(row.noa_realisasi)} NOA <span aria-hidden="true">·</span> Growth <span className={`inline-flex rounded border px-1 font-semibold ${growthTone}`}>{formatGrowth(growth)}</span>
            </p>
          </div>
          <div className="shrink-0 text-right">
            {isZero ? <p className="mb-0.5 inline-flex rounded border border-red-800 bg-red-50 px-1 text-[0.58rem] font-semibold text-red-800 dark:border-red-300 dark:bg-red-950 dark:text-red-300">0 Real</p> : null}
            <p className="text-[clamp(0.68rem,0.78vw,0.84rem)] font-semibold tabular-nums">Rp {formatMoney(realisasi)}</p>
          </div>
        </div>
      }) : <div className="grid min-h-16 place-items-center rounded-md border border-dashed border-border px-3 text-center">
        <div>
          <p className="text-sm font-medium">{value.key ? (config.zeroFirst ? "Semua sudah realisasi" : "Tidak ada growth minus") : "Data belum tersedia"}</p>
          <p className="mt-1 text-xs text-muted-foreground">{config.zeroFirst ? "Tidak ada unit yang belum mencatat realisasi." : "Growth masih menutup run off pada periode ini."}</p>
        </div>
      </div>}
    </CardContent>
  </Card>
}

export function TvMonitoringRealisasiSlide({ data, location, loading, profile }: { data: unknown; location: string; loading: boolean; profile: "tv" | "tablet" | "mobile" }) {
  const result = record(data)
  const resultPeriods = record(result.periods)
  const weekly = valueRows(result.weekly_summary).filter((week) => week.key !== "total").slice(0, 4)
  const monthTotal = valueRows(result.weekly_summary).find((week) => week.key === "total")
  const hasPeriods = periods.some((period) => Object.keys(record(resultPeriods[period.key])).length > 0)

  const weeklyGrid = profile === "mobile" ? "grid-cols-2" : profile === "tablet" ? "grid-cols-2" : "grid-cols-4"
  const periodsGrid = profile === "mobile" ? "grid-cols-1 overflow-y-auto" : profile === "tablet" ? "grid-cols-2 overflow-y-auto" : "grid-cols-4 overflow-hidden"

  return <Card className="flex h-full min-h-0 flex-col gap-0 border border-border/70 bg-card py-0 shadow-sm ring-0">
    <CardHeader className="flex shrink-0 flex-row flex-wrap items-center justify-between gap-x-3 gap-y-1 border-b border-border/70 px-2.5 !py-1 sm:px-3">
      <div className="min-w-0">
        <CardTitle className="truncate text-sm font-semibold sm:text-base">Monitoring Realisasi Cabang</CardTitle>
      </div>
      <div className="flex shrink-0 items-center gap-2.5 text-right text-[0.62rem] sm:gap-3">
        {monthTotal ? <p className="hidden whitespace-nowrap sm:block"><span className="text-muted-foreground">Total bulan ini </span><span className="font-semibold tabular-nums">Rp {formatMoney(monthTotal.total_realisasi)}</span></p> : null}
        <div className="whitespace-nowrap">
          <p className="font-medium tabular-nums">{String(result.harian_date || "—")}</p>
          <p className="text-muted-foreground">{location}</p>
        </div>
      </div>
    </CardHeader>
    <CardContent className="flex min-h-0 flex-1 flex-col gap-1.5 overflow-hidden p-1.5 sm:p-2">
      {!hasPeriods && loading ? <div role="status" aria-label="Memuat monitoring realisasi" className="flex min-h-0 flex-1 flex-col gap-2">
      <div className={`grid shrink-0 gap-1.5 ${weeklyGrid}`}>{Array.from({ length: 4 }, (_, index) => <Card key={index} className="gap-0 border border-border/60 bg-card py-0 shadow-none ring-0"><CardContent className="space-y-1.5 p-1.5"><TvSkeleton className="h-2.5 w-1/2" /><TvSkeleton className="h-4 w-3/4" /></CardContent></Card>)}</div>
      <div className={`grid min-h-0 flex-1 gap-1.5 ${periodsGrid}`}>{periods.map((period) => <Card key={period.key} className="flex min-h-0 flex-col gap-0 border border-border/70 bg-card py-0 shadow-none ring-0"><CardHeader className="border-b border-border/60 px-2.5 !py-1.5"><TvSkeleton className="h-3.5 w-1/2" /></CardHeader><CardContent className="min-h-0 flex-1 space-y-1 p-1.5">{Array.from({ length: 5 }, (_, index) => <TvSkeleton key={index} className="h-11 w-full" />)}</CardContent></Card>)}</div>
      </div> : null}
      {!hasPeriods && !loading ? <div className="grid min-h-0 flex-1 place-items-center rounded-lg border border-dashed border-border px-4 text-center text-sm text-muted-foreground">Data monitoring realisasi belum tersedia untuk filter ini.</div> : null}
      {hasPeriods ? <>
        <div className={`grid shrink-0 gap-1.5 ${weeklyGrid}`}>
          {weekly.map((week, index) => <WeeklySummaryCard key={String(week.key || index)} week={week} index={index} />)}
        </div>
        <div className={`grid min-h-0 flex-1 gap-1.5 ${periodsGrid}`}>
          {periods.map((period) => <PeriodCard key={period.key} config={period} value={record(resultPeriods[period.key])} />)}
        </div>
      </> : null}
    </CardContent>
  </Card>
}
