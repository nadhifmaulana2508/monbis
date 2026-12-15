import { useState } from "react"
import { ChartNoAxesColumn, Table2 } from "lucide-react"

import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { TvSkeleton } from "./tv-display-panels"

type Row = Record<string, unknown>
type MetricKey = "aset" | "laba" | "pendapatan" | "beban"
type View = "chart" | "table"
type MetricConfig = { key: MetricKey; title: string; defaultView: View }

const months = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"]
const metricConfig: Record<MetricKey, MetricConfig> = {
  aset: { key: "aset", title: "Aset", defaultView: "chart" },
  laba: { key: "laba", title: "Laba Rugi", defaultView: "table" },
  pendapatan: { key: "pendapatan", title: "Pendapatan", defaultView: "chart" },
  beban: { key: "beban", title: "Beban", defaultView: "table" },
}

function asRecord(value: unknown): Row {
  return value && typeof value === "object" && !Array.isArray(value) ? value as Row : {}
}

function asRows(value: unknown): Row[] {
  return Array.isArray(value) ? value.filter((item) => item && typeof item === "object" && !Array.isArray(item)).map(asRecord) : []
}

function number(value: unknown) {
  const result = Number(value ?? 0)
  return Number.isFinite(result) ? result : 0
}

function rowDifference(row: Row) {
  const net = Number(row.net)
  return Number.isFinite(net) ? net : number(row.aktual) - number(row.bulan_lalu)
}

function compactMoney(value: unknown) {
  const amount = number(value)
  const absolute = Math.abs(amount)
  if (absolute >= 1e12) return `${(amount / 1e12).toLocaleString("id-ID", { maximumFractionDigits: 2 })} T`
  if (absolute >= 1e9) return `${(amount / 1e9).toLocaleString("id-ID", { maximumFractionDigits: 2 })} M`
  if (absolute >= 1e6) return `${(amount / 1e6).toLocaleString("id-ID", { maximumFractionDigits: 1 })} Jt`
  return new Intl.NumberFormat("id-ID", { maximumFractionDigits: 0 }).format(amount)
}

function rupiah(value: unknown) {
  const amount = number(value)
  return `${amount < 0 ? "−" : ""}Rp ${compactMoney(Math.abs(amount))}`
}

function growthLabel(value: unknown) {
  if (value === null || value === undefined || value === "") return "—"
  const amount = number(value)
  const formatted = `${Math.abs(amount).toLocaleString("id-ID", { maximumFractionDigits: 2 })}%`
  if (amount === 0) return <span className="text-muted-foreground">0%</span>
  return <span className={`inline-flex items-center justify-end gap-1 font-medium ${amount > 0 ? "text-green-700 dark:text-green-400" : "text-red-700 dark:text-red-400"}`}>
    <span aria-hidden="true">{amount > 0 ? "\u25B2" : "\u25BC"}</span>
    {formatted}
  </span>
}

function addBranchGrowth(rows: Row[], metric: MetricKey) {
  return rows.map((row, index) => {
    const previous = rows[index - 1]
    if (!previous || number(row.bulan) !== number(previous.bulan) + 1) return { ...row, growth: null }
    const currentValue = number(row[metric])
    const previousValue = number(previous[metric])
    const growth = previousValue !== 0
      ? ((currentValue - previousValue) / Math.abs(previousValue)) * 100
      : currentValue !== 0 ? 100 : 0
    return { ...row, growth }
  })
}

function branchName(row: Row) {
  return String(row.nama_kantor || "—").replace(/^Kc\.\s*/i, "")
}

function monthLabel(row: Row) {
  const month = number(row.bulan)
  return months[month - 1] || String(row.tanggal || "—")
}

