import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { TvSkeleton } from "./tv-display-panels"

type RecordValue = Record<string, unknown>

function record(value: unknown): RecordValue {
  return value && typeof value === "object" && !Array.isArray(value) ? value as RecordValue : {}
}

function number(value: unknown) {
  const result = Number(value ?? 0)
  return Number.isFinite(result) ? result : 0
}

function money(value: unknown) {
  const amount = number(value)
  const absolute = Math.abs(amount)
  if (absolute >= 1e12) return `${(amount / 1e12).toLocaleString("id-ID", { maximumFractionDigits: 2 })} T`
  if (absolute >= 1e9) return `${(amount / 1e9).toLocaleString("id-ID", { maximumFractionDigits: 2 })} M`
  if (absolute >= 1e6) return `${(amount / 1e6).toLocaleString("id-ID", { maximumFractionDigits: 1 })} Jt`
  return new Intl.NumberFormat("id-ID", { maximumFractionDigits: 0 }).format(amount)
}

function unwrap(value: unknown, key: string) {
  const root = record(value)
  const data = record(root.data)
  return record(root[key] ?? data[key] ?? root.data ?? value)
}

function trendRows(value: unknown) {
  const root = record(value)
  const data = record(root.data)
  const rows = Array.isArray(value) ? value : root.tren_runoff_realisasi ?? data.tren_runoff_realisasi
  return Array.isArray(rows) ? rows.map(record) : []
}

const comparisons = [
  {
    key: "runoff_vs_realisasi",
    accent: "Run Off",
    title: "Realisasi vs Run Off",
    deltaLabel: "Growth",
    totalA: "realisasi",
    totalALabel: "Total Realisasi",
    totalATone: "primary",
    totalB: "total_runoff",
    totalBLabel: "Total Run Off",
    totalBTone: "danger",
    rowA: "realisasi",
    rowALabel: "Realisasi",
    rowATone: "primary",
    rowABar: "bg-green-600 dark:bg-green-400",
    rowB: "total_runoff",
    rowBLabel: "Run Off",
    rowBTone: "secondary",
    rowBBar: "bg-red-600 dark:bg-red-400",
  },
  {
    key: "flow_vs_recovery_npl",
    accent: "Flow PAR",
    title: "Flow NPL vs Recovery",
    deltaLabel: "OS NPL",
    totalA: "flow_npl",
    totalALabel: "Total Flow NPL",
    totalATone: "danger",
    totalB: "total_recovery",
    totalBLabel: "Total Recovery",
    totalBTone: "primary",
    rowA: "flow_npl",
    rowALabel: "Flow NPL",
    rowATone: "primary",
    rowABar: "bg-red-600 dark:bg-red-400",
    rowB: "total_recovery",
    rowBLabel: "Recovery",
    rowBTone: "secondary",
    rowBBar: "bg-green-600 dark:bg-green-400",
  },
] as const

type ComparisonConfig = typeof comparisons[number]

function tone(tone: "primary" | "secondary" | "danger") {
  if (tone === "danger") return { text: "text-red-600 dark:text-red-400", border: "border-border/70", bg: "bg-muted/20" }
  return tone === "primary"
    ? { text: "text-foreground", border: "border-border/70", bg: "bg-muted/20" }
    : { text: "text-muted-foreground", border: "border-border/70", bg: "bg-muted/40" }
}

