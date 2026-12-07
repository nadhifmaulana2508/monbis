import { LoaderCircle } from "lucide-react"
import { SearchableSelect } from "@/components/searchable-select"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { cn } from "@/lib/utils"
import { dashboardAmount, dashboardDateLabel, dashboardNumber, type DashboardTrend } from "./dashboard-data"

export type RunoffPeriod = "6_bulan" | "tahunan" | "bulanan" | "mingguan" | "30_hari" | "14_hari" | "7_hari"

const periodOptions: Array<{ value: RunoffPeriod; label: string }> = [
  { value: "tahunan", label: "Periode Tahunan" },
  { value: "bulanan", label: "Periode Bulanan" },
  { value: "mingguan", label: "Periode Mingguan" },
  { value: "30_hari", label: "30 Hari Terakhir" },
  { value: "14_hari", label: "14 Hari Terakhir" },
  { value: "7_hari", label: "7 Hari Terakhir" },
]

function RunoffLineChart({ rows }: { rows: DashboardTrend }) {
  if (!rows.length) return <div className="flex min-h-64 items-center justify-center rounded-lg bg-muted/20 px-4 text-center text-sm text-muted-foreground">Data tidak tersedia untuk periode ini.</div>
  const series = [
    { key: "total_realisasi", label: "Realisasi", tone: "text-primary" },
    { key: "total_runoff", label: "Run-off", tone: "text-muted-foreground" },
  ]
  const maxValue = Math.max(0, ...rows.flatMap((row) => series.map((item) => dashboardNumber(row[item.key])))) || 1
  const left = 68
  const right = 712
  const top = 18
  const bottom = 220
  const x = (index: number) => rows.length < 2 ? (left + right) / 2 : left + (right - left) * index / (rows.length - 1)
  const y = (value: number) => bottom - value / maxValue * (bottom - top)
  return <div className="min-w-0">
    <div className="mb-2 flex flex-wrap gap-x-4 gap-y-1 text-xs">{series.map((item) => <span key={item.key} className={`inline-flex items-center gap-1.5 ${item.tone}`}><span className="size-2 rounded-full bg-current" aria-hidden="true" />{item.label}</span>)}</div>
    <svg viewBox="0 0 740 264" className="h-64 w-full" role="img" aria-label="Tren realisasi dan run-off">
      {[0, 1, 2, 3].map((step) => {
        const value = maxValue * (1 - step / 3)
        const yy = top + (bottom - top) * step / 3
        return <g key={step}><line x1={left} x2={right} y1={yy} y2={yy} stroke="currentColor" className="text-border" strokeDasharray={step === 3 ? undefined : "3 5"} /><text x={left - 8} y={yy + 4} textAnchor="end" className="fill-muted-foreground" fontSize="10">{dashboardAmount(value).replace(/^Rp\s*/, "")}</text></g>
      })}
      {series.map((item) => <g key={item.key} className={item.tone}>
        <polyline fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinejoin="round" strokeLinecap="round" points={rows.map((row, index) => `${x(index)},${y(dashboardNumber(row[item.key]))}`).join(" ")} />
        {rows.map((row, index) => {
          const label = String(row.label || dashboardDateLabel(row.tanggal))
          const amount = dashboardNumber(row[item.key])
          const details = item.key === "total_realisasi"
            ? `Realisasi Kredit ${dashboardAmount(row.realisasi_kredit)}, Restruck ${dashboardAmount(row.restruck_kredit ?? row.restrukturisasi)}`
            : `Lunas ${dashboardAmount(row.total_lunas)} (${dashboardNumber(row.noa_lunas).toLocaleString("id-ID")} NOA), Angsuran ${dashboardAmount(row.total_angsuran)} (${dashboardNumber(row.noa_angsuran).toLocaleString("id-ID")} NOA)`
          return <circle key={`${item.key}-${String(row.tanggal || index)}`} cx={x(index)} cy={y(amount)} r="3.5" fill="var(--background)" stroke="currentColor" strokeWidth="2"><title>{`${label} · ${item.label}: ${dashboardAmount(amount)} · ${details} · Growth ${dashboardAmount(row.growth)}`}</title></circle>
        })}
      </g>)}
      {rows.map((row, index) => <text key={String(row.tanggal || index)} x={x(index)} y={bottom + 20} textAnchor="middle" className="fill-muted-foreground" fontSize="10">{index % Math.max(1, Math.ceil(rows.length / 7)) === 0 || index === rows.length - 1 ? String(row.label || dashboardDateLabel(row.tanggal)).replace(" (Act)", "") : ""}</text>)}
    </svg>
  </div>
}

export function DashboardRunoffTrendPanel({ rows, loading, baseDate, period, onPeriodChange, disabled, className }: { rows: DashboardTrend; loading: boolean; baseDate: string; period: RunoffPeriod; onPeriodChange: (period: RunoffPeriod) => void; disabled: boolean; className?: string }) {
  const options = disabled ? [{ value: "6_bulan" as const, label: "6 Bulan Terakhir" }] : periodOptions
  return <Card className={cn("min-w-0 overflow-hidden", className)}>
    <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2 border-b py-3">
      <div className="min-w-0"><CardTitle>Tren Realisasi &amp; Run-off</CardTitle><p className="mt-1 text-[0.68rem] text-muted-foreground">Berdasarkan tanggal {dashboardDateLabel(baseDate)}</p></div>
      <SearchableSelect disabled={disabled} value={period} options={options} placeholder="Periode tren realisasi dan run-off" onChange={(value) => onPeriodChange(value as RunoffPeriod)} className="h-9 w-auto min-w-[9.5rem] px-2 text-xs" />
    </CardHeader>
    <CardContent className="min-w-0 pt-3">
      {loading ? <div className="flex min-h-64 items-center justify-center gap-2 text-sm text-muted-foreground"><LoaderCircle className="size-4 animate-spin" aria-hidden="true" />Memuat tren realisasi dan run-off...</div> : <RunoffLineChart rows={rows} />}
    </CardContent>
  </Card>
}