function DistributionChart({ rows, metric, branchTrend }: { rows: Row[]; metric: MetricKey; branchTrend: boolean }) {
  if (!rows.length) return <div className="grid min-h-40 flex-1 place-items-center text-sm text-muted-foreground">Data belum tersedia.</div>

  if (!branchTrend) {
    const maximum = Math.max(1, ...rows.map((row) => Math.abs(number(row.nominal))))
    return <div className="min-h-0 flex-1 space-y-3 overflow-auto pr-1">
      {rows.map((row, index) => {
        const value = number(row.nominal)
        const width = value === 0 ? 0 : Math.max(2, Math.abs(value) / maximum * 100)
        const name = branchName(row)
        return <div key={`${String(row.kode_kantor || name)}-${index}`} className="space-y-1.5">
          <div className="flex min-w-0 items-center justify-between gap-3">
            <div className="min-w-0">
              <p className="truncate text-xs font-semibold sm:text-sm" title={`${String(row.kode_kantor || "")} ${name}`}>{row.kode_kantor ? `${String(row.kode_kantor)} · ` : ""}{name}</p>
              <p className="truncate text-[0.65rem] text-muted-foreground">Aktual {rupiah(row.aktual)} <span aria-hidden="true">·</span> Bulan lalu {rupiah(row.bulan_lalu)}</p>
            </div>
            <p className="shrink-0 text-right text-xs font-bold tabular-nums sm:text-sm">{rupiah(value)}</p>
          </div>
          <div className="h-1.5 overflow-hidden rounded-full bg-muted" aria-hidden="true"><div className="h-full rounded-full bg-foreground/70" style={{ width: `${width}%` }} /></div>
        </div>
      })}
    </div>
  }

  const values = rows.map((row) => number(row[metric]))
  const minimum = Math.min(...values)
  const maximum = Math.max(...values)
  const padding = Math.max((maximum - minimum) * 0.12, Math.abs(maximum) * 0.025, 1)
  const low = minimum - padding
  const high = maximum + padding
  const range = high - low || 1
  const chartLeft = 130
  const chartRight = 980
  const chartTop = 100
  const chartBottom = 430
  const points = rows.map((row, index) => ({
    x: rows.length < 2 ? (chartLeft + chartRight) / 2 : chartLeft + index * ((chartRight - chartLeft) / (rows.length - 1)),
    y: chartBottom - ((number(row[metric]) - low) / range) * (chartBottom - chartTop),
    value: number(row[metric]),
    label: monthLabel(row),
    date: String(row.tanggal || ""),
  }))
  const line = points.map((point, index) => `${index === 0 ? "M" : "L"} ${point.x} ${point.y}`).join(" ")
  const area = `${line} L ${points.at(-1)?.x} ${chartBottom + 20} L ${points[0].x} ${chartBottom + 20} Z`

  return <div className="flex min-h-40 flex-1 items-stretch">
    <svg className="h-full min-h-[20rem] w-full" viewBox="0 0 1000 560" role="img" aria-label={`Tren ${metricConfig[metric].title}: ${points.map((point) => `${point.label} ${rupiah(point.value)}`).join(", ")}`} preserveAspectRatio="xMidYMid meet">
      {[0, 1, 2, 3].map((index) => {
        const y = chartTop + (chartBottom - chartTop) * index / 3
        const tick = high - (range * index) / 3
        return <g key={index}>
          <line x1={chartLeft - 12} x2={chartRight} y1={y} y2={y} className="stroke-border" strokeDasharray="3 5" />
          <text x={chartLeft - 20} y={y - 4} textAnchor="end" className="fill-muted-foreground" fontSize="14">{compactMoney(tick)}</text>
        </g>
      })}
      <path d={area} className="fill-foreground/5" />
      <path d={line} fill="none" className="stroke-foreground/80" strokeWidth="4" strokeLinecap="round" strokeLinejoin="round" />
      {points.map((point, index) => <g key={`${point.date}-${index}`}>
        <circle cx={point.x} cy={point.y} r="6" className="fill-background stroke-foreground" strokeWidth="3"><title>{`${point.label} ${point.date}: ${rupiah(point.value)}`}</title></circle>
        <text x={point.x} y="535" textAnchor="middle" className="fill-muted-foreground" fontSize="14">{point.label}</text>
      </g>)}
    </svg>
  </div>
}