function ComparisonCard({ config, source, loading }: { config: ComparisonConfig; source: unknown; loading: boolean }) {
  const data = unwrap(source, config.key)
  const total = record(data.grand_total)
  const detail = Array.isArray(data.detail_korwil) ? data.detail_korwil.map(record).slice(0, 4) : []
  const delta = config.key === "runoff_vs_realisasi"
    ? number(total.growth)
    : number(total.flow_npl) - number(total.total_recovery)
  const max = Math.max(1, ...detail.flatMap((row) => [number(row[config.rowA]), number(row[config.rowB])]))
  const isGood = config.key === "runoff_vs_realisasi" ? delta > 0 : delta < 0
  const deltaTone = delta === 0
    ? "border-border bg-muted text-muted-foreground"
    : isGood
      ? "border-green-800 bg-green-50 text-green-800 dark:border-green-300 dark:bg-green-950 dark:text-green-300"
      : "border-red-800 bg-red-50 text-red-800 dark:border-red-300 dark:bg-red-950 dark:text-red-300"

  return <Card className="flex min-h-0 min-w-0 flex-col gap-0 border border-border/70 bg-card py-0 shadow-sm ring-0">
    <CardHeader className="flex shrink-0 flex-row items-center justify-between gap-2 border-b border-border/60 px-3 !py-2">
      <CardTitle className="min-w-0 truncate text-sm font-semibold sm:text-base">{config.accent} {config.title}</CardTitle>
      <p className="shrink-0 text-right text-[0.6rem] font-semibold text-muted-foreground sm:text-xs">{config.deltaLabel}: <span className={`inline-flex rounded border px-1.5 py-0.5 ${deltaTone}`}>{delta < 0 ? "−" : "+"} Rp {money(Math.abs(delta))}</span></p>
    </CardHeader>
    <CardContent className="flex min-h-0 flex-1 flex-col gap-1.5 p-1.5 sm:p-2">
      <div className="grid shrink-0 grid-cols-2 gap-2">
        {[{ key: config.totalA, label: config.totalALabel, value: total[config.totalA], color: config.totalATone }, { key: config.totalB, label: config.totalBLabel, value: total[config.totalB], color: config.totalBTone }].map((item) => {
          const style = tone(item.color)
          return <div key={item.key} className={`min-w-0 rounded-lg border px-2 py-1.5 ${style.border} ${style.bg}`}>
            <p className={`truncate text-[0.57rem] font-bold uppercase tracking-wide ${style.text}`}>{item.label}</p>
            <p className={`truncate text-[clamp(0.9rem,1.4vw,1.35rem)] font-bold tabular-nums ${style.text}`}>Rp {money(item.value)}</p>
          </div>
        })}
      </div>
      <div className="grid min-h-0 flex-1 grid-cols-2 auto-rows-fr gap-1.5">
        {loading && detail.length === 0 ? Array.from({ length: 4 }, (_, index) => <div key={index} className="space-y-2 rounded-lg border border-border/60 bg-muted/20 p-2"><TvSkeleton className="h-3 w-2/3" /><TvSkeleton className="h-2 w-full" /><TvSkeleton className="h-2 w-3/4" /></div>) : detail.length ? detail.map((row, index) => {
          const valueA = number(row[config.rowA])
          const valueB = number(row[config.rowB])
          const styleA = tone(config.rowATone)
          const styleB = tone(config.rowBTone)
          return <div key={`${String(row.nama_korwil || "unit")}-${index}`} className="flex min-h-0 min-w-0 flex-col justify-start gap-1.5 rounded-lg border border-border/60 bg-muted/20 p-1.5 sm:p-2">
            <div className="flex min-w-0 items-start justify-between gap-1.5">
              <p className="min-w-0 truncate text-[0.62rem] font-bold sm:text-[0.72rem]" title={String(row.nama_korwil || "")}>{String(row.nama_korwil || "—")}</p>
              <div className="shrink-0 text-right text-[0.52rem] font-semibold leading-tight sm:text-[0.58rem]">
                <p className={styleA.text}><span>{config.rowALabel}:</span> {money(valueA)}</p>
                <p className={styleB.text}><span>{config.rowBLabel}:</span> {money(valueB)}</p>
              </div>
            </div>
            <div className="grid gap-1" aria-hidden="true">
              <div className="h-1.5 overflow-hidden rounded-full bg-muted"><div className={`h-full rounded-full ${config.rowABar}`} style={{ width: `${valueA > 0 ? Math.max(2, (valueA / max) * 100) : 0}%` }} /></div>
              <div className="h-1.5 overflow-hidden rounded-full bg-muted"><div className={`h-full rounded-full ${config.rowBBar}`} style={{ width: `${valueB > 0 ? Math.max(2, (valueB / max) * 100) : 0}%` }} /></div>
            </div>
          </div>
        }) : <div className="col-span-2 grid min-h-16 place-items-center rounded-lg border border-dashed border-border px-2 text-center text-xs text-muted-foreground">Data perbandingan belum tersedia.</div>}
      </div>
    </CardContent>
  </Card>
}