function DistributionTable({ rows, metric, branchTrend }: { rows: Row[]; metric: MetricKey; branchTrend: boolean }) {
  const tableRows = branchTrend
    ? [...rows].sort((a, b) => String(b.tanggal || "").localeCompare(String(a.tanggal || "")))
    : [...rows].sort((a, b) => Math.abs(rowDifference(b)) - Math.abs(rowDifference(a)))

  if (!tableRows.length) return <div className="grid min-h-40 flex-1 place-items-center text-sm text-muted-foreground">Data belum tersedia.</div>

  return <div className="min-h-0 flex-1 overflow-auto rounded-md border border-border/70">
    <table className="w-full min-w-[32rem] table-fixed border-collapse text-left text-xs whitespace-nowrap">
      <colgroup>{(branchTrend ? ["14%", "22%", "32%", "32%"] : ["27%", "18.25%", "18.25%", "18.25%", "18.25%"]).map((width, index) => <col key={index} style={{ width }} />)}</colgroup>
      <thead className="sticky top-0 bg-muted text-muted-foreground">
        <tr>{branchTrend ? <><th className="px-3 py-2 font-medium">Bulan</th><th className="px-3 py-2 font-medium">Tanggal</th><th className="px-3 py-2 text-right font-medium">{metric === "aset" ? "Posisi" : "Nominal bulanan"}</th><th className="px-3 py-2 text-right font-medium">Perubahan</th></> : <><th className="px-3 py-2 font-medium">Kantor</th><th className="px-3 py-2 text-right font-medium">Aktual</th><th className="px-3 py-2 text-right font-medium">Bulan lalu</th><th className="px-3 py-2 text-right font-medium">Selisih</th><th className="px-3 py-2 text-right font-medium">Growth</th></>}</tr>
      </thead>
      <tbody>
        {tableRows.map((row, index) => <tr key={`${String(row.kode_kantor || row.tanggal || "row")}-${index}`} className="border-t border-border/60 odd:bg-muted/15">
          {branchTrend ? <><td className="px-3 py-2 font-medium">{monthLabel(row)}</td><td className="px-3 py-2 text-muted-foreground">{String(row.tanggal || "—")}</td><td className="px-3 py-2 text-right font-semibold tabular-nums">{rupiah(row[metric])}</td><td className="px-3 py-2 text-right tabular-nums">{growthLabel(row.growth)}</td></> : <><td className="px-3 py-2"><span className="font-medium">{String(row.kode_kantor || "—")}</span><span className="ml-2 text-muted-foreground">{branchName(row)}</span></td><td className="px-3 py-2 text-right tabular-nums">{rupiah(row.aktual)}</td><td className="px-3 py-2 text-right tabular-nums">{rupiah(row.bulan_lalu)}</td><td className="px-3 py-2 text-right font-semibold tabular-nums">{rupiah(rowDifference(row))}</td><td className="px-3 py-2 text-right tabular-nums">{growthLabel(row.growth)}</td></>}
        </tr>)}
      </tbody>
    </table>
  </div>
}

function MetricPanel({ data, metric, loading, branchTrend, branchInfo, period }: {
  data: Row
  metric: MetricKey
  loading: boolean
  branchTrend: boolean
  branchInfo: Row
  period: string
}) {
  const [selectedView, setSelectedView] = useState<View | null>(null)
  const config = metricConfig[metric]
  const metricData = asRecord(asRecord(data.metrics)[metric])
  const normalRows = asRows(metricData.items)
  const branchRows = asRows(asRecord(data.branch_ytd).items)
  const rows = branchTrend ? addBranchGrowth(branchRows, metric) : normalRows
  const view = selectedView ?? (branchTrend ? "table" : config.defaultView)
  const viewToggle = <div className="inline-flex shrink-0 rounded-md border border-border/70 bg-muted/35 p-0.5" role="group" aria-label={`Tampilan ${config.title}`}>
    {(["chart", "table"] as const).map((option) => <Button key={option} type="button" size="icon-xs" variant={view === option ? "secondary" : "ghost"} aria-label={`${option === "chart" ? "Tampilkan grafik" : "Tampilkan tabel"} ${config.title}`} title={option === "chart" ? "Grafik" : "Tabel"} aria-pressed={view === option} onClick={() => setSelectedView(option)}>
      {option === "chart" ? <ChartNoAxesColumn aria-hidden="true" /> : <Table2 aria-hidden="true" />}
    </Button>)}
  </div>
  const summary = asRecord(metricData.summary)
  const total = branchTrend
    ? metric === "aset" ? number(branchRows.at(-1)?.aset) : branchRows.reduce((sum, row) => sum + number(row[metric]), 0)
    : number(summary.total)
  const average = branchTrend ? null : number(summary.average)
  const primaryLabel = branchTrend ? (metric === "aset" ? "Posisi terakhir" : "Total periode") : "Total kantor"
  const secondaryLabel = branchTrend ? (branchInfo.nama_kantor ? "Kantor" : "Periode") : "Rata-rata / kantor"
  const secondaryValue = branchTrend
    ? branchInfo.nama_kantor ? `${String(branchInfo.kode_kantor || "")} · ${branchName(branchInfo)}` : period
    : rupiah(average)
  const tertiaryLabel = branchTrend ? "Perubahan terakhir" : "Kantor tertinggi"
  const latestGrowth = rows.at(-1)?.growth
  const tertiaryValue = branchTrend
    ? branchRows.length > 1 ? growthLabel(latestGrowth) : "Belum ada pembanding"
    : "—"
  const summaryCards = [
    { label: primaryLabel, value: rupiah(total) },
    { label: secondaryLabel, value: secondaryValue },
    ...(branchTrend ? [{ label: tertiaryLabel, value: tertiaryValue }] : []),
  ]
  const branchLabel = branchInfo.nama_kantor
    ? `${String(branchInfo.kode_kantor || "")} · ${branchName(branchInfo)}`
    : ""
  const branchMetricTitle: Record<MetricKey, string> = {
    aset: "Tren Aset Tahun Berjalan",
    laba: "Laba Rugi Bulanan",
    pendapatan: "Pendapatan Bulanan",
    beban: "Beban Bulanan",
  }
  const panelTitle = branchTrend ? branchMetricTitle[metric] : config.title
  const periodLabel = branchTrend
    ? `Tren ${branchRows[0] ? monthLabel(branchRows[0]) : "—"} – ${branchRows.length ? monthLabel(branchRows.at(-1) || {}) : "—"} ${String(asRecord(data.branch_ytd).tahun || "")}${branchLabel ? ` · ${branchLabel}` : ""}`
    : `Posisi ${String(data.tanggal || "—")} · Pembanding ${String(data.tanggal_bulan_lalu || "—")}`

  return <Card className="flex min-h-[28rem] min-w-0 flex-col gap-0 border border-border/70 bg-card/95 py-0 shadow-sm ring-0 xl:min-h-0">
    {!branchTrend ? <CardHeader className="flex shrink-0 flex-row items-center justify-between gap-2 border-b border-border/70 px-3 py-2.5 sm:px-4">
      <div className="min-w-0">
        <CardTitle className="truncate text-base font-semibold sm:text-lg">{panelTitle}</CardTitle>
        <CardDescription className="truncate text-[0.65rem] sm:text-xs">{periodLabel}</CardDescription>
      </div>
      {viewToggle}
    </CardHeader> : null}
    <CardContent className="flex min-h-0 flex-1 flex-col gap-2.5 p-2.5 sm:p-3">
      {branchTrend ? <div className="flex shrink-0 items-center justify-between gap-2"><p className="text-[0.58rem] font-semibold uppercase tracking-wide text-muted-foreground">{config.title}</p>{viewToggle}</div> : null}
      <div className={`grid shrink-0 gap-2.5 ${branchTrend ? "grid-cols-2 sm:grid-cols-3" : "grid-cols-2"}`}>
        {summaryCards.map((item, index) => <div key={`${item.label}-${index}`} className={`min-w-0 rounded-md border border-border/60 bg-muted/25 px-2.5 py-2 ${index === 2 ? "col-span-2 sm:col-span-1" : ""}`}>
          <p className="truncate text-[0.58rem] text-muted-foreground">{item.label}</p>
          {loading ? <TvSkeleton className="mt-1 h-4 w-3/4" /> : <p className="mt-0.5 truncate text-[0.72rem] font-semibold tabular-nums sm:text-sm" title={typeof item.value === "string" ? item.value : undefined}>{item.value}</p>}
        </div>)}
      </div>
      {branchTrend ? <p className="shrink-0 text-[0.65rem] font-medium text-muted-foreground">Perkembangan bulanan</p> : null}
      {loading && rows.length === 0 ? <div role="status" aria-label={`Memuat ${config.title}`} className="min-h-0 flex-1 space-y-3 overflow-hidden py-1">{Array.from({ length: 7 }, (_, index) => <div key={index} className="space-y-1.5"><TvSkeleton className="h-3 w-2/3" /><TvSkeleton className="h-1.5 w-full" /></div>)}</div>
        : view === "chart" ? <DistributionChart rows={rows} metric={metric} branchTrend={branchTrend} />
          : <DistributionTable rows={rows} metric={metric} branchTrend={branchTrend} />}
    </CardContent>
  </Card>
}

export function TvMacroDistributionSlide({ data, metrics, loading, branchFilter }: { data: unknown; metrics: MetricKey[]; loading: boolean; branchFilter: boolean }) {
  const payload = asRecord(data)
  const branchYtd = asRecord(payload.branch_ytd)
  const branchRows = asRows(branchYtd.items)
  const branchTrend = branchFilter || branchRows.length > 0
  const asetRows = asRows(asRecord(asRecord(payload.metrics).aset).items)
  const branchInfo = branchRows.length ? { ...asRecord(asetRows[0]), kode_kantor: branchYtd.kode_kantor, nama_kantor: asetRows[0]?.nama_kantor } : {}
  const period = `${String(branchYtd.tahun || "")} · ${branchRows.length ? `${monthLabel(branchRows[0])}–${monthLabel(branchRows.at(-1) || {})}` : ""}`

  return <div className="col-span-full grid min-h-0 min-w-0 flex-1 grid-cols-1 gap-3 overflow-y-auto xl:grid-cols-2 xl:overflow-hidden">
    {metrics.map((metric) => <MetricPanel key={`${metric}-${branchTrend ? "branch" : "office"}`} data={payload} metric={metric} loading={loading} branchTrend={branchTrend} branchInfo={branchInfo} period={period} />)}
  </div>
}