function RunoffTrendChart({ source, date, loading }: { source: unknown; date: string; loading: boolean }) {
  const rows = trendRows(source).slice(-7)
  const series = [
    { key: "total_realisasi", label: "Realisasi", color: "text-foreground", point: "stroke-foreground" },
    { key: "total_runoff", label: "Run Off", color: "text-muted-foreground", point: "stroke-muted-foreground" },
  ] as const
  const maximum = Math.max(1, ...rows.flatMap((row) => series.map((item) => number(row[item.key]))))
  const x = (index: number) => 78 + index * (880 / Math.max(1, rows.length - 1))
  const y = (value: unknown) => 390 - (number(value) / (maximum * 1.12)) * 330
  const ticks = Array.from({ length: 5 }, (_, index) => (maximum * 1.12 * (4 - index)) / 4)

  return <Card className="flex min-h-[22rem] min-w-0 flex-col gap-0 border border-border/70 bg-card py-0 shadow-sm ring-0 lg:min-h-0">
    <CardHeader className="flex shrink-0 flex-col justify-between gap-2 border-b border-border/60 px-3 py-2.5 sm:flex-row sm:items-center sm:px-4">
      <div className="min-w-0">
        <CardTitle className="truncate text-base font-bold sm:text-xl">Tren Realisasi vs Run Off</CardTitle>
        <p className="text-[0.65rem] text-muted-foreground sm:text-xs">Berdasarkan Tanggal: {date || "—"}</p>
      </div>
      <div className="flex shrink-0 gap-1.5">
        {series.map((item) => <div key={item.key} className="rounded-md border border-border/60 bg-muted/30 px-2 py-1">
          <p className="text-[0.52rem] font-bold uppercase text-muted-foreground">{item.label}</p>
          <p className="text-[0.7rem] font-bold tabular-nums sm:text-sm">Rp {money(rows.at(-1)?.[item.key])}</p>
        </div>)}
      </div>
    </CardHeader>
    <CardContent className="flex min-h-0 flex-1 flex-col gap-1.5 p-2 sm:p-3">
      <div className="flex shrink-0 items-center justify-center gap-4 text-[0.65rem] font-medium text-muted-foreground">
        {series.map((item) => <span key={item.key} className="flex items-center gap-1.5"><span className={`size-2.5 ${item.key === "total_realisasi" ? "rounded-full bg-foreground" : "rounded-sm bg-muted-foreground"}`} />{item.label}</span>)}
      </div>
      {rows.length > 1 ? <svg className="min-h-0 w-full flex-1" viewBox="0 0 1000 470" role="img" aria-label={`Tren realisasi dan run off: ${rows.map((row) => `${String(row.label || row.tanggal)} realisasi Rp ${money(row.total_realisasi)}, run off Rp ${money(row.total_runoff)}`).join("; ")}`} preserveAspectRatio="xMidYMid meet">
        {ticks.map((tick, index) => {
          const lineY = 60 + index * 82
          return <g key={index}>
            <line x1="78" x2="978" y1={lineY} y2={lineY} className="stroke-border" />
            <text x="4" y={lineY + 5} className="fill-muted-foreground" fontSize="15">{money(tick)}</text>
          </g>
        })}
        {series.map((item) => {
          const points = rows.map((row, index) => `${x(index)},${y(row[item.key])}`)
          return <g key={item.key}>
            <polyline points={points.join(" ")} fill="none" stroke="currentColor" className={item.color} strokeWidth="4" strokeLinecap="round" strokeLinejoin="round" strokeDasharray={item.key === "total_runoff" ? "9 7" : undefined} />
            {rows.map((row, index) => {
              const realY = y(row.total_realisasi)
              const runoffY = y(row.total_runoff)
              const pointY = item.key === "total_realisasi" ? realY : runoffY
              const close = Math.abs(realY - runoffY) < 34
              const placeAbove = item.key === "total_realisasi" ? realY <= runoffY : runoffY < realY
              const labelY = Math.max(22, Math.min(420, pointY + (close ? placeAbove ? -18 : 22 : -15)))
              return <g key={`${item.key}-${index}`}>
                {item.key === "total_realisasi"
                  ? <circle cx={x(index)} cy={pointY} r="5" className={`fill-background ${item.point}`} strokeWidth="3"><title>{`${item.label} ${String(row.label || row.tanggal)}: Rp ${money(row[item.key])}`}</title></circle>
                  : <rect x={x(index) - 4} y={pointY - 4} width="8" height="8" rx="1" className={`fill-background ${item.point}`} strokeWidth="3"><title>{`${item.label} ${String(row.label || row.tanggal)}: Rp ${money(row[item.key])}`}</title></rect>}
                <text x={x(index)} y={labelY} textAnchor="middle" className={`fill-current ${item.color}`} fontSize="15" fontWeight="600">{money(row[item.key])}</text>
              </g>
            })}
          </g>
        })}
        {rows.map((row, index) => <text key={`${index}-${String(row.label)}`} x={x(index)} y="435" textAnchor="middle" className="fill-muted-foreground" fontSize="15">{String(row.label || row.tanggal || "").replace(" (Act)", "")}</text>)}
      </svg> : loading ? <div role="status" aria-label="Memuat tren realisasi dan run-off" className="grid min-h-0 flex-1 content-center gap-3 px-3">{Array.from({ length: 5 }, (_, index) => <TvSkeleton key={index} className="h-1 w-full" />)}<TvSkeleton className="mx-auto h-4 w-36" /></div> : <div className="grid min-h-0 flex-1 place-items-center text-sm text-muted-foreground">Tren realisasi dan run-off belum tersedia.</div>}
    </CardContent>
  </Card>
}

export function TvRunoffRecoverySlide({ runoff, flow, trend, date, loading, profile }: { runoff: unknown; flow: unknown; trend: unknown; date: string; loading: boolean; profile: "tv" | "tablet" | "mobile" }) {
  return <div className={`grid min-h-0 flex-1 grid-cols-1 gap-2.5 overflow-y-auto ${profile === "tv" ? "lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:overflow-hidden" : ""}`}>
    <div className={`grid min-h-0 grid-cols-1 gap-2.5 ${profile === "tv" ? "grid-rows-2" : "sm:grid-rows-2"}`}>
      {comparisons.map((config) => <ComparisonCard key={config.key} config={config} source={config.key === "runoff_vs_realisasi" ? runoff : flow} loading={loading} />)}
    </div>
    <RunoffTrendChart source={trend} date={date} loading={loading} />
  </div>
}
